<?php
require_once dirname(__DIR__) . '/system/application_top.php';
header('Content-Type: application/json; charset=UTF-8');

if (!$obj->isWeatherFrontendEnabled()) {
    http_response_code(403);
    echo json_encode(array('ok' => false, 'message' => 'Disabled'));
    exit;
}

require_once dirname(__DIR__) . '/inc/weather/weather_helpers.php';

$lat = isset($_GET['lat']) ? trim((string) $_GET['lat']) : '';
$lon = isset($_GET['lon']) ? trim((string) $_GET['lon']) : '';

if ($lat === '' || $lon === '' || !wx_validate_coords($lat, $lon)) {
    http_response_code(400);
    echo json_encode(array('ok' => false, 'message' => 'Invalid coordinates'));
    exit;
}

$settings = $obj->getSiteSettings();
$result = wx_fetch_weather_at_coords($lat, $lon, $settings);

if (empty($result['ok'])) {
    http_response_code(502);
    echo json_encode(array('ok' => false, 'message' => isset($result['message']) ? $result['message'] : 'Failed'));
    exit;
}

echo json_encode($result, JSON_UNESCAPED_UNICODE);
