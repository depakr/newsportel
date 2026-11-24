<?php
/**
 * One-shot: write verified license.lock for cscenter.com.np using current SITE_URL.
 * CLI: php system/activate_live_license.php
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lic_runtime.php';

$domain = 'cscenter.com.np';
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
    fwrite(STDERR, "Failed to write license.lock\n");
    exit(1);
}

halchal_license_log('approved', $domain, 'preactivated_for_live_deploy');

// Simulate host for verify check
$_SERVER['HTTP_HOST'] = $domain;
$info = halchal_license_status_info();

echo "SITE_URL=" . SITE_URL . PHP_EOL;
echo "Wrote license.lock for {$domain}\n";
echo "verified_at={$verifiedAt}\n";
echo "status_info=" . $info['status'] . " verified=" . ($info['verified'] ? 'yes' : 'no') . PHP_EOL;
echo "halchal_license_is_verified=" . (halchal_license_is_verified() ? 'YES' : 'NO') . PHP_EOL;
