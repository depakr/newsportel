<?php
/**
 * Fuel price helpers — scrape NOC retail prices (noc.org.np).
 */

if (!defined('FUEL_SOURCE_URL')) {
    define('FUEL_SOURCE_URL', 'https://noc.org.np/retailprice');
}

if (!function_exists('fuel_cache_file')) {
    function fuel_cache_file() {
        $dir = defined('APP_ROOT') ? APP_ROOT . '/cache' : dirname(__DIR__, 2) . '/cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir . '/fuel_rates.json';
    }
}

if (!function_exists('fuel_fetch_html')) {
    function fuel_fetch_html($url) {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => 0,
                CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; HalchalFuel/1.0)',
            ));
            $html = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($html === false || $html === '' || $code >= 400) {
                return array('ok' => false, 'html' => '', 'error' => 'HTTP ' . $code);
            }
            return array('ok' => true, 'html' => $html, 'error' => '');
        }
        $ctx = stream_context_create(array('http' => array('timeout' => 30)));
        $html = @file_get_contents($url, false, $ctx);
        if ($html === false || $html === '') {
            return array('ok' => false, 'html' => '', 'error' => 'Fetch failed');
        }
        return array('ok' => true, 'html' => $html, 'error' => '');
    }
}

if (!function_exists('fuel_parse_zone_line')) {
    function fuel_parse_zone_line($text) {
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES, 'UTF-8');
        $text = preg_replace('/\s+/', ' ', trim($text));
        if ($text === '') {
            return null;
        }
        $zoneLabel = '';
        if (preg_match('/^\(([^)]+)\)/', $text, $m)) {
            $zoneLabel = trim($m[1]);
        }
        $zoneKey = 'other';
        if (stripos($zoneLabel, 'Kathmandu') !== false) {
            $zoneKey = 'c';
        } elseif (stripos($zoneLabel, 'Surkhet') !== false || stripos($zoneLabel, 'Dang') !== false) {
            $zoneKey = 'b';
        } elseif (stripos($zoneLabel, 'Birgunj') !== false || stripos($zoneLabel, 'Biratnagar') !== false || stripos($zoneLabel, 'Charali') !== false) {
            $zoneKey = 'a';
        }
        $get = function ($pattern) use ($text) {
            if (preg_match($pattern, $text, $m)) {
                return (float) str_replace(',', '', $m[1]);
            }
            return 0.0;
        };
        return array(
            'key' => $zoneKey,
            'label' => $zoneLabel,
            'petrol' => $get('/Petrol\(MS\):NRs\s*([0-9.]+)/i'),
            'diesel' => $get('/Diesel\(HSD\):NRs\s*([0-9.]+)/i'),
            'kerosene' => $get('/Kerosene\(SKO\):NRs\s*([0-9.]+)/i'),
            'lpg' => $get('/LP Gas:NRs\s*([0-9.]+)/i'),
        );
    }
}

if (!function_exists('fuel_parse_history_table')) {
    function fuel_parse_history_table($html) {
        $history = array();
        if (!preg_match_all('/<tr>\s*<td>([^<]+)<\/td>\s*<td>([^<]*)<\/td>\s*<td>\s*([0-9.]+)\s*<\/td>\s*<td>\s*([0-9.]+)\s*<\/td>\s*<td>\s*([0-9.]+)\s*<\/td>\s*<td>\s*([0-9.]+)\s*<\/td>/is', $html, $rows, PREG_SET_ORDER)) {
            return $history;
        }
        foreach ($rows as $row) {
            $rawDate = trim(html_entity_decode($row[1], ENT_QUOTES, 'UTF-8'));
            $adDate = '';
            if (preg_match('/\((\d{4}\.\d{2}\.\d{2})\)/', $rawDate, $dm)) {
                $adDate = str_replace('.', '-', $dm[1]);
            } elseif (preg_match('/\((\d{4}-\d{2}-\d{2})\)/', $rawDate, $dm)) {
                $adDate = $dm[1];
            }
            $history[] = array(
                'bs_date' => preg_replace('/\s*\(.*$/', '', $rawDate),
                'rate_date' => $adDate,
                'petrol' => (float) $row[3],
                'diesel' => (float) $row[4],
                'kerosene' => (float) $row[5],
                'lpg' => (float) $row[6],
            );
            if (count($history) >= 12) {
                break;
            }
        }
        return $history;
    }
}

if (!function_exists('fuel_parse_noc_html')) {
    function fuel_parse_noc_html($html) {
        $zones = array();
        if (preg_match_all('/\([^)]+\)[^<]*Petrol\(MS\):NRs[^<]+/i', $html, $matches)) {
            foreach ($matches[0] as $line) {
                $zone = fuel_parse_zone_line($line);
                if ($zone && $zone['petrol'] > 0) {
                    $zones[$zone['key']] = $zone;
                }
            }
        }
        $history = fuel_parse_history_table($html);
        $latest = !empty($history) ? $history[0] : null;
        $rateDate = $latest && !empty($latest['rate_date']) ? $latest['rate_date'] : date('Y-m-d');
        $bsDate = $latest && !empty($latest['bs_date']) ? $latest['bs_date'] : '';
        return array(
            'rate_date' => $rateDate,
            'bs_date' => $bsDate,
            'zones' => array_values($zones),
            'history' => $history,
        );
    }
}

if (!function_exists('fuel_read_cache')) {
    function fuel_read_cache() {
        $file = fuel_cache_file();
        if (!is_file($file)) {
            return null;
        }
        $data = json_decode((string) file_get_contents($file), true);
        return is_array($data) ? $data : null;
    }
}

if (!function_exists('fuel_write_cache')) {
    function fuel_write_cache(array $payload) {
        $payload['synced_at'] = date('Y-m-d H:i:s');
        $payload['source_url'] = FUEL_SOURCE_URL;
        file_put_contents(fuel_cache_file(), json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        return $payload;
    }
}

if (!function_exists('fuel_sync_from_noc')) {
    function fuel_sync_from_noc() {
        $fetch = fuel_fetch_html(FUEL_SOURCE_URL);
        if (empty($fetch['ok'])) {
            $cached = fuel_read_cache();
            if (is_array($cached)) {
                return array('ok' => true, 'message' => 'Using cache: ' . $fetch['error'], 'data' => $cached);
            }
            return array('ok' => false, 'message' => $fetch['error'], 'data' => null);
        }
        $parsed = fuel_parse_noc_html($fetch['html']);
        if (empty($parsed['zones']) && empty($parsed['history'])) {
            return array('ok' => false, 'message' => 'Could not parse NOC page', 'data' => null);
        }
        $data = fuel_write_cache($parsed);
        return array('ok' => true, 'message' => 'Synced from NOC. Latest: ' . $parsed['rate_date'], 'data' => $data);
    }
}

if (!function_exists('fuel_get_zone')) {
    function fuel_get_zone(array $data, $key = 'c') {
        if (empty($data['zones']) || !is_array($data['zones'])) {
            return null;
        }
        foreach ($data['zones'] as $zone) {
            if (isset($zone['key']) && $zone['key'] === $key) {
                return $zone;
            }
        }
        return $data['zones'][0];
    }
}

if (!function_exists('fuel_format_npr')) {
    function fuel_format_npr($amount) {
        return 'रु ' . number_format((float) $amount, 2);
    }
}

if (!function_exists('fuel_format_npr_short')) {
    function fuel_format_npr_short($amount) {
        return number_format((float) $amount, 2);
    }
}

if (!function_exists('fuel_format_date_display')) {
    function fuel_format_date_display($adDate, $bsDate = '') {
        $adDate = trim((string) $adDate);
        $out = $adDate;
        if ($adDate !== '') {
            try {
                $dt = new DateTime($adDate, new DateTimeZone('Asia/Kathmandu'));
                $out = $dt->format('j M Y');
            } catch (Exception $e) {
            }
        }
        $bsDate = trim((string) $bsDate);
        if ($bsDate !== '') {
            $out .= ' · वि.सं. ' . $bsDate;
        }
        return $out;
    }
}

if (!function_exists('fuel_zone_catalog')) {
    function fuel_zone_catalog() {
        return array(
            'c' => array('key' => 'c', 'short' => 'काठमाडौं', 'hint' => 'काठमाडौं, ललितपुर, भक्तपुर'),
            'b' => array('key' => 'b', 'short' => 'मध्य पहाड', 'hint' => 'पोखरा, धनगढी, सुर्खेत'),
            'a' => array('key' => 'a', 'short' => 'तराई', 'hint' => 'बिराटनगर, बिरगंज, चराली'),
            'other' => array('key' => 'other', 'short' => 'अन्य', 'hint' => 'अन्य क्षेत्र'),
        );
    }
}

if (!function_exists('fuel_zone_display_name')) {
    function fuel_zone_display_name(array $zone) {
        $key = isset($zone['key']) ? $zone['key'] : 'other';
        $catalog = fuel_zone_catalog();
        if (isset($catalog[$key])) {
            return $catalog[$key]['short'];
        }
        $label = isset($zone['label']) ? trim($zone['label']) : '';
        return $label !== '' ? $label : 'क्षेत्र';
    }
}

if (!function_exists('fuel_zone_hint')) {
    function fuel_zone_hint(array $zone) {
        $key = isset($zone['key']) ? $zone['key'] : 'other';
        $catalog = fuel_zone_catalog();
        if (isset($catalog[$key])) {
            return $catalog[$key]['hint'];
        }
        return isset($zone['label']) ? $zone['label'] : '';
    }
}

if (!function_exists('fuel_price_delta')) {
    function fuel_price_delta($current, $previous) {
        $current = (float) $current;
        $previous = (float) $previous;
        if ($previous <= 0) {
            return null;
        }
        $diff = $current - $previous;
        return array(
            'diff' => $diff,
            'pct' => ($diff / $previous) * 100,
        );
    }
}

if (!function_exists('fuel_delta_label')) {
    function fuel_delta_label($diff) {
        $diff = (float) $diff;
        if ($diff > 0) {
            return '+' . number_format($diff, 2);
        }
        if ($diff < 0) {
            return number_format($diff, 2);
        }
        return '—';
    }
}

if (!function_exists('fuel_delta_class')) {
    function fuel_delta_class($diff) {
        $diff = (float) $diff;
        if ($diff > 0) {
            return 'is-up';
        }
        if ($diff < 0) {
            return 'is-down';
        }
        return 'is-flat';
    }
}

if (!function_exists('fuel_get_available_zones')) {
    function fuel_get_available_zones(array $data) {
        $zones = isset($data['zones']) && is_array($data['zones']) ? $data['zones'] : array();
        $order = array('c', 'b', 'a', 'other');
        $byKey = array();
        foreach ($zones as $zone) {
            if (!is_array($zone)) {
                continue;
            }
            $key = isset($zone['key']) ? $zone['key'] : 'other';
            $byKey[$key] = $zone;
        }
        $out = array();
        foreach ($order as $key) {
            if (isset($byKey[$key])) {
                $out[] = $byKey[$key];
            }
        }
        foreach ($byKey as $key => $zone) {
            if (!in_array($key, $order, true)) {
                $out[] = $zone;
            }
        }
        return $out;
    }
}

if (!function_exists('fuel_page_url')) {
    function fuel_page_url($pageUrl, $zone = 'c') {
        $url = rtrim((string) $pageUrl, '/');
        $zone = trim((string) $zone);
        if ($zone !== '' && $zone !== 'c') {
            return $url . '?zone=' . rawurlencode($zone);
        }
        return $url;
    }
}

if (!function_exists('fuel_build_share_title')) {
    function fuel_build_share_title(array $data, array $zone) {
        $title = 'इन्धन मूल्य';
        $zoneName = fuel_zone_display_name($zone);
        if ($zoneName !== '') {
            $title .= ' — ' . $zoneName;
        }
        $rateDate = isset($data['rate_date']) ? $data['rate_date'] : '';
        if ($rateDate !== '') {
            $title .= ' (' . fuel_format_date_display($rateDate, isset($data['bs_date']) ? $data['bs_date'] : '') . ')';
        }
        return $title;
    }
}

if (!function_exists('fuel_build_share_message')) {
    function fuel_build_share_message(array $data, array $zone, $pageUrl, $zoneKey = 'c', array $settings = array()) {
        require_once dirname(__DIR__) . '/feature_share.php';
        $lines = array();
        $lines[] = '⛽ इन्धन मूल्य (NOC)';
        $rateDate = isset($data['rate_date']) ? $data['rate_date'] : '';
        $bsDate = isset($data['bs_date']) ? $data['bs_date'] : '';
        if ($rateDate !== '') {
            $lines[] = '📅 ' . fuel_format_date_display($rateDate, $bsDate);
        }
        $lines[] = '📍 ' . fuel_zone_display_name($zone) . ' — ' . fuel_zone_hint($zone);
        $lines[] = '';
        $map = array(
            'petrol' => 'पेट्रोल',
            'diesel' => 'डिजेल',
            'kerosene' => 'मट्टितेल',
            'lpg' => 'एलपीजी ग्यास',
        );
        $units = array('petrol' => '/ लिटर', 'diesel' => '/ लिटर', 'kerosene' => '/ लिटर', 'lpg' => '/ सिलिन्डर');
        foreach ($map as $key => $label) {
            if (!empty($zone[$key])) {
                $lines[] = $label . ': ' . fuel_format_npr($zone[$key]) . (isset($units[$key]) ? ' ' . $units[$key] : '');
            }
        }
        $lines[] = '';
        $lines[] = 'विवरण हेर्नुहोस्:';
        $lines[] = fuel_page_url($pageUrl, $zoneKey);
        $lines[] = '— ' . feature_share_site_label($settings);
        return implode("\n", $lines);
    }
}

if (!function_exists('fuel_build_share_tweet')) {
    function fuel_build_share_tweet(array $zone, $pageUrl, $zoneKey = 'c') {
        $bits = array('⛽ इन्धन');
        if (!empty($zone['petrol'])) {
            $bits[] = 'पेट्रोल ' . fuel_format_npr_short($zone['petrol']);
        }
        if (!empty($zone['diesel'])) {
            $bits[] = 'डिजेल ' . fuel_format_npr_short($zone['diesel']);
        }
        $text = implode(' | ', $bits);
        $url = fuel_page_url($pageUrl, $zoneKey);
        $max = 240 - mb_strlen($url);
        if (mb_strlen($text) > $max) {
            $text = mb_substr($text, 0, max(40, $max - 1)) . '…';
        }
        return trim($text);
    }
}

if (!function_exists('fuel_get_social_share_data')) {
    function fuel_get_social_share_data(array $data, array $zone, $pageUrl, $zoneKey = 'c', array $settings = array()) {
        require_once dirname(__DIR__) . '/feature_share.php';
        $url = fuel_page_url($pageUrl, $zoneKey);
        $title = fuel_build_share_title($data, $zone);
        $message = fuel_build_share_message($data, $zone, $pageUrl, $zoneKey, $settings);
        $tweet = fuel_build_share_tweet($zone, $pageUrl, $zoneKey);
        return feature_get_social_share_data($url, $title, $message, $tweet);
    }
}

if (!function_exists('fuel_build_og_meta')) {
    function fuel_build_og_meta(array $data, $pageUrl, $zoneKey = 'c', array $settings = array()) {
        require_once dirname(__DIR__) . '/feature_share.php';
        $zone = fuel_get_zone($data, $zoneKey);
        if (!is_array($zone) && !empty($data['zones'][0])) {
            $zone = $data['zones'][0];
        }
        if (!is_array($zone)) {
            $zone = array();
        }
        $title = fuel_build_share_title($data, $zone);
        $parts = array();
        foreach (array('petrol' => 'पेट्रोल', 'diesel' => 'डिजेल', 'lpg' => 'एलपीजी') as $k => $label) {
            if (!empty($zone[$k])) {
                $parts[] = $label . ' ' . fuel_format_npr($zone[$k]);
            }
        }
        $desc = 'नेपाल आयल निगम (NOC) खुद्रा इन्धन मूल्य';
        if (!empty($parts)) {
            $desc .= ' — ' . implode(' • ', $parts);
        }
        $desc .= '।';
        return feature_build_og_meta($title, $desc, fuel_page_url($pageUrl, $zoneKey));
    }
}

if (!function_exists('fuel_render_share_bar')) {
    function fuel_render_share_bar(array $share) {
        require_once dirname(__DIR__) . '/feature_share.php';
        feature_render_share_bar($share, array(
            'id' => 'halchal-fuel-share',
            'aria_label' => 'इन्धन मूल्य शेयर गर्नुहोस्',
            'subtitle' => 'आजको पेट्रोल, डिजेल र एलपीजी दर WhatsApp वा Facebook मा पठाउनुहोस्',
            'data_attr' => 'fuel-share',
        ));
    }
}
