<?php
// Coingecko REST client: parallel requests with curl_multi, retries on 429 and 5xx,
// the server Date header for minute alignment, and an optional file cache.

class ApiError extends Exception
{
    public $status;

    public function __construct($message, $status = 0)
    {
        parent::__construct($message);
        $this->status = $status;
    }
}

class CoinGecko
{
    private static $inst = null;
    private $key;
    private $base;
    private $header;
    public $calls = 0;
    /** Per-request timeout in seconds and attempts per request. Web pages use tighter values than the collector. */
    public $timeout = 30;
    public $tries = 4;

    public static function instance()
    {
        if (self::$inst === null) {
            self::$inst = new CoinGecko();
        }
        return self::$inst;
    }

    public function __construct()
    {
        $this->key = (string) am_env('COINGECKO_API_KEY', '');
        // Always the Pro API: base https://pro-api.coingecko.com/api/v3, key in the x-cg-pro-api-key header.
        $this->base = 'https://pro-api.coingecko.com/api/v3';
        $this->header = 'x-cg-pro-api-key';
        if (!am_is_cli()) {
            $this->timeout = 15;
            $this->tries = 2;
        }
    }

    /** API calls made today (UTC), split by source: "cli" for the collector, "web" for pages and the API. */
    public static function usage($day = null)
    {
        $f = AM_DATA . '/usage-' . ($day ? $day : gmdate('Y-m-d')) . '.json';
        $j = is_file($f) ? json_decode((string) @file_get_contents($f), true) : null;
        return is_array($j) ? $j + array('cli' => 0, 'web' => 0) : array('cli' => 0, 'web' => 0);
    }

    private static function countUsage($n)
    {
        if ($n <= 0) {
            return;
        }
        $f = AM_DATA . '/usage-' . gmdate('Y-m-d') . '.json';
        $fh = @fopen($f, 'c+');
        if (!$fh) {
            return;
        }
        if (flock($fh, LOCK_EX)) {
            $raw = stream_get_contents($fh);
            $j = $raw ? json_decode($raw, true) : null;
            if (!is_array($j)) {
                $j = array('cli' => 0, 'web' => 0);
            }
            $k = am_is_cli() || am_internal() === 'collector' ? 'cli' : 'web';
            $j[$k] = (isset($j[$k]) ? $j[$k] : 0) + $n;
            ftruncate($fh, 0);
            rewind($fh);
            fwrite($fh, json_encode($j));
            fflush($fh);
            flock($fh, LOCK_UN);
        }
        fclose($fh);
    }

    /** True when today's page and API traffic has used more calls than WEB_DAILY_CALLS (default 10000). */
    public static function webBudgetTight()
    {
        $u = self::usage();
        return $u['web'] > (int) am_env('WEB_DAILY_CALLS', 10000);
    }

    public function configured()
    {
        return $this->key !== '';
    }

    public function url($path, $params = array())
    {
        $q = $params ? '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986) : '';
        return $this->base . $path . $q;
    }

    /** Cached single GET. Throws ApiError when the request fails and nothing is cached. */
    public function get($path, $params = array(), $ttl = 60)
    {
        $ck = 'cg:' . $path . '?' . http_build_query($params);
        if ($ttl > 0) {
            $hit = Cache::get($ck, $ttl);
            if ($hit !== null) {
                return $hit;
            }
        }
        $res = $this->many(array('x' => array($path, $params)), 1);
        $r = $res['x'];
        if ($r['ok']) {
            if ($ttl > 0) {
                Cache::put($ck, $r['data']);
            }
            return $r['data'];
        }
        if ($ttl > 0) {
            $old = Cache::read($ck);
            if ($old) {
                return $old['v'];
            }
        }
        throw new ApiError($r['error'], $r['status']);
    }

    /**
     * Run many GETs in parallel. $reqs: key => array(path, params).
     * Returns key => array('ok', 'status', 'data', 'date', 'error').
     */
    public function many($reqs, $concurrency = 6, $maxTries = null)
    {
        if ($maxTries === null) {
            $maxTries = $this->tries;
        }
        $before = $this->calls;
        $out = array();
        if (!am_is_cli() && am_internal() !== 'collector' && $reqs) {
            // Page views and the public API share the key with the census collector, so they get a hard daily cap
            // (WEB_HARD_DAILY_CALLS, default 12000) and a per-visitor budget (300 calls per 10 minutes and 2,500 a day,
            // so one visitor can never use up the whole day's budget). Past either,
            // pages fall back to what is cached instead of calling Coingecko.
            $u = self::usage();
            $why = $u['web'] >= (int) am_env('WEB_HARD_DAILY_CALLS', 12000) ? 'Daily web budget used'
                : (am_internal() !== 'bot' && (!am_rate('cg', 300, 600, count($reqs)) || !am_rate('cgday', (int) am_env('WEB_VISITOR_DAILY_CALLS', 2500), 86400, count($reqs))) ? 'Too many new lookups from one visitor' : null);
            if ($why) {
                foreach ($reqs as $k => $r) {
                    $out[$k] = array('ok' => false, 'status' => 429, 'data' => null, 'date' => null, 'error' => $why);
                }
                return $out;
            }
        }
        $queue = array();
        foreach ($reqs as $k => $r) {
            $queue[] = array('k' => $k, 'url' => $this->url($r[0], isset($r[1]) ? $r[1] : array()), 'try' => 0);
        }
        $mh = curl_multi_init();
        $active = array();

        while ($queue || $active) {
            while ($queue && count($active) < $concurrency) {
                $job = array_shift($queue);
                $job['hdr'] = array();
                $ch = $this->handle($job['url'], $job);
                $active[(int) $ch] = array('ch' => $ch, 'job' => $job);
                curl_multi_add_handle($mh, $ch);
            }
            do {
                $st = curl_multi_exec($mh, $running);
            } while ($st === CURLM_CALL_MULTI_PERFORM);

            while ($info = curl_multi_info_read($mh)) {
                $ch = $info['handle'];
                $id = (int) $ch;
                if (!isset($active[$id])) {
                    continue;
                }
                $job = $active[$id]['job'];
                $body = curl_multi_getcontent($ch);
                $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $err = curl_error($ch);
                $hdr = isset($this->hdrs[$id]) ? $this->hdrs[$id] : array();
                unset($this->hdrs[$id]);
                curl_multi_remove_handle($mh, $ch);
                curl_close($ch);
                unset($active[$id]);
                $this->calls++;

                $retry = ($status === 429 || $status === 408 || $status >= 500 || $status === 0);
                if ($retry && $job['try'] + 1 < $maxTries) {
                    $job['try']++;
                    usleep((int) (min(8, pow(2, $job['try'])) * 400000));
                    $queue[] = $job;
                    continue;
                }
                $data = null;
                if ($body !== false && $body !== '') {
                    $data = json_decode($body, true);
                }
                $ok = $status >= 200 && $status < 300 && is_array($data);
                $msg = '';
                if (!$ok) {
                    $msg = $err ?: ('HTTP ' . $status);
                    if (is_array($data) && isset($data['status']['error_message'])) {
                        $msg .= ': ' . $data['status']['error_message'];
                    } elseif (is_array($data) && isset($data['error'])) {
                        $msg .= ': ' . (is_string($data['error']) ? $data['error'] : json_encode($data['error']));
                    }
                }
                $out[$job['k']] = array(
                    'ok' => $ok,
                    'status' => $status,
                    'data' => $ok ? $data : null,
                    'date' => isset($hdr['date']) ? strtotime($hdr['date']) : null,
                    'error' => $msg,
                );
            }
            if ($running) {
                curl_multi_select($mh, 0.25);
            }
        }
        curl_multi_close($mh);
        self::countUsage($this->calls - $before);
        return $out;
    }

    private $hdrs = array();

    private function handle($url, $job)
    {
        $ch = curl_init($url);
        $id = (int) $ch;
        $this->hdrs[$id] = array();
        $self = $this;
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => min(10, $this->timeout),
            CURLOPT_ENCODING => '',
            CURLOPT_HTTPHEADER => array(
                $this->header . ': ' . $this->key,
                'accept: application/json',
                'user-agent: Aftermint/' . AM_VERSION,
            ),
            CURLOPT_HEADERFUNCTION => function ($c, $line) use ($self, $id) {
                $p = strpos($line, ':');
                if ($p !== false) {
                    $self->setHdr($id, strtolower(trim(substr($line, 0, $p))), trim(substr($line, $p + 1)));
                }
                return strlen($line);
            },
        ));
        return $ch;
    }

    public function setHdr($id, $name, $value)
    {
        $this->hdrs[$id][$name] = $value;
    }
}
