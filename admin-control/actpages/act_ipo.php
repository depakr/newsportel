<?php
if (!($previlage == 'All' || in_array(1, $arr_prev))) {
    $obj->redirect('?page=404');
}

$obj->ensureIpoTables();
$uploadBase = APP_ROOT . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'ipo';
$logoDir = $uploadBase . '/logo';
$pdfDir = $uploadBase . '/pdf';
if (!is_dir($logoDir)) {
    @mkdir($logoDir, 0777, true);
}
if (!is_dir($pdfDir)) {
    @mkdir($pdfDir, 0777, true);
}

if (isset($_GET['delete']) && (int) $_GET['delete'] > 0) {
    $id = (int) $_GET['delete'];
    $row = $obj->getIpoById($id);
    if ($row) {
        if (!empty($row['logo']) && is_file($logoDir . '/' . $row['logo'])) {
            @unlink($logoDir . '/' . $row['logo']);
        }
        if (!empty($row['prospectus_pdf']) && is_file($pdfDir . '/' . $row['prospectus_pdf'])) {
            @unlink($pdfDir . '/' . $row['prospectus_pdf']);
        }
        $stmt = $obj->db->prepare("DELETE FROM " . IPOS . " WHERE id = ?");
        $stmt->execute(array($id));
        Page_finder::set_message('IPO deleted successfully.', 'success');
    }
    $obj->redirect('?page=ipo-list');
}

if (!isset($_POST['action'])) {
    $obj->redirect('?page=ipo-list');
}

$company_name = isset($_POST['company_name']) ? trim($_POST['company_name']) : '';
$symbol = isset($_POST['symbol']) ? strtoupper(trim($_POST['symbol'])) : '';
$symbol = preg_replace('/[^A-Z0-9.\-]/', '', $symbol);
$units = isset($_POST['units']) ? (int) $_POST['units'] : 0;
$price = isset($_POST['price']) ? (float) $_POST['price'] : 0;
$opening_date = isset($_POST['opening_date']) ? trim($_POST['opening_date']) : '';
$closing_date = isset($_POST['closing_date']) ? trim($_POST['closing_date']) : '';
$status = isset($_POST['status']) ? trim($_POST['status']) : 'Upcoming';
$allowedStatus = array('Upcoming', 'Open', 'Closed', 'Allotted');
if (!in_array($status, $allowedStatus, true)) {
    $status = 'Upcoming';
}

if ($company_name === '' || $symbol === '' || $units <= 0 || $price <= 0 || $opening_date === '' || $closing_date === '') {
    Page_finder::set_message('Please fill all required fields.', 'error');
    $obj->redirect('?fol=form&page=add-ipo');
}
if (strtotime($closing_date) <= strtotime($opening_date)) {
    Page_finder::set_message('Closing date must be after opening date.', 'error');
    $obj->redirect('?fol=form&page=add-ipo');
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$existing = $id > 0 ? $obj->getIpoById($id) : array();

$logoName = isset($existing['logo']) ? $existing['logo'] : null;
if (isset($_FILES['logo']['error']) && $_FILES['logo']['error'] === 0) {
    $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, array('jpg', 'jpeg', 'png', 'webp', 'gif'), true)) {
        Page_finder::set_message('Logo must be an image file.', 'error');
        $obj->redirect('?fol=form&page=add-ipo' . ($id > 0 ? '&id=' . $id : ''));
    }
    $logoName = 'ipo_logo_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
    if (!move_uploaded_file($_FILES['logo']['tmp_name'], $logoDir . '/' . $logoName)) {
        Page_finder::set_message('Could not upload logo file.', 'error');
        $obj->redirect('?fol=form&page=add-ipo' . ($id > 0 ? '&id=' . $id : ''));
    }
}

$pdfName = isset($existing['prospectus_pdf']) ? $existing['prospectus_pdf'] : null;
if (isset($_FILES['prospectus_pdf']['error']) && $_FILES['prospectus_pdf']['error'] === 0) {
    $ext = strtolower(pathinfo($_FILES['prospectus_pdf']['name'], PATHINFO_EXTENSION));
    if ($ext !== 'pdf') {
        Page_finder::set_message('Prospectus must be a PDF file.', 'error');
        $obj->redirect('?fol=form&page=add-ipo' . ($id > 0 ? '&id=' . $id : ''));
    }
    $pdfName = 'ipo_prospectus_' . time() . '_' . mt_rand(1000, 9999) . '.pdf';
    if (!move_uploaded_file($_FILES['prospectus_pdf']['tmp_name'], $pdfDir . '/' . $pdfName)) {
        Page_finder::set_message('Could not upload prospectus PDF.', 'error');
        $obj->redirect('?fol=form&page=add-ipo' . ($id > 0 ? '&id=' . $id : ''));
    }
}

if ($_POST['action'] === 'edit' && $id > 0) {
    $stmt = $obj->db->prepare("UPDATE " . IPOS . " SET company_name=?, symbol=?, units=?, price=?, opening_date=?, closing_date=?, status=?, logo=?, prospectus_pdf=? WHERE id=?");
    $stmt->execute(array($company_name, $symbol, $units, $price, $opening_date, $closing_date, $status, $logoName, $pdfName, $id));
    Page_finder::set_message('IPO updated successfully.', 'success');
} else {
    $stmt = $obj->db->prepare("INSERT INTO " . IPOS . " (company_name, symbol, units, price, opening_date, closing_date, status, logo, prospectus_pdf, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute(array($company_name, $symbol, $units, $price, $opening_date, $closing_date, $status, $logoName, $pdfName, (int) $auth));
    $obj->sendIpoPushNotification(
        'New IPO Alert',
        $company_name . ' (' . $symbol . ') IPO is now listed.',
        rtrim(SITE_URL, '/') . '/ipo.php'
    );
    Page_finder::set_message('IPO added successfully.', 'success');
}

$obj->autoUpdateIpoStatuses();
$obj->redirect('?page=ipo-list');
?>
