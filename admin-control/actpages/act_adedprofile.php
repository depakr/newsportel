<?php  
//print_r($_POST);
// Optional date of birth (year-month-day) – fields may not be present in the form.
$year  = isset($_POST['year']) ? trim($_POST['year']) : '';
$month = isset($_POST['month']) ? trim($_POST['month']) : '';
$day   = isset($_POST['day']) ? trim($_POST['day']) : '';
$dob   = ($year !== '' && $month !== '' && $day !== '') ? ($year . "-" . $month . "-" . $day) : '';
//print_r($_FILES);
if(isset($_FILES['image']) && isset($_FILES['image']['error']) && $_FILES['image']['error']==0){
        $config['directory'] = '../uploads/profile/';
        $config['thumb_width'] = 252;
        $config['thumb_height'] = 170;
        $image_obj  =  ImageManipulation::generateClass($config);
        $imageResult = $image_obj  -> upload_image($_FILES['image']);
        
}else{
        $imageResult = "";
}
if(isset($_POST['action']) && $_POST['action']=="edit")
{
    //echo "this is edit";
    $obj->tbl = "tbl_profile";
    $obj->val = array("fullname"=>(isset($_POST['fullname']) ? $_POST['fullname'] : ''),
                      "post"=>(isset($_POST['post']) ? $_POST['post'] : ''),
                      "email"=>(isset($_POST['email']) ? $_POST['email'] : ''),
                      "type"=>(isset($_POST['type']) ? $_POST['type'] : ''),
            // "description"=>$_POST['description'],
        "contact"=>(isset($_POST['contact']) ? $_POST['contact'] : ''),
        "address"=>(isset($_POST['address']) ? $_POST['address'] : ''));
    if($imageResult!=""){
       $obj->val['image'] = $imageResult;
    }
    $obj->cond = array("p_id"=>$_POST['id']);
    $obj->update();

        Page_finder::set_message("Profile successfully Edited.",'check-64.png');
       $url = "?page=profile";
        $obj->redirect($url);
    
}elseif(isset($_POST['action']) && $_POST['action']== "add")
{

    $obj->tbl = "tbl_profile";
   
    $obj->val = array("fullname"=>(isset($_POST['fullname']) ? $_POST['fullname'] : ''),                     
                      "post"=>(isset($_POST['post']) ? $_POST['post'] : ''),
                      "type"=>(isset($_POST['type']) ? $_POST['type'] : ''),
                      "email"=>(isset($_POST['email']) ? $_POST['email'] : ''),
                      "address"=>(isset($_POST['address']) ? $_POST['address'] : ''),
        "contact"=>(isset($_POST['contact']) ? $_POST['contact'] : ''),
                     //"description"=>$_POST['description'],
                     "image"=>$imageResult);
    $id = $obj->insert();

        Page_finder::set_message("Profile successfully Inserted.",'check-64.png');
        $url = "?page=profile";
        $obj->redirect($url); 

}
if (isset($_GET['delete']) && $_GET['delete'] != "") {
    $id = (int) $_GET['delete'];
    $get_row = $obj->getDataByField("tbl_profile", 'p_id', $id);
    if ($get_row['image'] != "") {
        $image =  '../uploads/profile/'.$get_row['image'];
        $thumb =  '../uploads/profile/thumbs/' . $get_row['image'];
        unlink($image);
        unlink($thumb);
    }
    $obj->tbl = "tbl_profile";
    $obj->cond = array('p_id' => $id);
    $obj->delete();

    Page_finder::set_message("Data Successfully Deleted", 'check-64.png');
    $obj->redirect('?page=profile');
}

//$obj->redirect("index.php?page=news");
?>