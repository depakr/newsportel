<?php
include '../../system/application_top.php';
$id = (int)(isset($_POST['authorid']) ? $_POST['authorid'] : 0);
$image = '';
if ($id > 0) {
    // Author (Our team) is u01user.uin
    $user = $obj->getDataByField('u01user', 'uin', $id);
    if ($user && is_array($user) && !empty($user['u01image'])) {
        $image = '<img src="' . htmlspecialchars(UPLOADS . 'users/thumbs/' . $user['u01image'], ENT_QUOTES, 'UTF-8') . '" class="img-rounded" alt="">';
    }
}
echo json_encode(array("image" => $image));