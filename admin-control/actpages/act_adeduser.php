<?php

$msg = '';
$url = '?page=user';
$msgType = 'success'; // success or error – used for site-style notification

//print_r($_POST);die();
if (isset($_FILES['image']['error']) && $_FILES['image']['error'] == 0) {
    $config['directory'] = '../uploads/users/';
    $config['thumb_width'] = 100;
    $config['thumb_height'] = 100;
    $image_obj = ImageManipulation::generateClass($config);
    $imageResult = $image_obj->upload_image($_FILES['image']);
} else {
    $imageResult = isset($_POST['image']) ? $_POST['image'] : '';
}

$authen = '';
if (isset($_POST['auth']) && is_array($_POST['auth'])) {
    $authen = implode(',', array_map('intval', $_POST['auth']));
}
$role_id = isset($_POST['role']) ? (int) $_POST['role'] : 0;
$role_type = $obj->getProfCatRoleType($role_id);
$role_perm = $obj->getProfCatPermissions($role_id);
if ($role_type === 'super_admin' && $previlage !== 'All') {
    $role_type = 'admin';
    $role_perm = $authen !== '' ? $obj->normalizePermissionString($authen) : '1,2,3,4,5,6,7';
}
// Prefer role-defined permissions; allow checkbox override when provided.
if ($role_type === 'super_admin' || $role_perm === 'All') {
    $prev = 'All';
} elseif ($authen !== '') {
    $prev = $obj->normalizePermissionString($authen);
} else {
    $prev = $role_perm;
}
$username = $_POST['username'];
if ($_POST['action'] == 'edit') {
    $userId = (int) $_POST['id'];
    $existing = $obj->getDataByField("u01user", "uin", $userId);
    if (is_array($existing) && isset($existing['auth']) && $existing['auth'] === 'All') {
        $prev = 'All';
        $role_for_save = isset($existing['role']) ? $existing['role'] : (isset($_POST['role']) ? $_POST['role'] : '');
    } else {
        $role_for_save = isset($_POST['role']) ? $_POST['role'] : '';
    }

    $obj->tbl = "u01user";
    $obj->val = array("u01username" => $username,
        "u01fullname" => $_POST['fullname'],
        "u01email" => $_POST['email'],
        "u01contact" => isset($_POST['contact']) ? $_POST['contact'] : '',
        "role" => $role_for_save,
        "our_team" => isset($_POST['our_team']) ? $_POST['our_team'] : '0',
        "u01address" => isset($_POST['address']) ? $_POST['address'] : '',
        "auth" => $prev,
        "status" => (isset($_POST['status']) && $_POST['status'] === '0') ? 0 : 1
    );
    if ($imageResult != "") {
        $obj->val['u01image'] = $imageResult;
    }
    $newPass = isset($_POST['new_password']) ? trim($_POST['new_password']) : '';
    if ($newPass !== '' && isset($_POST['confirm_password']) && trim($_POST['confirm_password']) === $newPass) {
        $obj->val['u01password'] = $usr->hashed_password($newPass);
    }
    $obj->cond = array("uin" => $userId);
    $obj->update();

        $msg = "User Information successfully updated";
    $url = "?page=authors";
} else {

    $username = $obj->StringInputCleaner($_POST['username']);
    $password = $usr->hashed_password($obj->StringInputCleaner($_POST['password']));

    $resultUser = $obj->db->query("select * from u01user where u01username = " . $obj->db->quote($username));
    if ($resultUser->rowCount() > 0) {
         $userError = 1;
    }

    $resultEmail = $obj->db->query("select * from u01user where u01email = " . $obj->db->quote(isset($_POST['email']) ? $_POST['email'] : ''));
    if ($resultEmail && $resultEmail->rowCount() > 0) {
         $emailError = 1;
    }
    if (!isset($userError) && !isset($emailError)) {

        $obj->tbl = "u01user";
        $obj->val = array("u01username" => $username,
            "u01fullname" => $_POST['fullname'],
            "u01password" => $password,
            "u01email" => $_POST['email'],
            "u01contact" => isset($_POST['contact']) ? $_POST['contact'] : '',
            "role" => isset($_POST['role']) ? $_POST['role'] : '',
            "auth" => $prev,
            "our_team" => isset($_POST['our_team']) ? $_POST['our_team'] : '1',
            "u01address" => isset($_POST['address']) ? $_POST['address'] : '',
            "u01image" => $imageResult,
            "status" => (isset($_POST['status']) && $_POST['status'] === '0') ? 0 : 1
        );
        $id = $obj->insert();
        $msg .= "User Successfully Added";
        $url = "?page=authors";
    } else {
        $msgType = 'error';
        $msg = "";
        if (isset($userError) && $userError == 1) {
            $msg .= "Username Already Taken.";
        }
        if (isset($emailError) && $emailError == 1) {
            $msg .= " Email Already Taken.";
        }
        $url = "?fol=form&page=add-user";
    }
   
    
}

if (isset($_GET['delete']) && $_GET['delete'] != '') {
    $msg = '';
    $id = (int) $_GET['delete'];
    if ($id <= 2) {
        $msgType = 'error';
        $msg = 'Cannot delete system users.';
        $url = '?page=user';
    } else {
    $get_row = $obj->getDataByField("u01user", 'uin', $id);
 if($get_row['u01image']!=""){
   $image = UPLOADS.'users/'.$get_row['u01image'];   
   $thumb = NEWS_IMAGE.'thumbs/'.$get_row['u01image'];
   
   unlink($image);   
   unlink($thumb);
 }
 
 $obj->tbl = "u01user";;
 $obj->cond = array('uin'=>$id);
 $obj->delete();
 
 $msg .= "User Successfully Deleted";
 $url = '?page=user';
}
}

if ($msg !== '') {
    Page_finder::set_message($msg, $msgType);
}
$obj->redirect($url);

?>