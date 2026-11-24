<?php
/**
 * Exam / results notices — NEB channels + curated notices (seed + optional scrape).
 */

if (!defined('EXAM_NEB_NOTICE_URL')) {
    define('EXAM_NEB_NOTICE_URL', 'https://www.neb.gov.np/');
}

if (!function_exists('exam_data_file')) {
    function exam_data_file() {
        return defined('APP_ROOT') ? APP_ROOT . '/data/nepal-exam-results.json' : dirname(__DIR__, 2) . '/data/nepal-exam-results.json';
    }
}

if (!function_exists('exam_cache_file')) {
    function exam_cache_file() {
        $dir = defined('APP_ROOT') ? APP_ROOT . '/cache' : dirname(__DIR__, 2) . '/cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir . '/exam_results.json';
    }
}

if (!function_exists('exam_load_seed')) {
    function exam_load_seed() {
        $file = exam_data_file();
        if (!is_file($file)) {
            return array();
        }
        $data = json_decode((string) file_get_contents($file), true);
        return is_array($data) ? $data : array();
    }
}

if (!function_exists('exam_fetch_html')) {
    function exam_fetch_html($url) {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 25,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => 0,
                CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            ));
            $html = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($html === false || $html === '' || $code >= 400) {
                return array('ok' => false, 'html' => '', 'error' => 'HTTP ' . $code);
            }
            return array('ok' => true, 'html' => $html, 'error' => '');
        }
        $ctx = stream_context_create(array('http' => array('timeout' => 25)));
        $html = @file_get_contents($url, false, $ctx);
        if ($html === false || $html === '') {
            return array('ok' => false, 'html' => '', 'error' => 'Fetch failed');
        }
        return array('ok' => true, 'html' => $html, 'error' => '');
    }
}

if (!function_exists('exam_parse_notices_from_html')) {
    function exam_parse_notices_from_html($html, $sourceNp = 'राष्ट्रिय परीक्षा बोर्ड') {
        $notices = array();
        if (!is_string($html) || $html === '') {
            return $notices;
        }
        $patterns = array(
            '/<a[^>]+href=["\']([^"\']+)["\'][^>]*>([^<]{12,200})<\/a>/iu',
            '/<h[23][^>]*>([^<]{12,200})<\/h[23]>/iu',
        );
        $seen = array();
        foreach ($patterns as $pattern) {
            if (!preg_match_all($pattern, $html, $matches, PREG_SET_ORDER)) {
                continue;
            }
            foreach ($matches as $m) {
                $title = html_entity_decode(strip_tags(isset($m[2]) ? $m[2] : $m[1]), ENT_QUOTES, 'UTF-8');
                $title = preg_replace('/\s+/', ' ', trim($title));
                if ($title === '' || mb_strlen($title) < 12) {
                    continue;
                }
                if (!preg_match('/नतिजा|परीक्षा|SEE|SLC|कक्षा|सूचना|पूरक|ग्रेड|result|exam/i', $title)) {
                    continue;
                }
                $key = mb_strtolower($title);
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $url = isset($m[2]) ? trim($m[1]) : EXAM_NEB_NOTICE_URL;
                if ($url !== '' && strpos($url, 'http') !== 0) {
                    $url = rtrim(EXAM_NEB_NOTICE_URL, '/') . '/' . ltrim($url, '/');
                }
                $examKey = 'see';
                if (preg_match('/कक्षा\s*१२|grade\s*xii|\+२/i', $title)) {
                    $examKey = 'grade12';
                } elseif (preg_match('/कक्षा\s*११|grade\s*xi/i', $title)) {
                    $examKey = 'grade11';
                }
                $notices[] = array(
                    'title_np' => $title,
                    'date' => date('Y-m-d'),
                    'exam_key' => $examKey,
                    'url' => $url !== '' ? $url : EXAM_NEB_NOTICE_URL,
                    'source_np' => $sourceNp,
                    'scraped' => true,
                );
                if (count($notices) >= 8) {
                    break 2;
                }
            }
        }
        return $notices;
    }
}

if (!function_exists('exam_merge_notices')) {
    function exam_merge_notices(array $seedNotices, array $scrapedNotices) {
        $out = array();
        $seen = array();
        foreach (array_merge($scrapedNotices, $seedNotices) as $row) {
            if (!is_array($row) || empty($row['title_np'])) {
                continue;
            }
            $key = mb_strtolower(trim($row['title_np']));
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $out[] = $row;
        }
        usort($out, function ($a, $b) {
            $da = isset($a['date']) ? $a['date'] : '';
            $db = isset($b['date']) ? $b['date'] : '';
            return strcmp($db, $da);
        });
        return array_slice($out, 0, 20);
    }
}

if (!function_exists('exam_build_snapshot')) {
    function exam_build_snapshot(array $seed = array()) {
        if (empty($seed)) {
            $seed = exam_load_seed();
        }
        return array(
            'exams' => isset($seed['exams']) && is_array($seed['exams']) ? $seed['exams'] : array(),
            'websites' => isset($seed['websites']) && is_array($seed['websites']) ? $seed['websites'] : array(),
            'sms' => isset($seed['sms']) && is_array($seed['sms']) ? $seed['sms'] : array(),
            'ivr' => isset($seed['ivr']) && is_array($seed['ivr']) ? $seed['ivr'] : array(),
            'notices' => isset($seed['notices']) && is_array($seed['notices']) ? $seed['notices'] : array(),
            'tips_np' => isset($seed['tips_np']) && is_array($seed['tips_np']) ? $seed['tips_np'] : array(),
            'source_url' => EXAM_NEB_NOTICE_URL,
        );
    }
}

if (!function_exists('exam_read_cache')) {
    function exam_read_cache() {
        $file = exam_cache_file();
        if (!is_file($file)) {
            return null;
        }
        $data = json_decode((string) file_get_contents($file), true);
        return is_array($data) ? $data : null;
    }
}

if (!function_exists('exam_write_cache')) {
    function exam_write_cache(array $payload) {
        $tz = new DateTimeZone('Asia/Kathmandu');
        $payload['synced_at'] = (new DateTime('now', $tz))->format('Y-m-d H:i:s');
        if (empty($payload['source_url'])) {
            $payload['source_url'] = EXAM_NEB_NOTICE_URL;
        }
        file_put_contents(exam_cache_file(), json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        return $payload;
    }
}

if (!function_exists('exam_sync_snapshot')) {
    function exam_sync_snapshot() {
        $seed = exam_load_seed();
        $snapshot = exam_build_snapshot($seed);
        $scraped = array();
        $scrapeMsg = '';
        $urls = array(
            EXAM_NEB_NOTICE_URL,
            'https://see.ntc.net.np/',
        );
        foreach ($urls as $url) {
            $fetch = exam_fetch_html($url);
            if (!empty($fetch['ok'])) {
                $found = exam_parse_notices_from_html($fetch['html']);
                if (!empty($found)) {
                    $scraped = array_merge($scraped, $found);
                }
            } else {
                $scrapeMsg = $fetch['error'];
            }
        }
        $snapshot['notices'] = exam_merge_notices($snapshot['notices'], $scraped);
        $data = exam_write_cache($snapshot);
        $msg = count($snapshot['notices']) . ' notices, ' . count($snapshot['exams']) . ' exams';
        if ($scrapeMsg !== '' && empty($scraped)) {
            $msg .= ' (seed; scrape: ' . $scrapeMsg . ')';
        } elseif (!empty($scraped)) {
            $msg .= ' (' . count($scraped) . ' from web)';
        }
        return array('ok' => true, 'message' => 'Exam data synced. ' . $msg, 'data' => $data);
    }
}

if (!function_exists('exam_get_exam')) {
    function exam_get_exam(array $data, $key) {
        if (empty($data['exams']) || !is_array($data['exams'])) {
            return null;
        }
        foreach ($data['exams'] as $exam) {
            if (isset($exam['key']) && $exam['key'] === $key) {
                return $exam;
            }
        }
        return null;
    }
}

if (!function_exists('exam_filter_by_exam')) {
    function exam_filter_by_exam(array $rows, $examKey) {
        if ($examKey === '' || $examKey === 'all') {
            return $rows;
        }
        $out = array();
        foreach ($rows as $row) {
            if (!isset($row['exam_key']) || $row['exam_key'] === $examKey || $row['exam_key'] === 'all') {
                $out[] = $row;
            }
        }
        return $out;
    }
}

if (!function_exists('exam_format_date_display')) {
    function exam_format_date_display($date) {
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

if (!function_exists('exam_page_url')) {
    function exam_page_url($pageUrl, $examKey = '') {
        $base = rtrim((string) $pageUrl, '/');
        if ($examKey !== '' && $examKey !== 'all') {
            return $base . '?exam=' . rawurlencode($examKey);
        }
        return $base;
    }
}

if (!function_exists('exam_build_share_title')) {
    function exam_build_share_title(array $data, $examKey = '') {
        $title = 'परीक्षा नतिजा र सूचना';
        if ($examKey !== '' && ($exam = exam_get_exam($data, $examKey))) {
            $title = $exam['name_np'] . ' — नतिजा जाँच';
        }
        return $title;
    }
}

if (!function_exists('exam_build_share_message')) {
    function exam_build_share_message(array $data, $pageUrl, array $settings = array(), $examKey = '') {
        require_once dirname(__DIR__) . '/feature_share.php';
        $lines = array();
        $lines[] = '📋 नेपाल परीक्षा नतिजा र सूचना';
        $lines[] = '';
        $notices = isset($data['notices']) && is_array($data['notices']) ? $data['notices'] : array();
        if ($examKey !== '') {
            $notices = exam_filter_by_exam($notices, $examKey);
        }
        if (!empty($notices)) {
            $lines[] = 'ताजा सूचना:';
            $n = 0;
            foreach ($notices as $row) {
                if ($n >= 3) {
                    break;
                }
                $lines[] = '• ' . $row['title_np'];
                $n++;
            }
            $lines[] = '';
        }
        $sms = isset($data['sms']) && is_array($data['sms']) ? exam_filter_by_exam($data['sms'], $examKey !== '' ? $examKey : 'see') : array();
        if (!empty($sms)) {
            $lines[] = 'SMS: ' . $sms[0]['format_np'] . ' → ' . $sms[0]['number'];
            $lines[] = '';
        }
        $lines[] = 'विवरण: ' . exam_page_url($pageUrl, $examKey);
        $lines[] = '— ' . feature_share_site_label($settings);
        return implode("\n", $lines);
    }
}

if (!function_exists('exam_build_share_tweet')) {
    function exam_build_share_tweet(array $data, $pageUrl, $examKey = '') {
        $text = '📋 परीक्षा नतिजा — नेपाल';
        if ($examKey !== '' && ($exam = exam_get_exam($data, $examKey))) {
            $text = '📋 ' . $exam['name_np'] . ' नतिजा';
        }
        $url = exam_page_url($pageUrl, $examKey);
        $max = 240 - mb_strlen($url);
        if (mb_strlen($text) > $max) {
            $text = mb_substr($text, 0, max(20, $max - 1)) . '…';
        }
        return trim($text);
    }
}

if (!function_exists('exam_get_social_share_data')) {
    function exam_get_social_share_data(array $data, $pageUrl, array $settings = array(), $examKey = '') {
        require_once dirname(__DIR__) . '/feature_share.php';
        $url = exam_page_url($pageUrl, $examKey);
        $title = exam_build_share_title($data, $examKey);
        $message = exam_build_share_message($data, $pageUrl, $settings, $examKey);
        $tweet = exam_build_share_tweet($data, $pageUrl, $examKey);
        return feature_get_social_share_data($url, $title, $message, $tweet);
    }
}

if (!function_exists('exam_build_og_meta')) {
    function exam_build_og_meta(array $data, $pageUrl, array $settings = array(), $examKey = '') {
        require_once dirname(__DIR__) . '/feature_share.php';
        $title = exam_build_share_title($data, $examKey);
        $notices = isset($data['notices']) ? count($data['notices']) : 0;
        $desc = 'SEE, कक्षा ११/१२ र अन्य परीक्षाको नतिजा जाँच — आधिकारिक वेबसाइट, SMS, IVR र ' . $notices . ' सूचना।';
        if ($examKey !== '' && ($exam = exam_get_exam($data, $examKey))) {
            $desc = $exam['name_np'] . ' नतिजा कसरी हेर्ने — वेबसाइट, SMS र आधिकारिक सूचना।';
        }
        return feature_build_og_meta($title, $desc, exam_page_url($pageUrl, $examKey));
    }
}

if (!function_exists('exam_render_share_bar')) {
    function exam_render_share_bar(array $share) {
        require_once dirname(__DIR__) . '/feature_share.php';
        feature_render_share_bar($share, array(
            'id' => 'halchal-exam-share',
            'aria_label' => 'परीक्षा नतिजा शेयर गर्नुहोस्',
            'subtitle' => 'नतिजा जाँच विधि र सूचना अरूसँग पठाउनुहोस्',
            'data_attr' => 'exam-share',
        ));
    }
}
