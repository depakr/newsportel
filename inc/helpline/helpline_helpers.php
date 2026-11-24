<?php
/**
 * Emergency helplines — curated Nepal hotlines (seed JSON sync).
 */

if (!function_exists('helpline_data_file')) {
    function helpline_data_file() {
        return defined('APP_ROOT') ? APP_ROOT . '/data/nepal-emergency-helplines.json' : dirname(__DIR__, 2) . '/data/nepal-emergency-helplines.json';
    }
}

if (!function_exists('helpline_cache_file')) {
    function helpline_cache_file() {
        $dir = defined('APP_ROOT') ? APP_ROOT . '/cache' : dirname(__DIR__, 2) . '/cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir . '/emergency_helplines.json';
    }
}

if (!function_exists('helpline_load_seed')) {
    function helpline_load_seed() {
        $file = helpline_data_file();
        if (!is_file($file)) {
            return array();
        }
        $data = json_decode((string) file_get_contents($file), true);
        return is_array($data) ? $data : array();
    }
}

if (!function_exists('helpline_count_numbers')) {
    function helpline_count_numbers(array $data) {
        $n = 0;
        if (empty($data['categories']) || !is_array($data['categories'])) {
            return 0;
        }
        foreach ($data['categories'] as $cat) {
            if (!empty($cat['items']) && is_array($cat['items'])) {
                $n += count($cat['items']);
            }
        }
        return $n;
    }
}

if (!function_exists('helpline_build_snapshot')) {
    function helpline_build_snapshot(array $seed = array()) {
        if (empty($seed)) {
            $seed = helpline_load_seed();
        }
        return array(
            'categories' => isset($seed['categories']) && is_array($seed['categories']) ? $seed['categories'] : array(),
            'tips_np' => isset($seed['tips_np']) && is_array($seed['tips_np']) ? $seed['tips_np'] : array(),
            'source_np' => isset($seed['source_np']) ? (string) $seed['source_np'] : 'नेपाल सरकार',
            'source_url' => 'https://nepalpolice.gov.np/stations/emergency-contacts/',
        );
    }
}

if (!function_exists('helpline_read_cache')) {
    function helpline_read_cache() {
        $file = helpline_cache_file();
        if (!is_file($file)) {
            return null;
        }
        $data = json_decode((string) file_get_contents($file), true);
        return is_array($data) ? $data : null;
    }
}

if (!function_exists('helpline_write_cache')) {
    function helpline_write_cache(array $payload) {
        $tz = new DateTimeZone('Asia/Kathmandu');
        $payload['synced_at'] = (new DateTime('now', $tz))->format('Y-m-d H:i:s');
        file_put_contents(helpline_cache_file(), json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        return $payload;
    }
}

if (!function_exists('helpline_sync_snapshot')) {
    function helpline_sync_snapshot() {
        $seed = helpline_load_seed();
        if (empty($seed['categories'])) {
            return array('ok' => false, 'message' => 'Helpline seed data missing', 'data' => null);
        }
        $snapshot = helpline_build_snapshot($seed);
        $data = helpline_write_cache($snapshot);
        $count = helpline_count_numbers($data);
        return array(
            'ok' => true,
            'message' => 'Helplines synced. ' . $count . ' numbers in ' . count($data['categories']) . ' categories',
            'data' => $data,
        );
    }
}

if (!function_exists('helpline_format_dial')) {
    function helpline_format_dial($number) {
        $number = preg_replace('/[^0-9+]/', '', (string) $number);
        return $number !== '' ? $number : '';
    }
}

if (!function_exists('helpline_page_url')) {
    function helpline_page_url($pageUrl) {
        return rtrim((string) $pageUrl, '/');
    }
}

if (!function_exists('helpline_build_share_title')) {
    function helpline_build_share_title(array $data) {
        $count = helpline_count_numbers($data);
        return 'आपतकालीन हेल्पलाइन — नेपाल (' . $count . ' नम्बर)';
    }
}

if (!function_exists('helpline_build_share_message')) {
    function helpline_build_share_message(array $data, $pageUrl, array $settings = array()) {
        require_once dirname(__DIR__) . '/feature_share.php';
        $lines = array();
        $lines[] = '🆘 नेपाल आपतकालीन हेल्पलाइन';
        $lines[] = '';
        $lines[] = '१०० प्रहरी | १०१ दमकल | १०२ एम्बुलेन्स | १०३ ट्राफिक';
        $lines[] = '१११४ सशस्त्र प्रहरी | ११४४ पर्यटक प्रहरी | ११४५ महिला हटलाइन';
        $lines[] = '१११४४ विपद् उद्धार | १०९८ बाल हटलाइन';
        $lines[] = '';
        if (!empty($data['categories']) && is_array($data['categories'])) {
            foreach ($data['categories'] as $cat) {
                if (empty($cat['items']) || !is_array($cat['items'])) {
                    continue;
                }
                $icon = isset($cat['icon']) ? $cat['icon'] . ' ' : '';
                $lines[] = $icon . (isset($cat['name_np']) ? $cat['name_np'] : '') . ':';
                $n = 0;
                foreach ($cat['items'] as $item) {
                    if ($n >= 4) {
                        break;
                    }
                    $lines[] = '• ' . $item['name_np'] . ': ' . $item['number'];
                    $n++;
                }
            }
        }
        $lines[] = '';
        $lines[] = 'पूर्ण सूची: ' . helpline_page_url($pageUrl);
        $lines[] = '— ' . feature_share_site_label($settings);
        return implode("\n", $lines);
    }
}

if (!function_exists('helpline_build_share_tweet')) {
    function helpline_build_share_tweet(array $data, $pageUrl) {
        return '🆘 नेपाल आपतकालीन: १०० प्रहरी · १०१ दमकल · १०२ एम्बुलेन्स';
    }
}

if (!function_exists('helpline_get_social_share_data')) {
    function helpline_get_social_share_data(array $data, $pageUrl, array $settings = array()) {
        require_once dirname(__DIR__) . '/feature_share.php';
        $url = helpline_page_url($pageUrl);
        $title = helpline_build_share_title($data);
        $message = helpline_build_share_message($data, $pageUrl, $settings);
        $tweet = helpline_build_share_tweet($data, $pageUrl);
        return feature_get_social_share_data($url, $title, $message, $tweet);
    }
}

if (!function_exists('helpline_build_og_meta')) {
    function helpline_build_og_meta(array $data, $pageUrl, array $settings = array()) {
        require_once dirname(__DIR__) . '/feature_share.php';
        $count = helpline_count_numbers($data);
        $title = helpline_build_share_title($data);
        $desc = 'नेपालका ' . $count . ' आपतकालीन सम्पर्क नम्बर — प्रहरी, दमकल, एम्बुलेन्स, विपद् उद्धार, महिला/बाल हटलाइन। २४/७ नि:शुल्क।';
        return feature_build_og_meta($title, $desc, helpline_page_url($pageUrl));
    }
}

if (!function_exists('helpline_render_share_bar')) {
    function helpline_render_share_bar(array $share) {
        require_once dirname(__DIR__) . '/feature_share.php';
        feature_render_share_bar($share, array(
            'id' => 'halchal-helpline-share',
            'aria_label' => 'हेल्पलाइन शेयर गर्नुहोस्',
            'subtitle' => 'आपतकालीन नम्बर परिवार र साथीहरूसँग पठाउनुहोस्',
            'data_attr' => 'helpline-share',
        ));
    }
}
