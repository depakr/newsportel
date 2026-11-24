<?php
/**
 * FIFA World Cup 2026 JSON proxy (worldcup26.ir). Cached ~60s.
 */
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: public, max-age=30');

if (!file_exists(__DIR__ . '/../system/application_top.php')) {
    echo json_encode(array('success' => false, 'error' => 'Config not found'));
    exit;
}
include __DIR__ . '/../system/application_top.php';
require_once __DIR__ . '/../inc/worldcup/worldcup_helpers.php';

if (!$obj->isWorldCupFrontendEnabled()) {
    echo json_encode(array('success' => false, 'error' => 'विश्वकप सुविधा बन्द छ'));
    exit;
}

$action = isset($_GET['action']) ? trim((string) $_GET['action']) : 'summary';
$ttl = max(30, min(300, (int) $obj->getSiteSetting('world_cup_cache_ttl', '60')));
$pinId = $obj->getSiteSetting('world_cup_pin_match_id', '');
$autoRefresh = max(0, (int) $obj->getSiteSetting('world_cup_auto_refresh', '60'));

$dataset = wc_load_dataset($ttl);
$games = $dataset['games'];
$groups = wc_build_groups_tables($dataset['groups_raw'], $dataset['teams_index']);

if ($action === 'full') {
    echo json_encode(array(
        'success' => true,
        'games' => $games,
        'groups' => $groups,
        'live' => wc_filter_live_games($games),
        'today' => wc_filter_today_games($games),
        'knockout' => wc_filter_knockout_games($games),
        'featured' => wc_pick_featured_game($games, $pinId),
        'autoRefresh' => $autoRefresh,
        'updated_at' => $dataset['updated_at'],
    ));
    exit;
}

if ($action === 'groups') {
    echo json_encode(array(
        'success' => true,
        'groups' => $groups,
        'updated_at' => $dataset['updated_at'],
    ));
    exit;
}

$featured = wc_pick_featured_game($games, $pinId);
echo json_encode(array(
    'success' => true,
    'featured' => $featured,
    'live' => wc_filter_live_games($games),
    'today' => wc_filter_today_games($games),
    'live_count' => count(wc_filter_live_games($games)),
    'today_count' => count(wc_filter_today_games($games)),
    'autoRefresh' => $autoRefresh,
    'updated_at' => $dataset['updated_at'],
));
