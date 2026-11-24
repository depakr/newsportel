<?php
if (!($previlage == 'All' || in_array(1, $arr_prev))) {
    $obj->redirect('?page=404');
}
$obj->ensureIpoTables();

if (isset($_GET['delete']) && (int) $_GET['delete'] > 0) {
    $id = (int) $_GET['delete'];
    try {
        $st = $obj->db->prepare("DELETE FROM " . IPO_RESULTS . " WHERE id=?");
        $st->execute(array($id));
        Page_finder::set_message('Result row deleted.', 'success');
    } catch (Exception $e) {
        Page_finder::set_message('Could not delete result row.', 'error');
    }
    $obj->redirect('?page=ipo-results');
}

if (!isset($_POST['action'])) {
    $obj->redirect('?page=ipo-results');
}

if ($_POST['action'] === 'single_add') {
    $ipo_id = isset($_POST['ipo_id']) ? (int) $_POST['ipo_id'] : 0;
    $boid = isset($_POST['boid']) ? preg_replace('/\D+/', '', $_POST['boid']) : '';
    $result_status = isset($_POST['result_status']) ? trim($_POST['result_status']) : 'Not Allotted';
    $allotted_units = isset($_POST['allotted_units']) ? (int) $_POST['allotted_units'] : 0;
    if ($ipo_id <= 0 || strlen($boid) !== 16) {
        Page_finder::set_message('Please provide valid IPO and 16-digit BOID.', 'error');
        $obj->redirect('?fol=form&page=add-ipo-result');
    }
    $ipoExists = false;
    try {
        $chk = $obj->db->prepare("SELECT id FROM " . IPOS . " WHERE id=? LIMIT 1");
        $chk->execute(array($ipo_id));
        $ipoExists = (bool) $chk->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {}
    if (!$ipoExists) {
        Page_finder::set_message('Selected IPO does not exist.', 'error');
        $obj->redirect('?fol=form&page=add-ipo-result');
    }
    if (!in_array($result_status, array('Allotted', 'Not Allotted'), true)) {
        $result_status = 'Not Allotted';
    }
    if ($result_status === 'Not Allotted') {
        $allotted_units = 0;
    }
    try {
        $st = $obj->db->prepare("INSERT INTO " . IPO_RESULTS . " (ipo_id, boid, allotted_units, result_status) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE allotted_units=VALUES(allotted_units), result_status=VALUES(result_status)");
        $st->execute(array($ipo_id, $boid, $allotted_units, $result_status));
        Page_finder::set_message('IPO result saved.', 'success');
    } catch (Exception $e) {
        Page_finder::set_message('Could not save IPO result.', 'error');
    }
    $obj->redirect('?page=ipo-results');
}

if ($_POST['action'] === 'bulk_import') {
    if (!isset($_FILES['csv_file']['error']) || $_FILES['csv_file']['error'] !== 0) {
        Page_finder::set_message('Please upload a valid CSV file.', 'error');
        $obj->redirect('?fol=form&page=add-ipo-result');
    }
    $tmp = $_FILES['csv_file']['tmp_name'];
    $fp = @fopen($tmp, 'r');
    if (!$fp) {
        Page_finder::set_message('Could not read uploaded CSV.', 'error');
        $obj->redirect('?fol=form&page=add-ipo-result');
    }
    $count = 0;
    $line = 0;
    $ipoMap = array();
    try {
        $allIpo = $obj->db->query("SELECT id FROM " . IPOS)->fetchAll(PDO::FETCH_ASSOC);
        foreach ($allIpo as $ii) {
            $ipoMap[(int) $ii['id']] = true;
        }
    } catch (Exception $e) {}
    while (($row = fgetcsv($fp)) !== false) {
        $line++;
        if (count($row) < 4) {
            continue;
        }
        $col0 = trim((string) $row[0]);
        // Skip optional CSV header row like: ipo_id,boid,result_status,allotted_units
        if ($line === 1 && !is_numeric($col0)) {
            continue;
        }
        $ipo_id = (int) $col0;
        $boid = preg_replace('/\D+/', '', (string) $row[1]);
        $result_status = trim((string) $row[2]);
        $allotted_units = (int) trim((string) $row[3]);

        if ($ipo_id <= 0 || strlen($boid) !== 16 || !isset($ipoMap[$ipo_id])) {
            continue;
        }
        if (!in_array($result_status, array('Allotted', 'Not Allotted'), true)) {
            continue;
        }
        if ($result_status === 'Not Allotted') {
            $allotted_units = 0;
        }
        try {
            $st = $obj->db->prepare("INSERT INTO " . IPO_RESULTS . " (ipo_id, boid, allotted_units, result_status) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE allotted_units=VALUES(allotted_units), result_status=VALUES(result_status)");
            $st->execute(array($ipo_id, $boid, $allotted_units, $result_status));
            $count++;
        } catch (Exception $e) {
        }
    }
    fclose($fp);
    Page_finder::set_message('CSV import completed. Rows processed: ' . (int) $count, 'success');
    $obj->redirect('?page=ipo-results');
}

$obj->redirect('?page=ipo-results');
?>
