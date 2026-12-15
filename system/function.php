<?php
include_once(__DIR__ . '/database.php');

class Functions extends DataBase {

    /**
     * Fix Nepali/Devanagari text that was stored as mojibake (UTF-8 bytes interpreted as Latin-1).
     * Uses online Nepali Unicode (UTF-8) for proper display. Returns corrected UTF-8 string.
     */
    /**
     * Fix Nepali/Devanagari text: ensure valid UTF-8 and fix mojibake (UTF-8 misinterpreted as Latin-1).
     * Use for all DB-sourced text on frontend and backend.
     */
    /**
     * Decode HTML entities (&lsquo; &#8216; &amp; etc.) from WordPress / DB text.
     */
    public static function decodeHtmlEntities($str) {
        if ($str === null || $str === '') {
            return (string) $str;
        }
        $str = (string) $str;
        if (strpos($str, '&') === false) {
            return $str;
        }
        $flags = ENT_QUOTES | ENT_HTML5;
        if (defined('ENT_SUBSTITUTE')) {
            $flags |= ENT_SUBSTITUTE;
        }
        $decoded = html_entity_decode($str, $flags, 'UTF-8');
        if ($decoded !== $str && strpos($decoded, '&') !== false) {
            $decoded2 = html_entity_decode($decoded, $flags, 'UTF-8');
            if ($decoded2 !== '') {
                $decoded = $decoded2;
            }
        }
        return $decoded;
    }

    public static function fixNepaliMojibake($str) {
        if ($str === null || $str === '') {
            return (string) $str;
        }
        $str = self::decodeHtmlEntities((string) $str);
        if (!function_exists('mb_convert_encoding') || !function_exists('mb_check_encoding')) {
            return $str;
        }
        $looks_like_mojibake = (strpos($str, 'à¤') !== false || strpos($str, 'à¥') !== false);
        // If string has mojibake pattern, always try to decode (even if it also has some Devanagari)
        if ($looks_like_mojibake) {
            $decoded = @mb_convert_encoding($str, 'ISO-8859-1', 'UTF-8');
            if ($decoded !== false && $decoded !== '' && mb_check_encoding($decoded, 'UTF-8')) {
                if (preg_match('/[\x{0900}-\x{097F}]/u', $decoded)) {
                    return $decoded;
                }
                if (preg_match('/[^\x20-\x7E]/u', $decoded)) {
                    return $decoded;
                }
            }
        }
        // If already valid UTF-8 with Devanagari and no mojibake, return as-is
        if (mb_check_encoding($str, 'UTF-8') && preg_match('/[\x{0900}-\x{097F}]/u', $str)) {
            return $str;
        }
        // Try classic mojibake decode
        $decoded = @mb_convert_encoding($str, 'ISO-8859-1', 'UTF-8');
        if ($decoded === false || $decoded === '') {
            return $str;
        }
        if (preg_match('/[\x{0900}-\x{097F}]/u', $decoded)) {
            return $decoded;
        }
        if ($looks_like_mojibake && mb_check_encoding($decoded, 'UTF-8')) {
            return $decoded;
        }
        if (preg_match('/[^\x20-\x7E]/u', $decoded) && mb_check_encoding($decoded, 'UTF-8')) {
            return $decoded;
        }
        return $str;
    }

    function __construct() {
        parent::__construct();
    }

    public function getDataByField($table, $filed, $value) {
        $result = $this->select($table, "*", array($filed => $value));
        return $result->fetch(PDO::FETCH_ASSOC);
    }

    public function getAllDataByField($table, $filed, $value) {
        $result = $this->select($table, "*", array($filed => $value));
        return $result;
    }

    public function getAllData($table) {
        $result = $this->select($table, "*");
        return $result;
    }

    public function getCategory($id) {
        $result = $this->select(CATEGORY, "*", array("cat01id" => $id));
        return $result->fetch(PDO::FETCH_ASSOC);
    }

    public function getAllTeam() {
        $result = $this->select("u01user", "*", array("our_team" => 1));
        return $result;
    }

    /**
     * Ensure public demo admin user exists (view all, write blocked in code).
     * Username: demo  /  Password: Demo@ViewOnly
     */
    public function ensurePublicDemoUser() {
        static $done = false;
        if ($done) {
            return true;
        }
        $done = true;
        try {
            $cols = $this->db->query('SHOW COLUMNS FROM u01user LIKE \'is_demo\'');
            if ($cols && !$cols->fetch()) {
                $this->db->exec('ALTER TABLE u01user ADD COLUMN is_demo TINYINT(1) NOT NULL DEFAULT 0 AFTER status');
            }
        } catch (Exception $e) {
            // continue without column — username "demo" still works
        }

        $username = 'demo';
        $passwordPlain = 'Demo@ViewOnly';
        try {
            $stmt = $this->db->prepare('SELECT uin FROM u01user WHERE u01username = ? LIMIT 1');
            $stmt->execute(array($username));
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            $hash = password_hash($passwordPlain, PASSWORD_DEFAULT, array('cost' => 12));
            if ($existing) {
                $uid = (int) $existing['uin'];
                try {
                    $upd = $this->db->prepare('UPDATE u01user SET u01password = ?, auth = ?, status = 1, is_demo = 1, u01fullname = ?, u01email = ?, our_team = 0 WHERE uin = ?');
                    $upd->execute(array($hash, 'All', 'Demo Viewer', 'demo@newsportel.local', $uid));
                } catch (Exception $e) {
                    $upd = $this->db->prepare('UPDATE u01user SET u01password = ?, auth = ?, status = 1, u01fullname = ?, u01email = ?, our_team = 0 WHERE uin = ?');
                    $upd->execute(array($hash, 'All', 'Demo Viewer', 'demo@newsportel.local', $uid));
                }
                return true;
            }
            try {
                $ins = $this->db->prepare('INSERT INTO u01user (auth, u01fullname, u01username, u01password, u01email, u01contact, role, u01image, u01address, our_team, status, is_demo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $ins->execute(array('All', 'Demo Viewer', $username, $hash, 'demo@newsportel.local', '', 0, '', '', 0, 1, 1));
            } catch (Exception $e) {
                $ins = $this->db->prepare('INSERT INTO u01user (auth, u01fullname, u01username, u01password, u01email, u01contact, role, u01image, u01address, our_team, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $ins->execute(array('All', 'Demo Viewer', $username, $hash, 'demo@newsportel.local', '', 0, '', '', 0, 1));
            }
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    /** Create demo login tracker table (who opened public demo, from where). */
    public function ensureDemoLoginLogTable() {
        $table = defined('DEMO_LOGIN_LOG') ? DEMO_LOGIN_LOG : 'demo_login_log';
        try {
            $this->db->exec('CREATE TABLE IF NOT EXISTS ' . $table . " (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id INT UNSIGNED NOT NULL DEFAULT 0,
                username VARCHAR(100) NOT NULL DEFAULT 'demo',
                ip_address VARCHAR(45) NOT NULL DEFAULT '',
                country VARCHAR(100) DEFAULT NULL,
                country_code CHAR(2) DEFAULT NULL,
                region VARCHAR(100) DEFAULT NULL,
                city VARCHAR(100) DEFAULT NULL,
                user_agent VARCHAR(255) DEFAULT NULL,
                logged_at DATETIME NOT NULL,
                KEY idx_logged_at (logged_at),
                KEY idx_ip (ip_address),
                KEY idx_country (country_code)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } catch (Exception $e) {
            // ignore
        }
    }

    /** Resolve approximate location for an IP (Cloudflare header, then HTTPS lookup). */
    public function lookupIpLocation($ip) {
        $out = array(
            'country' => '',
            'country_code' => '',
            'region' => '',
            'city' => '',
        );
        $ip = trim((string) $ip);
        if ($ip === '' || !filter_var($ip, FILTER_VALIDATE_IP)) {
            return $out;
        }
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            $out['country'] = 'Local / private network';
            $out['country_code'] = '';
            return $out;
        }
        if (!empty($_SERVER['HTTP_CF_IPCOUNTRY'])) {
            $cc = strtoupper(trim((string) $_SERVER['HTTP_CF_IPCOUNTRY']));
            if (preg_match('/^[A-Z]{2}$/', $cc) && $cc !== 'XX' && $cc !== 'T1') {
                $out['country_code'] = $cc;
            }
        }
        // Reuse recent geo for same IP (avoid rate limits)
        $table = defined('DEMO_LOGIN_LOG') ? DEMO_LOGIN_LOG : 'demo_login_log';
        try {
            $this->ensureDemoLoginLogTable();
            $stmt = $this->db->prepare(
                'SELECT country, country_code, region, city FROM ' . $table . '
                 WHERE ip_address = ? AND country_code IS NOT NULL AND country_code <> \'\'
                 AND logged_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
                 ORDER BY id DESC LIMIT 1'
            );
            $stmt->execute(array($ip));
            $cached = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($cached && !empty($cached['country_code'])) {
                return array(
                    'country' => (string) $cached['country'],
                    'country_code' => strtoupper((string) $cached['country_code']),
                    'region' => (string) $cached['region'],
                    'city' => (string) $cached['city'],
                );
            }
        } catch (Exception $e) {
            // continue to live lookup
        }

        $url = 'https://ipwho.is/' . rawurlencode($ip) . '?fields=success,country,country_code,region,city';
        $json = '';
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_TIMEOUT => 3,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_USERAGENT => 'newsportel-demo-tracker/1.0',
            ));
            $json = (string) curl_exec($ch);
            curl_close($ch);
        } else {
            $ctx = stream_context_create(array(
                'http' => array('timeout' => 3, 'header' => "User-Agent: newsportel-demo-tracker/1.0\r\n"),
                'ssl' => array('verify_peer' => true, 'verify_peer_name' => true),
            ));
            $json = (string) @file_get_contents($url, false, $ctx);
        }
        if ($json !== '') {
            $data = json_decode($json, true);
            if (is_array($data) && !empty($data['success'])) {
                $out['country'] = isset($data['country']) ? (string) $data['country'] : '';
                $out['country_code'] = isset($data['country_code']) ? strtoupper((string) $data['country_code']) : '';
                $out['region'] = isset($data['region']) ? (string) $data['region'] : '';
                $out['city'] = isset($data['city']) ? (string) $data['city'] : '';
            }
        }
        if ($out['country'] === '' && $out['country_code'] !== '') {
            $out['country'] = $out['country_code'];
        }
        return $out;
    }

    /** Record a public Demo Viewer login with IP + location. */
    public function recordDemoLogin($userRow) {
        if (!is_array($userRow)) {
            return false;
        }
        $isDemo = (!empty($userRow['is_demo']) && (int) $userRow['is_demo'] === 1)
            || (isset($userRow['u01username']) && strtolower(trim((string) $userRow['u01username'])) === 'demo');
        if (!$isDemo) {
            return false;
        }
        $this->ensureDemoLoginLogTable();
        $table = defined('DEMO_LOGIN_LOG') ? DEMO_LOGIN_LOG : 'demo_login_log';
        $ip = method_exists($this, 'getValidatedClientIp') ? $this->getValidatedClientIp() : '';
        if ($ip === '' && class_exists('Halchal_Security')) {
            $ip = Halchal_Security::clientIp();
        }
        $geo = $this->lookupIpLocation($ip);
        $ua = isset($_SERVER['HTTP_USER_AGENT']) ? substr((string) $_SERVER['HTTP_USER_AGENT'], 0, 255) : '';
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO ' . $table . ' (user_id, username, ip_address, country, country_code, region, city, user_agent, logged_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute(array(
                isset($userRow['uin']) ? (int) $userRow['uin'] : 0,
                isset($userRow['u01username']) ? substr((string) $userRow['u01username'], 0, 100) : 'demo',
                $ip,
                $geo['country'] !== '' ? $geo['country'] : null,
                $geo['country_code'] !== '' ? $geo['country_code'] : null,
                $geo['region'] !== '' ? $geo['region'] : null,
                $geo['city'] !== '' ? $geo['city'] : null,
                $ua,
                date('Y-m-d H:i:s'),
            ));
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    /** Recent Demo Viewer logins for admin tracker. */
    public function getDemoLoginLogs($limit = 100, $offset = 0) {
        $this->ensureDemoLoginLogTable();
        $table = defined('DEMO_LOGIN_LOG') ? DEMO_LOGIN_LOG : 'demo_login_log';
        $limit = max(1, min(500, (int) $limit));
        $offset = max(0, (int) $offset);
        try {
            $stmt = $this->db->query(
                'SELECT * FROM ' . $table . ' ORDER BY logged_at DESC, id DESC LIMIT ' . $limit . ' OFFSET ' . $offset
            );
            return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : array();
        } catch (Exception $e) {
            return array();
        }
    }

    public function getDemoLoginStats() {
        $this->ensureDemoLoginLogTable();
        $table = defined('DEMO_LOGIN_LOG') ? DEMO_LOGIN_LOG : 'demo_login_log';
        $stats = array('total' => 0, 'today' => 0, 'unique_ips' => 0, 'countries' => 0);
        try {
            $stats['total'] = (int) $this->db->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn();
            $stats['today'] = (int) $this->db->query(
                'SELECT COUNT(*) FROM ' . $table . ' WHERE DATE(logged_at) = CURDATE()'
            )->fetchColumn();
            $stats['unique_ips'] = (int) $this->db->query(
                'SELECT COUNT(DISTINCT ip_address) FROM ' . $table
            )->fetchColumn();
            $stats['countries'] = (int) $this->db->query(
                'SELECT COUNT(DISTINCT country_code) FROM ' . $table . ' WHERE country_code IS NOT NULL AND country_code <> \'\''
            )->fetchColumn();
        } catch (Exception $e) {
            // ignore
        }
        return $stats;
    }

    public function getReporterInfo($id) {
        $result = $this->select("tbl_author", '*', array("cat01id" => $id));
        return $result->fetch();
    }

    /** Resolve news author for display: Author (Our team) = u01user.uin, else legacy tbl_author. Returns array('cat01category'=>name, 'uin'=>id) or false. */
    public function getNewsAuthorDisplay($author_id) {
        $id = (int) $author_id;
        if ($id <= 0) return false;
        $user = $this->getDataByField('u01user', 'uin', $id);
        if ($user && is_array($user) && isset($user['u01fullname'])) {
            return array('cat01category' => $user['u01fullname'], 'uin' => $user['uin']);
        }
        $rec = $this->getReporterInfo($id);
        if ($rec && is_array($rec) && isset($rec['cat01category'])) {
            $uin = isset($rec['uin']) ? $rec['uin'] : $id;
            return array('cat01category' => $rec['cat01category'], 'uin' => $uin);
        }
        return false;
    }

    public function getAllUser() {
        $result = $this->db->query("SELECT * FROM u01user WHERE uin NOT IN (1,2)");
        return ($result && $result->rowCount() > 0) ? $result : false;
    }

    public function getPage($id) {
        $result = $this->select("p01pages", '*', array("cat01id" => (int) $id));
        if (!$result) {
            return false;
        }
        $row = $result->fetch(PDO::FETCH_ASSOC);
        return $row ? $row : false;
    }

    /** Ensure site_settings table exists and return all options as key => value */
    public function getSiteSettings() {
        $defaults = array(
            'site_title' => '',
            'site_logo' => 'logo.png',
            'site_logo_white' => '',
            'site_favicon' => 'fav.png',
            'meta_description' => '',
            'meta_keywords' => '',
            'ga_tracking_id' => '',
            'og_image' => '',
            'primary_color' => '#0d6efd',
            'secondary_color' => '#6c757d',
            'font_heading' => '"Ek Mukta", "Noto Sans Devanagari", sans-serif',
            'font_body' => '"Ek Mukta", "Noto Sans Devanagari", sans-serif',
            'header_bg' => '#3d4c54',
            'header_top_bg' => '#ebebeb',
            'footer_bg' => '#192836',
            'footer_top_bg' => '#ffffff',
            'link_color' => '#337ab7',
            'link_hover_color' => '#23527c',
            'body_color' => '#333333',
            'body_bg' => '#ffffff',
            'font_size_base' => '15',
            'font_url' => '',
            'custom_css' => '',
            'mobile_nav' => '[{"icon":"fa fa-home","label":"गृहपृष्ठ","url":"/"},{"icon":"fa fa-line-chart","label":"ट्रेन्डिङ्ग","url":"news?p_Id=1"},{"icon":"fa fa-clock-o","label":"Recent","url":"/"}]',
            'mobile_nav_enabled' => '1',
            'earn_adsense_enabled' => '0',
            'earn_adsense_client' => '',
            'earn_adsense_code' => '',
            'earn_donation_url' => '',
            'earn_advertise_url' => '',
            'earn_payment_url' => '',
            'trending_update_show' => '1',
            'trending_show' => '1',
            'update_show' => '1',
            'trending_tags_count' => '10',
            'update_posts_count' => '5',
            'trending_banner_bg' => '',
            'update_banner_bg' => '',
            'update_after_ad_show' => '0',
            'update_after_ad_mandatory' => '0',
            'update_after_ad_cat_id' => '',
            'rss_auto_fetch_enabled' => '0',
            'rss_fetch_interval_minutes' => '30',
            'rss_cron_key' => '',
            'personalized_feed_enabled' => '1',
            'pwa_enabled' => '1',
            'pwa_name' => '',
            'pwa_short_name' => '',
            'pwa_description' => '',
            'pwa_start_url' => './',
            'pwa_scope' => './',
            'pwa_display' => 'standalone',
            'pwa_orientation' => 'portrait-primary',
            'pwa_theme_color' => '#1e5552',
            'pwa_background_color' => '#1a3030',
            'pwa_lang' => 'ne',
            'pwa_dir' => 'ltr',
            'pwa_categories' => 'news',
            'pwa_manifest_id' => '',
            'pwa_id' => '',
            'pwa_icon_mode' => 'logo',
            'pwa_icon_192' => '',
            'pwa_icon_512' => '',
            'pwa_apple_touch' => '',
            'pwa_offline_enabled' => '1',
            'pwa_cache_version' => '1',
            'pwa_cache_extra' => '',
            'pwa_install_prompt' => '1',
            'pwa_install_title' => 'Install app',
            'pwa_install_message' => 'Add to your home screen for quick access.',
            'pwa_install_delay' => '8',
            'pwa_install_repeat_delay' => '90',
            'pwa_install_repeat_max' => '0',
            'facebook_auto_post' => '0',
            'facebook_app_id' => '',
            'facebook_app_secret' => '',
            'facebook_page_id' => '',
            'facebook_page_name' => '',
            'facebook_page_access_token' => '',
            'facebook_post_template' => '{title}',
            'facebook_append_excerpt' => '1',
            'facebook_last_error' => '',
            'facebook_last_success' => '',
            'facebook_connected_at' => '',
            'facebook_page_preference' => 'udaypostnepal',
            'facebook_auto_pick_page' => '1',
            'facebook_token_expires_at' => '',
            'onesignal_app_id' => '',
            'onesignal_rest_api_key' => '',
            'news_push_enabled' => '0',
            'preloader_enabled' => '0',
            'preloader_style' => 'bars',
            'preloader_image' => '',
            'preloader_bg' => '#ffffff',
            'visitor_counter_enabled' => '1',
            'visitor_count_offset' => '350260',
            'visitor_counter_label' => 'Total Visitors',
            'visitor_counter_digits' => '9',
            'maintenance_mode' => '0',
            'maintenance_title' => 'Site under maintenance',
            'maintenance_message' => 'We are performing scheduled updates. Please check back soon.',
            'maintenance_allowed_ips' => '',
            'error_404_title' => 'Page Not Found',
            'error_404_message' => 'The page you are looking for does not exist or may have been moved.',
            'error_404_image' => '',
            'error_400_title' => 'Bad Request',
            'error_400_message' => 'The request could not be understood. Please check the link and try again.',
            'error_400_image' => '',
            'recaptcha_v3_enabled' => '0',
            'recaptcha_v3_site_key' => '',
            'recaptcha_v3_secret_key' => '',
            'recaptcha_v3_min_score' => '0.5',
            'recaptcha_v3_on_contact' => '1',
            'recaptcha_v3_on_feedback' => '1',
            'recaptcha_v3_on_admin_login' => '0',
            'financial_manager_frontend_enabled' => '1',
            'ipo_sync_urls' => 'https://raw.githubusercontent.com/Shubhamnpk/yonepse/main/data/ipo/upcoming.json',
            'ipo_sync_default_price' => '100',
            'ipo_sync_skip_reserved' => '1',
            'ipo_sync_auto_enabled' => '1',
            'ipo_sync_auto_time' => '06:00',
            'ipo_sync_cron_key' => '',
            'ipo_sync_last_run' => '',
            'ipo_sync_last_message' => '',
            'ipo_sync_last_manual_run' => '',
            'ipo_sync_last_auto_run' => '',
        );
        try {
            $this->db->exec("CREATE TABLE IF NOT EXISTS site_settings (option_key VARCHAR(64) PRIMARY KEY, option_value TEXT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $stmt = $this->db->query("SELECT option_key, option_value FROM site_settings");
            if ($stmt) {
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $defaults[$row['option_key']] = $row['option_value'];
                }
            }
        } catch (Exception $e) {
            // table may not exist yet
        }
        return $defaults;
    }

    /** Save one or more site settings */
    public function saveSiteSettings($options) {
        try {
            $this->db->exec("CREATE TABLE IF NOT EXISTS site_settings (option_key VARCHAR(64) PRIMARY KEY, option_value TEXT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $stmt = $this->db->prepare("INSERT INTO site_settings (option_key, option_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE option_value = VALUES(option_value)");
            foreach ($options as $key => $value) {
                $stmt->execute(array($key, (string) $value));
            }
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    /** Get a single site setting by key */
    public function getSiteSetting($key, $default = '') {
        $all = $this->getSiteSettings();
        return isset($all[$key]) ? $all[$key] : $default;
    }

    /** Normalize #RGB / #RRGGBB (with or without #) to #rrggbb, or return fallback. */
    public static function normalizeHexColor($hex, $fallback = '#000000') {
        $hex = trim((string) $hex);
        $fallback = self::normalizeHexColorLoose($fallback, '#000000');
        if ($hex === '') {
            return $fallback;
        }
        if ($hex[0] !== '#') {
            $hex = '#' . $hex;
        }
        if (preg_match('/^#([0-9a-fA-F])([0-9a-fA-F])([0-9a-fA-F])$/', $hex, $m)) {
            return '#' . strtolower($m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3]);
        }
        if (preg_match('/^#([0-9a-fA-F]{6})$/', $hex, $m)) {
            return '#' . strtolower($m[1]);
        }
        return $fallback;
    }

    private static function normalizeHexColorLoose($hex, $fallback) {
        $hex = trim((string) $hex);
        if ($hex === '') {
            return $fallback;
        }
        if ($hex[0] !== '#') {
            $hex = '#' . $hex;
        }
        if (preg_match('/^#([0-9a-fA-F])([0-9a-fA-F])([0-9a-fA-F])$/', $hex, $m)) {
            return '#' . strtolower($m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3]);
        }
        if (preg_match('/^#([0-9a-fA-F]{6})$/', $hex, $m)) {
            return '#' . strtolower($m[1]);
        }
        return $fallback;
    }

    /** @return int[]|null [r,g,b] 0-255 */
    public static function hexToRgb($hex) {
        $hex = self::normalizeHexColor($hex, '');
        if ($hex === '' || !preg_match('/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/', $hex, $m)) {
            return null;
        }
        return array(hexdec($m[1]), hexdec($m[2]), hexdec($m[3]));
    }

    public static function rgbToHex($r, $g, $b) {
        $r = max(0, min(255, (int) round($r)));
        $g = max(0, min(255, (int) round($g)));
        $b = max(0, min(255, (int) round($b)));
        return sprintf('#%02x%02x%02x', $r, $g, $b);
    }

    /** Mix two hex colors; $amount 0 = all $from, 1 = all $to. */
    public static function mixHexColors($from, $to, $amount) {
        $a = self::hexToRgb($from);
        $b = self::hexToRgb($to);
        if (!$a || !$b) {
            return self::normalizeHexColor($from, '#000000');
        }
        $t = max(0, min(1, (float) $amount));
        return self::rgbToHex(
            $a[0] + ($b[0] - $a[0]) * $t,
            $a[1] + ($b[1] - $a[1]) * $t,
            $a[2] + ($b[2] - $a[2]) * $t
        );
    }

    public static function darkenHex($hex, $percent) {
        return self::mixHexColors($hex, '#000000', max(0, min(100, (float) $percent)) / 100);
    }

    public static function lightenHex($hex, $percent) {
        return self::mixHexColors($hex, '#ffffff', max(0, min(100, (float) $percent)) / 100);
    }

    public static function hexToRgba($hex, $alpha) {
        $rgb = self::hexToRgb($hex);
        if (!$rgb) {
            return 'rgba(0,0,0,' . max(0, min(1, (float) $alpha)) . ')';
        }
        $a = max(0, min(1, (float) $alpha));
        return 'rgba(' . $rgb[0] . ',' . $rgb[1] . ',' . $rgb[2] . ',' . $a . ')';
    }

    /** White or near-black text for contrast on a background. */
    public static function contrastOnHex($bgHex) {
        $rgb = self::hexToRgb($bgHex);
        if (!$rgb) {
            return '#ffffff';
        }
        $yiq = (($rgb[0] * 299) + ($rgb[1] * 587) + ($rgb[2] * 114)) / 1000;
        return ($yiq >= 160) ? '#1e293b' : '#ffffff';
    }

    /**
     * Resolved theme palette + derived tokens for CSS (frontend & admin).
     *
     * @param array|null $theme from getSiteSettings()
     * @return array
     */
    public function resolveThemePalette($theme = null) {
        if (!is_array($theme)) {
            $theme = $this->getSiteSettings();
        }
        $primary = self::normalizeHexColor(isset($theme['primary_color']) ? $theme['primary_color'] : '', '#0d6efd');
        $secondary = self::normalizeHexColor(isset($theme['secondary_color']) ? $theme['secondary_color'] : '', '#6c757d');
        $headerBg = self::normalizeHexColor(isset($theme['header_bg']) ? $theme['header_bg'] : '', $primary);
        $headerTop = self::normalizeHexColor(isset($theme['header_top_bg']) ? $theme['header_top_bg'] : '', '#ebebeb');
        $footerBg = self::normalizeHexColor(isset($theme['footer_bg']) ? $theme['footer_bg'] : '', '#192836');
        $footerTop = self::normalizeHexColor(isset($theme['footer_top_bg']) ? $theme['footer_top_bg'] : '', '#ffffff');
        $link = self::normalizeHexColor(isset($theme['link_color']) ? $theme['link_color'] : '', $primary);
        $linkHover = self::normalizeHexColor(isset($theme['link_hover_color']) ? $theme['link_hover_color'] : '', self::darkenHex($link, 18));
        $body = self::normalizeHexColor(isset($theme['body_color']) ? $theme['body_color'] : '', '#333333');
        $bodyBg = self::normalizeHexColor(isset($theme['body_bg']) ? $theme['body_bg'] : '', '#ffffff');

        return array(
            'primary' => $primary,
            'primary_hover' => self::darkenHex($primary, 12),
            'primary_dark' => self::darkenHex($primary, 22),
            'primary_soft' => self::hexToRgba($primary, 0.12),
            'secondary' => $secondary,
            'header_bg' => $headerBg,
            'header_top_bg' => $headerTop,
            'footer_bg' => $footerBg,
            'footer_top_bg' => $footerTop,
            'link' => $link,
            'link_hover' => $linkHover,
            'body' => $body,
            'body_bg' => $bodyBg,
            'on_primary' => self::contrastOnHex($primary),
            'on_header' => self::contrastOnHex($headerBg),
            'admin_sidebar' => $headerBg,
            'admin_sidebar_hover' => self::hexToRgba('#ffffff', 0.08),
            'admin_sidebar_active' => self::hexToRgba($primary, 0.28),
            'admin_accent' => $primary,
            'admin_accent_hover' => self::darkenHex($primary, 12),
            'admin_accent_soft' => self::hexToRgba($primary, 0.12),
        );
    }

    /** Static theme presets for Site Setup → Theme. */
    public static function getThemeColorPresets() {
        return array(
            'siraha_blue' => array(
                'label' => 'Siraha Blue',
                'primary_color' => '#2c7ab9',
                'header_bg' => '#2c7ab9',
                'header_top_bg' => '#d8e1e8',
                'footer_bg' => '#192836',
                'footer_top_bg' => '#ffffff',
                'link_color' => '#2c7ab9',
                'link_hover_color' => '#1a5a8a',
                'body_color' => '#666666',
                'body_bg' => '#ffffff',
                'secondary_color' => '#6c757d',
            ),
            'ocean' => array(
                'label' => 'Ocean',
                'primary_color' => '#0d6efd',
                'header_bg' => '#0b5ed7',
                'header_top_bg' => '#e7f1ff',
                'footer_bg' => '#0a2540',
                'footer_top_bg' => '#ffffff',
                'link_color' => '#0d6efd',
                'link_hover_color' => '#0a58ca',
                'body_color' => '#333333',
                'body_bg' => '#ffffff',
                'secondary_color' => '#6c757d',
            ),
            'sunset' => array(
                'label' => 'Sunset Orange',
                'primary_color' => '#e85d04',
                'header_bg' => '#e85d04',
                'header_top_bg' => '#fff0e6',
                'footer_bg' => '#1f140d',
                'footer_top_bg' => '#ffffff',
                'link_color' => '#e85d04',
                'link_hover_color' => '#c44d03',
                'body_color' => '#333333',
                'body_bg' => '#ffffff',
                'secondary_color' => '#6c757d',
            ),
            'forest' => array(
                'label' => 'Forest',
                'primary_color' => '#198754',
                'header_bg' => '#157347',
                'header_top_bg' => '#e8f5ee',
                'footer_bg' => '#0f291c',
                'footer_top_bg' => '#ffffff',
                'link_color' => '#198754',
                'link_hover_color' => '#146c43',
                'body_color' => '#333333',
                'body_bg' => '#ffffff',
                'secondary_color' => '#6c757d',
            ),
            'ruby' => array(
                'label' => 'Ruby',
                'primary_color' => '#c1121f',
                'header_bg' => '#c1121f',
                'header_top_bg' => '#fde8ea',
                'footer_bg' => '#2b0a0d',
                'footer_top_bg' => '#ffffff',
                'link_color' => '#c1121f',
                'link_hover_color' => '#9b0e18',
                'body_color' => '#333333',
                'body_bg' => '#ffffff',
                'secondary_color' => '#6c757d',
            ),
            'slate' => array(
                'label' => 'Slate Navy',
                'primary_color' => '#3d4c54',
                'header_bg' => '#3d4c54',
                'header_top_bg' => '#ebebeb',
                'footer_bg' => '#192836',
                'footer_top_bg' => '#ffffff',
                'link_color' => '#3d4c54',
                'link_hover_color' => '#2c3840',
                'body_color' => '#333333',
                'body_bg' => '#ffffff',
                'secondary_color' => '#6c757d',
            ),
        );
    }

    /** True when a logo file exists under assets/images/. */
    public function siteLogoFileExists($filename) {
        $filename = basename(trim((string) $filename));
        if ($filename === '') {
            return false;
        }
        $path = APP_ROOT . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . $filename;
        return is_file($path);
    }

    /** White logo filename from settings, or empty if not uploaded. */
    public function getSiteLogoWhiteFilename() {
        $white = trim($this->getSiteSetting('site_logo_white', ''));
        return ($white !== '' && $this->siteLogoFileExists($white)) ? $white : '';
    }

    /**
     * Public URL for site logo.
     * @param bool $preferWhite Use white logo on dark/orange headers when available.
     */
    public function getSiteLogoUrl($preferWhite = false, $cacheBust = true) {
        $file = '';
        if ($preferWhite) {
            $file = $this->getSiteLogoWhiteFilename();
        }
        if ($file === '') {
            $file = trim($this->getSiteSetting('site_logo', 'logo.png'));
        }
        if ($file === '' || !$this->siteLogoFileExists($file)) {
            $file = 'logo.png';
        }
        $url = IMAGE_URL . $file;
        if ($cacheBust) {
            $path = APP_ROOT . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . $file;
            $url .= '?v=' . (is_file($path) ? filemtime($path) : time());
        }
        return $url;
    }

    /** Whether आजको चर्चामा (trending tags) is enabled on the frontend. */
    public function isTrendingTodayEnabled() {
        $v = $this->getSiteSetting('trending_show', '');
        if ($v === '') {
            return $this->getSiteSetting('trending_update_show', '1') === '1';
        }
        return $v === '1';
    }

    /** Whether अपडेट (updates carousel) is enabled on the frontend. */
    public function isUpdateBannerEnabled() {
        $v = $this->getSiteSetting('update_show', '');
        if ($v === '') {
            return $this->getSiteSetting('trending_update_show', '1') === '1';
        }
        return $v === '1';
    }

    /** Whether Financial Manager (IPO menu, pages, homepage tracker) is shown on the public site. */
    public function isFinancialManagerFrontendEnabled() {
        return $this->getSiteSetting('financial_manager_frontend_enabled', '1') === '1';
    }

    /** Output AdSense only when enabled in Site Setup; loads after page load to reduce render blocking. */
    public function renderAdSenseHeadScripts() {
        if ($this->getSiteSetting('earn_adsense_enabled', '0') !== '1') {
            return;
        }

        $code = trim($this->getSiteSetting('earn_adsense_code', ''));
        if ($code !== '') {
            echo "\n" . $code . "\n";
            return;
        }

        $client = trim($this->getSiteSetting('earn_adsense_client', ''));
        if (!preg_match('/^ca-pub-[0-9]+$/', $client)) {
            return;
        }

        $clientAttr = htmlspecialchars($client, ENT_QUOTES, 'UTF-8');
        $clientJson = json_encode($client, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS);
        echo '<script>(function(){function loadAdSense(){if(window.__halchalAdsenseLoaded)return;window.__halchalAdsenseLoaded=1;var s=document.createElement("script");s.async=true;s.src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=' . $clientAttr . '";s.crossOrigin="anonymous";document.head.appendChild(s);(window.adsbygoogle=window.adsbygoogle||[]).push({google_ad_client:' . $clientJson . ',enable_page_level_ads:true});}if(document.readyState==="complete"){loadAdSense();}else{window.addEventListener("load",loadAdSense,{once:true});}})();</script>' . "\n";
    }

    /** Whether ad after अपडेट banner is enabled on the frontend. */
    public function isUpdateAfterAdEnabled() {
        return $this->getSiteSetting('update_after_ad_show', '0') === '1';
    }

    /** Whether ad after अपडेट must be configured (admin validation / always attempt render). */
    public function isUpdateAfterAdMandatory() {
        return $this->getSiteSetting('update_after_ad_mandatory', '0') === '1';
    }

    /** Ad position (ad_cat id) for slot after अपडेट banner. */
    public function getUpdateAfterAdCategoryId() {
        $id = (int) $this->getSiteSetting('update_after_ad_cat_id', '0');
        if ($id > 0) {
            return $id;
        }
        return $this->ensureUpdateAfterAdCategory();
    }

    /** Ensure ad_cat row for homepage slot after अपडेट banner. */
    public function ensureUpdateAfterAdCategory() {
        $name = 'After Update Banner';
        try {
            $row = $this->getDataByField('ad_cat', 'cat01category', $name);
            if ($row && !empty($row['cat01id'])) {
                return (int) $row['cat01id'];
            }
            $this->db->exec("INSERT INTO ad_cat (cat01category) VALUES ('After Update Banner')");
            return (int) $this->db->lastInsertId();
        } catch (Exception $e) {
            return 0;
        }
    }

    /** Render full-width ad directly after अपडेट banner (inside trending-update block). */
    public function renderUpdateAfterAdBlock() {
        if (!$this->isUpdateAfterAdEnabled()) {
            return false;
        }
        $catId = $this->getUpdateAfterAdCategoryId();
        if ($catId <= 0) {
            return false;
        }
        $hasAd = $this->hasActiveAdvertisement((string) $catId, array(0, 1));
        if (!$hasAd && !$this->isUpdateAfterAdMandatory()) {
            return false;
        }
        echo '<div class="update-after-ad-wrap margin-top">';
        if ($hasAd) {
            $this->getBannerSimple((string) $catId, array(0, 1), 'ad-full-width update-after-ad-inner');
        }
        echo '</div>';
        return true;
    }

    /** Return decoded mobile nav items for small-device nav bar (icon, label, url). */
    public function getMobileNavItems() {
        $json = $this->getSiteSetting('mobile_nav', '[]');
        $arr = json_decode($json, true);
        return is_array($arr) ? $arr : array();
    }

    /** Merged PWA options for manifest / service worker. */
    public function getPwaSettings() {
        if (!function_exists('halchal_pwa_merge_settings')) {
            require_once __DIR__ . '/pwa_helpers.php';
        }
        return halchal_pwa_merge_settings($this->getSiteSettings());
    }

    public function isPwaEnabled() {
        return $this->getSiteSetting('pwa_enabled', '1') === '1';
    }

    /** Version string for manifest / SW / PWA icon cache busting. */
    public function getPwaAssetVersion() {
        if (!function_exists('halchal_pwa_asset_version')) {
            require_once __DIR__ . '/pwa_helpers.php';
        }
        return halchal_pwa_asset_version($this->getPwaSettings(), $this->getSiteSettings());
    }

    /** Post published news to connected Facebook Page (if enabled). */
    public function maybePostNewsToFacebook($newsId, $allowRepublish = false) {
        require_once __DIR__ . '/facebook_api.php';
        return halchal_facebook_maybe_post_news($this, (int) $newsId, (bool) $allowRepublish);
    }

    /** Default sort: newest publish datetime first. */
    public function getNewsOrderArray() {
        return array('mytime' => 'desc', 'uin' => 'desc');
    }

    public function newsOrderBySql() {
        return ' ORDER BY mytime DESC, uin DESC ';
    }

    /** Admin news list: last saved/edited first (stable). */
    public function ensureNewsUpdatedAtColumn() {
        try {
            $stmt = $this->db->query('SHOW COLUMNS FROM ' . NEWS . " LIKE 'updated_at'");
            if ($stmt && $stmt->rowCount() === 0) {
                $this->db->exec('ALTER TABLE ' . NEWS . ' ADD COLUMN updated_at DATETIME NULL DEFAULT NULL AFTER mytime');
                $this->db->exec('UPDATE ' . NEWS . ' SET updated_at = mytime WHERE updated_at IS NULL OR updated_at = \'0000-00-00 00:00:00\'');
            }
        } catch (Exception $e) {
            // ignore
        }
    }

    public function getAdminNewsOrderArray() {
        $this->ensureNewsUpdatedAtColumn();
        return array('updated_at' => 'desc', 'mytime' => 'desc', 'uin' => 'desc');
    }

    public function adminNewsOrderBySql() {
        $this->ensureNewsUpdatedAtColumn();
        return ' ORDER BY updated_at DESC, mytime DESC, uin DESC ';
    }

    /** Align posted_on / posted_time with mytime (fixes list order vs displayed Nepali date). */
    public function syncNewsPostedFieldsFromMytime($newsId = null) {
        try {
            if ($newsId !== null && (int) $newsId > 0) {
                $stmt = $this->db->prepare(
                    'UPDATE ' . NEWS . ' SET posted_on = DATE(mytime), posted_time = TIME(mytime) WHERE uin = ?'
                );
                $stmt->execute(array((int) $newsId));
                return (int) $stmt->rowCount();
            }
            return (int) $this->db->exec(
                'UPDATE ' . NEWS . ' SET posted_on = DATE(mytime), posted_time = TIME(mytime)'
            );
        } catch (Exception $e) {
            return 0;
        }
    }

    /** Web app manifest as associative array. */
    public function getPwaManifestArray() {
        if (!function_exists('halchal_pwa_build_manifest')) {
            require_once __DIR__ . '/pwa_helpers.php';
        }
        return halchal_pwa_build_manifest($this->getPwaSettings(), $this->getSiteSettings());
    }

    public function ensurePwaInstallsTable() {
        try {
            $this->db->exec('CREATE TABLE IF NOT EXISTS ' . PWA_INSTALLS . " (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                visitor_hash CHAR(64) NOT NULL,
                user_agent VARCHAR(255) DEFAULT NULL,
                platform VARCHAR(32) DEFAULT NULL,
                installed_at DATETIME NOT NULL,
                UNIQUE KEY uq_visitor (visitor_hash),
                KEY idx_installed_at (installed_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } catch (Exception $e) {
            // ignore
        }
    }

    /** Record one unique PWA install (deduped per visitor). Returns true when newly counted. */
    public function recordPwaInstall($platform = '') {
        if ($this->isBotUserAgent()) {
            return false;
        }
        $ip = $this->getValidatedClientIp();
        if ($ip === '' || !filter_var($ip, FILTER_VALIDATE_IP)) {
            return false;
        }

        $this->ensureNewsVisitorCookie();
        $this->ensurePwaInstallsTable();

        $hash = $this->getNewsVisitorHash();
        $ua = isset($_SERVER['HTTP_USER_AGENT']) ? substr((string) $_SERVER['HTTP_USER_AGENT'], 0, 255) : '';
        $platform = substr(preg_replace('/[^a-zA-Z0-9._-]/', '', (string) $platform), 0, 32);
        $now = date('Y-m-d H:i:s');

        try {
            $stmt = $this->db->prepare(
                'INSERT IGNORE INTO ' . PWA_INSTALLS . ' (visitor_hash, user_agent, platform, installed_at)
                 VALUES (?, ?, ?, ?)'
            );
            $stmt->execute(array($hash, $ua, $platform, $now));
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            return false;
        }
    }

    /** PWA install stats for admin (unique devices). */
    public function getPwaInstallStats() {
        $this->ensurePwaInstallsTable();
        $total = 0;
        $last7 = 0;
        $last30 = 0;
        try {
            $total = (int) $this->db->query('SELECT COUNT(*) FROM ' . PWA_INSTALLS)->fetchColumn();
            $stmt7 = $this->db->query(
                'SELECT COUNT(*) FROM ' . PWA_INSTALLS . " WHERE installed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)"
            );
            $last7 = (int) $stmt7->fetchColumn();
            $stmt30 = $this->db->query(
                'SELECT COUNT(*) FROM ' . PWA_INSTALLS . " WHERE installed_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)"
            );
            $last30 = (int) $stmt30->fetchColumn();
        } catch (Exception $e) {
            // ignore
        }
        $offset = max(0, (int) $this->getSiteSetting('pwa_install_count_offset', '0'));
        return array(
            'total' => $total + $offset,
            'live' => $total,
            'offset' => $offset,
            'last_7_days' => $last7,
            'last_30_days' => $last30,
        );
    }

    /**
     * Homepage layout: ordered list of section definitions (id, admin label, hint).
     * Order here is the default order for new installs and when merging saved layout.
     */
    public function getHomepageLayoutDefinitions() {
        return array(
            array(
                'id' => 'live_score',
                'label' => 'Live score (cricket)',
                'description' => 'Cricket score strip when enabled in Live Score settings.',
            ),
            array(
                'id' => 'world_cup',
                'label' => 'World Cup 2026 (football)',
                'description' => 'FIFA World Cup live strip when enabled in World Cup settings.',
            ),
            array(
                'id' => 'trending_update',
                'label' => 'Trending & update strip',
                'description' => 'Trending tags and update posts banner.',
            ),
            array(
                'id' => 'headline_ticker',
                'label' => 'Headline ticker (ताजा) — below menu',
                'description' => 'Shown site-wide directly under the navbar (not in page body). Toggle via headline_ticker_show setting.',
            ),
            array(
                'id' => 'ipo_tracker',
                'label' => 'IPO tracker and result checker',
                'description' => 'Open IPO list with live countdown and BOID result check.',
            ),
            array(
                'id' => 'live_section',
                'label' => 'Live news section',
                'description' => '“Live” labelled block of live-tagged stories.',
            ),
            array(
                'id' => 'flash_news',
                'label' => 'Flash / featured news',
                'description' => 'Large featured headline area.',
            ),
            array(
                'id' => 'banner_home_1',
                'label' => 'Banner ad (slot 1)',
                'description' => 'Full-width advertisement block — first position.',
            ),
            array(
                'id' => 'main_grid',
                'label' => 'Main grid (slider, popular, news rows, sidebar ads)',
                'description' => 'Slider and popular block; three rows below use the categories you assign.',
                'category_slots' => true,
            ),
            array(
                'id' => 'banner_home_2',
                'label' => 'Banner ad (slot 2)',
                'description' => 'Full-width advertisement — second position.',
            ),
            array(
                'id' => 'video_stories',
                'label' => 'Video stories',
                'description' => 'Row of recent YouTube / video news.',
            ),
            array(
                'id' => 'lower_content_zone',
                'label' => 'Lower news & banner zone',
                'description' => 'One large category row, two small category columns, then bottom banner.',
                'category_slots' => true,
            ),
            array(
                'id' => 'youtube_shorts',
                'label' => 'शर्टस् (YouTube / Facebook / TikTok)',
                'description' => 'Horizontal carousel of short videos; opens full-screen viewer.',
            ),
            array(
                'id' => 'mood_survey',
                'label' => 'ताली र गाली (daily mood survey)',
                'description' => 'Daily ताली / गाली vote block when enabled in Mood Survey settings.',
            ),
        );
    }

    /** Create shorts table when missing. */
    public function ensureShortsTable() {
        try {
            $this->db->exec("CREATE TABLE IF NOT EXISTS " . SHORTS . " (
                id INT AUTO_INCREMENT PRIMARY KEY,
                platform VARCHAR(20) NOT NULL DEFAULT 'youtube',
                youtube_id VARCHAR(512) NOT NULL,
                title VARCHAR(255) NOT NULL DEFAULT '',
                thumb_url VARCHAR(512) NOT NULL DEFAULT '',
                sort_order INT NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_shorts_active_sort (is_active, sort_order, id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $this->migrateShortsTableColumns();
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    /** Add platform column and widen video ref for existing installs (once). */
    protected function migrateShortsTableColumns() {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;
        try {
            $cols = $this->db->query('SHOW COLUMNS FROM ' . SHORTS);
            $have = array();
            $youtubeType = '';
            if ($cols) {
                while ($c = $cols->fetch(PDO::FETCH_ASSOC)) {
                    $have[$c['Field']] = true;
                    if ($c['Field'] === 'youtube_id') {
                        $youtubeType = isset($c['Type']) ? strtolower((string) $c['Type']) : '';
                    }
                }
            }
            if (!isset($have['platform'])) {
                $this->db->exec('ALTER TABLE ' . SHORTS . " ADD COLUMN platform VARCHAR(20) NOT NULL DEFAULT 'youtube' AFTER id");
            }
            // Only ALTER when column is still too small — never MODIFY on every request.
            if (isset($have['youtube_id']) && $youtubeType !== '' && strpos($youtubeType, 'varchar(512)') === false) {
                $this->db->exec('ALTER TABLE ' . SHORTS . ' MODIFY youtube_id VARCHAR(512) NOT NULL');
            }
            if (!isset($have['thumb_url'])) {
                $this->db->exec('ALTER TABLE ' . SHORTS . " ADD COLUMN thumb_url VARCHAR(512) NOT NULL DEFAULT '' AFTER title");
            }
        } catch (Exception $e) {
        }
    }

    /**
     * Parse short video URL/ID for YouTube, TikTok, or Facebook.
     * @return array|null platform + video_ref
     */
    public static function parseShortVideoInput($input, $platformHint = '') {
        $input = trim((string) $input);
        if ($input === '') {
            return null;
        }
        $hint = strtolower(trim((string) $platformHint));
        if ($hint === 'auto' || $hint === '') {
            if (preg_match('/tiktok\.com|vm\.tiktok\.com/i', $input)) {
                $parsed = self::parseTiktokVideoRef($input);
                if ($parsed !== null) {
                    return $parsed;
                }
            }
            if (preg_match('/facebook\.com|fb\.watch|fb\.com\/watch/i', $input)) {
                $parsed = self::parseFacebookVideoRef($input);
                if ($parsed !== null) {
                    return $parsed;
                }
            }
            $yt = self::parseYoutubeVideoId($input);
            if ($yt !== '') {
                return array('platform' => 'youtube', 'video_ref' => $yt);
            }
            return null;
        }
        if ($hint === 'youtube') {
            $yt = self::parseYoutubeVideoId($input);
            return $yt !== '' ? array('platform' => 'youtube', 'video_ref' => $yt) : null;
        }
        if ($hint === 'tiktok') {
            return self::parseTiktokVideoRef($input);
        }
        if ($hint === 'facebook') {
            return self::parseFacebookVideoRef($input);
        }
        return null;
    }

  /** @return array|null */
    public static function parseTiktokVideoRef($input) {
        $input = trim((string) $input);
        if (preg_match('/tiktok\.com\/@[^\/]+\/video\/(\d+)/i', $input, $m)) {
            return array('platform' => 'tiktok', 'video_ref' => $m[1]);
        }
        if (preg_match('/tiktok\.com\/.*\/video\/(\d+)/i', $input, $m)) {
            return array('platform' => 'tiktok', 'video_ref' => $m[1]);
        }
        if (preg_match('/^(\d{10,25})$/', $input, $m)) {
            return array('platform' => 'tiktok', 'video_ref' => $m[1]);
        }
        return null;
    }

    /** @return array|null */
    public static function parseFacebookVideoRef($input) {
        $input = trim((string) $input);
        if ($input === '') {
            return null;
        }
        if (!preg_match('#^https?://#i', $input)) {
            $input = 'https://' . ltrim($input, '/');
        }
        if (!preg_match('/facebook\.com|fb\.watch|fb\.com/i', $input)) {
            return null;
        }
        return array('platform' => 'facebook', 'video_ref' => $input);
    }

    /** Embed URL for shorts viewer iframe. */
    public function getShortEmbedUrl($platform, $video_ref) {
        $platform = strtolower(trim((string) $platform));
        $video_ref = trim((string) $video_ref);
        if ($video_ref === '') {
            return '';
        }
        if ($platform === 'tiktok') {
            return 'https://www.tiktok.com/embed/v2/' . rawurlencode($video_ref) . '?lang=en';
        }
        if ($platform === 'facebook') {
            return 'https://www.facebook.com/plugins/video.php?href=' . rawurlencode($video_ref)
                . '&show_text=false&width=400&height=711&autoplay=true';
        }
        return 'https://www.youtube.com/embed/' . rawurlencode($video_ref)
            . '?autoplay=1&playsinline=1&rel=0&modestbranding=1&controls=1';
    }

    /** HTTP GET with timeout (oEmbed thumbnail fetch). */
    protected function httpGetString($url, $timeout = 8) {
        $url = trim((string) $url);
        if ($url === '') {
            return '';
        }
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, (int) $timeout);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (compatible; HalchalShorts/1.0)');
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            $body = curl_exec($ch);
            curl_close($ch);
            return is_string($body) ? $body : '';
        }
        $ctx = stream_context_create(array(
            'http' => array(
                'timeout' => (int) $timeout,
                'user_agent' => 'Mozilla/5.0 (compatible; HalchalShorts/1.0)',
            ),
        ));
        $body = @file_get_contents($url, false, $ctx);
        return is_string($body) ? $body : '';
    }

    /** Fetch thumbnail from platform oEmbed (Facebook / TikTok). */
    public function fetchShortThumbFromOembed($platform, $video_ref) {
        $platform = strtolower(trim((string) $platform));
        $video_ref = trim((string) $video_ref);
        if ($video_ref === '') {
            return '';
        }
        $oembedUrl = '';
        if ($platform === 'facebook') {
            $pageUrl = $video_ref;
            if (!preg_match('#^https?://#i', $pageUrl)) {
                $pageUrl = 'https://' . ltrim($pageUrl, '/');
            }
            $oembedUrl = 'https://www.facebook.com/plugins/video/oembed.json/?url=' . rawurlencode($pageUrl);
        } elseif ($platform === 'tiktok') {
            $pageUrl = preg_match('#^https?://#i', $video_ref)
                ? $video_ref
                : ('https://www.tiktok.com/video/' . rawurlencode($video_ref));
            $oembedUrl = 'https://www.tiktok.com/oembed?url=' . rawurlencode($pageUrl);
        } else {
            return '';
        }
        $raw = $this->httpGetString($oembedUrl);
        if ($raw === '') {
            return '';
        }
        $data = json_decode($raw, true);
        if (!is_array($data) || empty($data['thumbnail_url'])) {
            return '';
        }
        $thumb = trim((string) $data['thumbnail_url']);
        return filter_var($thumb, FILTER_VALIDATE_URL) ? $thumb : '';
    }

    /**
     * Resolve short thumbnail: stored URL or YouTube image only.
     * Never blocks page render with remote oEmbed (Facebook/TikTok) — that was adding multi-second delays.
     */
    public function resolveShortThumbUrl($platform, $video_ref, $storedThumb = '', $allowRemote = false) {
        $storedThumb = trim((string) $storedThumb);
        if ($storedThumb !== '' && filter_var($storedThumb, FILTER_VALIDATE_URL)) {
            return $storedThumb;
        }
        $platform = strtolower(trim((string) $platform));
        $video_ref = trim((string) $video_ref);
        if ($platform === 'youtube') {
            $id = self::parseYoutubeVideoId($video_ref);
            if ($id !== '') {
                return 'https://i.ytimg.com/vi/' . rawurlencode($id) . '/hqdefault.jpg';
            }
            return '';
        }
        if ($allowRemote) {
            return $this->fetchShortThumbFromOembed($platform, $video_ref);
        }
        return '';
    }

    /** @deprecated Use resolveShortThumbUrl() */
    public function getShortThumbUrl($platform, $video_ref) {
        return $this->resolveShortThumbUrl($platform, $video_ref, '');
    }

    /** Save fetched thumbnail URL for a short row. */
    public function persistShortThumbUrl($shortId, $thumbUrl) {
        $shortId = (int) $shortId;
        $thumbUrl = trim((string) $thumbUrl);
        if ($shortId <= 0 || $thumbUrl === '' || !filter_var($thumbUrl, FILTER_VALIDATE_URL)) {
            return false;
        }
        try {
            $stmt = $this->db->prepare('UPDATE ' . SHORTS . ' SET thumb_url = ? WHERE id = ?');
            $stmt->execute(array($thumbUrl, $shortId));
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    public function getShortPlatformLabel($platform) {
        $map = array(
            'youtube' => 'YouTube',
            'facebook' => 'Facebook',
            'tiktok' => 'TikTok',
        );
        $platform = strtolower(trim((string) $platform));
        return isset($map[$platform]) ? $map[$platform] : 'Video';
    }

    protected function formatShortForFrontend(array $row, $index = 0) {
        $platform = isset($row['platform']) && $row['platform'] !== '' ? strtolower($row['platform']) : 'youtube';
        $ref = trim((string) $row['youtube_id']);
        if ($ref === '') {
            return null;
        }
        $title = self::fixNepaliMojibake(stripslashes($row['title']));
        if ($title === '') {
            $title = 'शर्ट्स';
        }
        $storedThumb = isset($row['thumb_url']) ? trim((string) $row['thumb_url']) : '';
        $thumb = $this->resolveShortThumbUrl($platform, $ref, $storedThumb);
        if ($thumb !== '' && $storedThumb === '' && !empty($row['id'])) {
            $this->persistShortThumbUrl((int) $row['id'], $thumb);
        }
        return array(
            'id' => (int) $row['id'],
            'index' => (int) $index,
            'platform' => $platform,
            'video_ref' => $ref,
            'title' => $title,
            'thumb' => $thumb,
            'embed_url' => $this->getShortEmbedUrl($platform, $ref),
            'platform_label' => $this->getShortPlatformLabel($platform),
            'viewer_url' => rtrim(SITE_URL, '/') . '/shorts-viewer/' . (int) $index,
        );
    }

    /**
     * Extract YouTube video ID from URL or raw ID.
     */
    public static function parseYoutubeVideoId($input) {
        $input = trim((string) $input);
        if ($input === '') {
            return '';
        }
        if (preg_match('/^[a-zA-Z0-9_-]{11}$/', $input)) {
            return $input;
        }
        if (preg_match('/(?:youtube\.com\/(?:shorts\/|embed\/|watch\?v=)|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $input, $m)) {
            return $m[1];
        }
        if (preg_match('/[?&]v=([a-zA-Z0-9_-]{11})/', $input, $m)) {
            return $m[1];
        }
        return '';
    }

    /** Active shorts for frontend (newest sort_order first). Cached per request. */
    public function getActiveShorts() {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        $this->ensureShortsTable();
        $out = array();
        try {
            $stmt = $this->db->query('SELECT id, platform, youtube_id, title, thumb_url, sort_order FROM ' . SHORTS . ' WHERE is_active = 1 ORDER BY sort_order DESC, id DESC');
            if ($stmt) {
                $i = 0;
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $item = $this->formatShortForFrontend($row, $i);
                    if ($item !== null) {
                        $out[] = $item;
                        $i++;
                    }
                }
            }
        } catch (Exception $e) {
        }
        $cache = $out;
        return $cache;
    }

    /** Whether homepage shorts block is enabled and has items (for nav link). */
    public function isShortsSectionVisible() {
        if ($this->getSiteSetting('youtube_shorts_show', '1') !== '1') {
            return false;
        }
        static $visible = null;
        if ($visible !== null) {
            return $visible;
        }
        $this->ensureShortsTable();
        try {
            $n = (int) $this->db->query('SELECT COUNT(*) FROM ' . SHORTS . ' WHERE is_active = 1')->fetchColumn();
            $visible = $n > 0;
        } catch (Exception $e) {
            $visible = false;
        }
        return $visible;
    }

    /** Homepage anchor URL for the shorts section in the footer area. */
    public function getShortsSectionUrl() {
        return rtrim(SITE_URL, '/') . '/#halchal-shorts';
    }

    /** All shorts for admin list. */
    public function getAllShortsAdmin() {
        $this->ensureShortsTable();
        try {
            $stmt = $this->db->query('SELECT * FROM ' . SHORTS . ' ORDER BY sort_order DESC, id DESC');
            return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : array();
        } catch (Exception $e) {
            return array();
        }
    }

    public function getShortById($id) {
        $this->ensureShortsTable();
        $id = (int) $id;
        if ($id <= 0) {
            return null;
        }
        try {
            $stmt = $this->db->prepare('SELECT * FROM ' . SHORTS . ' WHERE id = ? LIMIT 1');
            $stmt->execute(array($id));
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ? $row : null;
        } catch (Exception $e) {
            return null;
        }
    }

    /** Section ids rendered full-width outside the main homepage .container wrapper. */
    public function getHomepageLayoutFullWidthIds() {
        return array('live_score', 'world_cup', 'trending_update', 'mood_survey');
    }

    /** Latest headlines for homepage ticker (flash stories first). */
    public function getHeadlineTickerItems($limit = 8) {
        $limit = max(3, min(15, (int) $limit));
        $out = array();
        try {
            $sql = 'SELECT uin, n01title, posted_on FROM ' . NEWS . ' WHERE n01draft = 0 AND scheduled = 0 ORDER BY mytime DESC, uin DESC LIMIT ' . $limit;
            $stmt = $this->db->query($sql);
            if ($stmt) {
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $out[] = array(
                        'uin' => (int) $row['uin'],
                        'title' => self::fixNepaliMojibake(stripslashes($row['n01title'])),
                        'posted_on' => $row['posted_on'],
                        'url' => SITE_URL . 'news-details/' . $row['uin'] . '/' . $row['posted_on'],
                    );
                }
            }
        } catch (Exception $e) {
        }
        return $out;
    }

    /** Recent video (YouTube) news for homepage strip. */
    public function getRecentVideoNews($limit = 4) {
        $limit = max(2, min(8, (int) $limit));
        $out = array();
        try {
            $sql = 'SELECT uin, n01title, posted_on, yt_code, n01image FROM ' . NEWS . ' WHERE n01draft = 0 AND scheduled = 0 AND yt_code IS NOT NULL AND TRIM(yt_code) <> \'\' ORDER BY mytime DESC, uin DESC LIMIT ' . $limit;
            $stmt = $this->db->query($sql);
            if ($stmt) {
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $yt = trim((string) $row['yt_code']);
                    $thumb = 'https://i.ytimg.com/vi/' . rawurlencode($yt) . '/hqdefault.jpg';
                    if (!empty($row['n01image'])) {
                        $thumb = $this->getNewsImagePublicUrl($row['n01image'], 'thumb350');
                    }
                    $out[] = array(
                        'uin' => (int) $row['uin'],
                        'title' => self::fixNepaliMojibake(stripslashes($row['n01title'])),
                        'posted_on' => $row['posted_on'],
                        'yt_code' => $yt,
                        'thumb' => $thumb,
                        'url' => SITE_URL . 'news-details/' . $row['uin'] . '/' . $row['posted_on'],
                    );
                }
            }
        } catch (Exception $e) {
        }
        return $out;
    }

    /** IPO: create required IPO tables when missing. */
    public function ensureIpoTables() {
        try {
            $this->db->exec("CREATE TABLE IF NOT EXISTS " . IPOS . " (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_name VARCHAR(255) NOT NULL,
                symbol VARCHAR(50) NOT NULL,
                units INT NOT NULL DEFAULT 0,
                price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                opening_date DATE NOT NULL,
                closing_date DATE NOT NULL,
                status ENUM('Upcoming','Open','Closed','Allotted') NOT NULL DEFAULT 'Upcoming',
                logo VARCHAR(255) DEFAULT NULL,
                prospectus_pdf VARCHAR(255) DEFAULT NULL,
                created_by INT DEFAULT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_ipo_status (status),
                INDEX idx_ipo_dates (opening_date, closing_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $this->db->exec("CREATE TABLE IF NOT EXISTS " . IPO_RESULTS . " (
                id INT AUTO_INCREMENT PRIMARY KEY,
                ipo_id INT NOT NULL,
                boid VARCHAR(16) NOT NULL,
                allotted_units INT NOT NULL DEFAULT 0,
                result_status ENUM('Allotted','Not Allotted') NOT NULL DEFAULT 'Not Allotted',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_ipo_boid (ipo_id, boid),
                INDEX idx_boid (boid),
                CONSTRAINT fk_ipo_results_ipo_id FOREIGN KEY (ipo_id) REFERENCES " . IPOS . "(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } catch (Exception $e) {
            return false;
        }
        return true;
    }

    /** IPO: align status with opening/closing date (manual + cron-safe). */
    public function autoUpdateIpoStatuses() {
        $this->ensureIpoTables();
        try {
            $today = date('Y-m-d');
            $stmt = $this->db->prepare("UPDATE " . IPOS . " SET status = CASE
                WHEN ? < opening_date THEN 'Upcoming'
                WHEN ? >= opening_date AND ? <= closing_date THEN 'Open'
                WHEN ? > closing_date AND status <> 'Allotted' THEN 'Closed'
                ELSE status END");
            $stmt->execute(array($today, $today, $today, $today));
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    public function getOpenIpos() {
        $this->ensureIpoTables();
        $this->autoUpdateIpoStatuses();
        try {
            $stmt = $this->db->query("SELECT * FROM " . IPOS . " WHERE status = 'Open' ORDER BY closing_date ASC");
            return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : array();
        } catch (Exception $e) {
            return array();
        }
    }

    public function getAllIposAdmin() {
        $this->ensureIpoTables();
        $this->autoUpdateIpoStatuses();
        try {
            $stmt = $this->db->query("SELECT * FROM " . IPOS . " ORDER BY id DESC");
            return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : array();
        } catch (Exception $e) {
            return array();
        }
    }

    public function getIpoById($id) {
        $this->ensureIpoTables();
        $stmt = $this->db->prepare("SELECT * FROM " . IPOS . " WHERE id = ?");
        $stmt->execute(array((int) $id));
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /** Resolve IPO asset URL with fallback to legacy admin-control/uploads path. */
    public function getIpoAssetUrl($filename, $type) {
        $filename = trim((string) $filename);
        $type = trim((string) $type);
        if ($filename === '' || ($type !== 'logo' && $type !== 'pdf')) {
            return '';
        }
        $safe = basename($filename);
        $primaryFs = APP_ROOT . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'ipo' . DIRECTORY_SEPARATOR . $type . DIRECTORY_SEPARATOR . $safe;
        if (is_file($primaryFs)) {
            return rtrim(SITE_URL, '/') . '/uploads/ipo/' . $type . '/' . rawurlencode($safe);
        }
        $legacyFs = APP_ROOT . DIRECTORY_SEPARATOR . 'admin-control' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'ipo' . DIRECTORY_SEPARATOR . $type . DIRECTORY_SEPARATOR . $safe;
        if (is_file($legacyFs)) {
            return rtrim(SITE_URL, '/') . '/admin-control/uploads/ipo/' . $type . '/' . rawurlencode($safe);
        }
        return '';
    }

    /** BOID checker helper for frontend AJAX result checker. */
    public function checkIpoResultByBoid($boid) {
        $this->ensureIpoTables();
        $boid = preg_replace('/\D+/', '', (string) $boid);
        if (strlen($boid) !== 16) {
            return array('ok' => false, 'msg' => 'Please enter a valid 16-digit BOID.');
        }
        try {
            $sql = "SELECT r.allotted_units, r.result_status, i.company_name, i.symbol
                    FROM " . IPO_RESULTS . " r
                    INNER JOIN " . IPOS . " i ON i.id = r.ipo_id
                    WHERE r.boid = ?
                    ORDER BY r.id DESC
                    LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->execute(array($boid));
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                return array('ok' => false, 'msg' => 'Sorry, result not found for this BOID.');
            }
            if ($row['result_status'] === 'Allotted' && (int) $row['allotted_units'] > 0) {
                return array('ok' => true, 'msg' => 'Congratulations! You are allotted ' . (int) $row['allotted_units'] . ' units in ' . $row['company_name'] . ' (' . $row['symbol'] . ').');
            }
            return array('ok' => false, 'msg' => 'Sorry, not allotted.');
        } catch (Exception $e) {
            return array('ok' => false, 'msg' => 'Could not check result right now.');
        }
    }

    /**
     * Parse Nepali BS date range from Merolagani-style text (e.g. "18th - 21st Jestha, 2083").
     * @return array{opening:string,closing:string}|false AD dates Y-m-d
     */
    public static function parseIpoBsDateRange($dateRange) {
        $dateRange = trim((string) $dateRange);
        if ($dateRange === '') {
            return false;
        }
        $monthMap = array(
            'baishakh' => 1, 'jestha' => 2, 'ashad' => 3, 'ashadh' => 3,
            'shrawan' => 4, 'srawan' => 4, 'bhadra' => 5, 'ashwin' => 6,
            'kartik' => 7, 'mangsir' => 8, 'poush' => 9, 'magh' => 10,
            'falgun' => 11, 'chaitra' => 12,
        );
        $resolveMonth = function ($name) use ($monthMap) {
            $key = preg_replace('/[^a-z]/', '', strtolower((string) $name));
            return isset($monthMap[$key]) ? $monthMap[$key] : 0;
        };
        $toAd = function ($day, $monthNum, $year) {
            $cal = new Nepali_Calendar();
            $eng = $cal->nep_to_eng((int) $year, (int) $monthNum, (int) $day);
            if (!is_array($eng) || empty($eng['year']) || empty($eng['month']) || !isset($eng['date'])) {
                return false;
            }
            return sprintf('%04d-%02d-%02d', (int) $eng['year'], (int) $eng['month'], (int) $eng['date']);
        };

        if (preg_match('/(\d+)\s*(?:st|nd|rd|th)?\s+([A-Za-z]+)\s*-\s*(\d+)\s*(?:st|nd|rd|th)?\s+([A-Za-z]+),?\s*(\d{4})/i', $dateRange, $m)) {
            $mm1 = $resolveMonth($m[2]);
            $mm2 = $resolveMonth($m[4]);
            $yy = (int) $m[5];
            if ($mm1 && $mm2) {
                $open = $toAd((int) $m[1], $mm1, $yy);
                $close = $toAd((int) $m[3], $mm2, $yy);
                if ($open && $close) {
                    return array('opening' => $open, 'closing' => $close);
                }
            }
        }
        if (preg_match('/(\d+)\s*(?:st|nd|rd|th)?\s*(?:-|to)\s*(\d+)\s*(?:st|nd|rd|th)?\s+([A-Za-z]+),?\s*(\d{4})/i', $dateRange, $m)) {
            $mm = $resolveMonth($m[3]);
            $yy = (int) $m[4];
            if ($mm) {
                $open = $toAd((int) $m[1], $mm, $yy);
                $close = $toAd((int) $m[2], $mm, $yy);
                if ($open && $close) {
                    return array('opening' => $open, 'closing' => $close);
                }
            }
        }
        return false;
    }

    /** Parse units like "46,74,000.00" to integer. */
    /** Parse units from feed text (supports Indian commas e.g. 6,55,700.00). */
    public static function parseIpoUnitsValue($units) {
        $s = trim((string) $units);
        if ($s === '') {
            return 0;
        }
        if (strpos($s, ',') !== false) {
            $s = str_replace(',', '', $s);
        }
        if (preg_match('/^[\d.]+$/', $s)) {
            return (int) round((float) $s);
        }
        $n = (int) preg_replace('/[^0-9]/', '', $s);
        return $n > 0 ? $n : 0;
    }

    /** Build a short symbol from company name when API has no ticker. */
    public function deriveIpoSymbolFromCompany($companyName) {
        $name = preg_replace('/\b(limited|ltd|company|co\.?|pvt\.?|private|public|project)\b/i', ' ', (string) $companyName);
        $words = preg_split('/\s+/', trim($name));
        $sym = '';
        foreach ($words as $w) {
            if ($w === '') {
                continue;
            }
            $sym .= strtoupper($w[0]);
            if (strlen($sym) >= 5) {
                break;
            }
        }
        if ($sym === '') {
            $sym = 'IPO';
        }
        $base = preg_replace('/[^A-Z0-9]/', '', $sym);
        $candidate = $base;
        $n = 1;
        while ($this->ipoSymbolExists($candidate)) {
            $candidate = substr($base, 0, 4) . $n;
            $n++;
        }
        return $candidate;
    }

    private function ipoSymbolExists($symbol) {
        $this->ensureIpoTables();
        $stmt = $this->db->prepare('SELECT id FROM ' . IPOS . ' WHERE symbol = ? LIMIT 1');
        $stmt->execute(array($symbol));
        return (bool) $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function findIpoByCompanyAndDates($companyName, $openingDate, $closingDate) {
        $this->ensureIpoTables();
        $stmt = $this->db->prepare('SELECT * FROM ' . IPOS . ' WHERE company_name = ? AND opening_date = ? AND closing_date = ? LIMIT 1');
        $stmt->execute(array($companyName, $openingDate, $closingDate));
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /** HTTP GET JSON (for IPO sync feeds). */
    public function fetchJsonUrl($url, $timeout = 20) {
        $url = trim((string) $url);
        if ($url === '' || !preg_match('#^https?://#i', $url)) {
            return array('ok' => false, 'error' => 'Invalid URL');
        }
        $body = '';
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Halchal-IPO-Sync/1.0');
            $body = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($code < 200 || $code >= 300) {
                return array('ok' => false, 'error' => 'HTTP ' . $code);
            }
        } else {
            $ctx = stream_context_create(array('http' => array('timeout' => $timeout, 'header' => "User-Agent: Halchal-IPO-Sync/1.0\r\n")));
            $body = @file_get_contents($url, false, $ctx);
            if ($body === false) {
                return array('ok' => false, 'error' => 'Could not fetch URL');
            }
        }
        $data = json_decode($body, true);
        if (!is_array($data)) {
            return array('ok' => false, 'error' => 'Invalid JSON');
        }
        return array('ok' => true, 'data' => $data);
    }

    /** Secret key for HTTP cron URL (generated once). */
    public function getIpoSyncCronKey() {
        $key = trim((string) $this->getSiteSetting('ipo_sync_cron_key', ''));
        if ($key !== '' && preg_match('/^[a-f0-9]{32}$/i', $key)) {
            return $key;
        }
        $key = bin2hex(random_bytes(16));
        $this->saveSiteSettings(array('ipo_sync_cron_key' => $key));
        return $key;
    }

    public function isIpoAutoSyncEnabled() {
        return $this->getSiteSetting('ipo_sync_auto_enabled', '1') === '1';
    }

    /** @return string HH:MM in Asia/Kathmandu */
    public function getIpoAutoSyncTime() {
        $t = trim((string) $this->getSiteSetting('ipo_sync_auto_time', '06:00'));
        if (!preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $t, $m)) {
            return '06:00';
        }
        return sprintf('%02d:%02d', (int) $m[1], (int) $m[2]);
    }

    /**
     * True when automatic daily sync should run (after configured morning time, once per day).
     */
    public function shouldRunIpoAutoSync($force = false) {
        if ($force) {
            return true;
        }
        if (!$this->isIpoAutoSyncEnabled()) {
            return false;
        }
        $tz = new DateTimeZone('Asia/Kathmandu');
        $now = new DateTime('now', $tz);
        $timeParts = explode(':', $this->getIpoAutoSyncTime());
        $runAt = clone $now;
        $runAt->setTime((int) $timeParts[0], (int) $timeParts[1], 0);
        if ($now < $runAt) {
            return false;
        }
        $lastAuto = trim((string) $this->getSiteSetting('ipo_sync_last_auto_run', ''));
        if ($lastAuto !== '') {
            try {
                $last = new DateTime($lastAuto, $tz);
                if ($last->format('Y-m-d') === $now->format('Y-m-d')) {
                    return false;
                }
            } catch (Exception $e) {
            }
        }
        return true;
    }

    /**
     * Run scheduled IPO import if due. Returns summary array or null if skipped.
     */
    public function runScheduledIpoSync($force = false) {
        if (!$this->shouldRunIpoAutoSync($force)) {
            return null;
        }
        return $this->syncIposFromExternalFeed(null, 0, 'auto');
    }

    /** Fallback when server cron is missing: run once per morning after an admin opens IPO dashboard. */
    public function maybeRunIpoAutoSyncOnAdmin() {
        if (!$this->shouldRunIpoAutoSync(false)) {
            return null;
        }
        return $this->syncIposFromExternalFeed(null, 0, 'auto');
    }

    public function getIpoSyncCronUrl() {
        $key = $this->getIpoSyncCronKey();
        return rtrim(SITE_URL, '/') . '/cron/ipo-sync-cron.php?key=' . rawurlencode($key);
    }

    /**
     * Import IPO rows from external JSON (Yonepse / custom URL).
     * Expected fields: company, units, date_range; optional is_reserved_share, url, scraped_at.
     * @param string $trigger manual|auto
     */
    public function syncIposFromExternalFeed($urlOverride = null, $createdBy = 0, $trigger = 'manual') {
        $this->ensureIpoTables();
        $summary = array('added' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => array());

        $urlsRaw = $urlOverride !== null && trim((string) $urlOverride) !== ''
            ? (string) $urlOverride
            : $this->getSiteSetting('ipo_sync_urls', 'https://raw.githubusercontent.com/Shubhamnpk/yonepse/main/data/ipo/upcoming.json');
        $urls = array_filter(array_map('trim', preg_split('/[\r\n,]+/', $urlsRaw)));
        if (empty($urls)) {
            $summary['errors'][] = 'No sync URL configured.';
            return $summary;
        }

        $defaultPrice = (float) $this->getSiteSetting('ipo_sync_default_price', '100');
        if ($defaultPrice <= 0) {
            $defaultPrice = 100.0;
        }
        $skipReserved = $this->getSiteSetting('ipo_sync_skip_reserved', '1') === '1';
        $allRows = array();

        foreach ($urls as $feedUrl) {
            $res = $this->fetchJsonUrl($feedUrl);
            if (!$res['ok']) {
                $summary['errors'][] = $feedUrl . ': ' . $res['error'];
                continue;
            }
            $chunk = $res['data'];
            if (isset($chunk['data']) && is_array($chunk['data'])) {
                $chunk = $chunk['data'];
            }
            if (!isset($chunk[0]) && isset($chunk['company'])) {
                $chunk = array($chunk);
            }
            foreach ($chunk as $row) {
                if (is_array($row)) {
                    $allRows[] = $row;
                }
            }
        }

        usort($allRows, function ($a, $b) {
            $ta = isset($a['scraped_at']) ? strtotime($a['scraped_at']) : 0;
            $tb = isset($b['scraped_at']) ? strtotime($b['scraped_at']) : 0;
            return $tb - $ta;
        });

        $seen = array();
        foreach ($allRows as $row) {
            $company = isset($row['company']) ? trim($row['company']) : (isset($row['company_name']) ? trim($row['company_name']) : '');
            if ($company === '') {
                $summary['skipped']++;
                continue;
            }
            if ($skipReserved && !empty($row['is_reserved_share'])) {
                $summary['skipped']++;
                continue;
            }
            $dateRange = isset($row['date_range']) ? $row['date_range'] : '';
            $dates = self::parseIpoBsDateRange($dateRange);
            if (!$dates) {
                $summary['skipped']++;
                continue;
            }
            $units = self::parseIpoUnitsValue(isset($row['units']) ? $row['units'] : 0);
            if ($units <= 0) {
                $summary['skipped']++;
                continue;
            }

            $dedupeKey = strtolower($company) . '|' . $dates['opening'] . '|' . $dates['closing'];
            if (isset($seen[$dedupeKey])) {
                $summary['skipped']++;
                continue;
            }
            $seen[$dedupeKey] = true;

            $existing = $this->findIpoByCompanyAndDates($company, $dates['opening'], $dates['closing']);
            if ($existing) {
                $stmt = $this->db->prepare('UPDATE ' . IPOS . ' SET units = ? WHERE id = ?');
                $stmt->execute(array($units, (int) $existing['id']));
                $summary['updated']++;
                continue;
            }

            $symbol = isset($row['symbol']) ? strtoupper(preg_replace('/[^A-Z0-9.\-]/', '', $row['symbol'])) : '';
            if ($symbol === '') {
                $symbol = $this->deriveIpoSymbolFromCompany($company);
            }
            $price = isset($row['price']) ? (float) $row['price'] : $defaultPrice;

            $stmt = $this->db->prepare('INSERT INTO ' . IPOS . ' (company_name, symbol, units, price, opening_date, closing_date, status, logo, prospectus_pdf, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, NULL, NULL, ?)');
            $stmt->execute(array($company, $symbol, $units, $price, $dates['opening'], $dates['closing'], 'Upcoming', (int) $createdBy));
            $summary['added']++;
        }

        $this->autoUpdateIpoStatuses();
        $msg = 'Added ' . $summary['added'] . ', updated ' . $summary['updated'] . ', skipped ' . $summary['skipped'];
        if (!empty($summary['errors'])) {
            $msg .= '. Errors: ' . implode('; ', $summary['errors']);
        }
        $now = date('Y-m-d H:i:s');
        $settings = array(
            'ipo_sync_last_run' => $now,
            'ipo_sync_last_message' => $msg,
        );
        if ($trigger === 'auto') {
            $settings['ipo_sync_last_auto_run'] = $now;
        } else {
            $settings['ipo_sync_last_manual_run'] = $now;
        }
        $this->saveSiteSettings($settings);
        $summary['message'] = $msg;
        $summary['trigger'] = $trigger;
        return $summary;
    }

    /** Send push notification to all OneSignal subscribers. */
    public function sendOneSignalPush($title, $message, $url = '', $imageUrl = '') {
        $appId = trim((string) $this->getSiteSetting('onesignal_app_id', ''));
        $apiKey = trim((string) $this->getSiteSetting('onesignal_rest_api_key', ''));
        if ($appId === '' || $apiKey === '' || !function_exists('curl_init')) {
            return array('ok' => false, 'error' => 'OneSignal is not configured.');
        }

        $title = trim((string) $title);
        $message = trim((string) $message);
        if ($message === '') {
            $message = $title;
        }
        if ($title === '') {
            $title = trim((string) $this->getSiteSetting('site_title', 'News'));
        }

        $payload = array(
            'app_id' => $appId,
            'included_segments' => array('All'),
            'headings' => array('en' => $title),
            'contents' => array('en' => $message),
        );
        if ($url !== '') {
            $payload['url'] = $url;
        }
        if ($imageUrl !== '') {
            $payload['big_picture'] = $imageUrl;
            $payload['chrome_web_image'] = $imageUrl;
        }

        $ch = curl_init('https://onesignal.com/api/v1/notifications');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/json; charset=utf-8',
            // Newer OneSignal keys use "Key …"; older REST keys still work with Basic
            (strpos($apiKey, 'os_v2_') === 0 || stripos($apiKey, 'key ') === 0)
                ? 'Authorization: Key ' . preg_replace('/^key\s+/i', '', $apiKey)
                : 'Authorization: Basic ' . $apiKey
        ));
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code >= 200 && $code < 300) {
            return array('ok' => true);
        }
        $err = 'OneSignal HTTP ' . $code;
        if (is_string($body) && $body !== '') {
            $json = json_decode($body, true);
            if (is_array($json) && !empty($json['errors'])) {
                $err = is_array($json['errors']) ? implode('; ', $json['errors']) : (string) $json['errors'];
            }
        }
        return array('ok' => false, 'error' => $err);
    }

    /** Optional: send OneSignal push for new IPO if credentials are configured. */
    public function sendIpoPushNotification($title, $message, $url = '') {
        $result = $this->sendOneSignalPush($title, $message, $url !== '' ? $url : rtrim(SITE_URL, '/') . '/ipo.php');
        return !empty($result['ok']);
    }

    public function ensureNewsPushSentColumn() {
        try {
            $stmt = $this->db->query('SHOW COLUMNS FROM ' . NEWS . " LIKE 'push_sent_at'");
            if ($stmt && $stmt->rowCount() === 0) {
                $this->db->exec('ALTER TABLE ' . NEWS . ' ADD COLUMN push_sent_at DATETIME NULL DEFAULT NULL AFTER updated_at');
            }
        } catch (Exception $e) {
            // ignore
        }
    }

    /** Force absolute URL; upgrade http→https on live domains. */
    public function getAbsolutePublicUrl($pathOrUrl) {
        $url = trim((string) $pathOrUrl);
        if ($url === '') {
            return rtrim(SITE_URL, '/') . '/';
        }
        if (!preg_match('#^https?://#i', $url)) {
            $url = rtrim(SITE_URL, '/') . '/' . ltrim($url, '/');
        }
        if (stripos($url, 'localhost') === false && stripos($url, '127.0.0.1') === false) {
            $url = preg_replace('#^http://#i', 'https://', $url);
        }
        return $url;
    }

    /** LiteSpeed/Apache ErrorDocument 404 handlers may keep status 404 unless reset explicitly. */
    public function forceHttpOkResponse() {
        if (headers_sent()) {
            return;
        }
        http_response_code(200);
        header('HTTP/1.1 200 OK', true, 200);
        header('Status: 200 OK', true, 200);
    }

    /** Default image for social sharing when article has no photo. */
    public function getShareFallbackImageUrl() {
        $this->ensureSocialShareImage();
        $base = defined('IMAGE_URL') ? IMAGE_URL : rtrim(SITE_URL, '/') . '/assets/images/';
        $dir = defined('APP_ROOT')
            ? APP_ROOT . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR
            : '';
        $candidates = array('share-fb.png', 'share-fb.jpg');
        $siteLogo = trim((string) $this->getSiteSetting('site_logo', 'logo.png'));
        if ($siteLogo !== '') {
            $candidates[] = $siteLogo;
        }
        $candidates[] = 'logo.png';
        foreach ($candidates as $file) {
            if ($dir !== '' && is_file($dir . $file) && $this->isOgImageLargeEnough($dir . $file)) {
                return $this->getAbsolutePublicUrl($base . $file);
            }
        }
        if ($dir !== '' && is_file($dir . 'share-fb.png')) {
            return $this->getAbsolutePublicUrl($base . 'share-fb.png');
        }
        return $this->getAbsolutePublicUrl($base . 'logo.png');
    }

    /** Facebook/WhatsApp need at least 200×200; prefer 1200×630 share card. */
    public function isOgImageLargeEnough($filePath, $minW = 200, $minH = 200) {
        $dims = $this->getLocalImageDimensions($filePath);
        if (!$dims) {
            return false;
        }
        return $dims[0] >= $minW && $dims[1] >= $minH;
    }

    public function getLocalImageDimensions($filePath) {
        if (!is_file($filePath)) {
            return null;
        }
        $info = @getimagesize($filePath);
        if (!$info || empty($info[0]) || empty($info[1])) {
            return null;
        }
        return array((int) $info[0], (int) $info[1]);
    }

    /** Width/height meta for og:image (helps Facebook accept the preview). */
    public function getOgImageMeta($imageUrl) {
        $url = $this->getAbsolutePublicUrl($imageUrl);
        $path = $this->resolvePublicUrlToLocalPath($url);
        $dims = $path ? $this->getLocalImageDimensions($path) : null;
        if ($path && is_file($path)) {
            $v = (int) @filemtime($path);
            if ($v > 0) {
                $url .= (strpos($url, '?') === false ? '?' : '&') . 'v=' . $v;
            }
        }
        return array(
            'url' => $url,
            'width' => $dims ? $dims[0] : 0,
            'height' => $dims ? $dims[1] : 0,
        );
    }

    /** Parse news ID from query string or /news-details/123/... pretty URL. */
    public function resolveNewsArticleIdFromRequest() {
        if (isset($_GET['_Id'])) {
            $id = (int) $_GET['_Id'];
            if ($id > 0) {
                return $id;
            }
        }
        if (isset($_GET['id'])) {
            $id = (int) $_GET['id'];
            if ($id > 0) {
                return $id;
            }
        }
        if (!empty($_SERVER['REQUEST_URI'])) {
            if (preg_match('#/news-details(?:\.php)?/(\d+)#', (string) $_SERVER['REQUEST_URI'], $m)) {
                return (int) $m[1];
            }
        }
        return 0;
    }

    public function resolvePublicUrlToLocalPath($url) {
        $url = trim((string) $url);
        if ($url === '' || !defined('APP_ROOT')) {
            return null;
        }
        if (($q = strpos($url, '?')) !== false) {
            $url = substr($url, 0, $q);
        }
        $site = rtrim(SITE_URL, '/');
        if (stripos($url, 'http://') === 0 || stripos($url, 'https://') === 0) {
            if (stripos($url, $site) !== 0) {
                return null;
            }
            $rel = ltrim(substr($url, strlen($site)), '/');
        } else {
            $rel = ltrim($url, '/');
        }
        $rel = str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, $rel);
        $path = APP_ROOT . DIRECTORY_SEPARATOR . $rel;
        return is_file($path) ? $path : null;
    }

    /** Create 1200×630 share-fb.png when logo is too small for Facebook. */
    public function ensureSocialShareImage() {
        if (!function_exists('imagecreatetruecolor') || !defined('APP_ROOT')) {
            return false;
        }
        $dir = APP_ROOT . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR;
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $target = $dir . 'share-fb.png';
        if (is_file($target) && $this->isOgImageLargeEnough($target, 600, 315)) {
            return true;
        }
        $logoName = trim((string) $this->getSiteSetting('site_logo', 'logo.png'));
        if ($logoName === '') {
            $logoName = 'logo.png';
        }
        $logoPath = $dir . basename($logoName);
        if (!is_file($logoPath)) {
            $logoPath = $dir . 'logo.png';
        }
        if (!is_file($logoPath)) {
            return false;
        }
        $logoInfo = @getimagesize($logoPath);
        if (!$logoInfo) {
            return false;
        }
        $src = $this->gdLoadImage($logoPath, isset($logoInfo[2]) ? (int) $logoInfo[2] : 0);
        if (!$src) {
            return false;
        }
        $canvasW = 1200;
        $canvasH = 630;
        $canvas = imagecreatetruecolor($canvasW, $canvasH);
        $bg = imagecolorallocate($canvas, 26, 26, 46);
        imagefilledrectangle($canvas, 0, 0, $canvasW, $canvasH, $bg);
        $accent = imagecolorallocate($canvas, 232, 93, 4);
        imagefilledrectangle($canvas, 0, 0, $canvasW, 8, $accent);
        $srcW = imagesx($src);
        $srcH = imagesy($src);
        $maxW = 520;
        $maxH = 280;
        $scale = min($maxW / max(1, $srcW), $maxH / max(1, $srcH), 1);
        $dstW = (int) max(1, round($srcW * $scale));
        $dstH = (int) max(1, round($srcH * $scale));
        $dstX = (int) (($canvasW - $dstW) / 2);
        $dstY = (int) (($canvasH - $dstH) / 2);
        imagealphablending($canvas, true);
        imagesavealpha($canvas, true);
        imagecopyresampled($canvas, $src, $dstX, $dstY, 0, 0, $dstW, $dstH, $srcW, $srcH);
        $siteTitle = trim((string) $this->getSiteSetting('site_title', 'udaypost'));
        if ($siteTitle !== '' && function_exists('imagettftext')) {
            $font = APP_ROOT . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'fonts' . DIRECTORY_SEPARATOR . 'NotoSansDevanagari-Regular.ttf';
            if (is_file($font)) {
                $white = imagecolorallocate($canvas, 255, 255, 255);
                imagettftext($canvas, 28, 0, 40, $canvasH - 48, $white, $font, $siteTitle);
            }
        }
        $ok = @imagepng($canvas, $target, 6);
        imagedestroy($canvas);
        imagedestroy($src);
        return (bool) $ok;
    }

    private function gdLoadImage($path, $type = 0) {
        if ($type === IMAGETYPE_PNG || preg_match('/\.png$/i', $path)) {
            return @imagecreatefrompng($path);
        }
        if ($type === IMAGETYPE_JPEG || preg_match('/\.jpe?g$/i', $path)) {
            return @imagecreatefromjpeg($path);
        }
        if ($type === IMAGETYPE_GIF || preg_match('/\.gif$/i', $path)) {
            return @imagecreatefromgif($path);
        }
        return @imagecreatefromstring(@file_get_contents($path));
    }

    /** No duplicate OG files — share uses admin-uploaded news image in place. */
    public function ensureNewsOgShareImageForArticle($newsRow) {
        return '';
    }

    /** @deprecated Use ensureNewsOgShareImageForArticle() */
    public function ensureNewsOgShareImage($filename, $titleText = '') {
        return '';
    }

    private function fetchYoutubeThumbnailToFile($ytCode, $destPath) {
        $ytCode = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $ytCode);
        if ($ytCode === '') {
            return false;
        }
        $urls = array(
            'https://i.ytimg.com/vi/' . $ytCode . '/maxresdefault.jpg',
            'https://i.ytimg.com/vi/' . $ytCode . '/hqdefault.jpg',
            'https://i.ytimg.com/vi/' . $ytCode . '/mqdefault.jpg',
        );
        $ctx = stream_context_create(array('http' => array('timeout' => 10)));
        foreach ($urls as $url) {
            $data = @file_get_contents($url, false, $ctx);
            if ($data !== false && strlen($data) > 2000) {
                if (@file_put_contents($destPath, $data) !== false && @getimagesize($destPath)) {
                    return true;
                }
            }
        }
        return false;
    }

    private function applyOgShareBrandBar($canvas, $canvasW, $canvasH) {
        $barH = 56;
        $barColor = imagecolorallocatealpha($canvas, 232, 93, 4, 30);
        imagefilledrectangle($canvas, 0, $canvasH - $barH, $canvasW, $canvasH, $barColor);
        $siteLabel = strtoupper(trim((string) $this->getSiteSetting('site_title', 'udaypost')));
        if ($siteLabel === '') {
            $siteLabel = 'UDAYPOST.COM';
        }
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagestring($canvas, 5, 16, $canvasH - $barH + 18, $siteLabel, $white);
    }

    private function renderOgShareJpegFromImageFile($srcPath, $outPath) {
        if ($srcPath === '' || !is_file($srcPath)) {
            return false;
        }
        $info = @getimagesize($srcPath);
        if (!$info || empty($info[0]) || empty($info[1])) {
            return false;
        }
        $src = $this->gdLoadImage($srcPath, isset($info[2]) ? (int) $info[2] : 0);
        if (!$src) {
            return false;
        }
        $srcW = imagesx($src);
        $srcH = imagesy($src);
        $canvasW = 1200;
        $canvasH = 630;
        $dst = imagecreatetruecolor($canvasW, $canvasH);
        if (!$dst) {
            imagedestroy($src);
            return false;
        }
        $bg = imagecolorallocate($dst, 20, 20, 30);
        imagefilledrectangle($dst, 0, 0, $canvasW, $canvasH, $bg);
        $scale = min($canvasW / max(1, $srcW), ($canvasH - 8) / max(1, $srcH));
        $fitW = max(1, (int) round($srcW * $scale));
        $fitH = max(1, (int) round($srcH * $scale));
        $offX = (int) (($canvasW - $fitW) / 2);
        $offY = (int) (($canvasH - $fitH) / 2);
        imagecopyresampled($dst, $src, $offX, $offY, 0, 0, $fitW, $fitH, $srcW, $srcH);
        imagedestroy($src);
        $this->applyOgShareBrandBar($dst, $canvasW, $canvasH);
        $dir = dirname($outPath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        @imagejpeg($dst, $outPath, 92);
        imagedestroy($dst);
        if (!is_file($outPath)) {
            return false;
        }
        return true;
    }

    private function renderOgShareJpegFromTitle($titleText, $outPath) {
        $this->ensureSocialShareImage();
        $canvasW = 1200;
        $canvasH = 630;
        $dst = imagecreatetruecolor($canvasW, $canvasH);
        if (!$dst) {
            return false;
        }
        $bg = imagecolorallocate($dst, 26, 26, 46);
        imagefilledrectangle($dst, 0, 0, $canvasW, $canvasH, $bg);
        $accent = imagecolorallocate($dst, 232, 93, 4);
        imagefilledrectangle($dst, 0, 0, $canvasW, 8, $accent);
        $imagesDir = APP_ROOT . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR;
        $logoName = trim((string) $this->getSiteSetting('site_logo', 'logo.png'));
        if ($logoName === '') {
            $logoName = 'logo.png';
        }
        $logoPath = $imagesDir . basename($logoName);
        if (!is_file($logoPath)) {
            $logoPath = $imagesDir . 'logo.png';
        }
        if (is_file($logoPath)) {
            $logoInfo = @getimagesize($logoPath);
            $logoImg = $logoInfo ? $this->gdLoadImage($logoPath, isset($logoInfo[2]) ? (int) $logoInfo[2] : 0) : null;
            if ($logoImg) {
                $lw = imagesx($logoImg);
                $lh = imagesy($logoImg);
                $maxW = 400;
                $maxH = 120;
                $scale = min($maxW / max(1, $lw), $maxH / max(1, $lh), 1);
                $dw = max(1, (int) round($lw * $scale));
                $dh = max(1, (int) round($lh * $scale));
                imagecopyresampled($dst, $logoImg, 40, 40, 0, 0, $dw, $dh, $lw, $lh);
                imagedestroy($logoImg);
            }
        }
        $titleText = trim((string) $titleText);
        if ($titleText === '') {
            $titleText = trim((string) $this->getSiteSetting('site_title', 'udaypost'));
        }
        $white = imagecolorallocate($dst, 255, 255, 255);
        $font = APP_ROOT . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'fonts' . DIRECTORY_SEPARATOR . 'NotoSansDevanagari-Regular.ttf';
        if ($titleText !== '' && is_file($font) && function_exists('imagettftext')) {
            $maxLen = 120;
            if (function_exists('mb_strlen') && mb_strlen($titleText) > $maxLen) {
                $titleText = mb_substr($titleText, 0, $maxLen - 1) . '…';
            } elseif (strlen($titleText) > $maxLen) {
                $titleText = substr($titleText, 0, $maxLen - 1) . '…';
            }
            imagettftext($dst, 32, 0, 40, 280, $white, $font, $titleText);
        } elseif ($titleText !== '') {
            imagestring($dst, 5, 40, 260, $titleText, $white);
        }
        $this->applyOgShareBrandBar($dst, $canvasW, $canvasH);
        $dir = dirname($outPath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        @imagejpeg($dst, $outPath, 92);
        imagedestroy($dst);
        if (!is_file($outPath)) {
            return false;
        }
        return true;
    }

    /** Default placeholder when a news thumbnail file is missing or broken. */
    public function getNewsThumbnailPlaceholderUrl() {
        $base = defined('IMAGE_URL') ? IMAGE_URL : rtrim(SITE_URL, '/') . '/assets/images/';
        $file = 'news-thumb-placeholder.svg';
        $dir = defined('APP_ROOT')
            ? APP_ROOT . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR
            : '';
        if ($dir !== '' && !is_file($dir . $file)) {
            @file_put_contents($dir . $file, $this->getNewsThumbnailPlaceholderSvg());
        }
        return $this->getAbsolutePublicUrl($base . $file);
    }

    private function getNewsThumbnailPlaceholderSvg() {
        return '<svg xmlns="http://www.w3.org/2000/svg" width="640" height="360" viewBox="0 0 640 360" role="img" aria-label="News image">'
            . '<defs><linearGradient id="bg" x1="0%" y1="0%" x2="100%" y2="100%">'
            . '<stop offset="0%" stop-color="#1a1a2e"/><stop offset="100%" stop-color="#16213e"/>'
            . '</linearGradient></defs><rect width="640" height="360" fill="url(#bg)"/>'
            . '<rect x="0" y="0" width="640" height="6" fill="#e85d04"/>'
            . '<text x="320" y="190" text-anchor="middle" fill="#fff" fill-opacity="0.85" font-family="system-ui,sans-serif" font-size="22" font-weight="600">समाचार छवि</text>'
            . '</svg>';
    }

    /**
     * Public URL for display — prefers variant, falls back to full, then placeholder (never empty).
     */
    public function getNewsImageDisplayUrl($filename, $variant = 'thumb350') {
        $filename = trim((string) $filename);
        if ($filename === '' || preg_match('#\.\.#', $filename)) {
            return $this->getNewsThumbnailPlaceholderUrl();
        }
        $chain = array($variant);
        if ($variant !== 'thumb600') {
            $chain[] = 'thumb600';
        }
        if ($variant !== 'thumb409') {
            $chain[] = 'thumb409';
        }
        if ($variant !== 'thumb350') {
            $chain[] = 'thumb350';
        }
        if ($variant !== 'thumbs') {
            $chain[] = 'thumbs';
        }
        if ($variant !== 'full') {
            $chain[] = 'full';
        }
        $chain = array_values(array_unique($chain));
        foreach ($chain as $tryVariant) {
            $url = $this->getNewsImagePublicUrl($filename, $tryVariant);
            if ($url !== '') {
                return $url;
            }
        }
        return $this->getNewsThumbnailPlaceholderUrl();
    }

    /** Best local path for OG/social — thumbnail first, then full original. */
    public function getNewsOgShareLocalPath($newsRow) {
        if (!is_array($newsRow) || !defined('APP_ROOT')) {
            return '';
        }
        $filename = isset($newsRow['n01image']) ? trim((string) $newsRow['n01image']) : '';
        if ($filename === '' || preg_match('#\.\.#', $filename)) {
            return '';
        }
        $root = APP_ROOT . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'news' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR;
        foreach (array('thumb600/', 'thumb409/', 'thumb350/', 'thumbs/', '') as $sub) {
            $try = $root . $sub . $filename;
            if (is_file($try)) {
                return $try;
            }
        }
        $path = $this->resolveNewsImageLocalPath($filename, $root);
        return ($path !== '' && is_file($path)) ? $path : '';
    }

    /**
     * Locate a news image on disk (root + thumb folders; tolerates .jpg/.jpeg mismatch).
     * @return string Absolute local path or empty string.
     */
    public function resolveNewsImageLocalPath($filename, $rootDir = null) {
        $filename = trim((string) $filename);
        if ($filename === '' || preg_match('#\.\.#', $filename) || !defined('APP_ROOT')) {
            return '';
        }
        if ($rootDir === null) {
            $rootDir = APP_ROOT . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'news' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR;
        }
        $subs = array('', 'thumb600/', 'thumb409/', 'thumb350/', 'thumbs/');
        foreach ($subs as $sub) {
            $try = $rootDir . $sub . $filename;
            if (is_file($try)) {
                return $try;
            }
        }
        $base = pathinfo($filename, PATHINFO_FILENAME);
        $ext = strtolower((string) pathinfo($filename, PATHINFO_EXTENSION));
        if ($base !== '') {
            $altExts = array('jpg', 'jpeg', 'png', 'webp', 'gif');
            if ($ext !== '') {
                $altExts = array_diff($altExts, array($ext));
            }
            foreach ($altExts as $altExt) {
                foreach ($subs as $sub) {
                    $try = $rootDir . $sub . $base . '.' . $altExt;
                    if (is_file($try)) {
                        return $try;
                    }
                }
            }
        }
        return '';
    }

    /** Cache-bust token for og:image when article or thumbnail changes. */
    public function getNewsOgShareVersion($newsRow) {
        $v = isset($newsRow['uin']) ? (int) $newsRow['uin'] : 0;
        if (!empty($newsRow['updated_at'])) {
            $v = max($v, (int) @strtotime((string) $newsRow['updated_at']));
        }
        if (!empty($newsRow['posted_on'])) {
            $v = max($v, (int) @strtotime((string) $newsRow['posted_on']));
        }
        $local = $this->getNewsOgShareLocalPath($newsRow);
        if ($local !== '' && is_file($local)) {
            $v = max($v, (int) @filemtime($local));
        }
        return $v > 0 ? $v : time();
    }

    /** og:image URL — admin news thumbnail, YouTube thumb, or site default (no extra files). */
    public function getNewsOgImageServeUrl($newsRow) {
        if (!is_array($newsRow)) {
            return $this->getShareFallbackImageUrl();
        }
        $yt = isset($newsRow['yt_code']) ? trim((string) $newsRow['yt_code']) : '';
        if ($yt !== '') {
            $yt = preg_replace('/[^a-zA-Z0-9_-]/', '', $yt);
            if ($yt !== '') {
                return 'https://i.ytimg.com/vi/' . $yt . '/mqdefault.jpg';
            }
        }
        $filename = isset($newsRow['n01image']) ? trim((string) $newsRow['n01image']) : '';
        if ($filename !== '' && !preg_match('#\.\.#', $filename)) {
            $v = $this->getNewsOgShareVersion($newsRow);
            $thumbUrl = $this->getNewsImagePublicUrl($filename, 'thumb600');
            if ($thumbUrl === '') {
                $thumbUrl = $this->getNewsImagePublicUrl($filename, 'thumb409');
            }
            if ($thumbUrl === '') {
                $thumbUrl = $this->getNewsImagePublicUrl($filename, 'thumb350');
            }
            if ($thumbUrl === '') {
                $thumbUrl = $this->getNewsImagePublicUrl($filename, 'full');
            }
            if ($thumbUrl !== '') {
                return $this->getAbsolutePublicUrl($thumbUrl) . '?v=' . $v;
            }
        }
        return $this->getShareFallbackImageUrl();
    }

    /** No-op — OG uses existing admin upload; no duplicate JPEG generation. */
    public function warmNewsOgShareImage($newsId) {
        return (int) $newsId > 0;
    }

    /** og:image meta for article pages (admin-uploaded thumbnail in place). */
    public function getNewsOgImageMetaForArticle($newsRow) {
        if (!is_array($newsRow)) {
            return array(
                'url' => $this->getShareFallbackImageUrl(),
                'width' => 1200,
                'height' => 630,
                'type' => 'image/jpeg',
            );
        }
        $url = $this->getNewsOgImageServeUrl($newsRow);
        $meta = array(
            'url' => $url,
            'width' => 1200,
            'height' => 630,
            'type' => 'image/jpeg',
        );
        if (strpos($url, 'ytimg.com') !== false) {
            $meta['width'] = 320;
            $meta['height'] = 180;
            return $meta;
        }
        $localPath = $this->getNewsOgShareLocalPath($newsRow);
        if ($localPath !== '' && is_file($localPath)) {
            $dims = $this->getLocalImageDimensions($localPath);
            $info = @getimagesize($localPath);
            if ($dims && $dims[0] >= 200 && $dims[1] >= 200) {
                $meta['width'] = $dims[0];
                $meta['height'] = $dims[1];
            }
            if ($info && !empty($info['mime'])) {
                $meta['type'] = $info['mime'];
            }
        }
        return $meta;
    }

    /** Stream admin news thumbnail (og-share/ID.jpg legacy URLs still work). */
    public function streamNewsOgShareImage($newsRow) {
        if (!is_array($newsRow)) {
            return false;
        }
        $path = $this->getNewsOgShareLocalPath($newsRow);
        if ($path !== '' && is_file($path) && $this->isOgImageLargeEnough($path, 200, 200)) {
            $info = @getimagesize($path);
            $mime = ($info && !empty($info['mime'])) ? $info['mime'] : 'image/jpeg';
            header('Content-Type: ' . $mime);
            header('Cache-Control: public, max-age=604800');
            header('Content-Length: ' . (string) filesize($path));
            readfile($path);
            return true;
        }
        return false;
    }

    /** Stream default share card JPEG/PNG to the browser (og-image.php fallback). */
    public function streamShareFallbackImage() {
        $this->ensureSocialShareImage();
        $dir = defined('APP_ROOT')
            ? APP_ROOT . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR
            : '';
        if ($dir === '') {
            return false;
        }
        $candidates = array('share-fb.png', 'share-fb.jpg');
        $siteLogo = trim((string) $this->getSiteSetting('site_logo', ''));
        if ($siteLogo !== '') {
            $candidates[] = basename($siteLogo);
        }
        $candidates[] = 'logo.png';
        foreach ($candidates as $name) {
            $path = $dir . basename($name);
            if ($path !== '' && is_file($path) && $this->isOgImageLargeEnough($path, 200, 200)) {
                $info = @getimagesize($path);
                $mime = ($info && !empty($info['mime'])) ? $info['mime'] : 'image/png';
                header('Content-Type: ' . $mime);
                header('Cache-Control: public, max-age=86400');
                header('Content-Length: ' . (string) filesize($path));
                readfile($path);
                return true;
            }
        }
        return false;
    }

    /** Best public image URL for Facebook / WhatsApp. */
    public function getNewsOgImageUrl($newsRow) {
        return $this->getNewsOgImageServeUrl($newsRow);
    }

    public function getNewsShareDescription($newsRow, $maxLen = 200) {
        if (!is_array($newsRow)) {
            return '';
        }
        if (!empty(trim($newsRow['meta_description'] ?? ''))) {
            $desc = strip_tags(trim($newsRow['meta_description']));
        } elseif (!empty($newsRow['shortdesc'])) {
            $desc = strip_tags(stripslashes($newsRow['shortdesc']));
        } else {
            $desc = strip_tags(stripslashes(isset($newsRow['n01desc']) ? $newsRow['n01desc'] : ''));
        }
        $desc = Functions::fixNepaliMojibake($desc);
        $desc = preg_replace('/\s+/u', ' ', trim($desc));
        if ($desc === '' && !empty($newsRow['n01title'])) {
            $desc = trim(stripslashes($newsRow['n01title']));
            $desc = Functions::fixNepaliMojibake($desc);
        }
        if ($desc === '') {
            return '';
        }
        if (function_exists('mb_strlen') && mb_strlen($desc) > $maxLen) {
            return mb_substr($desc, 0, max(1, $maxLen - 3)) . '...';
        }
        if (strlen($desc) > $maxLen) {
            return substr($desc, 0, max(1, $maxLen - 3)) . '...';
        }
        return $desc;
    }

    /**
     * Homepage / list excerpt: prefer shortdesc, then body. Collapse whitespace so
     * filterWords does not eat the word budget on leading empty tokens from HTML.
     */
    public function getNewsListExcerpt($newsRow, $wordLimit = 50) {
        if (!is_array($newsRow)) {
            return '';
        }
        $limit = max(1, (int) $wordLimit);
        $raw = '';
        if (!empty($newsRow['shortdesc'])) {
            $raw = strip_tags(stripslashes($newsRow['shortdesc']));
        }
        if (trim($raw) === '' && !empty($newsRow['n01desc'])) {
            $raw = strip_tags(stripslashes($newsRow['n01desc']));
        }
        $raw = Functions::fixNepaliMojibake($raw);
        $raw = preg_replace('/\s+/u', ' ', trim($raw));
        if ($raw === '') {
            return '';
        }
        return trim($this->filterWords($raw, $limit));
    }

    /** Max featured stories shown on the homepage flash block. */
    public function getFeaturedNewsLimit() {
        return defined('FEATURED_NEWS_LIMIT') ? max(1, (int) FEATURED_NEWS_LIMIT) : 3;
    }

    /**
     * SQL expression: most recent of posted (mytime) or updated timestamps.
     */
    public function featuredNewsRecencyOrderSql() {
        return "GREATEST("
            . "COALESCE(NULLIF(mytime, '0000-00-00 00:00:00'), '1970-01-01 00:00:00'),"
            . "COALESCE(NULLIF(updated_at, '0000-00-00 00:00:00'), '1970-01-01 00:00:00'),"
            . "COALESCE(NULLIF(updated_on, '0000-00-00 00:00:00'), '1970-01-01 00:00:00')"
            . ")";
    }

    /**
     * Keep only the newest FEATURED_NEWS_LIMIT featured rows.
     * When $keepId is set (just toggled on), that row is never demoted.
     *
     * @return int[] Demoted news uin values
     */
    public function enforceFeaturedNewsQueue($keepId = 0) {
        $limit = $this->getFeaturedNewsLimit();
        $keepId = (int) $keepId;
        $orderSql = $this->featuredNewsRecencyOrderSql();
        $sql = 'SELECT uin FROM ' . NEWS . ' WHERE featured = 1 ORDER BY ' . $orderSql . ' DESC, uin DESC';
        $ids = $this->db->query($sql)->fetchAll(PDO::FETCH_COLUMN);
        $ids = array_map('intval', $ids);
        if (count($ids) <= $limit) {
            return array();
        }

        $keep = array();
        if ($keepId > 0 && in_array($keepId, $ids, true)) {
            $keep[] = $keepId;
        }
        foreach ($ids as $uin) {
            if (count($keep) >= $limit) {
                break;
            }
            if (!in_array($uin, $keep, true)) {
                $keep[] = $uin;
            }
        }

        $demote = array_values(array_diff($ids, $keep));
        if ($demote === array()) {
            return array();
        }

        $placeholders = implode(',', array_fill(0, count($demote), '?'));
        $stmt = $this->db->prepare('UPDATE ' . NEWS . ' SET featured = 0 WHERE uin IN (' . $placeholders . ')');
        $stmt->execute($demote);
        return $demote;
    }

    /**
     * Featured stories for homepage: enforce queue, then newest-first within the limit.
     *
     * @return PDOStatement
     */
    public function getFeaturedNewsForDisplay() {
        $this->enforceFeaturedNewsQueue();
        $limit = $this->getFeaturedNewsLimit();
        $orderSql = $this->featuredNewsRecencyOrderSql();
        $sql = 'SELECT * FROM ' . NEWS
            . ' WHERE featured = 1 AND scheduled = 0 AND n01draft = 0'
            . ' ORDER BY ' . $orderSql . ' DESC, uin DESC'
            . ' LIMIT ' . (int) $limit;
        return $this->db->query($sql);
    }

    /**
     * Share URLs + text for article buttons. URL matches og:url / canonical for all networks.
     */
    public function getNewsSocialShareData($newsRow) {
        if (!is_array($newsRow)) {
            $home = $this->getAbsolutePublicUrl('/');
            return array(
                'url' => $home,
                'title' => '',
                'description' => '',
                'whatsapp_text' => $home,
                'facebook' => 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode($home),
                'twitter' => 'https://twitter.com/intent/tweet?url=' . rawurlencode($home),
                'whatsapp' => 'https://wa.me/?text=' . rawurlencode($home),
                'linkedin' => 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode($home),
            );
        }
        $url = $this->buildNewsPublicUrl($newsRow);
        $title = Functions::fixNepaliMojibake(stripslashes(isset($newsRow['n01title']) ? $newsRow['n01title'] : ''));
        $description = $this->getNewsShareDescription($newsRow, 150);
        if ($description === '') {
            $description = $title;
        }
        $urlEnc = rawurlencode($url);
        $titleEnc = rawurlencode($title);
        $whatsappText = trim($title . ' ' . $url);
        $facebook = 'https://www.facebook.com/sharer/sharer.php?u=' . $urlEnc;
        return array(
            'url' => $url,
            'title' => $title,
            'description' => $description,
            'whatsapp_text' => $whatsappText,
            'facebook' => $facebook,
            'twitter' => 'https://twitter.com/intent/tweet?url=' . $urlEnc . '&text=' . $titleEnc,
            'whatsapp' => 'https://wa.me/?text=' . rawurlencode($whatsappText),
            'linkedin' => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $urlEnc,
        );
    }

    /** Safe text for og:title / og:description (handles bad UTF-8 in old articles). */
    public function safeOgMetaText($text) {
        $text = trim((string) $text);
        if ($text === '') {
            return '';
        }
        $text = Functions::fixNepaliMojibake($text);
        if (function_exists('mb_convert_encoding')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');
        }
        $safe = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return $safe !== '' ? $safe : '';
    }

    /** og:url should match the link people share (keeps old /news-details/ID/date URLs working). */
    public function buildNewsOgUrl($newsRow) {
        $id = isset($newsRow['uin']) ? (int) $newsRow['uin'] : 0;
        if ($id <= 0) {
            return $this->getAbsolutePublicUrl('/');
        }
        if (!empty($_SERVER['REQUEST_URI'])) {
            $path = (string) parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH);
            if ($path !== '' && preg_match('#/news-details/' . $id . '/[^/]+/?$#', $path)) {
                return $this->getAbsolutePublicUrl(ltrim($path, '/'));
            }
        }
        return $this->buildNewsPublicUrl($newsRow);
    }

    public function buildNewsPublicUrl($newsRow) {
        if (!is_array($newsRow)) {
            return $this->getAbsolutePublicUrl('/');
        }
        $id = isset($newsRow['uin']) ? (int) $newsRow['uin'] : 0;
        $posted = isset($newsRow['posted_on']) ? (string) $newsRow['posted_on'] : '';
        if ($id <= 0) {
            return $this->getAbsolutePublicUrl('/');
        }
        // Pretty URL for sharing; rewrite sends /news-details/ID/... → page-detail.php?_Id=ID
        return $this->getAbsolutePublicUrl('news-details/' . $id . '/' . rawurlencode($posted !== '' ? $posted : date('Y-m-d')));
    }

    /** Pretty SEO URL (requires mod_rewrite). */
    public function buildNewsPrettyUrl($newsRow) {
        if (!is_array($newsRow)) {
            return $this->getAbsolutePublicUrl('/');
        }
        $id = isset($newsRow['uin']) ? (int) $newsRow['uin'] : 0;
        $posted = isset($newsRow['posted_on']) ? (string) $newsRow['posted_on'] : '';
        if ($id <= 0) {
            return $this->getAbsolutePublicUrl('/');
        }
        return $this->getAbsolutePublicUrl('news-details/' . $id . '/' . rawurlencode($posted !== '' ? $posted : date('Y-m-d')));
    }

    /** Published article row for public pages / OG (draft & scheduled excluded). */
    public function getPublishedNewsRow($id) {
        $id = (int) $id;
        if ($id <= 0) {
            return false;
        }
        $this->ensureLiveNewsTables();
        $this->ensureNewsSeoColumns();
        $this->ensureGeminiSummaryColumn();
        $result = $this->select(NEWS, '*', array('uin' => $id));
        if (!$result || $result->rowCount() < 1) {
            return false;
        }
        $row = $result->fetch(PDO::FETCH_ASSOC);
        if ((int) $row['n01draft'] === 1) {
            return false;
        }
        if ((int) $row['scheduled'] === 1) {
            $publishAt = !empty($row['mytime']) ? strtotime((string) $row['mytime']) : 0;
            if ($publishAt > time()) {
                return false;
            }
        }
        return $row;
    }

    /** Load article for public page — tolerant of old rows (stuck scheduled flag, etc.). */
    public function getNewsRowForPublicPage($id) {
        $row = $this->getPublishedNewsRow($id);
        if ($row) {
            return $row;
        }
        $row = $this->getNews($id);
        if (!$row || !is_array($row)) {
            return false;
        }
        if ((int) $row['n01draft'] === 1) {
            return false;
        }
        if ((int) $row['scheduled'] === 1) {
            $publishAt = !empty($row['mytime']) ? strtotime((string) $row['mytime']) : 0;
            if ($publishAt > time()) {
                return false;
            }
        }
        return $row;
    }

    /** Alias — widest compatibility for public article pages and OG. */
    public function loadNewsForPublicPage($id) {
        return $this->getNewsRowForPublicPage($id);
    }

    /** Permissive loader for Facebook/Meta scrapers (ignores stuck scheduled flags). */
    public function loadNewsForOgScrape($id) {
        $id = (int) $id;
        if ($id <= 0) {
            return false;
        }
        $row = $this->loadNewsForPublicPage($id);
        if ($row) {
            return $row;
        }
        $row = $this->getNews($id);
        if (!$row || !is_array($row)) {
            return false;
        }
        if ((int) $row['n01draft'] === 1) {
            return false;
        }
        return $row;
    }

    /** Lightweight OG HTML + HTTP 200 for social crawlers. */
    public function serveNewsOgToCrawler($newsRow) {
        if (!is_array($newsRow)) {
            return false;
        }
        $id = isset($newsRow['uin']) ? (int) $newsRow['uin'] : 0;
        if ($id <= 0) {
            return false;
        }
        $this->forceHttpOkResponse();
        return $this->renderMinimalNewsOgPage($newsRow);
    }

    /** @deprecated OG uses admin uploads in place — nothing to warm. */
    public function warmAllPublishedNewsOgShareImages($limit = 500) {
        return 0;
    }

    /** Direct OG scrape URL — no rewrite rules required (Facebook / WhatsApp). */
    public function buildNewsOgScrapeUrl($newsRow) {
        $id = isset($newsRow['uin']) ? (int) $newsRow['uin'] : 0;
        if ($id <= 0) {
            return $this->getAbsolutePublicUrl('/');
        }
        return $this->getAbsolutePublicUrl('og-news.php?id=' . $id);
    }

    /** Lightweight HTML for og-news.php (Facebook scrapers only). */
    public function renderMinimalNewsOgPage($newsRow) {
        if (!is_array($newsRow)) {
            return false;
        }
        $pageTitle = Functions::fixNepaliMojibake(stripslashes(isset($newsRow['n01title']) ? $newsRow['n01title'] : ''));
        $descRaw = $this->getNewsShareDescription($newsRow, 200);
        if (trim($descRaw) === '') {
            $descRaw = $pageTitle;
        }
        $ogTitle = $this->safeOgMetaText($pageTitle);
        if ($ogTitle === '') {
            $ogTitle = $this->safeOgMetaText($this->getSiteSetting('site_title', 'udaypost'));
        }
        $ogDesc = $this->safeOgMetaText($descRaw);
        if ($ogDesc === '') {
            $ogDesc = $ogTitle;
        }
        $ogImg = $this->getNewsOgImageMetaForArticle($newsRow);
        $ogUrl = $this->buildNewsPublicUrl($newsRow);
        $siteName = htmlspecialchars($this->getSiteSetting('site_title', 'udaypost'), ENT_QUOTES, 'UTF-8');
        $fbAppId = trim($this->getSiteSetting('facebook_app_id', ''));

        header('Content-Type: text/html; charset=UTF-8');
        http_response_code(200);
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
        echo '<!DOCTYPE html><html lang="ne"><head><meta charset="utf-8">' . "\n";
        echo '<meta property="og:type" content="article">' . "\n";
        echo '<meta property="og:title" content="' . $ogTitle . '">' . "\n";
        echo '<meta property="og:description" content="' . $ogDesc . '">' . "\n";
        echo '<meta property="og:url" content="' . htmlspecialchars($ogUrl, ENT_QUOTES, 'UTF-8') . '">' . "\n";
        echo '<meta property="og:image" content="' . htmlspecialchars($ogImg['url'], ENT_QUOTES, 'UTF-8') . '">' . "\n";
        echo '<meta property="og:image:secure_url" content="' . htmlspecialchars($ogImg['url'], ENT_QUOTES, 'UTF-8') . '">' . "\n";
        if (!empty($ogImg['width']) && !empty($ogImg['height'])) {
            echo '<meta property="og:image:width" content="' . (int) $ogImg['width'] . '">' . "\n";
            echo '<meta property="og:image:height" content="' . (int) $ogImg['height'] . '">' . "\n";
        }
        if (!empty($ogImg['type'])) {
            echo '<meta property="og:image:type" content="' . htmlspecialchars($ogImg['type'], ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
        echo '<meta property="og:image:alt" content="' . $ogTitle . '">' . "\n";
        echo '<meta property="og:site_name" content="' . $siteName . '">' . "\n";
        if ($fbAppId !== '') {
            echo '<meta property="fb:app_id" content="' . htmlspecialchars($fbAppId, ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
        echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
        echo '<meta name="twitter:title" content="' . $ogTitle . '">' . "\n";
        echo '<meta name="twitter:description" content="' . $ogDesc . '">' . "\n";
        echo '<meta name="twitter:image" content="' . htmlspecialchars($ogImg['url'], ENT_QUOTES, 'UTF-8') . '">' . "\n";
        if (!empty($newsRow['posted_on'])) {
            echo '<meta property="article:published_time" content="' . htmlspecialchars(date('c', strtotime($newsRow['posted_on'])), ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
        echo '<link rel="canonical" href="' . htmlspecialchars($ogUrl, ENT_QUOTES, 'UTF-8') . '">' . "\n";
        echo '<title>' . $ogTitle . '</title></head><body></body></html>';
        return true;
    }

    /** Facebook, WhatsApp, Twitter, etc. — do not count as human views. */
    public function isSocialPreviewCrawler($userAgent = null) {
        $ua = $userAgent !== null ? (string) $userAgent : (isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : '');
        if ($ua === '') {
            return false;
        }
        return (bool) preg_match('/facebookexternalhit|Facebot|FaceBookBot|WhatsApp|Twitterbot|LinkedInBot|Slackbot|TelegramBot|Discordbot|Googlebot-News|Pinterest|meta-externalagent|Meta-ExternalAgent|MetaInspector|bingbot/i', $ua);
    }

    /** Send push when a news story is published (once per article). */
    public function maybeSendNewsPushNotification($newsId) {
        $newsId = (int) $newsId;
        if ($newsId <= 0) {
            return array('ok' => false, 'skipped' => true, 'reason' => 'invalid_id');
        }
        if ($this->getSiteSetting('news_push_enabled', '0') !== '1') {
            return array('ok' => false, 'skipped' => true, 'reason' => 'disabled');
        }
        if (!$this->isNewsPushConfigured()) {
            return array('ok' => false, 'skipped' => true, 'reason' => 'not_configured');
        }

        $this->ensureNewsPushSentColumn();
        $result = $this->select(NEWS, '*', array('uin' => $newsId));
        if (!$result || $result->rowCount() < 1) {
            return array('ok' => false, 'skipped' => true, 'reason' => 'not_found');
        }
        $row = $result->fetch(PDO::FETCH_ASSOC);
        if ((int) $row['n01draft'] === 1 || (int) $row['scheduled'] === 1) {
            return array('ok' => false, 'skipped' => true, 'reason' => 'not_published');
        }
        if (!empty($row['push_sent_at'])) {
            return array('ok' => false, 'skipped' => true, 'reason' => 'already_sent');
        }

        $title = stripslashes(isset($row['n01title']) ? $row['n01title'] : '');
        $message = '';
        if (!empty($row['shortdesc'])) {
            $message = strip_tags(stripslashes($row['shortdesc']));
        } elseif (!empty($row['meta_description'])) {
            $message = strip_tags($row['meta_description']);
        }
        if (function_exists('mb_strlen') && mb_strlen($message) > 180) {
            $message = mb_substr($message, 0, 177) . '...';
        } elseif (strlen($message) > 180) {
            $message = substr($message, 0, 177) . '...';
        }
        if ($message === '') {
            $message = $title;
        }

        $url = $this->buildNewsPublicUrl($row);
        $imageUrl = '';
        if (!empty($row['n01image'])) {
            $imageUrl = $this->getNewsImagePublicUrl($row['n01image'], 'thumb600');
            if ($imageUrl === '') {
                $imageUrl = (defined('NEWS_IMAGE') ? NEWS_IMAGE : rtrim(SITE_URL, '/') . '/uploads/news/') . $row['n01image'];
            }
        }

        $push = $this->sendOneSignalPush($title, $message, $url, $imageUrl);
        if (!empty($push['ok'])) {
            $this->db->prepare('UPDATE ' . NEWS . ' SET push_sent_at = ? WHERE uin = ?')->execute(array(date('Y-m-d H:i:s'), $newsId));
            return array('ok' => true);
        }

        $err = isset($push['error']) ? (string) $push['error'] : 'Push failed';
        // Bad / missing API key — do not interrupt news-save UI (same quiet skip as Facebook off)
        if ($this->isOneSignalCredentialError($err)) {
            return array('ok' => false, 'skipped' => true, 'reason' => 'bad_credentials', 'error' => $err);
        }
        return array('ok' => false, 'error' => $err);
    }

    /** True when OneSignal rejected the REST key / auth header. */
    public function isOneSignalCredentialError($error) {
        $error = (string) $error;
        if ($error === '') {
            return false;
        }
        return (bool) preg_match('/access denied|authorization|api key|invalid.*key|401|403|not configured/i', $error);
    }

    public function isNewsPushConfigured() {
        $appId = trim((string) $this->getSiteSetting('onesignal_app_id', ''));
        $apiKey = trim((string) $this->getSiteSetting('onesignal_rest_api_key', ''));
        return $appId !== '' && $apiKey !== '';
    }

    /**
     * Ordered news category IDs (by cat01id ASC) for homepage defaults.
     */
    public function getOrderedNewsCategoryIds() {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        $cache = array();
        try {
            $stmt = $this->db->query('SELECT cat01id FROM ' . NEWS_CAT . ' ORDER BY cat01id ASC');
            if ($stmt) {
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $cache[] = (int) $row['cat01id'];
                }
            }
        } catch (Exception $e) {
        }
        return $cache;
    }

    /**
     * Default per-section category config (mirrors legacy offset-based homepage).
     */
    public function getHomepageDefaultSectionConfig($sectionId) {
        $ids = $this->getOrderedNewsCategoryIds();
        $at = function ($i) use ($ids) {
            return isset($ids[$i]) ? (int) $ids[$i] : 0;
        };
        if ($sectionId === 'main_grid') {
            return array(
                'rows' => array($at(0), $at(3), $at(2)),
            );
        }
        if ($sectionId === 'lower_content_zone') {
            return array(
                'large_row' => $at(4),
                'small_boxes' => array($at(5), $at(6)),
            );
        }
        return array();
    }

    /**
     * Merge saved homepage section config with defaults (for frontend + admin).
     */
    public function mergeHomepageSectionConfigForRead($sectionId, array $saved) {
        $defaults = $this->getHomepageDefaultSectionConfig($sectionId);
        if ($sectionId === 'main_grid') {
            $rows = isset($defaults['rows']) ? $defaults['rows'] : array(0, 0, 0);
            if (!empty($saved) && isset($saved['rows']) && is_array($saved['rows'])) {
                for ($i = 0; $i < 3; $i++) {
                    if (array_key_exists($i, $saved['rows'])) {
                        $rows[$i] = (int) $saved['rows'][$i];
                    }
                }
            }
            return array('rows' => $rows);
        }
        if ($sectionId === 'lower_content_zone') {
            $large = isset($defaults['large_row']) ? (int) $defaults['large_row'] : 0;
            $small = isset($defaults['small_boxes']) && is_array($defaults['small_boxes']) ? $defaults['small_boxes'] : array(0, 0);
            if (!empty($saved)) {
                if (array_key_exists('large_row', $saved)) {
                    $large = (int) $saved['large_row'];
                }
                if (isset($saved['small_boxes']) && is_array($saved['small_boxes'])) {
                    for ($i = 0; $i < 2; $i++) {
                        if (array_key_exists($i, $saved['small_boxes'])) {
                            $small[$i] = (int) $saved['small_boxes'][$i];
                        }
                    }
                }
            }
            return array('large_row' => $large, 'small_boxes' => $small);
        }
        return array();
    }

    /** News categories for homepage admin dropdowns (id => label). */
    /** Count published news stories (homepage / feeds). */
    public function countPublishedNews() {
        try {
            $n = $this->db->query('SELECT COUNT(*) FROM ' . NEWS . ' WHERE n01draft = 0 AND scheduled = 0');
            return $n ? (int) $n->fetchColumn() : 0;
        } catch (Exception $e) {
            return 0;
        }
    }

    public function getHomepageNewsCategoriesList() {
        $out = array();
        try {
            $stmt = $this->db->query('SELECT cat01id, cat01category FROM ' . NEWS_CAT . ' ORDER BY cat01category ASC');
            if ($stmt) {
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $out[] = array(
                        'id' => (int) $row['cat01id'],
                        'name' => self::fixNepaliMojibake(stripslashes($row['cat01category'])),
                    );
                }
            }
        } catch (Exception $e) {
        }
        return $out;
    }

    const INTEREST_COOKIE_NAME = 'halchal_interests';

    /** Category IDs from personalized-feed cookie (JSON array or comma list). */
    public function parseInterestCategoryIdsFromCookie() {
        $key = self::INTEREST_COOKIE_NAME;
        if (empty($_COOKIE[$key])) {
            return array();
        }
        $raw = $_COOKIE[$key];
        $try = json_decode(urldecode($raw), true);
        if (is_array($try)) {
            $out = array();
            foreach ($try as $v) {
                $id = (int) $v;
                if ($id > 0) {
                    $out[] = $id;
                }
            }
            return array_values(array_unique($out));
        }
        $try2 = json_decode($raw, true);
        if (is_array($try2)) {
            $out = array();
            foreach ($try2 as $v) {
                $id = (int) $v;
                if ($id > 0) {
                    $out[] = $id;
                }
            }
            return array_values(array_unique($out));
        }
        if (preg_match('/^[0-9,\s]+$/', $raw)) {
            return array_values(array_unique(array_filter(array_map('intval', preg_split('/\s*,\s*/', $raw)))));
        }
        return array();
    }

    /**
     * Personalized feed: recent news from categories the user browsed (interest cookie).
     */
    public function getRecommendedNewsForInterests(array $catIds, $limit = 10) {
        $catIds = array_values(array_unique(array_filter(array_map('intval', $catIds))));
        if (empty($catIds)) {
            return array();
        }
        $limit = max(1, min(30, (int) $limit));
        $perCat = max(1, (int) ceil($limit / count($catIds)));
        $out = array();
        $seen = array();
        foreach ($catIds as $cid) {
            if (count($out) >= $limit) {
                break;
            }
            try {
                $stmt = $this->db->prepare(
                    'SELECT uin, n01title, posted_on, n01type FROM ' . NEWS . ' WHERE n01type = ? AND n01draft = 0 AND scheduled = 0 ORDER BY mytime DESC LIMIT ' . (int) $perCat
                );
                $stmt->execute(array($cid));
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $uin = (int) $row['uin'];
                    if (isset($seen[$uin])) {
                        continue;
                    }
                    $seen[$uin] = 1;
                    $out[] = array(
                        'uin' => $uin,
                        'title' => self::fixNepaliMojibake(stripslashes($row['n01title'])),
                        'posted_on' => $row['posted_on'],
                        'cat_id' => (int) $row['n01type'],
                    );
                    if (count($out) >= $limit) {
                        break 2;
                    }
                }
            } catch (Exception $e) {
            }
        }
        return $out;
    }

    /** Trending by views (recent window). */
    public function getTrendingNewsByViews($limit = 8, $hoursBack = 48) {
        $limit = max(1, min(25, (int) $limit));
        $hoursBack = max(1, min(168, (int) $hoursBack));
        $out = array();
        try {
            $sql = 'SELECT uin, n01title, posted_on, view FROM ' . NEWS . ' WHERE n01draft = 0 AND scheduled = 0 AND mytime >= DATE_SUB(NOW(), INTERVAL ' . $hoursBack . ' HOUR) ORDER BY view DESC, mytime DESC LIMIT ' . $limit;
            $stmt = $this->db->query($sql);
            if ($stmt) {
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $out[] = array(
                        'uin' => (int) $row['uin'],
                        'title' => self::fixNepaliMojibake(stripslashes($row['n01title'])),
                        'posted_on' => $row['posted_on'],
                        'view' => (int) $row['view'],
                    );
                }
            }
        } catch (Exception $e) {
        }
        return $out;
    }

    /** Basic full-text style search on news table. */
    public function searchNewsBasic($query, $limit = 30, $offset = 0) {
        $q = trim((string) $query);
        if ($q === '') {
            return array();
        }
        $limit = max(1, min(50, (int) $limit));
        $offset = max(0, (int) $offset);
        $like = '%' . str_replace(array('%', '_'), array('\\%', '\\_'), $q) . '%';
        $out = array();
        try {
            $sql = 'SELECT uin, n01title, posted_on, n01desc, n01type FROM ' . NEWS . ' WHERE n01draft = 0 AND scheduled = 0 AND (n01title LIKE ? OR n01desc LIKE ? OR keyword LIKE ?) ORDER BY mytime DESC LIMIT ' . $limit . ' OFFSET ' . $offset;
            $stmt = $this->db->prepare($sql);
            $stmt->execute(array($like, $like, $like));
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $snippet = self::fixNepaliMojibake(strip_tags(stripslashes($row['n01desc'])));
                if (function_exists('mb_substr')) {
                    $snippet = mb_substr($snippet, 0, 220) . (mb_strlen($snippet) > 220 ? '…' : '');
                } else {
                    $snippet = substr($snippet, 0, 220) . (strlen($snippet) > 220 ? '…' : '');
                }
                $out[] = array(
                    'uin' => (int) $row['uin'],
                    'title' => self::fixNepaliMojibake(stripslashes($row['n01title'])),
                    'posted_on' => $row['posted_on'],
                    'snippet' => $snippet,
                    'cat_id' => (int) $row['n01type'],
                );
            }
        } catch (Exception $e) {
        }
        return $out;
    }

    /**
     * Build section config array from admin POST fragment.
     */
    public function buildHomepageSectionConfigFromPost($sectionId, $postFragment) {
        if (!is_array($postFragment)) {
            $postFragment = array();
        }
        if ($sectionId === 'main_grid') {
            $rows = isset($postFragment['rows']) && is_array($postFragment['rows']) ? $postFragment['rows'] : array();
            return array(
                'rows' => array(
                    isset($rows[0]) ? (int) $rows[0] : 0,
                    isset($rows[1]) ? (int) $rows[1] : 0,
                    isset($rows[2]) ? (int) $rows[2] : 0,
                ),
            );
        }
        if ($sectionId === 'lower_content_zone') {
            $small = isset($postFragment['small_boxes']) && is_array($postFragment['small_boxes']) ? $postFragment['small_boxes'] : array();
            return array(
                'large_row' => isset($postFragment['large_row']) ? (int) $postFragment['large_row'] : 0,
                'small_boxes' => array(
                    isset($small[0]) ? (int) $small[0] : 0,
                    isset($small[1]) ? (int) $small[1] : 0,
                ),
            );
        }
        return array();
    }

    /**
     * Resolved homepage layout: array of id, visible, config (merged).
     */
    public function getHomepageLayout() {
        $defs = $this->getHomepageLayoutDefinitions();
        $allowed = array();
        $defaultOrder = array();
        foreach ($defs as $d) {
            if (isset($d['id'])) {
                $allowed[$d['id']] = true;
                $defaultOrder[] = $d['id'];
            }
        }
        $json = $this->getSiteSetting('homepage_layout', '');
        $decoded = json_decode($json, true);
        $out = array();
        $seen = array();
        if (is_array($decoded)) {
            foreach ($decoded as $item) {
                if (!is_array($item) || !isset($item['id']) || !isset($allowed[$item['id']])) {
                    continue;
                }
                $id = $item['id'];
                $savedCfg = isset($item['config']) && is_array($item['config']) ? $item['config'] : array();
                $out[] = array(
                    'id' => $id,
                    'visible' => !empty($item['visible']),
                    'config' => $this->mergeHomepageSectionConfigForRead($id, $savedCfg),
                );
                $seen[$id] = true;
            }
        }
        $layout = $this->mergeMissingHomepageSections($out);
        if (!$this->isFinancialManagerFrontendEnabled()) {
            $filtered = array();
            foreach ($layout as $sec) {
                if (!isset($sec['id']) || $sec['id'] !== 'ipo_tracker') {
                    $filtered[] = $sec;
                }
            }
            $layout = $filtered;
        }
        return $layout;
    }

    /**
     * Insert missing homepage sections at their default position without reordering saved layout.
     */
    public function mergeMissingHomepageSections(array $layout) {
        $canonical = array();
        foreach ($this->getHomepageLayoutDefinitions() as $d) {
            if (isset($d['id'])) {
                $canonical[] = $d['id'];
            }
        }
        $present = array();
        foreach ($layout as $sec) {
            if (isset($sec['id'])) {
                $present[$sec['id']] = true;
            }
        }
        foreach ($canonical as $idx => $id) {
            if (isset($present[$id])) {
                continue;
            }
            $insert = array(
                'id' => $id,
                'visible' => true,
                'config' => $this->mergeHomepageSectionConfigForRead($id, array()),
            );
            $pos = count($layout);
            for ($j = $idx - 1; $j >= 0; $j--) {
                $anchor = $canonical[$j];
                for ($k = count($layout) - 1; $k >= 0; $k--) {
                    if (isset($layout[$k]['id']) && $layout[$k]['id'] === $anchor) {
                        $pos = $k + 1;
                        break 2;
                    }
                }
            }
            array_splice($layout, $pos, 0, array($insert));
            $present[$id] = true;
        }
        return $layout;
    }

    /** Map section id => definition row for admin labels. */
    public function getHomepageLayoutDefinitionMap() {
        $map = array();
        foreach ($this->getHomepageLayoutDefinitions() as $d) {
            if (isset($d['id'])) {
                $map[$d['id']] = $d;
            }
        }
        return $map;
    }

    /** Ensure authorization row for User management (id 4) exists. */
    public function ensureAuthorizationUserManagement() {
        $this->ensureTeamPermissionCatalog();
    }

    /**
     * News-site permission modules (authorization.cat01id).
     * Keep 1–4 stable for existing installs; 5–7 are additive.
     */
    public function getTeamPermissionCatalog() {
        return array(
            1 => array('label' => 'News', 'desc' => 'Articles, categories, tags, authors'),
            2 => array('label' => 'Advertisement', 'desc' => 'Homepage & page ads'),
            3 => array('label' => 'Media Library', 'desc' => 'Images & media uploads'),
            4 => array('label' => 'Team', 'desc' => 'Add / edit team members'),
            5 => array('label' => 'E-Paper & RSS', 'desc' => 'E-papers and RSS feeds'),
            6 => array('label' => 'Shorts', 'desc' => 'Homepage shorts / reels'),
            7 => array('label' => 'Financial tools', 'desc' => 'IPO, gold/silver tools'),
        );
    }

    /** Preset permission sets for news-site roles. */
    public function getTeamRolePermissionPresets() {
        return array(
            'super_admin' => 'All',
            'admin' => '1,2,3,4,5,6,7',
            'editor' => '1,3,5',
            'jr_admin' => '1,3',
            'ads' => '2,3',
            'media' => '3',
        );
    }

    /** Create/refresh authorization catalog + p02prof_cat.permissions column. */
    public function ensureTeamPermissionCatalog() {
        $catalog = $this->getTeamPermissionCatalog();
        try {
            $this->db->exec("CREATE TABLE IF NOT EXISTS authorization (
                cat01id INT PRIMARY KEY,
                cat01category VARCHAR(255) NOT NULL DEFAULT ''
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } catch (Exception $e) {}
        foreach ($catalog as $id => $meta) {
            try {
                $stmt = $this->db->prepare('INSERT INTO authorization (cat01id, cat01category) VALUES (?, ?)
                    ON DUPLICATE KEY UPDATE cat01category = VALUES(cat01category)');
                $stmt->execute(array((int) $id, $meta['label']));
            } catch (Exception $e) {}
        }
        $this->ensureProfCatSchema();
        $this->seedDefaultTeamRoles();
    }

    public function ensureProfCatSchema() {
        try {
            $this->db->exec("CREATE TABLE IF NOT EXISTS p02prof_cat (
                cat01id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                cat01category VARCHAR(255) NOT NULL DEFAULT '',
                role_type VARCHAR(20) NOT NULL DEFAULT 'jr_admin',
                permissions VARCHAR(100) NOT NULL DEFAULT '1',
                PRIMARY KEY (cat01id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } catch (Exception $e) {}
        try {
            $cols = $this->db->query('SHOW COLUMNS FROM p02prof_cat');
            $have = array();
            if ($cols) {
                while ($c = $cols->fetch(PDO::FETCH_ASSOC)) {
                    $have[$c['Field']] = true;
                }
            }
            if (!isset($have['role_type'])) {
                $this->db->exec("ALTER TABLE p02prof_cat ADD COLUMN role_type VARCHAR(20) NOT NULL DEFAULT 'jr_admin'");
            }
            if (!isset($have['permissions'])) {
                $this->db->exec("ALTER TABLE p02prof_cat ADD COLUMN permissions VARCHAR(100) NOT NULL DEFAULT '1'");
            }
        } catch (Exception $e) {}
    }

    /** Seed Editor / Reporter roles if table is empty. */
    public function seedDefaultTeamRoles() {
        try {
            $n = (int) $this->db->query('SELECT COUNT(*) FROM p02prof_cat')->fetchColumn();
            if ($n > 0) {
                return;
            }
            $ins = $this->db->prepare('INSERT INTO p02prof_cat (cat01category, role_type, permissions) VALUES (?, ?, ?)');
            $ins->execute(array('सम्पादक', 'admin', '1,2,3,4,5,6,7'));
            $ins->execute(array('रिपोर्टर', 'jr_admin', '1,3'));
        } catch (Exception $e) {}
    }

    /** Normalize permission string to sorted unique IDs or All. */
    public function normalizePermissionString($raw) {
        $raw = trim((string) $raw);
        if ($raw === '' ) {
            return '1';
        }
        if (strtoupper($raw) === 'ALL') {
            return 'All';
        }
        $ids = array();
        foreach (preg_split('/\s*,\s*/', $raw) as $p) {
            $id = (int) $p;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        if (empty($ids)) {
            return '1';
        }
        sort($ids, SORT_NUMERIC);
        return implode(',', $ids);
    }

    /** Permissions stored on a team role (p02prof_cat). */
    public function getProfCatPermissions($cat_id) {
        $this->ensureProfCatSchema();
        $cat_id = (int) $cat_id;
        if ($cat_id <= 0) {
            return '1';
        }
        try {
            $row = $this->getDataByField('p02prof_cat', 'cat01id', $cat_id);
            if (!is_array($row)) {
                return '1';
            }
            $rt = isset($row['role_type']) ? $row['role_type'] : 'jr_admin';
            if ($rt === 'super_admin') {
                return 'All';
            }
            if (!empty($row['permissions'])) {
                return $this->normalizePermissionString($row['permissions']);
            }
            $presets = $this->getTeamRolePermissionPresets();
            if ($rt === 'admin') {
                return $presets['admin'];
            }
            return $presets['jr_admin'];
        } catch (Exception $e) {
            return '1';
        }
    }

    /** Human labels for a permission string. */
    public function formatPermissionLabels($permString) {
        $permString = $this->normalizePermissionString($permString);
        if ($permString === 'All') {
            return array('Full access (Super Admin)');
        }
        $catalog = $this->getTeamPermissionCatalog();
        $out = array();
        foreach (explode(',', $permString) as $id) {
            $id = (int) $id;
            if (isset($catalog[$id])) {
                $out[] = $catalog[$id]['label'];
            }
        }
        return $out;
    }

    /** Push role permissions onto all users assigned that role (except locked Super Admin auth=All). */
    public function syncUsersAuthFromRole($role_id) {
        $role_id = (int) $role_id;
        if ($role_id <= 0) {
            return 0;
        }
        $perm = $this->getProfCatPermissions($role_id);
        try {
            $stmt = $this->db->prepare("UPDATE u01user SET auth = ? WHERE role = ? AND (auth IS NULL OR auth <> 'All')");
            $stmt->execute(array($perm, $role_id));
            return $stmt->rowCount();
        } catch (Exception $e) {
            return 0;
        }
    }

    /** Get role_type (super_admin, admin, jr_admin) for a p02prof_cat id. */
    public function getProfCatRoleType($cat_id) {
        if ((int) $cat_id <= 0) return 'jr_admin';
        try {
            $row = $this->getDataByField('p02prof_cat', 'cat01id', (int) $cat_id);
            return isset($row['role_type']) && in_array($row['role_type'], array('super_admin', 'admin', 'jr_admin'), true) ? $row['role_type'] : 'jr_admin';
        } catch (Exception $e) {
            return 'jr_admin';
        }
    }

    /** Ensure table for per-news reactions exists */
    private function ensureNewsReactionsTable() {
        try {
            $this->db->exec("CREATE TABLE IF NOT EXISTS news_reactions (
                news_id INT UNSIGNED NOT NULL,
                feel_good INT UNSIGNED NOT NULL DEFAULT 0,
                feel_bad INT UNSIGNED NOT NULL DEFAULT 0,
                feel_neutral INT UNSIGNED NOT NULL DEFAULT 0,
                feel_angry INT UNSIGNED NOT NULL DEFAULT 0,
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (news_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } catch (Exception $e) {
            // fail silently; feature will just not work
        }
    }

    /**
     * Get reaction counts for a news article.
     * Returns array with keys good, bad, neutral, angry, total.
     */
    public function getNewsReactions($newsId) {
        $this->ensureNewsReactionsTable();
        $newsId = (int) $newsId;
        if ($newsId <= 0) {
            return array('good' => 0, 'bad' => 0, 'neutral' => 0, 'angry' => 0, 'total' => 0);
        }
        try {
            $stmt = $this->db->prepare("SELECT feel_good, feel_bad, feel_neutral, feel_angry FROM news_reactions WHERE news_id = ?");
            $stmt->execute(array($newsId));
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                return array('good' => 0, 'bad' => 0, 'neutral' => 0, 'angry' => 0, 'total' => 0);
            }
            $good = (int) $row['feel_good'];
            $bad = (int) $row['feel_bad'];
            $neutral = (int) $row['feel_neutral'];
            $angry = (int) $row['feel_angry'];
            $total = $good + $bad + $neutral + $angry;
            return array(
                'good' => $good,
                'bad' => $bad,
                'neutral' => $neutral,
                'angry' => $angry,
                'total' => $total
            );
        } catch (Exception $e) {
            return array('good' => 0, 'bad' => 0, 'neutral' => 0, 'angry' => 0, 'total' => 0);
        }
    }

    /**
     * Increment a reaction for a news article.
     * $type one of: good, bad, neutral, angry.
     * Returns updated counts array like getNewsReactions().
     */
    public function addNewsReaction($newsId, $type) {
        $this->ensureNewsReactionsTable();
        $newsId = (int) $newsId;
        if ($newsId <= 0) {
            return array('good' => 0, 'bad' => 0, 'neutral' => 0, 'angry' => 0, 'total' => 0);
        }
        $type = (string) $type;
        $map = array(
            'good' => 'feel_good',
            'bad' => 'feel_bad',
            'neutral' => 'feel_neutral',
            'angry' => 'feel_angry'
        );
        if (!isset($map[$type])) {
            $type = 'good';
        }
        $field = $map[$type];
        $values = array(
            'feel_good' => ($field === 'feel_good') ? 1 : 0,
            'feel_bad' => ($field === 'feel_bad') ? 1 : 0,
            'feel_neutral' => ($field === 'feel_neutral') ? 1 : 0,
            'feel_angry' => ($field === 'feel_angry') ? 1 : 0
        );
        try {
            $sql = "INSERT INTO news_reactions (news_id, feel_good, feel_bad, feel_neutral, feel_angry)
                    VALUES (:id, :g, :b, :n, :a)
                    ON DUPLICATE KEY UPDATE
                        $field = $field + VALUES($field)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute(array(
                ':id' => $newsId,
                ':g' => $values['feel_good'],
                ':b' => $values['feel_bad'],
                ':n' => $values['feel_neutral'],
                ':a' => $values['feel_angry']
            ));
        } catch (Exception $e) {
            // ignore; we'll just return current counts
        }
        return $this->getNewsReactions($newsId);
    }

    /** Ensure news_share_count table and return share count for a news */
    public function getNewsShareCount($newsId) {
        $newsId = (int) $newsId;
        if ($newsId <= 0) return 0;
        try {
            $this->db->exec("CREATE TABLE IF NOT EXISTS news_share_count (news_id INT UNSIGNED NOT NULL PRIMARY KEY, share_count INT UNSIGNED NOT NULL DEFAULT 0) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $stmt = $this->db->prepare("SELECT share_count FROM news_share_count WHERE news_id = ?");
            $stmt->execute(array($newsId));
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ? (int) $row['share_count'] : 0;
        } catch (Exception $e) {
            return 0;
        }
    }

    /** Increment share count for a news (when user clicks share/copy) and return new count */
    public function incrementNewsShareCount($newsId) {
        $newsId = (int) $newsId;
        if ($newsId <= 0) return 0;
        try {
            $this->db->exec("CREATE TABLE IF NOT EXISTS news_share_count (news_id INT UNSIGNED NOT NULL PRIMARY KEY, share_count INT UNSIGNED NOT NULL DEFAULT 0) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $stmt = $this->db->prepare("INSERT INTO news_share_count (news_id, share_count) VALUES (?, 1) ON DUPLICATE KEY UPDATE share_count = share_count + 1");
            $stmt->execute(array($newsId));
            return $this->getNewsShareCount($newsId);
        } catch (Exception $e) {
            return $this->getNewsShareCount($newsId);
        }
    }

    /** Ensure news_feedback table exists */
    private function ensureFeedbackTable() {
        try {
            $this->db->exec("CREATE TABLE IF NOT EXISTS news_feedback (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                news_id INT UNSIGNED NOT NULL,
                parent_id INT UNSIGNED NOT NULL DEFAULT 0,
                author_name VARCHAR(255) NOT NULL DEFAULT '',
                author_email VARCHAR(255) NOT NULL DEFAULT '',
                body TEXT NOT NULL,
                status TINYINT NOT NULL DEFAULT 1,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                KEY idx_news_id (news_id),
                KEY idx_parent_id (parent_id),
                KEY idx_status (status),
                KEY idx_news_status (news_id, status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } catch (Exception $e) {}
    }

    /** Get banned words for feedback (from site settings) as array of lowercase strings */
    public function getFeedbackBannedWords() {
        $raw = $this->getSiteSetting('feedback_banned_words', '');
        $raw = preg_replace('/[,;\s]+/', "\n", $raw);
        $words = array_filter(array_map('trim', explode("\n", $raw)));
        return array_map('strtolower', $words);
    }

    /**
     * Banned characters for feedback — comma-separated in admin (e.g. "<,>,{,}").
     * Must not split the whole string per-character or spaces/commas in the setting get banned.
     */
    public function getFeedbackBannedChars() {
        $raw = trim($this->getSiteSetting('feedback_banned_chars', ''));
        if ($raw === '') {
            return array();
        }
        $tokens = preg_split('/\s*,\s*/u', $raw, -1, PREG_SPLIT_NO_EMPTY);
        $chars = array();
        foreach ($tokens as $token) {
            $token = trim($token);
            if ($token === '\\\\') {
                $chars[] = '\\';
            } elseif ($token !== '') {
                $chars[] = $token;
            }
        }
        return array_values(array_unique($chars));
    }

    /** Get approved feedback for a news post, with replies nested under parent_id */
    public function getFeedbackForNews($news_id) {
        $this->ensureFeedbackTable();
        $news_id = (int) $news_id;
        if ($news_id <= 0) return array();
        try {
            $stmt = $this->db->prepare("SELECT id, news_id, parent_id, author_name, author_email, body, status, created_at FROM news_feedback WHERE news_id = ? AND status = 1 ORDER BY created_at ASC");
            $stmt->execute(array($news_id));
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $by_id = array();
            foreach ($rows as $r) {
                $r['replies'] = array();
                $by_id[$r['id']] = $r;
            }
            foreach ($by_id as $id => $r) {
                if ((int) $r['parent_id'] !== 0 && isset($by_id[$r['parent_id']])) {
                    $by_id[$r['parent_id']]['replies'][] = $by_id[$id];
                }
            }
            $top = array();
            foreach ($by_id as $id => $r) {
                if ((int) $r['parent_id'] === 0) {
                    $top[] = $by_id[$id];
                }
            }
            usort($top, function ($a, $b) { return strcmp($a['created_at'], $b['created_at']); });
            return $top;
        } catch (Exception $e) {
            return array();
        }
    }

    /**
     * Add feedback. Returns array: ['ok' => true, 'id' => id] or ['ok' => false, 'msg' => 'error message'].
     * Validates max length and banned words (case-insensitive).
     */
    public function addFeedback($news_id, $parent_id, $author_name, $author_email, $body) {
        $this->ensureFeedbackTable();
        $news_id = (int) $news_id;
        $parent_id = (int) $parent_id;
        $author_name = trim((string) $author_name);
        $author_email = trim((string) $author_email);
        $body = trim((string) $body);
        $max_len = (int) $this->getSiteSetting('feedback_max_length', '500');
        if ($max_len <= 0) $max_len = 500;
        if (strlen($body) > $max_len) {
            return array('ok' => false, 'msg' => 'Feedback is too long. Maximum ' . $max_len . ' characters allowed.');
        }
        if ($body === '') {
            return array('ok' => false, 'msg' => 'Please enter your feedback.');
        }
        $min_len = (int) $this->getSiteSetting('feedback_min_length', '0');
        if ($min_len > 0 && strlen($body) < $min_len) {
            return array('ok' => false, 'msg' => 'Feedback is too short. At least ' . $min_len . ' characters required.');
        }
        if ($author_name === '') {
            return array('ok' => false, 'msg' => 'Please enter your name.');
        }
        if ($this->getSiteSetting('feedback_require_email', '1') === '1' && $author_email === '') {
            return array('ok' => false, 'msg' => 'Please enter your email.');
        }
        if ($this->getSiteSetting('feedback_disallow_urls', '0') === '1') {
            if (preg_match('/https?:\/\/|www\.\w|\.(com|org|net|np|in)\b|\b[\w.-]+\.(com|org|net|np|in)\b/i', $body)) {
                return array('ok' => false, 'msg' => 'Links or URLs are not allowed in feedback.');
            }
        }
        foreach ($this->getFeedbackBannedChars() as $c) {
            if (mb_strpos($body, $c) !== false) {
                return array('ok' => false, 'msg' => 'Your feedback contains characters that are not allowed.');
            }
        }
        $banned = $this->getFeedbackBannedWords();
        $body_lower = mb_strtolower($body, 'UTF-8');
        foreach ($banned as $word) {
            if ($word !== '' && mb_strpos($body_lower, $word) !== false) {
                return array('ok' => false, 'msg' => 'Your feedback contains text that is not allowed.');
            }
        }
        try {
            $stmt = $this->db->prepare("INSERT INTO news_feedback (news_id, parent_id, author_name, author_email, body, status) VALUES (?, ?, ?, ?, ?, 1)");
            $stmt->execute(array($news_id, $parent_id, $author_name, $author_email, $body));
            return array('ok' => true, 'id' => (int) $this->db->lastInsertId());
        } catch (Exception $e) {
            return array('ok' => false, 'msg' => 'Could not save feedback. Please try again.');
        }
    }

    /** Admin: get all feedback (optional filter by status). status: null = all, 1 approved, 0 pending, -1 removed */
    public function getFeedbackAll($status = null, $limit = 200) {
        $this->ensureFeedbackTable();
        try {
            if ($status === null) {
                $stmt = $this->db->query("SELECT f.id, f.news_id, f.parent_id, f.author_name, f.author_email, f.body, f.status, f.created_at, n.n01title as news_title FROM news_feedback f LEFT JOIN " . NEWS . " n ON n.uin = f.news_id ORDER BY f.id DESC LIMIT " . (int) $limit);
            } else {
                $stmt = $this->db->prepare("SELECT f.id, f.news_id, f.parent_id, f.author_name, f.author_email, f.body, f.status, f.created_at, n.n01title as news_title FROM news_feedback f LEFT JOIN " . NEWS . " n ON n.uin = f.news_id WHERE f.status = ? ORDER BY f.id DESC LIMIT " . (int) $limit);
                $stmt->execute(array((int) $status));
            }
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return array();
        }
    }

    /** Admin: set feedback status (1 approved, 0 pending, -1 removed) */
    public function setFeedbackStatus($id, $status) {
        $this->ensureFeedbackTable();
        $id = (int) $id;
        $status = (int) $status;
        if ($id <= 0) return false;
        try {
            $stmt = $this->db->prepare("UPDATE news_feedback SET status = ? WHERE id = ?");
            $stmt->execute(array($status, $id));
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    function getUser($id) {
        $result = $this->select("u01user", '*', array("uin" => $id));
        return $result->fetch(PDO::FETCH_ASSOC);
    }

    /* start news */

    function getALLNewsByType($type) {
        $result = $this->select(NEWS, '*', array("n01type" => $type, "scheduled" => 0, "n01draft" => 0, "app_pub" => 0), array("mytime" => "desc"), array(0, 4));
        return $result;
    }

    public function getImageSize($id) {
        $result = $this->select("n02news_cat", "*", array("cat01id" => $id));
        return $result->fetch(PDO::FETCH_ASSOC);
    }

    
    
    public function getNewsCat($id) {
        $result = $this->select(NEWS_CAT, '*', array("cat01id" => $id));
        return $result->fetch();
    }

    /** E-Paper: get all categories (for nav: use show_in_nav=1, status=1) */
    public function getEpaperCategories($navOnly = false) {
        $cond = $navOnly ? array('status' => 1, 'show_in_nav' => 1) : null;
        $result = $this->select(E_PAPER_CAT, '*', $cond, array('sort_order' => 'ASC', 'id' => 'ASC'));
        return $result ? $result->fetchAll(PDO::FETCH_ASSOC) : array();
    }

    /** E-Paper: get list by category (published only if $published true) */
    public function getEpapersByCategory($categoryId, $publishedOnly = true, $limit = null) {
        $cond = array('category_id' => (int) $categoryId);
        if ($publishedOnly) $cond['status'] = 1;
        $order = array('created_at' => 'DESC');
        $limitArr = $limit !== null ? array(0, (int) $limit) : null;
        $result = $this->select(E_PAPER, '*', $cond, $order, $limitArr);
        return $result ? $result->fetchAll(PDO::FETCH_ASSOC) : array();
    }

    /** E-Paper: get one by id */
    public function getEpaperById($id) {
        return $this->getDataByField(E_PAPER, 'id', (int) $id);
    }

    /** E-Paper: increment share count */
    public function incrementEpaperShareCount($id) {
        try {
            $this->db->exec("UPDATE " . E_PAPER . " SET share_count = share_count + 1 WHERE id = " . (int) $id);
        } catch (Exception $e) {}
    }

    // ------------------------- RSS helpers -------------------------
    /** Get all RSS feeds (optionally active only) */
    public function getRssFeeds($activeOnly = false) {
        $cond = array();
        if ($activeOnly) $cond['status'] = 1;
        $result = $this->select(RSS_FEEDS, '*', $cond, array('sort_order' => 'ASC', 'id' => 'ASC'));
        return $result ? $result->fetchAll(PDO::FETCH_ASSOC) : array();
    }

    /** Get one RSS feed by id */
    public function getRssFeedById($id) {
        return $this->getDataByField(RSS_FEEDS, 'id', (int) $id);
    }

    /** Get active RSS feeds that are due for fetch (last_fetched_at is null or older than $intervalMinutes) */
    public function getRssFeedsDue($intervalMinutes) {
        $intervalMinutes = (int) $intervalMinutes;
        if ($intervalMinutes < 1) $intervalMinutes = 15;
        try {
            $sql = "SELECT * FROM " . RSS_FEEDS . " WHERE status = 1 AND (last_fetched_at IS NULL OR last_fetched_at < DATE_SUB(NOW(), INTERVAL " . $intervalMinutes . " MINUTE)) ORDER BY sort_order ASC, id ASC";
            $stmt = $this->db->query($sql);
            return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : array();
        } catch (Exception $e) {
            return array();
        }
    }

    /** Get RSS feed items; $feedId null = all feeds; $limit default 50 */
    public function getRssFeedItems($feedId = null, $limit = 50) {
        $tbl = RSS_FEED_ITEMS;
        $where = '';
        $params = array();
        if ($feedId !== null && $feedId > 0) {
            $where = ' WHERE feed_id = ' . (int) $feedId;
        }
        $sql = "SELECT i.*, f.title AS feed_title FROM $tbl i LEFT JOIN " . RSS_FEEDS . " f ON f.id = i.feed_id $where ORDER BY i.pub_date DESC, i.created_at DESC LIMIT " . (int) $limit;
        $stmt = $this->db->query($sql);
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : array();
    }

    /** Get RSS feed items from all feeds with offset/limit and total count. Returns array('items'=>..., 'total'=>int). */
    public function getRssFeedItemsPaginated($offset = 0, $limit = 10, $feedId = null) {
        $out = array('items' => array(), 'total' => 0);
        try {
            $tbl = RSS_FEED_ITEMS;
            $where = '';
            if ($feedId !== null && (int) $feedId > 0) {
                $where = ' WHERE i.feed_id = ' . (int) $feedId;
            }
            $countStmt = $this->db->query("SELECT COUNT(*) FROM " . $tbl . " i" . $where);
            if ($countStmt) {
                $out['total'] = (int) $countStmt->fetchColumn();
            }
            $sql = "SELECT i.id, i.feed_id, i.title, i.link, i.description, i.pub_date, i.created_at, f.title AS feed_title
                FROM " . $tbl . " i
                LEFT JOIN " . RSS_FEEDS . " f ON f.id = i.feed_id"
                . $where . "
                ORDER BY i.pub_date DESC, i.created_at DESC
                LIMIT " . (int) $offset . ", " . (int) $limit;
            $stmt = $this->db->query($sql);
            if ($stmt) {
                $out['items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
        } catch (Exception $e) {
            // table may not exist
        }
        return $out;
    }

    /** RSS hub stats for public page. */
    public function getRssHubStats() {
        $stats = array('total_items' => 0, 'feed_count' => 0, 'last_updated' => '');
        try {
            $stats['total_items'] = (int) $this->db->query("SELECT COUNT(*) FROM " . RSS_FEED_ITEMS)->fetchColumn();
            $stats['feed_count'] = (int) $this->db->query("SELECT COUNT(*) FROM " . RSS_FEEDS . " WHERE status = 1")->fetchColumn();
            $last = $this->db->query("SELECT MAX(COALESCE(pub_date, created_at)) FROM " . RSS_FEED_ITEMS)->fetchColumn();
            $stats['last_updated'] = $last ? (string) $last : '';
        } catch (Exception $e) {
        }
        return $stats;
    }

    /** Defer RSS auto-fetch after page response (non-blocking). */
    public function deferRssAutoFetch() {
        if ($this->getSiteSetting('rss_auto_fetch_enabled', '0') !== '1') {
            return;
        }
        $interval = (int) $this->getSiteSetting('rss_fetch_interval_minutes', '30');
        if ($interval < 1) {
            $interval = 30;
        }
        $feeds = $this->getRssFeedsDue($interval);
        if (empty($feeds)) {
            return;
        }
        $self = $this;
        register_shutdown_function(function () use ($self, $feeds) {
            $self->runFeatureSyncInLock(function () use ($self, $feeds) {
                $self->sendHttpResponseEarly();
                foreach ($feeds as $f) {
                    $self->fetchAndStoreRssFeed($f['id']);
                }
            });
        });
    }

    /** Update last_fetched_at for a feed */
    public function updateRssFeedLastFetched($feedId) {
        if ($feedId < 1) return;
        try {
            $this->db->exec("UPDATE " . RSS_FEEDS . " SET last_fetched_at = NOW() WHERE id = " . (int) $feedId);
        } catch (Exception $e) {}
    }

    /** Fetch external feed by URL and return parsed items (array of title, link, description, pub_date, ext_id) */
    public function fetchAndParseRssFeed($feedUrl) {
        $items = array();
        $feedUrl = trim($feedUrl);
        if ($feedUrl === '') return $items;
        $ctx = stream_context_create(array('http' => array('timeout' => 15, 'user_agent' => 'HalchalRSS/1.0')));
        $raw = @file_get_contents($feedUrl, false, $ctx);
        if ($raw === false || $raw === '') return $items;
        libxml_use_internal_errors(true);
        $xml = @simplexml_load_string($raw);
        if ($xml === false) return $items;
        $ns = $xml->getNamespaces(true);
        $channel = isset($xml->channel) ? $xml->channel : $xml;
        $itemTag = 'item';
        if (count($channel->item)) {
            $itemTag = 'item';
        } elseif (count($channel->entry)) {
            $itemTag = 'entry';
        }
        foreach ($channel->$itemTag as $entry) {
            $title = trim((string) $entry->title);
            $link = trim((string) $entry->link);
            if (isset($entry->link['href'])) $link = trim((string) $entry->link['href']);
            $desc = trim((string) $entry->description);
            if (trim((string) $entry->summary) !== '') $desc = trim((string) $entry->summary);
            if (!empty($ns['content'])) {
                $contentNode = $entry->children($ns['content']);
                if (isset($contentNode->encoded)) $desc = trim((string) $contentNode->encoded);
            }
            $pubDate = null;
            if (!empty($entry->pubDate)) $pubDate = date('Y-m-d H:i:s', strtotime((string) $entry->pubDate));
            if (!empty($entry->published)) $pubDate = date('Y-m-d H:i:s', strtotime((string) $entry->published));
            $extId = $link ?: $title;
            if (!empty($entry->guid)) $extId = trim((string) $entry->guid);
            $items[] = array('title' => $title, 'link' => $link, 'description' => $desc, 'pub_date' => $pubDate, 'ext_id' => $extId);
        }
        return $items;
    }

    /** Fetch one feed by id and store items into r02rss_feed_items; avoid duplicates by ext_id */
    public function fetchAndStoreRssFeed($feedId) {
        $feed = $this->getRssFeedById($feedId);
        if (!$feed || empty($feed['feed_url'])) return array('stored' => 0, 'errors' => array());
        $items = $this->fetchAndParseRssFeed($feed['feed_url']);
        $stored = 0;
        foreach ($items as $it) {
            if ($it['ext_id'] === '') $it['ext_id'] = md5($feedId . '|' . $it['link'] . '|' . $it['title']);
            $stmt = $this->db->prepare("SELECT 1 FROM " . RSS_FEED_ITEMS . " WHERE feed_id = ? AND ext_id = ? LIMIT 1");
            $stmt->execute(array((int) $feedId, $it['ext_id']));
            if ($stmt->fetch()) continue;
            $this->tbl = RSS_FEED_ITEMS;
            $this->val = array(
                'feed_id' => (int) $feedId,
                'ext_id' => $it['ext_id'],
                'title' => $it['title'],
                'link' => $it['link'],
                'description' => $it['description'],
                'pub_date' => $it['pub_date']
            );
            $this->insert();
            $stored++;
        }
        $this->updateRssFeedLastFetched($feedId);
        return array('stored' => $stored, 'total' => count($items));
    }

    /**
     * Delete featured image file + all thumb variants under uploads/news/images/.
     */
    public function deleteNewsFeaturedImageFiles($filename) {
        $filename = basename(trim((string) $filename));
        if ($filename === '' || $filename === '.' || $filename === '..' || !defined('APP_ROOT')) {
            return 0;
        }
        $root = APP_ROOT . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'news' . DIRECTORY_SEPARATOR . 'images';
        if (!is_dir($root)) {
            return 0;
        }
        $deleted = 0;
        $dirs = array($root);
        $scan = @scandir($root);
        if (is_array($scan)) {
            foreach ($scan as $entry) {
                if ($entry === '.' || $entry === '..') {
                    continue;
                }
                $full = $root . DIRECTORY_SEPARATOR . $entry;
                if (is_dir($full) && (strpos($entry, 'thumb') === 0 || $entry === 'images')) {
                    $dirs[] = $full;
                }
            }
        }
        foreach ($dirs as $dir) {
            $path = $dir . DIRECTORY_SEPARATOR . $filename;
            if (is_file($path) && @unlink($path)) {
                $deleted++;
            }
        }
        return $deleted;
    }

    /**
     * Collect local upload paths referenced in HTML (src/href under /uploads/).
     * @return string[] Absolute filesystem paths
     */
    public function extractLocalUploadPathsFromHtml($html) {
        $html = (string) $html;
        if ($html === '' || !defined('APP_ROOT')) {
            return array();
        }
        $paths = array();
        if (!preg_match_all('#(?:src|href)=["\']([^"\']+)["\']#i', $html, $matches)) {
            return array();
        }
        $uploadsRoot = realpath(APP_ROOT . DIRECTORY_SEPARATOR . 'uploads');
        if ($uploadsRoot === false) {
            return array();
        }
        foreach ($matches[1] as $url) {
            $url = html_entity_decode(trim($url), ENT_QUOTES, 'UTF-8');
            if ($url === '' || strpos($url, 'data:') === 0) {
                continue;
            }
            $rel = '';
            if (preg_match('#(?:^|/)uploads/(.+)$#i', $url, $m)) {
                $rel = $m[1];
            } else {
                continue;
            }
            $rel = str_replace(array('\\', '..'), array('/', ''), $rel);
            $rel = ltrim($rel, '/');
            if ($rel === '') {
                continue;
            }
            $abs = APP_ROOT . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
            $real = realpath($abs);
            if ($real === false || !is_file($real)) {
                continue;
            }
            // Stay inside uploads/
            if (strpos($real, $uploadsRoot) !== 0) {
                continue;
            }
            $paths[$real] = $real;
        }
        return array_values($paths);
    }

    /**
     * True if another news row still references this upload (filename or path snippet).
     */
    public function newsMediaFileStillReferenced($absPath, $exceptNewsId) {
        $exceptNewsId = (int) $exceptNewsId;
        $base = basename($absPath);
        if ($base === '') {
            return true;
        }
        try {
            $like = '%' . $base . '%';
            $sql = 'SELECT uin FROM ' . NEWS . ' WHERE uin <> ? AND (
                n01image = ?
                OR n01desc LIKE ?
                OR shortdesc LIKE ?
            ) LIMIT 1';
            $stmt = $this->db->prepare($sql);
            $stmt->execute(array($exceptNewsId, $base, $like, $like));
            return (bool) $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return true;
        }
    }

    /**
     * Delete news row and remove featured image + unused body media files.
     * @return array{ok:bool,deleted_files:int,message:string}
     */
    public function deleteNewsAndMedia($newsId) {
        $newsId = (int) $newsId;
        if ($newsId <= 0) {
            return array('ok' => false, 'deleted_files' => 0, 'message' => 'Invalid news id.');
        }
        $row = $this->getDataByField(NEWS, 'uin', $newsId);
        if (!$row || !is_array($row)) {
            return array('ok' => false, 'deleted_files' => 0, 'message' => 'News not found.');
        }

        $deletedFiles = 0;
        $featured = isset($row['n01image']) ? trim((string) $row['n01image']) : '';
        if ($featured !== '') {
            $deletedFiles += $this->deleteNewsFeaturedImageFiles($featured);
        }

        $html = '';
        if (!empty($row['n01desc'])) {
            $html .= ' ' . $row['n01desc'];
        }
        if (!empty($row['shortdesc'])) {
            $html .= ' ' . $row['shortdesc'];
        }
        foreach ($this->extractLocalUploadPathsFromHtml($html) as $path) {
            // Never delete shared assets still used by other articles
            if ($this->newsMediaFileStillReferenced($path, $newsId)) {
                continue;
            }
            // Also remove matching thumb variants if this was under news/images
            $base = basename($path);
            $norm = str_replace('\\', '/', $path);
            if (strpos($norm, '/uploads/news/images/') !== false) {
                $deletedFiles += $this->deleteNewsFeaturedImageFiles($base);
            } elseif (is_file($path) && @unlink($path)) {
                $deletedFiles++;
            }
        }

        // Legacy og-share cache files for this id (if any)
        if (defined('APP_ROOT')) {
            foreach (array('og-share', 'og-share-v2') as $ogDir) {
                $dir = APP_ROOT . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'news' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . $ogDir;
                if (!is_dir($dir)) {
                    $dir = APP_ROOT . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $ogDir;
                }
                if (!is_dir($dir)) {
                    continue;
                }
                foreach (array($newsId . '.jpg', $newsId . '.jpeg', $newsId . '.png', $newsId . '.webp') as $ogFile) {
                    $p = $dir . DIRECTORY_SEPARATOR . $ogFile;
                    if (is_file($p) && @unlink($p)) {
                        $deletedFiles++;
                    }
                }
            }
        }

        try {
            if (method_exists($this, 'deleteAllLiveNewsUpdates')) {
                $this->deleteAllLiveNewsUpdates($newsId);
            }
        } catch (Exception $e) {
            // ignore
        }

        $this->tbl = NEWS;
        $this->cond = array('uin' => $newsId);
        $this->delete();

        return array('ok' => true, 'deleted_files' => $deletedFiles, 'message' => 'News deleted.');
    }

    /**
     * Public URL for a news image file with fallbacks (thumb350 → thumbs → full).
     * $variant: thumb350, thumb409, thumbs, or full.
     */
    public function getNewsImagePublicUrl($filename, $variant = 'thumb350') {
        $filename = trim((string) $filename);
        if ($filename === '' || preg_match('#\.\.#', $filename)) {
            return '';
        }
        $baseUrl = defined('NEWS_IMAGE') ? NEWS_IMAGE : '';
        $root = defined('APP_ROOT')
            ? APP_ROOT . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'news' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR
            : '';
        if ($variant === 'full') {
            $order = array('');
        } elseif ($variant === 'thumb409') {
            $order = array('thumb409/', 'thumb600/', 'thumb350/', 'thumbs/', '');
        } elseif ($variant === 'thumb600') {
            $order = array('thumb600/', 'thumb409/', 'thumb350/', 'thumbs/', '');
        } elseif ($variant === 'thumbs') {
            $order = array('thumbs/', 'thumb350/', 'thumb600/', '');
        } else {
            $order = array('thumb350/', 'thumb600/', 'thumbs/', '');
        }
        foreach ($order as $sub) {
            if ($root !== '' && is_file($root . $sub . $filename)) {
                return $baseUrl . $sub . $filename;
            }
        }
        if ($root !== '') {
            $local = $this->resolveNewsImageLocalPath($filename, $root);
            if ($local !== '') {
                $rel = str_replace('\\', '/', substr($local, strlen($root)));
                return $baseUrl . $rel;
            }
        }
        return '';
    }

    /**
     * Create thumb350 / thumb409 / thumbs variants from the main news image file.
     */
    public function ensureNewsThumbVariantsForFile($filename) {
        $filename = trim((string) $filename);
        if ($filename === '' || !defined('APP_ROOT')) {
            return false;
        }
        $dir = APP_ROOT . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'news' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR;
        $path = $dir . $filename;
        if (!is_file($path)) {
            return false;
        }
        $info = @getimagesize($path);
        if (!$info || !isset($info[2]) || !in_array($info[2], array(IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF), true)) {
            return false;
        }
        $extMap = array(IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif');
        $ext = $extMap[$info[2]];
        $createFunc = 'imagecreatefrom' . ($ext === 'jpg' ? 'jpeg' : $ext);
        if (!function_exists($createFunc)) {
            return false;
        }
        $src = @$createFunc($path);
        if ($src === false) {
            return false;
        }
        $w = (int) $info[0];
        $h = (int) $info[1];
        if ($w < 1 || $h < 1) {
            @imagedestroy($src);
            return false;
        }
        $variants = array(
            'thumb600' => 600,
            'thumbs' => 400,
            'thumb350' => 350,
            'thumb409' => 409,
        );
        foreach ($variants as $folder => $targetW) {
            $outDir = $dir . $folder . DIRECTORY_SEPARATOR;
            if (!is_dir($outDir)) {
                @mkdir($outDir, 0755, true);
            }
            $outPath = $outDir . $filename;
            if (is_file($outPath)) {
                continue;
            }
            if ($folder === 'thumb409') {
                $targetH = (int) round($targetW * 9 / 16);
            } else {
                $targetH = (int) round($targetW * $h / $w);
            }
            $dst = @imagecreatetruecolor($targetW, $targetH);
            if ($dst === false) {
                continue;
            }
            if ($ext === 'png' || $ext === 'gif') {
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
            }
            if ($folder === 'thumb409') {
                $dstAspect = $targetW / max(1, $targetH);
                $srcAspect = $w / max(1, $h);
                if ($srcAspect > $dstAspect) {
                    $cropH = $h;
                    $cropW = (int) round($h * $dstAspect);
                    $srcX = (int) round(($w - $cropW) / 2);
                    $srcY = 0;
                } else {
                    $cropW = $w;
                    $cropH = (int) round($w / $dstAspect);
                    $srcX = 0;
                    $srcY = (int) round(($h - $cropH) / 2);
                }
                imagecopyresampled($dst, $src, 0, 0, $srcX, $srcY, $targetW, $targetH, $cropW, $cropH);
            } else {
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $targetW, $targetH, $w, $h);
            }
            if ($ext === 'png') {
                imagepng($dst, $outPath, 9);
            } elseif ($ext === 'gif') {
                imagegif($dst, $outPath);
            } else {
                imagejpeg($dst, $outPath, 92);
            }
            @imagedestroy($dst);
        }
        @imagedestroy($src);
        return true;
    }

    /**
     * Download an image from URL and save to uploads/news/images/ with a thumbnail in thumbs/.
     * Used by WordPress import to set post thumbnail. Returns saved filename or '' on failure.
     */
    public function downloadImageFromUrlToNewsThumb($imageUrl) {
        $imageUrl = trim($imageUrl);
        if ($imageUrl === '' || !preg_match('#^https?://#i', $imageUrl)) return '';
        $dir = defined('APP_ROOT') ? APP_ROOT . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'news' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR : null;
        if (!$dir || !is_dir($dir)) {
            @mkdir($dir, 0755, true);
            if (!is_dir($dir)) return '';
        }
        $ctx = stream_context_create(array('http' => array('timeout' => 20, 'user_agent' => 'HalchalImport/1.0', 'follow_location' => true)));
        $raw = @file_get_contents($imageUrl, false, $ctx);
        if ($raw === false || strlen($raw) < 100) return '';
        $tmp = $dir . 'tmp_import_' . uniqid() . '.tmp';
        if (@file_put_contents($tmp, $raw) === false) return '';
        $info = @getimagesize($tmp);
        if (!$info || !isset($info[2]) || !in_array($info[2], array(IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF))) {
            @unlink($tmp);
            return '';
        }
        $ext = array(IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif');
        $ext = $ext[$info[2]];
        $name = 'wp_import_' . uniqid() . '.' . $ext;
        $path = $dir . $name;
        if (!@rename($tmp, $path)) {
            @unlink($tmp);
            return '';
        }
        $thumb_dir = $dir . 'thumbs' . DIRECTORY_SEPARATOR;
        if (!is_dir($thumb_dir)) @mkdir($thumb_dir, 0755, true);
        $thumb_width = 400;
        $w = (int) $info[0];
        $h = (int) $info[1];
        if ($w < 1 || $h < 1) return $name;
        $thumb_height = (int) round($thumb_width * $h / $w);
        $createFunc = 'imagecreatefrom' . ($ext === 'jpg' ? 'jpeg' : $ext);
        if (!function_exists($createFunc)) return $name;
        $src = @$createFunc($path);
        if ($src === false) return $name;
        $dst = @imagecreatetruecolor($thumb_width, $thumb_height);
        if ($dst === false) {
            @imagedestroy($src);
            return $name;
        }
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $thumb_width, $thumb_height, $w, $h);
        $thumb_path = $thumb_dir . $name;
        if ($ext === 'png') imagepng($dst, $thumb_path, 9);
        elseif ($ext === 'gif') imagegif($dst, $thumb_path);
        else imagejpeg($dst, $thumb_path, 92);
        @imagedestroy($dst);
        @imagedestroy($src);
        $this->ensureNewsThumbVariantsForFile($name);
        return $name;
    }

    /** True if this WordPress post id was already imported (stored in meta_keywords). */
    public function newsExistsByWpPostId($wpPostId) {
        $wpPostId = (int) $wpPostId;
        if ($wpPostId < 1) {
            return false;
        }
        try {
            $needle = 'wp_post_id:' . $wpPostId;
            $stmt = $this->db->prepare('SELECT uin FROM ' . NEWS . ' WHERE meta_keywords LIKE ? LIMIT 1');
            $stmt->execute(array('%' . $needle . '%'));
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row && !empty($row['uin']);
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Insert news from WordPress WXR import.
     * $data: same as insertNewsAsDraft plus publish (0|1), view (int), wp_post_id (int).
     */
    public function insertNewsFromWordPress(array $data) {
        $title = isset($data['title']) ? trim($data['title']) : '';
        if ($title === '') {
            return 0;
        }
        $n01type = (int) (isset($data['n01type']) ? $data['n01type'] : 0);
        if ($n01type < 1) {
            return 0;
        }
        $user_id = (int) (isset($data['user_id']) ? $data['user_id'] : 0);
        $desc = isset($data['desc']) ? $data['desc'] : '';
        $shortdesc = isset($data['shortdesc']) ? $data['shortdesc'] : '';
        $mytime = isset($data['mytime']) ? trim($data['mytime']) : date('Y-m-d H:i:s');
        $keyword = isset($data['keyword']) ? trim($data['keyword']) : '';
        $sub_title = isset($data['sub_title']) ? trim($data['sub_title']) : '';
        $meta_desc = isset($data['meta_description']) ? trim($data['meta_description']) : '';
        if ($meta_desc === '') {
            $meta_desc = Functions::buildMetaDescriptionFromNews($title, $shortdesc, $desc);
        }
        $meta_kw = isset($data['meta_keywords']) ? trim($data['meta_keywords']) : Functions::suggestKeywordsFromNews($title, $keyword);
        $wpPostId = (int) (isset($data['wp_post_id']) ? $data['wp_post_id'] : 0);
        if ($wpPostId > 0 && strpos($meta_kw, 'wp_post_id:' . $wpPostId) === false) {
            $meta_kw = trim($meta_kw . ' wp_post_id:' . $wpPostId);
        }
        $posted_date = date('Y-m-d', strtotime($mytime));
        $posted_time = date('H:i:s', strtotime($mytime));
        $n01image = isset($data['n01image']) && trim($data['n01image']) !== '' ? trim($data['n01image']) : '';
        $publish = !empty($data['publish']);
        $view = max(0, (int) (isset($data['view']) ? $data['view'] : 0));
        try {
            $this->tbl = NEWS;
            $this->val = array(
                'n01title' => $title,
                'sub_title' => $sub_title,
                'n01desc' => $desc,
                'shortdesc' => $shortdesc,
                'n01draft' => $publish ? 0 : 1,
                'posted_on' => $posted_date,
                'posted_time' => $posted_time,
                'mytime' => $mytime,
                'keyword' => $keyword,
                'ribbon_news' => '',
                'n01type' => $n01type,
                'yt_code' => isset($data['yt_code']) ? trim((string) $data['yt_code']) : '',
                'author' => 0,
                'posted_by' => 0,
                'sub_cat' => 0,
                'scheduled' => 0,
                'hide_time' => '',
                'show_title' => 1,
                'flash' => 0,
                'user_id' => $user_id,
                'n01image' => $n01image,
                'live_status' => 0,
                'meta_description' => $meta_desc,
                'meta_keywords' => $meta_kw,
                'view' => $view,
                'updated_at' => $mytime,
            );
            $this->ensureNewsUpdatedAtColumn();
            $id = $this->insert();
            if ($id && $publish) {
                $this->warmNewsOgShareImage((int) $id);
            }
            return $id ? (int) $id : 0;
        } catch (Exception $e) {
            return 0;
        }
    }

    /**
     * Insert one news post as draft (e.g. for WordPress import). All imported posts stay draft so admin can set category and publish.
     * $data: title, desc, shortdesc, mytime (Y-m-d H:i:s), keyword, n01type (category id), user_id; optional: sub_title, meta_description, meta_keywords, n01image (thumbnail filename)
     * Returns new uin or 0 on failure.
     */
    public function insertNewsAsDraft(array $data) {
        $title = isset($data['title']) ? trim($data['title']) : '';
        if ($title === '') return 0;
        $n01type = (int) (isset($data['n01type']) ? $data['n01type'] : 0);
        if ($n01type < 1) return 0;
        $user_id = (int) (isset($data['user_id']) ? $data['user_id'] : 0);
        $desc = isset($data['desc']) ? $data['desc'] : '';
        $shortdesc = isset($data['shortdesc']) ? $data['shortdesc'] : '';
        $mytime = isset($data['mytime']) ? trim($data['mytime']) : date('Y-m-d H:i:s');
        $keyword = isset($data['keyword']) ? trim($data['keyword']) : '';
        $sub_title = isset($data['sub_title']) ? trim($data['sub_title']) : '';
        $meta_desc = isset($data['meta_description']) ? trim($data['meta_description']) : '';
        if ($meta_desc === '') $meta_desc = Functions::buildMetaDescriptionFromNews($title, $shortdesc, $desc);
        $meta_kw = isset($data['meta_keywords']) ? trim($data['meta_keywords']) : Functions::suggestKeywordsFromNews($title, $keyword);
        $posted_date = date('Y-m-d', strtotime($mytime));
        $posted_time = date('H:i:s', strtotime($mytime));
        $n01image = isset($data['n01image']) && trim($data['n01image']) !== '' ? trim($data['n01image']) : '';
        try {
            $this->tbl = NEWS;
            $this->val = array(
                'n01title' => $title,
                'sub_title' => $sub_title,
                'n01desc' => $desc,
                'shortdesc' => $shortdesc,
                'n01draft' => 1,
                'posted_on' => $posted_date,
                'posted_time' => $posted_time,
                'mytime' => $mytime,
                'keyword' => $keyword,
                'ribbon_news' => '',
                'n01type' => $n01type,
                'yt_code' => '',
                'author' => 0,
                'posted_by' => 0,
                'sub_cat' => 0,
                'scheduled' => 0,
                'hide_time' => '',
                'show_title' => 1,
                'flash' => 0,
                'user_id' => $user_id,
                'n01image' => $n01image,
                'live_status' => 0,
                'meta_description' => $meta_desc,
                'meta_keywords' => $meta_kw,
                'updated_at' => $mytime,
            );
            $this->ensureNewsUpdatedAtColumn();
            $id = $this->insert();
            return $id ? (int) $id : 0;
        } catch (Exception $e) {
            return 0;
        }
    }

    public function getAllResources($id, $start = NULL, $end = NULL) {
        return false;
    }

    public function getGalleryImagesByType($type, $limit = 0) {
        return array();
    }

    public function ensureGalleryNewsCategoryColumn() {}

    public function getGalleryCategories() {
        return array();
    }

    public function getGalleryCategoriesWithFeature($news_category_id = null) {
        return array();
    }

    public function addGalleryCategory($name, $news_category_id = null) {
        return 0;
    }

    public function updateGalleryCategoryNewsCategory($cat01id, $news_category_id = null) {
        return false;
    }

    public function getNewsCategoriesForGalleryLink() {
        return array();
    }

    public function deleteGalleryCategoryIfEmpty($cat01id) {
        return false;
    }

    public function ensureNewsGalleryColumn() {}

    /** Expand shortcodes in news body (live score); strip legacy gallery shortcodes. */
    public function expandNewsContentShortcodes($content) {
        if (is_string($content) && $content !== '') {
            $content = Functions::decodeHtmlEntities($content);
        }
        if ($this->getSiteSetting('live_score_show', '0') === '1') {
            $content = preg_replace('/\[udaypost_live_score\]/i', $this->getLiveScoreBlockHtml(), $content);
        } else {
            $content = preg_replace('/\[udaypost_live_score\]/i', '', $content);
        }
        if ($this->isWorldCupFrontendEnabled()) {
            $content = preg_replace('/\[udaypost_world_cup\]/i', $this->getWorldCupBlockHtml(), $content);
        } else {
            $content = preg_replace('/\[udaypost_world_cup\]/i', '', $content);
        }
        $content = $this->rewriteNewsContentMediaUrls($content);
        $content = $this->rewriteExternalNewsContentImages($content);
        return preg_replace('/\[gallery\s+type\s*=\s*\d+\s*\]/i', '', $content);
    }

    /**
     * Rewrite /uploads/news/ URLs in article body to current SITE_URL.
     * Fixes localhost, old domains, and relative paths (news-details/…/uploads/… 404).
     */
    public function rewriteNewsContentMediaUrls($content) {
        if (!is_string($content) || $content === '' || !defined('SITE_URL')) {
            return $content;
        }
        $site = rtrim(SITE_URL, '/');
        $attrs = array('src', 'href', 'data-src', 'poster');
        foreach ($attrs as $attr) {
            // Any absolute URL containing /uploads/news/ → current site
            $content = preg_replace_callback(
                '#\b' . preg_quote($attr, '#') . '=(["\'])(?:https?:)?//[^"\']*?/uploads/news/([^"\']+)\1#i',
                function ($m) use ($site, $attr) {
                    return $attr . '=' . $m[1] . $site . '/uploads/news/' . $m[2] . $m[1];
                },
                $content
            );
            // /uploads/news/... (root-relative)
            $content = preg_replace_callback(
                '#\b' . preg_quote($attr, '#') . '=(["\'])(?!https?://|//)/uploads/news/([^"\']+)\1#i',
                function ($m) use ($site, $attr) {
                    return $attr . '=' . $m[1] . $site . '/uploads/news/' . $m[2] . $m[1];
                },
                $content
            );
            // uploads/news/... (no slash — breaks under /news-details/ID/…)
            $content = preg_replace_callback(
                '#\b' . preg_quote($attr, '#') . '=(["\'])(?!https?://|//|/)(uploads/news/[^"\']+)\1#i',
                function ($m) use ($site, $attr) {
                    return $attr . '=' . $m[1] . $site . '/' . $m[2] . $m[1];
                },
                $content
            );
            // ../uploads/news/… from admin paths
            $content = preg_replace_callback(
                '#\b' . preg_quote($attr, '#') . '=(["\'])(?:\.\./)+uploads/news/([^"\']+)\1#i',
                function ($m) use ($site, $attr) {
                    return $attr . '=' . $m[1] . $site . '/uploads/news/' . $m[2] . $m[1];
                },
                $content
            );
        }
        return $content;
    }

    /** Normalize news HTML on save (canonical media URLs for current SITE_URL). */
    public function normalizeNewsContentForStorage($content) {
        if (!is_string($content) || $content === '') {
            return $content;
        }
        return $this->rewriteNewsContentMediaUrls($content);
    }

    /** Remove inline images from old WordPress imports only (not editor uploads on this site). */
    public function rewriteExternalNewsContentImages($content) {
        if (!is_string($content) || $content === '') {
            return $content;
        }
        return preg_replace(
            '#<img[^>]+src=(["\'])(https?://[^"\']*wp-content/uploads[^"\']*)\1[^>]*>#i',
            '',
            $content
        );
    }

    /** HTML for live score block (shortcode or include). Uses site SITE_URL for AJAX. */
    public function getLiveScoreBlockHtml() {
        if ($this->getSiteSetting('live_score_show', '0') !== '1') {
            return '';
        }
        $block = defined('APP_ROOT') ? APP_ROOT . DIRECTORY_SEPARATOR . 'inc' . DIRECTORY_SEPARATOR . 'live-score-block.php' : dirname(__DIR__) . DIRECTORY_SEPARATOR . 'inc' . DIRECTORY_SEPARATOR . 'live-score-block.php';
        if (!is_file($block)) {
            return '';
        }
        ob_start();
        $obj = $this;
        include $block;
        $html = ob_get_clean();
        return str_replace('udaypost-live-score-wrap container', 'udaypost-live-score-wrap', $html);
    }

    public function isWorldCupFrontendEnabled() {
        return $this->getSiteSetting('world_cup_show', '0') === '1';
    }

    /** HTML for FIFA World Cup 2026 shortcode block. */
    public function getWorldCupBlockHtml() {
        if (!$this->isWorldCupFrontendEnabled()) {
            return '';
        }
        $block = defined('APP_ROOT') ? APP_ROOT . DIRECTORY_SEPARATOR . 'inc' . DIRECTORY_SEPARATOR . 'world-cup-block.php' : dirname(__DIR__) . DIRECTORY_SEPARATOR . 'inc' . DIRECTORY_SEPARATOR . 'world-cup-block.php';
        if (!is_file($block)) {
            return '';
        }
        ob_start();
        $obj = $this;
        include $block;
        return ob_get_clean();
    }

    public function getGalleryShortcodeHtml($galleryType, $modalIndex = 0) {
        return '';
    }
    
    public function fetchVideo() {
        $result = $this->select(NEWS, '*', array("n01type" => 12), array("mytime" => "desc"));
        $row = $result->fetch();
        $day_sec = $this->getNepaliDate($row['posted_on']);
        $link = SITE_URL . 'news-details/' . $row['uin'] . '/' . $row['posted_on'];
        echo '<h3><a href="' . $link . '" title="">' . self::fixNepaliMojibake(stripslashes($row['n01title'])) . '</a></h3>
                <time pubdate datetime="' . $row['posted_on'] . '" title="' . $row['posted_on'] . '"><i class="fa fa-clock-o"></i>' . $this->convertNepaliUnicode($day_sec['year']) . " " . $day_sec['nmonth'] . " " . $this->prepare_Eng_to_Nep($day_sec['date']) . " " . $day_sec['day'] . '</time>
                <div class="embed-responsive embed-responsive-16by9">
                    <iframe class="embed-responsive-item" width="560" height="315" src="' . $row['yt_code'] . '" frameborder="0" allowfullscreen></iframe>
                </div>';
    }

    public function getNewsTypeByLimit($limit) {
        $result = $this->select(NEWS_CAT, '*', NULL, NULL, array($limit[0], $limit[1]));
        return $result->fetch();
    }

    public function newsByLimit($type, $limit) {
        $result = $this->select(NEWS, '*', array("n01type" => $type), array("mytime" => "desc"), array($limit[0], $limit[1]));
        return $result;
    }

    public function getSlider() {
        $sliderCat = (int) $this->getSiteSetting('slider_category_id', '0');
        if ($sliderCat <= 0) {
            $row = $this->db->query("SELECT cat01id FROM " . NEWS_CAT . " WHERE eng_title IN ('slider','main-news') OR cat01category LIKE '%Slider%' ORDER BY cat01id ASC LIMIT 1");
            if ($row) {
                $r = $row->fetch(PDO::FETCH_ASSOC);
                $sliderCat = $r ? (int) $r['cat01id'] : 0;
            }
        }
        if ($sliderCat > 0) {
            $result = $this->select(NEWS, '*', array("n01type" => $sliderCat, "n01draft" => 0, "scheduled" => 0), array("mytime" => "desc"), array(0, 5));
            if ($result && $result->rowCount() > 0) {
                return $result;
            }
        }
        $result = $this->select(NEWS, '*', array("highlight" => 1, "n01draft" => 0, "scheduled" => 0), array("mytime" => "desc"), array(0, 5));
        if ($result && $result->rowCount() > 0) {
            return $result;
        }
        return $this->select(NEWS, '*', array("n01draft" => 0, "scheduled" => 0), array("mytime" => "desc"), array(0, 5));
    }

    public function getNewsByField($field, $value, $start = NULL, $end = NULL) {
        $news = $this->select(NEWS, "n01title,uin,posted_on,n01desc,n01image,author", array($field => $value, "highlight" => 0, "scheduled" => 0, "n01draft" => 0), $this->getNewsOrderArray(), array($start, $end));
        return $news;
    }

    function getNews($id, $recordView = false) {
        $id = (int) $id;
        if ($id <= 0) {
            return false;
        }
        $this->ensureLiveNewsTables();
        $this->ensureNewsSeoColumns();
        $this->ensureGeminiSummaryColumn();
        $result = $this->select(NEWS, "*", array("uin" => $id));
        if ($result && $result->rowCount() > 0) {
            $row = $result->fetch();
            if ($recordView) {
                $row['view'] = $this->recordNewsArticleView($id);
            }
            return $row;
        } else {
            return FALSE;
        }
    }

    /** Stored view count for one article (unique session views). */
    public function getNewsViewCount($newsId) {
        $newsId = (int) $newsId;
        if ($newsId <= 0) {
            return 0;
        }
        try {
            $stmt = $this->db->prepare('SELECT view FROM ' . NEWS . ' WHERE uin = ? LIMIT 1');
            $stmt->execute(array($newsId));
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ? max(0, (int) $row['view']) : 0;
        } catch (Exception $e) {
            return 0;
        }
    }

    /** GA-style: one view per visitor per article per session window; skips bots/admin. */
    public function recordNewsArticleView($newsId) {
        $newsId = (int) $newsId;
        if ($newsId <= 0) {
            return 0;
        }
        if ($this->shouldSkipNewsViewCount()) {
            return $this->getNewsViewCount($newsId);
        }
        $ip = $this->getValidatedClientIp();
        if ($ip === '' || !filter_var($ip, FILTER_VALIDATE_IP)) {
            return $this->getNewsViewCount($newsId);
        }

        $this->ensureNewsVisitorCookie();
        $this->ensureNewsViewSessionsTable();

        $hash = $this->getNewsVisitorHash();
        $now = date('Y-m-d H:i:s');
        $sessionMinutes = max(15, min(120, (int) $this->getSiteSetting('news_view_session_minutes', '30')));
        $countNewSession = false;

        try {
            $stmt = $this->db->prepare(
                'SELECT last_seen FROM ' . NEWS_VIEW_SESSIONS . ' WHERE news_id = ? AND visitor_hash = ? LIMIT 1'
            );
            $stmt->execute(array($newsId, $hash));
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                $elapsed = time() - (int) strtotime($existing['last_seen']);
                if ($elapsed >= ($sessionMinutes * 60)) {
                    $countNewSession = true;
                    $up = $this->db->prepare(
                        'UPDATE ' . NEWS_VIEW_SESSIONS . ' SET last_seen = ?, session_views = session_views + 1
                         WHERE news_id = ? AND visitor_hash = ?'
                    );
                    $up->execute(array($now, $newsId, $hash));
                } else {
                    $up = $this->db->prepare(
                        'UPDATE ' . NEWS_VIEW_SESSIONS . ' SET last_seen = ? WHERE news_id = ? AND visitor_hash = ?'
                    );
                    $up->execute(array($now, $newsId, $hash));
                }
            } else {
                $countNewSession = true;
                $ins = $this->db->prepare(
                    'INSERT INTO ' . NEWS_VIEW_SESSIONS . ' (news_id, visitor_hash, first_seen, last_seen, session_views)
                     VALUES (?, ?, ?, ?, 1)'
                );
                $ins->execute(array($newsId, $hash, $now, $now));
            }

            if ($countNewSession) {
                $this->db->prepare('UPDATE ' . NEWS . ' SET view = view + 1 WHERE uin = ?')->execute(array($newsId));
            }
        } catch (Exception $e) {
            // ignore
        }

        return $this->getNewsViewCount($newsId);
    }

    /** Anonymous visitor id cookie (GA client-id style). */
    public function ensureNewsVisitorCookie() {
        if (isset($_COOKIE['hc_vid']) && preg_match('/^[a-f0-9]{32}$/i', (string) $_COOKIE['hc_vid'])) {
            return;
        }
        if (headers_sent()) {
            return;
        }
        $vid = bin2hex(random_bytes(16));
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        setcookie('hc_vid', $vid, time() + 86400 * 365, '/', '', $secure, true);
        $_COOKIE['hc_vid'] = $vid;
    }

    public function getNewsVisitorHash() {
        $ip = $this->getValidatedClientIp();
        $ua = isset($_SERVER['HTTP_USER_AGENT']) ? substr((string) $_SERVER['HTTP_USER_AGENT'], 0, 120) : '';
        $vid = '';
        if (isset($_COOKIE['hc_vid']) && preg_match('/^[a-f0-9]{32}$/i', (string) $_COOKIE['hc_vid'])) {
            $vid = strtolower((string) $_COOKIE['hc_vid']);
        }
        if ($vid === '' && $ip !== '') {
            $vid = 'ip:' . $ip;
        }
        return hash('sha256', $vid . '|' . $ua);
    }

    public function shouldSkipNewsViewCount() {
        if ($this->isBotUserAgent()) {
            return true;
        }
        if ($this->isSocialPreviewCrawler()) {
            return true;
        }
        if (isset($_SESSION['authid']) && (int) $_SESSION['authid'] > 0) {
            return true;
        }
        return false;
    }

    public function ensureNewsViewSessionsTable() {
        try {
            $this->db->exec('CREATE TABLE IF NOT EXISTS ' . NEWS_VIEW_SESSIONS . " (
                news_id INT UNSIGNED NOT NULL,
                visitor_hash CHAR(64) NOT NULL,
                first_seen DATETIME NOT NULL,
                last_seen DATETIME NOT NULL,
                session_views INT UNSIGNED NOT NULL DEFAULT 1,
                PRIMARY KEY (news_id, visitor_hash),
                KEY idx_last_seen (last_seen)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } catch (Exception $e) {
            // ignore
        }
    }

    function getVid($id) {

        $result = $this->select(VIDEO, "*", array("uin" => $id));
        if ($result && $result->rowCount() > 0) {
            $row = $result->fetch();
            $this->tbl = VIDEO;
            $this->val = array('viewed' => $row['viewed'] + 1);
            $this->cond = array('uin' => $id);
            $this->update();
            return $row;
        } else {
            return FALSE;
        }
    }

    function getRelatedNews($keyword, $id, $type) {
        $id = (int) $id;
        $keywords = array_filter(array_map('trim', explode(',', (string) $keyword)));
        if (empty($keywords)) {
            return false;
        }
        $likeParts = array();
        $params = array();
        foreach ($keywords as $v) {
            if ($v === '' || mb_strlen($v) < 2) {
                continue;
            }
            $like = '%' . $v . '%';
            $likeParts[] = '(n01desc LIKE ? OR n01title LIKE ? OR keyword LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if (empty($likeParts)) {
            return false;
        }
        $sql = 'SELECT uin, n01type, posted_on, n01image, n01title FROM ' . NEWS
            . ' WHERE uin != ? AND n01draft = 0 AND scheduled = 0 AND (' . implode(' OR ', $likeParts) . ')'
            . ' ORDER BY mytime DESC LIMIT 6';
        array_unshift($params, $id);
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Returns thumbnail HTML for a news row. When yt_code is set: clickable YouTube thumbnail that opens video in modal.
     * When n01image is set: link to news detail with image. Otherwise empty string.
     */
    public function getNewsThumbnailHtml($row) {
        $link = SITE_URL . 'news-details/' . $row['uin'] . '/' . $row['posted_on'];
        $yt = isset($row['yt_code']) ? trim((string) $row['yt_code']) : '';
        if ($yt !== '') {
            $yt_esc = htmlspecialchars($yt, ENT_QUOTES, 'UTF-8');
            return '<a href="#" class="news-video-thumb-link" data-yt-code="' . $yt_esc . '" title="Play video"><img src="https://i.ytimg.com/vi/' . $yt_esc . '/hqdefault.jpg" alt="Play video" class="lazy news-video-thumb-img news-list-thumb-img"></a>';
        }
        if (!empty($row['n01image'])) {
            $img = htmlspecialchars($this->getNewsImageDisplayUrl($row['n01image'], 'thumb350'), ENT_QUOTES, 'UTF-8');
            $placeholder = htmlspecialchars($this->getNewsThumbnailPlaceholderUrl(), ENT_QUOTES, 'UTF-8');
            $title_alt = isset($row['n01title']) ? strip_tags(stripslashes($row['n01title'])) : '';
            $title_alt = mb_strlen($title_alt) > 100 ? mb_substr($title_alt, 0, 97) . '…' : $title_alt;
            return '<a href="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '" title=""><img src="' . $img . '" class="lazy news-list-thumb-img halchal-news-thumb" data-placeholder="' . $placeholder . '" alt="' . htmlspecialchars($title_alt, ENT_QUOTES, 'UTF-8') . '"></a>';
        }
        $placeholder = htmlspecialchars($this->getNewsThumbnailPlaceholderUrl(), ENT_QUOTES, 'UTF-8');
        $title_alt = isset($row['n01title']) ? strip_tags(stripslashes($row['n01title'])) : 'News';
        return '<a href="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '" title=""><img src="' . $placeholder . '" class="lazy news-list-thumb-img halchal-news-thumb is-placeholder" data-placeholder="' . $placeholder . '" alt="' . htmlspecialchars($title_alt, ENT_QUOTES, 'UTF-8') . '"></a>';
    }

    public function getSmallDivNews($limit, $n_start, $n_end, $div1 = NULL, $div2 = NULL, $div_class = NULL, $article_class = NULL, $text_limit = 70) {
        $i = 0;

        $getnewstype = $this->select(NEWS_CAT, "*", NULL, NULL, array($limit[0], $limit[1]));
        while ($row_news_type = $getnewstype->fetch()):
           $cat_title = str_replace(" ", "-", self::fixNepaliMojibake(stripslashes($row_news_type['cat01category'])));
         $cat_title1 = str_replace(" ", "-", stripslashes($row_news_type['eng_title']));
         $link = SITE_URL.'news-article/'.$row_news_type['cat01id'].'/'.$cat_title;
            ?>

            <div class="<?php echo $div_class; ?>">
                <article class="<?php echo $article_class; ?>">
                    <header>
                        <h2>
                            <span><a href="<?php echo $link; ?>"><?php echo self::fixNepaliMojibake(stripslashes($row_news_type['cat01category'])); ?></a></span>
                        </h2>
                    </header>
                    <section>
                        <?php $this->getsmalldivnewsbytype($row_news_type['cat01id'], 0, 5, $div1, $div2, $text_limit); ?>
                          
                    </section>
                </article>
            </div>

            <?php
        endwhile;
    }

    /**
     * Homepage: render large category blocks (same layout as getDivNews) for explicit category IDs, in order.
     */
    public function getDivNewsForCategoryIds(array $cat_ids, $n_start, $n_end, $div1 = NULL, $div2 = NULL, $div_class = NULL, $article_class = NULL, $text_limit = 70) {
        foreach ($cat_ids as $cid) {
            $cid = (int) $cid;
            if ($cid <= 0) {
                continue;
            }
            $row_news_type = $this->getDataByField(NEWS_CAT, 'cat01id', $cid);
            if (!$row_news_type || !isset($row_news_type['cat01id'])) {
                continue;
            }
            $catId = (int) $row_news_type['cat01id'];
            $newsCount = $this->countNewsInCategoryTree($catId);
            $cat_title = str_replace(' ', '-', self::fixNepaliMojibake(stripslashes($row_news_type['cat01category'])));
            $link = SITE_URL . 'news-article/' . $row_news_type['cat01id'] . '/' . $cat_title;
            ?>
            <div class="<?php echo $div_class; ?>">
            	<article class="<?php echo $article_class; ?>">
                            <header>
                                    <h2>
                                        <span><a href="<?php echo $link; ?>"><?php echo self::fixNepaliMojibake(stripslashes($row_news_type['cat01category'])); ?></a></span>
                                    </h2>
                            </header>
                                <section>
                                    <?php if ($newsCount === 0): ?>
                                    <p class="text-muted halchal-empty-cat-msg" style="padding:12px 0;">यस श्रेणीमा अहिले समाचार छैन। Admin मा समाचार थप्नुहोस्।</p>
                                    <?php else: ?>
                                    <div class="row">
                                        <?php $this->getdivnewsbytype($catId, 0, 1, $div1, $div2, $text_limit); ?>
                                       <div class="col-md-6">
                                                <?php $this->divtitleNews($catId, $n_start, $n_end, 'no', $text_limit); ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </section>
                            </article>
                        </div>
            <?php
        }
    }

    /**
     * Homepage: render compact category columns (same layout as getSmallDivNews) for explicit category IDs.
     */
    public function getSmallDivNewsForCategoryIds(array $cat_ids, $n_start, $n_end, $div1 = NULL, $div2 = NULL, $div_class = NULL, $article_class = NULL, $text_limit = 70) {
        foreach ($cat_ids as $cid) {
            $cid = (int) $cid;
            if ($cid <= 0) {
                continue;
            }
            $row_news_type = $this->getDataByField(NEWS_CAT, 'cat01id', $cid);
            if (!$row_news_type || !isset($row_news_type['cat01id'])) {
                continue;
            }
            $cat_title = str_replace(' ', '-', self::fixNepaliMojibake(stripslashes($row_news_type['cat01category'])));
            $link = SITE_URL . 'news-article/' . $row_news_type['cat01id'] . '/' . $cat_title;
            ?>
            <div class="<?php echo $div_class; ?>">
                <article class="<?php echo $article_class; ?>">
                    <header>
                        <h2>
                            <span><a href="<?php echo $link; ?>"><?php echo self::fixNepaliMojibake(stripslashes($row_news_type['cat01category'])); ?></a></span>
                        </h2>
                    </header>
                    <section>
                        <?php $this->getsmalldivnewsbytype($row_news_type['cat01id'], 0, 5, $div1, $div2, $text_limit); ?>
                    </section>
                </article>
            </div>
            <?php
        }
    }

    public function getbigDivNews($limit, $n_start, $n_end, $div1 = NULL, $div2 = NULL, $div_class = NULL, $article_class = NULL, $text_limit = 70) {
        $i = 0;
        //print_r($limit); die();
        $getnewstype = $this->select(NEWS_CAT, "*", NULL, NULL, array($limit[0], $limit[1]));
        while ($row_news_type = $getnewstype->fetch()):
            $cat_title = str_replace(" ", "-", stripslashes($row_news_type['eng_title']));
            $link = SITE_URL . 'news-article/' . $row_news_type['cat01id'] . '/' . $cat_title;
            ?>
        <div class="<?php echo $div_class?>">
            <article class="<?php echo $article_class ?>">
                <header>
                    <h2>
                       <span><?php echo self::fixNepaliMojibake(stripslashes($row_news_type['cat01category']));?></span>
                    <a href="<?php echo SITE_URL . 'news-article/' . $row_news_type['cat01id'] . '/' . $cat_title ?>" title="">थप<i class="fa fa-long-arrow-right"></i></a>
                    </h2>
                </header>
                <section>
       
                        <?php $this->getsmalldivnewsbytype($row_news_type['cat01id'], 0, 1, $div1, $div2, $text_limit); ?>
                     
                          <ul class="news-title-list margin-top">
                                <?php $this->titleNews($row_news_type['cat01id'], $n_start, $n_end, 'no') ?>
                            </ul>
                       
                  
                </section>
            </article>
             </div>
            <?php
        endwhile;
    }

    public function getnewsbytype($id, $start = NULL, $end = NULL, $div_class1 = NULL, $div_class2 = NULL, $text_limit = NULL) {
        $cal = new Nepali_Calendar();
        $result = $this->select(NEWS, "*", array("n01type" => $id, "n01draft" => 0, "featured" => 1, "highlight" => 0, "scheduled" => 0, "n01draft" => 0), array("mytime" => "desc"), array($start, $end));
        if ($result->rowCount() != "") {
            while ($row = $result->fetch()) {
               // var_dump($row);
                $author = $this->getNewsAuthorDisplay($row['author']);
                $sub_cat = $this->getDataByField("tbl_sub_cat_news","cat01id",$row['sub_cat']);
                $link = SITE_URL . 'news-details/' . $row['uin'] . '/' . $row['posted_on'];
                list($year, $month, $day) = explode('-', $row['posted_on']);
                $day_sec = ($cal->eng_to_nep($year, $month, $day));
                if ($row['n01image'] != "") {
                    $stringCut = $this->getNewsListExcerpt($row, $text_limit);
                } else {
                    $stringCut = $this->getNewsListExcerpt($row, 5);
                }

                $thumb = $this->getNewsThumbnailHtml($row);
                $author_link = ($row['author'] != 0 && $author) ? '<a href="' . SITE_URL . 'author-details/' . (int)$author['uin'] . '/' . str_replace(' ', '-', $author['cat01category']) . '">' . self::fixNepaliMojibake($author['cat01category']) . '</a>' : '';
                echo '<div class="' . $div_class1 . '">
                            <div class="' . $div_class2 . '">                                    
                                    ' . ($thumb !== '' ? $thumb : '') . '  
                                    
                                    <h3><a href="' . $link . '" title="">' . self::fixNepaliMojibake(stripslashes($row['n01title'])) . '</a></h3>
                                    <div class="postinfo">
                                        <ul>
                                            ' . (($row['sub_cat'] != 0) ? '<li class="tag"><i class="fa fa-tag"></i> ' . self::fixNepaliMojibake($sub_cat['cat01category']) . '</li>' : '') . '
                                            <li><i class="fa fa-user"></i> ' . $author_link . '</li>
                                            <li><i class="fa fa-calendar"></i> ' . $this->convertNepaliUnicode($day_sec['year']) . " " . $day_sec['nmonth'] . " " . $this->prepare_Eng_to_Nep($day_sec['date']) . " " . $day_sec['day'] . '</li>
                                        </ul>
                                     </div>
                                    <p> ' . $stringCut . ' ...</p>
                            </div>
                    </div>';
            }
        }
    }

    public function titleNews($type, $start = NULL, $end = NULL, $has_img = 'no') {
        $i = 0;
        $cal = new Nepali_Calendar();
        $result = $this->selectNewsInCategoryTree($type, array("n01draft" => 0, "featured" => 0, "highlight" => 0, "scheduled" => 0), array($start, $end));
    
        if ($result && $result->rowCount() > 0) {
        while ($row = $result->fetch()){                
                $author = $this->getReporterInfo($row['author']);
                list($year, $month, $day) = explode('-', $row['posted_on']);
                $day_sec = ($cal->eng_to_nep($year, $month, $day));
                echo '<li>	
                                        <a href="' . SITE_URL . 'news-details/' . $row['uin'] . '/' . $row['posted_on'] . '" title="">' . self::fixNepaliMojibake(stripslashes($row['n01title'])) . '</a>
                        </li>';
                $i++;
            }
        } else {
            return FALSE;
        }
    }

    public function getDescLessNews($id, $limit) {

        $result = $this->select(NEWS, "*", array("n01type" => $id, "highlight" => 0, "scheduled" => 0, "n01draft" => 0), array("mytime" => "desc"), array($limit[0], $limit[1]));
        if ($result->rowCount() > 0) {
            while ($row = $result->fetch()) {
                $author = $this->getDataByField("u01user", 'uin', $row['author']);
                $day_sec = $this->getNepaliDate($row['posted_on']);
                $link = SITE_URL . 'news-details/' . $row['uin'] . '/' . $row['posted_on'];
                $subcat = $this->getDataByField("tbl_sub_cat_news", "type", $id);

                $thumb = $this->getNewsThumbnailHtml($row);
                echo '<div class="col-md-3">
                        <div class="large-panel bg-white padding margin-top">
                          ' . ($thumb !== '' ? $thumb : '') . '                              
                            <h3><a href="' . $link . '" title="">' . self::fixNepaliMojibake(stripslashes($row['n01title'])) . '</a></h3>
                            <div class="postinfo">
                            <ul>
                              <li><i class="fa fa-clock-o"></i>' . $this->convertNepaliUnicode($day_sec['year']) . " " . $day_sec['nmonth'] . " " . $this->prepare_Eng_to_Nep($day_sec['date']) . " " . $day_sec['day'] . ' </li>
                             </ul>
                           </div>
                         </div>
                    </div> ';
            }
        }
    }

    public function getsubmenu($type) {
        $result = $this->select("tbl_sub_cat_news", '*', array("type" => $type));
        if (!$result) {
            return;
        }
        while ($row = $result->fetch()):
            $link = SITE_URL . 'news-article/' . $row['cat01id'] . '/' . str_replace(' ', '-', $row['eng_title']);
            echo '<li><a href="' . $link . '" title="">' . self::fixNepaliMojibake(stripslashes($row['cat01category'])) . '</a></li>';
        endwhile;
    }

    public function popularNews($mostread = NULL) {
   $i = 1;
        if ($mostread == 'main') {
            $result = $this->db->query("SELECT uin, n01type, posted_on, n01title FROM " . NEWS . " WHERE n01type != 18 AND highlight = 0 AND scheduled = 0 AND n01draft = 0" . $this->newsOrderBySql() . " LIMIT 10");
        } elseif ($mostread == 'incident') {
            $result = $this->db->query("SELECT uin, n01type, posted_on, n01title FROM " . NEWS . " WHERE n01type = 17 AND n01draft = 0 AND scheduled = 0" . $this->newsOrderBySql() . " LIMIT 10");
        } elseif ($mostread == 1) {
            $result = $this->db->query("SELECT uin, n01type, posted_on, n01title FROM " . NEWS . " WHERE n01draft = 0 AND scheduled = 0 AND highlight = 0 ORDER BY view DESC, mytime DESC, uin DESC LIMIT 10");
        } else {
            $result = $this->db->query("SELECT uin, n01type, posted_on, n01title FROM " . NEWS . " WHERE flash = 0 AND n01type != 20 AND highlight = 0 AND scheduled = 0 AND n01draft = 0" . $this->newsOrderBySql() . " LIMIT 10");
        }
        if ($result && $result->rowCount() > 0) {
            //echo 'dsf';
            while ($row = $result->fetch()) {
                //   var_dump($row);
                $numb = $this->prepare_Eng_to_Nep($i);

                echo '<li>
                          <a href="' . SITE_URL . 'news-details/' . $row['uin'] . '/' . $row['posted_on'] . '" title="">                                        
                       ' . self::fixNepaliMojibake(stripslashes($row['n01title'])) . '
                        </a>
                </li>';
                $i++;
            }
        } else {
            
        }
    }

    public function currentTrends() {

        $result = $this->select("tbl_trends", "*", array("menu" => 1), array("cat01id" => "desc"), array(0, 9));
        if ($result->rowCount() > 0) {
            echo '<div class="trending-wrap">
        <div class="container clearfix">
            <h5>अहिले प्रचलनमा <i class="fa fa-line-chart"></i></h5>
            <ul class="trending-list">';

            while ($row = $result->fetch()) {
                $title = str_replace('', '-', $row['cat01category']);
                echo '<li>
                     <a href="' . SITE_URL . 'current-trend/' . $row['cat01id'] . '/' . $title . '" title="">' . self::fixNepaliMojibake(stripslashes($row['cat01category'])) . '</a>
                   </li>';
            }
            '            </ul>
        </div>
    </div>';
        }
    }

    function getMenu($thePage) {
        $this->ensureCategoryParentColumn();
        $data = $this->getNewsCategoriesForMenu();
        $top = $data['top'];
        $byParent = $data['by_parent'];
        $limit = 12;
        $count = 0;
        foreach ($top as $row_menu) {
            if ($count >= $limit) break;
            $catId = (int) $row_menu['cat01id'];
            $catTitle = str_replace(" ", "-", isset($row_menu['eng_title']) ? $row_menu['eng_title'] : '');
            $catLabel = self::fixNepaliMojibake($row_menu['cat01category']);
            $children = isset($byParent[$catId]) ? $byParent[$catId] : array();
            $url = SITE_URL . 'news-article/' . $catId . '/' . $catTitle;
            if (!empty($children)) {
                echo '<li class="nav-item dropdown">';
                echo '<a class="nav-link dropdown-toggle" href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" data-bs-toggle="dropdown" data-bs-display="static" role="button" aria-expanded="false">' . htmlspecialchars($catLabel, ENT_QUOTES, 'UTF-8') . '</a>';
                echo '<ul class="dropdown-menu">';
                echo '<li><a class="dropdown-item" href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($catLabel, ENT_QUOTES, 'UTF-8') . '</a></li>';
                echo '<li><hr class="dropdown-divider"></li>';
                foreach ($children as $sub) {
                    $subSlug = str_replace(" ", "-", isset($sub['eng_title']) ? $sub['eng_title'] : '');
                    $subLabel = self::fixNepaliMojibake($sub['cat01category']);
                    $subUrl = SITE_URL . 'news-article/' . $sub['cat01id'] . '/' . $subSlug;
                    echo '<li><a class="dropdown-item" href="' . htmlspecialchars($subUrl, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($subLabel, ENT_QUOTES, 'UTF-8') . '</a></li>';
                }
                echo '</ul></li>';
            } else {
                $active = ($thePage == $row_menu['cat01category']) ? ' active' : '';
                echo '<li class="nav-item' . $active . '"><a class="nav-link" href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($catLabel, ENT_QUOTES, 'UTF-8') . '</a></li>';
            }
            $count++;
        }
    }

    public function getBishes() {
        $result = $this->db->query("select * from n01news where highlight=1 and scheduled=0 and n01draft=0 and app_pub=0 order by uin desc limit 0,5");
        return $result;
    }
     public function getImportant() {
        $result = $this->db->query("select * from n01news where n01type=20 order by uin desc limit 0,5");
        while ($row = $result->fetch()) {
          echo '  <li>
              <h3> <a href="' . SITE_URL . 'news-details/' . $row['uin'] . '/' . $row['posted_on'] . '" title="">' . self::fixNepaliMojibake(stripslashes($row['n01title'])) . '</a></h3>
                  </li>';
        }
    }

    public function getLive() {
        $this->ensureLiveNewsTables();
        $result = $this->db->query("select * from " . NEWS . " where live_status=1 order by uin desc limit 0,2");
        return $result;
    }

    /** Return true if any news is currently live (show Live in navbar). */
    public function hasAnyLiveNews() {
        $this->ensureLiveNewsTables();
        try {
            $stmt = $this->db->query("SELECT 1 FROM " . NEWS . " WHERE live_status=1 LIMIT 1");
            return $stmt && $stmt->rowCount() > 0;
        } catch (Exception $e) {
            return false;
        }
    }

    /** Get all live news for the Live section (any category). */
    public function getLiveNewsForSection($limit = 10) {
        $this->ensureLiveNewsTables();
        try {
            return $this->db->query("SELECT * FROM " . NEWS . " WHERE live_status=1 AND n01draft=0 AND scheduled=0 ORDER BY uin DESC LIMIT " . (int) $limit);
        } catch (Exception $e) {
            return null;
        }
    }

    /** Ensure live_news and live_news_updates tables exist; ensure n01news has live_status */
    public function ensureLiveNewsTables() {
        try {
            $cols = $this->db->query("SHOW COLUMNS FROM " . NEWS . " LIKE 'live_status'");
            if ($cols && $cols->rowCount() == 0) {
                $this->db->exec("ALTER TABLE " . NEWS . " ADD COLUMN live_status TINYINT(1) NOT NULL DEFAULT 0");
            }
        } catch (Exception $e) {
            // ignore
        }
        try {
            $this->db->exec("CREATE TABLE IF NOT EXISTS live_news (
                news_id INT UNSIGNED NOT NULL PRIMARY KEY,
                live_video_url VARCHAR(1000) NOT NULL DEFAULT '',
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $this->db->exec("CREATE TABLE IF NOT EXISTS live_news_updates (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                news_id INT UNSIGNED NOT NULL,
                update_text TEXT NOT NULL,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                KEY idx_news_id (news_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } catch (Exception $e) {
            // ignore
        }
    }

    /** Ensure n01news has gemini_summary column for AI-generated summary. */
    public function ensureGeminiSummaryColumn() {
        try {
            $chk = $this->db->query("SHOW COLUMNS FROM " . NEWS . " LIKE 'gemini_summary'");
            if ($chk && $chk->rowCount() == 0) {
                $this->db->exec("ALTER TABLE " . NEWS . " ADD COLUMN gemini_summary TEXT NULL DEFAULT NULL COMMENT 'AI summary (e.g. Google Gemini)'");
            }
        } catch (Exception $e) {
            // ignore
        }
    }

    /** Ensure n01news has SEO columns (meta_description, meta_keywords) for Google/search */
    public function ensureNewsSeoColumns() {
        try {
            foreach (array('meta_description' => 'VARCHAR(500) NULL DEFAULT NULL', 'meta_keywords' => 'VARCHAR(500) NULL DEFAULT NULL') as $col => $def) {
                $chk = $this->db->query("SHOW COLUMNS FROM " . NEWS . " LIKE '" . $col . "'");
                if ($chk && $chk->rowCount() == 0) {
                    $this->db->exec("ALTER TABLE " . NEWS . " ADD COLUMN " . $col . " " . $def);
                }
            }
        } catch (Exception $e) {
            // ignore
        }
    }

    /** Build meta description from title + short/content (max ~155 chars for Google). */
    public static function buildMetaDescriptionFromNews($title, $shortdesc = '', $content = '') {
        $title = trim(strip_tags($title));
        $text = trim(strip_tags($shortdesc));
        if ($text === '') $text = trim(strip_tags($content));
        $max = 155;
        if (mb_strlen($title) >= $max) return mb_substr($title, 0, $max - 1) . '…';
        if ($text !== '') {
            $combined = $title . ' — ' . $text;
            if (function_exists('mb_strlen')) {
                if (mb_strlen($combined) <= $max) return $combined;
                return mb_substr($combined, 0, $max - 1) . '…';
            }
            if (strlen($combined) <= $max) return $combined;
            return substr($combined, 0, $max - 1) . '…';
        }
        return $title;
    }

    /** Suggest keywords from title + existing keyword string (comma-separated). */
    public static function suggestKeywordsFromNews($title, $existingKeywords = '') {
        $title = trim(strip_tags($title));
        $existing = array_filter(array_map('trim', explode(',', $existingKeywords)));
        $fromTitle = array_filter(preg_split('/[\s,]+/u', $title, -1, PREG_SPLIT_NO_EMPTY));
        $combined = array_unique(array_merge($existing, $fromTitle));
        return implode(', ', array_slice($combined, 0, 15));
    }

    /** Ensure n01news has keyword column for tags/trending (if missing). */
    public function ensureNewsKeywordColumn() {
        try {
            $chk = $this->db->query("SHOW COLUMNS FROM " . NEWS . " LIKE 'keyword'");
            if ($chk && $chk->rowCount() == 0) {
                $this->db->exec("ALTER TABLE " . NEWS . " ADD COLUMN keyword VARCHAR(500) NULL DEFAULT NULL AFTER n01desc");
            }
        } catch (Exception $e) {
            // ignore
        }
    }

    /** Ensure news_tags table exists (id, name, slug). */
    public function ensureNewsTagsTable() {
        try {
            $this->db->exec("CREATE TABLE IF NOT EXISTS news_tags (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                slug VARCHAR(120) NOT NULL,
                UNIQUE KEY slug (slug)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } catch (Exception $e) {
            // ignore
        }
    }

    /** Get all predefined tags for admin (id, name, slug). */
    public function getNewsTags() {
        $this->ensureNewsTagsTable();
        $stmt = $this->db->query("SELECT id, name, slug FROM news_tags ORDER BY name ASC");
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : array();
    }

    /** Add a predefined tag. Returns new id or 0. */
    public function createNewsTag($name) {
        $name = trim(preg_replace('/\s+/', ' ', $name));
        if ($name === '') return 0;
        $this->ensureNewsTagsTable();
        $slug = preg_replace('/[^a-z0-9\-]/i', '-', $name);
        $slug = trim(preg_replace('/\-+/', '-', $slug), '-');
        if ($slug === '') $slug = 'tag-' . time();
        $baseSlug = $slug;
        $attempt = 0;
        while (true) {
            try {
                $stmt = $this->db->prepare("INSERT INTO news_tags (name, slug) VALUES (?, ?)");
                $stmt->execute(array($name, $slug));
                $id = $this->db->lastInsertId();
                return $id ? (int) $id : 0;
            } catch (Exception $e) {
                if ($attempt > 0) return 0;
                if (strpos($e->getMessage(), 'Duplicate') !== false) {
                    $slug = $baseSlug . '-' . time();
                    $attempt++;
                } else {
                    return 0;
                }
            }
        }
    }

    /** Delete a predefined tag by id. */
    public function deleteNewsTag($id) {
        $id = (int) $id;
        if ($id <= 0) return false;
        try {
            $stmt = $this->db->prepare("DELETE FROM news_tags WHERE id = ?");
            $stmt->execute(array($id));
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Suggest tags from title and content (analyze and suggest). Merges with existing keywords.
     * @param string $title News title
     * @param string $shortdesc Short content
     * @param string $content Full content
     * @param string $existingKeywords Comma-separated existing tags/keywords
     * @return string Comma-separated suggested tags (merge of existing + from content)
     */
    public function suggestTagsFromContent($title, $shortdesc = '', $content = '', $existingKeywords = '') {
        $existing = array_filter(array_map('trim', explode(',', $existingKeywords)));
        $text = $title . ' ' . $shortdesc . ' ' . $content;
        $text = strip_tags($text);
        $text = preg_replace('/[^\p{L}\p{N}\s\-]/u', ' ', $text);
        $words = preg_split('/[\s\-]+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
        $stop = array('the', 'and', 'for', 'are', 'but', 'not', 'you', 'all', 'can', 'had', 'her', 'his', 'was', 'one', 'our', 'out', 'has', 'have', 'this', 'that', 'with', 'from', 'they', 'been', 'were', 'what', 'when', 'where', 'which', 'who', 'will', 'your', 'said', 'each', 'she', 'how', 'their', 'there', 'would', 'about', 'into', 'than', 'them', 'these', 'some', 'then', 'only', 'other', 'more', 'most', 'such', 'just', 'also');
        $seen = array();
        foreach ($words as $w) {
            $w = trim($w);
            if ($w === '' || mb_strlen($w) < 2) continue;
            $lower = mb_strtolower($w);
            if (in_array($lower, $stop, true)) continue;
            if (isset($seen[$lower])) continue;
            $seen[$lower] = $w;
        }
        $fromContent = array_slice(array_values($seen), 0, 12);
        $predefined = $this->getNewsTags();
        foreach ($predefined as $t) {
            $tagName = trim($t['name']);
            if ($tagName === '') continue;
            if (stripos($text, $tagName) !== false && !in_array($tagName, $existing, true) && !in_array($tagName, $fromContent, true)) {
                $fromContent[] = $tagName;
            }
        }
        $combined = array_unique(array_merge($existing, $fromContent));
        return implode(', ', array_slice($combined, 0, 20));
    }

    /**
     * Get trending tags for "आजको चर्चामा": recently used tags from news keywords (comma/semicolon separated).
     * Tags are ordered by most recent use first (newest news first). Fallback: category names from recent news.
     * @param int $limit max tags to return
     * @return array of tag strings (each trimmed, non-empty)
     */
    public function getTrendingTagsFromNews($limit = 10) {
        $limit = max(1, min(50, (int) $limit));
        $tagOrder = array();
        $tagSeen = array();
        $excludeTag = function ($p) {
            if (!function_exists('wpImportIsExcludedTrendingTag')) {
                require_once __DIR__ . '/wordpress_import.php';
            }
            return wpImportIsExcludedTrendingTag($p);
        };
        try {
            // Prefer real halchal categories from recent posts (not WP layout keywords).
            $stmt = $this->db->query(
                "SELECT c.cat01category FROM " . NEWS . " n "
                . "INNER JOIN " . NEWS_CAT . " c ON c.cat01id = n.n01type "
                . "WHERE n.scheduled = 0 AND n.n01draft = 0 "
                . "ORDER BY n.mytime DESC LIMIT 120"
            );
            while ($stmt && ($row = $stmt->fetch(PDO::FETCH_ASSOC))) {
                $cat = isset($row['cat01category']) ? trim((string) $row['cat01category']) : '';
                if ($cat === '' || isset($tagSeen[$cat]) || $excludeTag($cat)) {
                    continue;
                }
                $tagSeen[$cat] = true;
                $tagOrder[] = $cat;
            }
            if (count($tagOrder) >= $limit) {
                return array_slice($tagOrder, 0, $limit);
            }
            // Supplement with sanitized keywords when needed.
            $this->ensureNewsKeywordColumn();
            $stmt = $this->db->prepare("SELECT keyword FROM " . NEWS . " WHERE scheduled = 0 AND n01draft = 0 ORDER BY mytime DESC LIMIT 200");
            $stmt->execute();
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $kw = isset($row['keyword']) ? trim((string) $row['keyword']) : '';
                if ($kw === '') {
                    continue;
                }
                if (function_exists('wpSanitizeImportedKeyword')) {
                    $kw = wpSanitizeImportedKeyword($kw);
                }
                if ($kw === '') {
                    continue;
                }
                $parts = preg_split('/[\s,;|]+/u', $kw, -1, PREG_SPLIT_NO_EMPTY);
                foreach ($parts as $p) {
                    $p = trim($p);
                    if ($p === '' || mb_strlen($p) < 2 || isset($tagSeen[$p]) || $excludeTag($p)) {
                        continue;
                    }
                    $tagSeen[$p] = true;
                    $tagOrder[] = $p;
                    if (count($tagOrder) >= $limit) {
                        return $tagOrder;
                    }
                }
            }
            return array_slice($tagOrder, 0, $limit);
        } catch (Exception $e) {
            return array();
        }
    }

    /**
     * Get recent news for "अपडेट" banner (title + link).
     * @param int $limit max posts
     * @return array of array('title'=>'','url'=>'','uin'=>'','posted_on'=>'')
     */
    public function getRecentUpdatesForBanner($limit = 5) {
        $limit = max(1, min(20, (int) $limit));
        try {
            $stmt = $this->db->prepare("SELECT n01title, uin, posted_on FROM " . NEWS . " WHERE scheduled = 0 AND n01draft = 0" . $this->newsOrderBySql() . " LIMIT " . $limit);
            $stmt->execute();
            $out = array();
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $out[] = array(
                    'title' => isset($row['n01title']) ? self::fixNepaliMojibake(stripslashes($row['n01title'])) : '',
                    'url' => SITE_URL . 'news-details/' . $row['uin'] . '/' . (isset($row['posted_on']) ? $row['posted_on'] : ''),
                    'uin' => isset($row['uin']) ? $row['uin'] : '',
                    'posted_on' => isset($row['posted_on']) ? $row['posted_on'] : ''
                );
            }
            return $out;
        } catch (Exception $e) {
            return array();
        }
    }

    /** Ensure news category table has SEO columns for Google. */
    public function ensureCategorySeoColumns() {
        try {
            foreach (array('meta_description' => 'VARCHAR(500) NULL DEFAULT NULL', 'meta_keywords' => 'VARCHAR(500) NULL DEFAULT NULL') as $col => $def) {
                $chk = $this->db->query("SHOW COLUMNS FROM " . NEWS_CAT . " LIKE '" . $col . "'");
                if ($chk && $chk->rowCount() == 0) {
                    $this->db->exec("ALTER TABLE " . NEWS_CAT . " ADD COLUMN " . $col . " " . $def);
                }
            }
        } catch (Exception $e) {
            // ignore
        }
    }

    /** Extra Contact Us (p01pages id=2) fields for footer layout. */
    public function ensureContactPageColumns() {
        try {
            $cols = array(
                'footer_org_name' => "VARCHAR(150) NOT NULL DEFAULT ''",
                'footer_chairperson' => "VARCHAR(100) NOT NULL DEFAULT ''",
                'footer_editor' => "VARCHAR(100) NOT NULL DEFAULT ''",
                'footer_company_reg' => "VARCHAR(80) NOT NULL DEFAULT ''",
                'footer_ad_email' => "VARCHAR(200) NOT NULL DEFAULT ''",
                'footer_ad_contact' => "VARCHAR(120) NOT NULL DEFAULT ''",
                'p01tiktok' => "VARCHAR(200) NOT NULL DEFAULT ''",
            );
            foreach ($cols as $col => $def) {
                $chk = $this->db->query("SHOW COLUMNS FROM p01pages LIKE '" . $col . "'");
                if ($chk && $chk->rowCount() == 0) {
                    $this->db->exec("ALTER TABLE p01pages ADD COLUMN " . $col . " " . $def);
                }
            }
        } catch (Exception $e) {
            // ignore
        }
    }

    /** Build full social URL from admin path fragment or full URL. */
    public static function socialProfileUrl($value, $base) {
        $value = trim((string) $value);
        if ($value === '' || $value === '#') {
            return '';
        }
        if (preg_match('#^https?://#i', $value)) {
            return $value;
        }
        return rtrim($base, '/') . '/' . ltrim($value, '/');
    }

    /** Ensure news category table has parent_id for subcategories. */
    public function ensureCategoryParentColumn() {
        try {
            $chk = $this->db->query("SHOW COLUMNS FROM " . NEWS_CAT . " LIKE 'parent_id'");
            if ($chk && $chk->rowCount() == 0) {
                $this->db->exec("ALTER TABLE " . NEWS_CAT . " ADD COLUMN parent_id INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0=top-level' AFTER cat01id");
                $this->db->exec("ALTER TABLE " . NEWS_CAT . " ADD KEY parent_id (parent_id)");
            }
        } catch (Exception $e) {
            // ignore
        }
    }

    /** Category id plus all descendant subcategory ids (for listing news on parent pages). */
    public function getCategoryDescendantIds($catId) {
        $catId = (int) $catId;
        if ($catId <= 0) {
            return array();
        }
        $this->ensureCategoryParentColumn();
        $ids = array($catId);
        try {
            $stmt = $this->db->prepare('SELECT cat01id FROM ' . NEWS_CAT . ' WHERE parent_id = ?');
            $stmt->execute(array($catId));
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $childId = (int) $row['cat01id'];
                $ids = array_merge($ids, $this->getCategoryDescendantIds($childId));
            }
        } catch (Exception $e) {
            // ignore
        }
        return array_values(array_unique(array_filter($ids, function ($id) {
            return (int) $id > 0;
        })));
    }

    /** Count news in a category and all its subcategories. */
    public function countNewsInCategoryTree($catId, array $extra = array()) {
        $catIds = $this->getCategoryDescendantIds($catId);
        if (empty($catIds)) {
            return 0;
        }
        $params = $catIds;
        $where = 'n01type IN (' . implode(',', array_fill(0, count($catIds), '?')) . ')';
        $filters = array_merge(array('n01draft' => 0, 'scheduled' => 0), $extra);
        foreach ($filters as $key => $val) {
            $where .= ' AND ' . preg_replace('/[^a-z0-9_]/i', '', $key) . ' = ?';
            $params[] = $val;
        }
        try {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM ' . NEWS . ' WHERE ' . $where);
            $stmt->execute($params);
            return (int) $stmt->fetchColumn();
        } catch (Exception $e) {
            return 0;
        }
    }

    /**
     * Select news for a category and its subcategories.
     * $limit: [offset, count] or null for no limit.
     */
    public function selectNewsInCategoryTree($catId, array $extra = array(), $limit = null) {
        $catIds = $this->getCategoryDescendantIds($catId);
        if (empty($catIds)) {
            return false;
        }
        $params = $catIds;
        $where = 'n01type IN (' . implode(',', array_fill(0, count($catIds), '?')) . ')';
        foreach ($extra as $key => $val) {
            $where .= ' AND ' . preg_replace('/[^a-z0-9_]/i', '', $key) . ' = ?';
            $params[] = $val;
        }
        $sql = 'SELECT * FROM ' . NEWS . ' WHERE ' . $where . $this->newsOrderBySql();
        if (is_array($limit) && count($limit) >= 2) {
            $sql .= ' LIMIT ' . (int) $limit[0] . ', ' . (int) $limit[1];
        }
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (Exception $e) {
            return false;
        }
    }

    /** Get breadcrumb path for a category (root to leaf). Returns array of category rows. */
    public function getCategoryBreadcrumb($catId) {
        $path = array();
        $id = (int) $catId;
        while ($id > 0) {
            $row = $this->getDataByField(NEWS_CAT, 'cat01id', $id);
            if (!$row) break;
            array_unshift($path, $row);
            $id = isset($row['parent_id']) ? (int) $row['parent_id'] : 0;
        }
        return $path;
    }

    /** Get news categories for menu: top-level with menu=1, each with 'children' (subcategories with menu=1). */
    public function getNewsCategoriesForMenu() {
        $this->ensureCategoryParentColumn();
        $all = $this->db->query("SELECT * FROM " . NEWS_CAT . " WHERE menu = 1 ORDER BY menu_order ASC, cat01id ASC")->fetchAll(PDO::FETCH_ASSOC);
        $byParent = array();
        foreach ($all as $row) {
            $pid = isset($row['parent_id']) ? (int) $row['parent_id'] : 0;
            if (!isset($byParent[$pid])) $byParent[$pid] = array();
            $byParent[$pid][] = $row;
        }
        return array('top' => isset($byParent[0]) ? $byParent[0] : array(), 'by_parent' => $byParent);
    }

    /** Build category meta description from title (and optional eng_title), max ~155 chars. */
    public static function buildMetaDescriptionFromCategory($title, $engTitle = '') {
        $title = trim(strip_tags($title));
        $eng = trim(strip_tags($engTitle));
        $max = 155;
        if (mb_strlen($title) >= $max) return mb_substr($title, 0, $max - 1) . '…';
        if ($eng !== '' && $title !== $eng) {
            $combined = $title . ' — ' . $eng . ' news, articles, Nepal';
            if (function_exists('mb_strlen')) {
                if (mb_strlen($combined) <= $max) return $combined;
                return mb_substr($combined, 0, $max - 1) . '…';
            }
            if (strlen($combined) <= $max) return $combined;
            return substr($combined, 0, $max - 1) . '…';
        }
        return $title . (mb_strlen($title) + 6 <= $max ? ' — समाचार' : '');
    }

    /** Suggest meta keywords from category title and eng_title. */
    public static function suggestKeywordsFromCategory($title, $engTitle = '') {
        $title = trim(strip_tags($title));
        $eng = trim(strip_tags($engTitle));
        $parts = array_filter(preg_split('/[\s,\/]+/u', $title . ' ' . $eng, -1, PREG_SPLIT_NO_EMPTY));
        $combined = array_unique(array_merge($parts, array('news', 'Nepal', 'समाचार')));
        return implode(', ', array_slice($combined, 0, 12));
    }

    /** Get live video URL for a news (empty if not set) */
    public function getLiveVideoUrl($newsId) {
        $this->ensureLiveNewsTables();
        $newsId = (int) $newsId;
        if ($newsId <= 0) return '';
        try {
            $stmt = $this->db->prepare("SELECT live_video_url FROM live_news WHERE news_id = ?");
            $stmt->execute(array($newsId));
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ? (string) $row['live_video_url'] : '';
        } catch (Exception $e) {
            return '';
        }
    }

    /** Save live video URL for a news */
    public function setLiveVideoUrl($newsId, $url) {
        $this->ensureLiveNewsTables();
        $newsId = (int) $newsId;
        if ($newsId <= 0) return;
        $url = trim((string) $url);
        try {
            $stmt = $this->db->prepare("INSERT INTO live_news (news_id, live_video_url) VALUES (?, ?) ON DUPLICATE KEY UPDATE live_video_url = VALUES(live_video_url)");
            $stmt->execute(array($newsId, $url));
        } catch (Exception $e) {
            // ignore
        }
    }

    /** Get timeline updates for a live news (newest first) */
    public function getLiveNewsUpdates($newsId) {
        $this->ensureLiveNewsTables();
        $newsId = (int) $newsId;
        if ($newsId <= 0) return array();
        try {
            $stmt = $this->db->prepare("SELECT id, update_text, created_at FROM live_news_updates WHERE news_id = ? ORDER BY id DESC");
            $stmt->execute(array($newsId));
            $out = array();
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $out[] = array(
                    'id' => (int) $row['id'],
                    'text' => $row['update_text'],
                    'created_at' => $row['created_at']
                );
            }
            return $out;
        } catch (Exception $e) {
            return array();
        }
    }

    /** Add one live update; optionally save live_video_url. Returns new list of updates. */
    public function addLiveNewsUpdate($newsId, $updateText, $liveVideoUrl = '') {
        $this->ensureLiveNewsTables();
        $newsId = (int) $newsId;
        if ($newsId <= 0) return array();
        $updateText = trim((string) $updateText);
        if ($updateText === '') return $this->getLiveNewsUpdates($newsId);
        try {
            $stmt = $this->db->prepare("INSERT INTO live_news_updates (news_id, update_text) VALUES (?, ?)");
            $stmt->execute(array($newsId, $updateText));
            if ($liveVideoUrl !== '') {
                $this->setLiveVideoUrl($newsId, $liveVideoUrl);
            }
        } catch (Exception $e) {
            // ignore
        }
        return $this->getLiveNewsUpdates($newsId);
    }

    /** Delete a single live update; only if it belongs to the given news (for security). Returns new list. */
    public function deleteLiveNewsUpdate($updateId, $newsId) {
        $this->ensureLiveNewsTables();
        $updateId = (int) $updateId;
        $newsId = (int) $newsId;
        if ($updateId <= 0 || $newsId <= 0) return $this->getLiveNewsUpdates($newsId);
        try {
            $stmt = $this->db->prepare("DELETE FROM live_news_updates WHERE id = ? AND news_id = ?");
            $stmt->execute(array($updateId, $newsId));
        } catch (Exception $e) {
            // ignore
        }
        return $this->getLiveNewsUpdates($newsId);
    }

    /** Delete all live updates for a news (clear timeline). Returns empty list. */
    public function deleteAllLiveNewsUpdates($newsId) {
        $this->ensureLiveNewsTables();
        $newsId = (int) $newsId;
        if ($newsId <= 0) return array();
        try {
            $stmt = $this->db->prepare("DELETE FROM live_news_updates WHERE news_id = ?");
            $stmt->execute(array($newsId));
        } catch (Exception $e) {
            // ignore
        }
        return $this->getLiveNewsUpdates($newsId);
    }

    /** Convert YouTube or Facebook live URL to embed URL (empty if not supported) */
    public static function getLiveVideoEmbedUrl($url) {
        $url = trim((string) $url);
        if ($url === '') return '';
        if (preg_match('#(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/live/)([a-zA-Z0-9_-]+)#', $url, $m)) {
            return 'https://www.youtube.com/embed/' . $m[1] . '?autoplay=0';
        }
        if (preg_match('#facebook\.com/#', $url) || preg_match('#fb\.watch/#', $url) || preg_match('#fbwat\.ch/#', $url)) {
            return 'https://www.facebook.com/plugins/video.php?href=' . rawurlencode($url) . '&width=560&show_text=false';
        }
        return '';
    }

    /* end of news   */

    public function getImagesByType($type) {
        return false;
    }

    public function getVideo() {
        $result = $this->db->query("select * from v01video order by uin desc limit 0,5");
        return $result;
    }

    public function getTextLimit($image, $desc, $text_limit, $wtext_limit) {

        if ($image != "") {
            $shortdesc = substr(strip_tags($desc), 0, $text_limit);
        } else {
            $shortdesc = substr(strip_tags($desc), 0, $wtext_limit);
        }
        $stringCut = substr($shortdesc, 0, strrpos($shortdesc, ' '));
        return $stringCut;
    }

    public function getNepaliDate($date) {
        $cal = new Nepali_Calendar();
        list($year, $month, $day) = explode('-', $date);
        $day_sec = ($cal->eng_to_nep($year, $month, $day));
        return $day_sec;
    }


    /** True when an ad row is published and has an image or embed code. */
    public function adRowHasContent(array $row) {
        $img = isset($row['a01image']) ? trim((string) $row['a01image']) : '';
        if ($img !== '') {
            return true;
        }
        $code = '';
        if (isset($row['a01code'])) {
            $code = trim((string) $row['a01code']);
        } elseif (isset($row['code'])) {
            $code = trim((string) $row['code']);
        }
        if ($code === '') {
            return false;
        }
        return trim(strip_tags(html_entity_decode($code, ENT_QUOTES | ENT_HTML5, 'UTF-8'))) !== '';
    }

    /**
     * Active ads (display_ad = 1) with renderable image or code.
     * $limit: [offset, count]; $level: optional slot filter.
     */
    public function fetchActiveAdvertisements($type, $limit, $level = null) {
        $cond = array('cat_id' => (int) $type, 'display_ad' => 1);
        if ($level !== null) {
            $cond['level'] = $level;
        }
        $result = $this->select('a01ad', '*', $cond, array('position' => 'asc'), $limit);
        if (!$result || $result->rowCount() < 1) {
            return array();
        }
        $rows = array();
        while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
            if ($this->adRowHasContent($row)) {
                $rows[] = $row;
            }
        }
        return $rows;
    }

    /** Active ads for a position (Ordering) — used for homepage sidebar slot #1. */
    public function fetchActiveAdvertisementsByPosition($type, $position, $limit = 1, $clientId = null) {
        $cond = array(
            'cat_id' => (int) $type,
            'display_ad' => 1,
            'position' => max(1, (int) $position),
        );
        if ($clientId !== null && (int) $clientId > 0) {
            $cond['client_id'] = (int) $clientId;
        }
        $lim = max(1, (int) $limit);
        $result = $this->select('a01ad', '*', $cond, array('position' => 'asc', 'uin' => 'desc'), array(0, $lim));
        if (!$result || $result->rowCount() < 1) {
            return array();
        }
        $rows = array();
        while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
            if ($this->adRowHasContent($row)) {
                $rows[] = $row;
            }
        }
        return $rows;
    }

    /** Ad category id for homepage sidebar (legacy default 3). */
    public function getHomepageSidebarAdCategoryId() {
        $id = (int) $this->getSiteSetting('homepage_sidebar_ad_cat_id', '0');
        if ($id > 0) {
            return $id;
        }
        foreach (array('Sidebar', 'Side', 'Home Sidebar', 'Gallery', 'Gallery Ad') as $name) {
            $row = $this->getDataByField('ad_cat', 'cat01category', $name);
            if ($row && !empty($row['cat01id'])) {
                return (int) $row['cat01id'];
            }
        }
        return 3;
    }

    /**
     * Sidebar ad for main grid — prefers Ordering N (default 1).
     * Falls back when DB still has position 0 (legacy rows) or first Side Bar ad.
     */
    public function getHomepageSidebarAdRow($position = 1) {
        $position = max(1, (int) $position);
        $sidebarCatId = 3;
        $catIds = array_unique(array_filter(array(
            (int) $this->getHomepageSidebarAdCategoryId(),
            $sidebarCatId,
        )));

        foreach ($catIds as $catId) {
            $catId = (int) $catId;
            $rows = $this->fetchActiveAdvertisementsByPosition($catId, $position, 1, null);
            if (!empty($rows)) {
                return $rows[0];
            }
            if ($position === 1) {
                $rows = $this->fetchActiveAdvertisementsByPosition($catId, 0, 1, null);
                if (!empty($rows)) {
                    return $rows[0];
                }
            }
            if ($catId === $sidebarCatId) {
                $rows = $this->fetchActiveAdvertisements($catId, array(0, 1), null);
                if (!empty($rows)) {
                    return $rows[0];
                }
            }
        }

        return null;
    }

    public function hasHomepageSidebarAd($position = 1) {
        return $this->getHomepageSidebarAdRow($position) !== null;
    }

    /** Render one full-height sidebar ad beside slider/tabs (Ordering 1). */
    public function renderHomepageSidebarAd($position = 1, $div_class = 'halchal-sidebar-ad-block') {
        $row = $this->getHomepageSidebarAdRow($position);
        if (!$row) {
            return false;
        }
        echo '<aside class="halchal-sidebar-ad-slot" aria-label="विज्ञापन">';
        $this->echoAdvertisementBlock($row, $div_class);
        echo '</aside>';
        return true;
    }

    public function hasActiveAdvertisement($type, $limit, $level = null) {
        return count($this->fetchActiveAdvertisements($type, $limit, $level)) > 0;
    }

    protected function getAdvertisementAltText() {
        $siteTitle = $this->getSiteSetting('site_title', '');
        return $siteTitle !== '' ? $siteTitle . ' Advertisement' : 'Advertisement';
    }

    public function getAdvertisementClickUrl(array $row) {
        $url = isset($row['a01url']) ? trim((string) $row['a01url']) : '';
        if ($url === '' || $url === '#') {
            return '';
        }
        if (preg_match('/^https?:\/\//i', $url) || (isset($url[0]) && $url[0] === '/')) {
            return $url;
        }
        return filter_var($url, FILTER_VALIDATE_URL) ? $url : '';
    }

    public function getAdvertisementTitle(array $row) {
        return isset($row['a01title']) ? trim(strip_tags((string) $row['a01title'])) : '';
    }

    protected function echoAdvertisementMedia(array $row, $imgExtraAttrs = '') {
        $alt = htmlspecialchars($this->getAdvertisementAltText(), ENT_QUOTES, 'UTF-8');
        $img = isset($row['a01image']) ? trim((string) $row['a01image']) : '';
        if ($img !== '') {
            $src = htmlspecialchars(UPLOADS . 'advertise/' . $img, ENT_QUOTES, 'UTF-8');
            echo '<img alt="' . $alt . '" src="' . $src . '"' . $imgExtraAttrs . '>';
            return;
        }
        $code = isset($row['a01code']) ? $row['a01code'] : (isset($row['code']) ? $row['code'] : '');
        echo html_entity_decode((string) $code, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    protected function echoAdvertisementBlock(array $row, $div_class, $imgExtraAttrs = '') {
        $url = $this->getAdvertisementClickUrl($row);
        $title = $this->getAdvertisementTitle($row);
        echo '<div class="' . htmlspecialchars($div_class, ENT_QUOTES, 'UTF-8') . '">';
        if ($url !== '') {
            $titleAttr = $title !== '' ? ' title="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '"' : '';
            echo '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"' . $titleAttr . ' target="_blank" rel="noopener sponsored">';
        }
        $this->echoAdvertisementMedia($row, $imgExtraAttrs);
        if ($url !== '') {
            echo '</a>';
        }
        echo '</div>';
    }

    /** Homepage banner strip: wrapper only when an active ad exists. */
    public function renderHomepageBannerBlock($type, $limit, $wrapperClass = 'bg-light-gray padding margin-top margin-bottom') {
        if (!$this->hasActiveAdvertisement($type, $limit)) {
            return;
        }
        echo '<div class="' . htmlspecialchars($wrapperClass, ENT_QUOTES, 'UTF-8') . '">';
        $this->getBannerSimple($type, $limit, 'ad-full-width');
        echo '</div>';
    }

    public function getAdvertisement($type, $limit, $level, $div_class) {
        $rows = $this->fetchActiveAdvertisements($type, $limit, $level);
        if (empty($rows)) {
            return;
        }
        echo '<div class="row">';
        foreach ($rows as $row) {
            echo '<div class="col-md-' . (int) $row['col'] . '">';
            $this->echoAdvertisementBlock($row, $div_class);
            echo '</div>';
        }
        echo '</div>';
    }

    public function getAdWithoutCol($type, $limit, $level, $div_class) {
        foreach ($this->fetchActiveAdvertisements($type, $limit, $level) as $row) {
            $this->echoAdvertisementBlock($row, $div_class);
        }
    }

    public function getAdSimple($type, $limit, $div_class) {
        foreach ($this->fetchActiveAdvertisements($type, $limit) as $row) {
            // No fixed width/height — use natural image size (CSS max-width: 100%)
            $this->echoAdvertisementBlock($row, $div_class);
        }
    }

    public function getAdSide($type, $limit, $div_class) {
        foreach ($this->fetchActiveAdvertisements($type, $limit) as $row) {
            $this->echoAdvertisementBlock($row, $div_class);
        }
    }

    public function getBannerSimple($type, $limit, $div_class) {
        foreach ($this->fetchActiveAdvertisements($type, $limit) as $row) {
            $this->echoAdvertisementBlock($row, $div_class);
        }
    }

    /** Ensure "Popup" exists in ad_cat and return its cat01id for use as advertisement position. */
    public function ensurePopupAdCategory() {
        try {
            $row = $this->getDataByField('ad_cat', 'cat01category', 'Popup');
            if ($row && !empty($row['cat01id'])) {
                return (int) $row['cat01id'];
            }
            $this->db->exec("INSERT INTO ad_cat (cat01category) VALUES ('Popup')");
            return (int) $this->db->lastInsertId();
        } catch (Exception $e) {
            return 0;
        }
    }

    /** Get one active popup ad (position = Popup, display_ad = 1). Returns row or null. */
    public function getPopupAd() {
        $popup_cat_id = $this->ensurePopupAdCategory();
        if ($popup_cat_id <= 0) return null;
        try {
            $stmt = $this->db->prepare("SELECT * FROM a01ad WHERE cat_id = ? AND display_ad = 1 ORDER BY position ASC LIMIT 1");
            $stmt->execute(array($popup_cat_id));
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return ($row && $this->adRowHasContent($row)) ? $row : null;
        } catch (Exception $e) {
            return null;
        }
    }

    function Convert_EngYearToNep($day) {
//echo $day;

        switch ($day) {
            case '1':
                $day = "१";
                break;

            case '2':
                $day = "२";
                break;

            case '3':
                $day = "३";
                break;

            case '4':
                $day = "४";
                break;

            case '5':
                $day = "५";
                break;

            case '6':
                $day = "६";
                break;

            case '7':
                $day = "७";
                break;
            case '8':
                $day = "८";
                break;

            case '9':
                $day = "९";
                break;

            case '0':
                $day = "०";
                break;
            case ':':
                $day = ':';

//$day=$day;
        }
        return $day;
    }

    function prepare_Eng_to_Nep($day) {
        $result = ' ';
        $arr_chars = str_split($day);
//var_dump($arr_chars);
        foreach ($arr_chars as $arr_char) {
            $result .= $this->Convert_EngYearToNep($arr_char);
        }
        return $result;
    }

    /**
     * 12-hour clock with AM/PM and Nepali numerals (e.g. ७:३६ PM).
     *
     * @param string|int $timeInput Time string (H:i:s), datetime, or unix timestamp
     * @param bool $withSeconds Include :ss
     */
    function formatTimeNepali12($timeInput, $withSeconds = false) {
        if ($timeInput === null || $timeInput === '') {
            return '';
        }
        if (is_numeric($timeInput)) {
            $ts = (int) $timeInput;
        } else {
            $raw = trim((string) $timeInput);
            $ts = strtotime($raw);
            if ($ts === false && preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $raw)) {
                $ts = strtotime('today ' . $raw);
            }
        }
        if ($ts === false) {
            return '';
        }
        $format = $withSeconds ? 'g:i:s A' : 'g:i A';
        return $this->prepare_Eng_to_Nep(date($format, $ts));
    }

    function convertNepaliUnicode($str) {
        $str = strval($str);
        $array = array(0 => '०', 1 => '१', 2 => '२', 3 => '३', 4 => '४', 5 => '५', 6 => '६', 7 => '७', 8 => '८', 9 => '९');
        $utf = "";
        $cnt = strlen($str);
        for ($i = 0; $i < $cnt; $i++) {
            if (!isset($array[$str[$i]])) {
                $utf .= $str[$i];
            } else
                $utf .= $array[$str[$i]];
        }
        return $utf;
    }

    /**
     * Search published news for admin in-content "related news" picker.
     *
     * @return array<int, array{id:int,title:string,url:string,thumb:string}>
     */
    public function searchNewsForRelatedPicker($query, $excludeId = 0, $limit = 20) {
        $excludeId = (int) $excludeId;
        $limit = max(5, min(30, (int) $limit));
        $query = trim((string) $query);

        $sql = 'SELECT uin, n01title, posted_on, n01image FROM ' . NEWS
            . ' WHERE n01draft = 0 AND scheduled = 0';
        $params = array();
        if ($excludeId > 0) {
            $sql .= ' AND uin != ?';
            $params[] = $excludeId;
        }
        if ($query !== '') {
            $sql .= ' AND n01title LIKE ?';
            $params[] = '%' . $query . '%';
        }
        $sql .= ' ORDER BY mytime DESC, uin DESC LIMIT ' . $limit;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $items = array();
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $thumb = '';
            if (!empty($row['n01image'])) {
                $thumb = $this->getNewsImagePublicUrl($row['n01image'], 'thumb350');
            }
            $items[] = array(
                'id' => (int) $row['uin'],
                'title' => self::fixNepaliMojibake(stripslashes($row['n01title'])),
                'url' => SITE_URL . 'news-details/' . $row['uin'] . '/' . $row['posted_on'],
                'thumb' => $thumb,
            );
        }
        return $items;
    }

    function relatedNewsForJson($type, $id) {
        $type = (int) $type;
        $stmt = $this->db->prepare(
            'SELECT * FROM n01news WHERE n01type = ? AND scheduled = 0 AND n01draft = 0 ORDER BY mytime DESC LIMIT 5'
        );
        $stmt->execute(array($type));
        return $stmt;
    }

    function PageMe($url, $order, $perpage, $sql, $class, $p) {
        $cnt = $this->countRow($this->db->query($sql));
        if ($cnt > 0) {
            //resultset
            $pageNum = !empty($p) ? $p : 1;
            $pageNum = $pageNum < 1 ? 1 : $pageNum;
            $maxPage = ceil($cnt / $perpage);
            $pageNum = $pageNum > $maxPage ? $maxPage : $pageNum;
            $offset = ($pageNum - 1) * $perpage;
            $sql .=!empty($order) ? " " . $order : "";
            $sql = $sql . " LIMIT $offset, $perpage ";
            $res = $this->db->query($sql);

            //link set	
            $aend = "";
            $pageStart = ($pageNum > 5) ? $pageNum - 5 : 1;
            $pageEnd = ($pageNum > ($maxPage - 5)) ? $maxPage : $pageNum + 5;
            if ($pageNum > 1) {
                $page = 1;
                $nav[] = "<li><a href=\"$url&per=$perpage&p=$page/\" class=\"$class\">First</a></li>";
                $page = $pageNum - 1;
                $nav[] = "<li><a href=\"$url&per=$perpage&p=$page/\" class=\"$class\">Previous</a></li>";
            }

            ($pageNum > 6) ? $nav[] = " <li class='active'><a href=''>  ... </a></li> " : "";

            for ($page = $pageStart; $page <= $pageEnd; $page++) {
                $nav[] = ($page == $pageNum) ? "<li class='active'><a href=''> $page </a></li>" : "<li><a href=\"$url&per=$perpage&p=$page/\" class=\"$class\">" . $page . "</a>";
            }

            ($pageNum > ($maxPage - 6)) ? "" : $nav[] = " <li><a href=\"$url?per=$perpage&p=$page/\" class=\"$class\"> ...</a></li> ";

            if ($pageNum < $maxPage) {
                $page = $pageNum + 1;
                $nav[] = "<li><a href=\"$url&per=$perpage&p=$page/\" class=\"$class\">Next</a><li>";
                $page = $maxPage;
                $nav[] = "<li><a href=\"$url&per=$perpage&p=$page/\" class=\"$class\">Last</a></li>";
            }

            $ref = array($offset + 1, $offset + $perpage, $cnt);

            return array($res, $nav, $ref);
        } else
            return;
    }

    public function storeUser($gcm_regid) {
        $gcm_regid = trim((string) $gcm_regid);
        if ($gcm_regid === '') {
            return false;
        }
        $stmt = $this->db->prepare('INSERT INTO gcm_users (gcm_regid, created_at) VALUES (?, NOW())');
        if (!$stmt->execute(array($gcm_regid))) {
            return false;
        }
        $id = (int) $this->db->lastInsertId();
        $result = $this->select('gcm_users', '*', array('id' => $id));
        return ($result && $result->rowCount() > 0) ? $result->fetch(PDO::FETCH_ASSOC) : false;
    }

    public function storeAPNUser($apn_regid) {
        $apn_regid = trim((string) $apn_regid);
        if ($apn_regid === '') {
            return false;
        }
        $stmt = $this->db->prepare('INSERT INTO apn_users (apn_id, created_at) VALUES (?, NOW())');
        if (!$stmt->execute(array($apn_regid))) {
            return false;
        }
        $id = (int) $this->db->lastInsertId();
        $result = $this->select('apn_users', '*', array('id' => $id));
        return ($result && $result->rowCount() > 0) ? $result->fetch(PDO::FETCH_ASSOC) : false;
    }

    public function getAPNUser($id) {
        $result = $this->select('apn_users', '*', array('apn_id' => $id));
        return ($result && $result->rowCount() > 0) ? $result->fetch(PDO::FETCH_ASSOC) : false;
    }

    function getNewsByCatJson($catid, $start = 0) {

        $cal = new Nepali_Calendar();
        $limit = $start + 40;
        $i = 0;
        $r = 0;

        if ($catid != 30) {

            $res_data = $this->select("n01news", "*", array("n01type" => $catid, "scheduled" => 0, "n01draft" => 0), array("mytime" => "desc"), array($start, 40));
        } else {

            $res_data = $this->select("n01news", "*", array("scheduled" => 0, "n01draft" => 0), array("mytime" => "desc"), array($start, 40));
        }



        if ($res_data && $res_data->rowCount() > 0) {

            while ($row_data = $res_data->fetch()) {

                $r_data = array();
                $res_related = $this->relatedNewsForJson($row_data['n01type'], $row_data['uin']);


                list($y, $m, $d) = explode('-', $row_data['posted_on']);
                $ex = ($cal->eng_to_nep($y, $m, $d));
                $date = $this->convertNepaliUnicode($ex['year']) . " " . $ex['nmonth'] . " " . $this->convertNepaliUnicode($ex['date']) . " " . $ex['day'];
                $short_desc = substr(strip_tags(stripslashes($row_data['n01desc'])), 0, 300);
                $desc = substr($short_desc, 0, strrpos($short_desc, ' '));

                $ret[$i]['title'] = self::fixNepaliMojibake(stripslashes($row_data['n01title']));
                $ret[$i]['sub_title'] = self::fixNepaliMojibake(stripslashes($row_data['sub_title']));
                $ret[$i]['reporter'] = 'test'; //html_entity_decode($row_data['posted_by']);
                $ret[$i]['desc'] = self::fixNepaliMojibake(html_entity_decode(strip_tags(stripslashes($row_data['n01desc']))));
                $ret[$i]['date'] = $date;
                $ret[$i]['time'] = $this->formatTimeNepali12($row_data['mytime'], false);
                $ret[$i]['image_url'] = NEWS_IMAGE . $row_data['n01image'];
                $ret[$i]['link'] = SITE_URL . 'news-details/' . $row_data['uin'] . '/' . $row_data['posted_on'] . '';
                $ret[$i]['load_more'] = rtrim(SITE_URL, '/') . '/get-newby-cat-json.php?cat_id=' . (int) $catid . '&start=' . (int) $limit;
                if ($catid != 30) {
                    while ($row_related = $res_related->fetch()):
                        $ret[$i]['related_news'][] = array(
                            'r_title' => self::fixNepaliMojibake(stripslashes($row_related['n01title'])),
                            'r_link' => SITE_URL . 'news-details/' . $row_related['uin'] . '/' . $row_related['posted_on']
                        );

                    //  $r_data['r_title'] = stripslashes($row_related ['n01title']);
                    // $r_data['r_link'] = SITE_URL.'news-details/'.$row_related['uin'].'/'.$row_related['posted_on'].'';
                    endwhile;
                }


                ++$i;
            }

            $return_array['news'] = $ret;
        } else {
            $return_array['news'] = 'No data found!!';
        }

//  var_dump($return_array);
        return json_encode($return_array);
    }

    function getNewsCatJson() {
        $i = 0;
        $retdata = array();
        $result = $this->select(NEWS_CAT, "*");
        if ($result) {
            while ($row = $result->fetch()) {
                $retdata[$i]['id'] = stripslashes($row['cat01id']);
                $retdata[$i]['category_name'] = self::fixNepaliMojibake(stripslashes($row['cat01category']));
                $retdata[$i]['link'] = rtrim(SITE_URL, '/') . '/get-newby-cat-json.php?cat_id=' . (int) $row['cat01id'];
                $i++;
            }
        }
        $json_array['category'] = $retdata;
        return json_encode($json_array);
    }

    function getWeekFaceJson() {
        $i = 0;
        $cal = new Nepali_Calendar();
        $result = $this->select(NEWS, "*", array("n01type" => 22), array("mytime" => "desc"));
        while ($row_data = $result->fetch()) {
            $res_related = $this->relatedNewsForJson($row_data['n01type'], $row_data['uin']);
            list($y, $m, $d) = explode('-', $row_data['posted_on']);
            $ex = ($cal->eng_to_nep($y, $m, $d));
            $date = $this->convertNepaliUnicode($ex['year']) . " " . $ex['nmonth'] . " " . $this->convertNepaliUnicode($ex['date']) . " " . $ex['day'];
            $desc = self::fixNepaliMojibake(html_entity_decode(strip_tags(stripslashes($row_data['n01desc']))));
            $doc = new DOMDocument();
            $doc->loadHTML(strip_tags(stripslashes($row_data['n01desc']), '<img>'));
            $xml = simplexml_import_dom($doc); // just to make xpath more simple
            $images = $xml->xpath('//img/@src');

            foreach ($images as $img) {
                $img_src = json_decode(json_encode($img->src), true);
                // echo '<pre>'; print_r(json_decode(json_encode($img->src),true));

                $ret[$i]['title'] = self::fixNepaliMojibake(stripslashes($row_data['n01title']));
                $ret[$i]['date'] = $date;
                $ret[$i]['time'] = $this->formatTimeNepali12($row_data['mytime'], false);
                $ret[$i]['desc'] = $desc;
                $ret[$i]['image_url'] = NEWS_IMAGE . $row_data['n01image'];
                $ret[$i]['other_images']['images'][] = $img->src;
                while ($row_related = $res_related->fetch()):
                    $ret[$i]['related_news'][] = array(
                        'r_title' => self::fixNepaliMojibake($row_related['n01title']),
                        'r_link' => SITE_URL . 'news-details/' . $row_related['uin'] . '/' . $row_related['posted_on']
                    );

                endwhile;
                $ret[$i]['link'] = SITE_URL . 'news-details/' . $row_data['uin'] . '/' . $row_data['posted_on'] . '';
            }
            $i++;
        }
        $json_array['data'] = $ret;
        return json_encode($json_array);
    }

    function curl_get_contents($url) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_HEADER, 0);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_URL, $url);
        $data = curl_exec($ch);
        curl_close($ch);
        return $data;
    }
    
     public function getDivNews($limit, $n_start, $n_end, $div1 = NULL, $div2 = NULL, $div_class = NULL, $article_class = NULL, $text_limit = 70) {
        $i = 0;

        $getnewstype = $this->select(NEWS_CAT, "*", NULL, NULL, array($limit[0], $limit[1]));
        while ($row_news_type = $getnewstype->fetch()):
            $cat_title = str_replace(" ", "-", self::fixNepaliMojibake(stripslashes($row_news_type['cat01category'])));
            $cat_title1 = str_replace(" ", "-", stripslashes($row_news_type['eng_title']));
            $link = SITE_URL.'news-article/'.$row_news_type['cat01id'].'/'.$cat_title;
            ?>
            <div class="<?php echo $div_class; ?>">
            	<article class="<?php echo $article_class; ?>">
                      
                            <header>
                                    <h2>
                                        <span><a href="<?php echo $link; ?>"><?php echo self::fixNepaliMojibake(stripslashes($row_news_type['cat01category'])); ?></a></span>
                                    </h2>  
                            </header>
                                <section>
                                    <div class="row">
                                        
                                        <?php $this->getdivnewsbytype($row_news_type['cat01id'], 0, 1, $div1, $div2, $text_limit); ?>
                                        
                                        
                                       <div class="col-md-6">
                                                                                   
                                                <?php $this->divtitleNews($row_news_type['cat01id'], $n_start, $n_end, 'no', $text_limit) ?>
                                         
                                        </div>
                                    </div>
                                </section>
                            </article>
                        </div>

            <?php
        endwhile;
    }
    
    public function getdivnewsbytype($id, $start = NULL, $end = NULL, $div_class1 = NULL, $div_class2 = NULL, $text_limit = NULL) {
        $cal = new Nepali_Calendar();
        $result = $this->selectNewsInCategoryTree($id, array("n01draft" => 0, "featured" => 0, "highlight" => 0, "scheduled" => 0), array($start, $end));
        if ($result && $result->rowCount() > 0) {
            while ($row = $result->fetch()) {
               // var_dump($row);
                $author = $this->getReporterInfo($row['author']);
                $sub_cat = $this->getDataByField("tbl_sub_cat_news","cat01id",$row['sub_cat']);
                $link = SITE_URL . 'news-details/' . $row['uin'] . '/' . $row['posted_on'];
                list($year, $month, $day) = explode('-', $row['posted_on']);
                $day_sec = ($cal->eng_to_nep($year, $month, $day));
                if ($row['n01image'] != "") {
                    $stringCut = $this->getNewsListExcerpt($row, $text_limit);
                } else {
                    $stringCut = $this->getNewsListExcerpt($row, 5);
                }

                $thumb = $this->getNewsThumbnailHtml($row);
                echo '<div class="' . $div_class1 . '">
                            <div class="' . $div_class2 . '">   
                                 
                                    ' . ($thumb !== '' ? '<figure>' . $thumb . '</figure>' : '') . '  
                                    
                                
                                <h3><a href="' . $link . '" title="">' . self::fixNepaliMojibake(stripslashes($row['n01title'])) . '</a></h3>
                                     <time pubdate datetime="2016-08-29" title="August 29th, 2016"><i class="fa fa-clock-o"></i>' .
                                     $this->convertNepaliUnicode($day_sec['year']) . " " . $day_sec['nmonth'] . " " . $this->prepare_Eng_to_Nep($day_sec['date']) . " " . $day_sec['day'] . '</time>
      
                                    <p> ' . $stringCut . ' ...</p>
                            </div>
                    </div>';
            }
        }
    }
     public function divtitleNews($type, $start = NULL, $end = NULL, $has_img = 'no', $text_limit = 15) {
      
        $cal = new Nepali_Calendar();
        $result = $this->selectNewsInCategoryTree($type, array("n01draft" => 0, "featured" => 0, "highlight" => 0, "scheduled" => 0), array($start, $end));
        $wordLimit = min(($text_limit !== null && (int) $text_limit > 0) ? (int) $text_limit : 15, 18);
    
        if ($result && $result->rowCount() > 0) {
        while ($row = $result->fetch()){                
                $author = $this->getReporterInfo($row['author']);
                list($year, $month, $day) = explode('-', $row['posted_on']);
                $day_sec = ($cal->eng_to_nep($year, $month, $day));
                $stringCut = $this->getNewsListExcerpt($row, $wordLimit);
                $thumb = $this->getNewsThumbnailHtml($row);
                echo '<div class="box-news margin-top">
                    
                        ' . (($has_img == 'no' && $thumb !== '') ? '<figure>' . $thumb . '</figure>' : '') . '                     
						
                                
                    <h3> <a href="' . SITE_URL . 'news-details/' . $row['uin'] . '/' . $row['posted_on'] . '" title="">' . self::fixNepaliMojibake(stripslashes($row['n01title'])) . '</a></h3>';
                if (trim($stringCut) !== '') {
                    echo '<p class="halchal-news-excerpt">' . htmlspecialchars($stringCut, ENT_QUOTES, 'UTF-8') . ' ...</p>';
                }
                echo '<time pubdate datetime="' . htmlspecialchars($row['posted_on'], ENT_QUOTES, 'UTF-8') . '"><i class="fa fa-clock-o"></i>' .
                                     $this->convertNepaliUnicode($day_sec['year']) . " " . $day_sec['nmonth'] . " " . $this->prepare_Eng_to_Nep($day_sec['date']) . " " . $day_sec['day'] . '</time>
                    
                 </div>';
             
            }
        } else {
            return FALSE;
        }
    }

public function getsmalldivnewsbytype($id, $start = NULL, $end = NULL, $div_class1 = NULL, $div_class2 = NULL, $text_limit = NULL) {
        $cal = new Nepali_Calendar();
        $result = $this->selectNewsInCategoryTree($id, array("n01draft" => 0, "featured" => 0, "highlight" => 0, "scheduled" => 0), array($start, $end));
        if ($result && $result->rowCount() > 0) {
            while ($row = $result->fetch()) {
               // var_dump($row);
                $author = $this->getReporterInfo($row['author']);
                $sub_cat = $this->getDataByField("tbl_sub_cat_news","cat01id",$row['sub_cat']);
                $link = SITE_URL . 'news-details/' . $row['uin'] . '/' . $row['posted_on'];
                list($year, $month, $day) = explode('-', $row['posted_on']);
                $day_sec = ($cal->eng_to_nep($year, $month, $day));
                $excerptWords = 15;
                $stringCut = $this->getNewsListExcerpt($row, $excerptWords);

                $thumb = $this->getNewsThumbnailHtml($row);
                echo '<div class="' . $div_class1 . '">';
                if ($thumb !== '') {
                    echo '<figure>' . $thumb . '</figure>';
                }
                echo '<h3><a href="' . $link . '" title="">' . self::fixNepaliMojibake(stripslashes($row['n01title'])) . '</a></h3>';
                if (trim($stringCut) !== '') {
                    echo '<p class="halchal-news-excerpt">' . htmlspecialchars($stringCut, ENT_QUOTES, 'UTF-8') . ' ...</p>';
                }
                echo '<time pubdate datetime="' . htmlspecialchars($row['posted_on'], ENT_QUOTES, 'UTF-8') . '"><i class="fa fa-clock-o"></i>' . $this->convertNepaliUnicode($day_sec['year']) . " " . $day_sec['nmonth'] . " " . $this->prepare_Eng_to_Nep($day_sec['date']) . " " . $day_sec['day'] . '</time>
                    </div>';
            }
        }
    }

    /** Create visitor log table (unique IP + pageview hits). */
    public function ensureSiteVisitorsTable() {
        try {
            $this->db->exec('CREATE TABLE IF NOT EXISTS ' . SITE_VISITORS . " (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                ip_hash CHAR(64) NOT NULL,
                ip_address VARCHAR(45) NOT NULL,
                user_agent VARCHAR(255) DEFAULT NULL,
                first_seen DATETIME NOT NULL,
                last_seen DATETIME NOT NULL,
                hits INT UNSIGNED NOT NULL DEFAULT 1,
                UNIQUE KEY uq_ip_hash (ip_hash),
                KEY idx_last_seen (last_seen)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } catch (Exception $e) {
            // ignore
        }
    }

    /** Valid client IP (IPv4/IPv6); prefers public IP when behind proxy. */
    public function getValidatedClientIp() {
        $candidates = array();
        if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
            $candidates[] = trim((string) $_SERVER['HTTP_CF_CONNECTING_IP']);
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            foreach (explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']) as $part) {
                $part = trim($part);
                if ($part !== '') {
                    $candidates[] = $part;
                }
            }
        }
        if (!empty($_SERVER['REMOTE_ADDR'])) {
            $candidates[] = trim((string) $_SERVER['REMOTE_ADDR']);
        }
        $public = '';
        $any = '';
        foreach ($candidates as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP)) {
                continue;
            }
            if ($any === '') {
                $any = $ip;
            }
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                $public = $ip;
                break;
            }
        }
        return $public !== '' ? $public : $any;
    }

    /** Skip common crawlers/bots from visitor stats. */
    public function isBotUserAgent($userAgent = null) {
        $ua = $userAgent !== null ? (string) $userAgent : (isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : '');
        if ($ua === '') {
            return false;
        }
        return (bool) preg_match('/bot|crawl|spider|slurp|facebookexternalhit|whatsapp|preview|lighthouse|headlesschrome|phantomjs|curl\\/|wget\\/|python-requests/i', $ua);
    }

    /** Record one page view; new validated IP increases unique visitor count. */
    public function recordSiteVisitor() {
        if ($this->getSiteSetting('visitor_counter_enabled', '1') !== '1') {
            return;
        }
        if ($this->isBotUserAgent()) {
            return;
        }
        $ip = $this->getValidatedClientIp();
        if ($ip === '' || !filter_var($ip, FILTER_VALIDATE_IP)) {
            return;
        }
        $this->ensureSiteVisitorsTable();
        $hash = hash('sha256', $ip);
        $ua = isset($_SERVER['HTTP_USER_AGENT']) ? substr((string) $_SERVER['HTTP_USER_AGENT'], 0, 255) : '';
        $now = date('Y-m-d H:i:s');
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO ' . SITE_VISITORS . ' (ip_hash, ip_address, user_agent, first_seen, last_seen, hits)
                 VALUES (?, ?, ?, ?, ?, 1)
                 ON DUPLICATE KEY UPDATE last_seen = VALUES(last_seen), hits = hits + 1, user_agent = VALUES(user_agent)'
            );
            $stmt->execute(array($hash, $ip, $ua, $now, $now));
        } catch (Exception $e) {
            // ignore
        }
    }

    /** Unique visitors + total pageviews from validated IPs. */
    public function getSiteVisitorStats() {
        $this->ensureSiteVisitorsTable();
        $unique = 0;
        $hits = 0;
        try {
            $row = $this->db->query('SELECT COUNT(*) AS u, COALESCE(SUM(hits), 0) AS h FROM ' . SITE_VISITORS)->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $unique = (int) $row['u'];
                $hits = (int) $row['h'];
            }
        } catch (Exception $e) {
            // ignore
        }
        $offset = max(0, (int) $this->getSiteSetting('visitor_count_offset', '350260'));
        $live = max(0, $unique);
        return array(
            'unique' => $live + $offset,
            'hits' => max(0, $hits) + $offset,
            'live' => $live,
            'offset' => $offset,
        );
    }

    /** Display count: WordPress baseline + new unique Halchal visitors. */
    public function getSiteVisitorDisplayCount() {
        $stats = $this->getSiteVisitorStats();
        return (int) $stats['unique'];
    }

    /** Footer visitor counter — digit display (कुल आगन्तुक). */
    public function renderSiteVisitorCounter() {
        if ($this->getSiteSetting('visitor_counter_enabled', '1') !== '1') {
            return '';
        }
        $count = $this->getSiteVisitorDisplayCount();
        $minDigits = max(6, min(12, (int) $this->getSiteSetting('visitor_counter_digits', '9')));
        $digits = str_split(str_pad((string) $count, $minDigits, '0', STR_PAD_LEFT));
        $label = $this->getSiteSetting('visitor_counter_label', 'Total Visitors');
        if ($label === '') {
            $label = 'Total Visitors';
        }
        $formatted = number_format($count);
        $html = '<div class="footer-visitor-counter" role="status" aria-live="polite">';
        $html .= '<p class="footer-visitor-label">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</p>';
        $html .= '<div class="footer-visitor-digits" aria-label="' . htmlspecialchars($label . ': ' . $formatted, ENT_QUOTES, 'UTF-8') . '">';
        foreach ($digits as $d) {
            $html .= '<span class="footer-visitor-digit">' . htmlspecialchars($d, ENT_QUOTES, 'UTF-8') . '</span>';
        }
        $html .= '</div></div>';
        return $html;
    }

    /** Gold/Silver: create rates table when missing (also run install_gold_silver_rates.sql on live). */
    public function ensureMetalRatesTable() {
        try {
            $this->db->exec("CREATE TABLE IF NOT EXISTS " . METAL_RATES . " (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                rate_date DATE NOT NULL,
                fine_gold_tola INT UNSIGNED NOT NULL DEFAULT 0,
                fine_gold_10g INT UNSIGNED NOT NULL DEFAULT 0,
                tejabi_gold_tola INT UNSIGNED NOT NULL DEFAULT 0,
                tejabi_gold_10g INT UNSIGNED NOT NULL DEFAULT 0,
                silver_tola INT UNSIGNED NOT NULL DEFAULT 0,
                silver_10g DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                source_url VARCHAR(255) NOT NULL DEFAULT 'https://fenegosida.org/',
                synced_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uniq_metal_rate_date (rate_date),
                KEY idx_metal_synced_at (synced_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } catch (Exception $e) {
            return false;
        }
        return true;
    }

    public function isGoldSilverFrontendEnabled() {
        return $this->getSiteSetting('gold_silver_frontend_enabled', '1') === '1';
    }

    public function isGoldSilverAutoSyncEnabled() {
        return $this->getSiteSetting('gold_silver_auto_enabled', '1') === '1';
    }

    public function getGoldSilverSourceUrl() {
        $url = trim((string) $this->getSiteSetting('gold_silver_source_url', 'https://fenegosida.org/'));
        if ($url === '' || !preg_match('#^https?://#i', $url)) {
            return 'https://fenegosida.org/';
        }
        return $url;
    }

    public function getGoldSilverSyncCronKey() {
        $key = trim((string) $this->getSiteSetting('gold_silver_sync_cron_key', ''));
        if ($key !== '' && preg_match('/^[a-f0-9]{32}$/i', $key)) {
            return $key;
        }
        $key = bin2hex(random_bytes(16));
        $this->saveSiteSettings(array('gold_silver_sync_cron_key' => $key));
        return $key;
    }

    public function getGoldSilverSyncCronUrl() {
        $key = $this->getGoldSilverSyncCronKey();
        return rtrim(SITE_URL, '/') . '/cron/gold-silver-sync-cron.php?key=' . rawurlencode($key);
    }

    /**
     * Auto sync: at most once per 30 minutes between 09:00–18:00 Nepal time (unless forced).
     */
    public function shouldRunGoldSilverAutoSync($force = false) {
        if ($force) {
            return true;
        }
        if (!$this->isGoldSilverAutoSyncEnabled()) {
            return false;
        }
        $tz = new DateTimeZone('Asia/Kathmandu');
        $now = new DateTime('now', $tz);
        $hour = (int) $now->format('G');
        if ($hour < 9 || $hour > 18) {
            return false;
        }
        $lastAuto = trim((string) $this->getSiteSetting('gold_silver_last_auto_run', ''));
        if ($lastAuto !== '') {
            try {
                $last = new DateTime($lastAuto, $tz);
                $diff = $now->getTimestamp() - $last->getTimestamp();
                if ($diff < 1800) {
                    return false;
                }
            } catch (Exception $e) {
            }
        }
        return true;
    }

    public function maybeRunGoldSilverAutoSyncOnAdmin() {
        if (!$this->shouldRunGoldSilverAutoSync(false)) {
            return null;
        }
        return $this->syncGoldSilverFromFenegosida('auto', false);
    }

    public function runScheduledGoldSilverSync($force = false) {
        if (!$this->shouldRunGoldSilverAutoSync($force)) {
            return null;
        }
        return $this->syncGoldSilverFromFenegosida('auto', $force);
    }

    /**
     * @return array|null Latest row or null
     */
    public function getLatestMetalRates() {
        $this->ensureMetalRatesTable();
        try {
            $q = $this->db->query("SELECT * FROM " . METAL_RATES . " ORDER BY rate_date DESC, synced_at DESC LIMIT 1");
            $row = $q ? $q->fetch(PDO::FETCH_ASSOC) : false;
            return $row ? $row : null;
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * @param string $date Y-m-d
     * @return array|null
     */
    public function getMetalRatesForDate($date) {
        $this->ensureMetalRatesTable();
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date)) {
            return null;
        }
        try {
            $stmt = $this->db->prepare("SELECT * FROM " . METAL_RATES . " WHERE rate_date = ? LIMIT 1");
            $stmt->execute(array($date));
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ? $row : null;
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Rates for public display: exact date if stored, else latest on or before date.
     */
    public function getMetalRatesForDisplayDate($date) {
        $row = $this->getMetalRatesForDate($date);
        if ($row) {
            return $row;
        }
        $this->ensureMetalRatesTable();
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date)) {
            return $this->getLatestMetalRates();
        }
        try {
            $stmt = $this->db->prepare(
                "SELECT * FROM " . METAL_RATES . " WHERE rate_date <= ? ORDER BY rate_date DESC, synced_at DESC LIMIT 1"
            );
            $stmt->execute(array($date));
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ? $row : null;
        } catch (Exception $e) {
            return null;
        }
    }

    public function listMetalRateDates($limit = 120) {
        $this->ensureMetalRatesTable();
        $limit = max(1, min(365, (int) $limit));
        try {
            $q = $this->db->query(
                "SELECT rate_date, synced_at FROM " . METAL_RATES . " ORDER BY rate_date DESC LIMIT " . $limit
            );
            return $q ? $q->fetchAll(PDO::FETCH_ASSOC) : array();
        } catch (Exception $e) {
            return array();
        }
    }

    /**
     * Historical rates for lightweight SVG chart (oldest → newest).
     *
     * @param string $metric fine_tola|tejabi_tola|silver_tola|fine_10g|tejabi_10g|silver_10g
     * @return array<int, array{date:string,value:float}>
     */
    public function getMetalRatesChartSeries($metric = 'fine_tola', $limit = 45) {
        $this->ensureMetalRatesTable();
        $limit = max(7, min(90, (int) $limit));
        $columns = array(
            'fine_tola' => 'fine_gold_tola',
            'tejabi_tola' => 'tejabi_gold_tola',
            'silver_tola' => 'silver_tola',
            'fine_10g' => 'fine_gold_10g',
            'tejabi_10g' => 'tejabi_gold_10g',
            'silver_10g' => 'silver_10g',
        );
        if (!isset($columns[$metric])) {
            $metric = 'fine_tola';
        }
        $col = $columns[$metric];
        try {
            $q = $this->db->query(
                "SELECT rate_date, {$col} AS val FROM " . METAL_RATES .
                " WHERE fine_gold_tola > 0 ORDER BY rate_date DESC LIMIT " . $limit
            );
            $rows = $q ? $q->fetchAll(PDO::FETCH_ASSOC) : array();
        } catch (Exception $e) {
            return array();
        }
        $rows = array_reverse($rows);
        $out = array();
        foreach ($rows as $row) {
            $v = (float) $row['val'];
            if ($v <= 0) {
                continue;
            }
            $out[] = array(
                'date' => $row['rate_date'],
                'value' => $v,
            );
        }
        return $out;
    }

    public function getMetalRatesChartMetricOptions() {
        return array(
            'fine_tola' => array('en' => 'Gold Hallmark - tola', 'np' => 'छापावाल सुन'),
            'tejabi_tola' => array('en' => 'Gold Tajabi - tola', 'np' => 'तेजाबी सुन'),
            'silver_tola' => array('en' => 'Silver - tola', 'np' => 'चाँदी'),
            'fine_10g' => array('en' => 'Gold Hallmark - 10g', 'np' => 'छापावाल सुन'),
            'tejabi_10g' => array('en' => 'Gold Tajabi - 10g', 'np' => 'तेजाबी सुन'),
            'silver_10g' => array('en' => 'Silver - 10g', 'np' => 'चाँदी'),
        );
    }

    /**
     * Fetch FENEGOSIDA homepage HTML. cURL first (works better on cPanel/live).
     * HTTP 0 on live usually = outbound HTTPS blocked or missing CA bundle — we retry without SSL verify.
     */
    protected function fetchFenegosidaRatesHtml() {
        $url = $this->getGoldSilverSourceUrl();
        $siteRoot = defined('SITE_URL') ? rtrim(SITE_URL, '/') : '';
        $userAgent = 'Mozilla/5.0 (compatible; HalchalCMS/1.0; +' . $siteRoot . ')';

        if (function_exists('curl_init')) {
            $try = $this->fetchFenegosidaRatesCurl($url, $userAgent, true, false);
            if (!$try['ok'] && !empty($try['ssl_retry'])) {
                $try = $this->fetchFenegosidaRatesCurl($url, $userAgent, false, false);
            }
            if (!$try['ok'] && !empty($try['ipv4_retry'])) {
                $try = $this->fetchFenegosidaRatesCurl($url, $userAgent, false, true);
            }
            if ($try['ok']) {
                return $try;
            }
            $lastErr = $try['error'];
        } else {
            $lastErr = 'cURL is not enabled on this server.';
        }

        $ctx = stream_context_create(array(
            'http' => array(
                'method' => 'GET',
                'timeout' => 60,
                'header' => "User-Agent: {$userAgent}\r\nAccept: text/html\r\n",
            ),
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
            ),
        ));
        $html = @file_get_contents($url, false, $ctx);
        if ($html !== false && strlen($html) >= 500) {
            return array('ok' => true, 'html' => $html, 'url' => $url);
        }

        return array(
            'ok' => false,
            'error' => $lastErr . ' Ask your host to allow outbound HTTPS to fenegosida.org.',
        );
    }

    /**
     * @return array{ok:bool,html?:string,url?:string,error?:string,ssl_retry?:bool}
     */
    protected function fetchFenegosidaRatesCurl($url, $userAgent, $verifySsl, $forceIpv4) {
        $ch = curl_init($url);
        if ($ch === false) {
            return array('ok' => false, 'error' => 'Could not initialize cURL.');
        }

        $opts = array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_CONNECTTIMEOUT => 25,
            CURLOPT_USERAGENT => $userAgent,
            CURLOPT_HTTPHEADER => array(
                'Accept: text/html,application/xhtml+xml;q=0.9,*/*;q=0.8',
                'Accept-Language: en-US,en;q=0.9',
            ),
            CURLOPT_ENCODING => '',
        );
        if ($forceIpv4 && defined('CURL_IPRESOLVE_V4')) {
            $opts[CURLOPT_IPRESOLVE] = CURL_IPRESOLVE_V4;
        }
        if ($verifySsl) {
            $opts[CURLOPT_SSL_VERIFYPEER] = true;
            $opts[CURLOPT_SSL_VERIFYHOST] = 2;
        } else {
            $opts[CURLOPT_SSL_VERIFYPEER] = false;
            $opts[CURLOPT_SSL_VERIFYHOST] = 0;
        }
        curl_setopt_array($ch, $opts);

        $html = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errno = curl_errno($ch);
        $errstr = curl_error($ch);
        curl_close($ch);

        if ($html !== false && $code >= 200 && $code < 400 && strlen($html) >= 500) {
            return array('ok' => true, 'html' => $html, 'url' => $url);
        }

        $sslRetry = ($errno === 60 || $errno === 35 || $errno === 51 || stripos($errstr, 'ssl') !== false);
        $ipv4Retry = ($code === 0 && !$forceIpv4 && defined('CURL_IPRESOLVE_V4'));
        if ($errno !== 0) {
            $detail = 'cURL ' . $errno . ': ' . $errstr;
        } elseif ($code === 0) {
            $detail = 'HTTP 0 (no response — firewall/DNS or host blocks outbound requests)';
        } else {
            $detail = 'HTTP ' . $code;
        }

        return array(
            'ok' => false,
            'error' => 'Could not reach FENEGOSIDA website (' . $detail . ').',
            'ssl_retry' => $sslRetry,
            'ipv4_retry' => $ipv4Retry,
        );
    }

    /**
     * @return array|null Parsed numeric fields
     */
    public function parseFenegosidaRatesFromHtml($html) {
        if (!is_string($html) || $html === '') {
            return null;
        }
        $prices = array();
        $patterns = array(
            'fine_gold_10g' => '/FINE GOLD \(9999\)<br><span>per 10 grm<br><br>Nrs<\/span>\s*<b>(\d+)<\/b>/i',
            'tejabi_gold_10g' => '/TEJABI GOLD<br><span>per 10 grm<br><br>Nrs<\/span>\s*<b>(\d+)<\/b>/i',
            'silver_10g' => '/SILVER<br><span>per 10 grm<br><br>Nrs<\/span>\s*<b>([\d.]+)<\/b>/i',
            'fine_gold_tola' => '/FINE GOLD \(9999\)<br><span>per 1 tola<br><br>[^<]*<\/span>\s*<b>(\d+)<\/b>/i',
            'tejabi_gold_tola' => '/TEJABI GOLD<br><span>per 1 tola<br><br>[^<]*<\/span>\s*<b>(\d+)<\/b>/i',
            'silver_tola' => '/SILVER<br><span>per 1 tola<br><br>[^<]*<\/span>\s*<b>(\d+)<\/b>/i',
        );
        foreach ($patterns as $key => $pattern) {
            if (!preg_match($pattern, $html, $m)) {
                return null;
            }
            if ($key === 'silver_10g') {
                $prices[$key] = round((float) $m[1], 2);
            } else {
                $prices[$key] = (int) $m[1];
            }
        }
        return $prices;
    }

    /**
     * Reject obviously wrong parses so the site never shows bad numbers.
     */
    public function validateParsedMetalRates(array $rates) {
        $required = array('fine_gold_tola', 'fine_gold_10g', 'silver_tola', 'silver_10g');
        foreach ($required as $k) {
            if (!isset($rates[$k]) || (float) $rates[$k] <= 0) {
                return array('ok' => false, 'error' => 'Missing or invalid rate from source (' . $k . ').');
            }
        }
        if ((int) $rates['fine_gold_tola'] < 80000 || (int) $rates['fine_gold_tola'] > 9999999) {
            return array('ok' => false, 'error' => 'Fine gold per tola looks invalid — sync skipped to protect visitors.');
        }
        if ((int) $rates['fine_gold_10g'] < 8000 || (int) $rates['fine_gold_10g'] > 999999) {
            return array('ok' => false, 'error' => 'Fine gold per 10g looks invalid — sync skipped.');
        }
        if ((int) $rates['silver_tola'] < 500 || (int) $rates['silver_tola'] > 999999) {
            return array('ok' => false, 'error' => 'Silver per tola looks invalid — sync skipped.');
        }
        if ((float) $rates['silver_10g'] < 50 || (float) $rates['silver_10g'] > 99999) {
            return array('ok' => false, 'error' => 'Silver per 10g looks invalid — sync skipped.');
        }
        if (!isset($rates['tejabi_gold_tola'])) {
            $rates['tejabi_gold_tola'] = 0;
        }
        if (!isset($rates['tejabi_gold_10g'])) {
            $rates['tejabi_gold_10g'] = 0;
        }
        return array('ok' => true, 'rates' => $rates);
    }

    /**
     * @param string $trigger manual|auto
     * @return array Summary with ok, message, errors
     */
    public function syncGoldSilverFromFenegosida($trigger = 'manual', $force = false) {
        $this->ensureMetalRatesTable();
        $summary = array('ok' => false, 'message' => '', 'errors' => array(), 'updated' => false);

        if ($trigger === 'auto' && !$force && !$this->shouldRunGoldSilverAutoSync(false)) {
            $summary['message'] = 'Skipped (auto sync not due yet or outside 09:00–18:00 Nepal time).';
            return $summary;
        }

        $fetch = $this->fetchFenegosidaRatesHtml();
        if (!$fetch['ok']) {
            $summary['errors'][] = $fetch['error'];
            $summary['message'] = $fetch['error'];
            $this->saveSiteSettings(array(
                'gold_silver_last_sync_status' => 'error',
                'gold_silver_last_sync_message' => $fetch['error'],
            ));
            return $summary;
        }

        $parsed = $this->parseFenegosidaRatesFromHtml($fetch['html']);
        if ($parsed === null) {
            $err = 'Could not read rates from FENEGOSIDA page (layout may have changed). Previous rates kept.';
            $summary['errors'][] = $err;
            $summary['message'] = $err;
            $this->saveSiteSettings(array(
                'gold_silver_last_sync_status' => 'error',
                'gold_silver_last_sync_message' => $err,
            ));
            return $summary;
        }

        $valid = $this->validateParsedMetalRates($parsed);
        if (!$valid['ok']) {
            $summary['errors'][] = $valid['error'];
            $summary['message'] = $valid['error'];
            $this->saveSiteSettings(array(
                'gold_silver_last_sync_status' => 'error',
                'gold_silver_last_sync_message' => $valid['error'],
            ));
            return $summary;
        }

        $rates = $valid['rates'];
        $tz = new DateTimeZone('Asia/Kathmandu');
        $now = new DateTime('now', $tz);
        $rateDate = $now->format('Y-m-d');
        $syncedAt = $now->format('Y-m-d H:i:s');
        $sourceUrl = $fetch['url'];

        try {
            $stmt = $this->db->prepare(
                "INSERT INTO " . METAL_RATES . " (
                    rate_date, fine_gold_tola, fine_gold_10g, tejabi_gold_tola, tejabi_gold_10g,
                    silver_tola, silver_10g, source_url, synced_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    fine_gold_tola = VALUES(fine_gold_tola),
                    fine_gold_10g = VALUES(fine_gold_10g),
                    tejabi_gold_tola = VALUES(tejabi_gold_tola),
                    tejabi_gold_10g = VALUES(tejabi_gold_10g),
                    silver_tola = VALUES(silver_tola),
                    silver_10g = VALUES(silver_10g),
                    source_url = VALUES(source_url),
                    synced_at = VALUES(synced_at)"
            );
            $stmt->execute(array(
                $rateDate,
                (int) $rates['fine_gold_tola'],
                (int) $rates['fine_gold_10g'],
                (int) $rates['tejabi_gold_tola'],
                (int) $rates['tejabi_gold_10g'],
                (int) $rates['silver_tola'],
                (float) $rates['silver_10g'],
                $sourceUrl,
                $syncedAt,
            ));
        } catch (Exception $e) {
            $err = 'Database error while saving rates.';
            $summary['errors'][] = $err;
            $summary['message'] = $err;
            $this->saveSiteSettings(array(
                'gold_silver_last_sync_status' => 'error',
                'gold_silver_last_sync_message' => $err,
            ));
            return $summary;
        }

        $msg = sprintf(
            'Rates saved for %s — Fine Gold %s/tola, Silver %s/tola (source: FENEGOSIDA).',
            $rateDate,
            number_format((int) $rates['fine_gold_tola']),
            number_format((int) $rates['silver_tola'])
        );
        $summary['ok'] = true;
        $summary['updated'] = true;
        $summary['message'] = $msg;
        $summary['rates'] = $rates;
        $summary['rate_date'] = $rateDate;

        $settings = array(
            'gold_silver_last_sync_at' => $syncedAt,
            'gold_silver_last_sync_status' => 'ok',
            'gold_silver_last_sync_message' => $msg,
        );
        if ($trigger === 'auto') {
            $settings['gold_silver_last_auto_run'] = $syncedAt;
        } else {
            $settings['gold_silver_last_manual_run'] = $syncedAt;
        }
        $this->saveSiteSettings($settings);
        return $summary;
    }

    /** @return string Absolute path to metals image folder */
    public function getMetalRatesImagesDir() {
        $dir = APP_ROOT . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'metals' . DIRECTORY_SEPARATOR;
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir;
    }

    /** @param string $type fine|tejabi|silver */
    public function getMetalRateImageSettingKey($type) {
        $map = array(
            'fine' => 'gold_silver_img_fine',
            'tejabi' => 'gold_silver_img_tejabi',
            'silver' => 'gold_silver_img_silver',
        );
        return isset($map[$type]) ? $map[$type] : '';
    }

    /** Public URL for assigned metal image, or empty string. */
    public function getMetalRateImageUrl($type) {
        $key = $this->getMetalRateImageSettingKey($type);
        if ($key === '') {
            return '';
        }
        $file = trim((string) $this->getSiteSetting($key, ''));
        if ($file === '' || !preg_match('/^[a-z0-9][a-z0-9._-]*\\.(png|jpe?g|gif|webp|svg)$/i', $file)) {
            return '';
        }
        $path = $this->getMetalRatesImagesDir() . $file;
        if (!is_file($path)) {
            return '';
        }
        return IMAGE_URL . 'metals/' . $file;
    }

    /** @return array fine|tejabi|silver => url */
    public function getMetalRateImagesForPublic() {
        return array(
            'fine' => $this->getMetalRateImageUrl('fine'),
            'tejabi' => $this->getMetalRateImageUrl('tejabi'),
            'silver' => $this->getMetalRateImageUrl('silver'),
        );
    }

    /**
     * Upload or remove card image for a metal type.
     * @return array{ok:bool,filename?:string,error?:string}
     */
    public function handleMetalRateImageUpload($type, $remove = false) {
        $key = $this->getMetalRateImageSettingKey($type);
        if ($key === '') {
            return array('ok' => false, 'error' => 'Invalid metal type.');
        }
        $dir = $this->getMetalRatesImagesDir();
        $bases = array('fine' => 'fine-gold', 'tejabi' => 'tejabi-gold', 'silver' => 'silver');
        $base = isset($bases[$type]) ? $bases[$type] : $type;

        if ($remove) {
            $old = trim((string) $this->getSiteSetting($key, ''));
            if ($old !== '' && preg_match('/^[a-z0-9][a-z0-9._-]*\\.(png|jpe?g|gif|webp|svg)$/i', $old)) {
                $oldPath = $dir . $old;
                if (is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }
            $this->saveSiteSettings(array($key => ''));
            return array('ok' => true, 'filename' => '');
        }

        $field = 'metal_image_' . $type;
        if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
            return array('ok' => true, 'skipped' => true);
        }
        if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
            return array('ok' => false, 'error' => 'Upload failed for ' . $type . '.');
        }
        $tmp = $_FILES[$field]['tmp_name'];
        $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, array('png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'), true)) {
            return array('ok' => false, 'error' => 'Use PNG, JPG, GIF, WebP or SVG only.');
        }
        if ($ext === 'jpeg') {
            $ext = 'jpg';
        }
        $filename = $base . '.' . $ext;
        $dest = $dir . $filename;
        $old = trim((string) $this->getSiteSetting($key, ''));
        if ($old !== '' && $old !== $filename && is_file($dir . $old)) {
            @unlink($dir . $old);
        }
        if (!move_uploaded_file($tmp, $dest)) {
            return array('ok' => false, 'error' => 'Could not save image for ' . $type . '.');
        }
        $this->saveSiteSettings(array($key => $filename));
        return array('ok' => true, 'filename' => $filename);
    }

    /**
     * Format NPR amount for display; Tejabi 0 from source shows as unavailable, not "Rs. 0".
     */
    public function formatMetalRateAmount($amount, $isTejabi = false) {
        if ($isTejabi && (int) $amount <= 0) {
            return '—';
        }
        if ((float) $amount <= 0) {
            return '—';
        }
        if (is_float($amount) && floor($amount) != $amount) {
            return number_format((float) $amount, 2);
        }
        return number_format((int) $amount);
    }

    public function getMetalRatesAsOfLabel(array $row) {
        if (empty($row['synced_at'])) {
            return '';
        }
        try {
            $dt = new DateTime($row['synced_at'], new DateTimeZone('Asia/Kathmandu'));
            return $dt->format('g:i A');
        } catch (Exception $e) {
            return '';
        }
    }

    public function metalRatesRowToPublicArray(array $row) {
        return array(
            'rate_date' => $row['rate_date'],
            'as_of' => $this->getMetalRatesAsOfLabel($row),
            'synced_at' => $row['synced_at'],
            'fine_gold' => array(
                'tola' => $this->formatMetalRateAmount($row['fine_gold_tola']),
                'tola_raw' => (int) $row['fine_gold_tola'],
                'gram10' => $this->formatMetalRateAmount($row['fine_gold_10g']),
                'gram10_raw' => (int) $row['fine_gold_10g'],
            ),
            'tejabi_gold' => array(
                'tola' => $this->formatMetalRateAmount($row['tejabi_gold_tola'], true),
                'tola_raw' => (int) $row['tejabi_gold_tola'],
                'gram10' => $this->formatMetalRateAmount($row['tejabi_gold_10g'], true),
                'gram10_raw' => (int) $row['tejabi_gold_10g'],
            ),
            'silver' => array(
                'tola' => $this->formatMetalRateAmount($row['silver_tola']),
                'tola_raw' => (int) $row['silver_tola'],
                'gram10' => $this->formatMetalRateAmount($row['silver_10g']),
                'gram10_raw' => (float) $row['silver_10g'],
            ),
            'source' => 'FENEGOSIDA',
            'source_url' => !empty($row['source_url']) ? $row['source_url'] : 'https://fenegosida.org/',
        );
    }

    public function isRashifalFrontendEnabled() {
        return $this->getSiteSetting('rashifal_frontend_enabled', '1') === '1';
    }

    public function isRashifalAutoSyncEnabled() {
        return $this->getSiteSetting('rashifal_auto_enabled', '1') === '1';
    }

    public function getRashifalSyncCronKey() {
        $key = trim((string) $this->getSiteSetting('rashifal_sync_cron_key', ''));
        if ($key !== '' && preg_match('/^[a-f0-9]{32}$/i', $key)) {
            return $key;
        }
        $key = bin2hex(random_bytes(16));
        $this->saveSiteSettings(array('rashifal_sync_cron_key' => $key));
        return $key;
    }

    public function getRashifalSyncCronUrl() {
        return rtrim(SITE_URL, '/') . '/cron/rashifal-sync-cron.php?key=' . rawurlencode($this->getRashifalSyncCronKey());
    }

    public function shouldRunRashifalAutoSync($force = false) {
        if ($force) {
            return true;
        }
        if (!$this->isRashifalAutoSyncEnabled()) {
            return false;
        }
        $tz = new DateTimeZone('Asia/Kathmandu');
        $now = new DateTime('now', $tz);
        $lastAuto = trim((string) $this->getSiteSetting('rashifal_last_auto_run', ''));
        if ($lastAuto !== '') {
            try {
                $last = new DateTime($lastAuto, $tz);
                $diff = $now->getTimestamp() - $last->getTimestamp();
                if ($diff < 3600) {
                    return false;
                }
            } catch (Exception $e) {
            }
        }
        return true;
    }

    public function maybeRunRashifalAutoSync() {
        if (!$this->shouldRunRashifalAutoSync(false)) {
            return null;
        }
        return $this->runScheduledRashifalSync(false);
    }

    public function runScheduledRashifalSync($force = false) {
        if (!$this->shouldRunRashifalAutoSync($force)) {
            return null;
        }
        require_once dirname(__DIR__) . '/inc/rashifal/rashifal_helpers.php';
        $results = rf_sync_all_periods($force);
        $ok = 0;
        $msgs = array();
        foreach ($results as $period => $res) {
            if (!empty($res['ok'])) {
                $ok++;
            }
            $msgs[] = $period . ': ' . (isset($res['message']) ? $res['message'] : 'unknown');
        }
        $syncedAt = (new DateTime('now', new DateTimeZone('Asia/Kathmandu')))->format('Y-m-d H:i:s');
        $this->saveSiteSettings(array(
            'rashifal_last_auto_run' => $syncedAt,
            'rashifal_last_sync_at' => $syncedAt,
            'rashifal_last_sync_status' => $ok > 0 ? 'ok' : 'error',
            'rashifal_last_sync_message' => implode('; ', $msgs),
        ));
        return array(
            'ok' => $ok,
            'total' => count($results),
            'message' => implode('; ', $msgs),
        );
    }

    public function ensureForexRatesTable() {
        try {
            $this->db->exec("CREATE TABLE IF NOT EXISTS " . FOREX_RATES . " (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                rate_date DATE NOT NULL,
                iso3 CHAR(3) NOT NULL,
                currency_name VARCHAR(120) NOT NULL DEFAULT '',
                unit INT UNSIGNED NOT NULL DEFAULT 1,
                buy_rate DECIMAL(12,4) NOT NULL DEFAULT 0,
                sell_rate DECIMAL(12,4) NOT NULL DEFAULT 0,
                synced_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uniq_forex_date_iso (rate_date, iso3),
                KEY idx_forex_iso_date (iso3, rate_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } catch (Exception $e) {
            return false;
        }
        return true;
    }

    public function isForexFrontendEnabled() {
        return $this->getSiteSetting('forex_frontend_enabled', '1') === '1';
    }

    public function isForexAutoSyncEnabled() {
        return $this->getSiteSetting('forex_auto_enabled', '1') === '1';
    }

    public function getForexSyncCronKey() {
        $key = trim((string) $this->getSiteSetting('forex_sync_cron_key', ''));
        if ($key !== '' && preg_match('/^[a-f0-9]{32}$/i', $key)) {
            return $key;
        }
        $key = bin2hex(random_bytes(16));
        $this->saveSiteSettings(array('forex_sync_cron_key' => $key));
        return $key;
    }

    public function getForexSyncCronUrl() {
        return rtrim(SITE_URL, '/') . '/cron/forex-sync-cron.php?key=' . rawurlencode($this->getForexSyncCronKey());
    }

    public function shouldRunForexAutoSync($force = false) {
        if ($force) {
            return true;
        }
        if (!$this->isForexAutoSyncEnabled()) {
            return false;
        }
        $tz = new DateTimeZone('Asia/Kathmandu');
        $now = new DateTime('now', $tz);
        $lastAuto = trim((string) $this->getSiteSetting('forex_last_auto_run', ''));
        if ($lastAuto !== '') {
            try {
                $last = new DateTime($lastAuto, $tz);
                if (($now->getTimestamp() - $last->getTimestamp()) < 1800) {
                    return false;
                }
            } catch (Exception $e) {
            }
        }
        return true;
    }

    public function maybeRunForexAutoSync() {
        if (!$this->shouldRunForexAutoSync(false)) {
            return null;
        }
        return $this->runScheduledForexSync(false);
    }

    public function runScheduledForexSync($force = false) {
        if (!$this->shouldRunForexAutoSync($force)) {
            return null;
        }
        return $this->syncForexFromNrb('auto', $force);
    }

    public function syncForexFromNrb($mode = 'auto', $force = false) {
        require_once dirname(__DIR__) . '/inc/forex/forex_helpers.php';
        $this->ensureForexRatesTable();
        $tz = new DateTimeZone('Asia/Kathmandu');
        $today = (new DateTime('now', $tz))->format('Y-m-d');
        $from = (new DateTime($today, $tz))->modify('-35 days')->format('Y-m-d');
        $fetch = fx_fetch_range($from, $today);
        if (empty($fetch['ok']) || empty($fetch['days'])) {
            $cached = fx_read_cache();
            if (is_array($cached) && !empty($cached['rates'])) {
                return array('ok' => true, 'message' => 'Using cache: ' . $fetch['error'], 'rate_date' => $cached['rate_date']);
            }
            $this->saveSiteSettings(array(
                'forex_last_sync_status' => 'error',
                'forex_last_sync_message' => $fetch['error'],
            ));
            return array('ok' => false, 'message' => $fetch['error']);
        }
        $syncedAt = (new DateTime('now', $tz))->format('Y-m-d H:i:s');
        $storedDays = 0;
        $storedRows = 0;
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO " . FOREX_RATES . " (rate_date, iso3, currency_name, unit, buy_rate, sell_rate, synced_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE currency_name = VALUES(currency_name), unit = VALUES(unit),
                 buy_rate = VALUES(buy_rate), sell_rate = VALUES(sell_rate), synced_at = VALUES(synced_at)"
            );
            foreach ($fetch['days'] as $day) {
                $storedDays++;
                foreach ($day['rates'] as $rate) {
                    $stmt->execute(array(
                        $day['rate_date'],
                        $rate['iso3'],
                        $rate['name'],
                        (int) $rate['unit'],
                        $rate['buy'],
                        $rate['sell'],
                        $syncedAt,
                    ));
                    $storedRows++;
                }
            }
        } catch (Exception $e) {
            $this->saveSiteSettings(array(
                'forex_last_sync_status' => 'error',
                'forex_last_sync_message' => $e->getMessage(),
            ));
            return array('ok' => false, 'message' => $e->getMessage());
        }
        $latestDate = max(array_keys($fetch['days']));
        $latest = $fetch['days'][$latestDate];
        fx_write_cache(array(
            'rate_date' => $latestDate,
            'published_on' => isset($latest['published_on']) ? $latest['published_on'] : '',
            'rates' => $latest['rates'],
            'synced_at' => $syncedAt,
            'source_url' => 'https://www.nrb.org.np/forex/',
        ));
        $msg = $storedDays . ' day(s), ' . $storedRows . ' rate row(s). Latest: ' . $latestDate;
        $settings = array(
            'forex_last_sync_at' => $syncedAt,
            'forex_last_sync_status' => 'ok',
            'forex_last_sync_message' => $msg,
        );
        if ($mode === 'auto') {
            $settings['forex_last_auto_run'] = $syncedAt;
        }
        $this->saveSiteSettings($settings);
        return array('ok' => true, 'message' => $msg, 'rate_date' => $latestDate);
    }

    public function getForexRatesForDisplayDate($date) {
        require_once dirname(__DIR__) . '/inc/forex/forex_helpers.php';
        $this->ensureForexRatesTable();
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date)) {
            $date = (new DateTime('now', new DateTimeZone('Asia/Kathmandu')))->format('Y-m-d');
        }
        try {
            $stmt = $this->db->prepare(
                "SELECT rate_date, iso3, currency_name, unit, buy_rate, sell_rate, synced_at
                 FROM " . FOREX_RATES . " WHERE rate_date = ? ORDER BY iso3 ASC"
            );
            $stmt->execute(array($date));
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if ($rows) {
                return array('rate_date' => $date, 'rates' => $this->forexDbRowsToPublic($rows), 'synced_at' => $rows[0]['synced_at']);
            }
            $stmt = $this->db->prepare(
                "SELECT rate_date, iso3, currency_name, unit, buy_rate, sell_rate, synced_at
                 FROM " . FOREX_RATES . " WHERE rate_date <= ? ORDER BY rate_date DESC LIMIT 100"
            );
            $stmt->execute(array($date));
            $all = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (!$all) {
                $cached = fx_read_cache();
                if (is_array($cached) && !empty($cached['rates'])) {
                    return array(
                        'rate_date' => $cached['rate_date'],
                        'rates' => $cached['rates'],
                        'synced_at' => isset($cached['synced_at']) ? $cached['synced_at'] : '',
                    );
                }
                return null;
            }
            $useDate = $all[0]['rate_date'];
            $filtered = array();
            foreach ($all as $row) {
                if ($row['rate_date'] === $useDate) {
                    $filtered[] = $row;
                }
            }
            return array('rate_date' => $useDate, 'rates' => $this->forexDbRowsToPublic($filtered), 'synced_at' => $filtered[0]['synced_at']);
        } catch (Exception $e) {
            $cached = fx_read_cache();
            if (is_array($cached) && !empty($cached['rates'])) {
                return array(
                    'rate_date' => $cached['rate_date'],
                    'rates' => $cached['rates'],
                    'synced_at' => isset($cached['synced_at']) ? $cached['synced_at'] : '',
                );
            }
            return null;
        }
    }

    public function forexDbRowsToPublic(array $rows) {
        require_once dirname(__DIR__) . '/inc/forex/forex_helpers.php';
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                'iso3' => $row['iso3'],
                'name' => $row['currency_name'],
                'unit' => (int) $row['unit'],
                'buy' => (float) $row['buy_rate'],
                'sell' => (float) $row['sell_rate'],
            );
        }
        return fx_sort_rates($out);
    }

    public function getForexChartSeries($iso3 = 'INR', $limit = 45) {
        $this->ensureForexRatesTable();
        $iso3 = strtoupper(trim((string) $iso3));
        if ($iso3 === '') {
            $iso3 = 'INR';
        }
        $limit = max(7, min(90, (int) $limit));
        try {
            $stmt = $this->db->prepare(
                "SELECT rate_date, buy_rate, sell_rate FROM " . FOREX_RATES .
                " WHERE iso3 = ? ORDER BY rate_date DESC LIMIT " . $limit
            );
            $stmt->execute(array($iso3));
            $rows = array_reverse($stmt->fetchAll(PDO::FETCH_ASSOC));
        } catch (Exception $e) {
            return array('buy' => array(), 'sell' => array());
        }
        $buy = array();
        $sell = array();
        foreach ($rows as $row) {
            $buy[] = array('date' => $row['rate_date'], 'value' => (float) $row['buy_rate']);
            $sell[] = array('date' => $row['rate_date'], 'value' => (float) $row['sell_rate']);
        }
        return array('buy' => $buy, 'sell' => $sell);
    }

    public function getForexChartCurrencyOptions(array $rates) {
        require_once dirname(__DIR__) . '/inc/forex/forex_helpers.php';
        $out = array();
        foreach ($rates as $r) {
            $iso = isset($r['iso3']) ? $r['iso3'] : '';
            if ($iso === '') {
                continue;
            }
            $out[$iso] = fx_format_currency_label($r) . ' - TREND';
        }
        return $out;
    }

    public function getForexPreviousRatesMap($beforeDate) {
        require_once dirname(__DIR__) . '/inc/forex/forex_helpers.php';
        $this->ensureForexRatesTable();
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $beforeDate)) {
            return array();
        }
        try {
            $stmt = $this->db->prepare(
                'SELECT MAX(rate_date) AS prev_date FROM ' . FOREX_RATES . ' WHERE rate_date < ?'
            );
            $stmt->execute(array($beforeDate));
            $prevDate = $stmt->fetchColumn();
            if (!$prevDate) {
                return array();
            }
            $stmt = $this->db->prepare(
                'SELECT iso3, buy_rate, sell_rate FROM ' . FOREX_RATES . ' WHERE rate_date = ?'
            );
            $stmt->execute(array($prevDate));
            $map = array();
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $map[$row['iso3']] = array(
                    'buy' => (float) $row['buy_rate'],
                    'sell' => (float) $row['sell_rate'],
                );
            }
            return $map;
        } catch (Exception $e) {
            return array();
        }
    }

    public function isWeatherFrontendEnabled() {
        return $this->getSiteSetting('weather_frontend_enabled', '1') === '1';
    }

    public function isWeatherAutoSyncEnabled() {
        return $this->getSiteSetting('weather_auto_enabled', '1') === '1';
    }

    public function getWeatherSyncIntervalMinutes() {
        $m = (int) $this->getSiteSetting('weather_sync_interval_min', '60');
        return in_array($m, array(30, 60, 120, 180, 360), true) ? $m : 60;
    }

    public function getWeatherSyncCronKey() {
        $key = trim((string) $this->getSiteSetting('weather_sync_cron_key', ''));
        if ($key !== '' && preg_match('/^[a-f0-9]{32}$/i', $key)) {
            return $key;
        }
        $key = bin2hex(random_bytes(16));
        $this->saveSiteSettings(array('weather_sync_cron_key' => $key));
        return $key;
    }

    public function getWeatherSyncCronUrl() {
        return rtrim(SITE_URL, '/') . '/cron/weather-sync-cron.php?key=' . rawurlencode($this->getWeatherSyncCronKey());
    }

    public function shouldRunWeatherAutoSync($force = false) {
        if ($force) {
            return true;
        }
        if (!$this->isWeatherAutoSyncEnabled()) {
            return false;
        }
        $tz = new DateTimeZone('Asia/Kathmandu');
        $now = new DateTime('now', $tz);
        $intervalSec = $this->getWeatherSyncIntervalMinutes() * 60;
        $lastAuto = trim((string) $this->getSiteSetting('weather_last_auto_run', ''));
        if ($lastAuto !== '') {
            try {
                $last = new DateTime($lastAuto, $tz);
                if (($now->getTimestamp() - $last->getTimestamp()) < $intervalSec) {
                    return false;
                }
            } catch (Exception $e) {
            }
        }
        return true;
    }

    public function maybeRunWeatherAutoSync() {
        if (!$this->shouldRunWeatherAutoSync(false)) {
            return null;
        }
        return $this->runScheduledWeatherSync(false);
    }

    public function runScheduledWeatherSync($force = false) {
        if (!$this->shouldRunWeatherAutoSync($force)) {
            return null;
        }
        require_once dirname(__DIR__) . '/inc/weather/weather_helpers.php';
        $settings = $this->getSiteSettings();
        $result = wx_sync_weather($settings, $force);
        $tz = new DateTimeZone('Asia/Kathmandu');
        $syncedAt = (new DateTime('now', $tz))->format('Y-m-d H:i:s');
        $this->saveSiteSettings(array(
            'weather_last_auto_run' => $syncedAt,
            'weather_last_sync_at' => $syncedAt,
            'weather_last_sync_status' => !empty($result['ok']) ? 'ok' : 'error',
            'weather_last_sync_message' => isset($result['message']) ? $result['message'] : '',
        ));
        return $result;
    }

    public function runWeatherFacebookShare($force = false) {
        require_once dirname(__DIR__) . '/inc/weather/weather_helpers.php';
        require_once dirname(__DIR__) . '/system/facebook_api.php';
        $settings = $this->getSiteSettings();
        if (!wx_facebook_auto_share_enabled($settings) && !$force) {
            return array('ok' => false, 'message' => 'Weather Facebook share is disabled.');
        }
        $tz = new DateTimeZone('Asia/Kathmandu');
        $today = (new DateTime('now', $tz))->format('Y-m-d');
        $lastDate = trim((string) $this->getSiteSetting('weather_facebook_last_post_date', ''));
        if (!$force && $lastDate === $today) {
            return array('ok' => false, 'message' => 'Already posted today.');
        }
        $wxData = wx_load_weather($settings);
        if (!is_array($wxData) || empty($wxData['cities'])) {
            return array('ok' => false, 'message' => 'No weather data.');
        }
        $cityKey = wx_facebook_share_city_key($settings);
        if (!isset($wxData['cities'][$cityKey])) {
            return array('ok' => false, 'message' => 'City not in cache: ' . $cityKey);
        }
        $city = $wxData['cities'][$cityKey];
        $pageUrl = rtrim(SITE_URL, '/') . '/mausam.php';
        $share = wx_get_social_share_data($city, $pageUrl, $cityKey, false, $settings, isset($wxData['synced_at']) ? $wxData['synced_at'] : '');
        $result = halchal_facebook_post_page_link($share['message'], $share['url'], $settings);
        $now = (new DateTime('now', $tz))->format('Y-m-d H:i:s');
        if (!empty($result['ok'])) {
            $this->saveSiteSettings(array(
                'weather_facebook_last_post_date' => $today,
                'weather_facebook_last_post_at' => $now,
                'weather_facebook_last_post_id' => isset($result['post_id']) ? $result['post_id'] : '',
                'weather_facebook_last_post_message' => 'Posted: ' . $cityKey,
            ));
            halchal_facebook_save_status($this, 'Weather shared: ' . $cityKey, '');
            return array('ok' => true, 'message' => 'Facebook post OK: ' . $cityKey, 'post_id' => $result['post_id']);
        }
        halchal_facebook_save_status($this, '', 'Weather FB: ' . $result['error']);
        return array('ok' => false, 'message' => $result['error']);
    }

    public function runForexFacebookShare($force = false) {
        require_once dirname(__DIR__) . '/inc/forex/forex_helpers.php';
        require_once dirname(__DIR__) . '/system/facebook_api.php';
        $settings = $this->getSiteSettings();
        if (!fx_facebook_auto_share_enabled($settings) && !$force) {
            return array('ok' => false, 'message' => 'Forex Facebook share is disabled.');
        }
        $tz = new DateTimeZone('Asia/Kathmandu');
        $today = (new DateTime('now', $tz))->format('Y-m-d');
        $lastDate = trim((string) $this->getSiteSetting('forex_facebook_last_post_date', ''));
        if (!$force && $lastDate === $today) {
            return array('ok' => false, 'message' => 'Already posted today.');
        }
        $fxRow = $this->getForexRatesForDisplayDate($today);
        if (!is_array($fxRow) || empty($fxRow['rates'])) {
            return array('ok' => false, 'message' => 'No forex data.');
        }
        $prevByIso = $this->getForexPreviousRatesMap($fxRow['rate_date']);
        $pageUrl = rtrim(SITE_URL, '/') . '/forex.php';
        $share = fx_get_social_share_data($fxRow, $pageUrl, $today, $settings, $prevByIso);
        $result = halchal_facebook_post_page_link($share['message'], $share['url'], $settings);
        $now = (new DateTime('now', $tz))->format('Y-m-d H:i:s');
        if (!empty($result['ok'])) {
            $this->saveSiteSettings(array(
                'forex_facebook_last_post_date' => $today,
                'forex_facebook_last_post_at' => $now,
                'forex_facebook_last_post_id' => isset($result['post_id']) ? $result['post_id'] : '',
                'forex_facebook_last_post_message' => 'Posted: ' . $fxRow['rate_date'],
            ));
            halchal_facebook_save_status($this, 'Forex shared: ' . $fxRow['rate_date'], '');
            return array('ok' => true, 'message' => 'Facebook post OK: ' . $fxRow['rate_date'], 'post_id' => $result['post_id']);
        }
        halchal_facebook_save_status($this, '', 'Forex FB: ' . $result['error']);
        return array('ok' => false, 'message' => $result['error']);
    }

    public function runRashifalFacebookShare($force = false) {
        require_once dirname(__DIR__) . '/inc/rashifal/rashifal_helpers.php';
        require_once dirname(__DIR__) . '/system/facebook_api.php';
        $settings = $this->getSiteSettings();
        if (!rf_facebook_auto_share_enabled($settings) && !$force) {
            return array('ok' => false, 'message' => 'Rashifal Facebook share is disabled.');
        }
        $tz = new DateTimeZone('Asia/Kathmandu');
        $today = (new DateTime('now', $tz))->format('Y-m-d');
        $lastDate = trim((string) $this->getSiteSetting('rashifal_facebook_last_post_date', ''));
        if (!$force && $lastDate === $today) {
            return array('ok' => false, 'message' => 'Already posted today.');
        }
        $period = rf_facebook_share_period($settings);
        $rfData = rf_load_rashifal($period);
        if (!is_array($rfData) || empty($rfData['items'])) {
            return array('ok' => false, 'message' => 'No rashifal data for ' . $period);
        }
        $pageUrl = rtrim(SITE_URL, '/') . '/rashifal.php';
        $share = rf_get_social_share_data($rfData, $period, $pageUrl, $settings);
        $result = halchal_facebook_post_page_link($share['message'], $share['url'], $settings);
        $now = (new DateTime('now', $tz))->format('Y-m-d H:i:s');
        if (!empty($result['ok'])) {
            $this->saveSiteSettings(array(
                'rashifal_facebook_last_post_date' => $today,
                'rashifal_facebook_last_post_at' => $now,
                'rashifal_facebook_last_post_id' => isset($result['post_id']) ? $result['post_id'] : '',
                'rashifal_facebook_last_post_message' => 'Posted: ' . $period,
            ));
            halchal_facebook_save_status($this, 'Rashifal shared: ' . $period, '');
            return array('ok' => true, 'message' => 'Facebook post OK: ' . $period, 'post_id' => $result['post_id']);
        }
        halchal_facebook_save_status($this, '', 'Rashifal FB: ' . $result['error']);
        return array('ok' => false, 'message' => $result['error']);
    }

    /* ----- Fuel prices (NOC) ----- */
    public function isFuelFrontendEnabled() {
        return $this->getSiteSetting('fuel_frontend_enabled', '1') === '1';
    }

    public function isFuelAutoSyncEnabled() {
        return $this->getSiteSetting('fuel_auto_enabled', '1') === '1';
    }

    public function getFuelSyncCronKey() {
        $key = trim((string) $this->getSiteSetting('fuel_sync_cron_key', ''));
        if ($key !== '' && preg_match('/^[a-f0-9]{32}$/i', $key)) {
            return $key;
        }
        $key = bin2hex(random_bytes(16));
        $this->saveSiteSettings(array('fuel_sync_cron_key' => $key));
        return $key;
    }

    public function getFuelSyncCronUrl() {
        return rtrim(SITE_URL, '/') . '/cron/fuel-sync-cron.php?key=' . rawurlencode($this->getFuelSyncCronKey());
    }

    public function shouldRunFuelAutoSync($force = false) {
        if ($force) {
            return true;
        }
        if (!$this->isFuelAutoSyncEnabled()) {
            return false;
        }
        $lastAuto = trim((string) $this->getSiteSetting('fuel_last_auto_run', ''));
        if ($lastAuto !== '') {
            try {
                $tz = new DateTimeZone('Asia/Kathmandu');
                $last = new DateTime($lastAuto, $tz);
                $now = new DateTime('now', $tz);
                if (($now->getTimestamp() - $last->getTimestamp()) < 3600) {
                    return false;
                }
            } catch (Exception $e) {
            }
        }
        return true;
    }

    public function maybeRunFuelAutoSync() {
        if (!$this->shouldRunFuelAutoSync(false)) {
            return null;
        }
        return $this->runScheduledFuelSync(false);
    }

    public function runScheduledFuelSync($force = false) {
        if (!$this->shouldRunFuelAutoSync($force)) {
            return null;
        }
        require_once dirname(__DIR__) . '/inc/fuel/fuel_helpers.php';
        $summary = fuel_sync_from_noc();
        $tz = new DateTimeZone('Asia/Kathmandu');
        $now = (new DateTime('now', $tz))->format('Y-m-d H:i:s');
        $settings = array(
            'fuel_last_sync_at' => $now,
            'fuel_last_sync_status' => !empty($summary['ok']) ? 'ok' : 'error',
            'fuel_last_sync_message' => isset($summary['message']) ? $summary['message'] : '',
        );
        if (!empty($summary['ok'])) {
            $settings['fuel_last_auto_run'] = $now;
        }
        $this->saveSiteSettings($settings);
        return $summary;
    }

    public function getFuelRatesForDisplay() {
        require_once dirname(__DIR__) . '/inc/fuel/fuel_helpers.php';
        return fuel_read_cache();
    }

    /* ----- NEPSE ----- */
    public function isNepseFrontendEnabled() {
        return $this->getSiteSetting('nepse_frontend_enabled', '1') === '1';
    }

    public function isNepseAutoSyncEnabled() {
        return $this->getSiteSetting('nepse_auto_enabled', '1') === '1';
    }

    public function getNepseSyncCronKey() {
        $key = trim((string) $this->getSiteSetting('nepse_sync_cron_key', ''));
        if ($key !== '' && preg_match('/^[a-f0-9]{32}$/i', $key)) {
            return $key;
        }
        $key = bin2hex(random_bytes(16));
        $this->saveSiteSettings(array('nepse_sync_cron_key' => $key));
        return $key;
    }

    public function getNepseSyncCronUrl() {
        return rtrim(SITE_URL, '/') . '/cron/nepse-sync-cron.php?key=' . rawurlencode($this->getNepseSyncCronKey());
    }

    public function shouldRunNepseAutoSync($force = false) {
        if ($force) {
            return true;
        }
        if (!$this->isNepseAutoSyncEnabled()) {
            return false;
        }
        $lastAuto = trim((string) $this->getSiteSetting('nepse_last_auto_run', ''));
        if ($lastAuto !== '') {
            try {
                $tz = new DateTimeZone('Asia/Kathmandu');
                $last = new DateTime($lastAuto, $tz);
                $now = new DateTime('now', $tz);
                if (($now->getTimestamp() - $last->getTimestamp()) < 900) {
                    return false;
                }
            } catch (Exception $e) {
            }
        }
        return true;
    }

    public function maybeRunNepseAutoSync() {
        if (!$this->shouldRunNepseAutoSync(false)) {
            return null;
        }
        return $this->runScheduledNepseSync(false);
    }

    public function runScheduledNepseSync($force = false) {
        if (!$this->shouldRunNepseAutoSync($force)) {
            return null;
        }
        require_once dirname(__DIR__) . '/inc/nepse/nepse_helpers.php';
        $summary = nepse_sync_snapshot();
        $tz = new DateTimeZone('Asia/Kathmandu');
        $now = (new DateTime('now', $tz))->format('Y-m-d H:i:s');
        $settings = array(
            'nepse_last_sync_at' => $now,
            'nepse_last_sync_status' => !empty($summary['ok']) ? 'ok' : 'error',
            'nepse_last_sync_message' => isset($summary['message']) ? $summary['message'] : '',
        );
        if (!empty($summary['ok'])) {
            $settings['nepse_last_auto_run'] = $now;
        }
        $this->saveSiteSettings($settings);
        return $summary;
    }

    public function getNepseSnapshotForDisplay() {
        require_once dirname(__DIR__) . '/inc/nepse/nepse_helpers.php';
        return nepse_read_cache();
    }

    /* ----- Nepali calendar / patro ----- */
    public function isPatroFrontendEnabled() {
        return $this->getSiteSetting('patro_frontend_enabled', '1') === '1';
    }

    public function isPatroAutoSyncEnabled() {
        return $this->getSiteSetting('patro_auto_enabled', '1') === '1';
    }

    public function getPatroSyncCronKey() {
        $key = trim((string) $this->getSiteSetting('patro_sync_cron_key', ''));
        if ($key !== '' && preg_match('/^[a-f0-9]{32}$/i', $key)) {
            return $key;
        }
        $key = bin2hex(random_bytes(16));
        $this->saveSiteSettings(array('patro_sync_cron_key' => $key));
        return $key;
    }

    public function getPatroSyncCronUrl() {
        return rtrim(SITE_URL, '/') . '/cron/patro-sync-cron.php?key=' . rawurlencode($this->getPatroSyncCronKey());
    }

    public function shouldRunPatroAutoSync($force = false) {
        if ($force) {
            return true;
        }
        if (!$this->isPatroAutoSyncEnabled()) {
            return false;
        }
        $lastAuto = trim((string) $this->getSiteSetting('patro_last_auto_run', ''));
        if ($lastAuto !== '') {
            try {
                $tz = new DateTimeZone('Asia/Kathmandu');
                $last = new DateTime($lastAuto, $tz);
                $now = new DateTime('now', $tz);
                if (($now->getTimestamp() - $last->getTimestamp()) < 43200) {
                    return false;
                }
            } catch (Exception $e) {
            }
        }
        return true;
    }

    public function maybeRunPatroAutoSync() {
        if (!$this->shouldRunPatroAutoSync(false)) {
            return null;
        }
        return $this->runScheduledPatroSync(false);
    }

    public function runScheduledPatroSync($force = false) {
        if (!$this->shouldRunPatroAutoSync($force)) {
            return null;
        }
        require_once dirname(__DIR__) . '/inc/calendar/calendar_helpers.php';
        $summary = patro_sync_calendar();
        $tz = new DateTimeZone('Asia/Kathmandu');
        $now = (new DateTime('now', $tz))->format('Y-m-d H:i:s');
        $settings = array(
            'patro_last_sync_at' => $now,
            'patro_last_sync_status' => !empty($summary['ok']) ? 'ok' : 'error',
            'patro_last_sync_message' => isset($summary['message']) ? $summary['message'] : '',
        );
        if (!empty($summary['ok'])) {
            $settings['patro_last_auto_run'] = $now;
        }
        $this->saveSiteSettings($settings);
        return $summary;
    }

    public function getPatroForDisplay() {
        require_once dirname(__DIR__) . '/inc/calendar/calendar_helpers.php';
        $data = patro_read_cache();
        if (!is_array($data)) {
            $data = patro_build_snapshot();
        }
        return $data;
    }

    /* ----- Exam / results notices ----- */
    public function isExamResultsFrontendEnabled() {
        return $this->getSiteSetting('exam_results_frontend_enabled', '1') === '1';
    }

    public function isExamResultsAutoSyncEnabled() {
        return $this->getSiteSetting('exam_results_auto_enabled', '1') === '1';
    }

    public function getExamResultsSyncCronKey() {
        $key = trim((string) $this->getSiteSetting('exam_results_sync_cron_key', ''));
        if ($key !== '' && preg_match('/^[a-f0-9]{32}$/i', $key)) {
            return $key;
        }
        $key = bin2hex(random_bytes(16));
        $this->saveSiteSettings(array('exam_results_sync_cron_key' => $key));
        return $key;
    }

    public function getExamResultsSyncCronUrl() {
        return rtrim(SITE_URL, '/') . '/cron/exam-results-sync-cron.php?key=' . rawurlencode($this->getExamResultsSyncCronKey());
    }

    public function shouldRunExamResultsAutoSync($force = false) {
        if ($force) {
            return true;
        }
        if (!$this->isExamResultsAutoSyncEnabled()) {
            return false;
        }
        $lastAuto = trim((string) $this->getSiteSetting('exam_results_last_auto_run', ''));
        if ($lastAuto !== '') {
            try {
                $tz = new DateTimeZone('Asia/Kathmandu');
                $last = new DateTime($lastAuto, $tz);
                $now = new DateTime('now', $tz);
                if (($now->getTimestamp() - $last->getTimestamp()) < 21600) {
                    return false;
                }
            } catch (Exception $e) {
            }
        }
        return true;
    }

    public function maybeRunExamResultsAutoSync() {
        if (!$this->shouldRunExamResultsAutoSync(false)) {
            return null;
        }
        return $this->runScheduledExamResultsSync(false);
    }

    public function runScheduledExamResultsSync($force = false) {
        if (!$this->shouldRunExamResultsAutoSync($force)) {
            return null;
        }
        require_once dirname(__DIR__) . '/inc/exam/exam_helpers.php';
        $summary = exam_sync_snapshot();
        $tz = new DateTimeZone('Asia/Kathmandu');
        $now = (new DateTime('now', $tz))->format('Y-m-d H:i:s');
        $settings = array(
            'exam_results_last_sync_at' => $now,
            'exam_results_last_sync_status' => !empty($summary['ok']) ? 'ok' : 'error',
            'exam_results_last_sync_message' => isset($summary['message']) ? $summary['message'] : '',
        );
        if (!empty($summary['ok'])) {
            $settings['exam_results_last_auto_run'] = $now;
        }
        $this->saveSiteSettings($settings);
        return $summary;
    }

    public function getExamResultsForDisplay() {
        require_once dirname(__DIR__) . '/inc/exam/exam_helpers.php';
        $data = exam_read_cache();
        if (!is_array($data)) {
            $data = exam_build_snapshot();
            if (!empty($data['exams'])) {
                exam_write_cache($data);
            }
        }
        return $data;
    }

    /* ----- Emergency helplines ----- */
    public function isHelplineFrontendEnabled() {
        return $this->getSiteSetting('helpline_frontend_enabled', '1') === '1';
    }

    public function isHelplineAutoSyncEnabled() {
        return $this->getSiteSetting('helpline_auto_enabled', '1') === '1';
    }

    public function getHelplineSyncCronKey() {
        $key = trim((string) $this->getSiteSetting('helpline_sync_cron_key', ''));
        if ($key !== '' && preg_match('/^[a-f0-9]{32}$/i', $key)) {
            return $key;
        }
        $key = bin2hex(random_bytes(16));
        $this->saveSiteSettings(array('helpline_sync_cron_key' => $key));
        return $key;
    }

    public function getHelplineSyncCronUrl() {
        return rtrim(SITE_URL, '/') . '/cron/helpline-sync-cron.php?key=' . rawurlencode($this->getHelplineSyncCronKey());
    }

    public function shouldRunHelplineAutoSync($force = false) {
        if ($force) {
            return true;
        }
        if (!$this->isHelplineAutoSyncEnabled()) {
            return false;
        }
        $lastAuto = trim((string) $this->getSiteSetting('helpline_last_auto_run', ''));
        if ($lastAuto !== '') {
            try {
                $tz = new DateTimeZone('Asia/Kathmandu');
                $last = new DateTime($lastAuto, $tz);
                $now = new DateTime('now', $tz);
                if (($now->getTimestamp() - $last->getTimestamp()) < 86400) {
                    return false;
                }
            } catch (Exception $e) {
            }
        }
        return true;
    }

    public function maybeRunHelplineAutoSync() {
        if (!$this->shouldRunHelplineAutoSync(false)) {
            return null;
        }
        return $this->runScheduledHelplineSync(false);
    }

    public function runScheduledHelplineSync($force = false) {
        if (!$this->shouldRunHelplineAutoSync($force)) {
            return null;
        }
        require_once dirname(__DIR__) . '/inc/helpline/helpline_helpers.php';
        $summary = helpline_sync_snapshot();
        $tz = new DateTimeZone('Asia/Kathmandu');
        $now = (new DateTime('now', $tz))->format('Y-m-d H:i:s');
        $settings = array(
            'helpline_last_sync_at' => $now,
            'helpline_last_sync_status' => !empty($summary['ok']) ? 'ok' : 'error',
            'helpline_last_sync_message' => isset($summary['message']) ? $summary['message'] : '',
        );
        if (!empty($summary['ok'])) {
            $settings['helpline_last_auto_run'] = $now;
        }
        $this->saveSiteSettings($settings);
        return $summary;
    }

    public function getHelplineForDisplay() {
        require_once dirname(__DIR__) . '/inc/helpline/helpline_helpers.php';
        $data = helpline_read_cache();
        if (!is_array($data)) {
            $data = helpline_build_snapshot();
            if (!empty($data['categories'])) {
                helpline_write_cache($data);
            }
        }
        return $data;
    }

    /**
     * Defer feature auto-sync until after the HTTP response is sent (does not block page render).
     * At most one sync job per request; non-blocking lock skips if another sync is running.
     */
    public function deferFeatureAutoSync($module) {
        static $queued = false;
        if ($queued) {
            return;
        }
        $map = array(
            'weather' => array('isWeatherAutoSyncEnabled', 'shouldRunWeatherAutoSync', 'runScheduledWeatherSync'),
            'fuel' => array('isFuelAutoSyncEnabled', 'shouldRunFuelAutoSync', 'runScheduledFuelSync'),
            'nepse' => array('isNepseAutoSyncEnabled', 'shouldRunNepseAutoSync', 'runScheduledNepseSync'),
            'patro' => array('isPatroAutoSyncEnabled', 'shouldRunPatroAutoSync', 'runScheduledPatroSync'),
            'exam_results' => array('isExamResultsAutoSyncEnabled', 'shouldRunExamResultsAutoSync', 'runScheduledExamResultsSync'),
            'helpline' => array('isHelplineAutoSyncEnabled', 'shouldRunHelplineAutoSync', 'runScheduledHelplineSync'),
            'rashifal' => array('isRashifalAutoSyncEnabled', 'shouldRunRashifalAutoSync', 'runScheduledRashifalSync'),
            'forex' => array('isForexAutoSyncEnabled', 'shouldRunForexAutoSync', 'runScheduledForexSync'),
        );
        $module = strtolower(trim((string) $module));
        if (!isset($map[$module])) {
            return;
        }
        list($isEnabledFn, $shouldRunFn, $runSyncFn) = $map[$module];
        if (!$this->$isEnabledFn() || !$this->$shouldRunFn(false)) {
            return;
        }
        $queued = true;
        $self = $this;
        register_shutdown_function(function () use ($self, $shouldRunFn, $runSyncFn) {
            if (!$self->$shouldRunFn(false)) {
                return;
            }
            $self->runFeatureSyncInLock(function () use ($self, $runSyncFn) {
                $self->sendHttpResponseEarly();
                $self->$runSyncFn(false);
            });
        });
    }

    public function featureSyncLockPath() {
        $dir = defined('APP_ROOT') ? APP_ROOT . '/cache' : dirname(__DIR__) . '/cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir . '/.halchal_feature_sync.lock';
    }

    public function runFeatureSyncInLock($callback) {
        if (!is_callable($callback)) {
            return false;
        }
        $path = $this->featureSyncLockPath();
        $fp = @fopen($path, 'c');
        if (!$fp) {
            return false;
        }
        if (!@flock($fp, LOCK_EX | LOCK_NB)) {
            @fclose($fp);
            return false;
        }
        try {
            call_user_func($callback);
        } catch (Exception $e) {
            // Sync failures must not break the page response.
        } finally {
            @flock($fp, LOCK_UN);
            @fclose($fp);
        }
        return true;
    }

    public function sendHttpResponseEarly() {
        if (function_exists('fastcgi_finish_request')) {
            @fastcgi_finish_request();
            return;
        }
        if (function_exists('session_write_close')) {
            @session_write_close();
        }
        @ignore_user_abort(true);
        while (ob_get_level() > 0) {
            @ob_end_flush();
        }
        @flush();
    }

    /** ताली / गाली topic survey — one active question, votes until closed. */
    public function isMoodSurveyFrontendEnabled() {
        return $this->getSiteSetting('mood_survey_frontend_enabled', '1') === '1';
    }

    public function isMoodSurveyHomepageEnabled() {
        return $this->isMoodSurveyFrontendEnabled()
            && $this->getSiteSetting('mood_survey_homepage_enabled', '0') === '1';
    }

    public function getMoodSurveyTodayDate() {
        $tz = new DateTimeZone('Asia/Kathmandu');
        return (new DateTime('now', $tz))->format('Y-m-d');
    }

    public function ensureMoodSurveyTables() {
        try {
            $this->db->exec("CREATE TABLE IF NOT EXISTS mood_survey_topics (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                title VARCHAR(180) NOT NULL DEFAULT '',
                question TEXT NOT NULL,
                tali_label VARCHAR(40) NOT NULL DEFAULT 'ताली',
                gali_label VARCHAR(40) NOT NULL DEFAULT 'गाली',
                status VARCHAR(16) NOT NULL DEFAULT 'active',
                voting_open TINYINT(1) NOT NULL DEFAULT 1,
                show_results_before_vote TINYINT(1) NOT NULL DEFAULT 1,
                tali INT UNSIGNED NOT NULL DEFAULT 0,
                gali INT UNSIGNED NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                closed_at DATETIME NULL DEFAULT NULL,
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_mood_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $this->db->exec("CREATE TABLE IF NOT EXISTS mood_survey_votes (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                topic_id INT UNSIGNED NOT NULL,
                voter_key VARCHAR(64) NOT NULL,
                choice VARCHAR(8) NOT NULL,
                vote_date DATE NOT NULL,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_mood_topic_voter (topic_id, voter_key),
                KEY idx_mood_topic (topic_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            // Legacy daily tables (kept for older data)
            $this->db->exec("CREATE TABLE IF NOT EXISTS daily_mood_votes (
                vote_date DATE NOT NULL,
                tali INT UNSIGNED NOT NULL DEFAULT 0,
                gali INT UNSIGNED NOT NULL DEFAULT 0,
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (vote_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $this->db->exec("CREATE TABLE IF NOT EXISTS daily_mood_vote_log (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                vote_date DATE NOT NULL,
                voter_key VARCHAR(64) NOT NULL,
                choice VARCHAR(8) NOT NULL,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_mood_day_voter (vote_date, voter_key),
                KEY idx_mood_date (vote_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $this->ensureActiveMoodSurveyTopic();
        } catch (Exception $e) {
            // Feature degrades gracefully if tables cannot be created.
        }
    }

    /** Ensure at least one active topic exists (seed from settings if needed). */
    public function ensureActiveMoodSurveyTopic() {
        try {
            $stmt = $this->db->query("SELECT id FROM mood_survey_topics WHERE status = 'active' ORDER BY id DESC LIMIT 1");
            if ($stmt && $stmt->fetchColumn()) {
                return;
            }
            $question = trim((string) $this->getSiteSetting('mood_survey_question', 'आज तपाईंको मूड के हो?'));
            if ($question === '') {
                $question = 'आज तपाईंको मूड के हो?';
            }
            $tali = trim((string) $this->getSiteSetting('mood_survey_tali_label', 'ताली'));
            $gali = trim((string) $this->getSiteSetting('mood_survey_gali_label', 'गाली'));
            if ($tali === '') {
                $tali = 'ताली';
            }
            if ($gali === '') {
                $gali = 'गाली';
            }
            $title = mb_substr($question, 0, 80);
            $now = (new DateTime('now', new DateTimeZone('Asia/Kathmandu')))->format('Y-m-d H:i:s');
            $legacyTali = 0;
            $legacyGali = 0;
            $today = $this->getMoodSurveyTodayDate();
            try {
                $leg = $this->db->prepare('SELECT tali, gali FROM daily_mood_votes WHERE vote_date = ? LIMIT 1');
                $leg->execute(array($today));
                $lr = $leg->fetch(PDO::FETCH_ASSOC);
                if ($lr) {
                    $legacyTali = (int) $lr['tali'];
                    $legacyGali = (int) $lr['gali'];
                }
            } catch (Exception $e) {
                // ignore
            }
            $ins = $this->db->prepare('INSERT INTO mood_survey_topics
                (title, question, tali_label, gali_label, status, voting_open, show_results_before_vote, tali, gali, created_at)
                VALUES (?, ?, ?, ?, \'active\', 1, 1, ?, ?, ?)');
            $ins->execute(array($title, $question, $tali, $gali, $legacyTali, $legacyGali, $now));
        } catch (Exception $e) {
            // ignore
        }
    }

    public function getMoodSurveyVoterKey() {
        $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
        $ua = isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
        return hash('sha256', $ip . '|' . substr($ua, 0, 180));
    }

    public function getMoodSurveyCookieName($topicId) {
        return 'halchal_mood_t' . (int) $topicId;
    }

    public function formatMoodSurveyTopicRow($row) {
        if (!$row || !is_array($row)) {
            return null;
        }
        $tali = (int) $row['tali'];
        $gali = (int) $row['gali'];
        $total = $tali + $gali;
        $taliPct = $total > 0 ? (int) round(($tali * 100) / $total) : 0;
        $galiPct = $total > 0 ? (100 - $taliPct) : 0;
        if ($total === 0) {
            $galiPct = 0;
        }
        $winner = 'tie';
        if ($tali > $gali) {
            $winner = 'tali';
        } elseif ($gali > $tali) {
            $winner = 'gali';
        }
        $created = isset($row['created_at']) ? substr((string) $row['created_at'], 0, 10) : $this->getMoodSurveyTodayDate();
        return array(
            'id' => (int) $row['id'],
            'title' => isset($row['title']) ? (string) $row['title'] : '',
            'question' => isset($row['question']) ? (string) $row['question'] : '',
            'tali_label' => !empty($row['tali_label']) ? (string) $row['tali_label'] : 'ताली',
            'gali_label' => !empty($row['gali_label']) ? (string) $row['gali_label'] : 'गाली',
            'status' => isset($row['status']) ? (string) $row['status'] : 'active',
            'voting_open' => !empty($row['voting_open']),
            'show_results_before_vote' => !isset($row['show_results_before_vote']) || !empty($row['show_results_before_vote']),
            'tali' => $tali,
            'gali' => $gali,
            'total' => $total,
            'tali_pct' => $taliPct,
            'gali_pct' => $galiPct,
            'winner' => $winner,
            'date' => $created,
            'created_at' => isset($row['created_at']) ? (string) $row['created_at'] : '',
            'closed_at' => isset($row['closed_at']) ? (string) $row['closed_at'] : '',
        );
    }

    public function getActiveMoodSurveyTopic() {
        $this->ensureMoodSurveyTables();
        try {
            $stmt = $this->db->query("SELECT * FROM mood_survey_topics WHERE status = 'active' ORDER BY id DESC LIMIT 1");
            $row = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
            return $this->formatMoodSurveyTopicRow($row);
        } catch (Exception $e) {
            return null;
        }
    }

    public function getMoodSurveyTopicById($id) {
        $this->ensureMoodSurveyTables();
        $id = (int) $id;
        if ($id <= 0) {
            return null;
        }
        try {
            $stmt = $this->db->prepare('SELECT * FROM mood_survey_topics WHERE id = ? LIMIT 1');
            $stmt->execute(array($id));
            return $this->formatMoodSurveyTopicRow($stmt->fetch(PDO::FETCH_ASSOC));
        } catch (Exception $e) {
            return null;
        }
    }

    public function getMoodSurveyResults($date = null) {
        $topic = $this->getActiveMoodSurveyTopic();
        if ($topic) {
            return $topic;
        }
        return array(
            'id' => 0,
            'title' => '',
            'question' => $this->getSiteSetting('mood_survey_question', 'आज तपाईंको मूड के हो?'),
            'tali_label' => $this->getSiteSetting('mood_survey_tali_label', 'ताली'),
            'gali_label' => $this->getSiteSetting('mood_survey_gali_label', 'गाली'),
            'status' => 'active',
            'voting_open' => false,
            'show_results_before_vote' => true,
            'tali' => 0,
            'gali' => 0,
            'total' => 0,
            'tali_pct' => 0,
            'gali_pct' => 0,
            'winner' => 'tie',
            'date' => $this->getMoodSurveyTodayDate(),
            'created_at' => '',
            'closed_at' => '',
        );
    }

    public function hasMoodSurveyVotedToday($date = null) {
        $topic = $this->getActiveMoodSurveyTopic();
        if (!$topic || empty($topic['id'])) {
            return false;
        }
        $topicId = (int) $topic['id'];
        if (isset($_SESSION['mood_survey_votes']['t' . $topicId])) {
            return true;
        }
        $cookie = $this->getMoodSurveyCookieName($topicId);
        if (!empty($_COOKIE[$cookie])) {
            return true;
        }
        try {
            $stmt = $this->db->prepare('SELECT 1 FROM mood_survey_votes WHERE topic_id = ? AND voter_key = ? LIMIT 1');
            $stmt->execute(array($topicId, $this->getMoodSurveyVoterKey()));
            return (bool) $stmt->fetchColumn();
        } catch (Exception $e) {
            return false;
        }
    }

    public function getMoodSurveyUserChoice($date = null) {
        $topic = $this->getActiveMoodSurveyTopic();
        if (!$topic || empty($topic['id'])) {
            return '';
        }
        $topicId = (int) $topic['id'];
        if (isset($_SESSION['mood_survey_votes']['t' . $topicId])) {
            $c = $_SESSION['mood_survey_votes']['t' . $topicId];
            return ($c === 'tali' || $c === 'gali') ? $c : '';
        }
        $cookie = $this->getMoodSurveyCookieName($topicId);
        if (!empty($_COOKIE[$cookie]) && in_array($_COOKIE[$cookie], array('tali', 'gali'), true)) {
            return $_COOKIE[$cookie];
        }
        try {
            $stmt = $this->db->prepare('SELECT choice FROM mood_survey_votes WHERE topic_id = ? AND voter_key = ? LIMIT 1');
            $stmt->execute(array($topicId, $this->getMoodSurveyVoterKey()));
            $choice = $stmt->fetchColumn();
            return ($choice === 'tali' || $choice === 'gali') ? $choice : '';
        } catch (Exception $e) {
            return '';
        }
    }

    public function castMoodSurveyVote($choice) {
        $choice = ($choice === 'gali') ? 'gali' : (($choice === 'tali') ? 'tali' : '');
        $results = $this->getMoodSurveyResults();
        if ($choice === '') {
            return array('ok' => false, 'message' => 'अमान्य विकल्प।', 'results' => $results, 'voted' => $this->hasMoodSurveyVotedToday(), 'choice' => $this->getMoodSurveyUserChoice());
        }
        if (!$this->isMoodSurveyFrontendEnabled()) {
            return array('ok' => false, 'message' => 'सर्वेक्षण बन्द छ।', 'results' => $results, 'voted' => false, 'choice' => '');
        }
        if (empty($results['id']) || empty($results['voting_open']) || $results['status'] !== 'active') {
            return array('ok' => false, 'message' => 'मतदान अहिले बन्द छ।', 'results' => $results, 'voted' => $this->hasMoodSurveyVotedToday(), 'choice' => $this->getMoodSurveyUserChoice());
        }
        if ($this->hasMoodSurveyVotedToday()) {
            return array('ok' => true, 'message' => 'तपाईंले यो सर्वेक्षणमा पहिले नै मत दिनुभएको छ।', 'results' => $results, 'voted' => true, 'choice' => $this->getMoodSurveyUserChoice(), 'already' => true);
        }

        $this->ensureMoodSurveyTables();
        $topicId = (int) $results['id'];
        $voterKey = $this->getMoodSurveyVoterKey();
        $today = $this->getMoodSurveyTodayDate();
        try {
            $this->db->beginTransaction();
            $ins = $this->db->prepare('INSERT INTO mood_survey_votes (topic_id, voter_key, choice, vote_date) VALUES (?, ?, ?, ?)');
            $ins->execute(array($topicId, $voterKey, $choice, $today));
            if ($choice === 'tali') {
                $this->db->prepare('UPDATE mood_survey_topics SET tali = tali + 1 WHERE id = ?')->execute(array($topicId));
            } else {
                $this->db->prepare('UPDATE mood_survey_topics SET gali = gali + 1 WHERE id = ?')->execute(array($topicId));
            }
            $this->db->commit();
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $results = $this->getMoodSurveyResults();
            return array('ok' => true, 'message' => 'तपाईंले यो सर्वेक्षणमा पहिले नै मत दिनुभएको छ।', 'results' => $results, 'voted' => true, 'choice' => $this->getMoodSurveyUserChoice(), 'already' => true);
        }

        if (!isset($_SESSION['mood_survey_votes']) || !is_array($_SESSION['mood_survey_votes'])) {
            $_SESSION['mood_survey_votes'] = array();
        }
        $_SESSION['mood_survey_votes']['t' . $topicId] = $choice;

        $cookie = $this->getMoodSurveyCookieName($topicId);
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        setcookie($cookie, $choice, array(
            'expires' => time() + (86400 * 90),
            'path' => '/',
            'secure' => $secure,
            'httponly' => false,
            'samesite' => 'Lax',
        ));

        $results = $this->getMoodSurveyResults();
        return array('ok' => true, 'message' => 'धन्यवाद! तपाईंको मत दर्ता भयो।', 'results' => $results, 'voted' => true, 'choice' => $choice);
    }

    public function getMoodSurveyHistory($limit = 20) {
        $this->ensureMoodSurveyTables();
        $limit = max(1, min(100, (int) $limit));
        $out = array();
        try {
            $stmt = $this->db->query("SELECT * FROM mood_survey_topics ORDER BY id DESC LIMIT " . $limit);
            if ($stmt) {
                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $formatted = $this->formatMoodSurveyTopicRow($row);
                    if ($formatted) {
                        $out[] = $formatted;
                    }
                }
            }
        } catch (Exception $e) {
            return array();
        }
        return $out;
    }

    public function updateActiveMoodSurveyTopic(array $data) {
        $this->ensureMoodSurveyTables();
        $topic = $this->getActiveMoodSurveyTopic();
        if (!$topic || empty($topic['id'])) {
            return $this->publishMoodSurveyTopic($data);
        }
        $question = isset($data['question']) ? trim((string) $data['question']) : '';
        $title = isset($data['title']) ? trim((string) $data['title']) : '';
        $tali = isset($data['tali_label']) ? trim((string) $data['tali_label']) : 'ताली';
        $gali = isset($data['gali_label']) ? trim((string) $data['gali_label']) : 'गाली';
        if ($question === '') {
            return false;
        }
        if ($title === '') {
            $title = mb_substr($question, 0, 80);
        }
        if ($tali === '') {
            $tali = 'ताली';
        }
        if ($gali === '') {
            $gali = 'गाली';
        }
        $votingOpen = !empty($data['voting_open']) ? 1 : 0;
        $showBefore = !empty($data['show_results_before_vote']) ? 1 : 0;
        try {
            $stmt = $this->db->prepare('UPDATE mood_survey_topics SET title = ?, question = ?, tali_label = ?, gali_label = ?, voting_open = ?, show_results_before_vote = ? WHERE id = ? AND status = \'active\'');
            $stmt->execute(array(
                mb_substr($title, 0, 180),
                $question,
                mb_substr($tali, 0, 40),
                mb_substr($gali, 0, 40),
                $votingOpen,
                $showBefore,
                (int) $topic['id'],
            ));
            $this->saveSiteSettings(array(
                'mood_survey_question' => mb_substr($question, 0, 500),
                'mood_survey_tali_label' => mb_substr($tali, 0, 40),
                'mood_survey_gali_label' => mb_substr($gali, 0, 40),
            ));
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    /** Close current active topic and publish a new one (fresh votes). */
    public function publishMoodSurveyTopic(array $data) {
        $this->ensureMoodSurveyTables();
        $question = isset($data['question']) ? trim((string) $data['question']) : '';
        $title = isset($data['title']) ? trim((string) $data['title']) : '';
        $tali = isset($data['tali_label']) ? trim((string) $data['tali_label']) : 'ताली';
        $gali = isset($data['gali_label']) ? trim((string) $data['gali_label']) : 'गाली';
        if ($question === '') {
            return false;
        }
        if ($title === '') {
            $title = mb_substr($question, 0, 80);
        }
        if ($tali === '') {
            $tali = 'ताली';
        }
        if ($gali === '') {
            $gali = 'गाली';
        }
        $votingOpen = !isset($data['voting_open']) || !empty($data['voting_open']) ? 1 : 0;
        $showBefore = !isset($data['show_results_before_vote']) || !empty($data['show_results_before_vote']) ? 1 : 0;
        $now = (new DateTime('now', new DateTimeZone('Asia/Kathmandu')))->format('Y-m-d H:i:s');
        try {
            $this->db->beginTransaction();
            $this->db->exec("UPDATE mood_survey_topics SET status = 'closed', voting_open = 0, closed_at = " . $this->db->quote($now) . " WHERE status = 'active'");
            $ins = $this->db->prepare('INSERT INTO mood_survey_topics
                (title, question, tali_label, gali_label, status, voting_open, show_results_before_vote, tali, gali, created_at)
                VALUES (?, ?, ?, ?, \'active\', ?, ?, 0, 0, ?)');
            $ins->execute(array(
                mb_substr($title, 0, 180),
                $question,
                mb_substr($tali, 0, 40),
                mb_substr($gali, 0, 40),
                $votingOpen,
                $showBefore,
                $now,
            ));
            $this->db->commit();
            $this->saveSiteSettings(array(
                'mood_survey_question' => mb_substr($question, 0, 500),
                'mood_survey_tali_label' => mb_substr($tali, 0, 40),
                'mood_survey_gali_label' => mb_substr($gali, 0, 40),
            ));
            return true;
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return false;
        }
    }

    public function setMoodSurveyVotingOpen($open) {
        $topic = $this->getActiveMoodSurveyTopic();
        if (!$topic || empty($topic['id'])) {
            return false;
        }
        try {
            $stmt = $this->db->prepare('UPDATE mood_survey_topics SET voting_open = ? WHERE id = ?');
            $stmt->execute(array($open ? 1 : 0, (int) $topic['id']));
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    public function resetActiveMoodSurveyVotes() {
        $topic = $this->getActiveMoodSurveyTopic();
        if (!$topic || empty($topic['id'])) {
            return false;
        }
        $topicId = (int) $topic['id'];
        try {
            $this->db->beginTransaction();
            $this->db->prepare('DELETE FROM mood_survey_votes WHERE topic_id = ?')->execute(array($topicId));
            $this->db->prepare('UPDATE mood_survey_topics SET tali = 0, gali = 0 WHERE id = ?')->execute(array($topicId));
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return false;
        }
    }

}