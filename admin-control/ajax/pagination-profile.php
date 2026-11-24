<?php
include '../../system/application_top.php';

$page = (int) $_POST['page'];
$perPage = (int) $_POST['perPage'];
if ($page == 1) {
    $start = 0;
} else {
    $start = ($page - 1) * $perPage;
}

if (isset($_POST['category']) && (int) $_POST['category'] > 0) {
    $cat = (int) $_POST['category'];
    $query = $obj->select("tbl_profile", "*", array("type" => $cat), array("p_id" => "desc"), array($start, $perPage));
    $countQuery = $obj->select("tbl_profile", "p_id", array("type" => $cat));
    $count = $countQuery ? $countQuery->rowCount() : 0;
} else {
    $query = $obj->select("tbl_profile", "*", NULL, array("p_id" => "desc"), array($start, $perPage));
    $countQuery = $obj->select("tbl_profile", "p_id");
    $count = $countQuery ? $countQuery->rowCount() : 0;
}

$c=1;
$numPage = ceil($count / $perPage);
$newslist = '';
if($query->rowCount()>0){
while ($data = $query->fetch()):
   // var_dump($data);
    $newslist .= '<tr>
    <th>'.$c.'</th>
    <td>' . $data['fullname'] . '</td>  
    <td>' . $data['email'] . '</td>    
    
    <td>' . $data['post'] . '</td>
    <td><a href="?fol=form&page=add_profile&action=edit&id=' . $data['p_id'] . '&type='.(isset($data['type']) ? $data['type'] : $data['g01type']).'" title="" class="btn btn-primary btn-xs"><i class="fa fa-edit"></i>Edit</a>
      <a href="?fol=actpages&amp;page=act_adedprofile&delete='.$data['p_id'].'&type='.(isset($data['type']) ? $data['type'] : $data['g01type']).'" title="" class="btn btn-danger btn-xs" onclick="return confirm(\'Delete / Uninstall cannot be undone! Are you sure you want to do this?\')"><i class="fa fa-close"></i>Delete</a></td>
</tr>';
$c++;
endwhile;
}else{
    $newslist.='No Result Found!!';
}
echo json_encode(array("result" => $newslist, "numPage" => $numPage, "total_data" => $count));
