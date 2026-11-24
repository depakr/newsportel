<?php
if (!isset($_SESSION['authid']) || $previlage != 'All') {
    $obj->redirect(ADMIN_URL);
    exit;
}
if (!isset($_POST['btn_weather_settings']) && !isset($_POST['btn_weather_sync_now']) && !isset($_POST['btn_weather_fb_share'])) {
    $obj->redirect('?page=weather-settings');
    exit;
}

require_once dirname(dirname(__DIR__)) . '/inc/weather/weather_helpers.php';

$enabled = array();
if (!empty($_POST['weather_enabled_cities']) && is_array($_POST['weather_enabled_cities'])) {
    $enabled = wx_parse_enabled_cities($_POST['weather_enabled_cities']);
}
if (empty($enabled)) {
    $enabled = array('kathmandu');
}

$forecastDays = isset($_POST['weather_forecast_days']) ? (int) $_POST['weather_forecast_days'] : 7;
$forecastDays = max(3, min(10, $forecastDays));

$interval = isset($_POST['weather_sync_interval_min']) ? (int) $_POST['weather_sync_interval_min'] : 60;
if (!in_array($interval, array(30, 60, 120, 180, 360), true)) {
    $interval = 60;
}

$defaultCity = isset($_POST['weather_default_city']) ? strtolower(trim((string) $_POST['weather_default_city'])) : 'kathmandu';
if (!wx_city_by_key($defaultCity)) {
    $defaultCity = 'kathmandu';
}

$fbCity = isset($_POST['weather_facebook_city']) ? strtolower(trim((string) $_POST['weather_facebook_city'])) : 'kathmandu';
if (!wx_city_by_key($fbCity)) {
    $fbCity = 'kathmandu';
}

$obj->saveSiteSettings(array(
    'weather_frontend_enabled' => isset($_POST['weather_frontend_enabled']) ? '1' : '0',
    'weather_auto_enabled' => isset($_POST['weather_auto_enabled']) ? '1' : '0',
    'weather_ask_location' => isset($_POST['weather_ask_location']) ? '1' : '0',
    'weather_sync_interval_min' => (string) $interval,
    'weather_forecast_days' => (string) $forecastDays,
    'weather_default_city' => $defaultCity,
    'weather_show_hourly' => isset($_POST['weather_show_hourly']) ? '1' : '0',
    'weather_show_details' => isset($_POST['weather_show_details']) ? '1' : '0',
    'weather_enabled_cities' => implode(',', $enabled),
    'weather_facebook_auto' => isset($_POST['weather_facebook_auto']) ? '1' : '0',
    'weather_facebook_city' => $fbCity,
));

if (isset($_POST['btn_weather_fb_share'])) {
    $fbResult = $obj->runWeatherFacebookShare(true);
    Page_finder::set_message(
        !empty($fbResult['message']) ? 'Facebook: ' . $fbResult['message'] : 'Facebook share attempted.',
        !empty($fbResult['ok']) ? 'success' : 'error'
    );
} elseif (isset($_POST['btn_weather_sync_now'])) {
    $summary = $obj->runScheduledWeatherSync(true);
    Page_finder::set_message(
        !empty($summary['message']) ? 'Weather: ' . $summary['message'] : 'Weather synced.',
        !empty($summary['ok']) ? 'success' : 'error'
    );
} else {
    Page_finder::set_message('Weather settings saved.', 'success');
}

$obj->redirect('?page=weather-settings');
