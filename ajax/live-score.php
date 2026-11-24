<?php
/**
 * Proxy for live cricket score. Reads API key from site settings, calls CricAPI, returns JSON.
 * GET: optional match_id= to force a specific match.
 * Server-side cache (50 sec) to reduce API hits within the free tier.
 */
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: public, max-age=30');

if (!file_exists(__DIR__ . '/../system/application_top.php')) {
    echo json_encode(array('success' => false, 'error' => 'Config not found'));
    exit;
}
include __DIR__ . '/../system/application_top.php';

if ($obj->getSiteSetting('live_score_show', '0') !== '1') {
    echo json_encode(array('success' => false, 'error' => 'Live score is disabled'));
    exit;
}

$api_key = $obj->getSiteSetting('live_score_cricapi_key', '');
if ($api_key === '') {
    echo json_encode(array('success' => false, 'error' => 'API key not set'));
    exit;
}

$match_id = isset($_GET['match_id']) ? trim($_GET['match_id']) : $obj->getSiteSetting('live_score_match_id', '');
$cache_ttl = 50;
$cache_dir = defined('APP_ROOT') ? APP_ROOT . DIRECTORY_SEPARATOR . 'cache' : __DIR__ . '/../cache';
$cache_file = $cache_dir . DIRECTORY_SEPARATOR . 'live_score_' . md5($api_key . '|' . $match_id) . '.json';

if (!is_dir($cache_dir)) {
    @mkdir($cache_dir, 0755, true);
}
if (is_file($cache_file) && (time() - filemtime($cache_file)) < $cache_ttl) {
    $cached = @file_get_contents($cache_file);
    if ($cached !== false) {
        echo $cached;
        exit;
    }
}

$url = 'https://api.cricapi.com/v1/currentMatches?apikey=' . urlencode($api_key) . '&offset=0';
$ch = curl_init($url);
curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15));
$res = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($res === false) {
    echo json_encode(array('success' => false, 'error' => 'API request failed'));
    exit;
}

$data = @json_decode($res, true);
$credits_left = isset($data['creditsLeft']) ? (int) $data['creditsLeft'] : null;

if (!is_array($data)) {
    echo json_encode(array('success' => false, 'error' => 'Invalid API response'));
    exit;
}

$matches = isset($data['data']) && is_array($data['data']) ? $data['data'] : array();

if (empty($matches)) {
    $display_opts = $obj->getSiteSetting('live_score_display_options', '{}');
    $display_opts = is_string($display_opts) ? @json_decode($display_opts, true) : array();
    if (!is_array($display_opts)) $display_opts = array();
    $auto_refresh = (int) $obj->getSiteSetting('live_score_auto_refresh', '60');
    $out = array(
        'success' => true,
        'display' => $display_opts,
        'autoRefresh' => $auto_refresh,
        'match' => null,
        'message' => 'No live match at the moment. Check back later.',
        'creditsLeft' => $credits_left
    );
    echo json_encode($out);
    @file_put_contents($cache_file, json_encode($out), LOCK_EX);
    exit;
}

$match = null;
if ($match_id !== '') {
    foreach ($matches as $m) {
        if (isset($m['id']) && (string) $m['id'] === (string) $match_id) {
            $match = $m;
            break;
        }
    }
}
if ($match === null) {
    $match = $matches[0];
}

$team1 = array('name' => '', 'short' => '', 'score' => '', 'overs' => '', 'img' => '');
$team2 = array('name' => '', 'short' => '', 'score' => '', 'overs' => '', 'img' => '');

if (!empty($match['teamInfo']) && is_array($match['teamInfo'])) {
    if (isset($match['teamInfo'][0])) {
        $team1['name'] = isset($match['teamInfo'][0]['name']) ? trim($match['teamInfo'][0]['name']) : '';
        $team1['short'] = isset($match['teamInfo'][0]['shortname']) ? trim($match['teamInfo'][0]['shortname']) : $team1['name'];
        $team1['img'] = isset($match['teamInfo'][0]['img']) ? trim($match['teamInfo'][0]['img']) : '';
    }
    if (isset($match['teamInfo'][1])) {
        $team2['name'] = isset($match['teamInfo'][1]['name']) ? trim($match['teamInfo'][1]['name']) : '';
        $team2['short'] = isset($match['teamInfo'][1]['shortname']) ? trim($match['teamInfo'][1]['shortname']) : $team2['name'];
        $team2['img'] = isset($match['teamInfo'][1]['img']) ? trim($match['teamInfo'][1]['img']) : '';
    }
}

$match_name = isset($match['name']) ? trim($match['name']) : '';
if ($match_name === '' && ($team1['name'] || $team2['name'])) {
    $match_name = $team1['name'] . ' vs ' . $team2['name'];
}

$scores = isset($match['score']) && is_array($match['score']) ? $match['score'] : array();
$parsed_innings = array();
foreach ($scores as $s) {
    $hint = '';
    $score_val = '';
    $overs_val = '';
    if (is_string($s)) {
        $hint = $s;
    } elseif (is_array($s)) {
        if (isset($s['r']) && array_key_exists('w', $s)) {
            $score_val = (string) $s['r'] . '/' . (string) $s['w'];
            if (isset($s['o']) && $s['o'] !== '' && $s['o'] !== null) {
                $overs_val = is_numeric($s['o'])
                    ? rtrim(rtrim(number_format((float) $s['o'], 1, '.', ''), '0'), '.')
                    : trim((string) $s['o']);
            }
        }
        if (!empty($s['inning']) && is_string($s['inning'])) {
            $hint = $s['inning'];
        } elseif (!empty($s['score']) && is_string($s['score'])) {
            $hint = $s['score'];
        }
    }
    if ($score_val === '' && $hint !== '') {
        if (preg_match('/(\d+\/\d+)\s*\(([^)]+)\)/', $hint, $m)) {
            $score_val = $m[1];
            $overs_val = trim($m[2]);
        } elseif (preg_match('/(\d+\/\d+)/', $hint, $m2)) {
            $score_val = $m2[1];
        }
    }
    if ($score_val === '') {
        continue;
    }
    $parsed_innings[] = array('score' => $score_val, 'overs' => $overs_val, 'hint' => $hint);
}
$assign_inning = function ($inning, &$team) {
    $team['score'] = $inning['score'];
    $team['overs'] = $inning['overs'];
};
$team_matches_hint = function ($hint, $team) {
    $hint_l = strtolower($hint);
    foreach (array($team['short'], $team['name']) as $label) {
        $label = trim(strtolower($label));
        if ($label !== '' && strpos($hint_l, $label) !== false) {
            return true;
        }
    }
    return false;
};
$unassigned = array();
foreach ($parsed_innings as $inning) {
    if ($team_matches_hint($inning['hint'], $team1) && $team1['score'] === '') {
        $assign_inning($inning, $team1);
    } elseif ($team_matches_hint($inning['hint'], $team2) && $team2['score'] === '') {
        $assign_inning($inning, $team2);
    } else {
        $unassigned[] = $inning;
    }
}
foreach ($unassigned as $inning) {
    if ($team1['score'] === '') {
        $assign_inning($inning, $team1);
    } elseif ($team2['score'] === '') {
        $assign_inning($inning, $team2);
    }
}

$status = isset($match['status']) ? trim($match['status']) : '';
$venue = isset($match['venue']) ? trim($match['venue']) : '';
$date_time_gmt = isset($match['dateTimeGMT']) ? trim($match['dateTimeGMT']) : '';
$match_started = !empty($match['matchStarted']);
$match_finished = !empty($match['matchEnded'])
    || (bool) preg_match('/\bwon\s+by\b|match\s+(drawn|tied|abandoned)|no\s+result/i', $status);

$display_opts = $obj->getSiteSetting('live_score_display_options', '{}');
$display_opts = is_string($display_opts) ? @json_decode($display_opts, true) : array();
if (!is_array($display_opts)) $display_opts = array();
$auto_refresh = (int) $obj->getSiteSetting('live_score_auto_refresh', '60');

$out = array(
    'success' => true,
    'display' => $display_opts,
    'autoRefresh' => $auto_refresh,
    'creditsLeft' => $credits_left,
    'match' => array(
        'id' => isset($match['id']) ? $match['id'] : '',
        'name' => $match_name,
        'venue' => $venue,
        'dateTimeGMT' => $date_time_gmt,
        'matchStarted' => $match_started,
        'matchFinished' => $match_finished,
        'team1' => $team1,
        'team2' => $team2,
        'score' => $scores,
        'status' => $status,
    )
);
$json = json_encode($out);
echo $json;
@file_put_contents($cache_file, $json, LOCK_EX);
