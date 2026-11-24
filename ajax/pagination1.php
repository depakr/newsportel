<?php
if (file_exists('../system/application_top.php')) {
    include '../system/application_top.php';
}
$cat1 = (int) $_POST['cat1'];

$page = (int) $_POST['page'];
$perPage = (int) $_POST['perPage'];
if ($page == 1) {
    $start = 0;
} else {
    $start = ($page - 1) * $perPage;
}

if (isset($_POST['cat1'])) {
//echo "select  DISTINCT(nw01image) from nw01tbl_news limit $start,$perPage  "; die();
    $cat1 = $_POST['cat1'];
    $query = $obj->select(NEWS, "*", array("sub_cat" => $cat1,"scheduled"=>0,"n01draft"=>0), array("mytime" => "desc"), array($start, $perPage));
    $count = $obj->countRow($obj->select(NEWS, "uin", array("sub_cat" => $cat1)));
   
} //elseif (isset($_POST['popular'])) {
   // $query = $obj->db->query("select * from  n01news where  posted_on > DATE_SUB(NOW(), INTERVAL 1 WEEK) and view!= 0 order by view desc limit " . $start . ", " . $perPage . " ");
//var_dump($query);

//   $count = $obj->countRow($obj->db->query("select uin from  n01news  where  posted_on > DATE_SUB(NOW(), INTERVAL 1 WEEK) and view!= 0"));

//} 
//elseif (isset($_POST['author'])) {
  //  $author = (int) $_POST['author'];
    //$query = $obj->select(NEWS, "*", array("author" => $author,"scheduled"=>0,"n01draft"=>0), array("mytime" => "desc"), array($start, $perPage));

    //$count = $obj->countRow($obj->select(NEWS, "uin", array("author" => $author)));
    
//} 
else {
    $query = $obj->select(NEWS, "*", array("sub_cat"=>$cat,"highlight"=>0,"scheduled"=>0,"n01draft"=>0), array("mytime" => "desc"), array($start, $perPage));
    $count = $obj->countRow($obj->select(NEWS, "uin",array("sub_cat" => $cat1)));
    var_dump($count);
}

$numPage = ceil($count / $perPage);
$newslist = '';
while ($row_news = $query->fetch()):
    $author = $obj->getReporterInfo($row_news['author']);
     //print_r($auhor);

    $desc = substr(strip_tags($row_news['n01desc']), 0, 800);
    $shortDesc = substr($desc, 0, strrpos($desc, ' '));
    list($year, $month, $day) = explode('-', $row_news['posted_on']);
    $day_sec = ($cal->eng_to_nep($year, $month, $day));
    $time_display = $obj->formatTimeNepali12($row_news['mytime'], false);
    $thumb_html = $obj->getNewsThumbnailHtml($row_news);
    $newslist .='<div class="box-news box-news-lg margin-top">
                    <h3><a href="' . SITE_URL . 'news-details/' . $row_news['uin'] . '/' . $row_news['posted_on'] . '" title="">' . stripslashes($row_news['n01title']) . '</a></h3>
<figure>                   
' . ($thumb_html !== '' ? $thumb_html : '') . '
</figure>
<time pubdate datetime="2016-08-29" title="August 29th, 2016"><i class="fa fa-clock-o"></i>' . $obj->convertNepaliUnicode($day_sec['year']) . " " . $day_sec['nmonth'] . " " . $obj->prepare_Eng_to_Nep($day_sec['date']) . " " . $day_sec['day'] . ' ' . ($time_display !== '' ? ' ' . $time_display : '') . '</time>
                   
                    <p>' . $shortDesc . '...</p>
            </div>';

endwhile;
$json_arr = array("newsList" => $newslist, "numPage" => $numPage);
echo json_encode($json_arr);
?>