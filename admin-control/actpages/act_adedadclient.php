<?php

//print_r($_POST);

if ($_POST['action'] == "edit") {
    //echo "this is edit";
    $obj->tbl = "tbl_adclient";
    $obj->val = array("org_name" => $_POST['org_name'],
        "web" => $_POST['web'],
        "address" => $_POST['address'],
        "phone1" => $_POST['phone1'],
        "phone2" => $_POST['phone2'],
        "email1" => $_POST['email1'],
        "email2" => $_POST['email2'],
        "person1" => $_POST['person1'],
        "person2" => $_POST['person2'],
        "contact1" => $_POST['contact1'],
        "contact2" => $_POST['contact2'],
        "position1" => $_POST['position1'],
        "position2" => $_POST['position2'],
        "p_email1" => $_POST['p_email1'],
        "p_email2" => $_POST['p_email2']
    );

    $obj->cond = array("uin" => $_POST['id']);
    $obj->update();

    Page_finder::set_message("Data successfully Edited.", 'success');
    $url = "?page=ad-client";
    $obj->redirect($url);
} elseif ($_POST['action'] == "add") {

    $obj->tbl = "tbl_adclient";
    $obj->val = array("org_name" => $_POST['org_name'],
        "web" => $_POST['web'],
        "address" => $_POST['address'],
        "phone1" => $_POST['phone1'],
        "phone2" => $_POST['phone2'],
        "email1" => $_POST['email1'],
        "email2" => $_POST['email2'],
        "person1" => $_POST['person1'],
        "person2" => $_POST['person2'],
        "contact1" => $_POST['contact1'],
        "contact2" => $_POST['contact2'],
        "position1" => $_POST['position1'],
        "position2" => $_POST['position2'],
        "p_email1" => $_POST['p_email1'],
        "p_email2" => $_POST['p_email2']
    );
    $id = $obj->insert();

    Page_finder::set_message("Data successfully Inserted.", 'success');
    $url = "?page=ad-client";
   $obj->redirect($url);
}

//$obj->redirect("index.php?page=news");
?>