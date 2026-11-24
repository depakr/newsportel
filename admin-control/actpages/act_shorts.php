<?php
if (!($previlage == 'All' || in_array(1, $arr_prev))) {
    $obj->redirect('?page=404');
}
$obj->ensureShortsTable();

if (isset($_GET['delete']) && (int) $_GET['delete'] > 0) {
    $id = (int) $_GET['delete'];
    $stmt = $obj->db->prepare('DELETE FROM ' . SHORTS . ' WHERE id = ?');
    $stmt->execute(array($id));
    Page_finder::set_message('Short deleted.', 'success');
    $obj->redirect('?page=shorts-list');
}

if (!isset($_POST['action'])) {
    $obj->redirect('?page=shorts-list');
}

$video_input = isset($_POST['video_input']) ? trim($_POST['video_input']) : '';
if ($video_input === '' && isset($_POST['youtube_input'])) {
    $video_input = trim($_POST['youtube_input']);
}
$platform_hint = isset($_POST['platform']) ? trim($_POST['platform']) : 'auto';
$parsed = Functions::parseShortVideoInput($video_input, $platform_hint);
$title = isset($_POST['title']) ? trim($_POST['title']) : '';
$sort_order = isset($_POST['sort_order']) ? (int) $_POST['sort_order'] : 0;
$is_active = !empty($_POST['is_active']) ? 1 : 0;

if ($parsed === null) {
    Page_finder::set_message('Invalid video URL. Use a full YouTube, TikTok, or Facebook video link.', 'error');
    $obj->redirect('?page=shorts-list' . (isset($_POST['id']) ? '&id=' . (int) $_POST['id'] : ''));
}

$manual_thumb = isset($_POST['thumb_url']) ? trim($_POST['thumb_url']) : '';
$thumb_url = $obj->resolveShortThumbUrl($parsed['platform'], $parsed['video_ref'], $manual_thumb);
if ($thumb_url === '' && $manual_thumb !== '' && filter_var($manual_thumb, FILTER_VALIDATE_URL)) {
    $thumb_url = $manual_thumb;
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
if ($_POST['action'] === 'edit' && $id > 0) {
    $stmt = $obj->db->prepare('UPDATE ' . SHORTS . ' SET platform = ?, youtube_id = ?, title = ?, thumb_url = ?, sort_order = ?, is_active = ? WHERE id = ?');
    $stmt->execute(array($parsed['platform'], $parsed['video_ref'], $title, $thumb_url, $sort_order, $is_active, $id));
    $msg = 'Short updated.';
    if ($thumb_url === '') {
        $msg .= ' Thumbnail could not be fetched — add a manual thumbnail URL or re-save after checking the video link.';
    }
    Page_finder::set_message($msg, $thumb_url === '' ? 'warning' : 'success');
} else {
    $stmt = $obj->db->prepare('INSERT INTO ' . SHORTS . ' (platform, youtube_id, title, thumb_url, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute(array($parsed['platform'], $parsed['video_ref'], $title, $thumb_url, $sort_order, $is_active));
    $msg = 'Short added.';
    if ($thumb_url === '') {
        $msg .= ' Thumbnail could not be fetched — add a manual thumbnail URL on edit.';
    }
    Page_finder::set_message($msg, $thumb_url === '' ? 'warning' : 'success');
}
$obj->redirect('?page=shorts-list');
