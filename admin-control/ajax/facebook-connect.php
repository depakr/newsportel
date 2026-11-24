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



if (isset($input['facebook_page_preference'])) {

    $obj->saveSiteSettings(array(

        'facebook_page_preference' => trim($input['facebook_page_preference']),

        'facebook_auto_pick_page' => (!empty($input['facebook_auto_pick_page']) && $input['facebook_auto_pick_page'] !== '0') ? '1' : '0',

    ));

}



$result = halchal_facebook_prepare_connect($obj, $obj->getSiteSettings());

if (!$result['ok']) {

    echo json_encode(array('ok' => false, 'error' => $result['error']));

    exit;

}



echo json_encode(array(

    'ok' => true,

    'oauth_url' => $result['oauth_url'],

    'redirect_uri' => halchal_facebook_oauth_redirect_uri(),

    'app_id' => $result['app_id'],

));

