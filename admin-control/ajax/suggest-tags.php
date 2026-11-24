<?php
/**
 * Returns suggested tags from title, shortdesc, content. Used by Add News "Suggest tags" button.
 */
header('Content-Type: application/json; charset=UTF-8');
include __DIR__ . '/../../system/application_top.php';
if (!isset($usr) || !$usr->is_loggedin()) {
    echo json_encode(array('suggested' => '', 'error' => 'Not logged in'));
    exit;
}
$title = isset($_POST['title']) ? trim($_POST['title']) : '';
$shortdesc = isset($_POST['shortdesc']) ? trim($_POST['shortdesc']) : '';
$content = isset($_POST['content']) ? trim($_POST['content']) : '';
$existing = isset($_POST['keyword']) ? trim($_POST['keyword']) : '';
$suggested = $obj->suggestTagsFromContent($title, $shortdesc, $content, $existing);
echo json_encode(array('suggested' => $suggested));
