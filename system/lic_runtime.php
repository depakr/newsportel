<?php
/**
 * Secondary license runtime (encode with ionCube together with license.php).
 * Independent seal check — patching only license.php is not enough.
 */
if (defined('HALCHAL_LIC_RT')) {
    return;
}
define('HALCHAL_LIC_RT', 1);

if (!function_exists('_hl_rt_key')) {
    function _hl_rt_key()
    {
        static $k = null;
        if ($k !== null) {
            return $k;
        }
        $a = base64_decode('UnRHdWFyZCNIYyMyMDYx'); // RtGuard#Hc#2061
        $b = base64_decode('c2VhbC12My1kb21haW4tbG9jaw=='); // seal-v3-domain-lock
        $c = hash('sha256', dirname(__FILE__) . '|lic_runtime|v3', true);
        $k = hash('sha512', $a . "\x1e" . $b . "\x1e" . $c, true);
        return $k;
    }
}

if (!function_exists('_hl_rt_seal')) {
    function _hl_rt_seal($domain, $verifiedAt, $siteUrl)
    {
        $domain = strtolower(preg_replace('/^www\./', '', trim((string) $domain)));
        $payload = 'seal-v3|' . $domain . '|' . (string) $verifiedAt . '|' . (string) $siteUrl;
        return hash_hmac('sha512', $payload, _hl_rt_key());
    }
}

if (!function_exists('_hl_rt_read_lock')) {
    function _hl_rt_read_lock()
    {
        $f = dirname(__FILE__) . DIRECTORY_SEPARATOR . 'license.lock';
        if (!is_file($f)) {
            return array();
        }
        $out = array();
        foreach (preg_split('/\r\n|\r|\n/', (string) @file_get_contents($f)) as $line) {
            $line = trim($line);
            if ($line === '' || strpos($line, '=') === false) {
                continue;
            }
            list($k, $v) = explode('=', $line, 2);
            $out[trim($k)] = trim($v);
        }
        return $out;
    }
}

if (!function_exists('_hl_rt_host')) {
    function _hl_rt_host()
    {
        $h = '';
        if (!empty($_SERVER['HTTP_HOST'])) {
            $h = (string) $_SERVER['HTTP_HOST'];
        } elseif (!empty($_SERVER['SERVER_NAME'])) {
            $h = (string) $_SERVER['SERVER_NAME'];
        } elseif (defined('SITE_URL')) {
            $p = parse_url(SITE_URL);
            $h = isset($p['host']) ? $p['host'] : '';
        }
        $h = strtolower(trim($h));
        if (strpos($h, ':') !== false) {
            $h = explode(':', $h, 2)[0];
        }
        if (strpos($h, 'www.') === 0) {
            $h = substr($h, 4);
        }
        return $h;
    }
}

if (!function_exists('_hl_rt_exempt')) {
    function _hl_rt_exempt()
    {
        if (PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg') {
            return true;
        }
        $script = isset($_SERVER['SCRIPT_NAME']) ? basename((string) $_SERVER['SCRIPT_NAME']) : '';
        static $ok = array(
            'login.php' => 1,
            'forgot-password.php' => 1,
            'reset-password.php' => 1,
            'reset_password_helper.php' => 1,
            'domain-verify.php' => 1,
            'license-approve.php' => 1,
            'hl-activate.php' => 1,
            'hl-live-activate.php' => 1,
            'hl-revoke.php' => 1,
            'logout.php' => 1,
            'maintenance.php' => 1,
            'error-404.php' => 1,
            'error-400.php' => 1,
        );
        return isset($ok[$script]);
    }
}

if (!function_exists('_hl_rt_bypass')) {
    function _hl_rt_bypass()
    {
        // Requires BOTH flags — trivial HALCHAL_LICENSE_BYPASS alone is ignored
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

if (!function_exists('_hl_rt_valid')) {
    /** Independent validity — does not trust halchal_license_is_verified(). */
    function _hl_rt_valid()
    {
        if (_hl_rt_bypass()) {
            return true;
        }
        $lock = _hl_rt_read_lock();
        if (empty($lock['status']) || $lock['status'] !== 'verified') {
            return false;
        }
        if (empty($lock['domain']) || empty($lock['seal']) || empty($lock['verified_at'])) {
            return false;
        }
        $host = _hl_rt_host();
        $dom = strtolower(preg_replace('/^www\./', '', (string) $lock['domain']));
        if ($host === '' || $dom === '' || $host !== $dom) {
            return false;
        }
        $site = defined('SITE_URL') ? (string) SITE_URL : '';
        $siteHost = '';
        if ($site !== '') {
            $p = parse_url($site);
            $siteHost = isset($p['host']) ? strtolower(preg_replace('/^www\./', '', $p['host'])) : '';
        }
        if ($siteHost === '' || $siteHost !== $dom) {
            return false;
        }
        $expect = _hl_rt_seal($dom, $lock['verified_at'], $site);
        return hash_equals($expect, (string) $lock['seal']);
    }
}

if (!function_exists('_hl_rt_deny')) {
    function _hl_rt_deny()
    {
        if (!headers_sent()) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=UTF-8');
            header('X-Robots-Tag: noindex, nofollow');
        }
        echo 'License runtime check failed.';
        exit;
    }
}

if (!function_exists('_hl_rt_enforce')) {
    function _hl_rt_enforce()
    {
        if (_hl_rt_exempt() || _hl_rt_valid()) {
            return;
        }
        $uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
        $script = isset($_SERVER['SCRIPT_NAME']) ? (string) $_SERVER['SCRIPT_NAME'] : '';
        $isAdmin = (stripos($uri, '/admin-control/') !== false)
            || (stripos($script, '/admin-control/') !== false);
        if ($isAdmin && !empty($_SESSION['authid'])) {
            return;
        }
        _hl_rt_deny();
    }
}
