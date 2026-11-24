<?php
if (!isset($_SESSION['authid']) || $previlage != 'All') {
    $obj->redirect(ADMIN_URL);
    exit;
}
if (!isset($_POST['btn_rashifal_settings']) && !isset($_POST['btn_rashifal_sync_now']) && !isset($_POST['btn_rashifal_fb_share'])) {
    $obj->redirect('?page=rashifal-settings');
    exit;
}

$rf_show = isset($_POST['rashifal_frontend_enabled']) ? '1' : '0';
$rf_auto = isset($_POST['rashifal_auto_enabled']) ? '1' : '0';
$rf_fb_period = isset($_POST['rashifal_facebook_period']) ? trim((string) $_POST['rashifal_facebook_period']) : 'daily';

$save = array(
    'rashifal_frontend_enabled' => $rf_show,
    'rashifal_auto_enabled' => $rf_auto,
    'rashifal_facebook_auto' => isset($_POST['rashifal_facebook_auto']) ? '1' : '0',
    'rashifal_facebook_period' => rf_normalize_period($rf_fb_period),
);
require_once dirname(dirname(__DIR__)) . '/inc/rashifal/rashifal_helpers.php';
foreach (array_keys(rf_periods()) as $pKey) {
    $field = 'rashifal_preview_chars_' . $pKey;
    if (isset($_POST[$field])) {
        $save[$field] = (string) max(80, min(2000, (int) $_POST[$field]));
    }
}

$obj->saveSiteSettings($save);

if (isset($_POST['btn_rashifal_fb_share'])) {
    $fbResult = $obj->runRashifalFacebookShare(true);
    Page_finder::set_message(
        !empty($fbResult['message']) ? 'Facebook: ' . $fbResult['message'] : 'Facebook share attempted.',
        !empty($fbResult['ok']) ? 'success' : 'error'
    );
} elseif (isset($_POST['btn_rashifal_sync_now'])) {
    $summary = $obj->runScheduledRashifalSync(true);
    if ($summary && !empty($summary['message'])) {
        Page_finder::set_message('Rashifal synced: ' . $summary['message'], 'success');
    } else {
        Page_finder::set_message('Rashifal sync attempted.', 'success');
    }
} else {
    Page_finder::set_message('Rashifal settings saved successfully.', 'success');
}

$obj->redirect('?page=rashifal-settings');
