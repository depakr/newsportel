<?php
if (!isset($_SESSION['authid']) || $previlage != 'All') {
    $obj->redirect(ADMIN_URL);
    exit;
}

require_once dirname(dirname(__DIR__)) . '/system/facebook_api.php';

if (isset($_POST['btn_facebook_disconnect']) || isset($_POST['btn_facebook_clear'])) {
    halchal_facebook_clear_connection_settings($obj);
    $msg = isset($_POST['btn_facebook_clear'])
        ? 'Facebook connection cleared. You can connect again with Auto Connect.'
        : 'Facebook Page disconnected.';
    Page_finder::set_message($msg, 'success');
    $obj->redirect('?page=facebook-settings');
    exit;
}

if (isset($_POST['btn_facebook_connect'])) {
    $current = $obj->getSiteSettings();
    $appId = isset($_POST['facebook_app_id']) ? trim($_POST['facebook_app_id']) : '';
    $appSecret = isset($_POST['facebook_app_secret']) ? trim($_POST['facebook_app_secret']) : '';
    $creds = halchal_facebook_resolve_app_credentials($current, $appId, $appSecret);

    if (!halchal_facebook_app_credentials_ready($current, $appId, $appSecret)) {
        Page_finder::set_message('Enter Facebook App ID and App Secret (or save secret once, then connect).', 'danger');
        $obj->redirect('?page=facebook-settings');
        exit;
    }

    $saveOpts = array('facebook_app_id' => $creds['app_id']);
    if ($appSecret !== '') {
        $saveOpts['facebook_app_secret'] = $creds['app_secret'];
    }
    if (isset($_POST['facebook_page_preference'])) {
        $saveOpts['facebook_page_preference'] = trim($_POST['facebook_page_preference']);
    }
    if (isset($_POST['facebook_auto_pick_page'])) {
        $saveOpts['facebook_auto_pick_page'] = '1';
    } else {
        $saveOpts['facebook_auto_pick_page'] = '0';
    }
    $obj->saveSiteSettings($saveOpts);

    $result = halchal_facebook_prepare_connect($obj, $obj->getSiteSettings());
    if (!$result['ok']) {
        Page_finder::set_message($result['error'], 'danger');
        $obj->redirect('?page=facebook-settings');
        exit;
    }
    $obj->redirect($result['oauth_url']);
    exit;
}

if (!isset($_POST['btn_facebook_settings'])) {
    $obj->redirect('?page=facebook-settings');
    exit;
}

$current = $obj->getSiteSettings();
$appId = isset($_POST['facebook_app_id']) ? trim($_POST['facebook_app_id']) : '';
$appSecret = isset($_POST['facebook_app_secret']) ? trim($_POST['facebook_app_secret']) : '';
$creds = halchal_facebook_resolve_app_credentials($current, $appId, $appSecret);

$opts = array(
    'facebook_auto_post' => isset($_POST['facebook_auto_post']) ? '1' : '0',
    'facebook_app_id' => $creds['app_id'],
    'facebook_post_template' => isset($_POST['facebook_post_template']) ? trim($_POST['facebook_post_template']) : '{title}',
    'facebook_append_excerpt' => isset($_POST['facebook_append_excerpt']) ? '1' : '0',
    'facebook_page_preference' => isset($_POST['facebook_page_preference']) ? trim($_POST['facebook_page_preference']) : 'udaypostnepal',
    'facebook_auto_pick_page' => isset($_POST['facebook_auto_pick_page']) ? '1' : '0',
);

if ($appSecret !== '') {
    $opts['facebook_app_secret'] = $creds['app_secret'];
}

$manualPageId = isset($_POST['facebook_page_id']) ? trim($_POST['facebook_page_id']) : '';
$manualToken = isset($_POST['facebook_page_access_token']) ? halchal_facebook_sanitize_token($_POST['facebook_page_access_token']) : '';

if ($manualPageId !== '' && $manualToken !== '') {
    if (!halchal_facebook_app_credentials_ready($current, $appId, $appSecret)) {
        Page_finder::set_message('Save App ID and App Secret before connecting a Page token manually.', 'danger');
        $obj->redirect('?page=facebook-settings');
        exit;
    }
    $save = halchal_facebook_save_page_connection(
        $obj,
        $manualPageId,
        $manualToken,
        '',
        $creds['app_id'],
        $creds['app_secret']
    );
    if (!$save['ok']) {
        Page_finder::set_message('Facebook: ' . $save['error'], 'danger');
        $obj->redirect('?page=facebook-settings');
        exit;
    }
    $opts['facebook_page_id'] = $save['page_id'];
    $opts['facebook_page_name'] = $save['name'];
    $opts['facebook_page_access_token'] = $manualToken;
    $opts['facebook_connected_at'] = date('Y-m-d H:i:s');
} else {
    if (halchal_facebook_is_configured($current)) {
        $opts['facebook_page_id'] = $current['facebook_page_id'];
        $opts['facebook_page_name'] = isset($current['facebook_page_name']) ? $current['facebook_page_name'] : '';
        $opts['facebook_page_access_token'] = halchal_facebook_sanitize_token($current['facebook_page_access_token']);
        $opts['facebook_connected_at'] = isset($current['facebook_connected_at']) ? $current['facebook_connected_at'] : '';
        $opts['facebook_token_expires_at'] = isset($current['facebook_token_expires_at']) ? $current['facebook_token_expires_at'] : '';
    } else {
        $manualPageIdOnly = isset($_POST['facebook_page_id']) ? trim($_POST['facebook_page_id']) : '';
        $opts['facebook_page_id'] = $manualPageIdOnly;
        $opts['facebook_page_name'] = isset($current['facebook_page_name']) ? $current['facebook_page_name'] : '';
        $opts['facebook_page_access_token'] = halchal_facebook_sanitize_token(isset($current['facebook_page_access_token']) ? $current['facebook_page_access_token'] : '');
        if ($opts['facebook_page_id'] !== '' && $opts['facebook_page_access_token'] !== '' && empty($current['facebook_connected_at'])) {
            $opts['facebook_connected_at'] = date('Y-m-d H:i:s');
        } elseif (!empty($current['facebook_connected_at'])) {
            $opts['facebook_connected_at'] = $current['facebook_connected_at'];
        }
    }
}

$obj->saveSiteSettings($opts);
Page_finder::set_message('Facebook settings saved.', 'success');
$obj->redirect('?page=facebook-settings');
