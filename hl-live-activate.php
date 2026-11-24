<?php
/**
 * ONE-TIME live license activator for cscenter.com.np
 *
 * After uploading the zip to the server, open once in the browser:
 *   https://cscenter.com.np/hl-live-activate.php?key=CsCenter#LiveActivate2061
 *
 * Then DELETE this file from the server.
 */
require_once __DIR__ . '/system/config.php';
require_once __DIR__ . '/system/lic_runtime.php';

header('Content-Type: text/html; charset=utf-8');

$expectKey = 'CsCenter#LiveActivate2061';
$got = isset($_GET['key']) ? (string) $_GET['key'] : '';
$domain = 'cscenter.com.np';

$siteHost = function_exists('halchal_license_base_host')
    ? halchal_license_base_host(halchal_license_site_host())
    : '';

if (!hash_equals($expectKey, $got)) {
    http_response_code(403);
    echo '<h1>Forbidden</h1><p>Missing or invalid key.</p>';
    exit;
}

if ($siteHost !== $domain) {
    http_response_code(400);
    echo '<h1>Config mismatch</h1><p>SITE_URL host must be <code>cscenter.com.np</code>. Current: <code>'
        . htmlspecialchars($siteHost, ENT_QUOTES, 'UTF-8') . '</code></p>';
    exit;
}

$verifiedAt = date('Y-m-d H:i:s');
$seals = halchal_license_make_seals($domain, $verifiedAt);
$ok = halchal_license_write_lock(array(
    'status' => 'verified',
    'domain' => $domain,
    'proof' => $seals['proof'],
    'seal' => $seals['seal'],
    'verified_at' => $verifiedAt,
    'last_request_at' => $verifiedAt,
    'fail_count' => '0',
));

if (!$ok) {
    http_response_code(500);
    echo '<h1>Write failed</h1><p>Could not write <code>system/license.lock</code>. Set folder permissions to 755/775.</p>';
    exit;
}

halchal_license_log('approved', $domain, 'live_bootstrap_activator');

$_SERVER['HTTP_HOST'] = $domain;
$verified = halchal_license_is_verified();

echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>License activated</title>';
echo '<style>body{font-family:system-ui,sans-serif;max-width:640px;margin:40px auto;padding:0 16px;line-height:1.5}';
echo '.ok{color:#065f46;background:#ecfdf5;border:1px solid #a7f3d0;padding:14px;border-radius:8px}';
echo '.warn{color:#92400e;background:#fffbeb;border:1px solid #fde68a;padding:14px;border-radius:8px;margin-top:16px}</style></head><body>';
echo '<div class="ok"><h1 style="margin:0 0 8px">License activated</h1>';
echo '<p><strong>Domain:</strong> ' . htmlspecialchars($domain, ENT_QUOTES, 'UTF-8') . '<br>';
echo '<strong>SITE_URL:</strong> ' . htmlspecialchars(SITE_URL, ENT_QUOTES, 'UTF-8') . '<br>';
echo '<strong>Verified at:</strong> ' . htmlspecialchars($verifiedAt, ENT_QUOTES, 'UTF-8') . '<br>';
echo '<strong>Check:</strong> ' . ($verified ? 'OK' : 'FAILED') . '</p></div>';
echo '<div class="warn"><strong>Important:</strong> Delete <code>hl-live-activate.php</code> from the server now.</div>';
echo '<p><a href="' . htmlspecialchars(SITE_URL, ENT_QUOTES, 'UTF-8') . '">Open site</a> · ';
echo '<a href="' . htmlspecialchars(rtrim(SITE_URL, '/') . '/admin-control/', ENT_QUOTES, 'UTF-8') . '">Open admin</a></p>';
echo '</body></html>';
