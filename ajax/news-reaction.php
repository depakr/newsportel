<?php
if (!file_exists('../system/application_top.php')) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array('success' => false, 'message' => 'Config not found'));
    exit;
}
include '../system/application_top.php';
header('Content-Type: application/json; charset=utf-8');

$newsId = isset($_POST['news_id']) ? (int) $_POST['news_id'] : 0;
$type = isset($_POST['type']) ? trim($_POST['type']) : '';
$allowed = array('good', 'bad', 'neutral', 'angry');
if ($newsId <= 0 || !in_array($type, $allowed, true)) {
    echo json_encode(array('success' => false, 'message' => 'Invalid request'));
    exit;
}

if (!isset($_SESSION['news_reactions'])) {
    $_SESSION['news_reactions'] = array();
}
if (isset($_SESSION['news_reactions'][$newsId])) {
    $reactions = $obj->getNewsReactions($newsId);
} else {
    $reactions = $obj->addNewsReaction($newsId, $type);
    $_SESSION['news_reactions'][$newsId] = $type;
}

$total = (int) $reactions['total'];
$calcPct = function ($count, $total) {
    if ($total <= 0) return 0;
    return (int) round(($count * 100) / $total);
};

echo json_encode(array(
    'success' => true,
    'good' => (int) $reactions['good'],
    'bad' => (int) $reactions['bad'],
    'neutral' => (int) $reactions['neutral'],
    'angry' => (int) $reactions['angry'],
    'total' => $total,
    'good_pct' => $calcPct($reactions['good'], $total),
    'bad_pct' => $calcPct($reactions['bad'], $total),
    'neutral_pct' => $calcPct($reactions['neutral'], $total),
    'angry_pct' => $calcPct($reactions['angry'], $total)
));
