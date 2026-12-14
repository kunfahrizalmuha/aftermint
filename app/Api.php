<?php

class Api
{
    public static function dispatch($seg)
    {
        $name = isset($seg[0]) ? $seg[0] : '';
        $arg = isset($seg[1]) ? $seg[1] : '';
        try {
            switch ($name) {
                case 'board':
                    $b = Stats::board();
                    if (!$b) {
                        am_json(array('error' => 'The census has not produced data yet.'), 503);
                    }
                    am_json($b, 200, 60);
                    break;
                case 'live':
                    // The newest launches: the "new" column of the live board, kept for older clients.
                    $d = Trenches::data(array('new'));
                    $c = $d['columns']['new'];
                    $pools = array();
                    foreach ($c['cards'] as $x) {
                        $x['tx5m'] = $x['tx_m5'];
                        $pools[] = $x;
                    }
                    am_json(array('fetched' => $c['fetched'], 'stale' => !empty($c['stale']), 'pools' => $pools), 200, 15);
                    break;
                case 'trenches':
                    am_json(Trenches::data(), 200, 10);
                    break;
                case 'range':
                    am_json(Pages::rangeApi($arg, isset($_GET['view']) ? $_GET['view'] : 'home', isset($_GET['lp']) ? $_GET['lp'] : ''), 200, 120);
                    break;
                case 'summary':
                    am_json(Tools::survivalSummary(isset($_GET['range']) ? $_GET['range'] : 'day'), 200, 300);
                    break;
                case 'launchpads':
                    am_json(Tools::listLaunchpads(), 200, 300);
                    break;
                case 'launchpad':
                    am_json(Tools::launchpadStats($arg, isset($_GET['range']) ? $_GET['range'] : 'all'), 200, 300);
                    break;
                case 'odds':
                    am_json(Tools::survivalOdds(isset($_GET['launchpad']) ? $_GET['launchpad'] : '', isset($_GET['age']) ? (int) $_GET['age'] : 0, isset($_GET['horizon']) ? (int) $_GET['horizon'] : 86400), 200, 300);
                    break;
                case 'daily':
                    am_json(Tools::dailyNote($arg !== '' ? $arg : null), 200, 120);
                    break;
                case 'agent':
                    am_json(Agent::handle());
                    break;
                case 'market':
                    am_json(Market::context(), 200, 120);
                    break;
                case 'sectors':
                    am_json(Tools::sectorRotation(isset($_GET['sector']) ? $_GET['sector'] : ''), 200, 600);
                    break;
                case 'treasuries':
                    am_json(Tools::treasuryCompanies(isset($_GET['company']) ? $_GET['company'] : ''), 200, 1800);
                    break;
                case 'recap':
                    am_json(Tools::marketRecap(), 200, 300);
                    break;
                case 'coin':
                    $d = Coin::data($arg);
                    if (!$d || !empty($d['missing'])) {
                        am_json(array('error' => 'not_found', 'message' => 'No coin with that Coingecko id.'), 404);
                    }
                    am_json($d, 200, 600);
                    break;
                case 'nft':
                    $d = Nfts::detail($arg);
                    if (!$d || !empty($d['missing'])) {
                        am_json(array('error' => 'not_found', 'message' => 'No NFT collection with that Coingecko id.'), 404);
                    }
                    am_json($d, 200, 600);
                    break;
                case 'stablecoins':
                    am_json(Stables::data(), 200, 600);
                    break;
                case 'staking':
                    am_json(Staking::data(), 200, 600);
                    break;
                case 'perps':
                    am_json(Perps::data(), 200, 600);
                    break;
                case 'sol-markets':
                    am_json(SolMarkets::data(), 200, 600);
                    break;
                case 'dominance':
                    am_json(Dominance::data(), 200, 600);
                    break;
                case 'trending':
                    am_json(Trending::data(), 200, 600);
                    break;
                case 'listings':
                    am_json(Listings::data(), 200, 600);
                    break;
                case 'holders':
                    am_json(Holders::data(), 200, 600);
                    break;
                case 'candles':
                    am_json(TokenCheck::liveChart($arg), 200, 15);
                    break;
                case 'top-holders':
                    am_json(Flow::holders($arg), 200, 30);
                    break;
                case 'trades':
                    am_json(Flow::trades($arg, isset($_GET['min']) ? (int) $_GET['min'] : 10), 200, 5);
                    break;
                case 'rwa':
                    am_json(Tools::explore('rwa_on_solana'), 200, 1800);
                    break;
                case 'chains':
                    am_json(Tools::explore('chains_compare'), 200, 900);
                    break;
                case 'narratives':
                    am_json(Tools::explore('narratives'), 200, 900);
                    break;
                case 'mood':
                    am_json(Tools::explore('market_mood'), 200, 300);
                    break;
                case 'today':
                    am_json(Tools::explore('sol_today'), 200, 300);
                    break;
                case 'correlations':
                    am_json(Tools::explore('correlation_matrix'), 200, 900);
                    break;
                case 'treasury-league':
                    am_json(Tools::explore('treasury_league'), 200, 3600);
                    break;
                case 'glossary':
                    am_json(Tools::explore('glossary', array('term' => isset($_GET['q']) ? $_GET['q'] : '')), 200, 3600);
                    break;
                case 'sector':
                    am_json(Tools::explore('sector_deep_dive', array('sector' => $arg)), 200, 600);
                    break;
                case 'report':
                    am_json(Tools::explore('token_report', array('id' => $arg)), 200, 600);
                    break;
                case 'weekly':
                    $w = Weekly::data();
                    $w['markdown'] = Weekly::markdown($w);
                    unset($w['sector_mix']);
                    am_json($w, 200, 600);
                    break;
                case 'screener':
                    Sectors::data();
                    am_json(Research::screener(), 200, 600);
                    break;
                case 'risk':
                    Sectors::data();
                    am_json(Research::risk(), 200, 600);
                    break;
                case 'drawdowns':
                    Sectors::data();
                    am_json(Research::drawdowns(), 200, 600);
                    break;
                case 'holder-growth':
                    am_json(Research::holderGrowth(), 200, 1800);
                    break;
                case 'stories':
                    am_json(array_map(function ($s) { return array('slug' => $s['slug'], 'title' => $s['title'], 'dek' => $s['dek'], 'hero' => $s['hero'], 'url' => am_abs('/story/' . $s['slug']), 'chapters' => array_map(function ($c) { return array('title' => $c['title'], 'text' => $c['text'], 'means' => $c['means']); }, $s['chapters'])); }, Stories::index()), 200, 600);
                    break;
                case 'season':
                    am_json(Tools::seasonIndex(), 200, 600);
                    break;
                case 'dexes':
                    am_json(Tools::dexShare(), 200, 600);
                    break;
                case 'volume':
                    am_json(Tools::volumeCheck(isset($_GET['verdict']) ? $_GET['verdict'] : 'suspect'), 200, 600);
                    break;
                case 'supply':
                    am_json(Tools::supplyOverhang(), 200, 600);
                    break;
                case 'nfts':
                    am_json(Tools::nftMarket(), 200, 900);
                    break;
                case 'liquidity':
                    if ($arg !== '' && !Launchpads::bySlug($arg)) {
                        am_json(array('error' => 'not_found', 'message' => 'Unknown launchpad. The list is at /api/launchpads.'), 404);
                    }
                    am_json(Tools::liquidity(Stats::board(), $arg !== '' ? (int) Launchpads::bySlug($arg) : 0), 200, 900);
                    break;
                case 'token':
                    if (!am_is_solana_address($arg)) {
                        am_json(array('error' => 'invalid', 'message' => 'That is not a valid Solana address. It should be 32 to 44 letters and numbers.'), 400);
                    }
                    $r = TokenCheck::run($arg);
                    am_json($r, isset($r['error']) ? 404 : 200, 60);
                    break;
                case 'wallet':
                    if (!am_is_solana_address($arg)) {
                        am_json(array('error' => 'invalid', 'message' => 'That is not a valid Solana address. It should be 32 to 44 letters and numbers.'), 400);
                    }
                    $r = WalletCheck::run($arg);
                    am_json($r, isset($r['error']) ? 404 : 200, 60);
                    break;
                case 'check':
                    $q = isset($_GET['q']) ? trim($_GET['q']) : '';
                    am_json(array('type' => Pages::addressType($q)));
                    break;
                case 'cohort':
                    am_json(Tools::censusTokens(isset($_GET['date']) ? $_GET['date'] : '', isset($_GET['lp']) ? $_GET['lp'] : (isset($_GET['launchpad']) ? $_GET['launchpad'] : ''), isset($_GET['status']) ? $_GET['status'] : 'all', isset($_GET['page']) ? (int) $_GET['page'] : 1), 200, 120);
                    break;
                case 'thread':
                    $v = isset($_GET['v']) ? (int) $_GET['v'] : 0;
                    $t = Statements::thread(isset($_GET['topic']) ? (string) $_GET['topic'] : 'mix', $v ?: null, isset($_GET['date']) ? (string) $_GET['date'] : null);
                    if (!$t && isset($_GET['topic']) && $_GET['topic'] === 'day' && empty($_GET['date'])) {
                        am_json(array('error' => 'bad_request', 'message' => 'The day topic needs a launch day: add date=YYYY-MM-DD.'), 400);
                    }
                    if (!$t) {
                        am_json(array('error' => 'not_ready', 'message' => 'Not enough data for this topic yet. Try another topic or come back after the next collector run.'), 503);
                    }
                    am_json($t, 200, $v ? 120 : 0);
                    break;
                case 'statements':
                    $tp = isset($_GET['topic']) ? (string) $_GET['topic'] : 'mix';
                    $tops = Statements::topics();
                    if ($tp !== 'day' && !isset($tops[$tp])) {
                        throw new ToolError('Unknown topic. Use one of: ' . implode(', ', array_keys($tops)) . ', or day with ?date=YYYY-MM-DD.');
                    }
                    $list = Statements::listing($tp, isset($_GET['date']) ? (string) $_GET['date'] : null);
                    am_json(array('topic' => $tp, 'count' => count($list), 'statements' => $list, 'topics' => $tops, 'source' => 'Data provided by Coingecko, analysis by Aftermint'), 200, 120);
                    break;
                case 'statement':
                    $v = isset($_GET['v']) ? (int) $_GET['v'] : 0;
                    $one = Statements::one($v ?: null, isset($_GET['topic']) ? (string) $_GET['topic'] : 'mix');
                    if (!$one) {
                        am_json(array('error' => 'not_ready', 'message' => 'No statements yet.'), 503);
                    }
                    am_json($one, 200, $v ? 120 : 0);
                    break;
                case 'actions':
                    // Solana Action (Blink): GET describes it, POST {account} returns the transaction to sign.
                    Solana::actionHeaders();
                    $method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
                    if ($method === 'OPTIONS') {
                        http_response_code(200);
                        exit;
                    }
                    if ($arg !== 'reclaim' && !($arg === 'token' && isset($seg[2]) && am_is_solana_address($seg[2]))) {
                        am_json(array('message' => 'Unknown action. Try ' . am_abs('/api/actions/reclaim') . '.'), 404);
                    }
                    if ($method !== 'POST') {
                        if ($arg === 'token') {
                            try {
                                $meta = Solana::tokenActionMeta($seg[2]);
                            } catch (Throwable $ex) {
                                am_log('token action: ' . $ex->getMessage());
                                $meta = null;
                            }
                            if (!$meta) {
                                am_json(array('message' => 'Coingecko has no Solana token at this address.'), 404);
                            }
                            am_json($meta, 200, 120);
                        }
                        am_json(Solana::actionMeta(), 200, 300);
                    }
                    if (!am_rate('rpc', 60, 600)) {
                        am_json(array('message' => 'That is a lot of requests in a short time. Try again in a few minutes.'), 429);
                    }
                    $in = json_decode((string) file_get_contents('php://input'), true);
                    $acct = is_array($in) && isset($in['account']) && is_string($in['account']) ? trim($in['account']) : '';
                    if (!am_is_solana_address($acct)) {
                        am_json(array('message' => 'Send {"account": "<your Solana address>"} to get the transaction.'), 400);
                    }
                    try {
                        $tx = Solana::buildReclaim($acct);
                    } catch (ToolError $ex) {
                        am_json(array('message' => $ex->getMessage()), 422);
                    } catch (Throwable $ex) {
                        am_rethrow_busy($ex);
                        am_log('reclaim action: ' . $ex->getMessage());
                        am_json(array('message' => 'Solana RPC did not answer in time. Try again in a moment.'), 503);
                    }
                    if (!$tx) {
                        // Nothing to build for this wallet. Say where a real Reclaim transaction can still be inspected,
                        // so a tester with an empty wallet is not left without one.
                        $see = am_abs('/api/reclaim/preview/' . $acct);
                        am_json(array('message' => 'This wallet has no empty token accounts to close, so there is nothing to reclaim right now. To see exactly what a Reclaim transaction contains, open ' . $see . ' (it decodes one built for a public wallet that has empty accounts).',
                            'empty_accounts' => 0, 'inspect' => $see, 'mainnet_proof' => 'https://explorer.solana.com/tx/' . Solana::MAINNET_PROOF), 422);
                    }
                    am_json(array('type' => 'transaction', 'transaction' => $tx['transaction'], 'message' => $tx['message'], 'closes' => $tx['closes'], 'sol' => $tx['sol'], 'fee_sol' => $tx['fee_sol'], 'left_after' => $tx['left_after'], 'simulated' => $tx['simulated'], 'bytes' => $tx['bytes']));
                    break;
                case 'reclaim':
                    if ($arg === 'preview') {
                        // The Reclaim transaction for a wallet, decoded and checked; an example wallet's when it has none.
                        $who = isset($seg[2]) && $seg[2] !== '' ? $seg[2] : Solana::EXAMPLE_WALLETS[0];
                        if (!am_is_solana_address($who)) {
                            throw new ToolError('Pass a Solana wallet address: /api/reclaim/preview/{address}.');
                        }
                        if (!am_rate('rpc', 60, 600)) {
                            am_json(array('error' => 'busy', 'message' => 'That is a lot of requests in a short time. Try again in a few minutes.'), 429);
                        }
                        try {
                            am_json(Solana::preview($who));
                        } catch (ToolError $ex) {
                            throw $ex;
                        } catch (Throwable $ex) {
                            am_rethrow_busy($ex);
                            am_log('reclaim preview: ' . $ex->getMessage());
                            am_json(array('error' => 'rpc', 'message' => 'Solana RPC did not answer in time. Try again in a moment.'), 503);
                        }
                    }
                    if (!am_is_solana_address($arg)) {
                        throw new ToolError('Pass a Solana wallet address: /api/reclaim/{address}.');
                    }
                    try {
                        $fresh = !empty($_GET['fresh']);
                        if (!am_rate('rpc', 60, 600)) {
                            am_json(array('error' => 'busy', 'message' => 'That is a lot of scans in a short time. Try again in a few minutes.'), 429);
                        }
                        am_json(Solana::scan($arg, $fresh), 200, $fresh ? 0 : 15);
                    } catch (ToolError $ex) {
                        throw $ex;
                    } catch (Throwable $ex) {
                        am_rethrow_busy($ex);
                        am_log('reclaim scan: ' . $ex->getMessage());
                        am_json(array('error' => 'rpc', 'message' => 'Solana RPC did not answer in time. Try again in a moment.'), 503);
                    }
                    break;
                case 'solana':
                    if ($arg !== 'status') {
                        am_json(array('error' => 'not_found', 'message' => 'Use /api/solana/status?sig=...'), 404);
                    }
                    try {
                        if (!am_rate('status', 150, 600)) {
                            am_json(array('error' => 'busy', 'message' => 'Too many status checks. Try again in a minute.'), 429);
                        }
                        am_json(Solana::status(isset($_GET['sig']) ? (string) $_GET['sig'] : ''));
                    } catch (ToolError $ex) {
                        throw $ex;
                    } catch (Throwable $ex) {
                        am_rethrow_busy($ex);
                        am_json(array('error' => 'rpc', 'message' => 'Solana RPC did not answer. Still checking.'), 503);
                    }
                    break;
                case 'why':
                    $w = Why::data();
                    if (!$w) {
                        am_json(array('error' => 'not_ready', 'message' => 'The recap and sector data are still being built.'), 503);
                    }
                    am_json($w, 200, 300);
                    break;
                case 'changes':
                    $c = Changes::data();
                    $c['history'] = Changes::history(14);
                    am_json($c, 200, 300);
                    break;
                case 'creator':
                    if (!am_is_solana_address($arg)) {
                        throw new ToolError('Pass a Solana token address: /api/creator/{mint}.');
                    }
                    am_json(Creator::check($arg), 200, 600);
                    break;
                case 'survivor-holders':
                    $sv = Survivors::data(isset($_GET['date']) ? (string) $_GET['date'] : null);
                    if (!$sv) {
                        am_json(array('error' => 'not_ready', 'message' => 'No final census day yet.'), 503);
                    }
                    am_json($sv, 200, 600);
                    break;
                case 'search':
                    am_json(Search::query(isset($_GET['q']) ? (string) $_GET['q'] : ''), 200, 60);
                    break;
                case 'alerts':
                    am_json(array('enabled' => Alerts::enabled(), 'bot' => Alerts::enabled() ? Alerts::botName() : null, 'link' => Alerts::link('daily'), 'stats' => Alerts::stats()), 200, 60);
                    break;
                case 'bot':
                    // The Telegram bot's screens in the browser (/alerts): ?d=<button data> or ?q=<typed text>.
                    if (!am_rate('botemu', 60, 600)) {
                        am_json(array('error' => 'busy', 'message' => 'That is a lot of taps in a short time. Try again in a few minutes.'), 429);
                    }
                    @set_time_limit(120);
                    try {
                        am_json(Bot::emulate(isset($_GET['d']) ? (string) $_GET['d'] : '', isset($_GET['q']) ? (string) $_GET['q'] : ''));
                    } catch (Throwable $ex) {
                        if ($ex instanceof ApiError && $ex->status === 429) {
                            header('Retry-After: 60');
                            am_json(array('error' => 'busy', 'message' => 'Too many new lookups in a short time. Wait a minute and try again.'), 429);
                        }
                        am_log('bot emulator: ' . $ex->getMessage());
                        am_json(array('error' => 'upstream', 'message' => 'Coingecko did not answer in time. Try again in a moment.'), 502);
                    }
                    break;
                case 'telegram':
                    // Webhook: POST /api/telegram with TELEGRAM_WEBHOOK_SECRET in X-Telegram-Bot-Api-Secret-Token
                    // (the older /api/telegram/{secret} path still works for a webhook set before this change).
                    $secret = (string) am_env('TELEGRAM_WEBHOOK_SECRET', '');
                    $given = isset($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN']) ? (string) $_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] : (string) $arg;
                    if ($secret === '' || !hash_equals($secret, $given)) {
                        am_json(array('error' => 'forbidden'), 403);
                    }
                    am_internal('bot');
                    $u = json_decode((string) file_get_contents('php://input'), true);
                    if (is_array($u)) {
                        Alerts::handle($u);
                    }
                    am_json(array('ok' => true));
                    break;
                case 'verify':
                    // Evidence for the headline claims, readable without a key or a wallet.
                    if ($arg === '') {
                        am_json(Proof::index(), 200, 300);
                    }
                    if ($arg !== 'survival') {
                        am_json(array('error' => 'not_found', 'message' => 'Use ' . am_abs('/api/verify') . ' or ' . am_abs('/api/verify/survival') . '.'), 404);
                    }
                    if (!am_rate('verify', 30, 600)) {
                        am_json(array('error' => 'busy', 'message' => 'Too many recounts in a short time. Try again in a few minutes.'), 429);
                    }
                    $which = isset($_GET['date']) ? (string) $_GET['date'] : (isset($_GET['range']) ? (string) $_GET['range'] : 'week');
                    am_json(Proof::survival($which), 200, 300);
                    break;
                case 'health':
                    am_json(Proof::health(), 200, 30);
                    break;
                case 'census.csv':
                    self::csv();
                    break;
                case 'tick':
                    am_json(self::tick());
                    break;
                case 'collect':
                    $secret = (string) am_env('CRON_SECRET', '');
                    $given = isset($_SERVER['HTTP_X_CRON_SECRET']) ? (string) $_SERVER['HTTP_X_CRON_SECRET'] : (isset($_GET['secret']) ? (string) $_GET['secret'] : '');
                    if (strlen($secret) < 16 || stripos($secret, 'change-me') === 0 || !hash_equals($secret, $given)) {
                        am_json(array('error' => 'forbidden'), 403);
                    }
                    am_internal('collector');
                    @set_time_limit(300);
                    ignore_user_abort(true);
                    $c = new Census();
                    am_json($c->run(240, 40));
                    break;
                default:
                    am_json(array('error' => 'not_found', 'message' => 'Unknown endpoint. The API reference is at ' . am_abs('/docs') . '.'), 404);
            }
        } catch (ToolError $ex) {
            am_json(array('error' => 'bad_request', 'message' => $ex->getMessage()), 400);
        } catch (ApiError $ex) {
            if ($ex->status === 429) {
                header('Retry-After: 60');
                am_json(array('error' => 'busy', 'message' => 'Too many new lookups in a short time. Wait a minute and try again.'), 429);
            }
            am_json(array('error' => 'upstream', 'message' => 'Coingecko did not answer in time. Try again in a moment.'), 502);
        }
    }

    /** A CSV cell that starts like a formula (=, +, -, @) is written with a leading quote so spreadsheets show it as text. */
    private static function cell($v)
    {
        $v = (string) $v;
        return $v !== '' && strpos("=+-@\t\r", $v[0]) !== false ? "'" . $v : $v;
    }

    /**
     * Small collector step for hosts without a scheduler. Runs at most once every 15 minutes, one at a time; does
     * nothing where a scheduler runs the collector (AM_SCHEDULER set by the install scripts and the container).
     */
    private static function tick()
    {
        if (am_env('AM_SCHEDULER')) {
            return array('ran' => false, 'scheduler' => true);
        }
        $fh = @fopen(AM_DATA . '/tick.lock', 'c');
        if (!$fh) {
            return array('ran' => false, 'busy' => true);
        }
        if (!flock($fh, LOCK_EX | LOCK_NB)) {
            fclose($fh);
            return array('ran' => false, 'busy' => true);
        }
        $last = max((int) Db::meta('last_run_ts', 0), (int) Db::meta('tick_started', 0));
        if (time() - $last < 900) {
            flock($fh, LOCK_UN);
            fclose($fh);
            return array('ran' => false, 'last_run' => $last);
        }
        Db::setMeta('tick_started', time());
        try {
            return self::tickWork();
        } finally {
            flock($fh, LOCK_UN);
            fclose($fh);
        }
    }

    private static function tickWork()
    {
        am_internal('collector');
        @set_time_limit(120);
        ignore_user_abort(true);
        $c = new Census();
        $sum = $c->run(45, 6);
        // Keep the market pages fresh even without a scheduler.
        foreach (array('Sectors', 'Treasury') as $cls) {
            try {
                if (call_user_func(array($cls, 'stale'))) {
                    call_user_func(array($cls, 'data'), true);
                }
            } catch (Throwable $ex) {
                am_log($cls . ' refresh failed: ' . $ex->getMessage());
            }
        }
        foreach (array('Pools', 'Nfts', 'Season', 'Supply', 'Trending', 'Stables', 'Staking', 'Perps', 'SolMarkets', 'Dominance', 'Listings', 'Holders') as $cls) {
            try {
                call_user_func(array($cls, 'data'));
            } catch (Throwable $ex) {
                am_log($cls . ' refresh failed: ' . $ex->getMessage());
            }
        }
        Explore::refresh();
        foreach (array(array('Changes', 'data'), array('Survivors', 'data'), array('Alerts', 'tick')) as $f) {
            try {
                call_user_func($f);
            } catch (Throwable $ex) {
                am_log($f[0] . ' refresh failed: ' . $ex->getMessage());
            }
        }
        return array('ran' => true, 'summary' => $sum);
    }

    private static function csv()
    {
        $date = isset($_GET['date']) ? $_GET['date'] : '';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            http_response_code(400);
            header('Content-Type: text/plain');
            echo 'Pass ?date=YYYY-MM-DD';
            return;
        }
        $from = strtotime($date . ' 00:00:00 UTC');
        if ($from < Census::start()) {
            http_response_code(404);
            header('Content-Type: text/plain');
            echo 'The census starts on ' . gmdate('Y-m-d', Census::start()) . '. Pass that date or later.';
            return;
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="aftermint-census-' . $date . '.csv"');
        header('Cache-Control: public, max-age=600');
        $out = fopen('php://output', 'w');
        fputcsv($out, array('token_address', 'launchpad', 'launch_pool', 'name', 'symbol', 'launched_at_utc', 'last_trade_at_utc', 'lifespan_seconds', 'status_when_measured', 'measured_at_utc', 'graduated', 'graduated_at_utc', 'volume_24h_usd_when_measured', 'fdv_usd_when_measured', 'theme_tag', 'last_trade_in_batch', 'source', 'liquidity_usd_at_day3'));
        $st = Db::pdo()->prepare('SELECT * FROM tokens WHERE created_ts >= ? AND created_ts < ? ORDER BY created_ts');
        $st->execute(array($from, $from + 86400));
        while ($r = $st->fetch()) {
            $last = $r['last_trade_ts'] === null ? null : (int) $r['last_trade_ts'];
            fputcsv($out, array(
                $r['address'], Launchpads::name((int) $r['lp']), $r['pool'], self::cell($r['name']), self::cell($r['symbol']),
                gmdate('Y-m-d H:i:s', (int) $r['created_ts']), $last ? gmdate('Y-m-d H:i:s', $last) : '',
                $last ? max(0, $last - (int) $r['created_ts']) : 0,
                Census::isDead($last, (int) $r['observed_ts']) ? 'dead' : 'trading',
                gmdate('Y-m-d H:i:s', (int) $r['observed_ts']), (int) $r['graduated'],
                $r['grad_ts'] ? gmdate('Y-m-d H:i:s', (int) $r['grad_ts']) : '',
                $r['vol24'], $r['fdv'], Themes::name((int) $r['theme']), (int) $r['swept'], 'Data provided by Coingecko',
                // Money in its pools at the day 3 measurement, 0 for a token that had stopped trading by then: the "real liquidity"
                // count. A later re-check may mark the token stopped; this column keeps the day 3 value.
                $r['reserve3'] === null ? '' : round((float) $r['reserve3'], 2),
            ));
        }
        fclose($out);
    }
}
