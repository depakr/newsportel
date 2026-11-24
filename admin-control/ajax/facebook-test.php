<?php
include '../../system/application_top.php';
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['authid']) || $previlage != 'All') {
    echo json_encode(array('ok' => false, 'error' => 'Access denied'));
    exit;
}

require_once dirname(dirname(__DIR__)) . '/system/facebook_api.php';

$settings = $obj->getSiteSettings();
if (!halchal_facebook_is_configured($settings)) {
    echo json_encode(array('ok' => false, 'error' => 'Connect your Facebook Page first (use Auto Connect or paste a Page token).'));
    exit;
}

$pageId = trim($settings['facebook_page_id']);
$token = halchal_facebook_sanitize_token($settings['facebook_page_access_token']);
$creds = halchal_facebook_resolve_app_credentials($settings);
if ($creds['app_id'] !== '' && $pageId === $creds['app_id']) {
    $err = 'Saved Page ID matches App ID — that is wrong. Disconnect and Connect with Facebook, then pick your Page.';
    halchal_facebook_save_status($obj, '', $err);
    echo json_encode(array('ok' => false, 'error' => $err));
    exit;
}
$verify = halchal_facebook_verify_page_token($pageId, $token, $creds['app_id'], $creds['app_secret']);
if (!$verify['ok']) {
    halchal_facebook_save_status($obj, '', $verify['error']);
    echo json_encode(array('ok' => false, 'error' => $verify['error']));
    exit;
}

$name = $verify['name'];
$link = isset($verify['link']) ? $verify['link'] : '';
$expires = isset($verify['expires_at']) ? $verify['expires_at'] : '';
if ($expires !== '') {
    $obj->saveSiteSettings(array('facebook_token_expires_at' => $expires));
}

halchal_facebook_save_status($obj, date('Y-m-d H:i:s') . ' — Connection OK: ' . $name, '');
echo json_encode(array(
    'ok' => true,
    'name' => $name,
    'link' => $link,
    'page_id' => $pageId,
    'expires_at' => $expires,
    'token_never_expires' => ($expires === ''),
));
