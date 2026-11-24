<?php
if ($previlage != 'All' && !in_array(1, $arr_prev)) {
    $obj->redirect('?page=404');
}

$uploadDir = dirname(dirname(dirname(__FILE__))) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'epaper' . DIRECTORY_SEPARATOR;
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0755, true);
}

if (isset($_GET['delete']) && (int) $_GET['delete'] > 0) {
    $id = (int) $_GET['delete'];
    $row = $obj->getEpaperById($id);
    if ($row) {
        if (!empty($row['image']) && is_file($uploadDir . $row['image'])) @unlink($uploadDir . $row['image']);
        if (!empty($row['pdf_path']) && is_file($uploadDir . $row['pdf_path'])) @unlink($uploadDir . $row['pdf_path']);
        $obj->tbl = E_PAPER;
        $obj->cond = array('id' => $id);
        $obj->delete();
    }
    Page_finder::set_message('E-Paper deleted.', 'success');
    $obj->redirect('?page=epaper-list');
    exit;
}

if (!isset($_POST['action'])) {
    $obj->redirect('?page=epaper-list');
    exit;
}

$action = $_POST['action'] === 'edit' ? 'edit' : 'add';
$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$name = isset($_POST['name']) ? trim($_POST['name']) : '';
$category_id = isset($_POST['category_id']) ? (int) $_POST['category_id'] : 0;
$status = isset($_POST['status']) && $_POST['status'] === '1' ? 1 : 0;

$imagePath = '';
$pdfPath = '';

if ($action === 'edit' && $id > 0) {
    $row = $obj->getEpaperById($id);
    if ($row) {
        $imagePath = $row['image'];
        $pdfPath = $row['pdf_path'];
    }
}

if (isset($_FILES['image']['error']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, array('jpg', 'jpeg', 'png', 'gif', 'webp'))) {
        $newName = 'epaper_' . time() . '_' . mt_rand(100, 999) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
        if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $newName)) {
            if ($imagePath && is_file($uploadDir . $imagePath)) @unlink($uploadDir . $imagePath);
            $imagePath = $newName;
        }
    }
}

if (isset($_FILES['pdf_file']['error']) && $_FILES['pdf_file']['error'] === UPLOAD_ERR_OK) {
    $ext = strtolower(pathinfo($_FILES['pdf_file']['name'], PATHINFO_EXTENSION));
    if ($ext === 'pdf') {
        $newName = 'epaper_' . time() . '_' . mt_rand(100, 999) . '.pdf';
        if (move_uploaded_file($_FILES['pdf_file']['tmp_name'], $uploadDir . $newName)) {
            if ($pdfPath && is_file($uploadDir . $pdfPath)) @unlink($uploadDir . $pdfPath);
            $pdfPath = $newName;
        }
    }
}

$obj->tbl = E_PAPER;
$obj->val = array(
    'category_id' => $category_id,
    'name' => $name,
    'image' => $imagePath,
    'pdf_path' => $pdfPath,
    'status' => $status
);

if ($action === 'edit' && $id > 0) {
    $obj->cond = array('id' => $id);
    $obj->update();
    Page_finder::set_message('E-Paper updated.', 'success');
} else {
    $obj->insert();
    Page_finder::set_message('E-Paper added.', 'success');
}
$obj->redirect('?page=epaper-list');
