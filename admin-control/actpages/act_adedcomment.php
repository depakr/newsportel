<?php
if (isset($_GET['delete']) && $_GET['delete'] != "") {
    $id = (int) $_GET['delete'];    
    $obj->tbl = "tbl_news_cmnt";
    $obj->cond = array('uin' => $id);
    $obj->delete();
    
    Page_finder::set_message("Data Successfully Deleted", 'check-64.png');
    $obj->redirect('?page=comments');
}
