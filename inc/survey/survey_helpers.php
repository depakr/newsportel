<?php
/**
 * ताली / गाली topic survey — share & display helpers.
 */

if (!function_exists('survey_page_url')) {
    function survey_page_url($pageUrl = '') {
        if ($pageUrl !== '') {
            return rtrim((string) $pageUrl, '/');
        }
        return rtrim(SITE_URL, '/') . '/survey.php';
    }
}

if (!function_exists('survey_format_np_date')) {
    function survey_format_np_date($ymd) {
        $ymd = trim((string) $ymd);
        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $ymd, $m)) {
            return substr($ymd, 0, 10);
        }
        return $ymd;
    }
}

if (!function_exists('survey_excerpt')) {
    function survey_excerpt($text, $len = 120) {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $text)));
        if ($text === '') {
            return '';
        }
        if (mb_strlen($text) <= $len) {
            return $text;
        }
        return mb_substr($text, 0, $len - 1) . '…';
    }
}

if (!function_exists('survey_build_share_title')) {
    function survey_build_share_title(array $data) {
        $taliLabel = isset($data['tali_label']) ? $data['tali_label'] : 'ताली';
        $galiLabel = isset($data['gali_label']) ? $data['gali_label'] : 'गाली';
        if (!empty($data['title'])) {
            return survey_excerpt($data['title'], 70) . ' — ' . $taliLabel . '/' . $galiLabel;
        }
        return $taliLabel . ' र ' . $galiLabel . ' — सर्वेक्षण नतिजा';
    }
}

if (!function_exists('survey_build_share_message')) {
    function survey_build_share_message(array $data, $pageUrl, array $settings = array()) {
        require_once dirname(__DIR__) . '/feature_share.php';
        $taliLabel = isset($data['tali_label']) ? $data['tali_label'] : 'ताली';
        $galiLabel = isset($data['gali_label']) ? $data['gali_label'] : 'गाली';
        $taliPct = isset($data['tali_pct']) ? (int) $data['tali_pct'] : 0;
        $galiPct = isset($data['gali_pct']) ? (int) $data['gali_pct'] : 0;
        $tali = isset($data['tali']) ? (int) $data['tali'] : 0;
        $gali = isset($data['gali']) ? (int) $data['gali'] : 0;
        $total = isset($data['total']) ? (int) $data['total'] : 0;
        $q = !empty($data['question']) ? survey_excerpt($data['question'], 160) : '';
        $lines = array();
        $lines[] = '👏👎 ताली–गाली सर्वेक्षण';
        if ($q !== '') {
            $lines[] = $q;
            $lines[] = '';
        }
        $lines[] = '👏 ' . $taliLabel . ': ' . $taliPct . '% (' . $tali . ')';
        $lines[] = '👎 ' . $galiLabel . ': ' . $galiPct . '% (' . $gali . ')';
        $lines[] = 'जम्मा मत: ' . $total;
        if (!empty($data['winner']) && $data['winner'] === 'tali') {
            $lines[] = 'अग्रता: 👏 ' . $taliLabel;
        } elseif (!empty($data['winner']) && $data['winner'] === 'gali') {
            $lines[] = 'अग्रता: 👎 ' . $galiLabel;
        }
        $lines[] = '';
        $lines[] = 'मत दिनुहोस् / हेर्नुहोस्: ' . survey_page_url($pageUrl);
        $lines[] = '— ' . feature_share_site_label($settings);
        return implode("\n", $lines);
    }
}

if (!function_exists('survey_build_share_tweet')) {
    function survey_build_share_tweet(array $data, $pageUrl) {
        $taliLabel = isset($data['tali_label']) ? $data['tali_label'] : 'ताली';
        $galiLabel = isset($data['gali_label']) ? $data['gali_label'] : 'गाली';
        $taliPct = isset($data['tali_pct']) ? (int) $data['tali_pct'] : 0;
        $galiPct = isset($data['gali_pct']) ? (int) $data['gali_pct'] : 0;
        return $taliLabel . ' ' . $taliPct . '% · ' . $galiLabel . ' ' . $galiPct . '% — मत दिनुहोस्';
    }
}

if (!function_exists('survey_get_social_share_data')) {
    function survey_get_social_share_data(array $data, $pageUrl, array $settings = array()) {
        require_once dirname(__DIR__) . '/feature_share.php';
        $url = survey_page_url($pageUrl);
        $title = survey_build_share_title($data);
        $message = survey_build_share_message($data, $pageUrl, $settings);
        $tweet = survey_build_share_tweet($data, $pageUrl);
        return feature_get_social_share_data($url, $title, $message, $tweet);
    }
}

if (!function_exists('survey_build_og_meta')) {
    function survey_build_og_meta(array $data, $pageUrl, array $settings = array()) {
        require_once dirname(__DIR__) . '/feature_share.php';
        $title = survey_build_share_title($data);
        $taliLabel = isset($data['tali_label']) ? $data['tali_label'] : 'ताली';
        $galiLabel = isset($data['gali_label']) ? $data['gali_label'] : 'गाली';
        $taliPct = isset($data['tali_pct']) ? (int) $data['tali_pct'] : 0;
        $galiPct = isset($data['gali_pct']) ? (int) $data['gali_pct'] : 0;
        $total = isset($data['total']) ? (int) $data['total'] : 0;
        $q = !empty($data['question']) ? survey_excerpt($data['question'], 100) : '';
        $desc = ($q !== '' ? $q . ' — ' : '') . $taliLabel . ' ' . $taliPct . '% · ' . $galiLabel . ' ' . $galiPct . '% (जम्मा ' . $total . ' मत)';
        return feature_build_og_meta($title, $desc, survey_page_url($pageUrl));
    }
}

if (!function_exists('survey_render_share_bar')) {
    function survey_render_share_bar(array $share, $idSuffix = '') {
        require_once dirname(__DIR__) . '/feature_share.php';
        $id = 'halchal-survey-share' . ($idSuffix !== '' ? '-' . preg_replace('/[^a-z0-9_-]/i', '', $idSuffix) : '');
        feature_render_share_bar($share, array(
            'id' => $id,
            'aria_label' => 'ताली–गाली नतिजा शेयर गर्नुहोस्',
            'subtitle' => 'नतिजा साथीहरूसँग पठाउनुहोस्',
            'data_attr' => 'survey-share',
        ));
    }
}
