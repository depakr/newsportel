<?php
/**
 * Facebook Page auto-post (Graph API).
 * @see https://developers.facebook.com/docs/pages-api/posts/
 */

define('HALCHAL_FB_GRAPH_VERSION', 'v21.0');

function halchal_facebook_settings_keys() {
    return array(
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
    );
}

function halchal_facebook_sanitize_token($token) {
    $token = trim((string) $token);
    $token = preg_replace('/\s+/', '', $token);
    return $token;
}

function halchal_facebook_is_configured($settings = null) {
    if ($settings === null && isset($GLOBALS['obj'])) {
        $settings = $GLOBALS['obj']->getSiteSettings();
    }
    if (!is_array($settings)) {
        return false;
    }
    $token = halchal_facebook_sanitize_token(isset($settings['facebook_page_access_token']) ? $settings['facebook_page_access_token'] : '');
    $pageId = isset($settings['facebook_page_id']) ? trim($settings['facebook_page_id']) : '';
    return strlen($token) >= 50 && $pageId !== '' && preg_match('/^\d+$/', $pageId);
}

/** Remove stored Page token and error state (for reconnect after error 190, etc.). */
function halchal_facebook_clear_connection_settings($obj) {
    halchal_facebook_clear_oauth_pages_session();
    $obj->saveSiteSettings(array(
        'facebook_page_access_token' => '',
        'facebook_page_id' => '',
        'facebook_page_name' => '',
        'facebook_connected_at' => '',
        'facebook_token_expires_at' => '',
        'facebook_last_error' => '',
        'facebook_last_success' => '',
        'facebook_auto_post' => '0',
    ));
}

/** Turn on auto-post after a successful Page connection. */
function halchal_facebook_enable_auto_post($obj) {
    $obj->saveSiteSettings(array('facebook_auto_post' => '1'));
}

function halchal_facebook_graph_get_url($url) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    $body = curl_exec($ch);
    $errno = curl_errno($ch);
    $err = curl_error($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($errno) {
        return array('ok' => false, 'error' => 'cURL error: ' . $err, 'http_code' => $code);
    }
    $data = json_decode($body, true);
    if (!is_array($data)) {
        return array('ok' => false, 'error' => 'Invalid response from Facebook', 'http_code' => $code, 'raw' => $body);
    }
    if (isset($data['error'])) {
        $msg = isset($data['error']['message']) ? $data['error']['message'] : 'Facebook API error';
        if (isset($data['error']['code'])) {
            $msg .= ' (code ' . $data['error']['code'] . ')';
        }
        return array('ok' => false, 'error' => $msg, 'http_code' => $code, 'data' => $data);
    }
    return array('ok' => true, 'data' => $data, 'http_code' => $code);
}

/** Verify App ID + Secret against Meta (client_credentials grant). */
function halchal_facebook_validate_app_credentials($appId, $appSecret) {
    $appId = trim((string) $appId);
    $appSecret = trim((string) $appSecret);
    if ($appId === '' || $appSecret === '') {
        return array('ok' => false, 'error' => 'App ID and App Secret are required.');
    }
    if (!preg_match('/^\d{10,20}$/', $appId)) {
        return array('ok' => false, 'error' => 'App ID should be numeric (10–20 digits).');
    }
    $res = halchal_facebook_graph_request('GET', 'oauth/access_token', array(
        'client_id' => $appId,
        'client_secret' => $appSecret,
        'grant_type' => 'client_credentials',
    ), '');
    if (!$res['ok']) {
        return array('ok' => false, 'error' => 'Meta rejected these credentials: ' . $res['error']);
    }
    if (empty($res['data']['access_token'])) {
        return array('ok' => false, 'error' => 'Meta did not return an app access token.');
    }
    return array('ok' => true, 'app_token' => $res['data']['access_token']);
}

function halchal_facebook_graph_request($method, $path, $params, $accessToken) {
    $method = strtoupper($method);
    $url = 'https://graph.facebook.com/' . HALCHAL_FB_GRAPH_VERSION . '/' . ltrim($path, '/');
    $params = is_array($params) ? $params : array();
    if ($accessToken !== '') {
        $params['access_token'] = $accessToken;
    }

    $ch = curl_init();
    if ($method === 'GET') {
        $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($params);
        curl_setopt($ch, CURLOPT_URL, $url);
    } else {
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
    }
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

    $body = curl_exec($ch);
    $errno = curl_errno($ch);
    $err = curl_error($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($errno) {
        return array('ok' => false, 'error' => 'cURL error: ' . $err, 'http_code' => $code);
    }
    $data = json_decode($body, true);
    if (!is_array($data)) {
        return array('ok' => false, 'error' => 'Invalid response from Facebook', 'http_code' => $code, 'raw' => $body);
    }
    if (isset($data['error'])) {
        $msg = isset($data['error']['message']) ? $data['error']['message'] : 'Facebook API error';
        if (isset($data['error']['code'])) {
            $msg .= ' (code ' . $data['error']['code'] . ')';
        }
        return array('ok' => false, 'error' => $msg, 'http_code' => $code, 'data' => $data);
    }
    return array('ok' => true, 'data' => $data, 'http_code' => $code);
}

function halchal_facebook_debug_token($userToken, $appId, $appSecret) {
    $appToken = $appId . '|' . $appSecret;
    return halchal_facebook_graph_request('GET', 'debug_token', array(
        'input_token' => $userToken,
    ), $appToken);
}

function halchal_facebook_exchange_code($code, $redirectUri, $appId, $appSecret) {
    return halchal_facebook_graph_request('GET', 'oauth/access_token', array(
        'client_id' => $appId,
        'client_secret' => $appSecret,
        'redirect_uri' => $redirectUri,
        'code' => $code,
    ), '');
}

/** Short-lived user token → long-lived (≈60 days). */
function halchal_facebook_exchange_long_lived($shortToken, $appId, $appSecret) {
    return halchal_facebook_graph_request('GET', 'oauth/access_token', array(
        'grant_type' => 'fb_exchange_token',
        'client_id' => $appId,
        'client_secret' => $appSecret,
        'fb_exchange_token' => $shortToken,
    ), '');
}

function halchal_facebook_sanitize_app_id($appId) {
    $appId = trim((string) $appId);
    $appId = preg_replace('/\s+/', '', $appId);
    if (preg_match('/^\d{10,20}$/', $appId)) {
        return $appId;
    }
    return '';
}

function halchal_facebook_config_app_id() {
    return halchal_facebook_sanitize_app_id(defined('FACEBOOK_APP_ID') ? FACEBOOK_APP_ID : '');
}

function halchal_facebook_config_app_secret() {
    return (defined('FACEBOOK_APP_SECRET') && FACEBOOK_APP_SECRET !== '') ? trim((string) FACEBOOK_APP_SECRET) : '';
}

/** App credentials pre-set in config.php (admin never types App ID). */
function halchal_facebook_is_bundled_app() {
    return halchal_facebook_config_app_id() !== '' && halchal_facebook_config_app_secret() !== '';
}

function halchal_facebook_resolve_app_credentials($settings, $postAppId = null, $postSecret = null) {
    if (!is_array($settings)) {
        $settings = array();
    }

    $fromPost = $postAppId !== null ? halchal_facebook_sanitize_app_id($postAppId) : '';
    $fromConfig = halchal_facebook_config_app_id();
    $fromDb = halchal_facebook_sanitize_app_id(isset($settings['facebook_app_id']) ? $settings['facebook_app_id'] : '');

    if ($fromPost !== '') {
        $appId = $fromPost;
    } elseif ($fromConfig !== '') {
        $appId = $fromConfig;
    } else {
        $appId = $fromDb;
    }

    $secret = $postSecret !== null ? trim((string) $postSecret) : '';
    if ($secret === '') {
        $secret = halchal_facebook_config_app_secret();
    }
    if ($secret === '') {
        $secret = trim(isset($settings['facebook_app_secret']) ? $settings['facebook_app_secret'] : '');
    }

    return array('app_id' => $appId, 'app_secret' => $secret);
}

function halchal_facebook_app_credentials_ready($settings, $postAppId = null, $postSecret = null) {
    $c = halchal_facebook_resolve_app_credentials($settings, $postAppId, $postSecret);
    return halchal_facebook_sanitize_app_id($c['app_id']) !== '' && $c['app_secret'] !== '';
}

/**
 * Validate credentials and start OAuth — returns ok + oauth_url or error (shown in admin, not on Facebook).
 */
function halchal_facebook_prepare_connect($obj, $settings) {
    $creds = halchal_facebook_resolve_app_credentials($settings);
    if (!halchal_facebook_app_credentials_ready($settings)) {
        return array('ok' => false, 'error' => 'Facebook App ID and App Secret are missing. Set FACEBOOK_APP_ID and FACEBOOK_APP_SECRET in system/config.php.');
    }

    $live = halchal_facebook_validate_app_credentials($creds['app_id'], $creds['app_secret']);
    if (!$live['ok']) {
        return array('ok' => false, 'error' => $live['error']);
    }

    $save = array(
        'facebook_app_id' => $creds['app_id'],
        'facebook_last_error' => '',
    );
    if ($creds['app_secret'] !== '') {
        $save['facebook_app_secret'] = $creds['app_secret'];
    }
    $obj->saveSiteSettings($save);

    $oauthUrl = halchal_facebook_begin_oauth($creds['app_id']);
    if ($oauthUrl === '') {
        return array('ok' => false, 'error' => 'Invalid Facebook App ID format. Use the numeric App ID from developers.facebook.com.');
    }

    return array('ok' => true, 'oauth_url' => $oauthUrl, 'app_id' => $creds['app_id']);
}

function halchal_facebook_begin_oauth($appId) {
    $appId = halchal_facebook_sanitize_app_id($appId);
    if ($appId === '') {
        return '';
    }
    if (function_exists('random_bytes')) {
        $state = bin2hex(random_bytes(16));
    } else {
        $state = bin2hex(openssl_random_pseudo_bytes(16));
    }
    $_SESSION['facebook_oauth_state'] = $state;
    return halchal_facebook_oauth_url($appId, $state);
}

function halchal_facebook_page_preference_slug($settings) {
    $pref = isset($settings['facebook_page_preference']) ? trim($settings['facebook_page_preference']) : '';
    if ($pref === '') {
        $pref = 'udaypostnepal';
    }
    return strtolower(preg_replace('/[^a-z0-9]/', '', $pref));
}

function halchal_facebook_page_match_score($page, $settings) {
    $score = 0;
    $prefRaw = isset($settings['facebook_page_preference']) ? trim($settings['facebook_page_preference']) : '';
    $prefSlug = halchal_facebook_page_preference_slug($settings);
    $preferredId = isset($settings['facebook_page_id']) ? trim($settings['facebook_page_id']) : '';
    $storedName = isset($settings['facebook_page_name']) ? strtolower($settings['facebook_page_name']) : '';
    $id = isset($page['id']) ? (string) $page['id'] : '';
    $name = isset($page['name']) ? strtolower($page['name']) : '';
    $link = isset($page['link']) ? strtolower($page['link']) : '';
    $nameSlug = strtolower(preg_replace('/[^a-z0-9]/', '', $name));

    if ($preferredId !== '' && $id === $preferredId) {
        $score += 100;
    }
    if ($prefSlug !== '' && $link !== '' && strpos($link, $prefSlug) !== false) {
        $score += 80;
    }
    if ($prefSlug !== '' && $nameSlug !== '' && (strpos($nameSlug, $prefSlug) !== false || strpos($prefSlug, $nameSlug) !== false)) {
        $score += 70;
    }
    if ($storedName !== '' && $name !== '' && $name === $storedName) {
        $score += 90;
    }
    if ($prefRaw !== '' && $name !== '' && stripos($name, $prefRaw) !== false) {
        $score += 60;
    }
    $tokens = preg_split('/[^a-z0-9]+/', strtolower($prefRaw !== '' ? $prefRaw : $prefSlug));
    foreach ($tokens as $t) {
        if (strlen($t) < 3) {
            continue;
        }
        if ($name !== '' && strpos($name, $t) !== false) {
            $score += 25;
        }
        if ($link !== '' && strpos($link, $t) !== false) {
            $score += 20;
        }
    }
    if (stripos($name, 'uday') !== false && stripos($name, 'post') !== false) {
        $score += 35;
    }
    if (stripos($link, 'udaypost') !== false) {
        $score += 30;
    }
    return $score;
}

function halchal_facebook_pick_best_page($pages, $settings) {
    if (!is_array($pages) || count($pages) === 0) {
        return null;
    }
    if (count($pages) === 1) {
        return $pages[0];
    }
    $best = $pages[0];
    $bestScore = halchal_facebook_page_match_score($best, $settings);
    foreach ($pages as $p) {
        $s = halchal_facebook_page_match_score($p, $settings);
        if ($s > $bestScore) {
            $bestScore = $s;
            $best = $p;
        }
    }
    return $best;
}

function halchal_facebook_should_auto_pick_page($pages, $settings) {
    if (!is_array($pages) || count($pages) === 0) {
        return false;
    }
    if (count($pages) === 1) {
        return true;
    }
    if (!isset($settings['facebook_auto_pick_page']) || $settings['facebook_auto_pick_page'] !== '1') {
        return false;
    }
    $best = halchal_facebook_pick_best_page($pages, $settings);
    return halchal_facebook_page_match_score($best, $settings) >= 25;
}

function halchal_facebook_token_expires_from_debug($debugData) {
    if (!is_array($debugData) || !isset($debugData['data']) || !is_array($debugData['data'])) {
        return '';
    }
    $d = $debugData['data'];
    if (!empty($d['expires_at']) && (int) $d['expires_at'] > 0) {
        return date('Y-m-d H:i:s', (int) $d['expires_at']);
    }
    if (!empty($d['data_access_expires_at']) && (int) $d['data_access_expires_at'] > 0) {
        return date('Y-m-d H:i:s', (int) $d['data_access_expires_at']);
    }
    return '';
}

function halchal_facebook_verify_page_token($pageId, $pageToken, $appId = '', $appSecret = '') {
    $pageId = trim((string) $pageId);
    $pageToken = halchal_facebook_sanitize_token($pageToken);
    if ($pageToken === '' || strlen($pageToken) < 50) {
        return array('ok' => false, 'error' => 'Page access token is missing or invalid. Use Auto Connect again.');
    }
    $info = halchal_facebook_get_page_info($pageId, $pageToken);
    if (!$info['ok']) {
        return $info;
    }
    $expires = '';
    if ($appId !== '' && $appSecret !== '') {
        $dbg = halchal_facebook_debug_token($pageToken, $appId, $appSecret);
        if ($dbg['ok']) {
            $expires = halchal_facebook_token_expires_from_debug($dbg);
        }
    }
    return array(
        'ok' => true,
        'name' => isset($info['data']['name']) ? $info['data']['name'] : $pageId,
        'link' => isset($info['data']['link']) ? $info['data']['link'] : '',
        'expires_at' => $expires,
    );
}

/**
 * Save Page connection and verify token (auto-test).
 */
function halchal_facebook_save_page_connection($obj, $pageId, $pageToken, $pageName, $appId = '', $appSecret = '') {
    $pageId = trim($pageId);
    $pageToken = halchal_facebook_sanitize_token($pageToken);
    if ($pageId === '' || $pageToken === '') {
        return array('ok' => false, 'error' => 'Missing Page ID or access token.');
    }

    $appId = halchal_facebook_sanitize_app_id($appId !== '' ? $appId : (defined('FACEBOOK_APP_ID') ? FACEBOOK_APP_ID : ''));
    if ($appId !== '' && $pageId === $appId) {
        return array('ok' => false, 'error' => 'That ID is your Facebook App ID, not a Page ID. Click Connect with Facebook and select your Page (e.g. cscenter).');
    }

    $verify = halchal_facebook_verify_page_token($pageId, $pageToken, $appId, $appSecret);
    if (!$verify['ok']) {
        halchal_facebook_save_status($obj, '', $verify['error']);
        return array('ok' => false, 'error' => $verify['error']);
    }

    $name = $pageName !== '' ? $pageName : $verify['name'];
    $opts = array(
        'facebook_page_id' => $pageId,
        'facebook_page_name' => $name,
        'facebook_page_access_token' => $pageToken,
        'facebook_connected_at' => date('Y-m-d H:i:s'),
        'facebook_last_error' => '',
        'facebook_token_expires_at' => isset($verify['expires_at']) ? $verify['expires_at'] : '',
    );
    $obj->saveSiteSettings($opts);
    halchal_facebook_enable_auto_post($obj);
    halchal_facebook_save_status($obj, date('Y-m-d H:i:s') . ' — Connected: ' . $name, '');
    return array('ok' => true, 'name' => $name, 'link' => isset($verify['link']) ? $verify['link'] : '', 'page_id' => $pageId);
}

function halchal_facebook_store_oauth_pages_session($pages) {
    $list = array();
    if (!is_array($pages)) {
        $pages = array();
    }
    foreach ($pages as $p) {
        if (!isset($p['id'], $p['access_token'])) {
            continue;
        }
        $list[] = array(
            'id' => (string) $p['id'],
            'name' => isset($p['name']) ? (string) $p['name'] : '',
            'link' => isset($p['link']) ? (string) $p['link'] : '',
            'access_token' => (string) $p['access_token'],
        );
    }
    $_SESSION['facebook_oauth_pages'] = $list;
    $_SESSION['facebook_oauth_pages_at'] = time();
}

function halchal_facebook_get_oauth_pages_session() {
    if (empty($_SESSION['facebook_oauth_pages']) || !is_array($_SESSION['facebook_oauth_pages'])) {
        return array();
    }
    $at = isset($_SESSION['facebook_oauth_pages_at']) ? (int) $_SESSION['facebook_oauth_pages_at'] : 0;
    if ($at > 0 && (time() - $at) > 3600) {
        unset($_SESSION['facebook_oauth_pages'], $_SESSION['facebook_oauth_pages_at']);
        return array();
    }
    return $_SESSION['facebook_oauth_pages'];
}

function halchal_facebook_clear_oauth_pages_session() {
    unset($_SESSION['facebook_oauth_pages'], $_SESSION['facebook_oauth_pages_at']);
}

function halchal_facebook_find_oauth_page_by_id($pageId) {
    $pageId = trim((string) $pageId);
    foreach (halchal_facebook_get_oauth_pages_session() as $p) {
        if (isset($p['id']) && $p['id'] === $pageId) {
            return $p;
        }
    }
    return null;
}

function halchal_facebook_get_user_pages($userAccessToken) {
    $all = array();
    $path = 'me/accounts';
    $params = array('fields' => 'id,name,access_token,link', 'limit' => 100);
    $guard = 0;
    while ($path !== null && $guard < 10) {
        $guard++;
        $res = halchal_facebook_graph_request('GET', $path, $params, $userAccessToken);
        if (!$res['ok']) {
            return $res;
        }
        $chunk = isset($res['data']['data']) && is_array($res['data']['data']) ? $res['data']['data'] : array();
        $all = array_merge($all, $chunk);
        if (!empty($res['data']['paging']['next'])) {
            $nextRes = halchal_facebook_graph_get_url($res['data']['paging']['next']);
            if (!$nextRes['ok']) {
                break;
            }
            $all = array_merge($all, isset($nextRes['data']['data']) && is_array($nextRes['data']['data']) ? $nextRes['data']['data'] : array());
            $path = null;
        } else {
            $path = null;
        }
        $params = array();
    }
    return array('ok' => true, 'data' => array('data' => $all));
}

function halchal_facebook_get_page_info($pageId, $pageToken) {
    return halchal_facebook_graph_request('GET', $pageId, array(
        'fields' => 'id,name,link',
    ), $pageToken);
}

function halchal_facebook_build_news_url($newsRow) {
    $base = rtrim(defined('SITE_URL') ? SITE_URL : '', '/');
    $id = isset($newsRow['uin']) ? (int) $newsRow['uin'] : 0;
    $posted = isset($newsRow['posted_on']) ? $newsRow['posted_on'] : '';
    if ($id <= 0) {
        return $base . '/';
    }
    return $base . '/news-details/' . $id . '/' . rawurlencode($posted);
}

function halchal_facebook_build_message($newsRow, $settings) {
    $title = isset($newsRow['n01title']) ? stripslashes($newsRow['n01title']) : '';
    $url = halchal_facebook_build_news_url($newsRow);
    $excerpt = '';
    if (!empty($newsRow['shortdesc'])) {
        $excerpt = strip_tags(stripslashes($newsRow['shortdesc']));
    } elseif (!empty($newsRow['meta_description'])) {
        $excerpt = strip_tags($newsRow['meta_description']);
    }
    if (function_exists('mb_strlen') && mb_strlen($excerpt) > 300) {
        $excerpt = mb_substr($excerpt, 0, 297) . '...';
    } elseif (strlen($excerpt) > 300) {
        $excerpt = substr($excerpt, 0, 297) . '...';
    }

    $tpl = isset($settings['facebook_post_template']) ? trim($settings['facebook_post_template']) : '{title}';
    if ($tpl === '') {
        $tpl = '{title}';
    }
    $msg = str_replace(
        array('{title}', '{url}', '{excerpt}'),
        array($title, $url, $excerpt),
        $tpl
    );
    $msg = trim($msg);
    if (isset($settings['facebook_append_excerpt']) && $settings['facebook_append_excerpt'] === '1' && $excerpt !== '' && strpos($msg, $excerpt) === false) {
        $msg = trim($msg . "\n\n" . $excerpt);
    }
    return $msg;
}

/**
 * Post link + message to Page feed. Returns array with ok, post_id, error.
 */
function halchal_facebook_post_news_link($newsRow, $settings = null) {
    if ($settings === null && isset($GLOBALS['obj'])) {
        $settings = $GLOBALS['obj']->getSiteSettings();
    }
    if (!is_array($settings) || !halchal_facebook_is_configured($settings)) {
        return array('ok' => false, 'error' => 'Facebook Page is not connected.');
    }
    if (!isset($settings['facebook_auto_post']) || $settings['facebook_auto_post'] !== '1') {
        return array('ok' => false, 'skipped' => true, 'reason' => 'disabled');
    }

    $pageId = trim($settings['facebook_page_id']);
    $token = halchal_facebook_sanitize_token($settings['facebook_page_access_token']);
    $creds = halchal_facebook_resolve_app_credentials($settings);
    if ($creds['app_id'] !== '' && $pageId === $creds['app_id']) {
        $err = 'Saved Facebook Page ID is actually your App ID (' . $pageId . '). Disconnect and Connect with Facebook again, then select the real Page.';
        if (isset($GLOBALS['obj'])) {
            halchal_facebook_save_status($GLOBALS['obj'], '', $err);
        }
        return array('ok' => false, 'error' => $err);
    }
    $link = halchal_facebook_build_news_url($newsRow);
    $message = halchal_facebook_build_message($newsRow, $settings);

    $res = halchal_facebook_graph_request('POST', $pageId . '/feed', array(
        'message' => $message,
        'link' => $link,
    ), $token);

    if (!$res['ok']) {
        return array('ok' => false, 'error' => $res['error']);
    }
    $postId = isset($res['data']['id']) ? $res['data']['id'] : '';
    return array('ok' => true, 'post_id' => $postId, 'message' => $message, 'link' => $link);
}

/**
 * Post any public page link to Facebook Page (weather, forex, etc.).
 */
function halchal_facebook_post_page_link($message, $link, $settings = null) {
    if ($settings === null && isset($GLOBALS['obj'])) {
        $settings = $GLOBALS['obj']->getSiteSettings();
    }
    if (!is_array($settings) || !halchal_facebook_is_configured($settings)) {
        return array('ok' => false, 'error' => 'Facebook Page is not connected.');
    }
    $message = trim((string) $message);
    $link = trim((string) $link);
    if ($message === '' || $link === '') {
        return array('ok' => false, 'error' => 'Message and link are required.');
    }
    $pageId = trim($settings['facebook_page_id']);
    $token = halchal_facebook_sanitize_token($settings['facebook_page_access_token']);
    $res = halchal_facebook_graph_request('POST', $pageId . '/feed', array(
        'message' => $message,
        'link' => $link,
    ), $token);
    if (!$res['ok']) {
        return array('ok' => false, 'error' => $res['error']);
    }
    $postId = isset($res['data']['id']) ? $res['data']['id'] : '';
    return array('ok' => true, 'post_id' => $postId, 'message' => $message, 'link' => $link);
}

function halchal_facebook_save_status($obj, $successMsg, $errorMsg) {
    $opts = array();
    if ($successMsg !== '') {
        $opts['facebook_last_success'] = $successMsg;
        $opts['facebook_last_error'] = '';
    }
    if ($errorMsg !== '') {
        $opts['facebook_last_error'] = $errorMsg;
    }
    if (!empty($opts)) {
        $obj->saveSiteSettings($opts);
    }
}

function halchal_facebook_ensure_news_column($db) {
    try {
        $stmt = $db->query("SHOW COLUMNS FROM " . NEWS . " LIKE 'fb_post_id'");
        if ($stmt && $stmt->rowCount() === 0) {
            $db->exec("ALTER TABLE " . NEWS . " ADD COLUMN fb_post_id VARCHAR(128) NULL DEFAULT NULL AFTER meta_keywords");
        }
    } catch (Exception $e) {
        // ignore
    }
}

/**
 * Auto-post when news is published (not draft, not scheduled).
 * @param object $obj Functions instance
 * @param int $newsId
 * @param bool $allow_if_already_posted Only true for manual retry
 */
function halchal_facebook_maybe_post_news($obj, $newsId, $allow_if_already_posted = false) {
    halchal_facebook_ensure_news_column($obj->db);

    $newsId = (int) $newsId;
    if ($newsId <= 0) {
        return array('ok' => false, 'skipped' => true, 'reason' => 'invalid_id');
    }

    $news = $obj->getNews($newsId);
    if (!$news || !is_array($news)) {
        return array('ok' => false, 'skipped' => true, 'reason' => 'not_found');
    }

    if ((int) $news['n01draft'] === 1) {
        return array('ok' => false, 'skipped' => true, 'reason' => 'draft');
    }
    if ((int) $news['scheduled'] === 1) {
        return array('ok' => false, 'skipped' => true, 'reason' => 'scheduled');
    }

    if (!$allow_if_already_posted && !empty($news['fb_post_id'])) {
        return array('ok' => false, 'skipped' => true, 'reason' => 'already_posted');
    }

    $settings = $obj->getSiteSettings();
    if (!isset($settings['facebook_auto_post']) || $settings['facebook_auto_post'] !== '1') {
        return array('ok' => false, 'skipped' => true, 'reason' => 'disabled');
    }

    $result = halchal_facebook_post_news_link($news, $settings);

    if ($result['ok'] && !empty($result['post_id'])) {
        try {
            $stmt = $obj->db->prepare('UPDATE ' . NEWS . ' SET fb_post_id = ? WHERE uin = ?');
            $stmt->execute(array($result['post_id'], $newsId));
        } catch (Exception $e) {
            // column may be missing
        }
        halchal_facebook_save_status($obj, date('Y-m-d H:i:s') . ' — Posted: ' . stripslashes($news['n01title']), '');
        return $result;
    }

    $err = isset($result['error']) ? $result['error'] : 'Unknown error';
    halchal_facebook_save_status($obj, '', $err);
    return array('ok' => false, 'error' => $err);
}

function halchal_facebook_oauth_redirect_uri() {
    return rtrim(defined('ADMIN_URL') ? ADMIN_URL : '', '/') . '/facebook-callback.php';
}

function halchal_facebook_oauth_url($appId, $state) {
    $appId = halchal_facebook_sanitize_app_id($appId);
    if ($appId === '') {
        return '';
    }
    $redirect = halchal_facebook_oauth_redirect_uri();
    $scopes = 'pages_manage_posts,pages_show_list,pages_read_engagement,pages_manage_metadata';
    return 'https://www.facebook.com/' . HALCHAL_FB_GRAPH_VERSION . '/dialog/oauth?' . http_build_query(array(
        'client_id' => $appId,
        'redirect_uri' => $redirect,
        'state' => $state,
        'scope' => $scopes,
        'response_type' => 'code',
        'auth_type' => 'rerequest',
    ));
}

/**
 * Full OAuth handoff after Facebook redirects with ?code=
 */
function halchal_facebook_complete_oauth_code($obj, $code, $settings) {
    $creds = halchal_facebook_resolve_app_credentials($settings);
    $appId = $creds['app_id'];
    $appSecret = $creds['app_secret'];
    if ($code === '' || !halchal_facebook_app_credentials_ready($settings)) {
        return array('ok' => false, 'error' => 'Missing authorization code or app credentials.');
    }

    $redirectUri = halchal_facebook_oauth_redirect_uri();
    $tokenRes = halchal_facebook_exchange_code($code, $redirectUri, $appId, $appSecret);
    if (!$tokenRes['ok']) {
        halchal_facebook_save_status($obj, '', $tokenRes['error']);
        return array('ok' => false, 'error' => 'Could not get access token: ' . $tokenRes['error']);
    }

    $userToken = isset($tokenRes['data']['access_token']) ? $tokenRes['data']['access_token'] : '';
    if ($userToken === '') {
        return array('ok' => false, 'error' => 'Empty access token from Facebook.');
    }

    $longRes = halchal_facebook_exchange_long_lived($userToken, $appId, $appSecret);
    if ($longRes['ok'] && !empty($longRes['data']['access_token'])) {
        $userToken = $longRes['data']['access_token'];
    }

    $pagesRes = halchal_facebook_get_user_pages($userToken);
    if (!$pagesRes['ok']) {
        halchal_facebook_save_status($obj, '', $pagesRes['error']);
        return array('ok' => false, 'error' => 'Could not load your Facebook Pages: ' . $pagesRes['error']);
    }

    $pages = isset($pagesRes['data']['data']) && is_array($pagesRes['data']['data']) ? $pagesRes['data']['data'] : array();
    if (count($pages) === 0) {
        return array('ok' => false, 'error' => 'No Facebook Pages found. Log in with a user who manages your Page.');
    }

    if (halchal_facebook_should_auto_pick_page($pages, $settings)) {
        $chosen = halchal_facebook_pick_best_page($pages, $settings);
        $save = halchal_facebook_save_page_connection(
            $obj,
            $chosen['id'],
            $chosen['access_token'],
            isset($chosen['name']) ? $chosen['name'] : '',
            $appId,
            $appSecret
        );
        if ($save['ok']) {
            return array('ok' => true, 'mode' => 'auto', 'name' => $save['name']);
        }
        return array('ok' => false, 'error' => $save['error']);
    }

    halchal_facebook_store_oauth_pages_session($pages);
    return array('ok' => true, 'mode' => 'pick', 'pages' => count($pages));
}
