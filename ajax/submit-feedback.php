<?php
header('Content-Type: application/json; charset=utf-8');

if (!file_exists('../system/application_top.php')) {
    echo json_encode(array('success' => false, 'message' => 'Config not found'));
    exit;
}
include '../system/application_top.php';
require_once dirname(__DIR__) . '/system/halchal_security.php';

if ($obj->getSiteSetting('feedback_enabled', '1') !== '1') {
    echo json_encode(array('success' => false, 'message' => 'Feedback is disabled.'));
    exit;
}

$news_id = isset($_POST['news_id']) ? (int) $_POST['news_id'] : 0;
$parent_id = isset($_POST['parent_id']) ? (int) $_POST['parent_id'] : 0;
$author_name = isset($_POST['author_name']) ? trim($_POST['author_name']) : '';
$author_email = isset($_POST['author_email']) ? trim($_POST['author_email']) : '';
$body = isset($_POST['body']) ? trim($_POST['body']) : '';

if ($news_id <= 0) {
    echo json_encode(array('success' => false, 'message' => 'Invalid news.'));
    exit;
}

if (Halchal_Security::isRecaptchaEnabledFor($obj, 'feedback')) {
    $rc = Halchal_Security::verifyRecaptchaV3(
        $obj,
        isset($_POST['g-recaptcha-response']) ? $_POST['g-recaptcha-response'] : '',
        'feedback'
    );
    if (!$rc['ok']) {
        echo json_encode(array('success' => false, 'message' => $rc['message']));
        exit;
    }
}

$result = $obj->addFeedback($news_id, $parent_id, $author_name, $author_email, $body);

if ($result['ok']) {
    echo json_encode(array('success' => true, 'id' => $result['id'], 'message' => 'Thank you for your feedback.'));
} else {
    echo json_encode(array('success' => false, 'message' => isset($result['msg']) ? $result['msg'] : 'Could not submit feedback.'));
}
