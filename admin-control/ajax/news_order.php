<?php

include '../../system/application_top.php';

$listOrder = isset($_POST['list_order']) ? (string) $_POST['list_order'] : '';
$list = array_filter(array_map('intval', explode(',', $listOrder)));
if (empty($list)) {
    exit;
}

$stmt = $obj->db->prepare('UPDATE n01news SET news_order = ? WHERE uin = ?');
$i = 1;
foreach ($list as $newsId) {
    if ($newsId < 1) {
        continue;
    }
    $stmt->execute(array($i, $newsId));
    $i++;
}
