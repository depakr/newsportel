<?php
if (!($previlage == 'All' || in_array(1, $arr_prev))) {
    $obj->redirect('?page=404');
    exit;
}
if (!isset($_POST['btn_ipo_frontend'])) {
    $obj->redirect('?page=ipo-dashboard');
    exit;
}

$obj->saveSiteSettings(array(
    'financial_manager_frontend_enabled' => isset($_POST['financial_manager_frontend_enabled']) ? '1' : '0',
));
Page_finder::set_message('Financial Manager frontend visibility saved.', 'success');
$obj->redirect('?page=ipo-dashboard');
