<?php
include '../../system/application_top.php';

$searchid = $obj->StringInputCleaner(isset($_POST['value']) ? $_POST['value'] : '');
$table = $obj->StringInputCleaner(isset($_POST['tbl']) ? $_POST['tbl'] : '');
$field = $obj->StringInputCleaner(isset($_POST['field']) ? $_POST['field'] : '');

$allowed = array(
    NEWS => array('n01title', 'n01desc', 'posted_by'),
    NEWS_CAT => array('cat01category', 'cat01desc'),
    'u01user' => array('u01fullname', 'u01email'),
    'p01pages' => array('cat01category', 'p01desc'),
);

if ($searchid === '' || !isset($allowed[$table]) || !in_array($field, $allowed[$table], true)) {
    exit;
}

$sql = 'SELECT * FROM `' . str_replace('`', '', $table) . '` WHERE `' . str_replace('`', '', $field) . '` LIKE ? LIMIT 50';
$stmt = $obj->db->prepare($sql);
$stmt->execute(array('%' . $searchid . '%'));
