<?php
/**
 * JSON search for admin "Insert related news" picker in news content editor.
 */
header('Content-Type: application/json; charset=UTF-8');
include __DIR__ . '/../../system/application_top.php';

if (!isset($usr) || !$usr->is_loggedin()) {
    echo json_encode(array('ok' => false, 'error' => 'Not logged in', 'items' => array()));
    exit;
}

$query = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$excludeId = isset($_GET['exclude_id']) ? (int) $_GET['exclude_id'] : 0;
$limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 20;

$items = $obj->searchNewsForRelatedPicker($query, $excludeId, $limit);

echo json_encode(array(
    'ok' => true,
    'items' => $items,
), JSON_UNESCAPED_UNICODE);
