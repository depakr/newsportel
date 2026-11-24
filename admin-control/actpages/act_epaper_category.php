<?php
if ($previlage != 'All' && !in_array(1, $arr_prev)) {
    $obj->redirect('?page=404');
}

if (isset($_GET['delete']) && (int) $_GET['delete'] > 0) {
    $id = (int) $_GET['delete'];
    $obj->tbl = E_PAPER_CAT;
    $obj->cond = array('id' => $id);
    $obj->delete();
    Page_finder::set_message('Category deleted.', 'success');
    $obj->redirect('?page=epaper-category');
    exit;
}

if (!isset($_POST['action'])) {
    $obj->redirect('?page=epaper-category');
    exit;
}

$action = $_POST['action'] === 'edit' ? 'edit' : 'add';
$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$name = isset($_POST['name']) ? trim($_POST['name']) : '';
$slug = isset($_POST['slug']) ? trim(preg_replace('/[^a-z0-9\-]/', '-', strtolower($_POST['slug']))) : '';
if ($slug === '') $slug = preg_replace('/[^a-z0-9\-]/', '-', strtolower($name));
$sort_order = isset($_POST['sort_order']) ? (int) $_POST['sort_order'] : 0;
$show_in_nav = isset($_POST['show_in_nav']) && $_POST['show_in_nav'] === '1' ? 1 : 0;
$status = isset($_POST['status']) && $_POST['status'] === '1' ? 1 : 0;

$obj->tbl = E_PAPER_CAT;
$obj->val = array(
    'name' => $name,
    'slug' => $slug,
    'sort_order' => $sort_order,
    'show_in_nav' => $show_in_nav,
    'status' => $status
);

if ($action === 'edit' && $id > 0) {
    $obj->cond = array('id' => $id);
    $obj->update();
    Page_finder::set_message('Category updated.', 'success');
} else {
    $obj->insert();
    Page_finder::set_message('Category added.', 'success');
}
$obj->redirect('?page=epaper-category');
