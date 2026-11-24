<?php
/**
 * RSS auto-fetch cron endpoint.
 * Call this URL at your chosen interval (e.g. every 15 minutes) so feeds are fetched automatically
 * without admin clicking "Fetch". Configure in Admin → Settings → Site Setup (RSS auto-fetch).
 *
 * Usage: GET https://yoursite.com/halchal/cron/rss-fetch.php?key=YOUR_CRON_KEY
 * Example cron (every 15 min): */15 * * * * curl -s "https://yoursite.com/halchal/cron/rss-fetch.php?key=YOUR_CRON_KEY"
 */
header('Content-Type: text/plain; charset=UTF-8');

if (!file_exists(__DIR__ . '/../system/config.php')) {
    echo 'ERROR: Config not found';
    exit;
}
require_once __DIR__ . '/../system/config.php';
require_once __DIR__ . '/../system/database.php';
require_once __DIR__ . '/../system/function.php';
date_default_timezone_set(defined('DATE_TZ') ? DATE_TZ : 'Asia/Kathmandu');

$key = isset($_GET['key']) ? trim($_GET['key']) : '';
if ($key === '') {
    echo 'ERROR: Missing key. Use ?key=YOUR_CRON_KEY (set in Site Setup → RSS auto-fetch).';
    exit;
}

try {
    $obj = new Functions();
} catch (Exception $e) {
    echo 'ERROR: Database connection failed';
    exit;
}

$storedKey = $obj->getSiteSetting('rss_cron_key', '');
if ($storedKey === '' || !hash_equals($storedKey, $key)) {
    echo 'ERROR: Invalid key';
    exit;
}

if ($obj->getSiteSetting('rss_auto_fetch_enabled', '0') !== '1') {
    echo 'OK: Auto-fetch is disabled. Enable it in Site Setup → RSS auto-fetch.';
    exit;
}

$interval = (int) $obj->getSiteSetting('rss_fetch_interval_minutes', '30');
if ($interval < 1) $interval = 15;

$feeds = $obj->getRssFeedsDue($interval);
$totalStored = 0;
$feedCount = 0;
foreach ($feeds as $f) {
    $res = $obj->fetchAndStoreRssFeed($f['id']);
    $totalStored += $res['stored'];
    $feedCount++;
}

echo 'OK: Fetched ' . $feedCount . ' feed(s), ' . $totalStored . ' new item(s). ' . date('Y-m-d H:i:s');
