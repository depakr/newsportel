<?php
/**
 * Cron/helper: publish scheduled news when mytime <= now.
 */
include '../../system/application_top.php';

$curDate = date('Y-m-d H:i:s');
$res_true_date = $obj->select(NEWS, '*', array('scheduled' => 1));

if (!$res_true_date || $res_true_date->rowCount() < 1) {
    exit;
}

while ($row_true_data = $res_true_date->fetch(PDO::FETCH_ASSOC)) {
    $scheduled_date = $row_true_data['mytime'];
    if ($scheduled_date <= $curDate) {
        $obj->table_name = NEWS;
        $obj->val = array('scheduled' => 0);
        $obj->cond = array('uin' => $row_true_data['uin']);
        $obj->update();
        $obj->maybePostNewsToFacebook((int) $row_true_data['uin']);
    }
}
