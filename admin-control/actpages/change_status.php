<?php
include '../../system/application_top.php';

$id = (int) (isset($_POST['id']) ? $_POST['id'] : 0);
$value = (int) (isset($_POST['value']) ? $_POST['value'] : 0);
$table = isset($_POST['table']) ? $obj->StringInputCleaner($_POST['table']) : '';
$field = isset($_POST['field']) ? $obj->StringInputCleaner($_POST['field']) : '';
$tbl_type = isset($_POST['tbl_type']) ? $_POST['tbl_type'] : 'normal';

$allowedTables = array(
    'n01news' => array('featured', 'highlight', 'headline', 'n01draft', 'scheduled', 'flash', 'trend', 'live_status', 'show_title'),
    'n02news_cat' => array('menu', 'status'),
    'a01ad' => array('display_ad'),
    'tbl_news_cmnt' => array('status'),
);

if ($id < 1 || !isset($allowedTables[$table]) || !in_array($field, $allowedTables[$table], true)) {
    echo json_encode(array('status' => 0));
    exit;
}

$uid = ($tbl_type === 'category') ? 'cat01id' : 'uin';
if ($uid !== 'cat01id' && $uid !== 'uin') {
    echo json_encode(array('status' => 0));
    exit;
}

$sql = 'UPDATE ' . $table . ' SET `' . $field . '` = ? WHERE `' . $uid . '` = ?';
$stmt = $obj->db->prepare($sql);
$stmt->execute(array($value, $id));

$response = array(
    'status' => $stmt->rowCount() > 0 ? 1 : 0,
    'demoted' => array(),
    'featured_limit' => null,
);

if ($response['status'] === 1 && $table === 'n01news' && $field === 'featured' && $value === 1) {
    $response['demoted'] = $obj->enforceFeaturedNewsQueue($id);
    $response['featured_limit'] = $obj->getFeaturedNewsLimit();
}

echo json_encode($response);
