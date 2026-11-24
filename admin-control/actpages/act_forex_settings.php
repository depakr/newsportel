<?php
if (!isset($_SESSION['authid']) || $previlage != 'All') {
    $obj->redirect(ADMIN_URL);
    exit;
}
if (!isset($_POST['btn_forex_settings']) && !isset($_POST['btn_forex_sync_now']) && !isset($_POST['btn_forex_fb_share'])) {
    $obj->redirect('?page=forex-settings');
    exit;
}
$obj->saveSiteSettings(array(
    'forex_frontend_enabled' => isset($_POST['forex_frontend_enabled']) ? '1' : '0',
    'forex_auto_enabled' => isset($_POST['forex_auto_enabled']) ? '1' : '0',
    'forex_facebook_auto' => isset($_POST['forex_facebook_auto']) ? '1' : '0',
));
if (isset($_POST['btn_forex_fb_share'])) {
    $fbResult = $obj->runForexFacebookShare(true);
    Page_finder::set_message(
        !empty($fbResult['message']) ? 'Facebook: ' . $fbResult['message'] : 'Facebook share attempted.',
        !empty($fbResult['ok']) ? 'success' : 'error'
    );
} elseif (isset($_POST['btn_forex_sync_now'])) {
    $summary = $obj->syncForexFromNrb('manual', true);
    Page_finder::set_message(!empty($summary['message']) ? 'FOREX: ' . $summary['message'] : 'FOREX synced.', !empty($summary['ok']) ? 'success' : 'error');
} else {
    Page_finder::set_message('FOREX settings saved.', 'success');
}
$obj->redirect('?page=forex-settings');
