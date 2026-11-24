<?php
if ($previlage == 'All' || (isset($arr_prev) && in_array(2, $arr_prev))) {
} else {
    $obj->redirect('?page=404');
}

if (!isset($_POST['action']) && !(isset($_GET['delete']) && $_GET['delete'] != '')) {
    $obj->redirect('?page=advertisement&cid=1');
}

$imageResult = isset($_POST['image']) ? $_POST['image'] : '';
if (isset($_FILES['image']['error']) && $_FILES['image']['error'] == 0) {
    $config['directory'] = '../uploads/advertise/';
    $image_obj = ImageManipulation::generateClass($config);
    $imageResult = $image_obj->upload_advertisement_original($_FILES['image']);
    if ($imageResult === '') {
        Page_finder::set_message('Image upload failed. Use GIF, PNG, JPG, WebP, BMP, or SVG.', 'danger');
        $back = '?fol=form&page=add-advertisement';
        if (isset($_POST['action']) && $_POST['action'] === 'edit' && !empty($_POST['id'])) {
            $back .= '&action=edit&id=' . (int) $_POST['id'] . '&cid=' . (int) (isset($_POST['cid']) ? $_POST['cid'] : 1);
        } elseif (isset($_POST['cid'])) {
            $back .= '&cid=' . (int) $_POST['cid'];
        }
        $obj->redirect($back);
        exit;
    }
}

$date = date('Y-m-d');
$code = isset($_POST['code']) ? htmlentities($_POST['code']) : '';

if (isset($_POST['action']) && $_POST['action'] == 'edit') {
    $id = (int) $_POST['id'];
    $obj->tbl = ADVERTISE;
    $obj->val = array(
        "a01title" => isset($_POST['title']) ? $_POST['title'] : '',
        "a01url" => isset($_POST['url']) ? $_POST['url'] : '',
        "a01price" => isset($_POST['price']) ? $_POST['price'] : '',
        "cat_id" => isset($_POST['category']) ? $_POST['category'] : '',
        "follow_up" => isset($_POST['follow_up']) ? $_POST['follow_up'] : '',
        "start_date" => isset($_POST['s_date']) ? $_POST['s_date'] : $date,
        "end_date" => isset($_POST['e_date']) ? $_POST['e_date'] : $date,
        "col" => isset($_POST['col']) ? $_POST['col'] : '12',
        "level" => isset($_POST['level']) ? $_POST['level'] : '1',
        "position" => isset($_POST['position']) ? max(1, (int) $_POST['position']) : 1,
    );
    if ($imageResult != "") {
        $obj->val['a01image'] = $imageResult;
    }
    $obj->cond = array("uin" => $id);
    $obj->update();
    Page_finder::set_message("Data successfully Edited.", 'success');
    $obj->redirect('?page=advertisement&cid=1');

} elseif (isset($_POST['action']) && $_POST['action'] == 'add') {
    $obj->tbl = ADVERTISE;
    $obj->val = array(
        "a01title" => isset($_POST['title']) ? $_POST['title'] : '',
        "a01url" => isset($_POST['url']) ? $_POST['url'] : '',
        "a01price" => isset($_POST['price']) ? $_POST['price'] : '',
        "cat_id" => isset($_POST['category']) ? $_POST['category'] : '',
        "follow_up" => isset($_POST['follow_up']) ? $_POST['follow_up'] : '',
        "start_date" => isset($_POST['s_date']) ? $_POST['s_date'] : $date,
        "end_date" => isset($_POST['e_date']) ? $_POST['e_date'] : $date,
        "level" => isset($_POST['level']) ? $_POST['level'] : '1',
        "col" => isset($_POST['col']) ? $_POST['col'] : '12',
        "client_id" => isset($_POST['cid']) ? (int) $_POST['cid'] : 1,
        "posted_on" => $date,
        "a01image" => $imageResult,
        "position" => isset($_POST['position']) ? max(1, (int) $_POST['position']) : 1,
        "display_ad" => 1,
    );
    $id = $obj->insert();
    Page_finder::set_message("Data successfully Added.", 'success');
    $obj->redirect('?page=advertisement&cid=' . (isset($_POST['cid']) ? (int) $_POST['cid'] : 1));
}


if (isset($_GET['delete']) && $_GET['delete'] != "") {
    $id = (int) $_GET['delete'];
    $get_row = $obj->getDataByField(ADVERTISE, 'uin', $id);
    if ($get_row['a01image'] != "") {
        $image = '../uploads/advertise/' . $get_row['a01image'];
        $thumb = '../uploads/advertise/thumbs/' . $get_row['a01image'];
        unlink($image);
        unlink($thumb);
    }
    $obj->tbl = ADVERTISE;
    $obj->cond = array('uin' => $id);
    $obj->delete();

    Page_finder::set_message("Data Successfully Deleted", 'check-64.png');
    $obj->redirect('?page=advertisement');
}
?>