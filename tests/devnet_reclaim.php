<?php
// End-to-end Reclaim test on Solana devnet with a throwaway keypair.
//   php tests/devnet_reclaim.php fund      make (or reuse) the test wallet, try a devnet airdrop, print the address
//   php tests/devnet_reclaim.php setup     create 2 mints, 4 empty token accounts (3 Token, 1 Token-2022) and 1 account holding tokens
//   php tests/devnet_reclaim.php reclaim <base url of an Aftermint copy pointed at devnet>
//                                POST /api/actions/reclaim, sign, send, confirm, then verify every claim on chain
// SOLANA_RPC_URL must point at devnet for every step.
putenv('SOLANA_RPC_URL=https://api.devnet.solana.com');
require __DIR__ . '/../app/bootstrap.php';

const SYS = '11111111111111111111111111111111';
const TOKEN = 'TokenkegQfeZyiNwAJbNbGKPFXCWuBvf9Ss623VQ5DA';
const TOKEN22 = 'TokenzQdBNbLqP5VEhdkAS6EPFLC1PHnBqCXEpPxuEb';
$STATE = __DIR__ . '/devnet-state.json'; // the throwaway test keypair; git-ignored, delete it when done
$state = is_file($STATE) ? json_decode(file_get_contents($STATE), true) : array();
function save() { global $STATE, $state; file_put_contents($STATE, json_encode($state, JSON_PRETTY_PRINT)); }
function rpc($m, $p) { return WalletCheck::rpc($m, $p); }
function kp() { $k = sodium_crypto_sign_keypair(); return array('pub' => Solana::b58encode(sodium_crypto_sign_publickey($k)), 'sec' => base64_encode(sodium_crypto_sign_secretkey($k))); }
function cu16($n) { $o = ''; do { $b = $n & 0x7f; $n >>= 7; if ($n) { $b |= 0x80; } $o .= chr($b); } while ($n); return $o; }
function u64($n) { return pack('P', $n); }
function u32($n) { return pack('V', $n); }

/** Compile, sign and send a legacy transaction. $ixs: [program, [[pubkey, signer, writable]...], data]; $signers: keypairs. */
function send_tx($ixs, $signers) {
    $payer = $signers[0]['pub'];
    $meta = array($payer => array(true, true));
    $progs = array();
    foreach ($ixs as $ix) {
        foreach ($ix[1] as $a) {
            $s = isset($meta[$a[0]]) ? $meta[$a[0]] : array(false, false);
            $meta[$a[0]] = array($s[0] || $a[1], $s[1] || $a[2]);
        }
        $progs[$ix[0]] = true;
    }
    foreach (array_keys($progs) as $p) { if (!isset($meta[$p])) { $meta[$p] = array(false, false); } }
    $groups = array(array(), array(), array(), array());
    foreach ($meta as $k => $m) { $groups[$m[0] ? ($m[1] ? 0 : 1) : ($m[1] ? 2 : 3)][] = $k; }
    $keys = array_merge($groups[0], $groups[1], $groups[2], $groups[3]);
    $idx = array_flip($keys);
    $bh = rpc('getLatestBlockhash', array(array('commitment' => 'confirmed')));
    $msg = chr(count($groups[0]) + count($groups[1])) . chr(count($groups[1])) . chr(count($groups[3])) . cu16(count($keys));
    foreach ($keys as $k) { $msg .= Solana::b58decode($k); }
    $msg .= Solana::b58decode($bh['value']['blockhash']) . cu16(count($ixs));
    foreach ($ixs as $ix) {
        $msg .= chr($idx[$ix[0]]) . cu16(count($ix[1]));
        foreach ($ix[1] as $a) { $msg .= chr($idx[$a[0]]); }
        $msg .= cu16(strlen($ix[2])) . $ix[2];
    }
    $bySigner = array();
    foreach ($signers as $s) { $bySigner[$s['pub']] = $s; }
    $sigs = '';
    for ($i = 0; $i < count($groups[0]) + count($groups[1]); $i++) {
        $sigs .= sodium_crypto_sign_detached($msg, base64_decode($bySigner[$keys[$i]]['sec']));
    }
    return send_raw(cu16(count($groups[0]) + count($groups[1])) . $sigs . $msg);
}
function send_raw($tx) {
    $sig = rpc('sendTransaction', array(base64_encode($tx), array('encoding' => 'base64', 'preflightCommitment' => 'confirmed')));
    for ($i = 0; $i < 40; $i++) {
        $s = rpc('getSignatureStatuses', array(array($sig)))['value'][0];
        if ($s && $s['err'] !== null) { throw new Exception('tx failed: ' . json_encode($s['err'])); }
        if ($s && in_array($s['confirmationStatus'], array('confirmed', 'finalized'), true)) { return $sig; }
        sleep(1);
    }
    throw new Exception('tx not confirmed in 40 s: ' . $sig);
}
function balance($a) { return (int) rpc('getBalance', array($a, array('commitment' => 'confirmed')))['value']; }
function accounts($owner) {
    $out = array();
    foreach (array(TOKEN, TOKEN22) as $p) {
        foreach (rpc('getTokenAccountsByOwner', array($owner, array('programId' => $p), array('encoding' => 'jsonParsed', 'commitment' => 'confirmed')))['value'] as $a) {
            $out[$a['pubkey']] = $a['account']['data']['parsed']['info']['tokenAmount']['amount'];
        }
    }
    return $out;
}

$cmd = isset($argv[1]) ? $argv[1] : '';
if ($cmd === 'fund') {
    if (empty($state['owner'])) { $state['owner'] = kp(); save(); }
    $o = $state['owner']['pub'];
    echo "test wallet (devnet only): $o\n";
    try {
        $sig = rpc('requestAirdrop', array($o, 1000000000));
        echo "airdrop requested: $sig\n";
        sleep(15);
    } catch (Exception $ex) {
        echo 'airdrop refused: ' . $ex->getMessage() . "\n";
    }
    echo 'balance: ' . (balance($o) / 1e9) . " SOL\n";
    exit(0);
}
if ($cmd === 'fundfrom') {
    // Reads a base58 64-byte secret key from a file (never from the command line), sends devnet SOL to the test wallet.
    $raw = Solana::b58decode(trim(file_get_contents($argv[2])));
    if (strlen($raw) !== 64) { echo "not a 64-byte secret key\n"; exit(1); }
    $derived = sodium_crypto_sign_publickey(sodium_crypto_sign_seed_keypair(substr($raw, 0, 32)));
    if ($derived !== substr($raw, 32)) { echo "secret key does not match its public key\n"; exit(1); }
    $from = array('pub' => Solana::b58encode($derived), 'sec' => base64_encode($raw));
    $o = $state['owner']['pub'];
    $bal = balance($from['pub']);
    echo 'source wallet ' . $from['pub'] . ' has ' . ($bal / 1e9) . " devnet SOL\n";
    $amount = (int) (isset($argv[3]) ? (float) $argv[3] * 1e9 : 300000000);
    if ($bal < $amount + 10000) { echo "not enough devnet SOL to send " . ($amount / 1e9) . "\n"; exit(1); }
    $sig = send_tx(array(array(SYS, array(array($from['pub'], true, true), array($o, false, true)), u32(2) . u64($amount))), array($from));
    echo 'sent ' . ($amount / 1e9) . " SOL to the test wallet: $sig\n";
    echo 'test wallet balance: ' . (balance($o) / 1e9) . " SOL\n";
    exit(0);
}
if ($cmd === 'refund') {
    $o = $state['owner'];
    $bal = balance($o['pub']);
    $amount = $bal - 5000;
    $sig = send_tx(array(array(SYS, array(array($o['pub'], true, true), array($argv[2], false, true)), u32(2) . u64($amount))), array($o));
    echo 'returned ' . ($amount / 1e9) . ' devnet SOL to ' . $argv[2] . ": $sig\n";
    echo 'test wallet now: ' . (balance($o['pub']) / 1e9) . " SOL\n";
    exit(0);
}
if ($cmd === 'setup') {
    $owner = $state['owner'];
    $o = $owner['pub'];
    $rentMint = (int) rpc('getMinimumBalanceForRentExemption', array(82));
    $rentAcc = (int) rpc('getMinimumBalanceForRentExemption', array(165));
    $mA = kp(); $mB = kp();
    $ix = array();
    foreach (array(array($mA, TOKEN), array($mB, TOKEN22)) as $m) {
        $ix[] = array(SYS, array(array($o, true, true), array($m[0]['pub'], true, true)), u32(0) . u64($rentMint) . u64(82) . Solana::b58decode($m[1]));
        $ix[] = array($m[1], array(array($m[0]['pub'], false, true)), chr(20) . chr(0) . Solana::b58decode($o) . chr(0)); // InitializeMint2, 0 decimals
    }
    echo 'mints: ' . send_tx($ix, array($owner, $mA, $mB)) . "\n";
    $accs = array();
    $plan = array(array($mA, TOKEN, 0), array($mA, TOKEN, 0), array($mA, TOKEN, 0), array($mB, TOKEN22, 0), array($mA, TOKEN, 5));
    foreach (array_chunk($plan, 2) as $chunk) {
        $ix = array(); $signers = array($owner);
        foreach ($chunk as $p) {
            $a = kp(); $signers[] = $a;
            $ix[] = array(SYS, array(array($o, true, true), array($a['pub'], true, true)), u32(0) . u64($rentAcc) . u64(165) . Solana::b58decode($p[1]));
            $ix[] = array($p[1], array(array($a['pub'], false, true), array($p[0]['pub'], false, false)), chr(18) . Solana::b58decode($o)); // InitializeAccount3
            if ($p[2] > 0) {
                $ix[] = array($p[1], array(array($p[0]['pub'], false, true), array($a['pub'], false, true), array($o, true, false)), chr(7) . u64($p[2])); // MintTo
            }
            $accs[] = array('address' => $a['pub'], 'program' => $p[1] === TOKEN ? 'token' : 'token-2022', 'amount' => $p[2]);
        }
        echo 'accounts: ' . send_tx($ix, $signers) . "\n";
    }
    $state['accounts'] = $accs;
    $state['rent_account'] = $rentAcc;
    save();
    print_r(accounts($o));
    echo 'balance: ' . (balance($o) / 1e9) . " SOL\n";
    exit(0);
}
if ($cmd === 'reclaim') {
    $base = rtrim($argv[2], '/');
    $owner = $state['owner'];
    $o = $owner['pub'];
    $before = balance($o);
    $accBefore = accounts($o);
    echo 'before: ' . ($before / 1e9) . ' SOL, token accounts: ' . json_encode($accBefore) . "\n";
    $fails = array();

    // 1. What the site reports before (wallet page data).
    $scan = json_decode(file_get_contents($base . '/api/reclaim/' . $o . '?fresh=1'), true);
    echo 'scan: ' . $scan['accounts'] . ' closable, ' . $scan['sol'] . " SOL\n";
    if ($scan['accounts'] !== 4) { $fails[] = 'scan should list 4 empty accounts, got ' . $scan['accounts']; }

    // 2. The Blink POST, exactly as a wallet or dial.to calls it.
    $ctx = stream_context_create(array('http' => array('method' => 'POST', 'header' => "content-type: application/json\r\n", 'content' => json_encode(array('account' => $o)), 'ignore_errors' => true, 'timeout' => 60)));
    $raw = file_get_contents($base . '/api/actions/reclaim', false, $ctx);
    $post = json_decode($raw, true);
    echo 'blink POST: ' . $http_response_header[0] . ' ' . (isset($post['message']) ? $post['message'] : $raw) . "\n";
    $tx = base64_decode($post['transaction']);
    // 3. Sign the message as the wallet would, and send.
    $n = ord($tx[0]);
    $msg = substr($tx, 1 + 64 * $n);
    $signed = chr(1) . sodium_crypto_sign_detached($msg, base64_decode($owner['sec'])) . $msg;
    $sig = send_raw($signed);
    echo "sent and confirmed: $sig\n";
    sleep(2);

    // 4. Verify on chain.
    $after = balance($o);
    $accAfter = accounts($o);
    $tx = rpc('getTransaction', array($sig, array('encoding' => 'json', 'commitment' => 'confirmed', 'maxSupportedTransactionVersion' => 0)));
    $fee = (int) $tx['meta']['fee'];
    $expected = 4 * $state['rent_account'];
    echo 'after: ' . ($after / 1e9) . ' SOL, fee ' . $fee . ' lamports, token accounts: ' . json_encode($accAfter) . "\n";
    if ($after - $before !== $expected - $fee) { $fails[] = 'balance changed by ' . ($after - $before) . ', expected ' . ($expected - $fee); }
    foreach ($state['accounts'] as $a) {
        $still = isset($accAfter[$a['address']]);
        if ($a['amount'] === 0 && $still) { $fails[] = 'empty ' . $a['program'] . ' account ' . $a['address'] . ' was not closed'; }
        if ($a['amount'] > 0 && (!$still || $accAfter[$a['address']] !== (string) $a['amount'])) { $fails[] = 'account holding tokens was touched: ' . $a['address']; }
    }
    $logs = implode(' ', $tx['meta']['logMessages']);
    if (strpos($logs, 'Aftermint Reclaim') === false) { $fails[] = 'memo missing from the transaction logs'; }

    // 5. The status endpoint the page polls after sending.
    $st = json_decode(file_get_contents($base . '/api/solana/status?sig=' . $sig), true);
    echo 'status endpoint: ' . json_encode($st) . "\n";
    if (!in_array($st['status'], array('confirmed', 'finalized'), true)) { $fails[] = 'status endpoint says ' . $st['status']; }

    // 6. Nothing left: the scan is empty and a second POST explains there is nothing to reclaim.
    $scan2 = json_decode(file_get_contents($base . '/api/reclaim/' . $o . '?fresh=1'), true);
    if ($scan2['accounts'] !== 0) { $fails[] = 'scan after reclaim still lists ' . $scan2['accounts']; }
    $raw2 = file_get_contents($base . '/api/actions/reclaim', false, $ctx);
    echo 'second POST: ' . $http_response_header[0] . ' ' . $raw2 . "\n";
    if (strpos($http_response_header[0], '422') === false) { $fails[] = 'second POST should be 422 nothing to reclaim'; }

    echo "explorer: https://explorer.solana.com/tx/$sig?cluster=devnet\n";
    echo $fails ? "FAILED:\n - " . implode("\n - ", $fails) . "\n" : "ALL CHECKS PASSED\n";
    exit($fails ? 1 : 0);
}
echo "usage: php devnet_e2e.php fund|setup|reclaim <base>\n";
