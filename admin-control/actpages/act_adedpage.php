<?php
$imageResult = '';
$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;

if (isset($_FILES['image']['error']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $config['directory'] = '../uploads/pages/';
    $image_obj = ImageManipulation::generateClass($config);
    $imageResult = $image_obj->upload_page_logo($_FILES['image']);
    if ($imageResult === '') {
        Page_finder::set_message('Logo upload failed. Use PNG, JPG, GIF, or WebP (max size allowed by server).', 'danger');
    }
} elseif (isset($_FILES['image']['error']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
    Page_finder::set_message('Logo upload error (code ' . (int) $_FILES['image']['error'] . ').', 'danger');
}

if (isset($_POST['btn_submit'])) {
    if ($id < 1) {
        Page_finder::set_message('Invalid page. Open Contact Info from the admin menu and try again.', 'danger');
        $obj->redirect('?page=about-company&id=2');
    }
    $obj->ensureContactPageColumns();
    $obj->tbl = 'p01pages';
    $obj->val = array(
        'p01desc' => isset($_POST['desc']) ? $_POST['desc'] : '',
        'p01address' => isset($_POST['address']) ? $_POST['address'] : '',
        'p01email' => isset($_POST['email']) ? $_POST['email'] : '',
        'p01contact' => isset($_POST['contact']) ? $_POST['contact'] : '',
        'p01twitter' => isset($_POST['twitter']) ? $_POST['twitter'] : '',
        'p01fb' => isset($_POST['fb']) ? $_POST['fb'] : '',
        'p01google' => isset($_POST['google']) ? $_POST['google'] : '',
        'owner' => isset($_POST['owner']) ? $_POST['owner'] : '',
        'register_number' => isset($_POST['register_number']) ? $_POST['register_number'] : '',
        'footer_org_name' => isset($_POST['footer_org_name']) ? $_POST['footer_org_name'] : '',
        'footer_chairperson' => isset($_POST['footer_chairperson']) ? $_POST['footer_chairperson'] : '',
        'footer_editor' => isset($_POST['footer_editor']) ? $_POST['footer_editor'] : '',
        'footer_company_reg' => isset($_POST['footer_company_reg']) ? $_POST['footer_company_reg'] : '',
        'footer_ad_email' => isset($_POST['footer_ad_email']) ? $_POST['footer_ad_email'] : '',
        'footer_ad_contact' => isset($_POST['footer_ad_contact']) ? $_POST['footer_ad_contact'] : '',
        'p01tiktok' => isset($_POST['tiktok']) ? $_POST['tiktok'] : '',
        'p01yt' => isset($_POST['yt']) ? $_POST['yt'] : '',
    );
    if ($imageResult !== '') {
        $obj->val['p01image'] = $imageResult;
    }
    $obj->cond = array('cat01id' => $id);
    $obj->update();
    if ($imageResult !== '') {
        Page_finder::set_message('Page saved. Footer logo updated.', 'success');
    } else {
        Page_finder::set_message('Page saved successfully.', 'success');
    }
    $obj->redirect('?page=about-company&id=' . $id);
}

Page_finder::set_message('Could not save. Please try again.', 'danger');
$obj->redirect('?page=about-company&id=' . ($id > 0 ? $id : 2));
