<?php
if (!isset($_SESSION['authid']) || $previlage != 'All') {
    $obj->redirect(ADMIN_URL);
    exit;
}
if (!isset($_POST['btn_live_score_settings'])) {
    $obj->redirect('?page=live-score-settings');
    exit;
}

$live_show = isset($_POST['live_score_show']) ? '1' : '0';
$prefer_nepal = isset($_POST['live_score_prefer_nepal']) ? '1' : '0';
$cricapi_key = isset($_POST['live_score_cricapi_key']) ? trim($_POST['live_score_cricapi_key']) : '';
$auto_refresh = isset($_POST['live_score_auto_refresh']) ? max(0, (int) $_POST['live_score_auto_refresh']) : 60;
$match_id = isset($_POST['live_score_match_id']) ? trim($_POST['live_score_match_id']) : '';
$series_title = isset($_POST['live_score_series_title']) ? trim($_POST['live_score_series_title']) : '';
$series_logo = isset($_POST['live_score_series_logo']) ? trim($_POST['live_score_series_logo']) : '';

$opts = array(
    'show_title' => isset($_POST['display_show_title']) ? 1 : 0,
    'show_date' => isset($_POST['display_show_date']) ? 1 : 0,
    'show_venue' => isset($_POST['display_show_venue']) ? 1 : 0,
    'show_live_badge' => isset($_POST['display_show_live_badge']) ? 1 : 0,
    'show_team1' => isset($_POST['display_show_team1']) ? 1 : 0,
    'show_team2' => isset($_POST['display_show_team2']) ? 1 : 0,
    'show_vs' => isset($_POST['display_show_vs']) ? 1 : 0,
    'show_refresh_btn' => isset($_POST['display_show_refresh_btn']) ? 1 : 0,
    'show_overs_balls' => isset($_POST['display_show_overs_balls']) ? 1 : 0,
    'show_bat_bowl' => isset($_POST['display_show_bat_bowl']) ? 1 : 0,
    'show_target' => isset($_POST['display_show_target']) ? 1 : 0,
);

$options = array(
    'live_score_show' => $live_show,
    'live_score_prefer_nepal' => $prefer_nepal,
    'live_score_cricapi_key' => $cricapi_key,
    'live_score_auto_refresh' => (string) $auto_refresh,
    'live_score_match_id' => $match_id,
    'live_score_series_title' => $series_title,
    'live_score_series_logo' => $series_logo,
    'live_score_display_options' => json_encode($opts),
);

if ($cricapi_key !== '') {
    $url = 'https://api.cricapi.com/v1/currentMatches?apikey=' . urlencode($cricapi_key) . '&offset=0';
    $ch = @curl_init($url);
    if ($ch) {
        curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15));
        $res = curl_exec($ch);
        curl_close($ch);
        if ($res) {
            $data = @json_decode($res, true);
            if (is_array($data)) {
                if (isset($data['creditsLeft'])) {
                    $options['live_score_credits_left'] = (string) (int) $data['creditsLeft'];
                }
                $options['live_score_matches_cache'] = isset($data['data']) && is_array($data['data']) ? json_encode($data['data']) : '[]';
            }
        }
    }
}

$current = $obj->getSiteSettings();
foreach (array('live_score_matches_cache', 'live_score_credits_left') as $k) {
    if (!isset($options[$k]) && isset($current[$k])) {
        $options[$k] = $current[$k];
    }
}
if (!isset($options['live_score_matches_cache'])) {
    $options['live_score_matches_cache'] = isset($current['live_score_matches_cache']) ? $current['live_score_matches_cache'] : '[]';
}

$obj->saveSiteSettings($options);
Page_finder::set_message('Live Score settings saved successfully.', 'success');
$obj->redirect('?page=live-score-settings');
