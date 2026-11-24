<?php
/**
 * CKEditor / admin editor image upload.
 * - ajax=1 → JSON { uploaded, url } or { uploaded:0, error }
 * - else → CKEditor callFunction (legacy Upload tab)
 */
if (session_id() === '') {
    session_start();
}

require_once dirname(__FILE__) . '/../../../system/config.php';

$funcNum = isset($_GET['CKEditorFuncNum']) ? (int) $_GET['CKEditorFuncNum'] : 0;
$isAjax = !empty($_GET['ajax']) || !empty($_POST['ajax']);

function halchal_ckeditor_upload_response($funcNum, $url, $message) {
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    $url = str_replace(array('\\', "'"), array('/', "\\'"), (string) $url);
    $message = str_replace(array('\\', "'", "\n", "\r"), array('/', "\\'", ' ', ' '), (string) $message);
    echo '<script type="text/javascript">window.parent.CKEDITOR.tools.callFunction('
        . (int) $funcNum . ", '" . $url . "', '" . $message . "');</script>";
    exit;
}

function halchal_ckeditor_upload_json($url, $error) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    if ($error !== '') {
        echo json_encode(array('uploaded' => 0, 'error' => $error));
    } else {
        echo json_encode(array('uploaded' => 1, 'url' => $url));
    }
    exit;
}

function halchal_ckeditor_upload_fail($funcNum, $isAjax, $message) {
    if ($isAjax) {
        halchal_ckeditor_upload_json('', $message);
    }
    halchal_ckeditor_upload_response($funcNum, '', $message);
}

if (empty($_SESSION['authid'])) {
    halchal_ckeditor_upload_fail($funcNum, $isAjax, 'Please log in to admin first.');
}

if (!isset($_FILES['upload']) || !is_uploaded_file($_FILES['upload']['tmp_name'])) {
    halchal_ckeditor_upload_fail($funcNum, $isAjax, 'No file received.');
}

$file = $_FILES['upload'];
if ($file['error'] !== UPLOAD_ERR_OK) {
    halchal_ckeditor_upload_fail($funcNum, $isAjax, 'Upload error code ' . (int) $file['error']);
}

$uploadKind = isset($_GET['kind']) ? strtolower((string) $_GET['kind']) : 'image';
$allowedImages = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp');
$allowedDocs = array('pdf');
$origName = isset($file['name']) ? (string) $file['name'] : 'file.bin';
$ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

if ($uploadKind === 'pdf') {
    if (!in_array($ext, $allowedDocs, true)) {
        halchal_ckeditor_upload_fail($funcNum, $isAjax, 'Only PDF files are allowed.');
    }
} else {
    if (!in_array($ext, $allowedImages, true)) {
        halchal_ckeditor_upload_fail($funcNum, $isAjax, 'Image type not allowed.');
    }
    $info = @getimagesize($file['tmp_name']);
    if ($info === false) {
        halchal_ckeditor_upload_fail($funcNum, $isAjax, 'Not a valid image.');
    }
}

$subdir = 'files/';
if (!empty($_GET['fldr'])) {
    $fldr = trim((string) $_GET['fldr'], '/');
    if (preg_match('/^[a-zA-Z0-9_\-]+(\/[a-zA-Z0-9_\-]+)*$/', $fldr)) {
        $subdir = $fldr . '/';
    }
}

$baseDir = dirname(__FILE__) . '/../../../uploads/news/';
$targetDir = $baseDir . str_replace('/', DIRECTORY_SEPARATOR, $subdir);
if (!is_dir($targetDir)) {
    @mkdir($targetDir, 0755, true);
}
if (!is_dir($targetDir)) {
    halchal_ckeditor_upload_fail($funcNum, $isAjax, 'Cannot create upload folder.');
}

$base = preg_replace('/[^a-zA-Z0-9._-]+/', '-', pathinfo($origName, PATHINFO_FILENAME));
if ($base === '' || $base === '-') {
    $base = 'img';
}
$filename = substr($base, 0, 80) . '_' . time() . '.' . $ext;
$dest = $targetDir . $filename;

if (!@move_uploaded_file($file['tmp_name'], $dest)) {
    halchal_ckeditor_upload_fail($funcNum, $isAjax, 'Could not save file on server.');
}

$publicUrl = rtrim(SITE_URL, '/') . '/uploads/news/' . $subdir . str_replace('%2F', '/', rawurlencode($filename));

if ($isAjax) {
    halchal_ckeditor_upload_json($publicUrl, '');
}
halchal_ckeditor_upload_response($funcNum, $publicUrl, '');
