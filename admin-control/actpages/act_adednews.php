<?php

if ($previlage == 'All' || in_array(1, $arr_prev)) {
    // allowed
} else {
    $obj->redirect('?page=404');
}

// preserve listing filter when returning to news list
$type = isset($_GET['type']) ? '&nid=' . (int) $_GET['type'] : '';

if (isset($_GET['delete']) && $_GET['delete'] != "") {
    $id = (int) $_GET['delete'];
    $result = $obj->deleteNewsAndMedia($id);
    if (!empty($result['ok'])) {
        $msg = 'News successfully deleted.';
        if (!empty($result['deleted_files'])) {
            $msg .= ' Removed ' . (int) $result['deleted_files'] . ' media file(s).';
        }
        Page_finder::set_message($msg, 'success');
    } else {
        Page_finder::set_message(isset($result['message']) ? $result['message'] : 'Could not delete news.', 'danger');
    }
    $obj->redirect('?page=news' . $type);
}


//print_r($_FILES); die();
//print_r($_POST); die();

if (!isset($_POST['action'])) {
    // Form not submitted – don't run add/edit logic
} else {
$category = isset($_POST['category']) && is_array($_POST['category']) ? $_POST['category'] : array();
if (in_array(19, $category)) {
    $flash = 1;
} else {
    $flash = 0;
}

$value = '';
if (is_array($category) && count($category) > 0) {
    $val_type = '';
    foreach ($category as $k => $v) {
        $val_type .= $v . ",";
    }
    $value = substr($val_type, 0, -1);
} else {
    Page_finder::set_message('Please select at least one category.', 'danger');
    $obj->redirect('?fol=form&page=add-news&action=' . (isset($_POST['action']) ? urlencode((string) $_POST['action']) : 'add'));
    exit;
}

$time = (isset($_POST['input_time']) && $_POST['input_time'] != "") ? date("G:i", strtotime($_POST['input_time'])) : date("H:i:s");
$date = (isset($_POST['date']) && $_POST['date'] != "") ? $_POST['date'] : date('Y-m-d');

if (isset($_POST['action']) && $_POST['action'] == "edit") {
    $row_date = $obj->select(NEWS, "mytime", array("uin" => (int) $_POST['id']));
    $res_ex_date = $row_date->fetch();
    $post_time = isset($res_ex_date['mytime']) ? $res_ex_date['mytime'] : $date . ' ' . $time;
    if (isset($_POST['input_time']) && $_POST['input_time'] != "") {
        $date_time = $date . ' ' . $time;
    } else {
        $date_time = $post_time;
    }
} else {
    $date_time = $date . ' ' . $time;
}

$nowUpdated = date('Y-m-d H:i:s');
$obj->ensureNewsUpdatedAtColumn();

$sizeCatId = 0;
if (!empty($category)) {
    $sizeCatId = (int) $category[0];
} elseif ($value !== '') {
    $sizeParts = explode(',', $value);
    $sizeCatId = (int) trim($sizeParts[0]);
}
$img_size = $sizeCatId > 0 ? $obj->getImageSize($sizeCatId) : null;
$img_width = null;
$img_height = null;
if (is_array($img_size) && isset($img_size['img_width']) && isset($img_size['img_height'])) {
    if (strpos((string) $img_size['img_width'], ',') !== false) {
        $img_width = explode(',', $img_size['img_width']);
        $img_height = explode(',', $img_size['img_height']);
    } else {
        $img_width = $img_size['img_width'];
        $img_height = $img_size['img_height'];
    }
}

$imageResult = isset($_POST['image']) ? $_POST['image'] : '';
if (isset($_FILES['image']['error']) && $_FILES['image']['error'] == 0) {
    $config['directory'] = '../uploads/news/images/';
    if (is_array($img_width)) {
        $config['thumb_width'] = array_map('intval', array_map('trim', $img_width));
        $config['thumb_height'] = array_map('intval', array_map('trim', $img_height));
    } elseif ($img_width !== null && $img_width !== '') {
        $config['thumb_width'] = array((int) $img_width);
        $config['thumb_height'] = array((int) $img_height);
    } else {
        $config['thumb_width'] = array(600, 320);
        $config['thumb_height'] = array(0, 0);
    }
    foreach ($config['thumb_width'] as $i => $tw) {
        if ((int) $tw <= 0) {
            $config['thumb_width'][$i] = ($i === 0) ? 600 : 320;
        }
        if (!isset($config['thumb_height'][$i]) || (int) $config['thumb_height'][$i] <= 0) {
            $config['thumb_height'][$i] = 0;
        }
    }
    $image_obj = ImageManipulation::generateClass($config);
    $imageResult = $image_obj->upload_image($_FILES['image']);
}


if ($_POST['action'] == "edit") {
    $fb_flash_set = false;
    //echo "this is edit";
    if (is_array($category)) {
        foreach ($category as $val) {
            $obj->tbl = NEWS;
            $meta_desc = isset($_POST['meta_description']) ? trim($_POST['meta_description']) : '';
            if ($meta_desc === '') $meta_desc = Functions::buildMetaDescriptionFromNews($_POST['title'], isset($_POST['shortdesc']) ? $_POST['shortdesc'] : '', isset($_POST['desc']) ? $_POST['desc'] : '');
            $meta_kw = Functions::suggestKeywordsFromNews($_POST['title'], isset($_POST['keyword']) ? $_POST['keyword'] : '');
            $bodyDesc = $obj->normalizeNewsContentForStorage(isset($_POST['desc']) ? $_POST['desc'] : '');
            $bodyShort = $obj->normalizeNewsContentForStorage(isset($_POST['shortdesc']) ? $_POST['shortdesc'] : '');
            $obj->val = array("n01title" => $_POST['title'],
                "sub_title" => $_POST['sub_title'],
                "n01desc" => $bodyDesc,
                "shortdesc" => $bodyShort,
                "n01draft" => isset($_POST['draft']) ? (int) $_POST['draft'] : 0,
                "posted_on" => $date,
                "posted_time" => $time,
                "mytime" => $date_time,
                "keyword" => isset($_POST['keyword']) ? $_POST['keyword'] : '',
                "ribbon_news" => isset($_POST['ribbon_news']) ? $_POST['ribbon_news'] : '',
                "author" => isset($_POST['author']) ? (int) $_POST['author'] : 0,
                "n01type" => $val,
                "yt_code" => isset($_POST['yt_code']) ? $_POST['yt_code'] : '',
                "posted_by" => isset($_POST['posted_by']) ? (int) $_POST['posted_by'] : 0,
                "sub_cat" => isset($_POST['sub_cat']) ? (int) $_POST['sub_cat'] : 0,
                "hide_time" => isset($_POST['hide_time']) ? $_POST['hide_time'] : '',
                "show_title" => isset($_POST['show_title']) ? (int) $_POST['show_title'] : 1,
                "scheduled" => isset($_POST['schedule']) ? (int) $_POST['schedule'] : 0,
                "live_status" => isset($_POST['live_status']) && $_POST['live_status'] == '1' ? 1 : 0,
                "meta_description" => $meta_desc,
                "meta_keywords" => $meta_kw,
                "updated_at" => $nowUpdated);
            if ($imageResult != "") {
                $obj->val['n01image'] = $imageResult;
            }

            $obj->cond = array("uin" => $_POST['id']);
            $obj->update();
            $edit_news_id = (int) $_POST['id'];
            if ($edit_news_id > 0) {
                $obj->warmNewsOgShareImage($edit_news_id);
            }
            if ($edit_news_id > 0 && isset($_POST['live_video_url'])) {
                $obj->setLiveVideoUrl($edit_news_id, trim($_POST['live_video_url']));
            }
            if ($edit_news_id > 0 && (int) $_POST['draft'] === 0 && (int) (isset($_POST['schedule']) ? $_POST['schedule'] : 0) === 0) {
                $fbResult = $obj->maybePostNewsToFacebook($edit_news_id);
                if (!$fbResult['ok'] && empty($fbResult['skipped']) && !empty($fbResult['error'])) {
                    Page_finder::set_message('News saved. Facebook: ' . $fbResult['error'], 'warning');
                    $fb_flash_set = true;
                }
                $pushResult = $obj->maybeSendNewsPushNotification($edit_news_id);
                if (!$pushResult['ok'] && empty($pushResult['skipped']) && !empty($pushResult['error']) && empty($fb_flash_set)) {
                    Page_finder::set_message('News saved. Push notification: ' . $pushResult['error'], 'warning');
                    $fb_flash_set = true;
                }
            }
        }
    }
    if (empty($fb_flash_set)) {
        Page_finder::set_message("News successfully Edited.", 'success');
    }
    $obj->redirect('?page=news' . $type);
} elseif ($_POST['action'] == 'add') {
    $fb_flash_set = false;
    $id = 0;
    if ($category != "") {
        $fbPostedThisAdd = false;
        if (is_array($category)) {
            foreach ($category as $val) {
                $obj->tbl = NEWS;
                $meta_desc = isset($_POST['meta_description']) ? trim($_POST['meta_description']) : '';
                if ($meta_desc === '') $meta_desc = Functions::buildMetaDescriptionFromNews($_POST['title'], isset($_POST['shortdesc']) ? $_POST['shortdesc'] : '', isset($_POST['desc']) ? $_POST['desc'] : '');
                $meta_kw = Functions::suggestKeywordsFromNews($_POST['title'], isset($_POST['keyword']) ? $_POST['keyword'] : '');
                $bodyDesc = $obj->normalizeNewsContentForStorage(isset($_POST['desc']) ? $_POST['desc'] : '');
                $bodyShort = $obj->normalizeNewsContentForStorage(isset($_POST['shortdesc']) ? $_POST['shortdesc'] : '');
                $obj->val = array("n01title" => $_POST['title'],
                    "sub_title" => $_POST['sub_title'],
                    "n01desc" => $bodyDesc,
                    "shortdesc" => $bodyShort,
                    "n01draft" => isset($_POST['draft']) ? (int) $_POST['draft'] : 0,
                    "posted_on" => $date,
                    "posted_time" => $time,
                    "mytime" => $date_time,
                    "keyword" => isset($_POST['keyword']) ? $_POST['keyword'] : '',
                    "ribbon_news" => isset($_POST['ribbon_news']) ? $_POST['ribbon_news'] : '',
                    "n01type" => $val,
                    "yt_code" => isset($_POST['yt_code']) ? $_POST['yt_code'] : '',
                    "author" => isset($_POST['author']) ? (int) $_POST['author'] : 0,
                    "posted_by" => isset($_POST['posted_by']) ? (int) $_POST['posted_by'] : 0,
                    "sub_cat" => isset($_POST['sub_cat']) ? (int) $_POST['sub_cat'] : 0,
                    "scheduled" => isset($_POST['schedule']) ? (int) $_POST['schedule'] : 0,
                    "hide_time" => isset($_POST['hide_time']) ? $_POST['hide_time'] : '',
                    "show_title" => isset($_POST['show_title']) ? (int) $_POST['show_title'] : 1,
                    "flash" => $flash,
                    "user_id" => $auth,
                    "n01image" => $imageResult,
                    "live_status" => isset($_POST['live_status']) && $_POST['live_status'] == '1' ? 1 : 0,
                    "meta_description" => $meta_desc,
                    "meta_keywords" => $meta_kw,
                    "updated_at" => $nowUpdated);
                $id = $obj->insert();
                if ($id) {
                    $obj->warmNewsOgShareImage($id);
                }
                if ($id && isset($_POST['live_video_url'])) {
                    $obj->setLiveVideoUrl($id, trim($_POST['live_video_url']));
                }
                if ($id && (int) $_POST['draft'] === 0 && (int) (isset($_POST['schedule']) ? $_POST['schedule'] : 0) === 0 && !$fbPostedThisAdd) {
                    $fbResult = $obj->maybePostNewsToFacebook($id);
                    if (!$fbResult['ok'] && empty($fbResult['skipped']) && !empty($fbResult['error'])) {
                        Page_finder::set_message('News added. Facebook: ' . $fbResult['error'], 'warning');
                        $fb_flash_set = true;
                    } elseif (!empty($fbResult['ok'])) {
                        $fbPostedThisAdd = true;
                    }
                    $pushResult = $obj->maybeSendNewsPushNotification($id);
                    if (!$pushResult['ok'] && empty($pushResult['skipped']) && !empty($pushResult['error']) && empty($fb_flash_set)) {
                        Page_finder::set_message('News added. Push notification: ' . $pushResult['error'], 'warning');
                        $fb_flash_set = true;
                    }
                }
            }
        }
        if (empty($fb_flash_set)) {
            Page_finder::set_message('News successfully added.', 'success');
        }
        $addedParam = ($id > 0) ? '&added=' . (int) $id : '';
        $obj->redirect('?page=news' . $type . $addedParam);
    } else {
        $obj->alert('Please Select Category First', '?page=news&nid=' . (isset($_POST['type']) ? $_POST['type'] : ''));
    }
}
}
?>







