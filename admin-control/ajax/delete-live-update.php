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
$updateId = isset($_POST['update_id']) ? (int) $_POST['update_id'] : 0;
$clearAll = isset($_POST['clear_all']) && $_POST['clear_all'] === '1';

if ($newsId <= 0) {
    echo json_encode(array('success' => false, 'updates' => array()));
    exit;
}

$obj->ensureLiveNewsTables();

if ($clearAll) {
    $updates = $obj->deleteAllLiveNewsUpdates($newsId);
} elseif ($updateId > 0) {
    $updates = $obj->deleteLiveNewsUpdate($updateId, $newsId);
} else {
    $updates = $obj->getLiveNewsUpdates($newsId);
}

echo json_encode(array('success' => true, 'updates' => $updates));
