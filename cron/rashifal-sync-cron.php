<?php
/**
 * Rashifal auto-sync from Hamro Patro (hamropatro.com).
 *
 * HTTP: https://yoursite.com/cron/rashifal-sync-cron.php?key=YOUR_SECRET_KEY
 */
define('HALCHAL_RASHIFAL_CRON', true);
include dirname(__DIR__) . '/system/application_top.php';

$isCli = (php_sapi_name() === 'cli');
$force = false;

if ($isCli) {
    global $argv;
    if (!empty($argv) && in_array('--force', $argv, true)) {
        $force = true;
    }
} else {
    header('Content-Type: text/plain; charset=UTF-8');
    $key = isset($_GET['key']) ? trim((string) $_GET['key']) : '';
    $expected = $obj->getRashifalSyncCronKey();
    if ($key === '' || !hash_equals($expected, $key)) {
        http_response_code(403);
        echo "Forbidden\n";
        exit;
    }
    if (isset($_GET['force']) && $_GET['force'] === '1') {
        $force = true;
    }
}

if (!$obj->isRashifalAutoSyncEnabled() && !$force) {
    echo "Rashifal auto sync is disabled in admin.\n";
    exit;
}

$summary = $obj->runScheduledRashifalSync($force);
if ($summary === null) {
    echo "Skipped: not due yet (runs at most once per hour) or auto sync off.\n";
    echo "Use --force (CLI) or ?key=...&force=1 (HTTP) to run anyway.\n";
    exit;
}

echo !empty($summary['message']) ? $summary['message'] : "Done\n";
echo "\nSynced periods: " . (int) $summary['ok'] . "/" . (int) $summary['total'] . "\n";

$fbShare = $obj->runRashifalFacebookShare(false);
if (is_array($fbShare) && !empty($fbShare['message'])) {
    echo "\nFacebook: " . $fbShare['message'] . "\n";
}
