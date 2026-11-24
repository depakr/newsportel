<?php
if (!isset($_SESSION['authid']) || $previlage != 'All') {
    $obj->redirect(ADMIN_URL);
    exit;
}
if (!isset($_POST['btn_gemini_settings'])) {
    $obj->redirect('?page=gemini-settings');
    exit;
}
$current = $obj->getSiteSettings();
$gemini_api_key = isset($_POST['gemini_api_key']) ? trim($_POST['gemini_api_key']) : '';
if ($gemini_api_key === '' && isset($current['gemini_api_key'])) {
    $gemini_api_key = $current['gemini_api_key'];
}
$options = array(
    'gemini_api_key' => $gemini_api_key,
    'gemini_enabled_posts' => isset($_POST['gemini_enabled_posts']) ? '1' : '0'
);
$obj->saveSiteSettings($options);
Page_finder::set_message('Gemini settings saved successfully.', 'success');
$obj->redirect('?page=gemini-settings');
