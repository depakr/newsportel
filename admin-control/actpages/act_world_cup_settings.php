<?php
if (!isset($_SESSION['authid']) || $previlage != 'All') {
    $obj->redirect(ADMIN_URL);
    exit;
}
if (!isset($_POST['btn_world_cup_settings'])) {
    $obj->redirect('?page=world-cup-settings');
    exit;
}

$wc_show = isset($_POST['world_cup_show']) ? '1' : '0';
$auto_refresh = isset($_POST['world_cup_auto_refresh']) ? max(0, min(600, (int) $_POST['world_cup_auto_refresh'])) : 60;
$cache_ttl = isset($_POST['world_cup_cache_ttl']) ? max(30, min(300, (int) $_POST['world_cup_cache_ttl'])) : 60;
$pin = isset($_POST['world_cup_pin_match_id']) ? trim((string) $_POST['world_cup_pin_match_id']) : '';

$obj->saveSiteSettings(array(
    'world_cup_show' => $wc_show,
    'world_cup_auto_refresh' => (string) $auto_refresh,
    'world_cup_cache_ttl' => (string) $cache_ttl,
    'world_cup_pin_match_id' => $pin,
));

Page_finder::set_message('World Cup settings saved successfully.', 'success');
$obj->redirect('?page=world-cup-settings');
