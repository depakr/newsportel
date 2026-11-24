<?php
if ($previlage != 'All' && !in_array(3, $arr_prev)) {
    $obj->redirect('?page=404');
    exit;
}

$root = defined('APP_ROOT') ? rtrim(APP_ROOT, DIRECTORY_SEPARATOR) : dirname(dirname(dirname(__DIR__)));
$uploads_dir = $root . DIRECTORY_SEPARATOR . 'uploads';
$trashed = 0;
$errors = 0;

function mediaTrashDeleteFile($uploads_dir, $rel, &$trashed, &$errors)
{
    $rel = trim(str_replace('\\', '/', $rel));
    if ($rel === '' || strpos($rel, '..') !== false) {
        return;
    }
    $allowed = (strpos($rel, 'news/images/') === 0)
        || (strpos($rel, 'epaper/') === 0);
    if (!$allowed || strpos($rel, '/thumbs/') !== false) {
        return;
    }
    $full = $uploads_dir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
    if (is_file($full) && @unlink($full)) {
        $trashed++;
    } elseif (is_file($full)) {
        $errors++;
    }
    if (strpos($rel, 'news/images/') === 0) {
        $base = basename($rel);
        $thumbRel = 'news/images/thumbs/' . $base;
        $thumbFull = $uploads_dir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $thumbRel);
        if (is_file($thumbFull)) {
            @unlink($thumbFull);
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['media_paths']) && is_array($_POST['media_paths'])) {
    foreach ($_POST['media_paths'] as $rel) {
        mediaTrashDeleteFile($uploads_dir, $rel, $trashed, $errors);
    }
}

if ($trashed > 0) {
    Page_finder::set_message(
        $trashed . ' media file(s) trashed.' . ($errors > 0 ? ' ' . $errors . ' could not be removed.' : ''),
        'success'
    );
} elseif ($errors > 0) {
    Page_finder::set_message('Could not trash selected files.', 'danger');
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Page_finder::set_message('No files were selected.', 'warning');
}

$redirect = '?page=media-library';
$sort = isset($_POST['redirect_sort']) ? (string) $_POST['redirect_sort'] : '';
$folder = isset($_POST['redirect_folder']) ? (string) $_POST['redirect_folder'] : '';
$q = isset($_POST['redirect_q']) ? (string) $_POST['redirect_q'] : '';
if ($sort !== '') {
    $redirect .= '&sort=' . rawurlencode($sort);
}
if ($folder !== '') {
    $redirect .= '&folder=' . rawurlencode($folder);
}
if ($q !== '') {
    $redirect .= '&q=' . rawurlencode($q);
}
$obj->redirect($redirect);
