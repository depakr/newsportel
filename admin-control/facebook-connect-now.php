<?php
/**
 * One-click Facebook OAuth — no form fields required.
 */
require_once __DIR__ . '/../system/application_top.php';

$auth = isset($_SESSION['authid']) ? $_SESSION['authid'] : 0;
$previlage = $usrPrev->checkPrevilage($auth);
if ($previlage === 'All' || (is_string($previlage) && strtoupper(trim($previlage)) === 'ALL')) {
    $previlage = 'All';
}

if (!$usr->is_loggedin() || $previlage != 'All') {
    $obj->redirect(ADMIN_URL . 'login.php');
    exit;
}

require_once dirname(__DIR__) . '/system/facebook_api.php';

$settings = $obj->getSiteSettings();
$result = halchal_facebook_prepare_connect($obj, $settings);

if (!$result['ok']) {
    Page_finder::set_message($result['error'], 'danger');
    $obj->redirect(ADMIN_URL . 'index.php?page=facebook-settings');
    exit;
}

$obj->redirect($result['oauth_url']);
exit;
