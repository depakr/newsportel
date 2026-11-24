<?php
header('Content-Type: application/json; charset=utf-8');

$appTop = dirname(__DIR__) . '/../system/application_top.php';
if (!file_exists($appTop)) {
    echo json_encode(array('success' => false, 'updates' => array(), 'error' => 'config'));
    exit;
}
include $appTop;

if (!$usr->is_loggedin()) {
    echo json_encode(array('success' => false, 'updates' => array(), 'error' => 'login'));
    exit;
}
$auth = isset($_SESSION['authid']) ? (int) $_SESSION['authid'] : 0;
$previlage = $usrPrev->checkPrevilage($auth);
if ($previlage === 'All' || (is_string($previlage) && strtoupper(trim($previlage)) === 'ALL')) {
    $arr_prev = array(1, 2, 3, 4);
} else {
    $arr_prev = is_string($previlage) ? array_map('intval', array_filter(explode(',', $previlage))) : array();
}
if (!($previlage === 'All' || in_array(1, $arr_prev))) {
    echo json_encode(array('success' => false, 'updates' => array(), 'error' => 'permission'));
    exit;
}

$newsId = isset($_POST['news_id']) ? (int) $_POST['news_id'] : 0;
$updateText = isset($_POST['update_text']) ? trim($_POST['update_text']) : '';
$liveVideoUrl = isset($_POST['live_video_url']) ? trim($_POST['live_video_url']) : '';

if ($newsId <= 0) {
    echo json_encode(array('success' => false, 'updates' => array()));
    exit;
}

$obj->ensureLiveNewsTables();

if ($updateText !== '') {
    $updates = $obj->addLiveNewsUpdate($newsId, $updateText, $liveVideoUrl);
} else {
    if ($liveVideoUrl !== '') {
        $obj->setLiveVideoUrl($newsId, $liveVideoUrl);
    }
    $updates = $obj->getLiveNewsUpdates($newsId);
}

$obj->tbl = NEWS;
$obj->val = array('live_status' => 1, 'n01draft' => 0, 'scheduled' => 0);
$obj->cond = array('uin' => $newsId);
$obj->update();

echo json_encode(array('success' => true, 'updates' => $updates));
?>
