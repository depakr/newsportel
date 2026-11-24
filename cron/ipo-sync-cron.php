<?php
/**
 * IPO auto-sync (daily morning or on demand).
 *
 * CLI (recommended on server cron at your chosen morning time):
 *   php /path/to/halchal/cron/ipo-sync-cron.php
 *   php /path/to/halchal/cron/ipo-sync-cron.php --force
 *
 * HTTP (cPanel / web cron — use the URL from Admin → Financial Manager → Overview):
 *   https://yoursite.com/cron/ipo-sync-cron.php?key=YOUR_SECRET_KEY
 */
define('HALCHAL_IPO_CRON', true);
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
    $expected = $obj->getIpoSyncCronKey();
    if ($key === '' || !hash_equals($expected, $key)) {
        http_response_code(403);
        echo "Forbidden\n";
        exit;
    }
    if (isset($_GET['force']) && $_GET['force'] === '1') {
        $force = true;
    }
}

if (!$obj->isIpoAutoSyncEnabled() && !$force) {
    echo "IPO auto sync is disabled in admin settings.\n";
    exit;
}

$summary = $obj->runScheduledIpoSync($force);
if ($summary === null) {
    echo "Skipped: already ran today or before morning time (" . $obj->getIpoAutoSyncTime() . " Nepal time).\n";
    echo "Use --force (CLI) or ?key=...&force=1 (HTTP) to run anyway.\n";
    exit;
}

echo isset($summary['message']) ? $summary['message'] : "IPO sync done\n";
if (!empty($summary['errors'])) {
    echo implode("\n", $summary['errors']) . "\n";
}
