<?php
/**
 * Reclaim on Solana MAINNET, read-only: nothing is signed or sent.
 *
 * For each wallet it builds the Reclaim transaction with the app's own code and checks:
 *   - the bytes: one signer (the wallet), only the compute budget fee setting, CloseAccount with the rent and the
 *     authority both the wallet, and the memo; nothing else;
 *   - the size: at most 800 bytes, so a wallet has room for the instructions it adds on mainnet (priority fee,
 *     Lighthouse safety checks). A wallet that runs out of room answers only "Unexpected error";
 *   - the simulation on mainnet passes, and the compute units used stay under the limit set in the transaction;
 *   - the fallback when the compute limit is too low: the simulation reports it instead of failing the build.
 *
 * Run: php tests/reclaim_mainnet.php [wallet ...]   (default: three public wallets with empty token accounts)
 */
require __DIR__ . '/../app/bootstrap.php';

const CB = 'ComputeBudget111111111111111111111111111111';
$wallets = array_slice($argv, 1) ?: array(
    'DZfQgRFqU6msk7TJxFgwSAbeWfa62Qk4EniW9FRvYh3x',
    'HDUApJgLvgydExUht2MpEwfGmB1z8ifBHm2HjRF2d7Ce',
    '9TbykPjvpmKKPGfWQccHnaKz5r3vUE7ntXr5xmomRLxD',
);
$bad = 0;
function ok($name, $cond, $detail = '') { global $bad; echo ($cond ? 'PASS ' : 'FAIL ') . $name . ($detail !== '' ? '  ' . $detail : '') . "\n"; if (!$cond) { $bad++; } }
function cu16_read($s, &$o) { $n = 0; $shift = 0; do { $b = ord($s[$o++]); $n |= ($b & 0x7f) << $shift; $shift += 7; } while ($b & 0x80); return $n; }

/** Decodes a legacy transaction into its header, keys and instructions. */
function decode_tx($raw)
{
    $o = 0;
    $nsig = cu16_read($raw, $o);
    $o += 64 * $nsig;
    $header = array(ord($raw[$o]), ord($raw[$o + 1]), ord($raw[$o + 2]));
    $o += 3;
    $nk = cu16_read($raw, $o);
    $keys = array();
    for ($i = 0; $i < $nk; $i++) { $keys[] = Solana::b58encode(substr($raw, $o, 32)); $o += 32; }
    $o += 32; // blockhash
    $ni = cu16_read($raw, $o);
    $ixs = array();
    for ($i = 0; $i < $ni; $i++) {
        $prog = $keys[ord($raw[$o++])];
        $na = cu16_read($raw, $o);
        $accs = array();
        for ($k = 0; $k < $na; $k++) { $accs[] = $keys[ord($raw[$o++])]; }
        $nd = cu16_read($raw, $o);
        $ixs[] = array($prog, $accs, substr($raw, $o, $nd));
        $o += $nd;
    }
    return array($nsig, $header, $keys, $ixs, $o === strlen($raw));
}

$built = 0;
foreach ($wallets as $w) {
    try {
        $t = Solana::buildReclaim($w);
    } catch (Throwable $ex) {
        ok('build for ' . substr($w, 0, 6), false, get_class($ex) . ': ' . $ex->getMessage());
        continue;
    }
    if (!$t) {
        echo 'SKIP ' . substr($w, 0, 6) . ' has nothing to close right now' . "\n";
        continue;
    }
    $built++;
    $raw = base64_decode($t['transaction']);
    list($nsig, $header, $keys, $ixs, $whole) = decode_tx($raw);
    $w6 = substr($w, 0, 6);
    ok("$w6 decodes completely", $whole);
    ok("$w6 one signer, the wallet", $nsig === 1 && $header[0] === 1 && $keys[0] === $w);
    ok("$w6 at most 800 bytes (wallet room)", strlen($raw) <= 800, strlen($raw) . ' bytes for ' . $t['closes'] . ' accounts');
    $closes = 0; $budget = array(); $memo = 0; $other = array();
    foreach ($ixs as $ix) {
        list($prog, $accs, $data) = $ix;
        if ($prog === CB) {
            $kind = ord($data[0]);
            if (!$accs && (($kind === 2 && strlen($data) === 5) || ($kind === 3 && strlen($data) === 9)) && !isset($budget[$kind])) {
                $budget[$kind] = $kind === 2 ? unpack('V', substr($data, 1))[1] : unpack('P', substr($data, 1))[1];
            } else {
                $other[] = 'compute budget ' . bin2hex($data);
            }
        } elseif ($prog === Solana::TOKEN || $prog === Solana::TOKEN_2022) {
            if ($data === chr(9) && count($accs) === 3 && $accs[1] === $w && $accs[2] === $w) { $closes++; } else { $other[] = 'token ' . bin2hex($data); }
        } elseif ($prog === Solana::MEMO) {
            $memo += strpos($data, 'Aftermint Reclaim') === 0 ? 1 : 0;
        } else {
            $other[] = $prog;
        }
    }
    ok("$w6 only CloseAccount to the wallet, one memo and the fee setting", !$other && $memo === 1 && $closes === $t['closes'] && count($budget) === 2, $closes . ' CloseAccount' . ($other ? '; other: ' . implode(', ', $other) : ''));
    ok("$w6 simulated on mainnet", $t['simulated'] === true);
    ok("$w6 compute units used stay under the limit", $t['units'] !== null && $t['units'] < $budget[2], $t['units'] . ' of ' . $budget[2]);
    ok("$w6 network fee is small", $t['fee_sol'] < 0.0001, sprintf('%.6f SOL (%d micro-lamports per unit)', $t['fee_sol'], $budget[3]));
}
ok('at least one wallet had accounts to close', $built > 0);

// A limit that is too low is caught by the simulation and reported, not turned into a failed build.
$sim = new ReflectionMethod('Solana', 'simulate');
$sim->setAccessible(true);
$compile = new ReflectionMethod('Solana', 'compileReclaim');
$compile->setAccessible(true);
$w = $wallets[0];
$pick = array_slice(Solana::closable($w), 0, 3);
if ($pick) {
    $bh = WalletCheck::rpc('getLatestBlockhash', array(array('commitment' => 'confirmed')));
    $tx = $compile->invoke(null, $w, $pick, Solana::b58decode($bh['value']['blockhash']), 1500, 20000);
    try {
        $r = $sim->invoke(null, $tx, $w, true);
        ok('a too-low compute limit is reported for a rebuild', is_array($r) && $r['err'] !== null, json_encode($r['err']));
    } catch (Throwable $ex) {
        ok('a too-low compute limit is reported for a rebuild', false, $ex->getMessage());
    }
}

echo $bad ? "\n$bad FAILED\n" : "\nALL PASS\n";
exit($bad ? 1 : 0);
