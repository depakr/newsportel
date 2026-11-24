<?php
if (!($previlage == 'All' || in_array(1, $arr_prev))) {
    $obj->redirect('?page=404');
}

$obj->ensureMetalRatesTable();

if (isset($_POST['btn_save_gold_silver_images'])) {
    $errors = array();
    $updated = 0;
    foreach (array('fine', 'tejabi', 'silver') as $metalType) {
        $remove = isset($_POST['metal_remove_' . $metalType]) && $_POST['metal_remove_' . $metalType] === '1';
        $res = $obj->handleMetalRateImageUpload($metalType, $remove);
        if (!$res['ok']) {
            $errors[] = $res['error'];
            continue;
        }
        if ($remove || (!empty($res['filename']))) {
            $updated++;
        }
    }
    if (!empty($errors)) {
        Page_finder::set_message(implode(' ', $errors), 'error');
    } else {
        Page_finder::set_message($updated > 0 ? 'Card images updated.' : 'No image changes.', 'success');
    }
    $obj->redirect('?page=gold-silver-rates');
}

if (isset($_POST['btn_save_gold_silver_sync'])) {
    $autoEnabled = isset($_POST['gold_silver_auto_enabled']) ? '1' : '0';
    $frontendEnabled = isset($_POST['gold_silver_frontend_enabled']) ? '1' : '0';
    $sourceUrl = isset($_POST['gold_silver_source_url']) ? trim((string) $_POST['gold_silver_source_url']) : 'https://fenegosida.org/';
    if ($sourceUrl === '' || !preg_match('#^https?://#i', $sourceUrl)) {
        $sourceUrl = 'https://fenegosida.org/';
    }
    $obj->getGoldSilverSyncCronKey();
    $settings = array(
        'gold_silver_auto_enabled' => $autoEnabled,
        'gold_silver_frontend_enabled' => $frontendEnabled,
        'gold_silver_source_url' => $sourceUrl,
    );
    foreach (array('fine', 'tejabi', 'silver') as $metalType) {
        $res = $obj->handleMetalRateImageUpload($metalType, false);
        if (!$res['ok'] && empty($res['skipped'])) {
            Page_finder::set_message($res['error'], 'error');
            $obj->redirect('?page=gold-silver-rates');
        }
        if (isset($_POST['metal_remove_' . $metalType]) && $_POST['metal_remove_' . $metalType] === '1') {
            $obj->handleMetalRateImageUpload($metalType, true);
        }
    }
    $obj->saveSiteSettings($settings);
    Page_finder::set_message('Gold / Silver sync settings saved.', 'success');
    $obj->redirect('?page=gold-silver-rates');
}

if (!isset($_POST['btn_sync_gold_silver_now'])) {
    $obj->redirect('?page=gold-silver-rates');
}

$summary = $obj->syncGoldSilverFromFenegosida('manual', true);
$type = !empty($summary['ok']) ? 'success' : 'error';
Page_finder::set_message(
    !empty($summary['message']) ? $summary['message'] : 'Sync finished.',
    $type
);
$obj->redirect('?page=gold-silver-rates');
