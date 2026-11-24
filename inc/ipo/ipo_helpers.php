<?php
if (!function_exists('ipo_status_css_class')) {
    function ipo_status_css_class($status) {
        $map = array(
            'Open' => 'ipo-status-open',
            'Upcoming' => 'ipo-status-upcoming',
            'Closed' => 'ipo-status-closed',
            'Allotted' => 'ipo-status-allotted',
        );
        return isset($map[$status]) ? $map[$status] : 'ipo-status-closed';
    }
}

if (!function_exists('ipo_status_label_np')) {
    function ipo_status_label_np($status) {
        $map = array(
            'Open' => 'खुला',
            'Upcoming' => 'आगामी',
            'Closed' => 'बन्द',
            'Allotted' => 'वितरण भयो',
        );
        return isset($map[$status]) ? $map[$status] : $status;
    }
}

if (!function_exists('ipo_format_nepali_date')) {
    function ipo_format_nepali_date($obj, $ymd) {
        $ymd = trim((string) $ymd);
        if ($ymd === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $ymd)) {
            return '';
        }
        try {
            $d = $obj->getNepaliDate($ymd);
            if (!is_array($d) || empty($d['nmonth'])) {
                return '';
            }
            return $obj->convertNepaliUnicode($d['year']) . ' ' . $d['nmonth'] . ' ' . $obj->prepare_Eng_to_Nep($d['date']);
        } catch (Exception $e) {
            return '';
        }
    }
}

if (!function_exists('ipo_timeline_meta')) {
    function ipo_timeline_meta($openingDate, $closingDate) {
        $openTs = strtotime($openingDate . ' 00:00:00');
        $closeTs = strtotime($closingDate . ' 23:59:59');
        $now = time();
        if (!$openTs || !$closeTs || $closeTs <= $openTs) {
            return array('pct' => 0, 'label' => '', 'days_left' => 0, 'state' => 'unknown');
        }
        $total = $closeTs - $openTs;
        $elapsed = max(0, min($total, $now - $openTs));
        $pct = (int) round(($elapsed / $total) * 100);
        $daysLeft = (int) ceil(($closeTs - $now) / 86400);
        if ($now < $openTs) {
            $state = 'upcoming';
            $daysLeft = (int) ceil(($openTs - $now) / 86400);
            $label = $daysLeft . ' दिनमा खुल्दै';
            $pct = 0;
        } elseif ($now > $closeTs) {
            $state = 'ended';
            $label = 'आवेदन समाप्त';
            $pct = 100;
            $daysLeft = 0;
        } else {
            $state = 'active';
            $label = $daysLeft > 0 ? $daysLeft . ' दिन बाँकी' : 'अन्तिम दिन';
        }
        return array('pct' => $pct, 'label' => $label, 'days_left' => $daysLeft, 'state' => $state);
    }
}

if (!function_exists('ipo_format_units')) {
    /** Indian-style grouping e.g. 655700 → 6,55,700 */
    function ipo_format_units($units) {
        $n = (int) $units;
        if ($n <= 0) {
            return '0';
        }
        $s = (string) $n;
        if (strlen($s) <= 3) {
            return $s;
        }
        $last = substr($s, -3);
        $rest = substr($s, 0, -3);
        $parts = array($last);
        while (strlen($rest) > 0) {
            $parts[] = substr($rest, -2);
            $rest = substr($rest, 0, -2);
        }
        return implode(',', array_reverse($parts));
    }
}

if (!function_exists('ipo_format_money')) {
    function ipo_format_money($amount) {
        $amount = (float) $amount;
        if ($amount >= 10000000) {
            return 'रु. ' . rtrim(rtrim(number_format($amount / 10000000, 2), '0'), '.') . ' करोड';
        }
        if ($amount >= 100000) {
            return 'रु. ' . rtrim(rtrim(number_format($amount / 100000, 2), '0'), '.') . ' लाख';
        }
        return 'रु. ' . number_format($amount, 0);
    }
}

if (!function_exists('ipo_issue_size')) {
    function ipo_issue_size($units, $price) {
        return (float) $units * (float) $price;
    }
}

if (!function_exists('ipo_sort_by_status')) {
    function ipo_sort_by_status(array &$ipos) {
        $rank = array('Open' => 0, 'Upcoming' => 1, 'Closed' => 2, 'Allotted' => 3);
        usort($ipos, function ($a, $b) use ($rank) {
            $ra = isset($rank[$a['status']]) ? $rank[$a['status']] : 9;
            $rb = isset($rank[$b['status']]) ? $rank[$b['status']] : 9;
            if ($ra !== $rb) {
                return $ra - $rb;
            }
            return strcmp($a['opening_date'], $b['opening_date']);
        });
    }
}

if (!function_exists('ipo_setting')) {
    function ipo_setting(array $settings, $key, $default = '') {
        return isset($settings[$key]) && $settings[$key] !== '' ? $settings[$key] : $default;
    }
}

if (!function_exists('ipo_share_site_label')) {
    function ipo_share_site_label(array $settings = array()) {
        $title = ipo_setting($settings, 'site_title', '');
        return $title !== '' ? $title : 'Halchal';
    }
}

if (!function_exists('ipo_page_url')) {
    function ipo_page_url($pageUrl, $ipoId = 0) {
        $base = rtrim((string) $pageUrl, '/');
        $id = (int) $ipoId;
        if ($id > 0) {
            return $base . '?id=' . $id . '#ipo-' . $id;
        }
        return $base;
    }
}

if (!function_exists('ipo_build_share_title')) {
    function ipo_build_share_title(array $ipo) {
        $company = isset($ipo['company_name']) ? trim((string) $ipo['company_name']) : '';
        $symbol = isset($ipo['symbol']) ? trim((string) $ipo['symbol']) : '';
        $status = isset($ipo['status']) ? ipo_status_label_np($ipo['status']) : '';
        $title = 'आईपीओ';
        if ($company !== '') {
            $title .= ' — ' . $company;
        }
        if ($symbol !== '') {
            $title .= ' (' . $symbol . ')';
        }
        if ($status !== '') {
            $title .= ' — ' . $status;
        }
        return $title;
    }
}

if (!function_exists('ipo_build_share_message')) {
    function ipo_build_share_message(array $ipo, $obj, $pageUrl, array $settings = array()) {
        $company = isset($ipo['company_name']) ? trim((string) $ipo['company_name']) : '';
        $symbol = isset($ipo['symbol']) ? trim((string) $ipo['symbol']) : '';
        $status = isset($ipo['status']) ? $ipo['status'] : '';
        $price = (float) (isset($ipo['price']) ? $ipo['price'] : 0);
        $units = (int) (isset($ipo['units']) ? $ipo['units'] : 0);
        $openAd = isset($ipo['opening_date']) ? $ipo['opening_date'] : '';
        $closeAd = isset($ipo['closing_date']) ? $ipo['closing_date'] : '';
        $openNp = ipo_format_nepali_date($obj, $openAd);
        $closeNp = ipo_format_nepali_date($obj, $closeAd);
        $issueSize = ipo_issue_size($units, $price);
        $ipoId = (int) (isset($ipo['id']) ? $ipo['id'] : 0);

        $lines = array();
        $lines[] = '📈 ' . ipo_build_share_title($ipo);
        if ($price > 0) {
            $lines[] = 'प्रति कित्ता मूल्य: रु. ' . number_format($price, 2);
        }
        if ($units > 0) {
            $lines[] = 'कुल कित्ता: ' . ipo_format_units($units);
        }
        if ($issueSize > 0) {
            $lines[] = 'जारी रकम (अनुमानित): ' . ipo_format_money($issueSize);
        }
        if ($openAd !== '' && $closeAd !== '') {
            $lines[] = 'आवेदन अवधि: ' . $openAd . ' देखि ' . $closeAd;
            if ($openNp !== '' && $closeNp !== '') {
                $lines[] = 'वि.सं.: ' . $openNp . ' — ' . $closeNp;
            }
        }
        if ($status === 'Open' || $status === 'Upcoming') {
            $timeline = ipo_timeline_meta($openAd, $closeAd);
            if (!empty($timeline['label'])) {
                $lines[] = '⏳ ' . $timeline['label'];
            }
        }
        $lines[] = '';
        $lines[] = 'विवरण हेर्नुहोस्:';
        $lines[] = ipo_page_url($pageUrl, $ipoId);
        $lines[] = '— ' . ipo_share_site_label($settings);

        return implode("\n", $lines);
    }
}

if (!function_exists('ipo_build_share_tweet')) {
    function ipo_build_share_tweet(array $ipo, $pageUrl) {
        $company = isset($ipo['company_name']) ? trim((string) $ipo['company_name']) : '';
        $symbol = isset($ipo['symbol']) ? trim((string) $ipo['symbol']) : '';
        $status = isset($ipo['status']) ? ipo_status_label_np($ipo['status']) : '';
        $price = (float) (isset($ipo['price']) ? $ipo['price'] : 0);
        $ipoId = (int) (isset($ipo['id']) ? $ipo['id'] : 0);
        $bits = array('📈 आईपीओ');
        if ($company !== '') {
            $bits[] = $company . ($symbol !== '' ? ' (' . $symbol . ')' : '');
        }
        if ($status !== '') {
            $bits[] = $status;
        }
        if ($price > 0) {
            $bits[] = 'रु.' . number_format($price, 0) . '/कित्ता';
        }
        $text = implode(' | ', $bits);
        $url = ipo_page_url($pageUrl, $ipoId);
        $max = 240 - mb_strlen($url);
        if (mb_strlen($text) > $max) {
            $text = mb_substr($text, 0, max(40, $max - 1)) . '…';
        }
        return trim($text);
    }
}

if (!function_exists('ipo_get_social_share_data')) {
    function ipo_get_social_share_data(array $ipo, $obj, $pageUrl, array $settings = array()) {
        $ipoId = (int) (isset($ipo['id']) ? $ipo['id'] : 0);
        $url = ipo_page_url($pageUrl, $ipoId);
        $message = ipo_build_share_message($ipo, $obj, $pageUrl, $settings);
        $title = ipo_build_share_title($ipo);
        $tweet = ipo_build_share_tweet($ipo, $pageUrl);
        $urlEnc = rawurlencode($url);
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

if (!function_exists('ipo_build_og_meta')) {
    function ipo_build_og_meta(array $ipo, $obj, $pageUrl, $logoUrl = '') {
        $ipoId = (int) (isset($ipo['id']) ? $ipo['id'] : 0);
        $price = (float) (isset($ipo['price']) ? $ipo['price'] : 0);
        $units = (int) (isset($ipo['units']) ? $ipo['units'] : 0);
        $openAd = isset($ipo['opening_date']) ? $ipo['opening_date'] : '';
        $closeAd = isset($ipo['closing_date']) ? $ipo['closing_date'] : '';
        $title = ipo_build_share_title($ipo);
        $parts = array();
        if ($price > 0) {
            $parts[] = 'प्रति कित्ता रु. ' . number_format($price, 2);
        }
        if ($units > 0) {
            $parts[] = ipo_format_units($units) . ' कित्ता';
        }
        if ($openAd !== '' && $closeAd !== '') {
            $parts[] = 'आवेदन ' . $openAd . ' — ' . $closeAd;
        }
        $desc = implode(' • ', $parts);
        if ($desc === '') {
            $desc = 'नेपालको आईपीओ विवरण र आवेदन मिति।';
        } else {
            $desc .= '।';
        }
        $meta = array(
            'title' => $title,
            'description' => $desc,
            'url' => ipo_page_url($pageUrl, $ipoId),
        );
        if ($logoUrl !== '') {
            $meta['image'] = $logoUrl;
        }
        return $meta;
    }
}

if (!function_exists('ipo_render_card_share')) {
    function ipo_render_card_share(array $share) {
        if (empty($share) || !is_array($share)) {
            return;
        }
        ?>
    <div class="ipo-card-share" aria-label="शेयर गर्नुहोस्">
        <span class="ipo-card-share__label"><strong>शेयर गर्नुहोस्</strong></span>
        <div class="ipo-card-share__btns">
            <a class="ipo-card-share__btn ipo-card-share__btn--fb" href="<?php echo htmlspecialchars($share['facebook'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" title="Facebook">
                <i class="fa fa-facebook" aria-hidden="true"></i><span>Facebook</span>
            </a>
            <a class="ipo-card-share__btn ipo-card-share__btn--x" href="<?php echo htmlspecialchars($share['twitter'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" title="X">
                <i class="fa fa-twitter" aria-hidden="true"></i><span>X</span>
            </a>
            <a class="ipo-card-share__btn ipo-card-share__btn--wa" href="<?php echo htmlspecialchars($share['whatsapp'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" title="WhatsApp">
                <i class="fa fa-whatsapp" aria-hidden="true"></i><span>WhatsApp</span>
            </a>
            <button type="button" class="ipo-card-share__btn ipo-card-share__btn--copy" data-ipo-share-copy data-ipo-copy-url="<?php echo htmlspecialchars($share['url'], ENT_QUOTES, 'UTF-8'); ?>" data-ipo-copy-message="<?php echo htmlspecialchars($share['message'], ENT_QUOTES, 'UTF-8'); ?>" title="विवरण कपि">
                <i class="fa fa-copy" aria-hidden="true"></i><span class="ipo-card-share__copy-text">विवरण कपि</span>
            </button>
        </div>
    </div>
        <?php
    }
}
