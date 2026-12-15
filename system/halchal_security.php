<?php
/**
 * Site security: maintenance mode, reCAPTCHA v3, error page helpers.
 */
class Halchal_Security
{
    public static function isSkippedRequest(): bool
    {
        if (defined('HALCHAL_SKIP_MAINTENANCE') && HALCHAL_SKIP_MAINTENANCE) {
            return true;
        }
        $uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
        $script = isset($_SERVER['SCRIPT_NAME']) ? basename((string) $_SERVER['SCRIPT_NAME']) : '';
        $skipScripts = array(
            'maintenance.php',
            'error-404.php',
            'error-400.php',
        );
        if (in_array($script, $skipScripts, true)) {
            return true;
        }
        if (stripos($uri, '/admin-control/') !== false || stripos($uri, '/admin-control') !== false) {
            return true;
        }
        if (stripos($uri, '/ajax/') !== false && stripos($uri, 'submit-feedback') === false) {
            // Allow feedback ajax during maintenance if needed; block others optional
        }
        return false;
    }

    public static function isAdminSessionActive(): bool
    {
        return isset($_SESSION['authid']) && (int) $_SESSION['authid'] > 0;
    }

    /** Public demo account — can browse admin, cannot save/update/delete. */
    public static function isDemoUser(): bool
    {
        return !empty($_SESSION['is_demo_user']);
    }

    public static function markDemoSession($userRow): void
    {
        $isDemo = false;
        if (is_array($userRow)) {
            if (!empty($userRow['is_demo']) && (int) $userRow['is_demo'] === 1) {
                $isDemo = true;
            } elseif (isset($userRow['u01username']) && strtolower(trim((string) $userRow['u01username'])) === 'demo') {
                $isDemo = true;
            }
        }
        $_SESSION['is_demo_user'] = $isDemo ? 1 : 0;
    }

    /**
     * Block writes for demo users (POST, actpages, delete/status toggles, admin ajax mutations).
     */
    public static function enforceDemoReadOnly($obj = null): void
    {
        if (!self::isDemoUser()) {
            return;
        }
        if (PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg') {
            return;
        }

        $script = isset($_SERVER['SCRIPT_FILENAME'])
            ? str_replace('\\', '/', (string) $_SERVER['SCRIPT_FILENAME'])
            : '';
        $scriptBase = isset($_SERVER['SCRIPT_NAME']) ? basename((string) $_SERVER['SCRIPT_NAME']) : '';
        $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string) $_SERVER['REQUEST_METHOD']) : 'GET';
        $isAdminAjax = (strpos($script, '/admin-control/ajax/') !== false);
        $isActPage = (strpos($script, '/admin-control/actpages/') !== false)
            || (isset($_GET['fol']) && $_GET['fol'] === 'actpages');
        $isFileManager = (strpos($script, '/filemanager/') !== false);
        $mutatingGet = isset($_GET['delete']) || isset($_GET['trash']) || isset($_GET['restore'])
            || (isset($_GET['action']) && in_array(strtolower((string) $_GET['action']), array('delete', 'trash', 'restore', 'publish', 'unpublish'), true));

        $block = false;
        if ($isActPage || $isFileManager) {
            $block = true;
        } elseif ($isAdminAjax && $method !== 'GET' && $method !== 'HEAD') {
            $block = true;
        } elseif ($method === 'POST' && strpos($script, '/admin-control/') !== false && $scriptBase !== 'login.php') {
            $block = true;
        } elseif ($mutatingGet && strpos($script, '/admin-control/') !== false) {
            $block = true;
        }

        if (!$block) {
            return;
        }

        $msg = 'Demo account is view-only. Saving, updating, and deleting are disabled.';
        if ($isAdminAjax || (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string) $_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')) {
            if (!headers_sent()) {
                http_response_code(403);
                header('Content-Type: application/json; charset=UTF-8');
            }
            echo json_encode(array('status' => 0, 'ok' => false, 'error' => $msg));
            exit;
        }

        if (is_object($obj) && class_exists('Page_finder')) {
            Page_finder::set_message($msg, 'warning');
            if (method_exists($obj, 'redirect')) {
                $obj->redirect('?page=dashboard');
            }
        }
        if (!headers_sent()) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=UTF-8');
        }
        echo $msg;
        exit;
    }

    public static function clientIp(): string
    {
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $parts = explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']);
            $ip = trim($parts[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
        return isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '127.0.0.1';
    }

    public static function isMaintenanceEnabled(Functions $obj): bool
    {
        return $obj->getSiteSetting('maintenance_mode', '0') === '1';
    }

    public static function isIpAllowedDuringMaintenance(Functions $obj): bool
    {
        $raw = trim($obj->getSiteSetting('maintenance_allowed_ips', ''));
        if ($raw === '') {
            return false;
        }
        $ip = self::clientIp();
        $list = preg_split('/[\s,;]+/', $raw, -1, PREG_SPLIT_NO_EMPTY);
        return in_array($ip, $list, true);
    }

    public static function enforceMaintenanceIfNeeded(Functions $obj): void
    {
        if (PHP_SAPI === 'cli') {
            return;
        }
        if (self::isSkippedRequest()) {
            return;
        }
        if (!self::isMaintenanceEnabled($obj)) {
            return;
        }
        if ($obj->isSocialPreviewCrawler()) {
            return;
        }
        if (self::isAdminSessionActive() || self::isIpAllowedDuringMaintenance($obj)) {
            return;
        }
        $target = rtrim(SITE_URL, '/') . '/maintenance.php';
        $here = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
        if (stripos($here, 'maintenance.php') !== false) {
            return;
        }
        header('HTTP/1.1 503 Service Unavailable');
        header('Retry-After: 3600');
        header('Location: ' . $target, true, 302);
        exit;
    }

    public static function isLocalEnvironment(): bool
    {
        $host = isset($_SERVER['HTTP_HOST']) ? strtolower((string) $_SERVER['HTTP_HOST']) : '';
        return $host === 'localhost'
            || strpos($host, '127.0.0.1') === 0
            || strpos($host, 'localhost:') === 0;
    }

    public static function isRecaptchaEnabled(Functions $obj): bool
    {
        if (self::isLocalEnvironment()) {
            return false;
        }
        return $obj->getSiteSetting('recaptcha_v3_enabled', '0') === '1'
            && trim($obj->getSiteSetting('recaptcha_v3_site_key', '')) !== ''
            && trim($obj->getSiteSetting('recaptcha_v3_secret_key', '')) !== '';
    }

    public static function isRecaptchaEnabledFor(Functions $obj, string $context): bool
    {
        if (!self::isRecaptchaEnabled($obj)) {
            return false;
        }
        $key = 'recaptcha_v3_on_' . $context;
        return $obj->getSiteSetting($key, '0') === '1';
    }

    /**
     * @return array{ok:bool,score:float,message:string}
     */
    public static function verifyRecaptchaV3(Functions $obj, string $token, string $action = 'submit'): array
    {
        if (!self::isRecaptchaEnabled($obj)) {
            return array('ok' => true, 'score' => 1.0, 'message' => '');
        }
        $token = trim($token);
        if ($token === '') {
            return array('ok' => false, 'score' => 0.0, 'message' => 'Security verification failed. Please refresh and try again.');
        }
        $secret = trim($obj->getSiteSetting('recaptcha_v3_secret_key', ''));
        $minScore = (float) $obj->getSiteSetting('recaptcha_v3_min_score', '0.5');
        if ($minScore < 0.1) {
            $minScore = 0.1;
        }
        if ($minScore > 0.9) {
            $minScore = 0.9;
        }
        $payload = http_build_query(array(
            'secret' => $secret,
            'response' => $token,
            'remoteip' => self::clientIp(),
        ));
        $ctx = stream_context_create(array(
            'http' => array(
                'method' => 'POST',
                'header' => "Content-type: application/x-www-form-urlencoded\r\n",
                'content' => $payload,
                'timeout' => 12,
            ),
        ));
        $raw = @file_get_contents('https://www.google.com/recaptcha/api/siteverify', false, $ctx);
        if ($raw === false) {
            return array('ok' => false, 'score' => 0.0, 'message' => 'Could not verify security token. Try again later.');
        }
        $data = json_decode($raw, true);
        if (!is_array($data) || empty($data['success'])) {
            return array('ok' => false, 'score' => 0.0, 'message' => 'Security verification failed.');
        }
        $score = isset($data['score']) ? (float) $data['score'] : 0.0;
        $respAction = isset($data['action']) ? (string) $data['action'] : '';
        if ($action !== '' && $respAction !== '' && $respAction !== $action) {
            return array('ok' => false, 'score' => $score, 'message' => 'Invalid security action.');
        }
        if ($score < $minScore) {
            return array('ok' => false, 'score' => $score, 'message' => 'Security check score too low. Please try again.');
        }
        return array('ok' => true, 'score' => $score, 'message' => '');
    }

    public static function recaptchaSiteKey(Functions $obj): string
    {
        return trim($obj->getSiteSetting('recaptcha_v3_site_key', ''));
    }

    public static function getErrorPageContent(Functions $obj, int $code): array
    {
        if ($code === 400) {
            return array(
                'title' => $obj->getSiteSetting('error_400_title', 'Bad Request'),
                'message' => $obj->getSiteSetting('error_400_message', 'The request could not be understood. Please check the link and try again.'),
                'image' => self::getErrorPageImageUrl($obj, 400),
            );
        }
        return array(
            'title' => $obj->getSiteSetting('error_404_title', 'Page Not Found'),
            'message' => $obj->getSiteSetting('error_404_message', 'The page you are looking for does not exist or may have been moved.'),
            'image' => self::getErrorPageImageUrl($obj, 404),
        );
    }

    public static function getErrorPageImageUrl(Functions $obj, int $code): string
    {
        $key = ($code === 400) ? 'error_400_image' : 'error_404_image';
        $rel = trim($obj->getSiteSetting($key, ''));
        if ($rel === '') {
            return '';
        }
        $rel = str_replace('\\', '/', $rel);
        if (strpos($rel, '..') !== false || strpos($rel, 'errors/') !== 0) {
            return '';
        }
        $full = APP_ROOT . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
        if (!is_file($full)) {
            return '';
        }
        $parts = explode('/', $rel);
        $encoded = array();
        foreach ($parts as $part) {
            $encoded[] = rawurlencode($part);
        }
        return IMAGE_URL . implode('/', $encoded);
    }

    /** Block unauthenticated access to admin AJAX and direct actpage URLs. */
    public static function enforceAdminRequestAuth($usr): void
    {
        if (defined('HALCHAL_SKIP_ADMIN_AUTH') && HALCHAL_SKIP_ADMIN_AUTH) {
            return;
        }
        $script = isset($_SERVER['SCRIPT_FILENAME'])
            ? str_replace('\\', '/', (string) $_SERVER['SCRIPT_FILENAME'])
            : '';
        if ($script === '') {
            return;
        }
        $needsAuth = (strpos($script, '/admin-control/ajax/') !== false)
            || (strpos($script, '/admin-control/actpages/') !== false);
        if (!$needsAuth) {
            return;
        }
        if (is_object($usr) && method_exists($usr, 'is_loggedin') && $usr->is_loggedin()) {
            return;
        }
        if (!headers_sent()) {
            http_response_code(403);
            header('Content-Type: application/json; charset=UTF-8');
        }
        echo json_encode(array('status' => 0, 'error' => 'Unauthorized'));
        exit;
    }
}
