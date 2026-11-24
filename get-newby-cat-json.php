<?php
/**
 * Mobile/API: news list by category (JSON).
 * GET/POST: cat_id, start (offset)
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/system/application_top.php';

$catid = (int) (isset($_REQUEST['cat_id']) ? $_REQUEST['cat_id'] : 0);
$start = (int) (isset($_REQUEST['start']) ? $_REQUEST['start'] : 0);

if ($catid < 1) {
    echo json_encode(array('news' => 'Invalid category'));
    exit;
}

echo $obj->getNewsByCatJson($catid, $start);
