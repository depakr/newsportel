<?php
/**
 * Rashifal helpers — auto sync from Hamro Patro (free, no API key).
 */

if (!defined('RF_SOURCE_BASE')) {
    define('RF_SOURCE_BASE', 'https://www.hamropatro.com/rashifal');
}

if (!function_exists('rf_periods')) {
    function rf_periods() {
        return array(
            'daily' => array('label_en' => 'Daily', 'label_np' => 'दैनिक', 'path' => ''),
            'weekly' => array('label_en' => 'Weekly', 'label_np' => 'साप्ताहिक', 'path' => '/weekly'),
            'monthly' => array('label_en' => 'Monthly', 'label_np' => 'मासिक', 'path' => '/monthly'),
            'yearly' => array('label_en' => 'Yearly', 'label_np' => 'वार्षिक', 'path' => '/yearly'),
        );
    }
}

if (!function_exists('rf_rashi_catalog')) {
    function rf_rashi_catalog() {
        return array(
            array('key' => 'mesh', 'slug' => 'Mesh', 'name_np' => 'मेष', 'icon' => 1, 'icon_file' => 'mesh.svg'),
            array('key' => 'brish', 'slug' => 'Brish', 'name_np' => 'बृष', 'icon' => 2, 'icon_file' => 'brish.svg'),
            array('key' => 'mithun', 'slug' => 'Mithun', 'name_np' => 'मिथुन', 'icon' => 3, 'icon_file' => 'mithun.svg'),
            array('key' => 'karkat', 'slug' => 'Karkat', 'name_np' => 'कर्कट', 'icon' => 4, 'icon_file' => 'karkat.svg'),
            array('key' => 'singha', 'slug' => 'Singha', 'name_np' => 'सिंह', 'icon' => 5, 'icon_file' => 'singha.svg'),
            array('key' => 'kanya', 'slug' => 'Kanya', 'name_np' => 'कन्या', 'icon' => 6, 'icon_file' => 'kanya.svg'),
            array('key' => 'tula', 'slug' => 'Tula', 'name_np' => 'तुला', 'icon' => 7, 'icon_file' => 'tula.svg'),
            array('key' => 'brishick', 'slug' => 'Brischik', 'name_np' => 'बृश्चिक', 'icon' => 8, 'icon_file' => 'brishick.svg'),
            array('key' => 'dhanu', 'slug' => 'Dhanu', 'name_np' => 'धनु', 'icon' => 9, 'icon_file' => 'dhanu.svg'),
            array('key' => 'makar', 'slug' => 'Makar', 'name_np' => 'मकर', 'icon' => 10, 'icon_file' => 'makar.svg'),
            array('key' => 'kumbha', 'slug' => 'Kumbha', 'name_np' => 'कुम्भ', 'icon' => 11, 'icon_file' => 'kumbha.svg'),
            array('key' => 'min', 'slug' => 'Meen', 'name_np' => 'मीन', 'icon' => 12, 'icon_file' => 'min.svg'),
        );
    }
}

if (!function_exists('rf_rashi_icon_url')) {
    function rf_rashi_icon_url($key) {
        foreach (rf_rashi_catalog() as $r) {
            if ($r['key'] === $key && !empty($r['icon_file'])) {
                return rtrim(SITE_URL, '/') . '/assets/images/rashifal/' . rawurlencode($r['icon_file']);
            }
        }
        return '';
    }
}

if (!function_exists('rf_cache_dir')) {
    function rf_cache_dir() {
        $dir = defined('APP_ROOT') ? APP_ROOT . DIRECTORY_SEPARATOR . 'cache' : dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir;
    }
}

if (!function_exists('rf_cache_file')) {
    function rf_cache_file($period) {
        $period = rf_normalize_period($period);
        return rf_cache_dir() . DIRECTORY_SEPARATOR . 'rashifal_' . $period . '.json';
    }
}

if (!function_exists('rf_normalize_period')) {
    function rf_normalize_period($period) {
        $period = strtolower(trim((string) $period));
        $periods = rf_periods();
        return isset($periods[$period]) ? $period : 'daily';
    }
}

if (!function_exists('rf_source_url')) {
    function rf_source_url($period) {
        $period = rf_normalize_period($period);
        $path = rf_periods()[$period]['path'];
        return RF_SOURCE_BASE . $path;
    }
}

if (!function_exists('rf_fetch_remote_html')) {
    function rf_fetch_remote_html($url) {
        $url = trim((string) $url);
        if ($url === '') {
            return array('ok' => false, 'html' => '', 'error' => 'Empty URL');
        }
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 25,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTPHEADER => array(
                    'Accept: text/html,application/xhtml+xml',
                    'Accept-Language: ne-NP,ne;q=0.9,en;q=0.8',
                ),
                CURLOPT_USERAGENT => 'HalchalRashifal/1.0 (+https://hamropatro.com)',
            ));
            $raw = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_close($ch);
            if ($raw === false || $raw === '') {
                return array('ok' => false, 'html' => '', 'error' => $err !== '' ? $err : 'Empty response');
            }
            if ($code >= 400) {
                return array('ok' => false, 'html' => '', 'error' => 'HTTP ' . $code);
            }
            return array('ok' => true, 'html' => $raw, 'error' => '');
        }
        $ctx = stream_context_create(array(
            'http' => array(
                'timeout' => 25,
                'header' => "Accept: text/html\r\nUser-Agent: HalchalRashifal/1.0\r\n",
            ),
        ));
        $raw = @file_get_contents($url, false, $ctx);
        if ($raw === false || $raw === '') {
            return array('ok' => false, 'html' => '', 'error' => 'Fetch failed');
        }
        return array('ok' => true, 'html' => $raw, 'error' => '');
    }
}

if (!function_exists('rf_parse_rashifal_html')) {
    function rf_parse_rashifal_html($html, $period = 'daily') {
        $period = rf_normalize_period($period);
        $html = (string) $html;
        $title = '';
        if (preg_match('/class="articleTitleNew"[^>]*>.*?<a[^>]*>(.*?)<\/a>/su', $html, $m)) {
            $title = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES, 'UTF-8'));
        }
        if ($title === '' && preg_match('/class="articleTitleNew"[^>]*>.*?<span[^>]*>(.*?)<\/span>/su', $html, $m2)) {
            $title = trim(html_entity_decode(strip_tags($m2[1]), ENT_QUOTES, 'UTF-8'));
        }

        $items = array();
        $slugToKey = array();
        foreach (rf_rashi_catalog() as $r) {
            $slugToKey[strtolower($r['slug'])] = $r['key'];
        }

        $patterns = array(
            '/<a\s+href="rashifal\/[^"]*\/([A-Za-z]+)"[^>]*>\s*<div class="item">.*?<h3>([^<]+)<\/h3>.*?<div class="desc">(.*?)<\/div>/su',
            '/<div class="item">\s*<a\s+href="\/rashifal\/[^"]*\/([A-Za-z]+)"[^>]*>\s*<h2>([^<(]+)<\/h2>.*?<div class="desc">(.*?)<\/div>/su',
        );
        foreach ($patterns as $pattern) {
            if (!empty($items)) {
                break;
            }
            if (!preg_match_all($pattern, $html, $matches, PREG_SET_ORDER)) {
                continue;
            }
            foreach ($matches as $match) {
                $slug = strtolower(trim($match[1]));
                $nameNp = trim(html_entity_decode(strip_tags($match[2]), ENT_QUOTES, 'UTF-8'));
                $text = rf_clean_rashifal_text($match[3]);
                if ($text === '') {
                    continue;
                }
                $key = isset($slugToKey[$slug]) ? $slugToKey[$slug] : $slug;
                $items[] = array(
                    'key' => $key,
                    'slug' => $match[1],
                    'name_np' => $nameNp,
                    'text' => $text,
                );
            }
        }

        if (count($items) < 12 && preg_match_all('/<div class="item">\s*<h3>([^<]+)<\/h3>.*?<div class="desc">(.*?)<\/div>/su', $html, $fallback, PREG_SET_ORDER)) {
            $items = array();
            $catalog = rf_rashi_catalog();
            $i = 0;
            foreach ($fallback as $row) {
                if (!isset($catalog[$i])) {
                    break;
                }
                $text = rf_clean_rashifal_text($row[2]);
                if ($text === '') {
                    $i++;
                    continue;
                }
                $cat = $catalog[$i];
                $items[] = array(
                    'key' => $cat['key'],
                    'slug' => $cat['slug'],
                    'name_np' => trim(html_entity_decode(strip_tags($row[1]), ENT_QUOTES, 'UTF-8')),
                    'text' => $text,
                );
                $i++;
            }
        }

        if ($period !== 'daily' && !empty($items)) {
            $items = rf_enrich_items_from_detail_pages($items, $period);
        }

        return array(
            'period' => $period,
            'title' => $title,
            'items' => $items,
            'source_url' => rf_source_url($period),
            'fetched_at' => time(),
        );
    }
}

if (!function_exists('rf_clean_rashifal_text')) {
    function rf_clean_rashifal_text($htmlChunk) {
        $text = html_entity_decode((string) $htmlChunk, ENT_QUOTES, 'UTF-8');
        $text = preg_replace('/<a[^>]*>.*?<\/a>/su', '', $text);
        $text = preg_replace('/<\/p>\s*<p[^>]*>/iu', ' ', $text);
        $text = preg_replace('/<br\s*\/?>/iu', ' ', $text);
        $text = trim(strip_tags($text));
        $text = preg_replace('/\s+/u', ' ', $text);
        return $text;
    }
}

if (!function_exists('rf_rashi_detail_url')) {
    function rf_rashi_detail_url($period, $slug) {
        $slug = trim((string) $slug);
        if ($slug === '') {
            return '';
        }
        return rtrim(rf_source_url($period), '/') . '/' . $slug;
    }
}

if (!function_exists('rf_parse_detail_desc')) {
    function rf_parse_detail_desc($html) {
        $html = (string) $html;
        if (preg_match('/<div class="desc"[^>]*>(.*?)<\/div>/su', $html, $m)) {
            return rf_clean_rashifal_text($m[1]);
        }
        return '';
    }
}

if (!function_exists('rf_enrich_items_from_detail_pages')) {
    /**
     * Weekly / monthly / yearly list pages truncate text — fetch each rashi detail page.
     */
    function rf_enrich_items_from_detail_pages(array $items, $period) {
        $period = rf_normalize_period($period);
        if ($period === 'daily') {
            return $items;
        }
        $out = array();
        foreach ($items as $item) {
            $slug = isset($item['slug']) ? $item['slug'] : '';
            $url = rf_rashi_detail_url($period, $slug);
            $listText = isset($item['text']) ? $item['text'] : '';
            if ($url !== '') {
                $fetch = rf_fetch_remote_html($url);
                if (!empty($fetch['ok'])) {
                    $detailText = rf_parse_detail_desc($fetch['html']);
                    if ($detailText !== '' && mb_strlen($detailText) >= mb_strlen($listText)) {
                        $item['text'] = $detailText;
                    }
                }
            }
            $out[] = $item;
        }
        return $out;
    }
}

if (!function_exists('rf_min_expected_text_len')) {
    function rf_min_expected_text_len($period) {
        switch (rf_normalize_period($period)) {
            case 'yearly':
                return 600;
            case 'monthly':
                return 350;
            case 'weekly':
                return 350;
            default:
                return 80;
        }
    }
}

if (!function_exists('rf_items_need_detail_refresh')) {
    /** List-page cache is truncated for weekly/monthly/yearly — detect and re-sync. */
    function rf_items_need_detail_refresh(array $items, $period) {
        $period = rf_normalize_period($period);
        if ($period === 'daily' || empty($items)) {
            return false;
        }
        $min = rf_min_expected_text_len($period);
        foreach ($items as $item) {
            $text = isset($item['text']) ? trim((string) $item['text']) : '';
            if ($text === '' || mb_strlen($text) < $min) {
                return true;
            }
            if (!preg_match('/[।.!?…]\s*$/u', $text)) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('rf_merge_catalog_items')) {
    function rf_merge_catalog_items(array $items) {
        $byKey = array();
        foreach ($items as $item) {
            if (!empty($item['key'])) {
                $byKey[$item['key']] = $item;
            }
        }
        $out = array();
        foreach (rf_rashi_catalog() as $cat) {
            if (isset($byKey[$cat['key']])) {
                $row = $byKey[$cat['key']];
                $row['icon'] = $cat['icon'];
                $row['icon_url'] = rf_rashi_icon_url($cat['key']);
                if (empty($row['name_np'])) {
                    $row['name_np'] = $cat['name_np'];
                }
                $out[] = $row;
            }
        }
        return $out;
    }
}

if (!function_exists('rf_read_cache')) {
    function rf_read_cache($period) {
        $file = rf_cache_file($period);
        if (!is_file($file)) {
            return null;
        }
        $raw = @file_get_contents($file);
        if ($raw === false || $raw === '') {
            return null;
        }
        $data = @json_decode($raw, true);
        return is_array($data) ? $data : null;
    }
}

if (!function_exists('rf_write_cache')) {
    function rf_write_cache($period, array $data) {
        $file = rf_cache_file($period);
        $data['period'] = rf_normalize_period($period);
        if (!empty($data['items']) && is_array($data['items'])) {
            $data['items'] = rf_merge_catalog_items($data['items']);
        }
        return @file_put_contents($file, json_encode($data, JSON_UNESCAPED_UNICODE), LOCK_EX) !== false;
    }
}

if (!function_exists('rf_sync_rashifal')) {
    function rf_sync_rashifal($period, $force = false) {
        $period = rf_normalize_period($period);
        if (!$force) {
            $cached = rf_read_cache($period);
            if (is_array($cached) && !empty($cached['items']) && count($cached['items']) >= 12) {
                if (rf_items_need_detail_refresh($cached['items'], $period)) {
                    $force = true;
                } else {
                    $age = time() - (int) (isset($cached['fetched_at']) ? $cached['fetched_at'] : 0);
                    $ttl = rf_period_ttl($period);
                    if ($age < $ttl) {
                        return array('ok' => true, 'cached' => true, 'data' => $cached, 'message' => 'Cache still fresh');
                    }
                }
            }
        }
        $fetch = rf_fetch_remote_html(rf_source_url($period));
        if (empty($fetch['ok'])) {
            $cached = rf_read_cache($period);
            if (is_array($cached) && !empty($cached['items'])) {
                return array('ok' => true, 'cached' => true, 'data' => $cached, 'message' => 'Using cached data: ' . $fetch['error']);
            }
            return array('ok' => false, 'cached' => false, 'data' => null, 'message' => $fetch['error']);
        }
        $parsed = rf_parse_rashifal_html($fetch['html'], $period);
        if (empty($parsed['items']) || count($parsed['items']) < 6) {
            $cached = rf_read_cache($period);
            if (is_array($cached) && !empty($cached['items'])) {
                return array('ok' => true, 'cached' => true, 'data' => $cached, 'message' => 'Parse failed; using cache');
            }
            return array('ok' => false, 'cached' => false, 'data' => null, 'message' => 'Could not parse rashifal HTML');
        }
        $parsed['items'] = rf_merge_catalog_items($parsed['items']);
        rf_write_cache($period, $parsed);
        return array('ok' => true, 'cached' => false, 'data' => $parsed, 'message' => 'Synced ' . count($parsed['items']) . ' rashis');
    }
}

if (!function_exists('rf_period_ttl')) {
    function rf_period_ttl($period) {
        $period = rf_normalize_period($period);
        switch ($period) {
            case 'weekly':
                return 6 * 3600;
            case 'monthly':
                return 12 * 3600;
            case 'yearly':
                return 24 * 3600;
            default:
                return 3 * 3600;
        }
    }
}

if (!function_exists('rf_load_rashifal')) {
    function rf_load_rashifal($period = 'daily', $ttl = null) {
        $period = rf_normalize_period($period);
        if ($ttl === null) {
            $ttl = rf_period_ttl($period);
        }
        $ttl = max(0, (int) $ttl);
        $cached = rf_read_cache($period);
        if (is_array($cached) && !empty($cached['items'])) {
            $age = time() - (int) (isset($cached['fetched_at']) ? $cached['fetched_at'] : 0);
            $needsRefresh = rf_items_need_detail_refresh($cached['items'], $period);
            if (!$needsRefresh && ($ttl === 0 || $age < $ttl)) {
                return $cached;
            }
        }
        $sync = rf_sync_rashifal($period, false);
        if (!empty($sync['data']) && is_array($sync['data'])) {
            return $sync['data'];
        }
        return is_array($cached) ? $cached : array(
            'period' => $period,
            'title' => '',
            'items' => array(),
            'source_url' => rf_source_url($period),
            'fetched_at' => 0,
        );
    }
}

if (!function_exists('rf_sync_all_periods')) {
    function rf_sync_all_periods($force = false) {
        $results = array();
        foreach (array_keys(rf_periods()) as $period) {
            $results[$period] = rf_sync_rashifal($period, $force);
        }
        return $results;
    }
}

if (!function_exists('rf_preview_default_limits')) {
    function rf_preview_default_limits() {
        return array(
            'daily' => 220,
            'weekly' => 280,
            'monthly' => 300,
            'yearly' => 320,
        );
    }
}

if (!function_exists('rf_preview_char_limit')) {
    function rf_preview_char_limit($period, $settings = null) {
        $period = rf_normalize_period($period);
        $defaults = rf_preview_default_limits();
        $default = isset($defaults[$period]) ? (int) $defaults[$period] : 220;
        if (!is_array($settings)) {
            return $default;
        }
        $key = 'rashifal_preview_chars_' . $period;
        $val = isset($settings[$key]) ? (int) $settings[$key] : 0;
        return $val > 40 ? $val : $default;
    }
}

if (!function_exists('rf_truncate_preview')) {
    function rf_truncate_preview($text, $limit) {
        $text = trim((string) $text);
        $limit = (int) $limit;
        if ($limit <= 0 || mb_strlen($text) <= $limit) {
            return $text;
        }
        $chunk = mb_substr($text, 0, $limit);
        $lastStop = mb_strrpos($chunk, '।');
        if ($lastStop !== false && $lastStop >= (int) ($limit * 0.5)) {
            return mb_substr($chunk, 0, $lastStop + 1);
        }
        $lastSpace = mb_strrpos($chunk, ' ');
        if ($lastSpace !== false && $lastSpace >= (int) ($limit * 0.6)) {
            $chunk = mb_substr($chunk, 0, $lastSpace);
        }
        return rtrim($chunk, '.,;:- ') . '…';
    }
}

if (!function_exists('rf_format_fetched_line')) {
    function rf_format_fetched_line(array $data) {
        if (empty($data['fetched_at'])) {
            return '';
        }
        $tz = new DateTimeZone('Asia/Kathmandu');
        try {
            $dt = new DateTime('@' . (int) $data['fetched_at']);
            $dt->setTimezone($tz);
        } catch (Exception $e) {
            return '';
        }
        $map = array('0' => '०', '1' => '१', '2' => '२', '3' => '३', '4' => '४', '5' => '५', '6' => '६', '7' => '७', '8' => '८', '9' => '९');
        $line = $dt->format('Y-m-d H:i');
        return strtr($line, $map) . ' (नेपाल समय)';
    }
}

if (!function_exists('rf_setting')) {
    function rf_setting(array $settings, $key, $default = '') {
        return isset($settings[$key]) ? (string) $settings[$key] : $default;
    }
}

if (!function_exists('rf_share_site_label')) {
    function rf_share_site_label(array $settings = array()) {
        $title = rf_setting($settings, 'site_title', '');
        return $title !== '' ? $title : 'Halchal';
    }
}

if (!function_exists('rf_page_url')) {
    function rf_page_url($pageUrl, $period = 'daily') {
        $base = rtrim((string) $pageUrl, '/');
        $period = rf_normalize_period($period);
        return $base . '?tab=' . rawurlencode($period);
    }
}

if (!function_exists('rf_period_label_np')) {
    function rf_period_label_np($period) {
        $period = rf_normalize_period($period);
        $periods = rf_periods();
        return isset($periods[$period]['label_np']) ? $periods[$period]['label_np'] : 'दैनिक';
    }
}

if (!function_exists('rf_rashi_emoji')) {
    function rf_rashi_emoji($key) {
        $map = array(
            'mesh' => '♈', 'brish' => '♉', 'mithun' => '♊', 'karkat' => '♋',
            'singha' => '♌', 'kanya' => '♍', 'tula' => '♎', 'brishick' => '♏',
            'dhanu' => '♐', 'makar' => '♑', 'kumbha' => '♒', 'min' => '♓',
        );
        $key = strtolower(trim((string) $key));
        return isset($map[$key]) ? $map[$key] : '✨';
    }
}

if (!function_exists('rf_share_snippet')) {
    function rf_share_snippet($text, $maxLen = 140) {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $text)));
        if ($text === '') {
            return '';
        }
        if (mb_strlen($text) <= $maxLen) {
            return $text;
        }
        return rtrim(mb_substr($text, 0, max(20, $maxLen - 1))) . '…';
    }
}

if (!function_exists('rf_build_share_title')) {
    function rf_build_share_title(array $rfData, $period = 'daily') {
        $title = isset($rfData['title']) ? trim((string) $rfData['title']) : '';
        if ($title !== '') {
            return $title;
        }
        return rf_period_label_np($period) . ' राशिफल';
    }
}

if (!function_exists('rf_build_share_message')) {
    function rf_build_share_message(array $rfData, $period, $pageUrl, array $settings = array(), $snippetLen = 120) {
        $period = rf_normalize_period($period);
        $items = isset($rfData['items']) && is_array($rfData['items']) ? $rfData['items'] : array();
        $title = rf_build_share_title($rfData, $period);
        $lines = array();
        $lines[] = '🔮 ' . $title;
        $lines[] = '📅 ' . rf_period_label_np($period) . ' राशिफल | Hamro Patro';
        $fetched = rf_format_fetched_line($rfData);
        if ($fetched !== '') {
            $lines[] = '🕐 अद्यावधिक: ' . $fetched;
        }
        $lines[] = '';

        foreach ($items as $item) {
            $name = isset($item['name_np']) ? $item['name_np'] : '';
            $key = isset($item['key']) ? $item['key'] : '';
            $snippet = rf_share_snippet(isset($item['text']) ? $item['text'] : '', $snippetLen);
            if ($name === '' || $snippet === '') {
                continue;
            }
            $lines[] = rf_rashi_emoji($key) . ' ' . $name . ': ' . $snippet;
        }

        $lines[] = '';
        $lines[] = 'पूर्ण राशिफल हेर्नुहोस्:';
        $lines[] = rf_page_url($pageUrl, $period);
        $lines[] = '— ' . rf_share_site_label($settings);

        return implode("\n", $lines);
    }
}

if (!function_exists('rf_build_share_tweet')) {
    function rf_build_share_tweet(array $rfData, $period, $pageUrl) {
        $items = isset($rfData['items']) && is_array($rfData['items']) ? $rfData['items'] : array();
        $title = rf_build_share_title($rfData, $period);
        $bits = array('🔮 ' . $title);
        $count = 0;
        foreach ($items as $item) {
            if ($count >= 3) {
                break;
            }
            $name = isset($item['name_np']) ? $item['name_np'] : '';
            $snippet = rf_share_snippet(isset($item['text']) ? $item['text'] : '', 60);
            if ($name === '' || $snippet === '') {
                continue;
            }
            $bits[] = $name . ': ' . $snippet;
            $count++;
        }
        $text = implode(' | ', $bits);
        $url = rf_page_url($pageUrl, $period);
        $max = 240 - mb_strlen($url);
        if (mb_strlen($text) > $max) {
            $text = mb_substr($text, 0, max(40, $max - 1)) . '…';
        }
        return trim($text);
    }
}

if (!function_exists('rf_get_social_share_data')) {
    function rf_get_social_share_data(array $rfData, $period, $pageUrl, array $settings = array()) {
        $period = rf_normalize_period($period);
        $url = rf_page_url($pageUrl, $period);
        $message = rf_build_share_message($rfData, $period, $pageUrl, $settings);
        $title = rf_build_share_title($rfData, $period);
        $tweet = rf_build_share_tweet($rfData, $period, $pageUrl);
        $urlEnc = rawurlencode($url);
        $tweetEnc = rawurlencode($tweet);
        $msgEnc = rawurlencode($message);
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

if (!function_exists('rf_build_og_meta')) {
    function rf_build_og_meta(array $rfData, $period, $pageUrl) {
        $period = rf_normalize_period($period);
        $url = rf_page_url($pageUrl, $period);
        $title = rf_build_share_title($rfData, $period);
        $items = isset($rfData['items']) && is_array($rfData['items']) ? $rfData['items'] : array();
        $parts = array();
        $count = 0;
        foreach ($items as $item) {
            if ($count >= 4) {
                break;
            }
            $name = isset($item['name_np']) ? $item['name_np'] : '';
            $snippet = rf_share_snippet(isset($item['text']) ? $item['text'] : '', 80);
            if ($name === '' || $snippet === '') {
                continue;
            }
            $parts[] = $name . ' — ' . $snippet;
            $count++;
        }
        $desc = rf_period_label_np($period) . ' राशिफल। नेपाली राशिफल पढ्नुहोस्।';
        if (!empty($parts)) {
            $desc .= ' ' . implode(' • ', $parts);
        }
        return array(
            'title' => $title,
            'description' => $desc,
            'url' => $url,
        );
    }
}

if (!function_exists('rf_facebook_auto_share_enabled')) {
    function rf_facebook_auto_share_enabled(array $settings = array()) {
        return rf_setting($settings, 'rashifal_facebook_auto', '0') === '1';
    }
}

if (!function_exists('rf_facebook_share_period')) {
    function rf_facebook_share_period(array $settings = array()) {
        $period = rf_setting($settings, 'rashifal_facebook_period', 'daily');
        return rf_normalize_period($period);
    }
}

if (!function_exists('rf_render_share_bar')) {
    function rf_render_share_bar(array $share) {
        if (empty($share) || !is_array($share)) {
            return;
        }
        ?>
    <section class="halchal-rf-share" id="halchal-rf-share" aria-label="राशिफल शेयर गर्नुहोस्">
        <div class="halchal-rf-share__top">
            <div class="halchal-rf-share__head">
                <span class="halchal-rf-share__label">शेयर गर्नुहोस्</span>
                <span class="halchal-rf-share__sub">यो राशिफल Facebook, WhatsApp मा पठाउनुहोस्</span>
            </div>
            <div class="halchal-rf-share__btns">
                <a class="halchal-rf-share__btn halchal-rf-share__btn--fb" data-rf-share="facebook" href="<?php echo htmlspecialchars($share['facebook'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" title="फेसबुकमा शेयर">
                    <i class="fa fa-facebook" aria-hidden="true"></i><span>फेसबुक</span>
                </a>
                <a class="halchal-rf-share__btn halchal-rf-share__btn--x" data-rf-share="twitter" href="<?php echo htmlspecialchars($share['twitter'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" title="X मा शेयर">
                    <i class="fa fa-twitter" aria-hidden="true"></i><span>X</span>
                </a>
                <a class="halchal-rf-share__btn halchal-rf-share__btn--wa" data-rf-share="whatsapp" href="<?php echo htmlspecialchars($share['whatsapp'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" title="वाट्सएपमा शेयर">
                    <i class="fa fa-whatsapp" aria-hidden="true"></i><span>वाट्सएप</span>
                </a>
                <button type="button" class="halchal-rf-share__btn halchal-rf-share__btn--copy" data-rf-share="copy" data-rf-copy-url="<?php echo htmlspecialchars($share['url'], ENT_QUOTES, 'UTF-8'); ?>" data-rf-copy-message="<?php echo htmlspecialchars($share['message'], ENT_QUOTES, 'UTF-8'); ?>" title="विवरण कपि">
                    <i class="fa fa-copy" aria-hidden="true"></i><span class="halchal-rf-share__copy-text">विवरण कपि</span>
                </button>
            </div>
        </div>
    </section>
    <script>
    (function () {
        var root = document.getElementById('halchal-rf-share');
        if (!root) return;
        var copyBtn = root.querySelector('[data-rf-share="copy"]');
        if (!copyBtn) return;
        var label = copyBtn.querySelector('.halchal-rf-share__copy-text');
        copyBtn.addEventListener('click', function () {
            var text = copyBtn.getAttribute('data-rf-copy-message') || copyBtn.getAttribute('data-rf-copy-url') || '';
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
    })();
    </script>
        <?php
    }
}
