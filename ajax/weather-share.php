<?php
require_once dirname(__DIR__) . '/system/application_top.php';
header('Content-Type: application/json; charset=UTF-8');

if (!$obj->isWeatherFrontendEnabled()) {
    http_response_code(403);
    echo json_encode(array('ok' => false, 'message' => 'Disabled'));
    exit;
}

require_once dirname(__DIR__) . '/inc/weather/weather_helpers.php';

$settings = $obj->getSiteSettings();
$pageUrl = rtrim(SITE_URL, '/') . '/mausam.php';
$city = null;
$cityKey = '';
$geoMode = false;
$syncedAt = '';

$lat = isset($_GET['lat']) ? trim((string) $_GET['lat']) : '';
$lon = isset($_GET['lon']) ? trim((string) $_GET['lon']) : '';
$cityKey = isset($_GET['city']) ? strtolower(trim((string) $_GET['city'])) : '';

if ($lat !== '' && $lon !== '' && wx_validate_coords($lat, $lon)) {
    $result = wx_fetch_weather_at_coords($lat, $lon, $settings);
    if (empty($result['ok']) || empty($result['weather'])) {
        http_response_code(502);
        echo json_encode(array('ok' => false, 'message' => isset($result['message']) ? $result['message'] : 'Failed'));
        exit;
    }
    $city = $result['weather'];
    $geoMode = true;
    $syncedAt = isset($result['synced_at']) ? $result['synced_at'] : '';
    if (!empty($result['nearest_city']['key'])) {
        $cityKey = (string) $result['nearest_city']['key'];
    } elseif (isset($city['lat'], $city['lon'])) {
        $nearest = wx_nearest_city($city['lat'], $city['lon']);
        $cityKey = ($nearest && !empty($nearest['key'])) ? $nearest['key'] : 'kathmandu';
    } else {
        $cityKey = 'kathmandu';
    }
} elseif ($cityKey !== '') {
    $wxData = wx_load_weather($settings);
    if (!is_array($wxData) || empty($wxData['cities'][$cityKey])) {
        http_response_code(404);
        echo json_encode(array('ok' => false, 'message' => 'City not found'));
        exit;
    }
    $city = $wxData['cities'][$cityKey];
    $syncedAt = isset($wxData['synced_at']) ? $wxData['synced_at'] : '';
} else {
    http_response_code(400);
    echo json_encode(array('ok' => false, 'message' => 'city or lat/lon required'));
    exit;
}

$share = wx_get_social_share_data($city, $pageUrl, $cityKey, $geoMode, $settings, $syncedAt);
echo json_encode(array('ok' => true, 'share' => $share), JSON_UNESCAPED_UNICODE);
