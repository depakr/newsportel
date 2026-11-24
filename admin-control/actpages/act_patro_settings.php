<?php
if (!isset($_SESSION['authid']) || $previlage != 'All') {
    $obj->redirect(ADMIN_URL);
    exit;
}
if (!isset($_POST['btn_patro_settings']) && !isset($_POST['btn_patro_sync_now'])) {
    $obj->redirect('?page=patro-settings');
    exit;
}
$obj->saveSiteSettings(array(
    'patro_frontend_enabled' => isset($_POST['patro_frontend_enabled']) ? '1' : '0',
    'patro_auto_enabled' => isset($_POST['patro_auto_enabled']) ? '1' : '0',
));
if (isset($_POST['btn_patro_sync_now'])) {
    $summary = $obj->runScheduledPatroSync(true);
    Page_finder::set_message(!empty($summary['message']) ? 'Patro: ' . $summary['message'] : 'Calendar synced.', !empty($summary['ok']) ? 'success' : 'error');
} else {
    Page_finder::set_message('Calendar settings saved.', 'success');
}
$obj->redirect('?page=patro-settings');
