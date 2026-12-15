<?php
/**
 * Live cricket score helpers — Nepali team/format labels and match enrichment.
 */

if (!function_exists('ls_cricket_team_names_np')) {
    function ls_cricket_team_names_np() {
        return array(
            'Nepal' => 'नेपाल',
            'India' => 'भारत',
            'Pakistan' => 'पाकिस्तान',
            'Pakistan A' => 'पाकिस्तान A',
            'India A' => 'भारत A',
            'Bangladesh' => 'बंगलादेश',
            'Sri Lanka' => 'श्रीलंका',
            'Afghanistan' => 'अफगानिस्तान',
            'England' => 'इङ्ल्याण्ड',
            'Australia' => 'अस्ट्रेलिया',
            'New Zealand' => 'न्युजिल्याण्ड',
            'South Africa' => 'दक्षिण अफ्रिका',
            'West Indies' => 'वेस्ट इन्डिज',
            'Ireland' => 'आयरल्याण्ड',
            'Scotland' => 'स्कटल्याण्ड',
            'Netherlands' => 'नेदरल्याण्ड्स',
            'UAE' => 'यूएई',
            'United Arab Emirates' => 'यूएई',
            'Oman' => 'ओमान',
            'Hong Kong' => 'हङकङ',
            'USA' => 'अमेरिका',
            'United States' => 'अमेरिका',
            'United States of America' => 'अमेरिका',
            'Canada' => 'क्यानाडा',
            'Zimbabwe' => 'जिम्बाब्वे',
            'Kenya' => 'केन्या',
            'Namibia' => 'नामिबिया',
            'Papua New Guinea' => 'पपुवा न्यू गिनी',
            'Malaysia' => 'मलेसिया',
            'Singapore' => 'सिंगापुर',
            'Qatar' => 'कतार',
            'Kuwait' => 'कुवेत',
            'Bahrain' => 'बहराइन',
            'Saudi Arabia' => 'साउदी अरेबिया',
            'Bhutan' => 'भुटान',
            'Maldives' => 'माल्दिभ्स',
        );
    }
}

if (!function_exists('ls_team_label_np')) {
    function ls_team_label_np($nameEn) {
        $nameEn = trim((string) $nameEn);
        if ($nameEn === '') {
            return '';
        }
        $map = ls_cricket_team_names_np();
        if (isset($map[$nameEn])) {
            return $map[$nameEn];
        }
        // Soft match: "Nepal Under-19" → keep English if no exact map, but prefix known country
        foreach ($map as $en => $np) {
            if (stripos($nameEn, $en) === 0) {
                $rest = trim(substr($nameEn, strlen($en)));
                return $rest !== '' ? ($np . ' ' . $rest) : $np;
            }
        }
        return $nameEn;
    }
}

if (!function_exists('ls_match_type_meta')) {
    /** @return array{code:string,label_en:string,label_np:string,overs:int} */
    function ls_match_type_meta($matchType) {
        $t = strtolower(trim((string) $matchType));
        if ($t === 't20' || $t === 't20i' || $t === 'itt20') {
            return array('code' => 't20', 'label_en' => 'T20', 'label_np' => 'टी-२०', 'overs' => 20);
        }
        if ($t === 'odi' || $t === 'list a' || $t === 'lista') {
            return array('code' => 'odi', 'label_en' => 'ODI', 'label_np' => 'एकदिवसीय', 'overs' => 50);
        }
        if ($t === 'test') {
            return array('code' => 'test', 'label_en' => 'Test', 'label_np' => 'टेस्ट', 'overs' => 0);
        }
        if ($t === '' || $t === 'other') {
            return array('code' => 'other', 'label_en' => 'Match', 'label_np' => 'खेल', 'overs' => 0);
        }
        return array(
            'code' => preg_replace('/[^a-z0-9]/', '', $t) ?: 'other',
            'label_en' => strtoupper($t),
            'label_np' => strtoupper($t),
            'overs' => 0,
        );
    }
}

if (!function_exists('ls_series_title')) {
    function ls_series_title($matchName, $matchTypeMeta = null) {
        $name = trim((string) $matchName);
        $series = '';
        if (strpos($name, ',') !== false) {
            $parts = array_map('trim', explode(',', $name));
            if (count($parts) > 1) {
                array_shift($parts);
                $series = implode(', ', $parts);
            }
        }
        if ($series === '' && is_array($matchTypeMeta) && !empty($matchTypeMeta['label_np'])) {
            $series = $matchTypeMeta['label_np'] . ' खेल';
        }
        return $series !== '' ? $series : $name;
    }
}

if (!function_exists('ls_is_nepal_match')) {
    function ls_is_nepal_match($match) {
        $blob = '';
        if (!empty($match['name'])) {
            $blob .= ' ' . $match['name'];
        }
        if (!empty($match['teams']) && is_array($match['teams'])) {
            $blob .= ' ' . implode(' ', $match['teams']);
        }
        if (!empty($match['teamInfo']) && is_array($match['teamInfo'])) {
            foreach ($match['teamInfo'] as $t) {
                if (!empty($t['name'])) {
                    $blob .= ' ' . $t['name'];
                }
                if (!empty($t['shortname'])) {
                    $blob .= ' ' . $t['shortname'];
                }
            }
        }
        return (bool) preg_match('/\bnepal\b|\bnep\b|नेपाल/i', $blob);
    }
}

if (!function_exists('ls_format_nepali_datetime')) {
    function ls_format_nepali_datetime($obj, $dateTimeGmt) {
        $raw = trim((string) $dateTimeGmt);
        if ($raw === '' || !is_object($obj)) {
            return '';
        }
        try {
            $dt = new DateTime($raw, new DateTimeZone('UTC'));
            $dt->setTimezone(new DateTimeZone('Asia/Kathmandu'));
            $ymd = $dt->format('Y-m-d');
            $hm = $dt->format('H:i');
            $ex = method_exists($obj, 'getNepaliDate') ? $obj->getNepaliDate($ymd) : null;
            if (!is_array($ex)) {
                return $dt->format('Y-m-d H:i') . ' NPT';
            }
            $year = method_exists($obj, 'convertNepaliUnicode') ? $obj->convertNepaliUnicode($ex['year']) : $ex['year'];
            $day = method_exists($obj, 'prepare_Eng_to_Nep') ? $obj->prepare_Eng_to_Nep($ex['date']) : $ex['date'];
            $timeNp = method_exists($obj, 'prepare_Eng_to_Nep') ? $obj->prepare_Eng_to_Nep($hm) : $hm;
            $weekday = isset($ex['day']) ? $ex['day'] : '';
            $month = isset($ex['nmonth']) ? $ex['nmonth'] : '';
            return trim($weekday . ', ' . $day . ' ' . $month . ' ' . $year . ', ' . $timeNp);
        } catch (Exception $e) {
            return $raw;
        }
    }
}

if (!function_exists('ls_detect_batting_side')) {
    /** Returns 1 or 2 for batting team index, or 0 if unknown. */
    function ls_detect_batting_side($team1, $team2, $status, $matchFinished) {
        if ($matchFinished) {
            return 0;
        }
        $status = (string) $status;
        $t1n = isset($team1['name']) ? (string) $team1['name'] : '';
        $t2n = isset($team2['name']) ? (string) $team2['name'] : '';
        $t1s = isset($team1['short']) ? (string) $team1['short'] : '';
        $t2s = isset($team2['short']) ? (string) $team2['short'] : '';
        // Chase language: "Nepal need …" → Nepal batting
        if (preg_match('/\bneed\b|\bneeds\b|आवश्यक/i', $status)) {
            foreach (array(1 => array($t1n, $t1s), 2 => array($t2n, $t2s)) as $idx => $labels) {
                foreach ($labels as $lab) {
                    if ($lab !== '' && stripos($status, $lab) !== false) {
                        return $idx;
                    }
                }
            }
        }
        $s1 = isset($team1['score']) ? trim((string) $team1['score']) : '';
        $s2 = isset($team2['score']) ? trim((string) $team2['score']) : '';
        if ($s1 !== '' && $s2 === '') {
            return 1;
        }
        if ($s2 !== '' && $s1 !== '') {
            return 2;
        }
        if ($s1 !== '') {
            return 1;
        }
        return 0;
    }
}

if (!function_exists('ls_overs_to_balls_left')) {
    function ls_overs_to_balls_left($oversDone, $maxOvers) {
        $maxOvers = (int) $maxOvers;
        if ($maxOvers <= 0) {
            return null;
        }
        $ov = (float) $oversDone;
        $full = (int) floor($ov);
        $ballsInOver = (int) round(($ov - $full) * 10);
        if ($ballsInOver > 5) {
            $ballsInOver = 5;
        }
        $ballsDone = ($full * 6) + $ballsInOver;
        $totalBalls = $maxOvers * 6;
        return max(0, $totalBalls - $ballsDone);
    }
}
