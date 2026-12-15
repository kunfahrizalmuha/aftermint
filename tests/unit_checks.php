<?php
/**
 * Unit checks on the real app code, no network: how Ask reads the durations in a survival question, and which
 * token names the offensive-name filter hides (and which normal words it must leave alone).
 * Run: php tests/unit_checks.php
 */
require __DIR__ . '/../app/bootstrap.php';
$bad = 0;
$n = 0;
function ok($name, $cond)
{
    global $bad, $n;
    $n++;
    echo ($cond ? 'PASS ' : 'FAIL ') . $name . "\n";
    if (!$cond) {
        $bad++;
    }
}

// Ask: age is how old the token already is, horizon is how much longer the question asks about.
$H = 3600;
$D = 86400;
$W = 604800;
$cases = array(
    'Do most new Pump.fun coins survive a day?' => array(null, $D),
    'do tokens survive the first hour' => array(null, $H),
    'Are Pump.fun tokens still trading after a week?' => array(null, $W),
    'how many make it past 24 hours' => array(null, $D),
    'chance a coin dies within 5 minutes' => array(null, 300),
    'Do coins last a day?' => array(null, $D),
    'odds for a 10 min old Pump.fun token' => array(600, null),
    'Odds for a 2h old token to last another 6 hours' => array(7200, 6 * $H),
    'tokens that are a day old, do they last a week' => array($D, $W),
    'If they survive the first hour, do they last a day?' => array($H, $D),
    'Do coins that survive a day last a week?' => array($D, $W),
    'Of coins still trading after an hour, how many last a day?' => array($H, $D),
    'a 1 hour old bags token, will it make it 3 more hours' => array($H, 3 * $H),
);
foreach ($cases as $q => $want) {
    $got = Agent::parseOdds($q);
    ok('Ask reads "' . $q . '" as age ' . var_export($want[0], true) . ', horizon ' . var_export($want[1], true), $got['age'] === $want[0] && $got['horizon'] === $want[1]);
}
$w = Agent::parseOdds('how many tokens launched in the last 24 hours');
ok('Ask does not read "in the last 24 hours" as a lifespan', $w['age'] === null && $w['horizon'] === null);

// The answer sentence names the age and the horizon separately, so "a day" is never both.
if (Odds::board()) {
    $r = Agent::builtin('Do most new Pump.fun coins survive a day?');
    ok('Ask answers "survive a day" from launch: ' . $r['reply'], strpos($r['reply'], 'still trading 1 day after launch') !== false && strpos($r['reply'], 'later') === false);
    $one = Tools::survivalOdds('pump-fun', 0, $D);
    $old = Tools::survivalOdds('pump-fun', $D, $D);
    ok('Survival from launch is lower than survival of day-old tokens', $one['probability'] !== null && $old['probability'] !== null && $one['probability'] < $old['probability']);
    ok('Older-age answer spells out both durations: ' . $old['text'], strpos($old['text'], '1 day after launch') !== false && strpos($old['text'], '2 days after launch') !== false);
    $r = Agent::builtin('Do Pump.fun coins survive an hour?');
    ok('"survive an hour" is a survival answer, not the best launch hour', strpos($r['reply'], '1 hour after launch') !== false);
} else {
    echo "SKIP answer checks: no census in the local database\n";
}

// Offensive names: hidden, with spacing, case and leet variants.
foreach (array('Genocide', 'GENOCIDE COIN', 'Jew coin', 'JEW', 'JewCoin', 'j e w', 'J3W', 'n1gger', 'N I G G A', 'Hitler Cat', 'h!tler', 'NAZI', 'faggot', 'Rape Token', 'r4pe', 'pedo bear', 'KKK', 'kike', 'Holocaust', 'tranny', 'wetback', 'Sieg Heil', '1488', 'chink', 'retard', 'spic', 'c u n t') as $name) {
    ok('hides "' . $name . '"', Display::safeName($name) === Display::HIDDEN);
}
// Normal words that contain those letters stay visible.
foreach (array('Grape', 'Therapy', 'Trapeze', 'Jewel', 'Jewelry', 'Jewish Heritage', 'Raccoon', 'Tycoon', 'Spicy', 'Conspicuous', 'Scunthorpe', 'Torpedo', 'Niger Delta', 'Shitake', 'Pepe', 'Bonk', 'Peanut', 'Snigger') as $name) {
    ok('keeps "' . $name . '"', Display::safeName($name) === $name);
}
ok('symbol of a hidden name is blank', Display::safeSymbol('JEW', 'Jew coin') === '');
ok('a hidden symbol hides the name too', Display::safeSymbol('NAZI', 'Funny cat') === '');

echo "\n" . ($n - $bad) . ' of ' . $n . " passed\n";
exit($bad ? 1 : 0);
