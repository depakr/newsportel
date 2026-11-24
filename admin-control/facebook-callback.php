<?php
/**
 * OAuth callback after admin connects Facebook Page.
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

if (isset($_GET['error'])) {
    $msg = isset($_GET['error_description']) ? $_GET['error_description'] : $_GET['error'];
    halchal_facebook_save_status($obj, '', 'Facebook login cancelled: ' . $msg);
    Page_finder::set_message('Facebook connection failed: ' . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8'), 'danger');
    $obj->redirect(ADMIN_URL . 'index.php?page=facebook-settings');
    exit;
}

$state = isset($_GET['state']) ? $_GET['state'] : '';
$expected = isset($_SESSION['facebook_oauth_state']) ? $_SESSION['facebook_oauth_state'] : '';
unset($_SESSION['facebook_oauth_state']);

if ($state === '' || $expected === '' || !hash_equals($expected, $state)) {
    Page_finder::set_message('Invalid OAuth state. Please try Connect again.', 'danger');
    $obj->redirect(ADMIN_URL . 'index.php?page=facebook-settings');
    exit;
}

$code = isset($_GET['code']) ? trim($_GET['code']) : '';
$settings = $obj->getSiteSettings();
$result = halchal_facebook_complete_oauth_code($obj, $code, $settings);

if (!$result['ok']) {
    Page_finder::set_message(isset($result['error']) ? $result['error'] : 'Connection failed.', 'danger');
    $obj->redirect(ADMIN_URL . 'index.php?page=facebook-settings');
    exit;
}

if (isset($result['mode']) && $result['mode'] === 'pick') {
    Page_finder::set_message('Choose which Facebook Page to connect.', 'info');
    $obj->redirect(ADMIN_URL . 'facebook-select-page.php');
    exit;
}

$name = isset($result['name']) ? $result['name'] : 'Page';
Page_finder::set_message('Connected to Facebook Page: ' . $name . '. Auto-post is now enabled.', 'success');
$obj->redirect(ADMIN_URL . 'index.php?page=facebook-settings');
