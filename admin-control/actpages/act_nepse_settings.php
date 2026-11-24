<?php
if (!isset($_SESSION['authid']) || $previlage != 'All') {
    $obj->redirect(ADMIN_URL);
    exit;
}
if (!isset($_POST['btn_nepse_settings']) && !isset($_POST['btn_nepse_sync_now'])) {
    $obj->redirect('?page=nepse-settings');
    exit;
}
$obj->saveSiteSettings(array(
    'nepse_frontend_enabled' => isset($_POST['nepse_frontend_enabled']) ? '1' : '0',
    'nepse_auto_enabled' => isset($_POST['nepse_auto_enabled']) ? '1' : '0',
));
if (isset($_POST['btn_nepse_sync_now'])) {
    $summary = $obj->runScheduledNepseSync(true);
    Page_finder::set_message(!empty($summary['message']) ? 'NEPSE: ' . $summary['message'] : 'NEPSE synced.', !empty($summary['ok']) ? 'success' : 'error');
} else {
    Page_finder::set_message('NEPSE settings saved.', 'success');
}
$obj->redirect('?page=nepse-settings');
