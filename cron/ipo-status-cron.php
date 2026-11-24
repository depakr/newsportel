<?php
/**
 * Cron: update IPO statuses from opening/closing dates.
 *
 * CLI:  php /path/to/halchal/cron/ipo-status-cron.php
 * HTTP: https://yoursite.com/cron/ipo-status-cron.php?key=YOUR_IPO_CRON_KEY
 */
define('HALCHAL_IPO_CRON', true);
include dirname(__DIR__) . '/system/application_top.php';

$isCli = (php_sapi_name() === 'cli');
if (!$isCli) {
    header('Content-Type: text/plain; charset=UTF-8');
    $key = isset($_GET['key']) ? trim((string) $_GET['key']) : '';
    $expected = $obj->getIpoSyncCronKey();
    if ($key === '' || !hash_equals($expected, $key)) {
        http_response_code(403);
        echo "Forbidden\n";
        exit;
    }
}

$ok = $obj->autoUpdateIpoStatuses();
echo $ok ? "IPO status sync done\n" : "IPO status sync failed\n";
