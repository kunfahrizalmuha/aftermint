<?php
// Runs the Telegram bot live: long polling, so messages and buttons answer within a second. Checks watched tokens
// every five minutes and sends the daily digest once a day. Usage: php bin/telegram.php [--setup]   (Ctrl+C stops)
// --setup pushes the command menu and descriptions to Telegram again. While this runs, the collector leaves the
// messages to it; without it, the collector's cron reads them every few minutes instead.
//
// Hosts that cannot keep a process running (shared PHP hosting) use webhook mode instead:
//   php bin/telegram.php --webhook   Telegram posts each message to APP_URL/api/telegram (secret in a header); then exits.
//                                    Alerts and the daily digest come from the collector's cron.
//   php bin/telegram.php --status    where Telegram delivers now, pending messages, last delivery error.
//   php bin/telegram.php --polling   turns the webhook off and runs the loop above (the loop always does this).
require __DIR__ . '/../app/bootstrap.php';

if (!Alerts::enabled()) {
    fwrite(STDERR, "Set TELEGRAM_BOT_TOKEN and TELEGRAM_BOT_NAME in .env first (free, from @BotFather).\n");
    exit(1);
}
if (in_array('--status', $argv, true)) {
    foreach (Alerts::webhookInfo() as $k => $v) {
        echo str_pad($k, 11), $v === '' ? '-' : $v, "\n";
    }
    exit(0);
}
if (in_array('--webhook', $argv, true)) {
    try {
        $url = Alerts::webhook(true);
        Alerts::profilePhoto();
    } catch (Throwable $ex) {
        fwrite(STDERR, 'webhook: ' . $ex->getMessage() . "\n");
        exit(1);
    }
    echo "Webhook on: Telegram now posts to $url\n";
    echo "No loop needed. Keep the collector scheduled every 15 minutes for alerts and the daily digest.\n";
    exit(0);
}
try {
    Alerts::webhook(false); // this loop reads the messages itself
} catch (Throwable $ex) {
    fwrite(STDERR, 'webhook off: ' . $ex->getMessage() . "\n");
}
try {
    if (Alerts::setup(in_array('--setup', $argv, true))) {
        echo "Command menu and descriptions sent to Telegram.\n";
    }
} catch (Throwable $ex) {
    fwrite(STDERR, 'setup: ' . $ex->getMessage() . "\n");
}
try {
    if (Alerts::profilePhoto()) {
        echo "Profile photo sent to Telegram (assets/img/tg-avatar.jpg).\n";
    }
} catch (Throwable $ex) {
    fwrite(STDERR, 'profile photo: ' . $ex->getMessage() . "\n");
}
echo 'Aftermint bot @', Alerts::botName(), " is running.\n";
$lastCheck = 0;
while (true) {
    Db::setMeta('tg_loop', time());
    try {
        $n = Alerts::poll(25);
        if ($n) {
            echo gmdate('H:i:s'), ' handled ', $n, " updates\n";
        }
        if (time() - $lastCheck >= 300) {
            $lastCheck = time();
            $sent = Alerts::check();
            $daily = Alerts::daily();
            if ($sent || $daily) {
                echo gmdate('H:i:s'), ' alerts ', $sent, ', digests ', $daily, "\n";
            }
        }
    } catch (Throwable $ex) {
        fwrite(STDERR, gmdate('H:i:s') . ' ' . $ex->getMessage() . "\n");
        sleep(5);
    }
}
