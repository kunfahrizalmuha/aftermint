<?php

/**
 * More market views on Coingecko data: real-world assets on Solana, Solana against other chains, the narrative map
 * of every Coingecko category, a transparent market mood index, what moved SOL today, a correlation matrix and the
 * treasury league of SOL, BTC and ETH companies.
 */
class Explore
{
    private static function c($k)
    {
        $d = Cache::read($k);
        return $d ? $d['v'] : null;
    }

    // ------------------------------------------------------------------ RWA on Solana

    public static $RWA_TYPES = array(
        'stocks' => array('Tokenized stocks', array('tokenized-stock', 'xstocks-ecosystem', 'tokenized-pre-ipo-stocks', 'tokenized-exchange-traded-funds-etfs', 'prestocks-ecosystem', 'remora-markets-tokenized-rstocks'), 'var(--s1)'),
        'treasuries' => array('Treasuries and money funds', array('tokenized-treasuries', 'tokenized-t-bills', 'tokenized-money-market-fund-mmfs'), 'var(--s6)'),
        'commodities' => array('Gold and commodities', array('tokenized-gold', 'tokenized-silver', 'tokenized-commodities'), 'var(--s4)'),
        'credit' => array('Credit', array('tokenized-credit', 'tokenized-private-credit'), 'var(--s7)'),
    );

    public static function rwa()
    {
        return Cache::remember('rwa_v3', 10800, function () {
            return Explore::buildRwa();
        });
    }

    public static function buildRwa()
    {
        $cg = CoinGecko::instance();
        $reqs = array('all1' => array('/coins/markets', array('vs_currency' => 'usd', 'category' => 'real-world-assets-rwa', 'per_page' => 250, 'page' => 1, 'price_change_percentage' => '7d,30d')));
        foreach (self::$RWA_TYPES as $k => $t) {
            foreach ($t[1] as $i => $cat) {
                $reqs[$k . ':' . $i] = array('/coins/markets', array('vs_currency' => 'usd', 'category' => $cat, 'per_page' => 250, 'page' => 1, 'price_change_percentage' => '7d,30d'));
            }
        }
        $res = $cg->many($reqs, 6);
        $coins = array();
        $type = array();
        foreach ($res as $key => $r) {
            if (!$r['ok'] || !is_array($r['data'])) {
                continue;
            }
            $k = strpos($key, ':') !== false ? substr($key, 0, strpos($key, ':')) : null;
            foreach ($r['data'] as $c) {
                $coins[$c['id']] = $c;
                if ($k && !isset($type[$c['id']])) {
                    $type[$c['id']] = $k;
                }
            }
        }
        $addr = CoinIndex::solAddresses();
        $cands = array();
        foreach ($coins as $id => $c) {
            // Dollar stablecoins are counted on the stablecoins page; here only assets that track something real.
            if (isset($addr[$id]) && (float) $c['market_cap'] >= 1e5 && !preg_match('/^(usdc|usdt|pyusd|usds|usd1|usdg)$/i', (string) $c['symbol'])) {
                $cands[$addr[$id]] = $c;
            }
        }
        $onchain = array();
        $reqs = array();
        foreach (array_chunk(array_keys($cands), 30) as $i => $chunk) {
            $reqs['t' . $i] = array('/onchain/networks/solana/tokens/multi/' . implode(',', $chunk), array());
        }
        foreach ($reqs ? $cg->many($reqs, 4) : array() as $r) {
            if ($r['ok'] && !empty($r['data']['data'])) {
                foreach ($r['data']['data'] as $t) {
                    $onchain[$t['attributes']['address']] = $t['attributes'];
                }
            }
        }
        $rows = array();
        $byType = array();
        foreach (self::$RWA_TYPES as $k => $t) {
            $byType[$k] = array('key' => $k, 'name' => $t[0], 'color' => $t[2], 'usd' => 0.0, 'n' => 0, 'vol' => 0.0);
        }
        $byType['other'] = array('key' => 'other', 'name' => 'Platforms and other RWA tokens', 'color' => 'var(--dead)', 'usd' => 0.0, 'n' => 0, 'vol' => 0.0);
        $tot = 0.0;
        $totAll = 0.0;
        foreach ($coins as $c) {
            $totAll += (float) $c['market_cap'];
        }
        foreach ($cands as $mint => $c) {
            if (!isset($onchain[$mint])) {
                continue;
            }
            $a = $onchain[$mint];
            $supply = isset($a['normalized_total_supply']) ? (float) $a['normalized_total_supply'] : null;
            $price = (float) $c['current_price'];
            if (!$supply || $price <= 0) {
                continue;
            }
            // Onchain supply can include tokens that are minted but not circulating, so the value on Solana is the
            // share of the coin's total supply that sits on Solana, applied to its market cap. It never exceeds the cap.
            $mc = (float) $c['market_cap'];
            $totalSupply = isset($c['total_supply']) ? (float) $c['total_supply'] : 0.0;
            $solShare = $totalSupply > 0 ? min(1.0, $supply / $totalSupply) : null;
            $usd = $solShare !== null ? $solShare * $mc : min($supply * $price, $mc);
            if ($usd < 1e4) {
                continue;
            }
            $k = isset($type[$c['id']]) ? $type[$c['id']] : 'other';
            $dexVol = isset($a['volume_usd']['h24']) ? (float) am_num($a['volume_usd']['h24']) : 0.0;
            $rows[] = array('id' => $c['id'], 'symbol' => strtoupper(Display::safeSymbol((string) $c['symbol'], (string) $c['name'])), 'name' => Display::safeName((string) $c['name']), 'image' => (string) $c['image'], 'type' => $k,
                'type_name' => $byType[$k]['name'], 'color' => $byType[$k]['color'], 'usd' => $usd, 'mcap' => $mc, 'share' => $mc > 0 ? min(1, $usd / $mc) : null, 'sol_supply' => $supply,
                'price' => $price, 'ch7' => isset($c['price_change_percentage_7d_in_currency']) ? (float) $c['price_change_percentage_7d_in_currency'] / 100 : null,
                'ch30' => isset($c['price_change_percentage_30d_in_currency']) ? (float) $c['price_change_percentage_30d_in_currency'] / 100 : null, 'dex_vol' => $dexVol);
            $byType[$k]['usd'] += $usd;
            $byType[$k]['n']++;
            $byType[$k]['vol'] += $dexVol;
            $tot += $usd;
        }
        usort($rows, function ($a, $b) { return $b['usd'] < $a['usd'] ? -1 : 1; });
        $byType = array_values(array_filter($byType, function ($t) { return $t['n'] > 0; }));
        // Real asset types by size; the catch-all bucket always last.
        usort($byType, function ($a, $b) { return ($a['key'] === 'other') !== ($b['key'] === 'other') ? ($a['key'] === 'other' ? 1 : -1) : ($b['usd'] < $a['usd'] ? -1 : 1); });
        Snapshot::put('rwa', array('total' => round($tot), 'tokens' => count($rows)));
        return array('updated' => time(), 'total' => $tot, 'all_rwa' => $totAll, 'share' => $totAll > 0 ? $tot / $totAll : null, 'types' => $byType, 'rows' => $rows,
            'history' => Snapshot::history('rwa', 120));
    }

    // ------------------------------------------------------------------ Solana against other chains

    public static $CHAINS = array('solana' => 'Solana', 'eth' => 'Ethereum', 'base' => 'Base', 'bsc' => 'BNB Chain', 'arbitrum' => 'Arbitrum', 'sui-network' => 'Sui');
    public static $L1 = array('solana' => 'SOL', 'ethereum' => 'ETH', 'binancecoin' => 'BNB', 'sui' => 'SUI', 'avalanche-2' => 'AVAX', 'the-open-network' => 'TON', 'tron' => 'TRX', 'cardano' => 'ADA', 'aptos' => 'APT', 'near' => 'NEAR', 'hyperliquid' => 'HYPE');

    public static function chains()
    {
        return Cache::remember('chains_v1', 3600, function () {
            return Explore::buildChains();
        });
    }

    public static function buildChains()
    {
        $cg = CoinGecko::instance();
        $reqs = array('l1' => array('/coins/markets', array('vs_currency' => 'usd', 'ids' => implode(',', array_keys(self::$L1)), 'price_change_percentage' => '24h,7d,30d,1y')));
        foreach (self::$CHAINS as $net => $name) {
            for ($p = 1; $p <= 5; $p++) {
                $reqs[$net . ':' . $p] = array('/onchain/networks/' . $net . '/pools', array('sort' => 'h24_volume_usd_desc', 'page' => $p));
            }
        }
        $res = $cg->many($reqs, 6);
        $chains = array();
        foreach (self::$CHAINS as $net => $name) {
            $chains[$net] = array('net' => $net, 'name' => $name, 'vol' => 0.0, 'txs' => 0, 'traders' => 0, 'pools' => 0, 'new' => 0, 'reserve' => 0.0);
        }
        foreach ($res as $key => $r) {
            if ($key === 'l1' || !$r['ok'] || empty($r['data']['data'])) {
                continue;
            }
            $net = substr($key, 0, strpos($key, ':'));
            foreach ($r['data']['data'] as $p) {
                $a = $p['attributes'];
                $chains[$net]['vol'] += (float) am_num($a['volume_usd']['h24']);
                $chains[$net]['txs'] += (int) $a['transactions']['h24']['buys'] + (int) $a['transactions']['h24']['sells'];
                $chains[$net]['traders'] += isset($a['transactions']['h24']['unique_traders']) ? (int) $a['transactions']['h24']['unique_traders'] : 0;
                $chains[$net]['reserve'] += (float) am_num($a['reserve_in_usd']);
                $chains[$net]['pools']++;
                if (am_ts($a['pool_created_at']) > time() - 86400) {
                    $chains[$net]['new']++;
                }
            }
        }
        $tot = 0.0;
        foreach ($chains as $c) {
            $tot += $c['vol'];
        }
        foreach ($chains as &$c) {
            $c['share'] = $tot > 0 ? $c['vol'] / $tot : null;
            $c['avg_trade'] = $c['txs'] ? $c['vol'] / $c['txs'] : null;
        }
        unset($c);
        uasort($chains, function ($a, $b) { return $b['vol'] < $a['vol'] ? -1 : 1; });
        $l1 = array();
        if ($res['l1']['ok']) {
            foreach ($res['l1']['data'] as $x) {
                $g = function ($k) use ($x) { return isset($x[$k]) && $x[$k] !== null ? (float) $x[$k] / 100 : null; };
                $l1[] = array('id' => $x['id'], 'symbol' => strtoupper($x['symbol']), 'name' => $x['name'], 'image' => $x['image'], 'mcap' => (float) $x['market_cap'], 'vol' => (float) $x['total_volume'],
                    'ch24' => $g('price_change_percentage_24h_in_currency'), 'ch7' => $g('price_change_percentage_7d_in_currency'), 'ch30' => $g('price_change_percentage_30d_in_currency'), 'ch1y' => $g('price_change_percentage_1y_in_currency'),
                    'turnover' => (float) $x['market_cap'] > 0 ? (float) $x['total_volume'] / (float) $x['market_cap'] : null);
            }
            usort($l1, function ($a, $b) { return $b['mcap'] < $a['mcap'] ? -1 : 1; });
        }
        $sol = isset($chains['solana']) ? $chains['solana'] : null;
        Snapshot::put('chains', array('sol_share' => $sol ? $sol['share'] : null, 'total' => round($tot)));
        return array('updated' => time(), 'chains' => array_values($chains), 'total' => $tot, 'l1' => $l1, 'history' => Snapshot::history('chains', 120));
    }

    // ------------------------------------------------------------------ narratives across crypto

    public static function narratives()
    {
        return Cache::remember('narratives_v2', 3600, function () {
            $cats = CoinGecko::instance()->get('/coins/categories', array(), 0);
            $rows = array();
            foreach ($cats as $c) {
                if (empty($c['market_cap']) || (float) $c['market_cap'] < 5e7 || $c['market_cap_change_24h'] === null) {
                    continue;
                }
                // Chain ecosystems and portfolios describe where coins live or who owns them, not a narrative.
                if (preg_match('/ecosystem|portfolio|index|binance-alpha|launchpool|launchpad|made-in|-hodl|alleged|stablecoin|wrapped|bridged|liquid-staking|exchange-based|gmci|smart-contract-platform|layer-1|layer-0|proof-of-work|proof-of-stake|centralized-exchange|crypto-backed|tokenized-assets$|^base-native/i', $c['id'])) {
                    continue;
                }
                $rows[] = array('id' => $c['id'], 'name' => (string) $c['name'], 'mcap' => (float) $c['market_cap'], 'ch24' => (float) $c['market_cap_change_24h'] / 100,
                    'vol' => isset($c['volume_24h']) ? (float) $c['volume_24h'] : 0.0, 'top' => isset($c['top_3_coins_id']) ? $c['top_3_coins_id'] : array(),
                    'solana' => (bool) preg_match('/solana|pump-fun|bonk|raydium|jupiter|meteora/i', $c['id'] . ' ' . $c['name']));
            }
            usort($rows, function ($a, $b) { return $b['mcap'] < $a['mcap'] ? -1 : 1; });
            $up = 0;
            foreach ($rows as $r) {
                if ($r['ch24'] > 0) {
                    $up++;
                }
            }
            return array('updated' => time(), 'rows' => $rows, 'up' => $up, 'count' => count($rows));
        });
    }

    // ------------------------------------------------------------------ market mood

    /**
     * A 0 to 100 reading of the Solana market from five published inputs, each scaled to 0 to 100 and averaged.
     * Every input is shown, so the number can be checked and argued with.
     */
    public static function mood()
    {
        $s = Sectors::cached();
        $season = $s ? Season::data() : null;
        $perps = self::c('perps_v1');
        $pools = self::c('pools_v1');
        $b = Stats::board();
        $parts = array();
        $clamp = function ($v) { return max(0, min(100, $v)); };
        if ($s && !empty($s['sol']['spark'])) {
            $sp = $s['sol']['spark'];
            $avg = array_sum($sp) / count($sp);
            $last = end($sp);
            $dev = $avg > 0 ? $last / $avg - 1 : 0;
            $parts[] = array('key' => 'trend', 'name' => 'SOL trend', 'value' => $clamp(50 + $dev * 500), 'raw' => fmt_chg($dev, 1) . ' against its 7 day average',
                'why' => 'Price above its recent average means buyers are in control; 10% above reads 100, 10% below reads 0.');
        }
        if ($season && $season['windows'][7]) {
            $parts[] = array('key' => 'breadth', 'name' => 'Breadth', 'value' => (float) $season['windows'][7]['index'], 'raw' => $season['windows'][7]['beat'] . ' of ' . $season['windows'][7]['n'] . ' top tokens beat SOL this week',
                'why' => 'When most tokens outperform SOL, risk appetite is spreading; the 7 day season index.');
        }
        if ($s) {
            $n = 0;
            $up = 0;
            foreach ($s['rows'] as $r) {
                if ($r['mcap'] >= 5e6 && $r['ch24'] !== null) {
                    $n++;
                    if ($r['ch24'] > 0) {
                        $up++;
                    }
                }
            }
            if ($n) {
                $parts[] = array('key' => 'today', 'name' => 'Up today', 'value' => $up / $n * 100, 'raw' => $up . ' of ' . $n . ' Solana tokens up in 24 h',
                    'why' => 'The share of tokens with $5M+ market cap that rose in the last 24 hours.');
            }
        }
        if ($perps) {
            foreach ($perps['coins'] as $c) {
                if ($c['id'] === 'solana' && $c['funding'] !== null) {
                    $parts[] = array('key' => 'funding', 'name' => 'Leverage', 'value' => $clamp(50 + $c['funding'] * 2500), 'raw' => 'SOL funding ' . number_format($c['funding'], 4) . '% per interval',
                        'why' => 'Positive funding means longs pay to stay long (greed); negative means shorts pay (fear). 0.02% reads 100.');
                }
            }
        }
        if ($b && empty($b['empty'])) {
            $e = Early::day(gmdate('Y-m-d'));
            $wk = $b['ranges']['week'];
            $perDay = $wk['all']['n'] / max(1, $wk['slices'] / 96);
            if ($e && $e['windows'] >= 8 && $perDay > 0) {
                $todayRate = $e['n'] / ($e['windows'] / 96);
                $parts[] = array('key' => 'launches', 'name' => 'Launch activity', 'value' => $clamp(50 + ($todayRate / $perDay - 1) * 100), 'raw' => 'about ' . fmt_int(round($todayRate)) . ' launches a day today, against ' . fmt_int(round($perDay)) . ' in the measured week',
                    'why' => 'More launches than usual is a sign of speculation; 50% above the measured week reads 100.');
            }
        }
        if (!$parts) {
            return null;
        }
        $score = 0.0;
        foreach ($parts as $p) {
            $score += $p['value'];
        }
        $score = round($score / count($parts));
        $label = $score >= 75 ? 'Greedy' : ($score >= 55 ? 'Warm' : ($score > 45 ? 'Neutral' : ($score > 25 ? 'Cautious' : 'Fearful')));
        Snapshot::put('mood', array('score' => $score));
        return array('updated' => time(), 'score' => $score, 'label' => $label, 'parts' => $parts, 'history' => Snapshot::history('mood', 120));
    }

    // ------------------------------------------------------------------ what moved SOL today

    public static function today()
    {
        return Cache::remember('today_v1', 900, function () {
            $cg = CoinGecko::instance();
            $res = $cg->many(array(
                'mk' => array('/coins/markets', array('vs_currency' => 'usd', 'ids' => 'solana,bitcoin,ethereum', 'price_change_percentage' => '1h,24h,7d')),
                'sol' => array('/coins/solana/market_chart', array('vs_currency' => 'usd', 'days' => 90, 'interval' => 'daily')),
                'btc' => array('/coins/bitcoin/market_chart', array('vs_currency' => 'usd', 'days' => 90, 'interval' => 'daily')),
                'g' => array('/global', array()),
            ), 4);
            if (!$res['mk']['ok']) {
                throw new ApiError('Markets failed', 0);
            }
            $m = array();
            foreach ($res['mk']['data'] as $x) {
                $m[$x['id']] = $x;
            }
            $r24 = function ($id) use ($m) { return isset($m[$id]['price_change_percentage_24h_in_currency']) ? (float) $m[$id]['price_change_percentage_24h_in_currency'] / 100 : null; };
            // Beta of SOL to BTC from 90 daily returns.
            $beta = null;
            if ($res['sol']['ok'] && $res['btc']['ok']) {
                $ps = array();
                foreach ($res['sol']['data']['prices'] as $p) { $ps[gmdate('Y-m-d', (int) ($p[0] / 1000))] = (float) $p[1]; }
                $pb = array();
                foreach ($res['btc']['data']['prices'] as $p) { $pb[gmdate('Y-m-d', (int) ($p[0] / 1000))] = (float) $p[1]; }
                $days = array_values(array_intersect(array_keys($ps), array_keys($pb)));
                $a = array();
                $bb = array();
                for ($i = 1; $i < count($days); $i++) {
                    if ($ps[$days[$i - 1]] > 0 && $pb[$days[$i - 1]] > 0) {
                        $a[] = log($ps[$days[$i]] / $ps[$days[$i - 1]]);
                        $bb[] = log($pb[$days[$i]] / $pb[$days[$i - 1]]);
                    }
                }
                $n = count($a);
                if ($n > 30) {
                    $ma = array_sum($a) / $n;
                    $mb = array_sum($bb) / $n;
                    $cov = 0.0;
                    $vb = 0.0;
                    for ($i = 0; $i < $n; $i++) {
                        $cov += ($a[$i] - $ma) * ($bb[$i] - $mb);
                        $vb += ($bb[$i] - $mb) * ($bb[$i] - $mb);
                    }
                    $beta = $vb > 0 ? $cov / $vb : null;
                }
            }
            $sol = $r24('solana');
            $btc = $r24('bitcoin');
            $eth = $r24('ethereum');
            $market = $res['g']['ok'] && isset($res['g']['data']['data']['market_cap_change_percentage_24h_usd']) ? (float) $res['g']['data']['data']['market_cap_change_percentage_24h_usd'] / 100 : null;
            $expected = $beta !== null && $btc !== null ? $beta * $btc : null;
            $own = $expected !== null && $sol !== null ? $sol - $expected : null;
            $sec = Sectors::cached();
            $sectors = array();
            if ($sec) {
                foreach ($sec['sectors'] as $s) {
                    if ($s['key'] !== 'other' && $s['ret24'] !== null) {
                        $sectors[] = array('name' => $s['name'], 'color' => $s['color'], 'ret24' => $s['ret24']);
                    }
                }
                usort($sectors, function ($a, $b) { return $b['ret24'] < $a['ret24'] ? -1 : 1; });
            }
            return array('updated' => time(), 'sol' => $sol, 'btc' => $btc, 'eth' => $eth, 'market' => $market, 'beta' => $beta, 'expected' => $expected, 'own' => $own,
                'sol_price' => isset($m['solana']) ? (float) $m['solana']['current_price'] : null, 'sol_1h' => isset($m['solana']['price_change_percentage_1h_in_currency']) ? (float) $m['solana']['price_change_percentage_1h_in_currency'] / 100 : null,
                'sol_7d' => isset($m['solana']['price_change_percentage_7d_in_currency']) ? (float) $m['solana']['price_change_percentage_7d_in_currency'] / 100 : null, 'sectors' => $sectors);
        });
    }

    // ------------------------------------------------------------------ correlation matrix

    public static function correlations()
    {
        $s = Sectors::cached();
        if (!$s) {
            return null;
        }
        // Bitcoin and ether come with the universe, fetched in the same batch; without them the matrix is Solana only.
        $extra = isset($s['majors']) ? $s['majors'] : array();
        $rows = $s['rows'];
        usort($rows, function ($a, $b) { return $b['mcap'] < $a['mcap'] ? -1 : 1; });
        $series = array();
        if (!empty($extra['bitcoin'])) {
            $series[] = array('id' => 'bitcoin', 'symbol' => 'BTC', 'spark' => $extra['bitcoin']);
        }
        if (!empty($extra['ethereum'])) {
            $series[] = array('id' => 'ethereum', 'symbol' => 'ETH', 'spark' => $extra['ethereum']);
        }
        if (!empty($s['sol']['spark'])) {
            $series[] = array('id' => 'solana', 'symbol' => 'SOL', 'spark' => $s['sol']['spark']);
        }
        foreach ($rows as $r) {
            if (count($series) >= 18) {
                break;
            }
            if (!empty($r['spark']) && count($r['spark']) >= 40) {
                $series[] = array('id' => $r['id'], 'symbol' => $r['symbol'], 'spark' => $r['spark']);
            }
        }
        $ret = array();
        foreach ($series as $x) {
            // Only the regular 4-hour grid (42 points); the extra last point sits at an irregular step.
            $x['spark'] = array_slice($x['spark'], 0, 42);
            $r = array();
            for ($i = 1; $i < count($x['spark']); $i++) {
                $r[] = $x['spark'][$i - 1] > 0 ? log($x['spark'][$i] / $x['spark'][$i - 1]) : 0.0;
            }
            $ret[] = $r;
        }
        $n = count($series);
        $mat = array();
        for ($i = 0; $i < $n; $i++) {
            for ($j = 0; $j < $n; $j++) {
                $mat[$i][$j] = $i === $j ? 1.0 : self::corr($ret[$i], $ret[$j]);
            }
        }
        // Pairs that move together most and least among Solana tokens (not BTC, ETH, SOL).
        $pairs = array();
        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                if ($mat[$i][$j] !== null) {
                    $pairs[] = array($series[$i]['symbol'], $series[$j]['symbol'], $mat[$i][$j], in_array($series[$i]['id'], array('bitcoin', 'ethereum', 'solana'), true) || in_array($series[$j]['id'], array('bitcoin', 'ethereum', 'solana'), true));
                }
            }
        }
        $tok = array_values(array_filter($pairs, function ($p) { return !$p[3]; }));
        usort($tok, function ($a, $b) { return $b[2] < $a[2] ? -1 : 1; });
        $vals = array_map(function ($p) { return $p[2]; }, $tok);
        return array('updated' => $s['updated'], 'labels' => array_map(function ($x) { return array('id' => $x['id'], 'symbol' => $x['symbol']); }, $series), 'matrix' => $mat,
            'together' => array_slice($tok, 0, 5), 'apart' => array_slice(array_reverse($tok), 0, 5), 'median' => Snapshot::median($vals));
    }

    private static function corr($a, $b)
    {
        $n = min(count($a), count($b));
        if ($n < 20) {
            return null;
        }
        $a = array_slice($a, -$n);
        $b = array_slice($b, -$n);
        $ma = array_sum($a) / $n;
        $mb = array_sum($b) / $n;
        $c = 0.0;
        $va = 0.0;
        $vb = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $c += ($a[$i] - $ma) * ($b[$i] - $mb);
            $va += ($a[$i] - $ma) * ($a[$i] - $ma);
            $vb += ($b[$i] - $mb) * ($b[$i] - $mb);
        }
        return $va > 0 && $vb > 0 ? $c / sqrt($va * $vb) : null;
    }

    // ------------------------------------------------------------------ treasury league

    public static function treasuryLeague()
    {
        return Cache::remember('tleague_v1', 21600, function () {
            $cg = CoinGecko::instance();
            $res = $cg->many(array(
                'bitcoin' => array('/companies/public_treasury/bitcoin', array()),
                'ethereum' => array('/companies/public_treasury/ethereum', array()),
                'solana' => array('/companies/public_treasury/solana', array()),
                'px' => array('/simple/price', array('ids' => 'bitcoin,ethereum,solana', 'vs_currencies' => 'usd')),
            ), 4);
            $out = array();
            foreach (array('bitcoin' => 'BTC', 'ethereum' => 'ETH', 'solana' => 'SOL') as $id => $sym) {
                if (!$res[$id]['ok']) {
                    continue;
                }
                $d = $res[$id]['data'];
                $known = 0;
                $under = 0;
                $cost = 0.0;
                $value = 0.0;
                $held = 0.0;
                $top = array();
                foreach ($d['companies'] as $c) {
                    $entry = (float) $c['total_entry_value_usd'];
                    $cur = (float) $c['total_current_value_usd'];
                    if ($entry > 0 && $cur > 0) {
                        $known++;
                        $cost += $entry;
                        $value += $cur;
                        $held += (float) $c['total_holdings'];
                        if ($cur < $entry) {
                            $under++;
                        }
                    }
                    if (count($top) < 5) {
                        $top[] = array('name' => $c['name'], 'holdings' => (float) $c['total_holdings'], 'value' => $cur, 'pnl' => $entry > 0 ? $cur / $entry - 1 : null);
                    }
                }
                $out[] = array('id' => $id, 'symbol' => $sym, 'companies' => count($d['companies']), 'holdings' => (float) $d['total_holdings'], 'value' => (float) $d['total_value_usd'],
                    'supply_share' => isset($d['market_cap_dominance']) ? (float) $d['market_cap_dominance'] / 100 : null, 'known' => $known, 'under' => $under,
                    'pnl' => $cost > 0 ? $value / $cost - 1 : null, 'avg_cost' => $held > 0 ? $cost / $held : null,
                    'price' => $res['px']['ok'] && isset($res['px']['data'][$id]['usd']) ? (float) $res['px']['data'][$id]['usd'] : null, 'top' => $top);
            }
            return array('updated' => time(), 'assets' => $out);
        });
    }

    // ------------------------------------------------------------------ sector deep dive

    private static function byId($rows)
    {
        $o = array();
        foreach ($rows ?: array() as $r) {
            $o[$r['id']] = $r;
        }
        return $o;
    }

    public static function sector($key)
    {
        $s = Sectors::cached();
        if (!$s || !isset($s['sectors'][$key]) || $key === 'other') {
            return null;
        }
        $meta = $s['sectors'][$key];
        $risk = array();
        try {
            $rk = Research::risk();
            $risk = self::byId($rk ? $rk['rows'] : array());
        } catch (Throwable $ex) {
            am_log('sector risk: ' . $ex->getMessage());
        }
        $h = self::c('holders_v1');
        $hold = self::byId($h ? $h['rows'] : array());
        $hg = self::c('holdergrowth_v1');
        $grow = self::byId($hg ? $hg['rows'] : array());
        $rows = array();
        foreach ($s['rows'] as $r) {
            if ($r['sector'] !== $key) {
                continue;
            }
            $r['beta'] = isset($risk[$r['id']]) ? $risk[$r['id']]['beta'] : null;
            $r['corr'] = isset($risk[$r['id']]) ? $risk[$r['id']]['corr'] : null;
            $r['top10'] = isset($hold[$r['id']]) ? $hold[$r['id']]['top10'] : null;
            $r['holders'] = isset($hold[$r['id']]) ? $hold[$r['id']]['holders'] : (isset($grow[$r['id']]) ? $grow[$r['id']]['holders'] : null);
            $r['g30'] = isset($grow[$r['id']]) ? $grow[$r['id']]['g30'] : null;
            $r['float'] = $r['total'] > 0 && $r['circ'] > 0 ? min(1, $r['circ'] / $r['total']) : null;
            $rows[] = $r;
        }
        usort($rows, function ($a, $b) { return $b['mcap'] < $a['mcap'] ? -1 : 1; });
        $col = function ($k, $div = 1) use ($rows) {
            $o = array();
            foreach ($rows as $r) {
                if ($r[$k] !== null && $r['mcap'] >= 5e6) {
                    $o[] = $r[$k] / $div;
                }
            }
            return $o;
        };
        $sol7 = isset($s['sol']['ch7']) ? $s['sol']['ch7'] / 100 : null;
        $beat = 0;
        $n7 = 0;
        foreach ($rows as $r) {
            if ($r['ch7'] !== null && $r['mcap'] >= 5e6 && $sol7 !== null) {
                $n7++;
                if ($r['ch7'] / 100 > $sol7) {
                    $beat++;
                }
            }
        }
        $hist = array();
        foreach (Sectors::history() as $day => $sh) {
            if (isset($sh[$key])) {
                $hist[] = array(strtotime($day . ' UTC'), $sh[$key] * 100);
            }
        }
        $all = array();
        foreach ($s['sectors'] as $k => $x) {
            if ($k !== 'other') {
                $all[] = array('key' => $k, 'name' => $x['name'], 'color' => $x['color'], 'mcap' => $x['mcap']);
            }
        }
        usort($all, function ($a, $b) { return $b['mcap'] < $a['mcap'] ? -1 : 1; });
        $totalMcap = 0.0;
        foreach ($s['sectors'] as $x) {
            $totalMcap += $x['mcap'];
        }
        return array('updated' => $s['updated'], 'key' => $key, 'meta' => $meta, 'rows' => $rows, 'sol' => $s['sol'], 'sol7' => $sol7, 'beat' => $beat, 'n7' => $n7,
            'median_beta' => Snapshot::median($col('beta')), 'median_dd' => Snapshot::median($col('ath_chg', 100)), 'median_float' => Snapshot::median($col('float')),
            'median_top10' => Snapshot::median($col('top10')), 'share_now' => $totalMcap > 0 ? $meta['mcap'] / $totalMcap : null, 'history' => $hist, 'all' => $all);
    }

    // ------------------------------------------------------------------ token research report

    /** A written research note for one token, every sentence computed from Coingecko data. */
    public static function report($id)
    {
        $c = Coin::data($id);
        if (!$c || !empty($c['missing'])) {
            return $c;
        }
        $s = Sectors::cached();
        $row = null;
        $sector = null;
        $peers = array();
        if ($s) {
            foreach ($s['rows'] as $r) {
                if ($r['id'] === $id) {
                    $row = $r;
                }
            }
            if ($row && isset($s['sectors'][$row['sector']])) {
                $sector = $s['sectors'][$row['sector']];
                $sector['key'] = $row['sector'];
                foreach ($s['rows'] as $r) {
                    if ($r['sector'] === $row['sector']) {
                        $peers[] = $r;
                    }
                }
                usort($peers, function ($a, $b) { return $b['mcap'] < $a['mcap'] ? -1 : 1; });
            }
        }
        $risk = null;
        try {
            $rk = $s ? Research::risk() : null;
            $tmp = self::byId($rk ? $rk['rows'] : array());
            $risk = isset($tmp[$id]) ? $tmp[$id] : null;
        } catch (Throwable $ex) {
            $risk = null;
        }
        $hg = self::c('holdergrowth_v1');
        $tmp = self::byId($hg ? $hg['rows'] : array());
        $grow = isset($tmp[$id]) ? $tmp[$id] : null;
        $pp = self::c('perps_v1');
        $perp = null;
        if ($pp) {
            foreach ($pp['coins'] as $x) {
                if ($x['id'] === $id) {
                    $perp = $x;
                }
            }
        }
        $sym = $c['symbol'];
        $P = array();
        $watch = array();
        $chg = function ($x) { return Season::chg($x); };
        // 1. Who it is.
        $line = $c['name'] . ' (' . $sym . ')' . ($id === 'solana' ? ' is the native coin of the Solana blockchain, used to pay fees and to stake' : ($c['home_chain'] === 'solana' ? ' is a Solana-native token' : ' is a token with a Solana mint')) . ($sector ? ' in the ' . $sector['name'] . ' sector' : '')
            . ', worth ' . fmt_usd($c['mcap']) . ($c['rank'] ? ', number ' . $c['rank'] . ' on Coingecko by market cap' : '') . '.';
        if ($sector && $peers) {
            $pos = 0;
            foreach ($peers as $i => $r) {
                if ($r['id'] === $id) {
                    $pos = $i + 1;
                }
            }
            if ($pos) {
                $line .= ' It is the ' . ($pos > 1 ? self::ordinal($pos) . ' ' : '') . 'largest of ' . count($peers) . ' ' . $sector['name'] . ' tokens on Solana and ' . fmt_pct($sector['mcap'] > 0 ? $c['mcap'] / $sector['mcap'] : null) . ' of the sector.';
            }
        }
        $P[] = array('key' => 'who', 'title' => 'In one paragraph', 'text' => $line);
        // 2. Price.
        $t = 'Price ' . ($c['price'] >= 1 ? '$' . number_format($c['price'], 2) : '$' . rtrim(rtrim(number_format($c['price'], 8), '0'), '.')) . ': ' . $chg($c['ch24']) . ' in 24 hours, ' . $chg($c['ch7']) . ' in 7 days, ' . $chg($c['ch30']) . ' in 30 days'
            . ($c['ch1y'] !== null ? ' and ' . $chg($c['ch1y']) . ' in a year' : '') . '.';
        if ($c['ath'] && $c['ath_chg'] !== null) {
            $t .= ' It sits ' . fmt_pct(abs($c['ath_chg'])) . ' below its all-time high of $' . ($c['ath'] >= 1 ? number_format($c['ath'], 2) : rtrim(rtrim(number_format($c['ath'], 8), '0'), '.')) . ($c['ath_date'] ? ' from ' . gmdate('F Y', $c['ath_date']) : '')
                . ($c['ath_chg'] < -0.05 ? ', so it needs ' . fmt_chg(1 / (1 + $c['ath_chg']) - 1) . ' to get back' : ', close to the high') . '.';
            if ($c['ath_chg'] <= -0.9) {
                $watch[] = 'Down ' . fmt_pct(abs($c['ath_chg'])) . ' from its high: getting back means the price multiplying ' . number_format(1 / (1 + $c['ath_chg']), 0) . ' times.';
            }
        }
        $P[] = array('key' => 'price', 'title' => 'Price and trend', 'text' => $t);
        // 3. Against SOL over 90 days.
        if ($id !== 'solana' && !empty($c['vs_sol']['token']) && !empty($c['vs_sol']['sol'])) {
            $tk = end($c['vs_sol']['token']);
            $so = end($c['vs_sol']['sol']);
            $rel = $so[1] > 0 ? $tk[1] / $so[1] - 1 : null;
            $first = reset($c['vs_sol']['token']);
            $t = 'Since ' . gmdate('F j', $first[0]) . ', ' . $sym . ' is ' . $chg($tk[1] / 100 - 1) . ' while SOL is ' . $chg($so[1] / 100 - 1) . '.';
            if ($rel !== null) {
                $t .= abs($rel) < 0.03 ? ' It has moved with SOL.' : ($rel > 0 ? ' Holding it beat holding SOL by ' . fmt_pct($rel) . '.' : ' Holding SOL instead would have done ' . fmt_pct(-$rel / (1 + $rel)) . ' better.');
            }
            $P[] = array('key' => 'sol', 'title' => 'Against SOL, 90 days', 'text' => $t, 'rel' => $rel);
        }
        // 4. Risk.
        if ($risk) {
            $b = $risk['beta'];
            $t = 'This week ' . $sym . ' had a beta of ' . number_format($b, 2) . ' to SOL with a correlation of ' . number_format($risk['corr'], 2) . ': ';
            $t .= $risk['corr'] < 0.3 ? 'SOL explains little of what it does, it goes its own way.' : ($b >= 1.3 ? 'it amplifies SOL, a 1% SOL move came with about ' . number_format($b, 1) . '% in ' . $sym . ', in both directions.' : ($b <= 0.7 ? 'it moves less than SOL, a calmer holding.' : 'it moves about as much as SOL.'));
            $t .= ' Its typical daily move is ' . fmt_pct($risk['vol_day']) . '.';
            $P[] = array('key' => 'risk', 'title' => 'Risk', 'text' => $t);
            if ($b >= 1.8 && $risk['corr'] >= 0.5) {
                $watch[] = 'High beta (' . number_format($b, 2) . '): falls harder than SOL when SOL falls.';
            }
        }
        // 5. Supply.
        if ($c['circ'] && $c['total']) {
            $float = min(1, $c['circ'] / $c['total']);
            $t = fmt_pct_whole($float) . ' of the ' . self::big($c['total']) . ' tokens in existence circulate.';
            if ($c['fdv'] && $c['mcap'] > 0) {
                $ratio = $c['fdv'] / $c['mcap'];
                $t .= ' Fully diluted value is ' . fmt_usd($c['fdv']) . ', ' . number_format($ratio, 1) . ' times the market cap' . ($ratio > 1.05 ? ': ' . fmt_usd($c['fdv'] - $c['mcap']) . ' of tokens are still to reach the market.' : ', so nearly everything is already out.');
                if ($ratio >= 2) {
                    $watch[] = 'Supply overhang: only ' . fmt_pct_whole($float) . ' circulates, ' . fmt_usd($c['fdv'] - $c['mcap']) . ' still to come.';
                }
            }
            $t .= $c['max'] ? ' Maximum supply is capped at ' . self::big($c['max']) . '.' : ' There is no maximum supply.';
            $P[] = array('key' => 'supply', 'title' => 'Supply', 'text' => $t);
        }
        // 6. Holders.
        $o = isset($c['onchain']) ? $c['onchain'] : array();
        if (!empty($o['holders'])) {
            $t = fmt_int($o['holders']) . ' wallets hold ' . $sym . ' on Solana.';
            if (!empty($o['dist']['top10'])) {
                $top10 = $o['dist']['top10'] / 100;
                $t .= ' The 10 largest hold ' . fmt_pct_whole($top10) . ' of the supply' . ($top10 >= 0.5 ? ', a concentrated token: a few wallets can move the price.' : '.');
                if ($top10 >= 0.6) {
                    $watch[] = 'Concentration: the top 10 wallets hold ' . fmt_pct_whole($top10) . '.';
                }
            }
            if ($grow) {
                $t .= ' Holders ' . ($grow['g30'] >= 0 ? 'grew ' : 'fell ') . fmt_pct(abs($grow['g30'])) . ' in ' . (int) $grow['days'] . ' days while the price ' . ($grow['p30'] >= 0 ? 'rose ' : 'fell ') . fmt_pct(abs($grow['p30'])) . '.';
            }
            if (isset($o['mint_authority']) && $o['mint_authority'] === 'yes') {
                $t .= ' The mint authority is still enabled, so more tokens can be created.';
                $watch[] = 'Mint authority enabled: new tokens can still be minted.';
            }
            if (isset($o['freeze_authority']) && $o['freeze_authority'] === 'yes') {
                $t .= ' The freeze authority is enabled, so wallets can be frozen.';
            }
            $P[] = array('key' => 'holders', 'title' => 'Holders', 'text' => $t);
        }
        // 7. Liquidity.
        if (!empty($o['pools'])) {
            $vol = 0.0;
            $res = 0.0;
            foreach ($o['pools'] as $pl) {
                $vol += (float) $pl['vol24'];
                $res += (float) $pl['reserve'];
            }
            $topPool = $o['pools'][0];
            $t = 'Its top ' . count($o['pools']) . ' Solana pools traded ' . fmt_usd($vol) . ' in 24 hours on ' . fmt_usd($res) . ' of liquidity; the busiest is ' . $topPool['name'] . ' on ' . $topPool['dex'] . '.';
            $t .= ' All markets together traded ' . fmt_usd($c['vol']) . ', ' . fmt_pct($c['mcap'] > 0 ? $c['vol'] / $c['mcap'] : null) . ' of the market cap.';
            if ($c['mcap'] > 0 && $res / $c['mcap'] < 0.002) {
                $watch[] = 'Thin onchain liquidity: ' . fmt_usd($res) . ' in its top pools against a ' . fmt_usd($c['mcap']) . ' market cap.';
            }
            $P[] = array('key' => 'liquidity', 'title' => 'Liquidity', 'text' => $t);
        }
        // 8. Leverage.
        if ($perp) {
            $t = 'Perpetual futures on ' . count($perp['venues']) . ' exchanges hold ' . fmt_usd($perp['oi']) . ' of open interest, ' . fmt_pct($perp['oi_mcap']) . ' of the market cap.';
            if ($perp['funding'] !== null) {
                $t .= ' Funding is ' . number_format($perp['funding'], 4) . '%: ' . ($perp['funding'] > 0.01 ? 'longs pay shorts, leverage leans bullish.' : ($perp['funding'] < -0.005 ? 'shorts pay longs, traders lean bearish.' : 'close to neutral.'));
            }
            $P[] = array('key' => 'perps', 'title' => 'Leverage', 'text' => $t);
        }
        return array('updated' => $c['updated'], 'coin' => $c, 'sector' => $sector, 'paragraphs' => $P, 'watch' => $watch, 'risk' => $risk, 'peers' => array_slice($peers, 0, 6));
    }

    public static function reportMarkdown($r)
    {
        $c = $r['coin'];
        $md = '# ' . $c['name'] . ' (' . $c['symbol'] . '): research note' . "\n\n" . '_' . gmdate('F j, Y H:i', $r['updated']) . ' UTC. Every number from Coingecko data, written by Aftermint._' . "\n\n";
        foreach ($r['paragraphs'] as $p) {
            $md .= '## ' . $p['title'] . "\n\n" . $p['text'] . "\n\n";
        }
        if ($r['watch']) {
            $md .= "## What to watch\n\n";
            foreach ($r['watch'] as $w) {
                $md .= '- ' . $w . "\n";
            }
            $md .= "\n";
        }
        return $md . 'Source: ' . am_abs('/report/' . $c['id']) . "\n\nNot financial advice. Data provided by Coingecko.\n";
    }

    private static function ordinal($n)
    {
        if ($n === 1) {
            return '';
        }
        $s = array('th', 'st', 'nd', 'rd');
        $v = $n % 100;
        return $n . (isset($s[($v - 20) % 10]) ? $s[($v - 20) % 10] : (isset($s[$v]) ? $s[$v] : $s[0]));
    }

    private static function big($n)
    {
        if ($n >= 1e12) {
            return rtrim(rtrim(number_format($n / 1e12, 2), '0'), '.') . ' trillion';
        }
        if ($n >= 1e9) {
            return rtrim(rtrim(number_format($n / 1e9, 2), '0'), '.') . ' billion';
        }
        if ($n >= 1e6) {
            return rtrim(rtrim(number_format($n / 1e6, 1), '0'), '.') . ' million';
        }
        return fmt_int($n);
    }

    /** Collector step: keep the v1.9 datasets warm and write their daily snapshots (RWA, chains, mood). */
    public static function refresh()
    {
        $done = array();
        foreach (array('rwa', 'chains', 'narratives', 'treasuryLeague', 'today', 'mood') as $m) {
            try {
                call_user_func(array('Explore', $m));
                $done[] = $m;
            } catch (Throwable $ex) {
                am_log('explore ' . $m . ': ' . $ex->getMessage());
            }
        }
        return $done;
    }

    // ------------------------------------------------------------------ glossary

    /** Every term and short form used on the site, in plain words. Groups of [term, short form or '', meaning, page]. */
    public static function glossary()
    {
        return array(
            'Launches' => array(
                array('Launchpad', '', 'A site where anyone can create a token in a minute, such as Pump.fun, Meteora DBC (Dynamic Bonding Curve), Bags or letsbonk.fun.', '/launchpads'),
                array('Bonding curve', '', 'The launchpad\'s pricing formula: the price rises as people buy, until the token raises enough to move to a real DEX (decentralized exchange) pool.', '/survival'),
                array('Graduation', '', 'The moment a token fills its bonding curve and moves to an open DEX pool. Most tokens never graduate.', '/survival'),
                array('Half-life', '', 'The age at which half of a day\'s launches have stopped trading. A half-life of 2 h (2 hours) means half were dead two hours after launch.', '/survival'),
                array('Survival curve', '', 'The share of tokens still trading at each age after launch: 1 minute, 1 hour, 1 day, 3 days.', '/survival'),
                array('Census', '', 'Aftermint follows every launchpad token, not a sample: each 15 minute launch window is measured once it is 72 hours (3 days) old.', '/methodology'),
                array('Early read', '', 'A first look at a launch window about 2 hours after it closes, before the full 72 hour measurement.', '/daily'),
                array('Real liquidity', '', 'The money in a token\'s pools on day 3, counted only if the token still trades. Dead pools with stuck money count as zero.', '/methodology'),
                array('Batch trade', '', 'Hundreds of dead tokens trading in the same 10 minutes, usually a bot sweeping old pools. Flagged so it does not look like revival.', '/methodology'),
                array('Survival odds', '', 'The share of earlier tokens from the same launchpad and age that were still trading 3 days later. A base rate, not a prediction.', '/token'),
            ),
            'Prices and size' => array(
                array('Market cap', 'MC', 'Price times the tokens in circulation: what the market values the coin at today.', '/sectors'),
                array('Fully diluted valuation', 'FDV', 'Price times every token that can ever exist. The gap to market cap is supply still to come.', '/supply'),
                array('Circulating supply', 'float', 'Tokens that can trade today. Float is circulating supply as a share of all tokens.', '/supply'),
                array('Supply overhang', '', 'Value not circulating yet: FDV minus market cap. Unlocks can add selling pressure.', '/supply'),
                array('All-time high', 'ATH', 'The highest price ever recorded. ATL is the all-time low.', '/drawdowns'),
                array('Drawdown', '', 'How far the price is below its all-time high. A token down 90% needs to rise 900% (10x, ten times) to get back.', '/drawdowns'),
                array('Volume', 'Vol', 'The dollar value traded in a period, usually 24 h (24 hours).', '/volume'),
                array('Turnover', '', 'Volume divided by market cap or by liquidity: how many times the money changed hands.', '/chains'),
                array('Dominance', '', 'A coin\'s share of the whole crypto market cap.', '/dominance'),
                array('Percentage points', 'pts', 'The difference between two percentages: 10% to 12% is +2 pts, not +20%.', '/dominance'),
            ),
            'Research measures' => array(
                array('Beta', '', 'How much a token moves for each 1% move in a reference, such as SOL or bitcoin. Beta 2 means twice as much, both ways.', '/risk'),
                array('Correlation', 'corr', 'How reliably two prices move together, from -1 (opposite) to 1 (lockstep). 0 means unrelated.', '/correlations'),
                array('Volatility', '', 'The typical size of a daily move, from the spread of returns.', '/risk'),
                array('Season index', '', 'The share of the 50 largest Solana tokens that beat SOL over 7, 30 or 200 days. 75 or more is a token season (tokens beat SOL); 25 or less is a SOL season.', '/season'),
                array('Sector rotation', '', 'Money moving from one group of tokens to another, seen as changing shares of market cap.', '/sectors'),
                array('Narrative', '', 'A Coingecko category a coin trades on, such as AI agents or tokenized gold.', '/narratives'),
                array('Market mood', '', 'Aftermint\'s 0 to 100 reading of the Solana market from five published inputs.', '/mood'),
                array('Holder concentration', 'top 10', 'The share of supply held by the 10 largest wallets. Above 50% means a few wallets can move the price.', '/holders'),
                array('Holder growth', '', 'The change in wallets holding a token. With price: accumulation (holders up, price down), momentum (both up), distribution (holders down, price up), exit (both down).', '/holder-growth'),
                array('Wash trading', '', 'Trading with yourself to inflate volume. Signs: many trades from few wallets, volume far above liquidity.', '/volume'),
            ),
            'Trading and venues' => array(
                array('Decentralized exchange', 'DEX', 'An exchange that runs onchain as smart contracts, such as Orca, Raydium, Meteora or PumpSwap. DEXes is the plural.', '/dexes'),
                array('Centralized exchange', 'CEX', 'A company-run exchange such as Binance, Coinbase or OKX.', '/sol-markets'),
                array('Automated market maker', 'AMM', 'A pool that sets the price by formula from the tokens it holds.', '/dexes'),
                array('Liquidity pool', 'LP', 'Two tokens locked together so people can swap between them. Its reserve is the money in it.', '/dexes'),
                array('Total value locked', 'TVL', 'The money deposited in a protocol\'s contracts.', '/dexes'),
                array('Order book depth', 'depth', 'Money waiting to buy or sell within 2% of the price on an exchange.', '/sol-markets'),
                array('Perpetual futures', 'perps', 'Futures with no expiry, used for leverage. Their price is tied to spot by funding payments.', '/perps'),
                array('Open interest', 'OI', 'The value of futures positions still open.', '/perps'),
                array('Funding rate', 'funding', 'What longs pay shorts (or the reverse) each interval to keep perps near spot. Positive means longs are paying: traders lean bullish.', '/perps'),
                array('Basis', '', 'The gap between the futures price and the spot price.', '/perps'),
            ),
            'Assets' => array(
                array('Stablecoin', '', 'A token meant to hold a steady price, usually $1. Off peg means its price has moved away from $1.', '/stablecoins'),
                array('Liquid staking token', 'LST', 'Staked SOL wrapped in a token you can still trade, such as jitoSOL or mSOL. LSTs is the plural.', '/staking'),
                array('Annual percentage yield', 'APY', 'Yearly return with compounding. On the staking page it is implied from the LST\'s price against SOL.', '/staking'),
                array('Real-world assets', 'RWA', 'Stocks, treasury bills, gold, credit and other off-chain assets issued as tokens.', '/rwa'),
                array('Tokenized stock', 'xStocks', 'A token that tracks a listed share, such as TSLAx or NVDAx, backed by the share held by the issuer.', '/rwa'),
                array('Non-fungible token', 'NFT', 'A one-of-a-kind token, usually art or a collectible. Floor price is the cheapest listed item.', '/nfts'),
                array('Decentralized physical infrastructure', 'DePIN', 'Networks that pay tokens for real-world hardware, such as wireless hotspots or GPUs.', '/sectors'),
                array('Decentralized finance', 'DeFi', 'Lending, trading and yield run by smart contracts.', '/sectors'),
                array('Base chain', 'L1', 'A layer 1 blockchain with its own coin, such as Solana, Ethereum or Sui.', '/chains'),
                array('Mint authority', '', 'A key that can create more of a token. Freeze authority can freeze wallets. Both off is safer.', '/holders'),
                array('Token account', '', 'The small account Solana keeps for every token a wallet holds or ever held. It locks 0.0008 to 0.002 SOL of rent (older accounts hold more) until it is closed.', '/reclaim'),
                array('Rent', '', 'SOL locked in a Solana account so the network stores it. Closing an empty token account returns it to the owner.', '/reclaim'),
                array('Solana Action', '', 'A link that returns a ready-to-sign Solana transaction, so a button anywhere can trigger it. Aftermint\'s Reclaim is one.', '/reclaim'),
                array('Blink', '', 'Short for blockchain link: a Solana Action shown as a card with a button inside a post, a chat or a wallet.', '/reclaim'),
                array('Program-derived address', 'PDA', 'An account address owned by a program, such as a pool or a bonding curve. It sits off the ed25519 curve, so no one holds a private key for it.', '/survivors'),
                array('Risk read', '', 'Aftermint\'s 0 to 100 checklist for one token: census base rate, authorities, holder concentration, creator share, liquidity and flags, every point explained.', '/token'),
                array('Turnover', '', '24 hour volume divided by market cap: how much of a token changes hands in a day.', '/why'),
            ),
            'Companies' => array(
                array('Treasury company', '', 'A listed company that holds crypto on its balance sheet as a strategy.', '/treasury-league'),
                array('Cost basis', '', 'What a company paid for its coins, on average. Under water means the coins are worth less than that.', '/treasuries'),
                array('Break-even', '', 'The price a coin must reach for a holder to get back what it paid.', '/treasuries'),
                array('mNAV', 'mNAV', 'Market value of the company divided by the value of the crypto it holds. Below 1, the stock is worth less than its coins.', '/treasuries'),
                array('Profit and loss', 'PnL', 'The gain or loss on holdings against what was paid.', '/treasury-league'),
            ),
            'Units and short forms' => array(
                array('Time', 'sec, min, h, d, w, mo, y', 'second, minute, hour, day, week, month, year. 24 h is 24 hours; 7 d is 7 days; 2.4 min is 2.4 minutes. 1,200/h is 1,200 per hour.', ''),
                array('Money', 'K, M, B, T', 'thousand, million, billion, trillion. $1.2M is $1.2 million.', ''),
                array('Times', 'x', '1.5x is 1.5 times. On the chains page, volume / liquidity of 3.0x means the money changed hands 3 times in a day.', ''),
                array('Time zone', 'UTC', 'Coordinated Universal Time. Every time on the site is UTC; WIB (western Indonesia) is UTC+7.', ''),
                array('Files and feeds', 'CSV, JSON, RSS, PNG, MP4', 'CSV opens in a spreadsheet; JSON is data for code; RSS is a feed readers subscribe to; PNG is an image; MP4 and WebM are video.', '/docs'),
                array('Interfaces', 'API, MCP', 'API is the JSON interface for your own code. MCP (Model Context Protocol) lets AI assistants such as Claude query the data.', '/docs'),
                array('Coins', 'SOL, BTC, ETH, USD', 'Solana, bitcoin, ether, US dollars.', ''),
                array('Versus', 'vs', 'Compared with.', ''),
                array('Average', 'avg', 'The mean: the sum divided by the count. The median is the middle value, less affected by outliers.', ''),
            ),
        );
    }
}
