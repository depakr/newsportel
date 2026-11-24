<?php
/**
 * Lightweight SVG price chart (no JS library — runs on any PHP server).
 *
 * @param array $series [['date'=>'Y-m-d','value'=>float], ...]
 */
function halchal_metal_render_chart_svg(array $series, $title = '', $width = 440, $height = 260) {
    $series = array_values(array_filter($series, function ($p) {
        return is_array($p) && isset($p['value']) && (float) $p['value'] > 0;
    }));
    if (count($series) < 2) {
        return '<p class="halchal-metal-chart-empty">चार्टका लागि कम्तीमा २ दिनको दर चाहिन्छ।</p>';
    }

    $padL = 54;
    $padR = 12;
    $padT = 28;
    $padB = 42;
    $plotW = $width - $padL - $padR;
    $plotH = $height - $padT - $padB;

    $values = array();
    foreach ($series as $p) {
        $values[] = (float) $p['value'];
    }
    $min = min($values);
    $max = max($values);
    if ($max <= $min) {
        $max = $min + 1;
    }
    $range = $max - $min;
    $minPad = $min - ($range * 0.06);
    $maxPad = $max + ($range * 0.06);
    $span = $maxPad - $minPad;
    if ($span <= 0) {
        $span = 1;
    }

    $count = count($series);
    $points = array();
    $coords = array();
    for ($i = 0; $i < $count; $i++) {
        $x = $padL + ($count === 1 ? $plotW / 2 : ($i / ($count - 1)) * $plotW);
        $v = (float) $series[$i]['value'];
        $y = $padT + $plotH - (($v - $minPad) / $span) * $plotH;
        $coords[] = array('x' => $x, 'y' => $y);
        $points[] = round($x, 1) . ',' . round($y, 1);
    }
    $polyline = implode(' ', $points);

    $gridLines = 4;
    $svg = '<svg class="halchal-metal-chart-svg" viewBox="0 0 ' . (int) $width . ' ' . (int) $height . '" role="img" aria-label="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '">';
    if ($title !== '') {
        $svg .= '<text x="' . $padL . '" y="18" class="halchal-metal-chart-title">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</text>';
    }
    for ($g = 0; $g <= $gridLines; $g++) {
        $gy = $padT + ($g / $gridLines) * $plotH;
        $gv = $maxPad - ($g / $gridLines) * $span;
        $svg .= '<line x1="' . $padL . '" y1="' . round($gy, 1) . '" x2="' . ($width - $padR) . '" y2="' . round($gy, 1) . '" class="halchal-metal-chart-grid"/>';
        $svg .= '<text x="' . ($padL - 6) . '" y="' . round($gy + 4, 1) . '" text-anchor="end" class="halchal-metal-chart-axis-y">' . number_format($gv, 0) . '</text>';
    }
    $svg .= '<polyline points="' . $polyline . '" class="halchal-metal-chart-line" fill="none"/>';
    foreach ($coords as $idx => $c) {
        $svg .= '<circle cx="' . round($c['x'], 1) . '" cy="' . round($c['y'], 1) . '" r="3" class="halchal-metal-chart-dot"/>';
    }
    $firstDate = $series[0]['date'];
    $lastDate = $series[$count - 1]['date'];
    $svg .= '<text x="' . $padL . '" y="' . ($height - 10) . '" class="halchal-metal-chart-axis-x">' . htmlspecialchars(halchal_metal_short_date_label($firstDate), ENT_QUOTES, 'UTF-8') . '</text>';
    $svg .= '<text x="' . ($width - $padR) . '" y="' . ($height - 10) . '" text-anchor="end" class="halchal-metal-chart-axis-x">' . htmlspecialchars(halchal_metal_short_date_label($lastDate), ENT_QUOTES, 'UTF-8') . '</text>';
    $svg .= '<text x="' . ($padL + $plotW / 2) . '" y="' . ($height - 10) . '" text-anchor="middle" class="halchal-metal-chart-axis-label">मिति</text>';
    $svg .= '</svg>';
    return $svg;
}

function halchal_metal_short_date_label($ymd) {
    $ymd = trim((string) $ymd);
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $ymd, $m)) {
        return $ymd;
    }
    $months = array('01' => 'जन', '02' => 'फेब', '03' => 'मार्च', '04' => 'अप्र', '05' => 'मे', '06' => 'जुन',
        '07' => 'जुल', '08' => 'अग', '09' => 'सेप', '10' => 'अक्ट', '11' => 'नोभ', '12' => 'डिस');
    $mon = isset($months[$m[2]]) ? $months[$m[2]] : $m[2];
    return (int) $m[3] . ' ' . $mon;
}

function halchal_metal_weekday_np($ymd) {
    $ts = strtotime($ymd);
    if ($ts === false) {
        return '';
    }
    $days = array('आइतबार', 'सोमबार', 'मंगलबार', 'बुधबार', 'बिहीबार', 'शुक्रबार', 'शनिबार');
    $w = (int) date('w', $ts);
    return isset($days[$w]) ? $days[$w] : '';
}

function halchal_metal_digits_np($str) {
    $map = array('0' => '०', '1' => '१', '2' => '२', '3' => '३', '4' => '४', '5' => '५', '6' => '६', '7' => '७', '8' => '८', '9' => '९');
    return strtr((string) $str, $map);
}

function halchal_metal_format_nrs($amount, $allowZero = false) {
    if ($amount === null || $amount === '' || (!$allowZero && (float) $amount <= 0)) {
        return '—';
    }
    if (is_float($amount) && floor($amount) != $amount) {
        return 'Nrs. ' . number_format((float) $amount, 2);
    }
    return 'Nrs. ' . number_format((float) $amount, 2);
}

function halchal_metal_format_updated_line(array $row) {
    if (empty($row['synced_at']) && empty($row['rate_date'])) {
        return '';
    }
    $tz = new DateTimeZone('Asia/Kathmandu');
    try {
        $dt = !empty($row['synced_at'])
            ? new DateTime($row['synced_at'], $tz)
            : new DateTime($row['rate_date'] . ' 12:00:00', $tz);
    } catch (Exception $e) {
        return '';
    }
    $months = array(
        1 => 'जनवरी', 2 => 'फेब्रुअरी', 3 => 'मार्च', 4 => 'अप्रिल', 5 => 'मे', 6 => 'जुन',
        7 => 'जुलाई', 8 => 'अगस्ट', 9 => 'सेप्टेम्बर', 10 => 'अक्टोबर', 11 => 'नोभेम्बर', 12 => 'डिसेम्बर',
    );
    $mon = (int) $dt->format('n');
    $monthLabel = isset($months[$mon]) ? $months[$mon] : $dt->format('F');
    $datePart = halchal_metal_digits_np((int) $dt->format('j')) . ' ' . $monthLabel . ' ' . halchal_metal_digits_np($dt->format('Y'));
    $weekday = halchal_metal_weekday_np($dt->format('Y-m-d'));
    $hour = (int) $dt->format('G');
    if ($hour >= 5 && $hour < 12) {
        $period = 'बिहान';
    } elseif ($hour >= 12 && $hour < 16) {
        $period = 'दिउँसो';
    } elseif ($hour >= 16 && $hour < 19) {
        $period = 'बेलुका';
    } else {
        $period = 'रात';
    }
    $h12 = $hour % 12;
    if ($h12 === 0) {
        $h12 = 12;
    }
    $timePart = $period . ' ' . halchal_metal_digits_np($h12 . ':' . $dt->format('i')) . ' बजे';
    $line = $weekday !== '' ? $weekday . ', ' . $datePart : $datePart;
    return $line . ' — ' . $timePart;
}

if (!function_exists('metal_share_site_label')) {
    function metal_share_site_label(array $settings = array()) {
        if (!empty($settings['site_title'])) {
            return trim((string) $settings['site_title']);
        }
        return defined('SITE_NAME') ? SITE_NAME : 'Halchal';
    }
}

if (!function_exists('metal_page_url')) {
    function metal_page_url($pageUrl, $date = '') {
        $url = rtrim((string) $pageUrl, '/');
        if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return $url . '?date=' . rawurlencode($date);
        }
        return $url;
    }
}

if (!function_exists('metal_format_share_date_line')) {
    function metal_format_share_date_line(array $r, $displayDate = '') {
        $line = halchal_metal_format_updated_line($r);
        if ($line !== '') {
            return $line;
        }
        $rateDate = isset($r['rate_date']) ? (string) $r['rate_date'] : $displayDate;
        if ($rateDate !== '' && function_exists('getNepaliDate')) {
            global $obj;
            if (isset($obj) && is_object($obj) && method_exists($obj, 'getNepaliDate')) {
                $np = $obj->getNepaliDate($rateDate);
                if ($np !== '') {
                    return $np;
                }
            }
        }
        return $rateDate;
    }
}

if (!function_exists('metal_build_share_title')) {
    function metal_build_share_title(array $r, $displayDate = '') {
        $title = 'सुनचाँदी दर';
        $dateLine = metal_format_share_date_line($r, $displayDate);
        if ($dateLine !== '') {
            $title .= ' — ' . $dateLine;
        }
        return $title;
    }
}

if (!function_exists('metal_build_share_message')) {
    function metal_build_share_message(array $r, $pageUrl, $displayDate = '', array $settings = array()) {
        $rateDate = isset($r['rate_date']) ? (string) $r['rate_date'] : $displayDate;
        $urlDate = $displayDate !== '' ? $displayDate : $rateDate;
        $lines = array();
        $lines[] = '🪙 सुनचाँदी दर';
        $lines[] = '📅 ' . metal_format_share_date_line($r, $displayDate);
        $lines[] = '🏦 FENEGOSIDA';
        $lines[] = '';
        $lines[] = 'छापावाल सुन (१ तोला): ' . halchal_metal_format_nrs($r['fine_gold']['tola_raw']);
        $lines[] = 'तेजाबी सुन (१ तोला): ' . halchal_metal_format_nrs($r['tejabi_gold']['tola_raw'], true);
        $lines[] = 'चाँदी (१ तोला): ' . halchal_metal_format_nrs($r['silver']['tola_raw']);
        $lines[] = '';
        $lines[] = 'छापावाल सुन (१० ग्राम): ' . halchal_metal_format_nrs($r['fine_gold']['gram10_raw']);
        $lines[] = 'तेजाबी सुन (१० ग्राम): ' . halchal_metal_format_nrs($r['tejabi_gold']['gram10_raw'], true);
        $lines[] = 'चाँदी (१० ग्राम): ' . halchal_metal_format_nrs($r['silver']['gram10_raw']);
        $lines[] = '';
        $lines[] = 'पूर्ण दर हेर्नुहोस्:';
        $lines[] = metal_page_url($pageUrl, $urlDate);
        $lines[] = '— ' . metal_share_site_label($settings);
        return implode("\n", $lines);
    }
}

if (!function_exists('metal_build_share_tweet')) {
    function metal_build_share_tweet(array $r, $pageUrl, $displayDate = '') {
        $rateDate = isset($r['rate_date']) ? (string) $r['rate_date'] : $displayDate;
        $urlDate = $displayDate !== '' ? $displayDate : $rateDate;
        $parts = array(
            'सुनचाँदी दर',
            'छापावाल ' . halchal_metal_format_nrs($r['fine_gold']['tola_raw']),
            'चाँदी ' . halchal_metal_format_nrs($r['silver']['tola_raw']),
        );
        return implode(' • ', $parts) . ' ' . metal_page_url($pageUrl, $urlDate);
    }
}

if (!function_exists('metal_get_social_share_data')) {
    function metal_get_social_share_data(array $r, $pageUrl, $displayDate = '', array $settings = array()) {
        $rateDate = isset($r['rate_date']) ? (string) $r['rate_date'] : $displayDate;
        $urlDate = $displayDate !== '' ? $displayDate : $rateDate;
        $url = metal_page_url($pageUrl, $urlDate);
        $message = metal_build_share_message($r, $pageUrl, $displayDate, $settings);
        $title = metal_build_share_title($r, $displayDate);
        $tweet = metal_build_share_tweet($r, $pageUrl, $displayDate);
        $urlEnc = rawurlencode($url);
        return array(
            'url' => $url,
            'title' => $title,
            'message' => $message,
            'tweet' => $tweet,
            'facebook' => 'https://www.facebook.com/sharer/sharer.php?u=' . $urlEnc . '&quote=' . rawurlencode(mb_substr($message, 0, 500)),
            'twitter' => 'https://twitter.com/intent/tweet?url=' . $urlEnc . '&text=' . rawurlencode($tweet),
            'whatsapp' => 'https://wa.me/?text=' . rawurlencode($message),
        );
    }
}

if (!function_exists('metal_build_og_meta')) {
    function metal_build_og_meta(array $r, $pageUrl, $displayDate = '') {
        $rateDate = isset($r['rate_date']) ? (string) $r['rate_date'] : $displayDate;
        $urlDate = $displayDate !== '' ? $displayDate : $rateDate;
        $url = metal_page_url($pageUrl, $urlDate);
        $title = metal_build_share_title($r, $displayDate);
        $desc = 'FENEGOSIDA सुनचाँदी दर — छापावाल सुन ' . halchal_metal_format_nrs($r['fine_gold']['tola_raw'])
            . ', तेजाबी सुन ' . halchal_metal_format_nrs($r['tejabi_gold']['tola_raw'], true)
            . ', चाँदी ' . halchal_metal_format_nrs($r['silver']['tola_raw']) . ' (प्रति तोला)।';
        return array(
            'title' => $title,
            'description' => $desc,
            'url' => $url,
        );
    }
}

if (!function_exists('metal_render_share_bar')) {
    function metal_render_share_bar(array $share) {
        if (empty($share) || !is_array($share)) {
            return;
        }
        ?>
    <section class="halchal-metal-share-block" id="halchal-metal-share" aria-label="सुनचाँदी दर शेयर गर्नुहोस्">
        <div class="halchal-metal-share-block__top">
            <div class="halchal-metal-share-block__head">
                <span class="halchal-metal-share-block__label">शेयर गर्नुहोस्</span>
                <span class="halchal-metal-share-block__sub">आजको सुनचाँदी दर अरूसँग पठाउनुहोस्</span>
            </div>
            <div class="halchal-metal-share-block__btns">
                <a class="halchal-metal-share-block__btn halchal-metal-share-block__btn--fb" data-metal-share="facebook" href="<?php echo htmlspecialchars($share['facebook'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" title="फेसबुकमा शेयर">
                    <i class="fa fa-facebook" aria-hidden="true"></i><span>फेसबुक</span>
                </a>
                <a class="halchal-metal-share-block__btn halchal-metal-share-block__btn--x" data-metal-share="twitter" href="<?php echo htmlspecialchars($share['twitter'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" title="X मा शेयर">
                    <i class="fa fa-twitter" aria-hidden="true"></i><span>X</span>
                </a>
                <a class="halchal-metal-share-block__btn halchal-metal-share-block__btn--wa" data-metal-share="whatsapp" href="<?php echo htmlspecialchars($share['whatsapp'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" title="वाट्सएपमा शेयर">
                    <i class="fa fa-whatsapp" aria-hidden="true"></i><span>वाट्सएप</span>
                </a>
                <button type="button" class="halchal-metal-share-block__btn halchal-metal-share-block__btn--copy" data-metal-share="copy" data-metal-copy-url="<?php echo htmlspecialchars($share['url'], ENT_QUOTES, 'UTF-8'); ?>" data-metal-copy-message="<?php echo htmlspecialchars($share['message'], ENT_QUOTES, 'UTF-8'); ?>" title="विवरण कपि">
                    <i class="fa fa-copy" aria-hidden="true"></i><span class="halchal-metal-share-block__copy-text">विवरण कपि</span>
                </button>
            </div>
        </div>
    </section>
    <script>
    (function () {
        var root = document.getElementById('halchal-metal-share');
        if (!root) return;
        var copyBtn = root.querySelector('[data-metal-share="copy"]');
        if (!copyBtn) return;
        var label = copyBtn.querySelector('.halchal-metal-share-block__copy-text');
        copyBtn.addEventListener('click', function () {
            var text = copyBtn.getAttribute('data-metal-copy-message') || copyBtn.getAttribute('data-metal-copy-url') || '';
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
