<?php
header('Content-Type: application/json; charset=utf-8');

if (!file_exists(__DIR__ . '/../system/application_top.php')) {
    echo json_encode(array('ok' => false, 'message' => 'Config not found'));
    exit;
}

require_once __DIR__ . '/../system/application_top.php';

if (!$obj->isMoodSurveyFrontendEnabled()) {
    echo json_encode(array('ok' => false, 'message' => 'सर्वेक्षण बन्द छ।'));
    exit;
}

$choice = isset($_POST['choice']) ? trim((string) $_POST['choice']) : '';
$result = $obj->castMoodSurveyVote($choice);

echo json_encode(array(
    'ok' => !empty($result['ok']),
    'message' => isset($result['message']) ? $result['message'] : '',
    'results' => isset($result['results']) ? $result['results'] : null,
    'voted' => !empty($result['voted']),
    'choice' => isset($result['choice']) ? $result['choice'] : '',
    'already' => !empty($result['already']),
), JSON_UNESCAPED_UNICODE);
