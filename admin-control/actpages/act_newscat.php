<?php

$obj->ensureCategorySeoColumns();
$obj->ensureCategoryParentColumn();
$obj->tbl = NEWS_CAT;

$parent_id = isset($_POST['parent_id']) ? (int) $_POST['parent_id'] : 0;
$menu = isset($_POST['menu']) ? 1 : 0;
$status = isset($_POST['status']) ? 1 : 0;

if ($_POST['id'] != " " && (int) $_POST['id'] > 0) {
    if (is_array($_POST['category'])) {
        foreach ($_POST['category'] as $key => $val) {
            $catTitle = trim($_POST['category'][$key]);
            $engTitle = isset($_POST['eng_title'][$key]) ? trim($_POST['eng_title'][$key]) : '';
            $meta_desc = isset($_POST['meta_description']) ? trim($_POST['meta_description']) : '';
            $meta_kw = isset($_POST['meta_keywords']) ? trim($_POST['meta_keywords']) : '';
            if ($meta_desc === '') $meta_desc = Functions::buildMetaDescriptionFromCategory($catTitle, $engTitle);
            if ($meta_kw === '') $meta_kw = Functions::suggestKeywordsFromCategory($catTitle, $engTitle);
            $obj->val = array(
                "cat01category" => addslashes($catTitle),
                "eng_title" => $engTitle,
                "meta_description" => $meta_desc,
                "meta_keywords" => $meta_kw,
                "parent_id" => $parent_id,
                "menu" => $menu,
                "status" => $status,
            );
            $obj->cond = array("cat01id" => $_POST['id']);
            $obj->update();
        }
    }
    Page_finder::set_message("Data Successfully Updated", 'success');
    $obj->redirect('?page=category&cat=' . $_POST['cat']);
} else {
    if (is_array($_POST['category'])) {
        foreach ($_POST['category'] as $key => $val) {
            $catTitle = trim($_POST['category'][$key]);
            $engTitle = isset($_POST['eng_title'][$key]) ? trim($_POST['eng_title'][$key]) : '';
            $meta_desc = Functions::buildMetaDescriptionFromCategory($catTitle, $engTitle);
            $meta_kw = Functions::suggestKeywordsFromCategory($catTitle, $engTitle);
            // Place new cats at end of sibling list
            $maxOrd = 0;
            try {
                $st = $obj->db->prepare('SELECT COALESCE(MAX(menu_order),0) FROM ' . NEWS_CAT . ' WHERE parent_id = ?');
                $st->execute(array($parent_id));
                $maxOrd = (int) $st->fetchColumn();
            } catch (Exception $e) {}
            $obj->val = array(
                "cat01category" => addslashes($catTitle),
                "eng_title" => $engTitle,
                "meta_description" => $meta_desc,
                "meta_keywords" => $meta_kw,
                "parent_id" => $parent_id,
                "menu" => $menu,
                "status" => $status,
                "menu_order" => $maxOrd + 1,
            );
            $obj->insert();
        }
    }
    Page_finder::set_message("Data Successfully Added", 'success');
    $obj->redirect('?page=category&cat=' . $_POST['cat']);
}