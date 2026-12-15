<?php

// -----------------------------
// Lightweight mode for OG/image endpoints (no session, no HTML header)
// -----------------------------
$__halchalScript = isset($_SERVER['SCRIPT_NAME']) ? basename((string) $_SERVER['SCRIPT_NAME']) : '';
if (!defined('HALCHAL_LITE_REQUEST') && in_array($__halchalScript, array('og-image.php', 'og-news.php'), true)) {
    define('HALCHAL_LITE_REQUEST', true);
    if (!defined('HALCHAL_SKIP_MAINTENANCE')) {
        define('HALCHAL_SKIP_MAINTENANCE', true);
    }
}
unset($__halchalScript);

// -----------------------------
// Start Session
// -----------------------------
if (!defined('HALCHAL_LITE_REQUEST') && session_status() === PHP_SESSION_NONE) {
    session_start();
}

// -----------------------------
// UTF-8 Setup
// -----------------------------
if (!defined('HALCHAL_LITE_REQUEST')) {
    header('Content-Type: text/html; charset=UTF-8');
}

if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
}

if (function_exists('mb_http_output')) {
    mb_http_output('UTF-8');
}

ini_set('default_charset', 'UTF-8');

if (!defined('APP_ROOT')) {
    require_once __DIR__ . '/config.php';
}
// -----------------------------
// Error Reporting (use DEBUG_MODE in config.php for production)
// -----------------------------
if (defined('DEBUG_MODE') && DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
} else {
    error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

// -----------------------------
// Correct Timezone
// -----------------------------
date_default_timezone_set('Asia/Kathmandu'); // fixed spelling

// -----------------------------
$sysDir = __DIR__;

// -----------------------------
// Load Required Files
// -----------------------------
require_once $sysDir . '/nepali_calendar.php';
require_once $sysDir . '/pagefinder.php';
require_once $sysDir . '/image_manipulation.php';
require_once $sysDir . '/function.php';

require_once APP_ROOT . '/classes/user.php';
require_once APP_ROOT . '/classes/user_previlage.php';

// -----------------------------
// Initialize Objects
// -----------------------------
$cal = new Nepali_Calendar();
$obj = new Functions();
$GLOBALS['obj'] = $obj;
$GLOBALS['usr'] = null;

// IMPORTANT: Force MySQL UTF-8 (PDO) — skipped if already set via PDO INIT_COMMAND
if ($obj->db instanceof PDO) {
    // no-op: charset applied at connect
}

$usr = new User($obj->db);
$GLOBALS['usr'] = $usr;
$usrPrev = new User_Privilage($obj->db);

if (function_exists('_hl_rt_enforce')) {
    _hl_rt_enforce();
}
if (function_exists('halchal_license_enforce')) {
    halchal_license_enforce();
}

require_once $sysDir . '/halchal_security.php';
Halchal_Security::enforceMaintenanceIfNeeded($obj);
Halchal_Security::enforceAdminRequestAuth($usr);
Halchal_Security::enforceDemoReadOnly($obj);

// Track validated site visitors (skip admin panel and bots)
$reqUri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
if (!defined('HALCHAL_LITE_REQUEST')
    && stripos($reqUri, '/admin-control/') === false
    && stripos($reqUri, '/admin-control') === false) {
    $obj->recordSiteVisitor();
}

?>