<?php
/**
 * NEPSE helpers — unofficial public API (nepseman-api).
 */

if (!defined('NEPSE_API_BASE')) {
    define('NEPSE_API_BASE', 'https://nepseman-api-production.up.railway.app/api/v1');
}

if (!function_exists('nepse_cache_file')) {
    function nepse_cache_file() {
        $dir = defined('APP_ROOT') ? APP_ROOT . '/cache' : dirname(__DIR__, 2) . '/cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir . '/nepse_snapshot.json';
    }
}

if (!function_exists('nepse_api_get')) {
    function nepse_api_get($path) {
        $url = rtrim(NEPSE_API_BASE, '/') . '/' . ltrim($path, '/');
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTPHEADER => array('Accept: application/json'),
                CURLOPT_USERAGENT => 'HalchalNepse/1.0',
            ));
            $raw = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($raw === false || $raw === '' || $code >= 400) {
                return array('ok' => false, 'data' => null, 'error' => 'HTTP ' . $code);
            }
        } else {
            $ctx = stream_context_create(array('http' => array('timeout' => 30)));
            $raw = @file_get_contents($url, false, $ctx);
            if ($raw === false || $raw === '') {
                return array('ok' => false, 'data' => null, 'error' => 'Fetch failed');
            }
        }
        $json = json_decode($raw, true);
        if (!is_array($json) || empty($json['success'])) {
            return array('ok' => false, 'data' => null, 'error' => 'Invalid API response');
        }
        return array('ok' => true, 'data' => isset($json['data']) ? $json['data'] : array(), 'error' => '');
    }
}

if (!function_exists('nepse_normalize_stock')) {
    function nepse_normalize_stock(array $row) {
        return array(
            'symbol' => isset($row['symbol']) ? (string) $row['symbol'] : '',
            'name' => isset($row['securityName']) ? (string) $row['securityName'] : '',
            'ltp' => isset($row['ltp']) ? (float) $row['ltp'] : (isset($row['cp']) ? (float) $row['cp'] : 0),
            'change' => isset($row['pointChange']) ? (float) $row['pointChange'] : 0,
            'pct' => isset($row['percentageChange']) ? (float) $row['percentageChange'] : 0,
        );
    }
}

if (!function_exists('nepse_read_cache')) {
    function nepse_read_cache() {
        $file = nepse_cache_file();
        if (!is_file($file)) {
            return null;
        }
        $data = json_decode((string) file_get_contents($file), true);
        return is_array($data) ? $data : null;
    }
}

if (!function_exists('nepse_write_cache')) {
    function nepse_write_cache(array $payload) {
        $payload['synced_at'] = date('Y-m-d H:i:s');
        $payload['source_url'] = NEPSE_API_BASE;
        file_put_contents(nepse_cache_file(), json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        return $payload;
    }
}

if (!function_exists('nepse_sync_snapshot')) {
    function nepse_sync_snapshot() {
        $indexRes = nepse_api_get('/indices/nepse');
        $gainersRes = nepse_api_get('/prices/top/gainers');
        $losersRes = nepse_api_get('/prices/top/losers');
        if (empty($indexRes['ok'])) {
            $cached = nepse_read_cache();
            if (is_array($cached)) {
                return array('ok' => true, 'message' => 'Using cache: ' . $indexRes['error'], 'data' => $cached);
            }
            return array('ok' => false, 'message' => $indexRes['error'], 'data' => null);
        }
        $indexValue = 0;
        $indexChange = 0;
        $indexPct = 0;
        $indexHigh = 0;
        $indexLow = 0;
        foreach ($indexRes['data'] as $idx) {
            if (isset($idx['index']) && stripos($idx['index'], 'NEPSE Index') !== false) {
                $indexValue = isset($idx['currentValue']) ? (float) $idx['currentValue'] : (isset($idx['close']) ? (float) $idx['close'] : 0);
                $indexChange = isset($idx['change']) ? (float) $idx['change'] : 0;
                $indexPct = isset($idx['perChange']) ? (float) $idx['perChange'] : 0;
                $indexHigh = isset($idx['high']) ? (float) $idx['high'] : 0;
                $indexLow = isset($idx['low']) ? (float) $idx['low'] : 0;
                break;
            }
        }
        $gainers = array();
        if (!empty($gainersRes['ok']) && is_array($gainersRes['data'])) {
            foreach (array_slice($gainersRes['data'], 0, 10) as $row) {
                $gainers[] = nepse_normalize_stock($row);
            }
        }
        $losers = array();
        if (!empty($losersRes['ok']) && is_array($losersRes['data'])) {
            foreach (array_slice($losersRes['data'], 0, 10) as $row) {
                $losers[] = nepse_normalize_stock($row);
            }
        }
        $tz = new DateTimeZone('Asia/Kathmandu');
        $payload = array(
            'snap_date' => (new DateTime('now', $tz))->format('Y-m-d'),
            'index' => array(
                'value' => $indexValue,
                'change' => $indexChange,
                'pct' => $indexPct,
                'high' => $indexHigh,
                'low' => $indexLow,
            ),
            'gainers' => $gainers,
            'losers' => $losers,
        );
        $data = nepse_write_cache($payload);
        return array('ok' => true, 'message' => 'NEPSE synced. Index: ' . number_format($indexValue, 2), 'data' => $data);
    }
}

if (!function_exists('nepse_trend_class')) {
    function nepse_trend_class($value) {
        if ($value > 0) {
            return 'is-up';
        }
        if ($value < 0) {
            return 'is-down';
        }
        return 'is-flat';
    }
}

if (!function_exists('nepse_trend_arrow')) {
    function nepse_trend_arrow($value) {
        $value = (float) $value;
        if ($value > 0) {
            return '▲';
        }
        if ($value < 0) {
            return '▼';
        }
        return '•';
    }
}

if (!function_exists('nepse_format_signed')) {
    function nepse_format_signed($value, $decimals = 2) {
        $value = (float) $value;
        return ($value > 0 ? '+' : '') . number_format($value, $decimals);
    }
}

if (!function_exists('nepse_format_date_display')) {
    function nepse_format_date_display($date) {
        $date = trim((string) $date);
        if ($date === '') {
            return '';
        }
        try {
            $dt = new DateTime($date, new DateTimeZone('Asia/Kathmandu'));
            return $dt->format('j M Y');
        } catch (Exception $e) {
            return $date;
        }
    }
}

if (!function_exists('nepse_market_mood_label')) {
    function nepse_market_mood_label($pct) {
        $pct = (float) $pct;
        if ($pct > 0) {
            return 'बढ्दो बजार';
        }
        if ($pct < 0) {
            return 'घट्दो बजार';
        }
        return 'स्थिर बजार';
    }
}

if (!function_exists('nepse_page_url')) {
    function nepse_page_url($pageUrl) {
        return rtrim((string) $pageUrl, '/');
    }
}

if (!function_exists('nepse_build_share_title')) {
    function nepse_build_share_title(array $data) {
        $index = isset($data['index']) && is_array($data['index']) ? $data['index'] : array();
        $value = isset($index['value']) ? (float) $index['value'] : 0;
        $title = 'NEPSE सूचकांक';
        if ($value > 0) {
            $title .= ' — ' . number_format($value, 2);
        }
        $snapDate = isset($data['snap_date']) ? $data['snap_date'] : '';
        if ($snapDate !== '') {
            $title .= ' (' . nepse_format_date_display($snapDate) . ')';
        }
        return $title;
    }
}

if (!function_exists('nepse_build_share_message')) {
    function nepse_build_share_message(array $data, $pageUrl, array $settings = array()) {
        require_once dirname(__DIR__) . '/feature_share.php';
        $index = isset($data['index']) && is_array($data['index']) ? $data['index'] : array();
        $lines = array();
        $lines[] = '📈 NEPSE शेयर बजार';
        $snapDate = isset($data['snap_date']) ? $data['snap_date'] : '';
        if ($snapDate !== '') {
            $lines[] = '📅 ' . nepse_format_date_display($snapDate) . ' · ' . nepse_market_mood_label(isset($index['pct']) ? $index['pct'] : 0);
        }
        $lines[] = '';
        if (!empty($index['value'])) {
            $lines[] = 'सूचकांक: ' . number_format((float) $index['value'], 2);
            $lines[] = 'परिवर्तन: ' . nepse_format_signed(isset($index['change']) ? $index['change'] : 0)
                . ' (' . nepse_format_signed(isset($index['pct']) ? $index['pct'] : 0) . '%)';
        }
        if (!empty($index['high']) || !empty($index['low'])) {
            $lines[] = 'उच्च: ' . number_format((float) $index['high'], 2) . ' | न्यून: ' . number_format((float) $index['low'], 2);
        }
        $gainers = isset($data['gainers']) && is_array($data['gainers']) ? $data['gainers'] : array();
        $losers = isset($data['losers']) && is_array($data['losers']) ? $data['losers'] : array();
        if (!empty($gainers)) {
            $lines[] = '';
            $lines[] = 'शीर्ष बढी:';
            $count = 0;
            foreach ($gainers as $row) {
                if ($count >= 3) {
                    break;
                }
                $lines[] = '▲ ' . $row['symbol'] . ' ' . nepse_format_signed($row['pct']) . '%';
                $count++;
            }
        }
        if (!empty($losers)) {
            $lines[] = '';
            $lines[] = 'शीर्ष घटी:';
            $count = 0;
            foreach ($losers as $row) {
                if ($count >= 3) {
                    break;
                }
                $lines[] = '▼ ' . $row['symbol'] . ' ' . nepse_format_signed($row['pct']) . '%';
                $count++;
            }
        }
        $lines[] = '';
        $lines[] = 'विवरण हेर्नुहोस्:';
        $lines[] = nepse_page_url($pageUrl);
        $lines[] = '— ' . feature_share_site_label($settings);
        return implode("\n", $lines);
    }
}

if (!function_exists('nepse_build_share_tweet')) {
    function nepse_build_share_tweet(array $data, $pageUrl) {
        $index = isset($data['index']) && is_array($data['index']) ? $data['index'] : array();
        $bits = array('📈 NEPSE');
        if (!empty($index['value'])) {
            $bits[] = number_format((float) $index['value'], 2);
        }
        if (isset($index['pct'])) {
            $bits[] = nepse_format_signed($index['pct']) . '%';
        }
        $text = implode(' ', $bits);
        $url = nepse_page_url($pageUrl);
        $max = 240 - mb_strlen($url);
        if (mb_strlen($text) > $max) {
            $text = mb_substr($text, 0, max(40, $max - 1)) . '…';
        }
        return trim($text);
    }
}

if (!function_exists('nepse_get_social_share_data')) {
    function nepse_get_social_share_data(array $data, $pageUrl, array $settings = array()) {
        require_once dirname(__DIR__) . '/feature_share.php';
        $url = nepse_page_url($pageUrl);
        $title = nepse_build_share_title($data);
        $message = nepse_build_share_message($data, $pageUrl, $settings);
        $tweet = nepse_build_share_tweet($data, $pageUrl);
        return feature_get_social_share_data($url, $title, $message, $tweet);
    }
}

if (!function_exists('nepse_build_og_meta')) {
    function nepse_build_og_meta(array $data, $pageUrl, array $settings = array()) {
        require_once dirname(__DIR__) . '/feature_share.php';
        $index = isset($data['index']) && is_array($data['index']) ? $data['index'] : array();
        $title = nepse_build_share_title($data);
        $desc = 'नेपाल धितोपत्र बोर्ड (NEPSE) सूचकांक';
        if (!empty($index['value'])) {
            $desc .= ' — ' . number_format((float) $index['value'], 2);
            if (isset($index['pct'])) {
                $desc .= ' (' . nepse_format_signed($index['pct']) . '%)';
            }
        }
        $desc .= '।';
        return feature_build_og_meta($title, $desc, nepse_page_url($pageUrl));
    }
}

if (!function_exists('nepse_render_share_bar')) {
    function nepse_render_share_bar(array $share) {
        require_once dirname(__DIR__) . '/feature_share.php';
        feature_render_share_bar($share, array(
            'id' => 'halchal-nepse-share',
            'aria_label' => 'NEPSE शेयर गर्नुहोस्',
            'subtitle' => 'आजको NEPSE सूचकांक र शीर्ष शेयर अरूसँग पठाउनुहोस्',
            'data_attr' => 'nepse-share',
        ));
    }
}
