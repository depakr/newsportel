<?php

include '../../system/application_top.php';

header('Content-Type: application/json; charset=utf-8');



if (!isset($_SESSION['authid']) || $previlage != 'All') {

    echo json_encode(array('ok' => false, 'error' => 'Access denied'));

    exit;

}



require_once dirname(dirname(__DIR__)) . '/system/facebook_api.php';



$settings = $obj->getSiteSettings();

$input = json_decode(file_get_contents('php://input'), true);

if (!is_array($input)) {

    $input = $_POST;

}



$appId = isset($input['facebook_app_id']) ? trim($input['facebook_app_id']) : '';

$appSecret = isset($input['facebook_app_secret']) ? trim($input['facebook_app_secret']) : '';

$creds = halchal_facebook_resolve_app_credentials($settings, $appId, $appSecret);



if ($creds['app_id'] === '') {

    echo json_encode(array('ok' => false, 'error' => 'App ID is required.'));

    exit;

}

if ($creds['app_secret'] === '') {

    echo json_encode(array('ok' => false, 'error' => 'App Secret is required (or save it once first).'));

    exit;

}



$live = halchal_facebook_validate_app_credentials($creds['app_id'], $creds['app_secret']);

if (!$live['ok']) {

    echo json_encode(array('ok' => false, 'error' => $live['error']));

    exit;

}



$save = array('facebook_app_id' => $creds['app_id']);

if ($appSecret !== '') {

    $save['facebook_app_secret'] = $creds['app_secret'];

}

$obj->saveSiteSettings($save);



$hints = array();

$hints[] = 'Meta accepted your App ID and Secret.';

$hints[] = 'Add this Valid OAuth Redirect URI in Meta app → Facebook Login → Settings:';

$hints[] = halchal_facebook_oauth_redirect_uri();

$hints[] = 'Enable products: Facebook Login + Pages.';

$hints[] = 'Permissions: pages_manage_posts, pages_show_list, pages_read_engagement.';

$hints[] = 'Click Auto Connect Facebook — login once and your Page is linked automatically.';



if (halchal_facebook_is_configured($settings)) {

    $hints[] = 'Page already connected — use Reconnect to refresh the token.';

}



echo json_encode(array(

    'ok' => true,

    'app_id' => $creds['app_id'],

    'redirect_uri' => halchal_facebook_oauth_redirect_uri(),

    'hints' => $hints,

    'ready_to_connect' => true,

    'verified_live' => true,

));

