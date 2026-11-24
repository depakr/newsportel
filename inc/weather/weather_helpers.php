<?php
/**
 * Weather helpers — Open-Meteo (free, no API key, automatic).
 * https://open-meteo.com/
 */

if (!defined('WX_API_BASE')) {
    define('WX_API_BASE', 'https://api.open-meteo.com/v1/forecast');
}

if (!function_exists('wx_cities_data_file')) {
    function wx_cities_data_file() {
        return defined('APP_ROOT') ? APP_ROOT . '/data/nepal-weather-cities.json' : dirname(__DIR__, 2) . '/data/nepal-weather-cities.json';
    }
}

if (!function_exists('wx_legacy_city_aliases')) {
    function wx_legacy_city_aliases() {
        return array(
            'biratnagar' => 'morang',
            'dharan' => 'sunsari',
            'bharatpur' => 'chitwan',
            'nepalgunj' => 'banke',
            'dhangadhi' => 'kailali',
            'hetauda' => 'makwanpur',
            'butwal' => 'rupandehi',
            'pokhara' => 'kaski',
        );
    }
}

if (!function_exists('wx_normalize_city_key')) {
    function wx_normalize_city_key($key) {
        $key = strtolower(trim((string) $key));
        $aliases = wx_legacy_city_aliases();
        return isset($aliases[$key]) ? $aliases[$key] : $key;
    }
}

if (!function_exists('wx_city_catalog')) {
    function wx_city_catalog() {
        static $catalog = null;
        if ($catalog !== null) {
            return $catalog;
        }
        $catalog = array();
        $file = wx_cities_data_file();
        if (is_file($file)) {
            $rows = json_decode((string) file_get_contents($file), true);
            if (is_array($rows)) {
                foreach ($rows as $row) {
                    if (!is_array($row) || empty($row['key'])) {
                        continue;
                    }
                    $catalog[] = array(
                        'key' => (string) $row['key'],
                        'name_np' => isset($row['name_np']) ? (string) $row['name_np'] : '',
                        'name_en' => isset($row['name_en']) ? (string) $row['name_en'] : '',
                        'province' => isset($row['province']) ? (string) $row['province'] : '',
                        'province_np' => isset($row['province_np']) ? (string) $row['province_np'] : '',
                        'lat' => isset($row['lat']) ? (float) $row['lat'] : 0,
                        'lon' => isset($row['lon']) ? (float) $row['lon'] : 0,
                    );
                }
            }
        }
        if (empty($catalog)) {
            $catalog = array(
                array('key' => 'kathmandu', 'name_np' => 'काठमाडौं', 'name_en' => 'Kathmandu', 'province' => 'bagmati', 'province_np' => 'बागमती', 'lat' => 27.7172, 'lon' => 85.3240),
                array('key' => 'pokhara', 'name_np' => 'पोखरा', 'name_en' => 'Pokhara', 'province' => 'gandaki', 'province_np' => 'गण्डकी', 'lat' => 28.2096, 'lon' => 83.9856),
            );
        }
        return $catalog;
    }
}

if (!function_exists('wx_city_catalog_grouped')) {
    function wx_city_catalog_grouped() {
        $groups = array();
        foreach (wx_city_catalog() as $c) {
            $p = isset($c['province']) ? $c['province'] : 'other';
            if (!isset($groups[$p])) {
                $groups[$p] = array(
                    'province' => $p,
                    'province_np' => isset($c['province_np']) ? $c['province_np'] : $p,
                    'cities' => array(),
                );
            }
            $groups[$p]['cities'][] = $c;
        }
        return $groups;
    }
}

if (!function_exists('wx_city_by_key')) {
    function wx_city_by_key($key) {
        foreach (wx_city_catalog() as $c) {
            if ($c['key'] === $key) {
                return $c;
            }
        }
        return null;
    }
}

if (!function_exists('wx_default_enabled_city_keys')) {
    function wx_default_enabled_city_keys() {
        return array(
            'kathmandu', 'lalitpur', 'kaski', 'morang', 'chitwan',
            'banke', 'kailali', 'makwanpur', 'rupandehi', 'dhanusha', 'parsa', 'lahan',
        );
    }
}

if (!function_exists('wx_parse_enabled_cities')) {
    function wx_parse_enabled_cities($raw) {
        $valid = array();
        foreach (wx_city_catalog() as $c) {
            $valid[$c['key']] = true;
        }
        $keys = array();
        if (is_array($raw)) {
            $parts = $raw;
        } else {
            $parts = preg_split('/[\s,]+/', trim((string) $raw), -1, PREG_SPLIT_NO_EMPTY);
        }
        foreach ($parts as $p) {
            $p = wx_normalize_city_key($p);
            if ($p !== '' && isset($valid[$p])) {
                $keys[$p] = true;
            }
        }
        if (empty($keys)) {
            return wx_default_enabled_city_keys();
        }
        return array_keys($keys);
    }
}

if (!function_exists('wx_setting')) {
    function wx_setting(array $settings, $key, $default = '') {
        return isset($settings[$key]) && $settings[$key] !== '' ? $settings[$key] : $default;
    }
}

if (!function_exists('wx_forecast_days')) {
    function wx_forecast_days(array $settings = array()) {
        $d = (int) wx_setting($settings, 'weather_forecast_days', '7');
        return max(3, min(10, $d));
    }
}

if (!function_exists('wx_show_hourly')) {
    function wx_show_hourly(array $settings = array()) {
        return wx_setting($settings, 'weather_show_hourly', '1') === '1';
    }
}

if (!function_exists('wx_show_details')) {
    function wx_show_details(array $settings = array()) {
        return wx_setting($settings, 'weather_show_details', '1') === '1';
    }
}

if (!function_exists('wx_use_geolocation')) {
    function wx_use_geolocation(array $settings = array()) {
        return wx_setting($settings, 'weather_ask_location', '1') === '1';
    }
}

if (!function_exists('wx_haversine_km')) {
    function wx_haversine_km($lat1, $lon1, $lat2, $lon2) {
        $r = 6371;
        $dLat = deg2rad((float) $lat2 - (float) $lat1);
        $dLon = deg2rad((float) $lon2 - (float) $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad((float) $lat1)) * cos(deg2rad((float) $lat2)) * sin($dLon / 2) * sin($dLon / 2);
        return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}

if (!function_exists('wx_nearest_city')) {
    function wx_nearest_city($lat, $lon) {
        $best = null;
        $bestDist = PHP_FLOAT_MAX;
        foreach (wx_city_catalog() as $c) {
            $d = wx_haversine_km($lat, $lon, $c['lat'], $c['lon']);
            if ($d < $bestDist) {
                $bestDist = $d;
                $best = $c;
            }
        }
        if (!$best) {
            return null;
        }
        return array(
            'key' => $best['key'],
            'name_np' => $best['name_np'],
            'name_en' => $best['name_en'],
            'distance_km' => round($bestDist, 1),
        );
    }
}

if (!function_exists('wx_validate_coords')) {
    function wx_validate_coords($lat, $lon) {
        $lat = (float) $lat;
        $lon = (float) $lon;
        if ($lat < -90 || $lat > 90 || $lon < -180 || $lon > 180) {
            return false;
        }
        return true;
    }
}

if (!function_exists('wx_reverse_geocode')) {
    function wx_reverse_geocode($lat, $lon) {
        if (!wx_validate_coords($lat, $lon)) {
            return null;
        }
        foreach (array('ne', 'en') as $lang) {
            $url = 'https://geocoding-api.open-meteo.com/v1/reverse?' . http_build_query(array(
                'latitude' => $lat,
                'longitude' => $lon,
                'language' => $lang,
                'count' => 1,
            ));
            $res = wx_fetch_json($url);
            if (empty($res['ok']) || empty($res['data']['results'][0])) {
                continue;
            }
            $r = $res['data']['results'][0];
            $name = trim((string) (isset($r['name']) ? $r['name'] : ''));
            $admin = trim((string) (isset($r['admin1']) ? $r['admin1'] : ''));
            $country = trim((string) (isset($r['country']) ? $r['country'] : ''));
            if ($name === '') {
                continue;
            }
            $label = $name;
            if ($admin !== '' && stripos($label, $admin) === false) {
                $label .= ', ' . $admin;
            }
            return array(
                'name' => $name,
                'name_np' => $name,
                'name_en' => $name,
                'admin' => $admin,
                'country' => $country,
                'label' => $label,
            );
        }
        return array(
            'name' => 'मेरो स्थान',
            'name_np' => 'मेरो स्थान',
            'name_en' => 'My location',
            'admin' => '',
            'country' => '',
            'label' => 'मेरो स्थान',
        );
    }
}

if (!function_exists('wx_build_coords_api_url')) {
    function wx_build_coords_api_url($lat, $lon, $forecastDays, $includeHourly) {
        $params = array(
            'latitude' => (float) $lat,
            'longitude' => (float) $lon,
            'current' => 'temperature_2m,relative_humidity_2m,apparent_temperature,weather_code,wind_speed_10m',
            'daily' => 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_sum,precipitation_probability_max',
            'timezone' => 'Asia/Kathmandu',
            'forecast_days' => max(3, min(10, (int) $forecastDays)),
        );
        if ($includeHourly) {
            $params['hourly'] = 'temperature_2m,weather_code,precipitation_probability';
        }
        return WX_API_BASE . '?' . http_build_query($params);
    }
}

if (!function_exists('wx_normalize_weather_block')) {
    function wx_normalize_weather_block(array $block, array $place) {
        $current = isset($block['current']) && is_array($block['current']) ? $block['current'] : array();
        $daily = isset($block['daily']) && is_array($block['daily']) ? $block['daily'] : array();
        $hourly = isset($block['hourly']) && is_array($block['hourly']) ? $block['hourly'] : array();

        $days = array();
        $dates = isset($daily['time']) && is_array($daily['time']) ? $daily['time'] : array();
        foreach ($dates as $i => $date) {
            $code = isset($daily['weather_code'][$i]) ? (int) $daily['weather_code'][$i] : 0;
            $meta = wx_weather_meta($code);
            $days[] = array(
                'date' => $date,
                'code' => $code,
                'label_np' => $meta['label_np'],
                'icon' => $meta['icon'],
                'temp_max' => isset($daily['temperature_2m_max'][$i]) ? (float) $daily['temperature_2m_max'][$i] : null,
                'temp_min' => isset($daily['temperature_2m_min'][$i]) ? (float) $daily['temperature_2m_min'][$i] : null,
                'precip' => isset($daily['precipitation_sum'][$i]) ? (float) $daily['precipitation_sum'][$i] : 0,
                'precip_prob' => isset($daily['precipitation_probability_max'][$i]) ? (int) $daily['precipitation_probability_max'][$i] : null,
            );
        }

        $hours = array();
        $htimes = isset($hourly['time']) && is_array($hourly['time']) ? $hourly['time'] : array();
        $now = time();
        foreach ($htimes as $i => $ht) {
            $ts = strtotime($ht);
            if ($ts === false || $ts < ($now - 3600) || $ts > ($now + 86400)) {
                continue;
            }
            $code = isset($hourly['weather_code'][$i]) ? (int) $hourly['weather_code'][$i] : 0;
            $meta = wx_weather_meta($code);
            $hours[] = array(
                'time' => $ht,
                'time_label' => date('H:i', $ts),
                'temp' => isset($hourly['temperature_2m'][$i]) ? (float) $hourly['temperature_2m'][$i] : null,
                'code' => $code,
                'label_np' => $meta['label_np'],
                'icon' => $meta['icon'],
                'precip_prob' => isset($hourly['precipitation_probability'][$i]) ? (int) $hourly['precipitation_probability'][$i] : null,
            );
            if (count($hours) >= 24) {
                break;
            }
        }

        $curCode = isset($current['weather_code']) ? (int) $current['weather_code'] : 0;
        $curMeta = wx_weather_meta($curCode);

        return array(
            'key' => isset($place['key']) ? $place['key'] : 'my-location',
            'name_np' => isset($place['name_np']) ? $place['name_np'] : 'मेरो स्थान',
            'name_en' => isset($place['name_en']) ? $place['name_en'] : 'My location',
            'place_label' => isset($place['place_label']) ? $place['place_label'] : '',
            'lat' => isset($place['lat']) ? (float) $place['lat'] : 0,
            'lon' => isset($place['lon']) ? (float) $place['lon'] : 0,
            'is_geo' => !empty($place['is_geo']),
            'current' => array(
                'time' => isset($current['time']) ? $current['time'] : '',
                'temp' => isset($current['temperature_2m']) ? (float) $current['temperature_2m'] : null,
                'feels' => isset($current['apparent_temperature']) ? (float) $current['apparent_temperature'] : null,
                'humidity' => isset($current['relative_humidity_2m']) ? (int) $current['relative_humidity_2m'] : null,
                'wind' => isset($current['wind_speed_10m']) ? (float) $current['wind_speed_10m'] : null,
                'code' => $curCode,
                'label_np' => $curMeta['label_np'],
                'icon' => $curMeta['icon'],
            ),
            'daily' => $days,
            'hourly' => $hours,
        );
    }
}

if (!function_exists('wx_fetch_weather_at_coords')) {
    function wx_fetch_weather_at_coords($lat, $lon, array $settings = array()) {
        if (!wx_validate_coords($lat, $lon)) {
            return array('ok' => false, 'message' => 'Invalid coordinates');
        }
        $forecastDays = wx_forecast_days($settings);
        $includeHourly = wx_show_hourly($settings);
        $url = wx_build_coords_api_url($lat, $lon, $forecastDays, $includeHourly);
        $res = wx_fetch_json($url);
        if (empty($res['ok']) || !isset($res['data']['latitude'])) {
            return array('ok' => false, 'message' => !empty($res['error']) ? $res['error'] : 'Weather fetch failed');
        }

        $geo = wx_reverse_geocode($lat, $lon);
        $nearest = wx_nearest_city($lat, $lon);

        $nameNp = ($geo && $geo['name_np'] !== 'मेरो स्थान') ? $geo['name_np'] : '';
        $nameEn = ($geo && $geo['name_en'] !== 'My location') ? $geo['name_en'] : '';
        if ($nameNp === '' && $nearest) {
            $nameNp = $nearest['name_np'];
            $nameEn = $nearest['name_en'];
        }
        if ($nameNp === '') {
            $nameNp = 'मेरो स्थान';
            $nameEn = 'My location';
        }

        $placeLabel = ($geo && !empty($geo['label']) && $geo['label'] !== 'मेरो स्थान') ? $geo['label'] : $nameNp;
        if ($nearest && $nearest['distance_km'] > 2) {
            $placeLabel .= ' · नजिक ' . $nearest['name_np'] . ' (' . $nearest['distance_km'] . ' km)';
        } else {
            $placeLabel .= ' · तपाईंको सही स्थान';
        }

        $weather = wx_normalize_weather_block($res['data'], array(
            'key' => 'my-location',
            'name_np' => $nameNp,
            'name_en' => $nameEn,
            'place_label' => $placeLabel,
            'lat' => (float) $lat,
            'lon' => (float) $lon,
            'is_geo' => true,
        ));

        $tz = new DateTimeZone('Asia/Kathmandu');
        return array(
            'ok' => true,
            'weather' => $weather,
            'place' => $geo,
            'nearest_city' => $nearest,
            'synced_at' => (new DateTime('now', $tz))->format('Y-m-d H:i:s'),
            'show_hourly' => $includeHourly,
            'show_details' => wx_show_details($settings),
        );
    }
}

if (!function_exists('wx_cache_file')) {
    function wx_cache_file() {
        $dir = defined('APP_ROOT') ? APP_ROOT . DIRECTORY_SEPARATOR . 'cache' : dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir . DIRECTORY_SEPARATOR . 'weather.json';
    }
}

if (!function_exists('wx_read_cache')) {
    function wx_read_cache() {
        $file = wx_cache_file();
        if (!is_file($file)) {
            return null;
        }
        $data = @json_decode(@file_get_contents($file), true);
        return is_array($data) ? $data : null;
    }
}

if (!function_exists('wx_write_cache')) {
    function wx_write_cache(array $data) {
        return @file_put_contents(wx_cache_file(), json_encode($data, JSON_UNESCAPED_UNICODE), LOCK_EX) !== false;
    }
}

if (!function_exists('wx_weather_meta')) {
    function wx_weather_meta($code) {
        $code = (int) $code;
        $map = array(
            0 => array('label_np' => 'सफा आकाश', 'icon' => '☀️'),
            1 => array('label_np' => 'प्रायः सफा', 'icon' => '🌤️'),
            2 => array('label_np' => 'आंशिक बादल', 'icon' => '⛅'),
            3 => array('label_np' => 'बादल', 'icon' => '☁️'),
            45 => array('label_np' => 'कुहिरो', 'icon' => '🌫️'),
            48 => array('label_np' => 'कुहिरो', 'icon' => '🌫️'),
            51 => array('label_np' => 'हल्का झरी', 'icon' => '🌦️'),
            53 => array('label_np' => 'झरी', 'icon' => '🌦️'),
            55 => array('label_np' => 'झरी', 'icon' => '🌧️'),
            61 => array('label_np' => 'हल्का वर्षा', 'icon' => '🌧️'),
            63 => array('label_np' => 'वर्षा', 'icon' => '🌧️'),
            65 => array('label_np' => 'भारी वर्षा', 'icon' => '🌧️'),
            71 => array('label_np' => 'हिउँ', 'icon' => '🌨️'),
            73 => array('label_np' => 'हिउँ', 'icon' => '❄️'),
            75 => array('label_np' => 'भारी हिउँ', 'icon' => '❄️'),
            80 => array('label_np' => 'वर्षाको झरी', 'icon' => '🌦️'),
            81 => array('label_np' => 'वर्षाको झरी', 'icon' => '🌧️'),
            82 => array('label_np' => 'भारी वर्षाको झरी', 'icon' => '⛈️'),
            95 => array('label_np' => 'आँधीबेहरी', 'icon' => '⛈️'),
            96 => array('label_np' => 'आँधीबेहरी', 'icon' => '⛈️'),
            99 => array('label_np' => 'आँधीबेहरी', 'icon' => '⛈️'),
        );
        if (isset($map[$code])) {
            return $map[$code];
        }
        return array('label_np' => 'मौसम', 'icon' => '🌡️');
    }
}

if (!function_exists('wx_format_temp')) {
    function wx_format_temp($v) {
        return number_format((float) $v, 1) . '°C';
    }
}

if (!function_exists('wx_format_wind')) {
    function wx_format_wind($v) {
        return number_format((float) $v, 1) . ' km/h';
    }
}

if (!function_exists('wx_fetch_json')) {
    function wx_fetch_json($url) {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTPHEADER => array('Accept: application/json'),
                CURLOPT_USERAGENT => 'HalchalWeather/1.0',
            ));
            $raw = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($raw === false || $raw === '' || $code >= 400) {
                return array('ok' => false, 'data' => null, 'error' => 'HTTP ' . $code);
            }
        } else {
            $ctx = stream_context_create(array('http' => array('timeout' => 30, 'header' => "Accept: application/json\r\n")));
            $raw = @file_get_contents($url, false, $ctx);
            if ($raw === false || $raw === '') {
                return array('ok' => false, 'data' => null, 'error' => 'Fetch failed');
            }
        }
        $data = @json_decode($raw, true);
        if (!is_array($data)) {
            return array('ok' => false, 'data' => null, 'error' => 'Invalid JSON');
        }
        return array('ok' => true, 'data' => $data, 'error' => '');
    }
}

if (!function_exists('wx_match_city_key')) {
    function wx_match_city_key($lat, $lon) {
        foreach (wx_city_catalog() as $c) {
            if (abs($c['lat'] - (float) $lat) < 0.08 && abs($c['lon'] - (float) $lon) < 0.08) {
                return $c['key'];
            }
        }
        return '';
    }
}

if (!function_exists('wx_normalize_api_block')) {
    function wx_normalize_api_block(array $block, $cityKey) {
        $city = wx_city_by_key($cityKey);
        if (!$city) {
            return null;
        }
        return wx_normalize_weather_block($block, array(
            'key' => $cityKey,
            'name_np' => $city['name_np'],
            'name_en' => $city['name_en'],
            'lat' => $city['lat'],
            'lon' => $city['lon'],
            'is_geo' => false,
        ));
    }
}

if (!function_exists('wx_build_api_url')) {
    function wx_build_api_url(array $cities, $forecastDays, $includeHourly) {
        $lats = array();
        $lons = array();
        foreach ($cities as $c) {
            $lats[] = $c['lat'];
            $lons[] = $c['lon'];
        }
        $params = array(
            'latitude' => implode(',', $lats),
            'longitude' => implode(',', $lons),
            'current' => 'temperature_2m,relative_humidity_2m,apparent_temperature,weather_code,wind_speed_10m',
            'daily' => 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_sum,precipitation_probability_max',
            'timezone' => 'Asia/Kathmandu',
            'forecast_days' => max(3, min(10, (int) $forecastDays)),
        );
        if ($includeHourly) {
            $params['hourly'] = 'temperature_2m,weather_code,precipitation_probability';
        }
        return WX_API_BASE . '?' . http_build_query($params);
    }
}

if (!function_exists('wx_sync_weather_batch')) {
    function wx_sync_weather_batch(array $cities, $forecastDays, $includeHourly) {
        if (empty($cities)) {
            return array('ok' => true, 'cities' => array(), 'error' => '');
        }
        $url = wx_build_api_url($cities, $forecastDays, $includeHourly);
        $res = wx_fetch_json($url);
        if (empty($res['ok'])) {
            return array('ok' => false, 'cities' => array(), 'error' => $res['error']);
        }
        $payload = $res['data'];
        $blocks = array();
        if (isset($payload[0]) && is_array($payload[0])) {
            $blocks = $payload;
        } elseif (isset($payload['latitude'])) {
            $blocks = array($payload);
        }
        $outCities = array();
        $cityList = array_values($cities);
        foreach ($blocks as $idx => $block) {
            if (!isset($block['latitude'], $block['longitude'])) {
                continue;
            }
            $key = '';
            if (isset($cityList[$idx]['key'])) {
                $key = $cityList[$idx]['key'];
            }
            if ($key === '') {
                $key = wx_match_city_key($block['latitude'], $block['longitude']);
            }
            if ($key === '') {
                continue;
            }
            $norm = wx_normalize_api_block($block, $key);
            if ($norm) {
                $outCities[$key] = $norm;
            }
        }
        return array('ok' => true, 'cities' => $outCities, 'error' => '');
    }
}

if (!function_exists('wx_sync_weather')) {
    function wx_sync_weather(array $settings = array(), $force = false) {
        $enabledKeys = wx_parse_enabled_cities(wx_setting($settings, 'weather_enabled_cities', implode(',', wx_default_enabled_city_keys())));
        $cities = array();
        foreach ($enabledKeys as $key) {
            $c = wx_city_by_key($key);
            if ($c) {
                $cities[] = $c;
            }
        }
        if (empty($cities)) {
            return array('ok' => false, 'message' => 'No cities enabled');
        }

        $forecastDays = wx_forecast_days($settings);
        $includeHourly = wx_show_hourly($settings);
        $batchSize = 12;
        $outCities = array();
        $chunks = array_chunk($cities, $batchSize);
        $errors = array();
        foreach ($chunks as $chunk) {
            $batch = wx_sync_weather_batch($chunk, $forecastDays, $includeHourly);
            if (!empty($batch['ok']) && !empty($batch['cities'])) {
                $outCities = array_merge($outCities, $batch['cities']);
            } elseif (!empty($batch['error'])) {
                $errors[] = $batch['error'];
            }
        }

        if (empty($outCities)) {
            $cached = wx_read_cache();
            if (is_array($cached) && !empty($cached['cities'])) {
                return array('ok' => true, 'message' => 'Using cache: ' . implode('; ', $errors), 'count' => count($cached['cities']));
            }
            return array('ok' => false, 'message' => !empty($errors) ? implode('; ', $errors) : 'No city data parsed');
        }

        $tz = new DateTimeZone('Asia/Kathmandu');
        $syncedAt = (new DateTime('now', $tz))->format('Y-m-d H:i:s');
        $cache = array(
            'synced_at' => $syncedAt,
            'source' => 'Open-Meteo',
            'source_url' => 'https://open-meteo.com/',
            'forecast_days' => $forecastDays,
            'cities' => $outCities,
        );
        wx_write_cache($cache);
        $msg = count($outCities) . ' cities synced';
        if (!empty($errors)) {
            $msg .= ' (some batches used cache: ' . implode('; ', $errors) . ')';
        }
        return array('ok' => true, 'message' => $msg, 'count' => count($outCities));
    }
}

if (!function_exists('wx_load_weather')) {
    function wx_load_weather(array $settings = array()) {
        $cache = wx_read_cache();
        if (!is_array($cache) || empty($cache['cities'])) {
            return null;
        }
        $enabledKeys = wx_parse_enabled_cities(wx_setting($settings, 'weather_enabled_cities', implode(',', wx_default_enabled_city_keys())));
        $filtered = array();
        foreach ($enabledKeys as $key) {
            if (isset($cache['cities'][$key])) {
                $filtered[$key] = $cache['cities'][$key];
            }
        }
        if (empty($filtered)) {
            return null;
        }
        $cache['cities'] = $filtered;
        return $cache;
    }
}

if (!function_exists('wx_page_url_for_city')) {
    function wx_page_url_for_city($pageUrl, $cityKey = '', $geoMode = false) {
        $base = rtrim((string) $pageUrl, '/');
        if ($geoMode) {
            return $base . '?loc=1';
        }
        if ($cityKey !== '') {
            return $base . '?city=' . rawurlencode($cityKey);
        }
        return $base;
    }
}

if (!function_exists('wx_share_link_city_key')) {
    /**
     * City key for share/OG URLs (Facebook scrapes server HTML — must match selected/nearest city).
     */
    function wx_share_link_city_key(array $city, $cityKey = '', $geoMode = false, array $settings = array()) {
        if (!$geoMode && $cityKey !== '' && wx_city_by_key($cityKey)) {
            return $cityKey;
        }
        if ($geoMode && isset($city['lat'], $city['lon']) && wx_validate_coords($city['lat'], $city['lon'])) {
            $nearest = wx_nearest_city($city['lat'], $city['lon']);
            if ($nearest && !empty($nearest['key'])) {
                return $nearest['key'];
            }
        }
        $def = wx_setting($settings, 'weather_default_city', 'kathmandu');
        if (wx_city_by_key($def)) {
            return $def;
        }
        return 'kathmandu';
    }
}

if (!function_exists('wx_share_site_label')) {
    function wx_share_site_label(array $settings = array()) {
        $title = wx_setting($settings, 'site_title', '');
        return $title !== '' ? $title : 'Halchal';
    }
}

if (!function_exists('wx_format_share_date')) {
    function wx_format_share_date() {
        require_once __DIR__ . '/weather_forecast_render.php';
        $tz = new DateTimeZone('Asia/Kathmandu');
        $now = new DateTime('now', $tz);
        $ymd = $now->format('Y-m-d');
        $week = wx_weekday_np($ymd);
        return $week . ', ' . $now->format('j M Y');
    }
}

if (!function_exists('wx_hourly_upcoming')) {
    function wx_hourly_upcoming(array $hourly, $limit = 4) {
        if (empty($hourly)) {
            return array();
        }
        $tz = new DateTimeZone('Asia/Kathmandu');
        $now = new DateTime('now', $tz);
        $nowTs = $now->getTimestamp();
        $out = array();
        foreach ($hourly as $h) {
            if (empty($h['time'])) {
                continue;
            }
            try {
                $ht = new DateTime($h['time'], $tz);
            } catch (Exception $e) {
                continue;
            }
            if ($ht->getTimestamp() >= ($nowTs - 1800)) {
                $out[] = $h;
                if (count($out) >= $limit) {
                    break;
                }
            }
        }
        return $out;
    }
}

if (!function_exists('wx_build_share_title')) {
    function wx_build_share_title(array $city, $geoMode = false) {
        $name = isset($city['name_np']) ? $city['name_np'] : 'मौसम';
        $current = isset($city['current']) && is_array($city['current']) ? $city['current'] : array();
        $meta = wx_weather_meta(isset($current['code']) ? $current['code'] : 0);
        $temp = isset($current['temp']) ? wx_format_temp($current['temp']) : '';
        if ($geoMode) {
            $place = isset($city['place_label']) && $city['place_label'] !== '' ? $city['place_label'] : 'मेरो स्थान';
            return $place . ' मौसम' . ($temp !== '' ? ' — ' . $temp . ', ' . $meta['label_np'] : '');
        }
        return $name . ' मौसम' . ($temp !== '' ? ' — ' . $temp . ', ' . $meta['label_np'] : '');
    }
}

if (!function_exists('wx_build_share_message')) {
    function wx_build_share_message(array $city, $pageUrl, $cityKey = '', $geoMode = false, array $settings = array(), $syncedAt = '') {
        require_once __DIR__ . '/weather_forecast_render.php';
        $name = isset($city['name_np']) ? $city['name_np'] : 'मौसम';
        $nameEn = isset($city['name_en']) ? $city['name_en'] : '';
        $placeLabel = isset($city['place_label']) ? trim((string) $city['place_label']) : '';
        $current = isset($city['current']) && is_array($city['current']) ? $city['current'] : array();
        $code = isset($current['code']) ? (int) $current['code'] : 0;
        $meta = wx_weather_meta($code);
        $icon = isset($meta['icon']) ? $meta['icon'] : '🌡️';
        $temp = isset($current['temp']) ? wx_format_temp($current['temp']) : '—';
        $lines = array();

        if ($geoMode) {
            $head = '📍 ' . ($placeLabel !== '' ? $placeLabel : 'मेरो स्थान') . ' मौसम पूर्वानुमान';
        } else {
            $head = $icon . ' ' . $name . ' मौसम पूर्वानुमान';
            if ($nameEn !== '' && $nameEn !== $name) {
                $head .= ' (' . $nameEn . ')';
            }
        }
        $lines[] = $head;
        $lines[] = '📅 ' . wx_format_share_date();
        $lines[] = '';

        $lines[] = '▸ हाल: ' . $temp . ' — ' . $meta['label_np'] . ' ' . $icon;
        $detailParts = array();
        if (isset($current['feels']) && $current['feels'] !== null) {
            $detailParts[] = 'अनुभूति ' . wx_format_temp($current['feels']);
        }
        if (isset($current['humidity']) && $current['humidity'] !== null) {
            $detailParts[] = 'आर्द्रता ' . (int) $current['humidity'] . '%';
        }
        if (isset($current['wind']) && $current['wind'] !== null) {
            $detailParts[] = 'हावा ' . wx_format_wind($current['wind']);
        }
        if (!empty($detailParts)) {
            $lines[] = '▸ ' . implode(' | ', $detailParts);
        }

        if (!empty($city['daily'][0])) {
            $d0 = $city['daily'][0];
            $todayParts = array();
            if ($d0['temp_max'] !== null && $d0['temp_min'] !== null) {
                $todayParts[] = 'उच्च ' . number_format($d0['temp_max'], 0) . '° / न्यून ' . number_format($d0['temp_min'], 0) . '°';
            }
            if (isset($d0['precip_prob']) && (int) $d0['precip_prob'] > 0) {
                $todayParts[] = 'वर्षा ' . (int) $d0['precip_prob'] . '%';
            }
            if (!empty($todayParts)) {
                $lines[] = '📆 आज: ' . implode(' | ', $todayParts);
            }
        }

        $upcomingHours = wx_hourly_upcoming(isset($city['hourly']) && is_array($city['hourly']) ? $city['hourly'] : array(), 4);
        if (!empty($upcomingHours)) {
            $hourBits = array();
            foreach ($upcomingHours as $h) {
                $label = '';
                if (!empty($h['time'])) {
                    try {
                        $ht = new DateTime($h['time'], new DateTimeZone('Asia/Kathmandu'));
                        $label = $ht->format('H:i');
                    } catch (Exception $e) {
                        $label = '';
                    }
                }
                $t = isset($h['temp']) ? number_format((float) $h['temp'], 0) . '°' : '—';
                $hourBits[] = ($label !== '' ? $label . ' ' : '') . $t;
            }
            if (!empty($hourBits)) {
                $lines[] = '⏰ अर्को घण्टाहरू: ' . implode(' → ', $hourBits);
            }
        }

        $daily = isset($city['daily']) && is_array($city['daily']) ? $city['daily'] : array();
        if (count($daily) > 1) {
            $lines[] = '';
            $lines[] = 'आगामी दिनहरू:';
            $maxDays = min(4, count($daily));
            for ($i = 1; $i < $maxDays; $i++) {
                $day = $daily[$i];
                $heading = wx_format_day_heading(isset($day['date']) ? $day['date'] : '');
                $dm = wx_weather_meta(isset($day['code']) ? $day['code'] : 0);
                $bit = '• ' . $heading['week'];
                if ($day['temp_max'] !== null && $day['temp_min'] !== null) {
                    $bit .= ': ' . number_format($day['temp_max'], 0) . '°/' . number_format($day['temp_min'], 0) . '°';
                }
                $bit .= ' ' . $dm['label_np'];
                if (isset($day['precip_prob']) && (int) $day['precip_prob'] > 0) {
                    $bit .= ' (' . (int) $day['precip_prob'] . '%)';
                }
                $lines[] = $bit;
            }
        }

        if ($syncedAt !== '') {
            $lines[] = '';
            $lines[] = '🕐 अद्यावधिक: ' . $syncedAt;
        }

        $url = wx_page_url_for_city($pageUrl, wx_share_link_city_key($city, $cityKey, $geoMode, $settings), false);
        $lines[] = '';
        $lines[] = 'पूर्ण पूर्वानुमान:';
        $lines[] = $url;
        $lines[] = '— ' . wx_share_site_label($settings);

        return implode("\n", $lines);
    }
}

if (!function_exists('wx_build_share_tweet')) {
    function wx_build_share_tweet(array $city, $pageUrl, $cityKey = '', $geoMode = false, array $settings = array()) {
        $title = wx_build_share_title($city, $geoMode);
        $current = isset($city['current']) && is_array($city['current']) ? $city['current'] : array();
        $extras = array();
        if (!empty($city['daily'][0]) && $city['daily'][0]['temp_max'] !== null && $city['daily'][0]['temp_min'] !== null) {
            $extras[] = 'आज ' . number_format($city['daily'][0]['temp_max'], 0) . '°/' . number_format($city['daily'][0]['temp_min'], 0) . '°';
        }
        if (isset($current['humidity']) && $current['humidity'] !== null) {
            $extras[] = 'आर्द्रता ' . (int) $current['humidity'] . '%';
        }
        $text = $title;
        if (!empty($extras)) {
            $text .= ' | ' . implode(' | ', $extras);
        }
        $url = wx_page_url_for_city($pageUrl, wx_share_link_city_key($city, $cityKey, $geoMode, $settings), false);
        $max = 240 - mb_strlen($url);
        if (mb_strlen($text) > $max) {
            $text = mb_substr($text, 0, max(40, $max - 1)) . '…';
        }
        return trim($text);
    }
}

if (!function_exists('wx_get_social_share_data')) {
    function wx_get_social_share_data(array $city, $pageUrl, $cityKey = '', $geoMode = false, array $settings = array(), $syncedAt = '') {
        $linkKey = wx_share_link_city_key($city, $cityKey, $geoMode, $settings);
        $url = wx_page_url_for_city($pageUrl, $linkKey, false);
        $message = wx_build_share_message($city, $pageUrl, $cityKey, $geoMode, $settings, $syncedAt);
        $title = wx_build_share_title($city, $geoMode);
        $tweet = wx_build_share_tweet($city, $pageUrl, $cityKey, $geoMode, $settings);
        $urlEnc = rawurlencode($url);
        $titleEnc = rawurlencode($title);
        $msgEnc = rawurlencode($message);
        $tweetEnc = rawurlencode($tweet);
        return array(
            'url' => $url,
            'title' => $title,
            'message' => $message,
            'tweet' => $tweet,
            'facebook' => 'https://www.facebook.com/sharer/sharer.php?u=' . $urlEnc . '&quote=' . rawurlencode(mb_substr($message, 0, 500)),
            'twitter' => 'https://twitter.com/intent/tweet?url=' . $urlEnc . '&text=' . $tweetEnc,
            'whatsapp' => 'https://wa.me/?text=' . $msgEnc,
            'linkedin' => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $urlEnc,
        );
    }
}

if (!function_exists('wx_build_og_meta')) {
    function wx_build_og_meta(array $city, $pageUrl, $cityKey = '', $geoMode = false, array $settings = array()) {
        $linkKey = wx_share_link_city_key($city, $cityKey, $geoMode, $settings);
        $url = wx_page_url_for_city($pageUrl, $linkKey, false);
        $current = isset($city['current']) && is_array($city['current']) ? $city['current'] : array();
        $meta = wx_weather_meta(isset($current['code']) ? $current['code'] : 0);
        $title = wx_build_share_title($city, false);
        if ($geoMode && isset($city['place_label']) && $city['place_label'] !== '') {
            $title = wx_build_share_title($city, true);
        } elseif ($linkKey !== '' && ($cat = wx_city_by_key($linkKey))) {
            $ogCity = $city;
            if (empty($ogCity['name_np']) || $ogCity['name_np'] === 'मेरो स्थान') {
                $ogCity['name_np'] = $cat['name_np'];
                $ogCity['name_en'] = $cat['name_en'];
            }
            $title = wx_build_share_title($ogCity, false);
        }
        $descParts = array($meta['label_np']);
        if (isset($current['feels']) && $current['feels'] !== null) {
            $descParts[] = 'अनुभूति ' . number_format((float) $current['feels'], 0) . '°C';
        }
        if (!empty($city['daily'][0]) && $city['daily'][0]['temp_max'] !== null && $city['daily'][0]['temp_min'] !== null) {
            $descParts[] = 'आज ' . number_format($city['daily'][0]['temp_max'], 0) . '°/' . number_format($city['daily'][0]['temp_min'], 0) . '°';
        }
        if (isset($city['daily'][0]['precip_prob']) && (int) $city['daily'][0]['precip_prob'] > 0) {
            $descParts[] = 'वर्षा ' . (int) $city['daily'][0]['precip_prob'] . '%';
        }
        $desc = implode(' • ', $descParts) . '। नेपालको स्वचालित मौसम पूर्वानुमान।';
        return array(
            'title' => $title,
            'description' => $desc,
            'url' => $url,
        );
    }
}

if (!function_exists('wx_render_share_bar')) {
    function wx_render_share_bar(array $share, $geoMode = false) {
        if (empty($share) || !is_array($share)) {
            return;
        }
        ?>
    <section class="halchal-wx-share" id="halchal-wx-share" aria-label="मौसम शेयर गर्नुहोस्" data-wx-geo-share="<?php echo $geoMode ? '1' : '0'; ?>">
        <div class="halchal-wx-share__top">
            <div class="halchal-wx-share__head">
                <span class="halchal-wx-share__label">शेयर गर्नुहोस्</span>
                <span class="halchal-wx-share__sub">यो स्थानको विस्तृत मौसम जानकारी पठाउनुहोस्</span>
            </div>
            <div class="halchal-wx-share__btns">
                <a class="halchal-wx-share__btn halchal-wx-share__btn--fb" data-wx-share="facebook" href="<?php echo htmlspecialchars($share['facebook'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" title="Facebook मा शेयर">
                    <i class="fa fa-facebook" aria-hidden="true"></i><span>Facebook</span>
                </a>
                <a class="halchal-wx-share__btn halchal-wx-share__btn--x" data-wx-share="twitter" href="<?php echo htmlspecialchars($share['twitter'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" title="X मा शेयर">
                    <i class="fa fa-twitter" aria-hidden="true"></i><span>X</span>
                </a>
                <a class="halchal-wx-share__btn halchal-wx-share__btn--wa" data-wx-share="whatsapp" href="<?php echo htmlspecialchars($share['whatsapp'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" title="WhatsApp मा शेयर">
                    <i class="fa fa-whatsapp" aria-hidden="true"></i><span>WhatsApp</span>
                </a>
                <button type="button" class="halchal-wx-share__btn halchal-wx-share__btn--copy" data-wx-share="copy" data-wx-copy-url="<?php echo htmlspecialchars($share['url'], ENT_QUOTES, 'UTF-8'); ?>" data-wx-copy-message="<?php echo htmlspecialchars($share['message'], ENT_QUOTES, 'UTF-8'); ?>" title="पूर्ण विवरण कपि गर्नुहोस्">
                    <i class="fa fa-copy" aria-hidden="true"></i><span class="halchal-wx-share__copy-text">विवरण कपि</span>
                </button>
            </div>
        </div>
    </section>
    <script>
    (function () {
        var root = document.getElementById('halchal-wx-share');
        if (!root) return;
        var copyBtn = root.querySelector('[data-wx-share="copy"]');
        if (!copyBtn) return;
        var label = copyBtn.querySelector('.halchal-wx-share__copy-text');
        copyBtn.addEventListener('click', function () {
            var text = copyBtn.getAttribute('data-wx-copy-message') || copyBtn.getAttribute('data-wx-copy-url') || '';
            if (!text) return;
            var done = function () {
                if (label) {
                    label.textContent = 'कपि भयो!';
                    copyBtn.classList.add('is-copied');
                    setTimeout(function () {
                        label.textContent = 'विवरण कपि';
                        copyBtn.classList.remove('is-copied');
                    }, 2000);
                }
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(done);
            } else {
                window.prompt('कपि गर्नुहोस्:', text);
            }
        });
        window.halchalWxUpdateShare = function (share) {
            if (!share || !root) return;
            [['facebook', 'a'], ['twitter', 'a'], ['whatsapp', 'a']].forEach(function (pair) {
                var el = root.querySelector('[data-wx-share="' + pair[0] + '"]');
                if (el && share[pair[0]]) el.setAttribute('href', share[pair[0]]);
            });
            if (share.url) copyBtn.setAttribute('data-wx-copy-url', share.url);
            if (share.message) copyBtn.setAttribute('data-wx-copy-message', share.message);
        };
    })();
    </script>
        <?php
    }
}

if (!function_exists('wx_facebook_auto_share_enabled')) {
    function wx_facebook_auto_share_enabled(array $settings = array()) {
        return wx_setting($settings, 'weather_facebook_auto', '0') === '1';
    }
}

if (!function_exists('wx_facebook_share_city_key')) {
    function wx_facebook_share_city_key(array $settings = array()) {
        $key = wx_setting($settings, 'weather_facebook_city', 'kathmandu');
        return wx_city_by_key($key) ? $key : 'kathmandu';
    }
}
