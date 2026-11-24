<?php
if (!isset($_SESSION['authid']) || $previlage != 'All') {
    $obj->redirect(ADMIN_URL);
    exit;
}
if (!isset($_POST['btn_helpline_settings']) && !isset($_POST['btn_helpline_sync_now'])) {
    $obj->redirect('?page=helpline-settings');
    exit;
}
$obj->saveSiteSettings(array(
    'helpline_frontend_enabled' => isset($_POST['helpline_frontend_enabled']) ? '1' : '0',
    'helpline_auto_enabled' => isset($_POST['helpline_auto_enabled']) ? '1' : '0',
));
if (isset($_POST['btn_helpline_sync_now'])) {
    $summary = $obj->runScheduledHelplineSync(true);
    Page_finder::set_message(!empty($summary['message']) ? 'Helpline: ' . $summary['message'] : 'Helpline synced.', !empty($summary['ok']) ? 'success' : 'error');
} else {
    Page_finder::set_message('Helpline settings saved.', 'success');
}
$obj->redirect('?page=helpline-settings');
