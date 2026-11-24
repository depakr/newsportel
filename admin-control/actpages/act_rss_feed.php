<?php
if ($previlage != 'All' && !in_array(1, $arr_prev)) {
    $obj->redirect('?page=404');
}

if (isset($_GET['delete']) && (int) $_GET['delete'] > 0) {
    $id = (int) $_GET['delete'];
    $row = $obj->getRssFeedById($id);
    if ($row) {
        $obj->tbl = RSS_FEEDS;
        $obj->cond = array('id' => $id);
        $obj->delete();
    }
    Page_finder::set_message('Rss feed deleted.', 'success');
    $obj->redirect('?page=rss-feeds');
    exit;
}

if (!isset($_POST['action'])) {
    $obj->redirect('?page=rss-feeds');
    exit;
}

$action = $_POST['action'] === 'edit' ? 'edit' : 'add';
$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$title = isset($_POST['title']) ? trim($_POST['title']) : '';
$feed_url = isset($_POST['feed_url']) ? trim($_POST['feed_url']) : '';
$site_url = isset($_POST['site_url']) ? trim($_POST['site_url']) : '';
$sort_order = isset($_POST['sort_order']) ? (int) $_POST['sort_order'] : 0;
$status = isset($_POST['status']) && $_POST['status'] === '1' ? 1 : 0;

$obj->tbl = RSS_FEEDS;
$obj->val = array(
    'title' => $title,
    'feed_url' => $feed_url,
    'site_url' => $site_url,
    'sort_order' => $sort_order,
    'status' => $status
);

if ($action === 'edit' && $id > 0) {
    $obj->cond = array('id' => $id);
    $obj->update();
    Page_finder::set_message('Rss feed updated.', 'success');
} else {
    $obj->insert();
    Page_finder::set_message('Rss feed added.', 'success');
}
$obj->redirect('?page=rss-feeds');
