<?php
/**
 * Gold / Silver rates auto-sync from FENEGOSIDA (fenegosida.org).
 *
 * CLI:
 *   php /path/to/halchal/cron/gold-silver-sync-cron.php
 *   php /path/to/halchal/cron/gold-silver-sync-cron.php --force
 *
 * HTTP (cPanel cron — copy URL from Admin → Financial Manager → Gold / Silver):
 *   https://yoursite.com/cron/gold-silver-sync-cron.php?key=YOUR_SECRET_KEY
 */
define('HALCHAL_METAL_CRON', true);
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
    $expected = $obj->getGoldSilverSyncCronKey();
    if ($key === '' || !hash_equals($expected, $key)) {
        http_response_code(403);
        echo "Forbidden\n";
        exit;
    }
    if (isset($_GET['force']) && $_GET['force'] === '1') {
        $force = true;
    }
}

if (!$obj->isGoldSilverAutoSyncEnabled() && !$force) {
    echo "Gold/Silver auto sync is disabled in admin.\n";
    exit;
}

$summary = $obj->runScheduledGoldSilverSync($force);
if ($summary === null) {
    echo "Skipped: not due yet (runs every 30 min, 09:00–18:00 Nepal time) or auto sync off.\n";
    echo "Use --force (CLI) or ?key=...&force=1 (HTTP) to run anyway.\n";
    exit;
}

echo !empty($summary['message']) ? $summary['message'] : "Done\n";
if (!empty($summary['errors'])) {
    echo implode("\n", $summary['errors']) . "\n";
}
exit(!empty($summary['ok']) ? 0 : 1);
