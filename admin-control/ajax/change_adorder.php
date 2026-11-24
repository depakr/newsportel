<?php
include '../../system/application_top.php';

$id = (int) (isset($_POST['id']) ? $_POST['id'] : 0);
$value = (int) (isset($_POST['value']) ? $_POST['value'] : 0);
$table = isset($_POST['table']) ? $obj->StringInputCleaner($_POST['table']) : '';
$field = isset($_POST['field']) ? $obj->StringInputCleaner($_POST['field']) : '';
$tblType = isset($_POST['tbl_type']) ? (string) $_POST['tbl_type'] : 'normal';

$allowed = array(
    'a01ad' => array('field' => 'position', 'uid' => 'uin'),
    'n02news_cat' => array('field' => 'menu_order', 'uid' => 'cat01id'),
);

if ($id < 1 || !isset($allowed[$table]) || $field !== $allowed[$table]['field']) {
    echo json_encode(array('status' => 0));
    exit;
}

$uid = ($tblType === 'category') ? 'cat01id' : 'uin';
if ($uid !== $allowed[$table]['uid']) {
    echo json_encode(array('status' => 0));
    exit;
}

$sql = 'UPDATE `' . $table . '` SET `' . $field . '` = ? WHERE `' . $uid . '` = ?';
$stmt = $obj->db->prepare($sql);
$stmt->execute(array($value, $id));
echo json_encode(array('status' => $stmt->rowCount() > 0 ? 1 : 0));
