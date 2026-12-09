<?php
// File cache for API responses and computed aggregates. Stale entries can still be served
// when Coingecko is slow or unreachable, so pages degrade instead of breaking.

class Cache
{
    public static function file($key)
    {
        if (strpos($key, 'cg:') === 0) {
            $h = md5($key);
            $dir = AM_DATA . '/cache/cg/' . substr($h, 0, 2);
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            return $dir . '/' . $h . '.json';
        }
        return AM_DATA . '/cache/' . preg_replace('/[^a-z0-9_\-\.]/i', '_', $key) . '.json';
    }

    /** Returns array('t' => written_at, 'v' => value) or null. */
    public static function read($key)
    {
        $f = self::file($key);
        if (!is_file($f)) {
            return null;
        }
        $raw = @file_get_contents($f);
        if ($raw === false || $raw === '') {
            return null;
        }
        $d = json_decode($raw, true);
        return is_array($d) && isset($d['t']) ? $d : null;
    }

    public static function get($key, $maxAge)
    {
        $d = self::read($key);
        if ($d && (time() - $d['t']) <= $maxAge) {
            return $d['v'];
        }
        return null;
    }

    public static function put($key, $value)
    {
        $f = self::file($key);
        $tmp = $f . '.' . getmypid() . '.tmp';
        $json = json_encode(array('t' => time(), 'v' => $value), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
        if (@file_put_contents($tmp, $json) !== false) {
            if (!@rename($tmp, $f)) {
                @unlink($f);
                @rename($tmp, $f);
            }
        }
    }

    /**
     * Fresh value if younger than $ttl, else compute. If computing throws, serve the stale value
     * (marked with '_stale' when it is an array) and rethrow only when nothing is cached.
     */
    public static function remember($key, $ttl, $fn)
    {
        $d = self::read($key);
        if ($d && (time() - $d['t']) <= $ttl) {
            return $d['v'];
        }
        try {
            $v = call_user_func($fn);
            self::put($key, $v);
            return $v;
        } catch (Throwable $ex) {
            if ($d) {
                $v = $d['v'];
                if (is_array($v)) {
                    $v['_stale'] = true;
                    $v['_stale_since'] = $d['t'];
                }
                return $v;
            }
            throw $ex;
        }
    }

    public static function age($key)
    {
        $d = self::read($key);
        return $d ? time() - $d['t'] : null;
    }
}
