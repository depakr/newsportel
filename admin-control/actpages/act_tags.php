<?php
// Included from headSec.php before output (no require here)
if ($previlage != 'All' && !(isset($arr_prev) && in_array(1, $arr_prev))) {
    $obj->redirect('?page=404');
    exit;
}
if (isset($_POST['add_tag']) && isset($_POST['tag_name'])) {
    $name = trim($_POST['tag_name']);
    if ($name !== '') {
        $id = $obj->createNewsTag($name);
        if ($id) {
            Page_finder::set_message('Tag added.', 'success');
        } else {
            Page_finder::set_message('Could not add tag (maybe duplicate slug).', 'error');
        }
    } else {
        Page_finder::set_message('Tag name is required.', 'error');
    }
    $obj->redirect('?page=tags');
    exit;
}
if (isset($_POST['delete_tag_id'])) {
    $id = (int) $_POST['delete_tag_id'];
    if ($id > 0 && $obj->deleteNewsTag($id)) {
        Page_finder::set_message('Tag deleted.', 'success');
    } else {
        Page_finder::set_message('Could not delete tag.', 'error');
    }
    $obj->redirect('?page=tags');
    exit;
}
$obj->redirect('?page=tags');
