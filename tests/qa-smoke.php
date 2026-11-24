<?php
/**
 * Quick smoke test — run: php tests/qa-smoke.php
 */
$root = dirname(__DIR__);
$errors = array();
$warnings = array();
$passed = 0;

function qa_pass($msg) {
    global $passed;
    $passed++;
    echo "[OK] $msg\n";
}

function qa_fail($msg) {
    global $errors;
    $errors[] = $msg;
    echo "[FAIL] $msg\n";
}

function qa_warn($msg) {
    global $warnings;
    $warnings[] = $msg;
    echo "[WARN] $msg\n";
}

$required = array(
    'system/config.php',
    'system/application_top.php',
    'system/function.php',
    'system/halchal_security.php',
    'index.php',
    'page-detail.php',
    '.htaccess',
);
foreach ($required as $rel) {
    if (is_file($root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel))) {
        qa_pass("File exists: $rel");
    } else {
        qa_fail("Missing: $rel");
    }
}

foreach (glob($root . '/admin-control/ajax/*.php') as $f) {
    $out = array();
    exec('php -l ' . escapeshellarg($f) . ' 2>&1', $out, $code);
    if ($code === 0) {
        qa_pass('Syntax: ' . basename($f));
    } else {
        qa_fail('Syntax error: ' . basename($f) . ' — ' . implode(' ', $out));
    }
}

if (is_file($root . '/setup-visitor-counter.php')) {
    qa_fail('setup-visitor-counter.php still exposed — delete it');
} else {
    qa_pass('setup-visitor-counter.php removed');
}

$sec = file_get_contents($root . '/system/halchal_security.php');
if (strpos($sec, 'enforceAdminRequestAuth') !== false) {
    qa_pass('Admin AJAX auth gate present');
} else {
    qa_fail('Admin AJAX auth gate missing');
}

$ipoCron = file_get_contents($root . '/cron/ipo-status-cron.php');
if (strpos($ipoCron, 'hash_equals') !== false) {
    qa_pass('IPO status cron protected');
} else {
    qa_fail('IPO status cron unprotected');
}

try {
    require_once $root . '/system/config.php';
    qa_pass('config.php loads');
    if (defined('SITE_URL') && SITE_URL !== '') {
        qa_pass('SITE_URL = ' . SITE_URL);
    } else {
        qa_fail('SITE_URL not defined');
    }
    require_once $root . '/system/database.php';
    require_once $root . '/system/function.php';
    $obj = new Functions();
    qa_pass('Database connection OK');
} catch (Throwable $e) {
    qa_warn('DB/bootstrap skipped (expected on local without live DB): ' . $e->getMessage());
}

echo "\n--- Summary ---\n";
echo "Passed: $passed\n";
echo 'Failures: ' . count($errors) . "\n";
echo 'Warnings: ' . count($warnings) . "\n";
exit(count($errors) > 0 ? 1 : 0);
