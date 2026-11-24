<?php
if (!isset($_SESSION['authid']) || $previlage != 'All') {
    $obj->redirect(ADMIN_URL);
    exit;
}
if (!isset($_POST['btn_fuel_settings']) && !isset($_POST['btn_fuel_sync_now'])) {
    $obj->redirect('?page=fuel-settings');
    exit;
}
$obj->saveSiteSettings(array(
    'fuel_frontend_enabled' => isset($_POST['fuel_frontend_enabled']) ? '1' : '0',
    'fuel_auto_enabled' => isset($_POST['fuel_auto_enabled']) ? '1' : '0',
));
if (isset($_POST['btn_fuel_sync_now'])) {
    $summary = $obj->runScheduledFuelSync(true);
    Page_finder::set_message(!empty($summary['message']) ? 'Fuel: ' . $summary['message'] : 'Fuel synced.', !empty($summary['ok']) ? 'success' : 'error');
} else {
    Page_finder::set_message('Fuel settings saved.', 'success');
}
$obj->redirect('?page=fuel-settings');
