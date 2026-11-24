<?php
header('Content-Type: application/json; charset=utf-8');

if (!file_exists('../system/application_top.php')) {
    echo json_encode(array('success' => false, 'count' => 0));
    exit;
}
include '../system/application_top.php';

if (!isset($obj) || !$obj->isPwaEnabled()) {
    echo json_encode(array('success' => false, 'count' => 0));
    exit;
}

$platform = isset($_POST['platform']) ? (string) $_POST['platform'] : '';
$recorded = $obj->recordPwaInstall($platform);
$stats = $obj->getPwaInstallStats();

echo json_encode(array(
    'success' => true,
    'recorded' => $recorded,
    'count' => (int) $stats['total'],
));
