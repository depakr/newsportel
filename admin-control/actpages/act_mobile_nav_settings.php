<?php
if (!isset($_SESSION['authid']) || $previlage != 'All') {
    $obj->redirect(ADMIN_URL);
    exit;
}
if (!isset($_POST['btn_mobile_nav_settings'])) {
    $obj->redirect('?page=mobile-nav-settings');
    exit;
}
$icons = isset($_POST['mobile_nav_icon']) && is_array($_POST['mobile_nav_icon']) ? $_POST['mobile_nav_icon'] : array();
$labels = isset($_POST['mobile_nav_label']) && is_array($_POST['mobile_nav_label']) ? $_POST['mobile_nav_label'] : array();
$urls = isset($_POST['mobile_nav_url']) && is_array($_POST['mobile_nav_url']) ? $_POST['mobile_nav_url'] : array();
$mobile_nav_items = array();
for ($i = 0; $i < count($icons) && $i < count($labels) && $i < count($urls); $i++) {
    $label = trim($labels[$i]);
    $url = trim($urls[$i]);
    if ($label !== '' && $url !== '') {
        $mobile_nav_items[] = array(
            'icon' => isset($icons[$i]) ? trim($icons[$i]) : '',
            'label' => $label,
            'url' => $url
        );
    }
}
$options = array(
    'mobile_nav_enabled' => isset($_POST['mobile_nav_enabled']) ? '1' : '0',
    'mobile_nav' => json_encode($mobile_nav_items)
);
$obj->saveSiteSettings($options);
Page_finder::set_message('Small device nav saved successfully.', 'success');
$obj->redirect('?page=mobile-nav-settings');
