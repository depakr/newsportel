<?php
if (!($previlage == 'All' || in_array(1, $arr_prev))) {
    $obj->redirect('?page=404');
}

$obj->ensureIpoTables();

if (isset($_POST['btn_save_ipo_sync'])) {
    $urls = isset($_POST['ipo_sync_urls']) ? trim($_POST['ipo_sync_urls']) : '';
    $price = isset($_POST['ipo_sync_default_price']) ? (float) $_POST['ipo_sync_default_price'] : 100;
    if ($price <= 0) {
        $price = 100;
    }
    $skipReserved = isset($_POST['ipo_sync_skip_reserved']) ? '1' : '0';
    $autoEnabled = isset($_POST['ipo_sync_auto_enabled']) ? '1' : '0';
    $autoTime = isset($_POST['ipo_sync_auto_time']) ? trim($_POST['ipo_sync_auto_time']) : '06:00';
    if (!preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $autoTime)) {
        $autoTime = '06:00';
    }
    $obj->getIpoSyncCronKey();
    $obj->saveSiteSettings(array(
        'ipo_sync_urls' => $urls,
        'ipo_sync_default_price' => (string) $price,
        'ipo_sync_skip_reserved' => $skipReserved,
        'ipo_sync_auto_enabled' => $autoEnabled,
        'ipo_sync_auto_time' => $autoTime,
    ));
    Page_finder::set_message('IPO sync settings saved.', 'success');
    $obj->redirect('?page=ipo-dashboard');
}

if (!isset($_POST['btn_sync_ipo_now'])) {
    $obj->redirect('?page=ipo-dashboard');
}

$summary = $obj->syncIposFromExternalFeed(null, (int) $auth, 'manual');
$type = (!empty($summary['errors']) && $summary['added'] === 0 && $summary['updated'] === 0) ? 'error' : 'success';
Page_finder::set_message(isset($summary['message']) ? $summary['message'] : 'IPO sync finished.', $type);
$obj->redirect('?page=ipo-dashboard');
?>
