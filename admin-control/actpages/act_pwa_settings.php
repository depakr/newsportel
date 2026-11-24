<?php
if (!isset($_SESSION['authid']) || $previlage != 'All') {
    $obj->redirect(ADMIN_URL);
    exit;
}
if (!isset($_POST['btn_pwa_settings'])) {
    $obj->redirect('?page=pwa-settings');
    exit;
}

require_once dirname(dirname(__DIR__)) . '/system/pwa_helpers.php';

$current = $obj->getSiteSettings();
$pwaDir = APP_ROOT . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'pwa' . DIRECTORY_SEPARATOR;
if (!is_dir($pwaDir)) {
    @mkdir($pwaDir, 0755, true);
}

$displayAllowed = array('standalone', 'fullscreen', 'minimal-ui', 'browser');
$orientAllowed = array(
    'any', 'natural', 'landscape', 'landscape-primary', 'landscape-secondary',
    'portrait', 'portrait-primary', 'portrait-secondary',
);

$display = isset($_POST['pwa_display']) ? $_POST['pwa_display'] : 'standalone';
if (!in_array($display, $displayAllowed, true)) {
    $display = 'standalone';
}
$orientation = isset($_POST['pwa_orientation']) ? $_POST['pwa_orientation'] : 'portrait-primary';
if (!in_array($orientation, $orientAllowed, true)) {
    $orientation = 'portrait-primary';
}
$iconMode = isset($_POST['pwa_icon_mode']) ? $_POST['pwa_icon_mode'] : 'logo';
if (!in_array($iconMode, array('logo', 'favicon'), true)) {
    $iconMode = 'logo';
}
$dir = isset($_POST['pwa_dir']) ? $_POST['pwa_dir'] : 'ltr';
if (!in_array($dir, array('ltr', 'rtl', 'auto'), true)) {
    $dir = 'ltr';
}

$delay = isset($_POST['pwa_install_delay']) ? (int) $_POST['pwa_install_delay'] : 8;
if ($delay < 0) {
    $delay = 0;
}
if ($delay > 120) {
    $delay = 120;
}

$repeatDelay = isset($_POST['pwa_install_repeat_delay']) ? (int) $_POST['pwa_install_repeat_delay'] : 90;
if ($repeatDelay < 15) {
    $repeatDelay = 15;
}
if ($repeatDelay > 86400) {
    $repeatDelay = 86400;
}
$repeatMax = isset($_POST['pwa_install_repeat_max']) ? (int) $_POST['pwa_install_repeat_max'] : 0;
if ($repeatMax < 0) {
    $repeatMax = 0;
}
if ($repeatMax > 999) {
    $repeatMax = 999;
}

$cacheVer = isset($_POST['pwa_cache_version']) ? preg_replace('/[^a-zA-Z0-9._-]/', '', trim($_POST['pwa_cache_version'])) : '1';
if ($cacheVer === '') {
    $cacheVer = '1';
}

$options = array(
    'pwa_enabled' => isset($_POST['pwa_enabled']) ? '1' : '0',
    'pwa_name' => isset($_POST['pwa_name']) ? trim($_POST['pwa_name']) : '',
    'pwa_short_name' => isset($_POST['pwa_short_name']) ? trim($_POST['pwa_short_name']) : '',
    'pwa_description' => isset($_POST['pwa_description']) ? trim($_POST['pwa_description']) : '',
    'pwa_start_url' => isset($_POST['pwa_start_url']) ? trim($_POST['pwa_start_url']) : './',
    'pwa_scope' => isset($_POST['pwa_scope']) ? trim($_POST['pwa_scope']) : './',
    'pwa_display' => $display,
    'pwa_orientation' => $orientation,
    'pwa_theme_color' => halchal_pwa_valid_color(isset($_POST['pwa_theme_color']) ? $_POST['pwa_theme_color'] : '', '#1e5552'),
    'pwa_background_color' => halchal_pwa_valid_color(isset($_POST['pwa_background_color']) ? $_POST['pwa_background_color'] : '', '#1a3030'),
    'pwa_lang' => isset($_POST['pwa_lang']) ? trim($_POST['pwa_lang']) : 'ne',
    'pwa_dir' => $dir,
    'pwa_categories' => isset($_POST['pwa_categories']) ? trim($_POST['pwa_categories']) : 'news',
    'pwa_manifest_id' => isset($_POST['pwa_manifest_id']) ? trim($_POST['pwa_manifest_id']) : '',
    'pwa_id' => isset($_POST['pwa_id']) ? trim($_POST['pwa_id']) : '',
    'pwa_icon_mode' => $iconMode,
    'pwa_icon_192' => isset($current['pwa_icon_192']) ? $current['pwa_icon_192'] : '',
    'pwa_icon_512' => isset($current['pwa_icon_512']) ? $current['pwa_icon_512'] : '',
    'pwa_apple_touch' => isset($current['pwa_apple_touch']) ? $current['pwa_apple_touch'] : '',
    'pwa_offline_enabled' => isset($_POST['pwa_offline_enabled']) ? '1' : '0',
    'pwa_cache_version' => $cacheVer,
    'pwa_cache_extra' => isset($_POST['pwa_cache_extra']) ? trim($_POST['pwa_cache_extra']) : '',
    'pwa_install_prompt' => isset($_POST['pwa_install_prompt']) ? '1' : '0',
    'pwa_install_title' => isset($_POST['pwa_install_title']) ? trim($_POST['pwa_install_title']) : 'Install app',
    'pwa_install_message' => isset($_POST['pwa_install_message']) ? trim($_POST['pwa_install_message']) : '',
    'pwa_install_delay' => (string) $delay,
    'pwa_install_repeat_delay' => (string) $repeatDelay,
    'pwa_install_repeat_max' => (string) $repeatMax,
    'onesignal_app_id' => isset($_POST['onesignal_app_id']) ? trim($_POST['onesignal_app_id']) : '',
    'onesignal_rest_api_key' => isset($_POST['onesignal_rest_api_key']) ? trim($_POST['onesignal_rest_api_key']) : '',
    'news_push_enabled' => isset($_POST['news_push_enabled']) ? '1' : '0',
);

$uploadMap = array(
    'pwa_icon_192_file' => array('key' => 'pwa_icon_192', 'name' => 'icon-192'),
    'pwa_icon_512_file' => array('key' => 'pwa_icon_512', 'name' => 'icon-512'),
    'pwa_apple_touch_file' => array('key' => 'pwa_apple_touch', 'name' => 'apple-touch'),
);

foreach ($uploadMap as $field => $meta) {
    if (!isset($_FILES[$field]['error']) || $_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        continue;
    }
    $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, array('png', 'jpg', 'jpeg', 'webp'), true)) {
        continue;
    }
    $destName = $meta['name'] . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
    $dest = $pwaDir . $destName;
    if (move_uploaded_file($_FILES[$field]['tmp_name'], $dest)) {
        $options[$meta['key']] = $destName;
    }
}

if (isset($_POST['pwa_clear_icon_192']) && $_POST['pwa_clear_icon_192'] === '1') {
    $options['pwa_icon_192'] = '';
}
if (isset($_POST['pwa_clear_icon_512']) && $_POST['pwa_clear_icon_512'] === '1') {
    $options['pwa_icon_512'] = '';
}
if (isset($_POST['pwa_clear_apple_touch']) && $_POST['pwa_clear_apple_touch'] === '1') {
    $options['pwa_apple_touch'] = '';
}

$curPwaVer = (int) $obj->getSiteSetting('pwa_cache_version', '1');
$options['pwa_cache_version'] = (string) max((int) $cacheVer, $curPwaVer + 1);

$obj->saveSiteSettings($options);
Page_finder::set_message('PWA settings saved. If the install icon still looks old, bump Cache version again or clear site data in the browser.', 'success');
$obj->redirect('?page=pwa-settings');
