<?php
header('Content-Type: application/json; charset=utf-8');
include '../system/application_top.php';

if (!$obj->isFinancialManagerFrontendEnabled()) {
    echo json_encode(array('ok' => false, 'message' => 'IPO features are disabled.'));
    exit;
}

$boid = isset($_POST['boid']) ? $_POST['boid'] : '';
$result = $obj->checkIpoResultByBoid($boid);

echo json_encode(array(
    'ok' => !empty($result['ok']),
    'message' => isset($result['msg']) ? $result['msg'] : 'Unknown response.'
));
?>
