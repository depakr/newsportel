<?php
header('Content-Type: application/json; charset=utf-8');

if (!file_exists('../system/application_top.php')) {
    echo json_encode(array('success' => false, 'count' => 0));
    exit;
}
include '../system/application_top.php';

$newsId = isset($_POST['news_id']) ? (int) $_POST['news_id'] : 0;
if ($newsId <= 0) {
    echo json_encode(array('success' => false, 'count' => 0));
    exit;
}

$count = $obj->incrementNewsShareCount($newsId);
echo json_encode(array('success' => true, 'count' => $count));
?>
