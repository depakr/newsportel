<?php
/**
 * Domain license — email activation by developer.
 *
 * Flow: Admin logs in → Request verification → email to developer →
 * developer clicks Approve → site unlocks for that domain.
 *
 * Developer email is HARDCODED here (not in DB / not editable in admin).
 * Encode this file with ionCube before client delivery.
 */

if (defined('HALCHAL_LICENSE_LOADED')) {
    return;
}
define('HALCHAL_LICENSE_LOADED', true);

/** @deprecated kept only so old defines do not break; real key is derived below. */
define('HALCHAL_LICENSE_SECRET', 'HcL1c3ns3#DpK2061!Halchal@Lock');

/** Opaque approve token lifetime (seconds). */
define('HALCHAL_LICENSE_TOKEN_TTL', 86400);

/** Max failed approve attempts before pending token is wiped. */
define('HALCHAL_LICENSE_MAX_FAILS', 8);

/** Lock file (under system/ — blocked from web by .htaccess). */
define('HALCHAL_LICENSE_LOCK', __DIR__ . DIRECTORY_SEPARATOR . 'license.lock');

/** Append-only verification log (not web-accessible). */
define('HALCHAL_LICENSE_LOG', __DIR__ . DIRECTORY_SEPARATOR . 'license.log');

/**
 * Developer approval email — NOT stored in database, NOT changeable via admin.
 * Obfuscated so it does not appear as plain text in dumps/searches of the DB.
 */
if (!function_exists('halchal_license_developer_email')) {
    function halchal_license_developer_email()
    {
        // dipak2061@gmail.com
        return base64_decode('ZGlwYWsyMDYxQGdtYWlsLmNvbQ==');
    }
}

/**
 * Binary crypto key — split/obfuscated parts + path pepper (not a single editable string).
 */
if (!function_exists('halchal_license_crypto_key')) {
    function halchal_license_crypto_key()
    {
        static $key = null;
        if ($key !== null) {
            return $key;
        }
        $p1 = base64_decode('SGNMMWMzbjMjRHBLMjA2MSE='); // HcL1c3ns3#DpK2061!
        $p2 = base64_decode('SGFsY2hhbEBkb21haW4tbGljZW5zZS12Mg=='); // Halchal@domain-license-v2
        $p3 = hash('sha256', __DIR__ . '|license.php|v2', true);
        $key = hash('sha512', $p1 . "\0" . $p2 . "\0" . $p3 . "\0" . HALCHAL_LICENSE_SECRET, true);
        return $key;
    }
}

if (!function_exists('halchal_license_normalize_host')) {
    function halchal_license_normalize_host($host)
    {
        $host = strtolower(trim((string) $host));
        if ($host === '') {
            return '';
        }
        if (strpos($host, ':') !== false) {
            $parts = explode(':', $host, 2);
            $host = $parts[0];
        }
        return $host;
    }
}

if (!function_exists('halchal_license_base_host')) {
    function halchal_license_base_host($host)
    {
        $host = halchal_license_normalize_host($host);
        if (strpos($host, 'www.') === 0) {
            $host = substr($host, 4);
        }
        return $host;
    }
}

if (!function_exists('halchal_license_current_host')) {
    function halchal_license_current_host()
    {
        if (!empty($_SERVER['HTTP_HOST'])) {
            return halchal_license_normalize_host($_SERVER['HTTP_HOST']);
        }
        if (!empty($_SERVER['SERVER_NAME'])) {
            return halchal_license_normalize_host($_SERVER['SERVER_NAME']);
        }
        if (defined('SITE_URL')) {
            $p = parse_url(SITE_URL);
            return isset($p['host']) ? halchal_license_normalize_host($p['host']) : '';
        }
        return '';
    }
}

if (!function_exists('halchal_license_site_host')) {
    function halchal_license_site_host()
    {
        if (!defined('SITE_URL')) {
            return '';
        }
        $p = parse_url(SITE_URL);
        return isset($p['host']) ? halchal_license_normalize_host($p['host']) : '';
    }
}

if (!function_exists('halchal_license_is_local_dev')) {
    /**
     * Localhost is NOT auto-licensed.
     * Emergency bypass (both required):
     *   define('HALCHAL_LICENSE_BYPASS', true);
     *   define('HALCHAL_LICENSE_BYPASS_KEY', 'RtGuard#Hc#2061');
     */
    function halchal_license_is_local_dev()
    {
        return false;
    }
}

if (!function_exists('halchal_license_bypass_ok')) {
    function halchal_license_bypass_ok()
    {
        if (!defined('HALCHAL_LICENSE_BYPASS') || !HALCHAL_LICENSE_BYPASS) {
            return false;
        }
        if (!defined('HALCHAL_LICENSE_BYPASS_KEY')) {
            return false;
        }
        $expect = hash('sha256', 'hl-bypass-v3|' . base64_decode('UnRHdWFyZCNIYyMyMDYx'));
        return hash_equals($expect, hash('sha256', 'hl-bypass-v3|' . (string) HALCHAL_LICENSE_BYPASS_KEY));
    }
}

if (!function_exists('halchal_license_proof')) {
    function halchal_license_proof($domain, $verifiedAt = '')
    {
        $domain = halchal_license_base_host($domain);
        $verifiedAt = (string) $verifiedAt;
        $material = 'v2|verified|' . $domain . '|' . $verifiedAt . '|' . (defined('SITE_URL') ? SITE_URL : '');
        return hash_hmac('sha512', $material, halchal_license_crypto_key());
    }
}

if (!function_exists('halchal_license_make_seals')) {
    function halchal_license_make_seals($domain, $verifiedAt)
    {
        require_once __DIR__ . '/lic_runtime.php';
        $site = defined('SITE_URL') ? (string) SITE_URL : '';
        return array(
            'proof' => halchal_license_proof($domain, $verifiedAt),
            'seal' => _hl_rt_seal($domain, $verifiedAt, $site),
        );
    }
}

if (!function_exists('halchal_license_read_lock')) {
    function halchal_license_read_lock()
    {
        if (!is_file(HALCHAL_LICENSE_LOCK)) {
            return array();
        }
        $raw = @file_get_contents(HALCHAL_LICENSE_LOCK);
        if ($raw === false || $raw === '') {
            return array();
        }
        $data = array();
        foreach (preg_split('/\r\n|\r|\n/', $raw) as $line) {
            $line = trim($line);
            if ($line === '' || strpos($line, '=') === false) {
                continue;
            }
            list($k, $v) = explode('=', $line, 2);
            $data[trim($k)] = trim($v);
        }
        return $data;
    }
}

if (!function_exists('halchal_license_write_lock')) {
    function halchal_license_write_lock(array $data)
    {
        $lines = array();
        foreach ($data as $k => $v) {
            $lines[] = $k . '=' . str_replace(array("\r", "\n"), '', (string) $v);
        }
        return @file_put_contents(HALCHAL_LICENSE_LOCK, implode("\n", $lines) . "\n", LOCK_EX) !== false;
    }
}

if (!function_exists('halchal_license_log')) {
    function halchal_license_log($event, $domain, $detail = '')
    {
        $line = date('Y-m-d H:i:s') . ' | ' . str_replace(array("\r", "\n", '|'), ' ', (string) $event)
            . ' | ' . str_replace(array("\r", "\n", '|'), ' ', (string) $domain)
            . ' | ' . str_replace(array("\r", "\n"), ' ', (string) $detail)
            . "\n";
        @file_put_contents(HALCHAL_LICENSE_LOG, $line, FILE_APPEND | LOCK_EX);
    }
}

if (!function_exists('halchal_license_read_log')) {
    function halchal_license_read_log($limit = 50)
    {
        if (!is_file(HALCHAL_LICENSE_LOG)) {
            return array();
        }
        $raw = @file(HALCHAL_LICENSE_LOG, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($raw === false || $raw === array()) {
            return array();
        }
        $raw = array_reverse($raw);
        $limit = max(1, min(200, (int) $limit));
        $rows = array();
        foreach (array_slice($raw, 0, $limit) as $line) {
            $parts = array_map('trim', explode('|', $line, 4));
            $rows[] = array(
                'time' => isset($parts[0]) ? $parts[0] : '',
                'event' => isset($parts[1]) ? $parts[1] : '',
                'domain' => isset($parts[2]) ? $parts[2] : '',
                'detail' => isset($parts[3]) ? $parts[3] : '',
            );
        }
        return $rows;
    }
}

if (!function_exists('halchal_license_status_info')) {
    function halchal_license_status_info()
    {
        $lock = halchal_license_read_lock();
        $verified = halchal_license_is_verified();
        $status = 'inactive';
        if ($verified) {
            $status = 'verified';
        } elseif (!empty($lock['status']) && $lock['status'] === 'pending') {
            $status = 'pending';
        } elseif (!empty($lock['status']) && $lock['status'] === 'revoked') {
            $status = 'revoked';
        }
        return array(
            'status' => $status,
            'verified' => $verified,
            'domain' => isset($lock['domain']) ? $lock['domain'] : '',
            'verified_at' => isset($lock['verified_at']) ? $lock['verified_at'] : '',
            'revoked_at' => isset($lock['revoked_at']) ? $lock['revoked_at'] : '',
            'last_request_at' => isset($lock['last_request_at']) ? $lock['last_request_at'] : '',
            'current_host' => halchal_license_current_host(),
            'site_url' => defined('SITE_URL') ? SITE_URL : '',
        );
    }
}

if (!function_exists('halchal_license_is_verified')) {
    function halchal_license_is_verified()
    {
        if (halchal_license_bypass_ok()) {
            return true;
        }
        if (halchal_license_is_local_dev()) {
            return true;
        }

        $host = halchal_license_current_host();
        $site = halchal_license_site_host();
        if ($host === '' || $site === '') {
            return false;
        }
        if (halchal_license_base_host($host) !== halchal_license_base_host($site)) {
            return false;
        }

        $lock = halchal_license_read_lock();
        if (empty($lock['status']) || $lock['status'] !== 'verified') {
            return false;
        }
        if (empty($lock['domain']) || empty($lock['proof']) || empty($lock['seal']) || empty($lock['verified_at'])) {
            return false;
        }
        if (halchal_license_base_host($lock['domain']) !== halchal_license_base_host($host)) {
            return false;
        }
        $expected = halchal_license_proof(
            $lock['domain'],
            isset($lock['verified_at']) ? $lock['verified_at'] : ''
        );
        if (!hash_equals($expected, $lock['proof'])) {
            return false;
        }
        // Dual seal (second runtime key) — both must pass
        require_once __DIR__ . '/lic_runtime.php';
        $sealExpect = _hl_rt_seal(
            halchal_license_base_host($lock['domain']),
            $lock['verified_at'],
            defined('SITE_URL') ? SITE_URL : ''
        );
        return hash_equals($sealExpect, (string) $lock['seal']);
    }
}

if (!function_exists('halchal_license_token_payload')) {
    function halchal_license_token_payload($id, $secret, $domain, $expires)
    {
        return implode('|', array(
            'approve-v2',
            $id,
            $secret,
            halchal_license_base_host($domain),
            (string) (int) $expires,
            defined('SITE_URL') ? (string) SITE_URL : '',
        ));
    }
}

if (!function_exists('halchal_license_make_token')) {
    /**
     * Opaque single-use key: 64-hex id + 64-hex secret (256-bit each).
     * Domain is NOT in the URL — only in server-side HMAC.
     *
     * @return array{url_key:string,pending_id:string,pending_hash:string,pending_expires:int}
     */
    function halchal_license_make_token($domain)
    {
        $domain = halchal_license_base_host($domain);
        $id = bin2hex(random_bytes(32));
        $secret = bin2hex(random_bytes(32));
        $expires = time() + (int) HALCHAL_LICENSE_TOKEN_TTL;
        $hash = hash_hmac(
            'sha512',
            halchal_license_token_payload($id, $secret, $domain, $expires),
            halchal_license_crypto_key()
        );
        return array(
            'url_key' => $id . '.' . $secret,
            'pending_id' => $id,
            'pending_hash' => $hash,
            'pending_expires' => $expires,
        );
    }
}

if (!function_exists('halchal_license_parse_url_key')) {
    function halchal_license_parse_url_key($key)
    {
        $key = trim((string) $key);
        if (!preg_match('/^[a-f0-9]{64}\.[a-f0-9]{64}$/', $key)) {
            return null;
        }
        $parts = explode('.', $key, 2);
        return array('id' => $parts[0], 'secret' => $parts[1]);
    }
}

if (!function_exists('halchal_license_bump_fail')) {
    function halchal_license_bump_fail(array $lock, $domain, $reason)
    {
        $fails = isset($lock['fail_count']) ? ((int) $lock['fail_count'] + 1) : 1;
        halchal_license_log('approve_fail', $domain, $reason . ' #' . $fails);
        if ($fails >= (int) HALCHAL_LICENSE_MAX_FAILS) {
            halchal_license_write_lock(array(
                'status' => 'inactive',
                'domain' => $domain,
                'proof' => '',
                'fail_count' => $fails,
                'last_request_at' => isset($lock['last_request_at']) ? $lock['last_request_at'] : date('Y-m-d H:i:s'),
            ));
            return array('ok' => false, 'message' => 'Too many invalid attempts. Request a new verification email.');
        }
        $lock['fail_count'] = (string) $fails;
        halchal_license_write_lock($lock);
        return array('ok' => false, 'message' => 'Invalid or expired approval link.');
    }
}

if (!function_exists('halchal_license_peek_token')) {
    function halchal_license_peek_token($urlKey)
    {
        $parsed = halchal_license_parse_url_key($urlKey);
        if ($parsed === null) {
            return array('ok' => false, 'message' => 'Invalid approval link.');
        }
        $lock = halchal_license_read_lock();
        if (empty($lock['status']) || $lock['status'] !== 'pending') {
            return array('ok' => false, 'message' => 'No pending verification for this site.');
        }
        if (empty($lock['pending_id']) || empty($lock['pending_hash']) || empty($lock['pending_expires']) || empty($lock['domain'])) {
            return array('ok' => false, 'message' => 'Pending verification is incomplete. Request a new email.');
        }
        if (!hash_equals((string) $lock['pending_id'], $parsed['id'])) {
            return array('ok' => false, 'message' => 'Invalid approval link.');
        }
        if (time() > (int) $lock['pending_expires']) {
            return array('ok' => false, 'message' => 'This approval link has expired. Request a new verification.');
        }
        $domain = halchal_license_base_host($lock['domain']);
        $expected = hash_hmac(
            'sha512',
            halchal_license_token_payload($parsed['id'], $parsed['secret'], $domain, $lock['pending_expires']),
            halchal_license_crypto_key()
        );
        if (!hash_equals((string) $lock['pending_hash'], $expected)) {
            return array('ok' => false, 'message' => 'Invalid approval link.');
        }
        $current = halchal_license_base_host(halchal_license_current_host());
        $site = halchal_license_base_host(halchal_license_site_host());
        if ($domain === '' || ($current !== $domain && $site !== $domain)) {
            return array(
                'ok' => false,
                'message' => 'Open this approval link on the licensed domain (' . $domain . ').',
            );
        }
        return array('ok' => true, 'domain' => $domain, 'expires' => (int) $lock['pending_expires']);
    }
}

if (!function_exists('halchal_license_send_request_email')) {
    function halchal_license_send_request_email($domain)
    {
        $domain = halchal_license_base_host($domain);
        if ($domain === '') {
            return array('ok' => false, 'message' => 'Invalid domain.');
        }

        $lock = halchal_license_read_lock();
        if (!empty($lock['last_request_at'])) {
            $last = strtotime($lock['last_request_at']);
            $waitSec = in_array($domain, array('localhost', '127.0.0.1'), true) ? 30 : 90;
            if ($last && (time() - $last) < $waitSec) {
                return array('ok' => false, 'message' => 'Please wait a moment before requesting again.');
            }
        }

        $tok = halchal_license_make_token($domain);
        // Do not rawurlencode the key — it is [a-f0-9.] only; encoding can confuse some mail clients.
        $approveUrl = rtrim(SITE_URL, '/') . '/hl-activate.php?k=' . $tok['url_key'];
        $to = halchal_license_developer_email();
        $subject = 'Halchal domain license request: ' . $domain;

        // Plain text only — HTML/QP multipart was breaking the activate URL in Gmail (404 / k=3D...).
        $plainBody = "Domain license request\r\n\r\n"
            . "Domain: " . $domain . "\r\n"
            . "SITE_URL: " . (defined('SITE_URL') ? SITE_URL : '') . "\r\n"
            . "Time: " . date('Y-m-d H:i:s') . "\r\n"
            . "Link expires: 24 hours (single use)\r\n\r\n"
            . "Open this link, then click Confirm:\r\n"
            . $approveUrl . "\r\n\r\n"
            . "Email scanners will not activate the license.\r\n";

        $sent = false;
        $mailError = '';
        $autoload = dirname(__DIR__) . '/classes/mailer/PHPMailerAutoload.php';
        if (is_file($autoload)) {
            require_once $autoload;
            try {
                $mail = new PHPMailer();
                $mail->CharSet = 'UTF-8';
                $mail->Encoding = '8bit';
                $mail->isHTML(false);
                $fromHost = preg_match('/^[a-z0-9.-]+$/i', $domain) ? $domain : 'localhost';
                $mail->setFrom('noreply@' . $fromHost, 'Halchal License');
                $mail->addAddress($to);
                $mail->Subject = $subject;
                $mail->Body = $plainBody;
                $sent = $mail->send();
                if (!$sent) {
                    $mailError = $mail->ErrorInfo;
                }
            } catch (Exception $e) {
                $mailError = $e->getMessage();
            }
        }

        if (!$sent) {
            $fromHost = preg_match('/^[a-z0-9.-]+$/i', $domain) ? $domain : 'localhost';
            $headers = array();
            $headers[] = 'MIME-Version: 1.0';
            $headers[] = 'Content-Type: text/plain; charset=UTF-8';
            $headers[] = 'Content-Transfer-Encoding: 8bit';
            $headers[] = 'From: Halchal License <noreply@' . $fromHost . '>';
            $headers[] = 'Reply-To: noreply@' . $fromHost;
            $headers[] = 'X-Mailer: Halchal-License';
            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $sent = @mail($to, $encodedSubject, $plainBody, implode("\r\n", $headers));
        }

        $isLocalHost = in_array($domain, array('localhost', '127.0.0.1'), true);

        halchal_license_write_lock(array(
            'status' => 'pending',
            'domain' => $domain,
            'pending_id' => $tok['pending_id'],
            'pending_hash' => $tok['pending_hash'],
            'pending_expires' => (string) $tok['pending_expires'],
            'fail_count' => '0',
            'last_request_at' => date('Y-m-d H:i:s'),
            'proof' => '',
        ));

        if ($sent) {
            halchal_license_log('request_sent', $domain, 'mail_ok opaque_token');
            return array(
                'ok' => true,
                'mail_sent' => true,
                'message' => 'Verification request sent to the developer. The site will unlock after they approve.',
            );
        }

        if ($isLocalHost || (defined('DEBUG_MODE') && DEBUG_MODE)) {
            halchal_license_log('request_local_fallback', $domain, 'mail_failed_show_link');
            return array(
                'ok' => true,
                'mail_sent' => false,
                'approve_url' => $approveUrl,
                'message' => 'Email could not be sent on this computer (normal on XAMPP). Open the approve link below, then confirm (developer only).',
            );
        }

        halchal_license_log('request_failed', $domain, $mailError !== '' ? $mailError : 'mail_failed');
        return array(
            'ok' => false,
            'message' => 'Could not send email. Check server mail settings.' . ($mailError !== '' ? ' (' . $mailError . ')' : ''),
        );
    }
}

if (!function_exists('halchal_license_approve_token')) {
    function halchal_license_approve_token($urlKey)
    {
        $parsed = halchal_license_parse_url_key($urlKey);
        $lock = halchal_license_read_lock();
        $domain = !empty($lock['domain']) ? halchal_license_base_host($lock['domain']) : halchal_license_base_host(halchal_license_current_host());

        if ($parsed === null) {
            return halchal_license_bump_fail($lock, $domain, 'bad_format');
        }
        if (empty($lock['status']) || $lock['status'] !== 'pending') {
            halchal_license_log('approve_fail', $domain, 'not_pending');
            return array('ok' => false, 'message' => 'No pending verification for this site.');
        }
        if (empty($lock['pending_id']) || empty($lock['pending_hash']) || empty($lock['pending_expires'])) {
            return halchal_license_bump_fail($lock, $domain, 'incomplete_pending');
        }
        if (!hash_equals((string) $lock['pending_id'], $parsed['id'])) {
            return halchal_license_bump_fail($lock, $domain, 'id_mismatch');
        }
        if (time() > (int) $lock['pending_expires']) {
            halchal_license_write_lock(array(
                'status' => 'inactive',
                'domain' => $domain,
                'proof' => '',
                'last_request_at' => isset($lock['last_request_at']) ? $lock['last_request_at'] : '',
            ));
            halchal_license_log('approve_fail', $domain, 'expired');
            return array('ok' => false, 'message' => 'This approval link has expired. Request a new verification.');
        }

        $expected = hash_hmac(
            'sha512',
            halchal_license_token_payload($parsed['id'], $parsed['secret'], $domain, $lock['pending_expires']),
            halchal_license_crypto_key()
        );
        if (!hash_equals((string) $lock['pending_hash'], $expected)) {
            return halchal_license_bump_fail($lock, $domain, 'hmac_mismatch');
        }

        $current = halchal_license_base_host(halchal_license_current_host());
        $site = halchal_license_base_host(halchal_license_site_host());
        if ($domain === '' || ($current !== $domain && $site !== $domain)) {
            return array(
                'ok' => false,
                'message' => 'Open this approval link on the domain being licensed (' . $domain . ').',
            );
        }

        $verifiedAt = date('Y-m-d H:i:s');
        $seals = halchal_license_make_seals($domain, $verifiedAt);
        $ok = halchal_license_write_lock(array(
            'status' => 'verified',
            'domain' => $domain,
            'proof' => $seals['proof'],
            'seal' => $seals['seal'],
            'verified_at' => $verifiedAt,
            'last_request_at' => isset($lock['last_request_at']) ? $lock['last_request_at'] : $verifiedAt,
            'fail_count' => '0',
        ));

        if (!$ok) {
            return array('ok' => false, 'message' => 'Could not write license lock file. Check folder permissions on system/.');
        }

        halchal_license_log('approved', $domain, 'single_use_token_consumed');
        return array('ok' => true, 'message' => 'Domain licensed successfully: ' . $domain);
    }
}

if (!function_exists('halchal_license_revoke_key_ok')) {
    /**
     * Developer revoke key is NOT stored in this file (only a hash).
     * Keep your private copy of the key offline. Never put it in admin/DB.
     */
    function halchal_license_revoke_key_ok($key)
    {
        $key = (string) $key;
        if ($key === '' || strlen($key) < 12) {
            return false;
        }
        // sha256("hl-revoke-v1|" + secret) — secret itself is not in source
        $a = '0a88076ed69344c79b7eae75d5c10389';
        $b = 'fe9d0169a9cbecedcbd3dfa2b0be852f';
        $stored = $a . $b;
        return hash_equals($stored, hash('sha256', 'hl-revoke-v1|' . $key));
    }
}

if (!function_exists('halchal_license_revoke')) {
    /**
     * Block / force re-verify: wipes verified lock for this install.
     */
    function halchal_license_revoke($key, $reason = 'developer_revoke')
    {
        if (!halchal_license_revoke_key_ok($key)) {
            halchal_license_log('revoke_denied', halchal_license_base_host(halchal_license_current_host()), 'bad_key');
            return array('ok' => false, 'message' => 'Invalid revoke key.');
        }

        $lock = halchal_license_read_lock();
        $domain = !empty($lock['domain'])
            ? halchal_license_base_host($lock['domain'])
            : halchal_license_base_host(halchal_license_current_host());

        $ok = halchal_license_write_lock(array(
            'status' => 'revoked',
            'domain' => $domain,
            'proof' => '',
            'seal' => '',
            'verified_at' => '',
            'revoked_at' => date('Y-m-d H:i:s'),
            'last_request_at' => isset($lock['last_request_at']) ? $lock['last_request_at'] : '',
            'fail_count' => '0',
        ));

        if (!$ok) {
            return array('ok' => false, 'message' => 'Could not write license.lock. Check permissions.');
        }

        halchal_license_log('revoked', $domain, $reason);
        return array(
            'ok' => true,
            'message' => 'License blocked for ' . $domain . '. Site requires a new verification request.',
        );
    }
}

if (!function_exists('halchal_license_is_exempt_script')) {
    function halchal_license_is_exempt_script()
    {
        $script = isset($_SERVER['SCRIPT_NAME']) ? basename((string) $_SERVER['SCRIPT_NAME']) : '';
        $exempt = array(
            'login.php',
            'forgot-password.php',
            'reset-password.php',
            'reset_password_helper.php',
            'domain-verify.php',
            'license-approve.php',
            'hl-activate.php',
            'hl-live-activate.php',
            'hl-revoke.php',
            'logout.php',
            'maintenance.php',
            'error-404.php',
            'error-400.php',
        );
        return in_array($script, $exempt, true);
    }
}

if (!function_exists('halchal_license_deny_pending')) {
    function halchal_license_deny_pending()
    {
        if (!headers_sent()) {
            http_response_code(403);
            header('Content-Type: text/html; charset=UTF-8');
            header('X-Robots-Tag: noindex, nofollow');
        }
        $adminLogin = defined('ADMIN_URL') ? ADMIN_URL . 'login.php' : '/admin-control/login.php';
        echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>License required</title>'
            . '<style>body{font-family:system-ui,sans-serif;background:#f4f6f8;margin:0;padding:40px 16px;color:#222}'
            . '.box{max-width:480px;margin:0 auto;background:#fff;padding:28px;border-radius:8px;box-shadow:0 2px 12px rgba(0,0,0,.08)}'
            . 'a{color:#0d6efd}</style></head><body><div class="box">'
            . '<h1 style="font-size:1.25rem;margin:0 0 12px">Domain license required</h1>'
            . '<p>This site is not activated for this domain yet. An administrator must log in and request verification from the developer.</p>'
            . '<p><a href="' . htmlspecialchars($adminLogin, ENT_QUOTES, 'UTF-8') . '">Admin login</a></p>'
            . '</div></body></html>';
        exit;
    }
}

if (!function_exists('halchal_license_is_admin_path')) {
    function halchal_license_is_admin_path()
    {
        $uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
        $script = isset($_SERVER['SCRIPT_NAME']) ? (string) $_SERVER['SCRIPT_NAME'] : '';
        return (stripos($uri, '/admin-control/') !== false)
            || (stripos($script, '/admin-control/') !== false)
            || (stripos($script, '\\admin-control\\') !== false);
    }
}

if (!function_exists('halchal_license_enforce')) {
    function halchal_license_enforce()
    {
        if (PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg') {
            return;
        }
        if (halchal_license_bypass_ok()) {
            return;
        }
        if (halchal_license_is_verified()) {
            return;
        }
        if (halchal_license_is_exempt_script()) {
            return;
        }
        // Logged-in admin may open domain-verify (headSec forces that page)
        if (halchal_license_is_admin_path() && !empty($_SESSION['authid'])) {
            return;
        }
        halchal_license_deny_pending();
    }
}

require_once __DIR__ . '/lic_runtime.php';
halchal_license_enforce();
_hl_rt_enforce();
