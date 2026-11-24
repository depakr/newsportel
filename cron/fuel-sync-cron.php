<?php
/**
 * Fuel price auto-sync from NOC (noc.org.np).
 * HTTP: https://yoursite.com/cron/fuel-sync-cron.php?key=YOUR_SECRET_KEY
 */
define('HALCHAL_FUEL_CRON', true);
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
    $expected = $obj->getFuelSyncCronKey();
    if ($key === '' || !hash_equals($expected, $key)) {
        http_response_code(403);
        echo "Forbidden\n";
        exit;
    }
    if (isset($_GET['force']) && $_GET['force'] === '1') {
        $force = true;
    }
}

if (!$obj->isFuelAutoSyncEnabled() && !$force) {
    echo "Fuel auto sync is disabled in admin.\n";
    exit;
}

$summary = $obj->runScheduledFuelSync($force);
if ($summary === null) {
    echo "Skipped: not due yet (max once per hour) or auto sync off.\n";
    exit;
}

echo !empty($summary['message']) ? $summary['message'] : "Done\n";
