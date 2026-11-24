<?php
/**
 * Nepali calendar + holidays helpers.
 */

if (!function_exists('patro_data_file')) {
    function patro_data_file() {
        return defined('APP_ROOT') ? APP_ROOT . '/data/nepal-holidays.json' : dirname(__DIR__, 2) . '/data/nepal-holidays.json';
    }
}

if (!function_exists('patro_cache_file')) {
    function patro_cache_file() {
        $dir = defined('APP_ROOT') ? APP_ROOT . '/cache' : dirname(__DIR__, 2) . '/cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir . '/patro_calendar.json';
    }
}

if (!function_exists('patro_load_holidays_seed')) {
    function patro_load_holidays_seed() {
        $file = patro_data_file();
        if (!is_file($file)) {
            return array();
        }
        $rows = json_decode((string) file_get_contents($file), true);
        return is_array($rows) ? $rows : array();
    }
}

if (!function_exists('patro_bs_to_ad')) {
    function patro_bs_to_ad($bsY, $bsM, $bsD) {
        global $cal;
        if (!isset($cal) || !is_object($cal)) {
            $cal = new Nepali_Calendar();
        }
        $eng = $cal->nep_to_eng((int) $bsY, (int) $bsM, (int) $bsD);
        if (!is_array($eng) || empty($eng['year'])) {
            return '';
        }
        return sprintf('%04d-%02d-%02d', (int) $eng['year'], (int) $eng['month'], (int) $eng['date']);
    }
}

if (!function_exists('patro_ad_to_bs_array')) {
    function patro_ad_to_bs_array($adDate) {
        global $cal;
        if (!isset($cal) || !is_object($cal)) {
            $cal = new Nepali_Calendar();
        }
        $parts = explode('-', $adDate);
        if (count($parts) !== 3) {
            return null;
        }
        $nep = $cal->eng_to_nep((int) $parts[0], (int) $parts[1], (int) $parts[2]);
        return is_array($nep) ? $nep : null;
    }
}

if (!function_exists('patro_normalize_holiday')) {
    function patro_normalize_holiday(array $row) {
        $bs = isset($row['bs']) ? trim((string) $row['bs']) : '';
        $title = isset($row['title_np']) ? trim((string) $row['title_np']) : '';
        if ($bs === '' || $title === '') {
            return null;
        }
        $parts = explode('-', $bs);
        if (count($parts) !== 3) {
            return null;
        }
        $ad = patro_bs_to_ad((int) $parts[0], (int) $parts[1], (int) $parts[2]);
        return array(
            'bs' => $bs,
            'ad' => $ad,
            'title_np' => $title,
            'type' => isset($row['type']) ? (string) $row['type'] : 'public',
        );
    }
}

if (!function_exists('patro_read_cache')) {
    function patro_read_cache() {
        $file = patro_cache_file();
        if (!is_file($file)) {
            return null;
        }
        $data = json_decode((string) file_get_contents($file), true);
        return is_array($data) ? $data : null;
    }
}

if (!function_exists('patro_write_cache')) {
    function patro_write_cache(array $payload) {
        $payload['synced_at'] = date('Y-m-d H:i:s');
        file_put_contents(patro_cache_file(), json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        return $payload;
    }
}

if (!function_exists('patro_build_snapshot')) {
    function patro_build_snapshot() {
        $tz = new DateTimeZone('Asia/Kathmandu');
        $todayAd = (new DateTime('now', $tz))->format('Y-m-d');
        $todayBs = patro_ad_to_bs_array($todayAd);
        $holidays = array();
        foreach (patro_load_holidays_seed() as $row) {
            if (!is_array($row)) {
                continue;
            }
            $h = patro_normalize_holiday($row);
            if ($h) {
                $holidays[] = $h;
            }
        }
        usort($holidays, function ($a, $b) {
            return strcmp($a['ad'], $b['ad']);
        });
        $upcoming = array();
        foreach ($holidays as $h) {
            if ($h['ad'] !== '' && $h['ad'] >= $todayAd) {
                $upcoming[] = $h;
            }
            if (count($upcoming) >= 8) {
                break;
            }
        }
        $monthDays = array();
        if (is_array($todayBs)) {
            $y = (int) $todayBs['year'];
            $m = (int) $todayBs['month'];
            global $cal;
            if (!isset($cal) || !is_object($cal)) {
                $cal = new Nepali_Calendar();
            }
            $daysInMonth = 32;
            if (method_exists($cal, 'get_total_days_of_month')) {
                $daysInMonth = (int) $cal->get_total_days_of_month($y, $m);
            }
            for ($d = 1; $d <= min($daysInMonth, 32); $d++) {
                $ad = patro_bs_to_ad($y, $m, $d);
                if ($ad === '') {
                    continue;
                }
                $monthDays[] = array('bs_day' => $d, 'ad' => $ad);
            }
        }
        return array(
            'today_ad' => $todayAd,
            'today_bs' => $todayBs,
            'holidays' => $holidays,
            'upcoming' => $upcoming,
            'month_days' => $monthDays,
        );
    }
}

if (!function_exists('patro_sync_calendar')) {
    function patro_sync_calendar() {
        $payload = patro_build_snapshot();
        $data = patro_write_cache($payload);
        $count = count($payload['holidays']);
        return array('ok' => true, 'message' => 'Calendar synced. Holidays: ' . $count, 'data' => $data);
    }
}

if (!function_exists('patro_format_bs')) {
    function patro_format_bs(array $bs) {
        if (empty($bs['year'])) {
            return '';
        }
        $month = isset($bs['nmonth']) ? $bs['nmonth'] : '';
        $day = isset($bs['date']) ? $bs['date'] : '';
        return $bs['year'] . ' ' . $month . ' ' . $day;
    }
}

if (!function_exists('patro_format_bs_short')) {
    function patro_format_bs_short($bsDate) {
        $bsDate = trim((string) $bsDate);
        if ($bsDate === '') {
            return '';
        }
        $parts = explode('-', str_replace('.', '-', $bsDate));
        if (count($parts) !== 3) {
            return $bsDate;
        }
        global $cal;
        if (!isset($cal) || !is_object($cal)) {
            $cal = new Nepali_Calendar();
        }
        $monthNames = array(
            1 => 'बैशाख', 2 => 'जेठ', 3 => 'असार', 4 => 'श्रावण', 5 => 'भदौ',
            6 => 'आश्विन', 7 => 'कार्तिक', 8 => 'मंसिर', 9 => 'पुष', 10 => 'माघ',
            11 => 'फाल्गुन', 12 => 'चैत्र',
        );
        $m = (int) $parts[1];
        $month = isset($monthNames[$m]) ? $monthNames[$m] : (string) $m;
        return (int) $parts[2] . ' ' . $month;
    }
}

if (!function_exists('patro_format_ad_display')) {
    function patro_format_ad_display($adDate) {
        $adDate = trim((string) $adDate);
        if ($adDate === '') {
            return '';
        }
        try {
            $dt = new DateTime($adDate, new DateTimeZone('Asia/Kathmandu'));
            return $dt->format('j M Y');
        } catch (Exception $e) {
            return $adDate;
        }
    }
}

if (!function_exists('patro_type_label_np')) {
    function patro_type_label_np($type) {
        $map = array(
            'public' => 'सार्वजनिक बिदा',
            'festival' => 'पर्व / चाड',
            'optional' => 'वैकल्पिक बिदा',
        );
        $type = strtolower(trim((string) $type));
        return isset($map[$type]) ? $map[$type] : 'बिदा';
    }
}

if (!function_exists('patro_days_until')) {
    function patro_days_until($adDate, $todayAd) {
        if ($adDate === '' || $todayAd === '') {
            return null;
        }
        try {
            $tz = new DateTimeZone('Asia/Kathmandu');
            $target = new DateTime($adDate, $tz);
            $today = new DateTime($todayAd, $tz);
            $today->setTime(0, 0, 0);
            $target->setTime(0, 0, 0);
            $diff = (int) $today->diff($target)->format('%r%a');
            return $diff;
        } catch (Exception $e) {
            return null;
        }
    }
}

if (!function_exists('patro_days_until_label')) {
    function patro_days_until_label($days) {
        if ($days === null) {
            return '';
        }
        if ($days === 0) {
            return 'आज';
        }
        if ($days === 1) {
            return 'भोलि';
        }
        if ($days > 1) {
            return $days . ' दिनमा';
        }
        return abs($days) . ' दिन अघि';
    }
}

if (!function_exists('patro_month_holiday_map')) {
    function patro_month_holiday_map(array $holidays, $bsYear, $bsMonth) {
        $map = array();
        foreach ($holidays as $h) {
            if (empty($h['bs'])) {
                continue;
            }
            $parts = explode('-', str_replace('.', '-', $h['bs']));
            if (count($parts) !== 3) {
                continue;
            }
            if ((int) $parts[0] === (int) $bsYear && (int) $parts[1] === (int) $bsMonth) {
                $day = (int) $parts[2];
                if (!isset($map[$day])) {
                    $map[$day] = array();
                }
                $map[$day][] = $h;
            }
        }
        return $map;
    }
}

if (!function_exists('patro_page_url')) {
    function patro_page_url($pageUrl) {
        return rtrim((string) $pageUrl, '/');
    }
}

if (!function_exists('patro_build_share_title')) {
    function patro_build_share_title(array $data) {
        $todayBs = isset($data['today_bs']) && is_array($data['today_bs']) ? $data['today_bs'] : array();
        $title = 'नेपाली पात्रो';
        $bs = patro_format_bs($todayBs);
        if ($bs !== '') {
            $title .= ' — आज ' . $bs;
        }
        return $title;
    }
}

if (!function_exists('patro_build_share_message')) {
    function patro_build_share_message(array $data, $pageUrl, array $settings = array()) {
        require_once dirname(__DIR__) . '/feature_share.php';
        $todayBs = isset($data['today_bs']) && is_array($data['today_bs']) ? $data['today_bs'] : array();
        $todayAd = isset($data['today_ad']) ? $data['today_ad'] : date('Y-m-d');
        $upcoming = isset($data['upcoming']) && is_array($data['upcoming']) ? $data['upcoming'] : array();
        $lines = array();
        $lines[] = '📅 नेपाली पात्रो';
        $bs = patro_format_bs($todayBs);
        if ($bs !== '') {
            $day = isset($todayBs['day']) ? $todayBs['day'] : '';
            $lines[] = 'आज: ' . $bs . ($day !== '' ? ' (' . $day . ')' : '');
        }
        if ($todayAd !== '') {
            $lines[] = 'ई.सं. ' . patro_format_ad_display($todayAd);
        }
        if (!empty($upcoming)) {
            $lines[] = '';
            $lines[] = 'आगामी बिदा / पर्व:';
            $count = 0;
            foreach ($upcoming as $h) {
                if ($count >= 5) {
                    break;
                }
                $days = patro_days_until(isset($h['ad']) ? $h['ad'] : '', $todayAd);
                $when = patro_days_until_label($days);
                $lines[] = '• ' . $h['title_np'] . ' — ' . patro_format_bs_short($h['bs']) . ($when !== '' ? ' (' . $when . ')' : '');
                $count++;
            }
        }
        $lines[] = '';
        $lines[] = 'पूर्ण पात्रो हेर्नुहोस्:';
        $lines[] = patro_page_url($pageUrl);
        $lines[] = '— ' . feature_share_site_label($settings);
        return implode("\n", $lines);
    }
}

if (!function_exists('patro_build_share_tweet')) {
    function patro_build_share_tweet(array $data, $pageUrl) {
        $todayBs = isset($data['today_bs']) && is_array($data['today_bs']) ? $data['today_bs'] : array();
        $bs = patro_format_bs($todayBs);
        $text = '📅 नेपाली पात्रो';
        if ($bs !== '') {
            $text .= ' — आज ' . $bs;
        }
        $url = patro_page_url($pageUrl);
        $max = 240 - mb_strlen($url);
        if (mb_strlen($text) > $max) {
            $text = mb_substr($text, 0, max(40, $max - 1)) . '…';
        }
        return trim($text);
    }
}

if (!function_exists('patro_get_social_share_data')) {
    function patro_get_social_share_data(array $data, $pageUrl, array $settings = array()) {
        require_once dirname(__DIR__) . '/feature_share.php';
        $url = patro_page_url($pageUrl);
        $title = patro_build_share_title($data);
        $message = patro_build_share_message($data, $pageUrl, $settings);
        $tweet = patro_build_share_tweet($data, $pageUrl);
        return feature_get_social_share_data($url, $title, $message, $tweet);
    }
}

if (!function_exists('patro_build_og_meta')) {
    function patro_build_og_meta(array $data, $pageUrl, array $settings = array()) {
        require_once dirname(__DIR__) . '/feature_share.php';
        $todayBs = isset($data['today_bs']) && is_array($data['today_bs']) ? $data['today_bs'] : array();
        $upcoming = isset($data['upcoming']) && is_array($data['upcoming']) ? $data['upcoming'] : array();
        $title = patro_build_share_title($data);
        $desc = 'नेपाली पात्रो, बिदा र पर्वको सूची';
        $bs = patro_format_bs($todayBs);
        if ($bs !== '') {
            $desc .= ' — आज ' . $bs;
        }
        if (!empty($upcoming[0]['title_np'])) {
            $desc .= '। अर्को: ' . $upcoming[0]['title_np'];
        }
        $desc .= '।';
        return feature_build_og_meta($title, $desc, patro_page_url($pageUrl));
    }
}

if (!function_exists('patro_render_share_bar')) {
    function patro_render_share_bar(array $share) {
        require_once dirname(__DIR__) . '/feature_share.php';
        feature_render_share_bar($share, array(
            'id' => 'halchal-patro-share',
            'aria_label' => 'पात्रो शेयर गर्नुहोस्',
            'subtitle' => 'आजको मिति र आगामी बिदा/पर्व अरूसँग पठाउनुहोस्',
            'data_attr' => 'patro-share',
        ));
    }
}
