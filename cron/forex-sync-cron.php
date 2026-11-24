<?php
/**
 * FOREX auto-sync from Nepal Rastra Bank API.
 * HTTP: https://yoursite.com/cron/forex-sync-cron.php?key=YOUR_SECRET_KEY
 */
define('HALCHAL_FOREX_CRON', true);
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
    $expected = $obj->getForexSyncCronKey();
    if ($key === '' || !hash_equals($expected, $key)) {
        http_response_code(403);
        echo "Forbidden\n";
        exit;
    }
    if (isset($_GET['force']) && $_GET['force'] === '1') {
        $force = true;
    }
}

if (!$obj->isForexAutoSyncEnabled() && !$force) {
    echo "FOREX auto sync is disabled in admin.\n";
    exit;
}

$summary = $obj->runScheduledForexSync($force);
if ($summary === null) {
    echo "Skipped: not due yet (max once per 30 min) or auto sync off.\n";
    exit;
}

echo !empty($summary['message']) ? $summary['message'] : "Done\n";

$fbShare = $obj->runForexFacebookShare(false);
if (is_array($fbShare) && !empty($fbShare['message'])) {
    echo "\nFacebook: " . $fbShare['message'] . "\n";
}
