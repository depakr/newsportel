<?php

if (file_exists('../../system/application_top.php')) {
    include '../../system/application_top.php';
}

$page = (int)$_POST['page'];
$perPage = (int)$_POST['perPage'];
if ($page == 1) {
    $start = 0;
} else {
    $start = ($page - 1) * $perPage;
}

$i=1;
//echo "select  DISTINCT(nw01image),posted_on from nw01tbl_news limit $start,$perPage  "; die();
$query = $obj->select(NEWS, "DISTINCT(n01image),posted_on", NULL, array("uin" => "desc"), array($start, $perPage));
$count = $obj->countRow($obj->select(NEWS, "DISTINCT(n01image)"));
$numPage = ceil($count / $perPage);
$newslist = '';
if($query->rowCount()>0){
while ($row_img_news = $query->fetch()):

    $title = substr($row_img_news['n01image'], 0, -4);
     $final_title= preg_replace('/[0-9]+/', '', $title);
    $newslist .='<li class="col-md-3 mediaItem">
    <label>
        <input type="radio" name="mediaSelect" value="'.$row_img_news['n01image'].'" />
        <img src="'.NEWS_IMAGE.''.$row_img_news['n01image'].'" id="img1"  onclick="getName(\''.$row_img_news['n01image'].'\')">
        <p>'.$final_title.'_'.$row_img_news['posted_on'].'</p>
    </label>
</li>';
if($i%4==0) $newslist .='<li class="clearfix"></li>';

$i++; endwhile;

}else{
    echo '<strong>Image Not Found!!</strong>';
}
$json_arr = array("newsList" => $newslist, "numPage" => $numPage);
echo json_encode($json_arr);
