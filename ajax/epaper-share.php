<?php
include_once __DIR__ . '/../system/application_top.php';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id > 0 && isset($obj)) {
    $obj->incrementEpaperShareCount($id);
}
header('Content-Type: application/json');
echo json_encode(array('ok' => 1));
