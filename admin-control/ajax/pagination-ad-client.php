<?php
include '../../system/application_top.php';

$page = (int) $_POST['page'];
$perPage = (int) $_POST['perPage'];
if ($page == 1) {
    $start = 0;
} else {
    $start = ($page - 1) * $perPage;
}

if (isset($_POST['category'])) {
    $cat = (int) $_POST['category'];
    $query = $obj->db->query("select * from u01user where role=$cat and uin not in(1,2) limit  $start,$perPage");
    $query->execute();
    $count = $obj->countRow($obj->select("u01user", "uin", array("role" => $cat)));
} else {
    $query = $obj->select("tbl_adclient", "*", NULL, array("uin"=>"desc"), array($start, $perPage));
    $count = $obj->countRow($obj->select("tbl_adclient", "uin"));
}

$c = 1;
$numPage = ceil($count / $perPage);
$newslist = '';
if($query->rowCount()>0){
while ($row = $query->fetch()):   
    $newslist .= '<tr>
    <th>'.$c.'</th>
    <td>' . $row['org_name'] . '</td>  
    <td>' . $row['address'] . '</td>
    <td>' . $row['phone1'] . '</td>
    <td>' . $row['email1'] . '</td>
    <td><a href="?page=advertisement&cid='.$row['uin'].'"><img src="'.ADMIN_URL.'assets/images/ad.png" /></a></td>
    <td><a href="?fol=form&page=add-adclient&action=edit&id=' . $row['uin'] . '" title="" class="btn btn-primary btn-xs"><i class="fa fa-edit"></i>Edit</a>
        <a href="?fol=actpages&amp;page=add-adclient&delete=' . $row['uin'] . '" onclick="return confirm(\'Delete / Uninstall cannot be undone! Are you sure you want to do this?\')" title="" class="btn btn-danger btn-xs"><i class="fa fa-close"></i>Delete</a></td>
</tr>';
$c++; endwhile;
}else{
    $newslist.='No Result Found';
}
echo json_encode(array("result" => $newslist, "numPage" => $numPage, "total_data" => $count));
