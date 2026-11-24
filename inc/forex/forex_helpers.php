<?php
/**
 * FOREX helpers — Nepal Rastra Bank official API (free, no key).
 */

if (!defined('FX_API_BASE')) {
    define('FX_API_BASE', 'https://www.nrb.org.np/api/forex/v1/');
}

if (!function_exists('fx_priority_iso')) {
    function fx_priority_iso() {
        return array('INR', 'USD', 'EUR', 'GBP', 'CHF', 'AUD', 'CAD', 'SGD', 'JPY', 'CNY', 'SAR', 'QAR', 'THB', 'AED', 'MYR', 'KRW', 'SEK', 'DKK', 'HKD', 'KWD', 'BHD', 'OMR');
    }
}

if (!function_exists('fx_fetch_json')) {
    function fx_fetch_json($url) {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 25,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTPHEADER => array('Accept: application/json'),
                CURLOPT_USERAGENT => 'HalchalForex/1.0',
            ));
            $raw = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($raw === false || $raw === '' || $code >= 400) {
                return array('ok' => false, 'data' => null, 'error' => 'HTTP ' . $code);
            }
        } else {
            $ctx = stream_context_create(array('http' => array('timeout' => 25, 'header' => "Accept: application/json\r\n")));
            $raw = @file_get_contents($url, false, $ctx);
            if ($raw === false || $raw === '') {
                return array('ok' => false, 'data' => null, 'error' => 'Fetch failed');
            }
        }
        $data = @json_decode($raw, true);
        if (!is_array($data) || !isset($data['status']['code']) || (int) $data['status']['code'] !== 200) {
            return array('ok' => false, 'data' => null, 'error' => 'Invalid API response');
        }
        return array('ok' => true, 'data' => $data, 'error' => '');
    }
}

if (!function_exists('fx_api_rates_url')) {
    function fx_api_rates_url($from, $to, $page = 1, $perPage = 30) {
        $q = http_build_query(array(
            'from' => $from,
            'to' => $to,
            'page' => max(1, (int) $page),
            'per_page' => max(1, min(100, (int) $perPage)),
        ));
        return FX_API_BASE . 'rates?' . $q;
    }
}

if (!function_exists('fx_normalize_rate_row')) {
    function fx_normalize_rate_row(array $rate) {
        if (empty($rate['currency']) || !is_array($rate['currency'])) {
            return null;
        }
        $cur = $rate['currency'];
        $iso = strtoupper(trim((string) (isset($cur['iso3']) ? $cur['iso3'] : '')));
        if ($iso === '') {
            return null;
        }
        $buy = isset($rate['buy']) ? (float) $rate['buy'] : 0;
        $sell = isset($rate['sell']) ? (float) $rate['sell'] : 0;
        if ($buy <= 0 && $sell <= 0) {
            return null;
        }
        return array(
            'iso3' => $iso,
            'name' => trim((string) (isset($cur['name']) ? $cur['name'] : $iso)),
            'unit' => max(1, (int) (isset($cur['unit']) ? $cur['unit'] : 1)),
            'buy' => $buy,
            'sell' => $sell,
        );
    }
}

if (!function_exists('fx_sort_rates')) {
    function fx_sort_rates(array $rates) {
        $prio = array_flip(fx_priority_iso());
        usort($rates, function ($a, $b) use ($prio) {
            $pa = isset($prio[$a['iso3']]) ? $prio[$a['iso3']] : 999;
            $pb = isset($prio[$b['iso3']]) ? $prio[$b['iso3']] : 999;
            if ($pa !== $pb) {
                return $pa <=> $pb;
            }
            return strcmp($a['name'], $b['name']);
        });
        return $rates;
    }
}

if (!function_exists('fx_format_currency_label')) {
    function fx_format_currency_label(array $row) {
        $name = isset($row['name']) ? $row['name'] : $row['iso3'];
        $unit = isset($row['unit']) ? (int) $row['unit'] : 1;
        if ($unit > 1) {
            return $name . ' (' . $unit . ')';
        }
        return $name;
    }
}

if (!function_exists('fx_format_rate')) {
    function fx_format_rate($amount) {
        return number_format((float) $amount, 2);
    }
}

if (!function_exists('fx_currency_country_code')) {
    function fx_currency_country_code($iso3) {
        $map = array(
            'INR' => 'IN', 'USD' => 'US', 'EUR' => 'EU', 'GBP' => 'GB', 'CHF' => 'CH',
            'AUD' => 'AU', 'CAD' => 'CA', 'SGD' => 'SG', 'JPY' => 'JP', 'CNY' => 'CN',
            'SAR' => 'SA', 'QAR' => 'QA', 'THB' => 'TH', 'AED' => 'AE', 'MYR' => 'MY',
            'KRW' => 'KR', 'SEK' => 'SE', 'DKK' => 'DK', 'HKD' => 'HK', 'KWD' => 'KW',
            'BHD' => 'BH', 'OMR' => 'OM',
        );
        $iso3 = strtoupper(trim((string) $iso3));
        return isset($map[$iso3]) ? $map[$iso3] : '';
    }
}

if (!function_exists('fx_flag_emoji')) {
    function fx_flag_emoji($iso3) {
        $country = fx_currency_country_code($iso3);
        if ($country === '' || strlen($country) !== 2) {
            return '';
        }
        $chars = str_split(strtoupper($country));
        $out = '';
        foreach ($chars as $char) {
            $out .= mb_chr(127397 + ord($char), 'UTF-8');
        }
        return $out;
    }
}

if (!function_exists('fx_rate_trend')) {
    function fx_rate_trend($current, $previous) {
        $current = (float) $current;
        $previous = (float) $previous;
        if ($previous <= 0) {
            return 'flat';
        }
        $diff = $current - $previous;
        if (abs($diff) < 0.005) {
            return 'flat';
        }
        return $diff > 0 ? 'up' : 'down';
    }
}

if (!function_exists('fx_chart_latest')) {
    function fx_chart_latest(array $series) {
        $series = array_values(array_filter($series, function ($p) {
            return is_array($p) && isset($p['value']) && (float) $p['value'] > 0;
        }));
        if (empty($series)) {
            return null;
        }
        return $series[count($series) - 1];
    }
}

if (!function_exists('fx_chart_change_pct')) {
    function fx_chart_change_pct(array $series) {
        $series = array_values(array_filter($series, function ($p) {
            return is_array($p) && isset($p['value']) && (float) $p['value'] > 0;
        }));
        if (count($series) < 2) {
            return null;
        }
        $first = (float) $series[0]['value'];
        $last = (float) $series[count($series) - 1]['value'];
        if ($first <= 0) {
            return null;
        }
        return (($last - $first) / $first) * 100;
    }
}

if (!function_exists('fx_parse_api_payloads')) {
    function fx_parse_api_payloads(array $payloads) {
        $days = array();
        foreach ($payloads as $block) {
            if (!is_array($block) || empty($block['date']) || empty($block['rates']) || !is_array($block['rates'])) {
                continue;
            }
            $date = trim((string) $block['date']);
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                continue;
            }
            $rates = array();
            foreach ($block['rates'] as $rate) {
                $n = fx_normalize_rate_row($rate);
                if ($n) {
                    $rates[] = $n;
                }
            }
            if (!empty($rates)) {
                $days[$date] = array(
                    'rate_date' => $date,
                    'published_on' => isset($block['published_on']) ? $block['published_on'] : '',
                    'rates' => fx_sort_rates($rates),
                );
            }
        }
        krsort($days);
        return $days;
    }
}

if (!function_exists('fx_cache_file')) {
    function fx_cache_file() {
        $dir = defined('APP_ROOT') ? APP_ROOT . DIRECTORY_SEPARATOR . 'cache' : dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir . DIRECTORY_SEPARATOR . 'forex_latest.json';
    }
}

if (!function_exists('fx_read_cache')) {
    function fx_read_cache() {
        $file = fx_cache_file();
        if (!is_file($file)) {
            return null;
        }
        $data = @json_decode(@file_get_contents($file), true);
        return is_array($data) ? $data : null;
    }
}

if (!function_exists('fx_write_cache')) {
    function fx_write_cache(array $data) {
        return @file_put_contents(fx_cache_file(), json_encode($data, JSON_UNESCAPED_UNICODE), LOCK_EX) !== false;
    }
}

if (!function_exists('fx_fetch_range')) {
    function fx_fetch_range($from, $to) {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            return array('ok' => false, 'days' => array(), 'error' => 'Invalid date');
        }
        if ($from > $to) {
            $tmp = $from;
            $from = $to;
            $to = $tmp;
        }
        $url = fx_api_rates_url($from, $to, 1, 45);
        $res = fx_fetch_json($url);
        if (empty($res['ok'])) {
            return array('ok' => false, 'days' => array(), 'error' => $res['error']);
        }
        $payload = isset($res['data']['data']['payload']) && is_array($res['data']['data']['payload'])
            ? $res['data']['data']['payload'] : array();
        $days = fx_parse_api_payloads($payload);
        if (empty($days)) {
            return array('ok' => false, 'days' => array(), 'error' => 'No rates in range');
        }
        return array('ok' => true, 'days' => $days, 'error' => '');
    }
}

if (!function_exists('fx_setting')) {
    function fx_setting(array $settings, $key, $default = '') {
        return isset($settings[$key]) ? (string) $settings[$key] : $default;
    }
}

if (!function_exists('fx_share_site_label')) {
    function fx_share_site_label(array $settings = array()) {
        $title = fx_setting($settings, 'site_title', '');
        return $title !== '' ? $title : 'Halchal';
    }
}

if (!function_exists('fx_page_url')) {
    function fx_page_url($pageUrl, $date = '') {
        $base = rtrim((string) $pageUrl, '/');
        if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return $base . '?date=' . rawurlencode($date);
        }
        return $base;
    }
}

if (!function_exists('fx_app_obj')) {
    function fx_app_obj() {
        return isset($GLOBALS['obj']) ? $GLOBALS['obj'] : null;
    }
}

if (!function_exists('fx_nepali_digits')) {
    function fx_nepali_digits($value, $obj = null) {
        if ($obj === null) {
            $obj = fx_app_obj();
        }
        if ($obj && method_exists($obj, 'prepare_Eng_to_Nep')) {
            return $obj->prepare_Eng_to_Nep($value);
        }
        return (string) $value;
    }
}

if (!function_exists('fx_currency_names_np')) {
    function fx_currency_names_np() {
        return array(
            'INR' => 'भारतीय रुपैयाँ',
            'USD' => 'अमेरिकी डलर',
            'EUR' => 'युरो',
            'GBP' => 'बेलायती पाउण्ड',
            'CHF' => 'स्विस फ्राङ्क',
            'AUD' => 'अस्ट्रेलियाली डलर',
            'CAD' => 'क्यानाडाली डलर',
            'SGD' => 'सिंगापुर डलर',
            'JPY' => 'जापानी येन',
            'CNY' => 'चिनियाँ युआन',
            'SAR' => 'साउदी रियाल',
            'QAR' => 'कतारी रियाल',
            'THB' => 'थाई भाट',
            'AED' => 'युएई दिर्हाम',
            'MYR' => 'मलेसियाली रिङ्गित',
            'KRW' => 'दक्षिण कोरियाली वन',
            'SEK' => 'स्विडेनी क्रोना',
            'DKK' => 'डेनिश क्रोन',
            'HKD' => 'हंगकंग डलर',
            'KWD' => 'कुवेती दिनार',
            'BHD' => 'बहराइनी दिनार',
            'OMR' => 'ओमानी रियाल',
        );
    }
}

if (!function_exists('fx_format_currency_label_np')) {
    function fx_format_currency_label_np(array $rate, $obj = null) {
        $iso = isset($rate['iso3']) ? strtoupper($rate['iso3']) : '';
        $map = fx_currency_names_np();
        $name = isset($map[$iso]) ? $map[$iso] : (isset($rate['name']) ? $rate['name'] : $iso);
        $unit = isset($rate['unit']) ? (int) $rate['unit'] : 1;
        if ($unit > 1) {
            return $name . ' (प्रति ' . fx_nepali_digits($unit, $obj) . ')';
        }
        return $name;
    }
}

if (!function_exists('fx_trend_label_np')) {
    function fx_trend_label_np($trend) {
        if ($trend === 'up') {
            return 'बढ्यो ↑';
        }
        if ($trend === 'down') {
            return 'घट्यो ↓';
        }
        return 'स्थिर →';
    }
}

if (!function_exists('fx_format_share_date')) {
    function fx_format_share_date($dateStr, $obj = null) {
        if ($obj === null) {
            $obj = fx_app_obj();
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $dateStr)) {
            $tz = new DateTimeZone('Asia/Kathmandu');
            $dateStr = (new DateTime('now', $tz))->format('Y-m-d');
        }
        if ($obj && method_exists($obj, 'getNepaliDate')) {
            $np = $obj->getNepaliDate($dateStr);
            if (is_array($np) && !empty($np['nmonth'])) {
                $dayNum = fx_nepali_digits($np['date'], $obj);
                $year = method_exists($obj, 'convertNepaliUnicode')
                    ? $obj->convertNepaliUnicode($np['year'])
                    : $np['year'];
                $weekday = isset($np['day']) ? $np['day'] : '';
                return trim($dayNum . ' ' . $np['nmonth'] . ' ' . $year . ($weekday !== '' ? ', ' . $weekday : ''));
            }
        }
        $map = array('आइतबार', 'सोमबार', 'मङ्गलबार', 'बुधबार', 'बिहीबार', 'शुक्रबार', 'शनिबार');
        $months = array(1 => 'जनवरी', 2 => 'फेब्रुअरी', 3 => 'मार्च', 4 => 'अप्रिल', 5 => 'मे', 6 => 'जुन',
            7 => 'जुलाई', 8 => 'अगस्त', 9 => 'सेप्टेम्बर', 10 => 'अक्टोबर', 11 => 'नोभेम्बर', 12 => 'डिसेम्बर');
        $ts = strtotime($dateStr . 'T12:00:00');
        if ($ts === false) {
            return $dateStr;
        }
        $m = (int) date('n', $ts);
        return fx_nepali_digits((int) date('j', $ts), $obj) . ' ' . (isset($months[$m]) ? $months[$m] : '') . ' ' . fx_nepali_digits((int) date('Y', $ts), $obj) . ', ' . $map[(int) date('w', $ts)];
    }
}

if (!function_exists('fx_trend_arrow')) {
    function fx_trend_arrow($trend) {
        if ($trend === 'up') {
            return '↑';
        }
        if ($trend === 'down') {
            return '↓';
        }
        return '→';
    }
}

if (!function_exists('fx_build_share_title')) {
    function fx_build_share_title(array $fxRow, $displayDate = '') {
        $rateDate = isset($fxRow['rate_date']) ? $fxRow['rate_date'] : $displayDate;
        $title = 'विदेशी मुद्रा विनिमय दर';
        if ($rateDate !== '') {
            $title .= ' — ' . fx_format_share_date($rateDate);
        }
        return $title;
    }
}

if (!function_exists('fx_build_share_message')) {
    function fx_build_share_message(array $fxRow, $pageUrl, $displayDate = '', array $settings = array(), array $prevByIso = array(), $maxCurrencies = 8) {
        $rates = isset($fxRow['rates']) && is_array($fxRow['rates']) ? $fxRow['rates'] : array();
        $rateDate = isset($fxRow['rate_date']) ? $fxRow['rate_date'] : $displayDate;
        $urlDate = $displayDate !== '' ? $displayDate : $rateDate;
        $lines = array();
        $lines[] = '💱 विदेशी मुद्रा विनिमय दर';
        $lines[] = '📅 ' . fx_format_share_date($rateDate);
        $lines[] = '🏦 नेपाल राष्ट्र बैंक (NRB) — खुला बजार दर';
        $lines[] = '';

        $shown = 0;
        foreach ($rates as $rate) {
            if ($shown >= $maxCurrencies) {
                break;
            }
            $iso = isset($rate['iso3']) ? $rate['iso3'] : '';
            $flag = fx_flag_emoji($iso);
            $label = fx_format_currency_label_np($rate);
            $buy = fx_format_rate($rate['buy']);
            $sell = fx_format_rate($rate['sell']);
            $prev = ($iso !== '' && isset($prevByIso[$iso])) ? $prevByIso[$iso] : null;
            $buyTrend = $prev ? fx_rate_trend($rate['buy'], $prev['buy']) : 'flat';
            $sellTrend = $prev ? fx_rate_trend($rate['sell'], $prev['sell']) : 'flat';
            $head = trim(($flag !== '' ? $flag . ' ' : '') . $label);
            $lines[] = $head;
            $lines[] = '   खरिद ' . $buy . ' (' . fx_trend_label_np($buyTrend) . ') | बिक्री ' . $sell . ' (' . fx_trend_label_np($sellTrend) . ')';
            $shown++;
        }

        if (count($rates) > $shown) {
            $lines[] = '… थप ' . fx_nepali_digits(count($rates) - $shown) . ' अन्य मुद्रा';
        }

        $lines[] = '';
        $lines[] = 'पूर्ण दर तालिका हेर्नुहोस्:';
        $lines[] = fx_page_url($pageUrl, $urlDate);
        $lines[] = '— ' . fx_share_site_label($settings);

        return implode("\n", $lines);
    }
}

if (!function_exists('fx_build_share_tweet')) {
    function fx_build_share_tweet(array $fxRow, $pageUrl, $displayDate = '', array $prevByIso = array()) {
        $rates = isset($fxRow['rates']) && is_array($fxRow['rates']) ? $fxRow['rates'] : array();
        $rateDate = isset($fxRow['rate_date']) ? $fxRow['rate_date'] : $displayDate;
        $map = fx_currency_names_np();
        $bits = array('💱 विनिमय दर');
        $count = 0;
        foreach ($rates as $rate) {
            if ($count >= 3) {
                break;
            }
            $iso = isset($rate['iso3']) ? strtoupper((string) $rate['iso3']) : '';
            $name = isset($map[$iso]) ? $map[$iso] : $iso;
            $bits[] = $name . ' खरिद ' . fx_format_rate($rate['buy']) . ' / बिक्री ' . fx_format_rate($rate['sell']);
            $count++;
        }
        $text = implode(' | ', $bits);
        $url = fx_page_url($pageUrl, $displayDate !== '' ? $displayDate : $rateDate);
        $max = 240 - mb_strlen($url);
        if (mb_strlen($text) > $max) {
            $text = mb_substr($text, 0, max(40, $max - 1)) . '…';
        }
        return trim($text);
    }
}

if (!function_exists('fx_get_social_share_data')) {
    function fx_get_social_share_data(array $fxRow, $pageUrl, $displayDate = '', array $settings = array(), array $prevByIso = array()) {
        $urlDate = $displayDate !== '' ? $displayDate : (isset($fxRow['rate_date']) ? $fxRow['rate_date'] : '');
        $url = fx_page_url($pageUrl, $urlDate);
        $message = fx_build_share_message($fxRow, $pageUrl, $displayDate, $settings, $prevByIso);
        $title = fx_build_share_title($fxRow, $displayDate);
        $tweet = fx_build_share_tweet($fxRow, $pageUrl, $displayDate, $prevByIso);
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

if (!function_exists('fx_build_og_meta')) {
    function fx_build_og_meta(array $fxRow, $pageUrl, $displayDate = '', array $prevByIso = array()) {
        $urlDate = $displayDate !== '' ? $displayDate : (isset($fxRow['rate_date']) ? $fxRow['rate_date'] : '');
        $url = fx_page_url($pageUrl, $urlDate);
        $title = fx_build_share_title($fxRow, $displayDate);
        $rates = isset($fxRow['rates']) && is_array($fxRow['rates']) ? $fxRow['rates'] : array();
        $parts = array();
        $map = fx_currency_names_np();
        $count = 0;
        foreach ($rates as $rate) {
            if ($count >= 4) {
                break;
            }
            $iso = isset($rate['iso3']) ? strtoupper((string) $rate['iso3']) : '';
            $name = isset($map[$iso]) ? $map[$iso] : $iso;
            $parts[] = $name . ' खरिद ' . fx_format_rate($rate['buy']) . '/बिक्री ' . fx_format_rate($rate['sell']);
            $count++;
        }
        $desc = 'नेपाल राष्ट्र बैंक खुला बजार विनिमय दर';
        if (!empty($parts)) {
            $desc .= ' — ' . implode(' • ', $parts);
        }
        $desc .= '।';
        return array(
            'title' => $title,
            'description' => $desc,
            'url' => $url,
        );
    }
}

if (!function_exists('fx_facebook_auto_share_enabled')) {
    function fx_facebook_auto_share_enabled(array $settings = array()) {
        return fx_setting($settings, 'forex_facebook_auto', '0') === '1';
    }
}

if (!function_exists('fx_render_share_bar')) {
    function fx_render_share_bar(array $share) {
        if (empty($share) || !is_array($share)) {
            return;
        }
        ?>
    <section class="halchal-fx-share-block" id="halchal-fx-share" aria-label="विनिमय दर शेयर गर्नुहोस्">
        <div class="halchal-fx-share-block__top">
            <div class="halchal-fx-share-block__head">
                <span class="halchal-fx-share-block__label">शेयर गर्नुहोस्</span>
                <span class="halchal-fx-share-block__sub">आजको नेपाल राष्ट्र बैंक विनिमय दर अरूसँग पठाउनुहोस्</span>
            </div>
            <div class="halchal-fx-share-block__btns">
                <a class="halchal-fx-share-block__btn halchal-fx-share-block__btn--fb" data-fx-share="facebook" href="<?php echo htmlspecialchars($share['facebook'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" title="फेसबुकमा शेयर">
                    <i class="fa fa-facebook" aria-hidden="true"></i><span>फेसबुक</span>
                </a>
                <a class="halchal-fx-share-block__btn halchal-fx-share-block__btn--x" data-fx-share="twitter" href="<?php echo htmlspecialchars($share['twitter'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" title="X मा शेयर">
                    <i class="fa fa-twitter" aria-hidden="true"></i><span>X</span>
                </a>
                <a class="halchal-fx-share-block__btn halchal-fx-share-block__btn--wa" data-fx-share="whatsapp" href="<?php echo htmlspecialchars($share['whatsapp'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" title="वाट्सएपमा शेयर">
                    <i class="fa fa-whatsapp" aria-hidden="true"></i><span>वाट्सएप</span>
                </a>
                <button type="button" class="halchal-fx-share-block__btn halchal-fx-share-block__btn--copy" data-fx-share="copy" data-fx-copy-url="<?php echo htmlspecialchars($share['url'], ENT_QUOTES, 'UTF-8'); ?>" data-fx-copy-message="<?php echo htmlspecialchars($share['message'], ENT_QUOTES, 'UTF-8'); ?>" title="विवरण कपि">
                    <i class="fa fa-copy" aria-hidden="true"></i><span class="halchal-fx-share-block__copy-text">विवरण कपि</span>
                </button>
            </div>
        </div>
    </section>
    <script>
    (function () {
        var root = document.getElementById('halchal-fx-share');
        if (!root) return;
        var copyBtn = root.querySelector('[data-fx-share="copy"]');
        if (!copyBtn) return;
        var label = copyBtn.querySelector('.halchal-fx-share-block__copy-text');
        copyBtn.addEventListener('click', function () {
            var text = copyBtn.getAttribute('data-fx-copy-message') || copyBtn.getAttribute('data-fx-copy-url') || '';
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
