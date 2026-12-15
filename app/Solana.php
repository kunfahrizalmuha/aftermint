<?php

/**
 * Solana writes: the one transaction Aftermint offers, "Reclaim", and the Solana Action (Blink) that serves it.
 *
 * Every token a wallet ever held leaves a token account that locks 0.0008 to 0.002 SOL of rent (accounts made
 * before Solana lowered rent hold about 0.002, new ones about 0.00075). Most launchpad tokens
 * die within minutes (see the census), so wallets fill up with empty accounts. Reclaim builds one transaction that
 * closes up to 12 empty accounts with the SPL Token program's CloseAccount instruction and sends the rent back to
 * the owner, plus a memo saying what it did and the network fee it pays. The wallet shows the transaction before signing; the token program
 * itself refuses to close an account that still holds tokens. Aftermint never sees a key and never sends anything.
 */
class Solana
{
    const TOKEN = 'TokenkegQfeZyiNwAJbNbGKPFXCWuBvf9Ss623VQ5DA';
    const TOKEN_2022 = 'TokenzQdBNbLqP5VEhdkAS6EPFLC1PHnBqCXEpPxuEb';
    const MEMO = 'MemoSq4gqABAXKb96qnH8TysNcWxMyWCqXgDLGmfcHr';
    const CHAIN = 'solana:5eykt4UsFv8P8NJdTREpY1vzqKqZKvdp'; // mainnet, CAIP-2
    const COMPUTE_BUDGET = 'ComputeBudget111111111111111111111111111111';
    // Accounts per transaction, and the size the transaction must stay under so a wallet can add its own checks.
    const MAX_CLOSE = 12;
    const MAX_TX_BYTES = 800;
    const CU_MAX = 400000;
    const PRICE_MIN = 20000;
    const PRICE_MAX = 300000;
    const ALPHA = '123456789ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz';
    // Public wallets that hold empty token accounts, so anyone can inspect a real Reclaim transaction without a
    // wallet of their own (/api/reclaim/preview). The first one that still has empty accounts is used.
    const EXAMPLE_WALLETS = array('DZfQgRFqU6msk7TJxFgwSAbeWfa62Qk4EniW9FRvYh3x', 'HDUApJgLvgydExUht2MpEwfGmB1z8ifBHm2HjRF2d7Ce', '9TbykPjvpmKKPGfWQccHnaKz5r3vUE7ntXr5xmomRLxD');
    // A Reclaim built by the live Blink, signed by a test wallet and confirmed on mainnet (December 15, 2026).
    const MAINNET_PROOF = '49HT3y6Cn4BdTTwnKtE35ziCSjMK7JPqSuQfRQQ135dn2AaxvGdhNizzTxVpxAb6afx5cXmvSxCAURXEL5rUDioe';

    // ------------------------------------------------------------------ encoding

    /** Base58 to bytes, pure PHP (no gmp or bcmath needed on the host). */
    public static function b58decode($s)
    {
        $bytes = array();
        $len = strlen($s);
        for ($i = 0; $i < $len; $i++) {
            $v = strpos(self::ALPHA, $s[$i]);
            if ($v === false) {
                throw new ToolError('Not a valid Solana address.');
            }
            $carry = $v;
            $n = count($bytes);
            for ($j = 0; $j < $n; $j++) {
                $carry += $bytes[$j] * 58;
                $bytes[$j] = $carry & 0xff;
                $carry >>= 8;
            }
            while ($carry > 0) {
                $bytes[] = $carry & 0xff;
                $carry >>= 8;
            }
        }
        $zeros = 0;
        while ($zeros < $len && $s[$zeros] === '1') {
            $zeros++;
        }
        $out = str_repeat("\0", $zeros);
        for ($j = count($bytes) - 1; $j >= 0; $j--) {
            $out .= chr($bytes[$j]);
        }
        return $out;
    }

    public static function b58encode($bin)
    {
        $digits = array();
        $len = strlen($bin);
        for ($i = 0; $i < $len; $i++) {
            $carry = ord($bin[$i]);
            $n = count($digits);
            for ($j = 0; $j < $n; $j++) {
                $carry += $digits[$j] << 8;
                $digits[$j] = $carry % 58;
                $carry = intdiv($carry, 58);
            }
            while ($carry > 0) {
                $digits[] = $carry % 58;
                $carry = intdiv($carry, 58);
            }
        }
        $out = '';
        for ($i = 0; $i < $len && $bin[$i] === "\0"; $i++) {
            $out .= '1';
        }
        for ($j = count($digits) - 1; $j >= 0; $j--) {
            $out .= self::ALPHA[$digits[$j]];
        }
        return $out;
    }

    /** A 32-byte public key from its base58 form, or an error. */
    public static function key($addr)
    {
        if (!am_is_solana_address($addr)) {
            throw new ToolError('Not a valid Solana address.');
        }
        $b = self::b58decode($addr);
        if (strlen($b) !== 32) {
            throw new ToolError('Not a valid Solana address.');
        }
        return $b;
    }

    /** Solana's compact-u16 length prefix. */
    private static function cu16($n)
    {
        $out = '';
        do {
            $b = $n & 0x7f;
            $n >>= 7;
            if ($n) {
                $b |= 0x80;
            }
            $out .= chr($b);
        } while ($n);
        return $out;
    }

    // ------------------------------------------------------------------ reading

    /**
     * Token accounts this owner can close right now: zero balance, initialized (not frozen), owned by them, no other
     * close authority, and for Token-2022 no withheld transfer fees or confidential balances. Largest rent first.
     */
    public static function closable($owner, $fresh = false)
    {
        self::key($owner);
        if ($fresh) {
            $v = self::readClosable($owner);
            Cache::put('reclaim_v1_' . $owner, $v);
            return $v;
        }
        return Cache::remember('reclaim_v1_' . $owner, 15, function () use ($owner) {
            return Solana::readClosable($owner);
        });
    }

    public static function readClosable($owner)
    {
        $out = array();
        foreach (array(Solana::TOKEN, Solana::TOKEN_2022) as $prog) {
            $r = WalletCheck::rpc('getTokenAccountsByOwner', array($owner, array('programId' => $prog), array('encoding' => 'jsonParsed', 'commitment' => 'confirmed')));
            foreach ($r['value'] as $acc) {
                $info = isset($acc['account']['data']['parsed']['info']) ? $acc['account']['data']['parsed']['info'] : null;
                if (!$info || !isset($info['tokenAmount']['amount']) || $info['tokenAmount']['amount'] !== '0') {
                    continue;
                }
                if ((isset($info['state']) && $info['state'] !== 'initialized') || (isset($info['owner']) && $info['owner'] !== $owner) || !empty($info['isNative'])) {
                    continue;
                }
                if (!empty($info['closeAuthority']) && $info['closeAuthority'] !== $owner) {
                    continue;
                }
                $blocked = false;
                if (!empty($info['extensions'])) {
                    foreach ($info['extensions'] as $ext) {
                        $name = isset($ext['extension']) ? $ext['extension'] : '';
                        if ($name === 'confidentialTransferAccount' || ($name === 'transferFeeAmount' && isset($ext['state']['withheldAmount']) && (string) $ext['state']['withheldAmount'] !== '0')) {
                            $blocked = true;
                        }
                    }
                }
                if ($blocked) {
                    continue;
                }
                $out[] = array('address' => $acc['pubkey'], 'program' => $prog, 'lamports' => (int) $acc['account']['lamports'], 'mint' => $info['mint']);
            }
        }
        usort($out, function ($a, $b) {
            return $b['lamports'] - $a['lamports'];
        });
        return $out;
    }

    /**
     * How many signed transactions it takes to close $n empty accounts, MAX_CLOSE at a time. Every page, the bot
     * and the API count with this, so they all give the same number.
     */
    public static function batches($n)
    {
        return (int) ceil(max(0, (int) $n) / self::MAX_CLOSE);
    }

    /** What Reclaim would do for this wallet, without building a transaction. */
    public static function scan($owner, $fresh = false)
    {
        $all = self::closable($owner, $fresh);
        $lam = 0;
        foreach ($all as $a) {
            $lam += $a['lamports'];
        }
        $first = self::fitBatch($owner, $all);
        $firstLam = 0;
        foreach ($first as $a) {
            $firstLam += $a['lamports'];
        }
        // Names for the mints we know from the census, so the list is readable.
        $names = array();
        if ($all) {
            $mints = array_slice(array_unique(array_map(function ($a) { return $a['mint']; }, $all)), 0, 300);
            $in = implode(',', array_fill(0, count($mints), '?'));
            $st = Db::pdo()->prepare('SELECT address, name, symbol, lp FROM tokens WHERE address IN (' . $in . ')');
            $st->execute($mints);
            while ($r = $st->fetch()) {
                $names[$r['address']] = array('name' => Display::safeName($r['name']), 'symbol' => Display::safeSymbol($r['symbol'], $r['name']), 'launchpad' => Launchpads::name((int) $r['lp']));
            }
        }
        return array(
            'owner' => $owner,
            'accounts' => count($all),
            'sol' => $lam / 1e9,
            'next_batch' => count($first),
            'next_batch_sol' => $firstLam / 1e9,
            'batches' => self::batches(count($all)),
            'per_tx' => self::MAX_CLOSE,
            'in_census' => count($names),
            'list' => array_map(function ($a) use ($names) {
                $n = isset($names[$a['mint']]) ? $names[$a['mint']] : null;
                return array('account' => $a['address'], 'mint' => $a['mint'], 'sol' => $a['lamports'] / 1e9, 'program' => $a['program'] === Solana::TOKEN_2022 ? 'token-2022' : 'token',
                    'name' => $n ? $n['name'] : null, 'symbol' => $n ? $n['symbol'] : null, 'launchpad' => $n ? $n['launchpad'] : null);
            }, array_slice($all, 0, 100)),
            'source' => 'Solana JSON-RPC getTokenAccountsByOwner (Token and Token-2022 programs)',
        );
    }

    // ------------------------------------------------------------------ the transaction

    /**
     * One unsigned legacy transaction, fee payer = owner: a compute unit limit and price (the network fee), CloseAccount
     * for up to MAX_CLOSE empty token accounts (rent goes to the owner) and a memo. Simulated before it is returned.
     * Returns null when there is nothing to close.
     *
     * The transaction stays under MAX_TX_BYTES on purpose. On mainnet a wallet may add instructions of its own before
     * it sends (Phantom adds Lighthouse safety checks, and a priority fee when the transaction has none). Solana refuses
     * any transaction over 1,232 bytes, and a wallet that would cross that line answers "Unexpected error" without
     * saying why. Setting the fee here also means the wallet has no reason to add one.
     */
    public static function buildReclaim($owner)
    {
        self::key($owner);
        $pick = self::fitBatch($owner, self::closable($owner, true));
        if (!$pick) {
            return null;
        }
        $bh = WalletCheck::rpc('getLatestBlockhash', array(array('commitment' => 'confirmed')));
        $blockhash = self::b58decode($bh['value']['blockhash']);
        if (strlen($blockhash) !== 32) {
            throw new Exception('Solana RPC returned a bad blockhash.');
        }
        $price = self::priorityPrice();

        // Measured on mainnet: about 21,000 compute units for the fee setting and the memo, plus 1,500 to 1,800 per
        // CloseAccount (1 account used 22,628; 12 used 41,966). The limit below keeps a margin of a quarter or more and
        // the one simulation checks it; only if it ever falls short is the transaction measured and rebuilt.
        $limit = min(self::CU_MAX, 3000 * count($pick) + 26000);
        $tx = self::compileReclaim($owner, $pick, $blockhash, $limit, $price);
        $sim = self::simulate($tx, $owner, true);
        if ($sim && $sim['err'] !== null) {
            $wide = self::simulate(self::compileReclaim($owner, $pick, $blockhash, self::CU_MAX, $price), $owner);
            $used = $wide && isset($wide['unitsConsumed']) ? (int) $wide['unitsConsumed'] : 0;
            $limit = $used > 0 ? min(self::CU_MAX, (int) ceil($used * 1.2) + 1000) : self::CU_MAX;
            $tx = self::compileReclaim($owner, $pick, $blockhash, $limit, $price);
            $sim = $wide;
        }
        if (strlen($tx) > 1232) {
            throw new Exception('Reclaim transaction too large.');
        }
        $units = $sim && isset($sim['unitsConsumed']) ? (int) $sim['unitsConsumed'] : null;

        $lamports = 0;
        foreach ($pick as $a) {
            $lamports += $a['lamports'];
        }
        $fee = 5000 + (int) ceil($price * $limit / 1000000);
        $sol = self::solText($lamports);
        $all = self::closable($owner);
        $left = max(0, count($all) - count($pick));
        $more = self::batches($left);
        return array(
            'transaction' => base64_encode($tx),
            'closes' => count($pick),
            'sol' => $lamports / 1e9,
            'fee_sol' => $fee / 1e9,
            'left_after' => $left,
            'simulated' => $sim !== null,
            'units' => $units,
            'compute_limit' => $limit,
            'priority_microlamports' => $price,
            'bytes' => strlen($tx),
            'memo' => self::memoText(count($pick), $lamports),
            'message' => 'Closes ' . count($pick) . ' empty token account' . (count($pick) === 1 ? '' : 's') . ' and returns ' . $sol . ' SOL of rent to your wallet. Network fee about ' . self::solText($fee) . ' SOL. Accounts that still hold tokens are not touched.'
                . ($left ? ' ' . fmt_int($left) . ' more empty account' . ($left === 1 ? '' : 's') . ' will be left: run Reclaim ' . ($more === 1 ? 'once more' : fmt_int($more) . ' more times') . ' to close ' . ($left === 1 ? 'it' : 'them') . '.' : ''),
        );
    }

    /**
     * The Reclaim transaction for a wallet, decoded and checked, without signing anything. When the wallet has no empty
     * token accounts there is nothing to build for it, so the answer carries the same transaction built for a public
     * example wallet instead: whoever checks the product can always see a real one.
     */
    public static function preview($owner)
    {
        self::key($owner);
        $tx = self::buildReclaim($owner);
        if ($tx) {
            return array('wallet' => $owner, 'empty_accounts' => count(self::closable($owner)), 'summary' => $tx['message'],
                'transaction' => $tx['transaction'], 'decoded' => self::decode($tx['transaction'], $owner), 'mainnet_proof' => 'https://explorer.solana.com/tx/' . self::MAINNET_PROOF);
        }
        $out = array('wallet' => $owner, 'empty_accounts' => 0,
            'message' => 'This wallet has no empty token accounts, so Reclaim has nothing to close here and builds no transaction for it. The example below is the same transaction built for a public wallet that has some, so its contents can still be checked.');
        $ex = self::example($owner);
        if ($ex) {
            $out['example'] = $ex;
        }
        $out['mainnet_proof'] = 'https://explorer.solana.com/tx/' . self::MAINNET_PROOF;
        return $out;
    }

    /** A decoded Reclaim transaction for the first example wallet that still has empty accounts (cached a minute). */
    public static function example($skip = '')
    {
        return Cache::remember('reclaim_example_v1_' . $skip, 60, function () use ($skip) {
            foreach (Solana::EXAMPLE_WALLETS as $w) {
                if ($w === $skip) {
                    continue;
                }
                try {
                    $tx = Solana::buildReclaim($w);
                } catch (Throwable $ex) {
                    am_log('reclaim example ' . $w . ': ' . $ex->getMessage());
                    $tx = null;
                }
                if ($tx) {
                    return array('wallet' => $w, 'summary' => $tx['message'], 'transaction' => $tx['transaction'], 'decoded' => Solana::decode($tx['transaction'], $w));
                }
            }
            return null;
        });
    }

    /**
     * Reads a serialized legacy transaction back into plain JSON: every account with its role, every instruction in
     * words, and the checks that make Reclaim safe to sign. Works from the bytes alone, so it shows exactly what a
     * wallet is asked to sign.
     */
    public static function decode($b64, $owner)
    {
        $raw = base64_decode((string) $b64, true);
        if ($raw === false || strlen($raw) < 100) {
            throw new ToolError('Not a serialized transaction.');
        }
        $p = 0;
        $nsig = self::readCu16($raw, $p);
        $unsigned = trim(substr($raw, $p, 64 * $nsig), "\0") === '';
        $p += 64 * $nsig;
        $message = substr($raw, $p);
        $need = ord($raw[$p]);
        $roSigned = ord($raw[$p + 1]);
        $roUnsigned = ord($raw[$p + 2]);
        $p += 3;
        $nk = self::readCu16($raw, $p);
        $keys = array();
        for ($i = 0; $i < $nk; $i++) {
            $keys[] = self::b58encode(substr($raw, $p, 32));
            $p += 32;
        }
        $blockhash = self::b58encode(substr($raw, $p, 32));
        $p += 32;
        $names = array(self::TOKEN => 'Token program', self::TOKEN_2022 => 'Token-2022 program', self::MEMO => 'Memo program', self::COMPUTE_BUDGET => 'Compute Budget program');
        $accounts = array();
        foreach ($keys as $i => $k) {
            $signer = $i < $need;
            $writable = $signer ? $i < $need - $roSigned : $i < $nk - $roUnsigned;
            $role = isset($names[$k]) ? $names[$k] : ($k === $owner ? 'your wallet (fee payer and signer)' : 'empty token account to close');
            $accounts[] = array('address' => $k, 'signer' => $signer, 'writable' => $writable, 'role' => $role);
        }
        $ni = self::readCu16($raw, $p);
        $ixs = array();
        $closes = 0;
        $closeOk = true;
        $known = true;
        for ($i = 0; $i < $ni; $i++) {
            $prog = $keys[ord($raw[$p++])];
            $na = self::readCu16($raw, $p);
            $acc = array();
            for ($j = 0; $j < $na; $j++) {
                $acc[] = $keys[ord($raw[$p++])];
            }
            $dl = self::readCu16($raw, $p);
            $d = substr($raw, $p, $dl);
            $p += $dl;
            if ($prog === self::COMPUTE_BUDGET && $dl === 5 && ord($d[0]) === 2) {
                $u = unpack('V', substr($d, 1, 4));
                $ixs[] = array('program' => $names[$prog], 'instruction' => 'SetComputeUnitLimit', 'units' => $u[1], 'meaning' => 'The most compute this transaction may use.');
            } elseif ($prog === self::COMPUTE_BUDGET && $dl === 9 && ord($d[0]) === 3) {
                $u = unpack('P', substr($d, 1, 8));
                $ixs[] = array('program' => $names[$prog], 'instruction' => 'SetComputeUnitPrice', 'micro_lamports_per_unit' => $u[1], 'meaning' => 'The network fee on top of the base 0.000005 SOL.');
            } elseif (($prog === self::TOKEN || $prog === self::TOKEN_2022) && $d === chr(9) && count($acc) === 3) {
                $closes++;
                $ok = $acc[1] === $owner && $acc[2] === $owner;
                $closeOk = $closeOk && $ok;
                $ixs[] = array('program' => $names[$prog], 'instruction' => 'CloseAccount', 'account' => $acc[0], 'rent_goes_to' => $acc[1], 'authority' => $acc[2],
                    'meaning' => 'Closes this empty token account and sends the SOL it holds to ' . ($acc[1] === $owner ? 'your wallet.' : 'a wallet that is not yours.'));
            } elseif ($prog === self::MEMO) {
                $ixs[] = array('program' => $names[$prog], 'instruction' => 'Memo', 'text' => $d, 'meaning' => 'A note saved with the transaction. It moves nothing.');
            } else {
                $known = false;
                $ixs[] = array('program' => $prog, 'instruction' => 'unknown', 'data_hex' => bin2hex($d));
            }
        }
        $checks = array(
            'unsigned: the server signs nothing' => $unsigned,
            'one signer, and it is the wallet (fee payer)' => $need === 1 && $keys[0] === $owner,
            'only the Compute Budget, Token, Token-2022 and Memo programs' => $known,
            'no System program, so no SOL transfer' => !in_array('11111111111111111111111111111111', $keys, true),
            'every CloseAccount sends the rent to the wallet and is authorized by it' => $closes > 0 && $closeOk,
            'under ' . self::MAX_TX_BYTES . ' bytes, so a wallet has room for its own checks' => strlen($raw) <= self::MAX_TX_BYTES,
        );
        return array(
            'bytes' => strlen($raw),
            'fee_payer' => $keys[0],
            'recent_blockhash' => $blockhash,
            'closes' => $closes,
            'accounts' => $accounts,
            'instructions' => $ixs,
            'checks' => $checks,
            'all_checks_pass' => !in_array(false, $checks, true),
            'inspect_on_solana_explorer' => 'https://explorer.solana.com/tx/inspector?message=' . rawurlencode(base64_encode($message)),
        );
    }

    /** Reads a compact-u16 at $p and moves $p past it. */
    private static function readCu16($raw, &$p)
    {
        $n = 0;
        $shift = 0;
        do {
            $b = ord($raw[$p++]);
            $n |= ($b & 0x7f) << $shift;
            $shift += 7;
        } while ($b & 0x80);
        return $n;
    }

    /**
     * The accounts the next transaction closes: up to MAX_CLOSE, fewer when the transaction would pass MAX_TX_BYTES
     * (a wallet holding both Token and Token-2022 accounts needs one more program key). The scan and the build use
     * this same rule, so the number the page promises is the number the wallet is asked to close.
     */
    private static function fitBatch($owner, $all)
    {
        $pick = array_slice($all, 0, self::MAX_CLOSE);
        $hash = str_repeat("\1", 32);
        while (count($pick) > 1 && strlen(self::compileReclaim($owner, $pick, $hash, self::CU_MAX, self::PRICE_MAX)) > self::MAX_TX_BYTES) {
            array_pop($pick);
        }
        return $pick;
    }

    /** Lamports as SOL text without trailing zeros, for example "0.024471". */
    private static function solText($lamports)
    {
        return rtrim(rtrim(number_format($lamports / 1e9, 6, '.', ''), '0'), '.');
    }

    private static function memoText($n, $lamports)
    {
        return 'Aftermint Reclaim: ' . $n . ' empty account' . ($n === 1 ? '' : 's') . ', ' . self::solText($lamports) . ' SOL rent back';
    }

    /**
     * The transaction bytes: one empty signature slot, then the legacy message. Keys: the owner (signer, fee payer),
     * the token accounts (writable), then the read-only programs. Instructions: compute unit limit, compute unit
     * price, one CloseAccount per account (account, destination = owner, authority = owner), and the memo.
     */
    private static function compileReclaim($owner, $pick, $blockhash, $limit, $price)
    {
        $progs = array();
        $lamports = 0;
        foreach ($pick as $a) {
            $lamports += $a['lamports'];
            if (!in_array($a['program'], $progs, true)) {
                $progs[] = $a['program'];
            }
        }
        $keys = array($owner);
        foreach ($pick as $a) {
            $keys[] = $a['address'];
        }
        foreach ($progs as $p) {
            $keys[] = $p;
        }
        $keys[] = self::MEMO;
        $keys[] = self::COMPUTE_BUDGET;
        $idx = array_flip($keys);
        $msg = chr(1) . chr(0) . chr(count($progs) + 2) . self::cu16(count($keys));
        foreach ($keys as $k) {
            $msg .= self::key($k);
        }
        $msg .= $blockhash;
        $memo = self::memoText(count($pick), $lamports);
        $ixs = array();
        // SetComputeUnitLimit (2, u32) and SetComputeUnitPrice (3, u64 micro-lamports per unit).
        $ixs[] = chr($idx[self::COMPUTE_BUDGET]) . self::cu16(0) . self::cu16(5) . chr(2) . pack('V', (int) $limit);
        $ixs[] = chr($idx[self::COMPUTE_BUDGET]) . self::cu16(0) . self::cu16(9) . chr(3) . pack('P', (int) $price);
        foreach ($pick as $a) {
            // CloseAccount (instruction 9): [account, destination, owner]. Rent goes back to the owner.
            $ixs[] = chr($idx[$a['program']]) . self::cu16(3) . chr($idx[$a['address']]) . chr(0) . chr(0) . self::cu16(1) . chr(9);
        }
        $ixs[] = chr($idx[self::MEMO]) . self::cu16(0) . self::cu16(strlen($memo)) . $memo;
        $msg .= self::cu16(count($ixs)) . implode('', $ixs);
        return self::cu16(1) . str_repeat("\0", 64) . $msg;
    }

    /**
     * Simulates on Solana with the signature check off. Returns the simulation, or null when the RPC could not answer.
     * A simulation that fails stops the build with a message that says what to do.
     */
    private static function simulate($tx, $owner, $budgetOk = false)
    {
        try {
            $r = WalletCheck::rpc('simulateTransaction', array(base64_encode($tx), array('encoding' => 'base64', 'sigVerify' => false, 'replaceRecentBlockhash' => true, 'commitment' => 'confirmed')));
        } catch (Throwable $ex) {
            am_log('reclaim simulate skipped: ' . $ex->getMessage());
            return null;
        }
        $sim = isset($r['value']) ? $r['value'] : null;
        if ($sim && $sim['err'] !== null && $budgetOk && strpos(json_encode($sim['err']) . json_encode(isset($sim['logs']) ? $sim['logs'] : array()), 'xceeded') !== false) {
            return $sim; // compute limit too low: the caller measures and rebuilds
        }
        if ($sim && $sim['err'] !== null) {
            $err = json_encode($sim['err']);
            am_log('reclaim simulate failed for ' . $owner . ': ' . $err);
            if (strpos($err, 'AccountNotFound') !== false || strpos($err, 'InsufficientFunds') !== false) {
                throw new ToolError('This wallet has no SOL to pay the network fee (about 0.00002 SOL). Add a little SOL to it, then try again.');
            }
            throw new ToolError('The network says this transaction would fail right now, so it was not sent to your wallet. Try again in a minute.');
        }
        return $sim;
    }

    /**
     * Priority fee in micro-lamports per compute unit: the 75th percentile of recent non-zero fees on Solana, kept
     * between PRICE_MIN and PRICE_MAX. With about 40,000 units that is at most 0.000012 SOL on top of the base fee.
     */
    private static function priorityPrice()
    {
        try {
            return (int) Cache::remember('prio_fee_v1', 60, function () {
                $r = WalletCheck::rpc('getRecentPrioritizationFees', array());
                $v = array();
                foreach ((array) $r as $x) {
                    if (!empty($x['prioritizationFee'])) {
                        $v[] = (int) $x['prioritizationFee'];
                    }
                }
                sort($v);
                $p = $v ? $v[(int) floor((count($v) - 1) * 0.75)] : 0;
                return max(Solana::PRICE_MIN, min(Solana::PRICE_MAX, $p));
            });
        } catch (Throwable $ex) {
            return self::PRICE_MIN;
        }
    }

    /** Where a sent transaction stands: processed, confirmed, finalized, or failed. */
    public static function status($sig)
    {
        if (!preg_match('/^[1-9A-HJ-NP-Za-km-z]{64,90}$/', (string) $sig)) {
            throw new ToolError('Not a valid transaction signature.');
        }
        $r = WalletCheck::rpc('getSignatureStatuses', array(array($sig), array('searchTransactionHistory' => true)));
        $v = isset($r['value'][0]) ? $r['value'][0] : null;
        if (!$v) {
            return array('signature' => $sig, 'status' => 'pending');
        }
        return array('signature' => $sig, 'status' => $v['err'] !== null ? 'failed' : (string) $v['confirmationStatus'], 'slot' => (int) $v['slot'], 'error' => $v['err']);
    }

    // ------------------------------------------------------------------ Solana Actions (Blinks)

    /** A token survival card as a Blink: the census read of one token, with the Reclaim button. */
    public static function tokenActionMeta($mint)
    {
        $t = TokenCheck::run($mint);
        if (!empty($t['error'])) {
            return null;
        }
        $tag = $t['symbol'] ? '$' . $t['symbol'] : $t['name'];
        if ($t['alive']) {
            $title = $tag . ' is still trading, ' . Statements::words($t['age']) . ' after launch';
        } else {
            $title = $tag . ' stopped trading ' . ($t['lifespan'] !== null ? Statements::words($t['lifespan']) . ' after launch' : '');
        }
        $p = null;
        foreach ((array) $t['odds'] as $o) {
            if (strpos($o['label'], '1 more day') !== false && $o['p'] !== null) {
                $p = $o['p'];
            }
        }
        $desc = $t['verdict'] . ($p !== null && $t['alive'] ? ' Census odds of trading another day: ' . Statements::share($p) . '.' : '')
            . ' Risk read: ' . $t['risk']['score'] . ' of 100 (' . strtolower($t['risk']['label']) . ').'
            . ' Holding dead tokens? The button closes your empty token accounts and returns the SOL rent. Full check: ' . am_abs('/token/' . $mint) . '. Data provided by Coingecko.';
        return array(
            'type' => 'action',
            'icon' => am_abs('/blink/token/' . $mint . '.svg'),
            'title' => trim($title),
            'description' => $desc,
            'label' => 'Reclaim my SOL',
            'links' => array('actions' => array(
                array('type' => 'transaction', 'label' => 'Reclaim my SOL', 'href' => am_abs('/api/actions/token/' . $mint)),
            )),
        );
    }

    /** The Blink card image for a token: SVG, 600 x 600, from the same token check. */
    public static function tokenCardSvg($mint)
    {
        $t = TokenCheck::run($mint);
        $esc = function ($s) {
            return htmlspecialchars((string) $s, ENT_QUOTES | ENT_XML1, 'UTF-8');
        };
        if (!empty($t['error'])) {
            $name = 'Unknown token';
            $line1 = 'Not found on Coingecko';
            $big = '?';
            $line2 = '';
            $risk = null;
            $alive = false;
        } else {
            $name = ($t['symbol'] ? '$' . $t['symbol'] : $t['name']);
            $alive = (bool) $t['alive'];
            $line1 = $alive ? 'Still trading' : 'Stopped trading';
            $big = $alive ? Statements::words($t['age']) : ($t['lifespan'] !== null ? Statements::words($t['lifespan']) : 'dead');
            $line2 = $alive ? 'since launch' . ($t['launchpad'] ? ' on ' . $t['launchpad']['name'] : '') : 'after launch' . ($t['launchpad'] ? ' on ' . $t['launchpad']['name'] : '');
            $risk = $t['risk'];
        }
        $ink = '#171d26';
        $muted = '#535861';
        $dot = $alive ? '#0a924b' : '#b9c0c9';
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 600" width="600" height="600">'
            . '<rect width="600" height="600" fill="#f9fafc"/>'
            . '<g transform="translate(48 44)"><rect width="40" height="40" rx="8.3" fill="' . $ink . '"/><path d="M6.7 10 H12.5 V20 H18.3 V25 H23.3 V27.5 H31.2" transform="scale(1)" fill="none" stroke="#f9fafc" stroke-width="2.8"/><circle cx="31.2" cy="27.5" r="3.5" fill="#0a924b"/></g>'
            . '<text x="100" y="72" font-family="Red Hat Display, Helvetica, Arial, sans-serif" font-size="24" font-weight="700" fill="' . $ink . '">Aftermint survival check</text>'
            . '<text x="48" y="190" font-family="Red Hat Display, Helvetica, Arial, sans-serif" font-size="64" font-weight="800" fill="' . $ink . '">' . $esc(mb_strimwidth($name, 0, 14, '...')) . '</text>'
            . '<circle cx="62" cy="248" r="12" fill="' . $dot . '"/>'
            . '<text x="86" y="258" font-family="Helvetica, Arial, sans-serif" font-size="30" font-weight="600" fill="' . $ink . '">' . $esc($line1) . '</text>'
            . '<text x="48" y="360" font-family="Red Hat Display, Helvetica, Arial, sans-serif" font-size="76" font-weight="800" fill="' . $ink . '">' . $esc($big) . '</text>'
            . '<text x="48" y="404" font-family="Helvetica, Arial, sans-serif" font-size="26" fill="' . $muted . '">' . $esc($line2) . '</text>';
        if ($risk) {
            $w = 504;
            $svg .= '<text x="48" y="478" font-family="Helvetica, Arial, sans-serif" font-size="24" font-weight="600" fill="' . $ink . '">Risk read ' . (int) $risk['score'] . ' / 100: ' . $esc(strtolower($risk['label'])) . '</text>'
                . '<rect x="48" y="496" width="' . $w . '" height="14" rx="7" fill="#dfe3e8"/>'
                . '<rect x="48" y="496" width="' . max(8, round($w * $risk['score'] / 100)) . '" height="14" rx="7" fill="' . $ink . '"/>';
        }
        $svg .= '<text x="48" y="560" font-family="Helvetica, Arial, sans-serif" font-size="20" fill="' . $muted . '">Census of every Solana launchpad token. Data: Coingecko</text></svg>';
        return $svg;
    }

    public static function actionHeaders()
    {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, Content-Encoding, Accept-Encoding, X-Action-Version, X-Blockchain-Ids');
        header('Access-Control-Expose-Headers: X-Action-Version, X-Blockchain-Ids');
        header('X-Action-Version: 2.4');
        header('X-Blockchain-Ids: ' . self::CHAIN);
    }

    /** actions.json: the /reclaim page maps to its Action, so a shared link can render as a Blink. */
    public static function actionsJson()
    {
        return array('rules' => array(
            array('pathPattern' => '/reclaim', 'apiPath' => am_abs('/api/actions/reclaim')),
            array('pathPattern' => '/token/*', 'apiPath' => am_abs('/api/actions/token/*')),
            array('pathPattern' => '/api/actions/**', 'apiPath' => am_abs('/api/actions/**')),
        ));
    }

    /**
     * Where a person opens one of our Actions as a Blink: our own Blink page, which renders the Action card and runs
     * it with the visitor's wallet. (Dialect's dial.to viewer was paused in late 2026.)
     */
    public static function blinkUrl($actionPath)
    {
        return am_abs('/blink?action=' . rawurlencode($actionPath));
    }

    /** The Action behind a /blink?action= value, only ours: the Reclaim Action or a token Action. Null otherwise. */
    public static function blinkAction($actionPath)
    {
        $p = (string) parse_url((string) $actionPath, PHP_URL_PATH);
        if ($p === '' || $p === '/api/actions/reclaim') {
            return array('path' => '/api/actions/reclaim', 'meta' => self::actionMeta());
        }
        if (preg_match('#^/api/actions/token/([1-9A-HJ-NP-Za-km-z]{32,44})$#', $p, $m) && am_is_solana_address($m[1])) {
            $meta = self::tokenActionMeta($m[1]);
            return $meta ? array('path' => $p, 'meta' => $meta, 'mint' => $m[1]) : null;
        }
        return null;
    }

    public static function actionMeta()
    {
        $b = Stats::board();
        $line = '';
        if ($b && empty($b['empty'])) {
            $a = $b['ranges']['week']['all'];
            if ($a['half_life'] !== null) {
                $line = ' Half of the Solana launchpad tokens in the Aftermint census stopped trading within ' . Statements::words($a['half_life']) . ', and their empty accounts stay behind.';
            }
        }
        return array(
            'type' => 'action',
            'icon' => am_abs('/assets/img/blink-reclaim.png'),
            'title' => 'Reclaim the SOL your dead tokens left behind',
            'description' => 'Every token you ever held keeps a token account that locks 0.0008 to 0.002 SOL.' . $line . ' This closes up to ' . self::MAX_CLOSE . ' empty accounts in one transaction and sends the rent back to you. Accounts that still hold tokens are never touched. By Aftermint, built on Coingecko and Solana data.',
            'label' => 'Reclaim my SOL',
            'links' => array('actions' => array(
                array('type' => 'transaction', 'label' => 'Reclaim my SOL', 'href' => am_abs('/api/actions/reclaim')),
            )),
        );
    }
}
