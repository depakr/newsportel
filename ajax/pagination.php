<?php

if (file_exists('../system/application_top.php')) {
    include '../system/application_top.php';
}
$page = isset($_POST['page']) ? max(1, (int) $_POST['page']) : 1;
$perPage = isset($_POST['perPage']) ? (int) $_POST['perPage'] : 20;
$perPage = max(1, min(50, $perPage));
if ($page == 1) {
    $start = 0;
} else {
    $start = ($page - 1) * $perPage;
}

if (isset($_POST['cat'])) {
    $cat = (int) $_POST['cat'];
    $query = $obj->selectNewsInCategoryTree($cat, array("scheduled" => 0, "n01draft" => 0), array($start, $perPage));
    $count = $obj->countNewsInCategoryTree($cat);
} 
elseif (isset($_POST['popular'])) {
    $query = $obj->db->query("SELECT * FROM " . NEWS . " WHERE mytime >= DATE_SUB(NOW(), INTERVAL 1 WEEK) AND view != 0 AND scheduled = 0 AND n01draft = 0 ORDER BY view DESC, mytime DESC, uin DESC LIMIT " . (int) $start . ", " . (int) $perPage);
   $count = $obj->countRow($obj->db->query("SELECT uin FROM " . NEWS . " WHERE mytime >= DATE_SUB(NOW(), INTERVAL 1 WEEK) AND view != 0 AND scheduled = 0 AND n01draft = 0"));

} elseif (isset($_POST['author'])) {
    $author = (int) $_POST['author'];
    $query = $obj->select(NEWS, "*", array("author" => $author,"scheduled"=>0,"n01draft"=>0), $obj->getNewsOrderArray(), array($start, $perPage));

    $count = $obj->countRow($obj->select(NEWS, "uin", array("author" => $author)));
    
} else {
    $query = $obj->select(NEWS, "*", array("highlight"=>0,"scheduled"=>0,"n01draft"=>0), $obj->getNewsOrderArray(), array($start, $perPage));
    $count = $obj->countRow($obj->select(NEWS, "uin", array("highlight"=>0,"scheduled"=>0,"n01draft"=>0)));
}

$numPage = $perPage > 0 ? (int) ceil($count / $perPage) : 0;
$newslist = '';
if (!$query) {
    $json_arr = array("newsList" => $newslist, "numPage" => $numPage);
    echo json_encode($json_arr);
    return;
}
while ($row_news = $query->fetch()):
    $author = $obj->getReporterInfo($row_news['author']);
     //print_r($auhor);

    $desc = substr(strip_tags($row_news['n01desc']), 0, 800);
    $shortDesc = substr($desc, 0, strrpos($desc, ' '));
    list($year, $month, $day) = explode('-', $row_news['posted_on']);
    $day_sec = ($cal->eng_to_nep($year, $month, $day));
    $time_display = $obj->formatTimeNepali12($row_news['mytime'], false);
    $thumb_html = $obj->getNewsThumbnailHtml($row_news);
    $newslist .= '<div class="box-news box-news-lg margin-top">';
    if ($thumb_html !== '') {
        $newslist .= '<figure>' . $thumb_html . '</figure>';
    }
    $newslist .= '<h3><a href="' . SITE_URL . 'news-details/' . $row_news['uin'] . '/' . $row_news['posted_on'] . '" title="">' . stripslashes($row_news['n01title']) . '</a></h3>
<time pubdate datetime="2016-08-29" title="August 29th, 2016"><i class="fa fa-clock-o"></i>' . $obj->convertNepaliUnicode($day_sec['year']) . ' ' . $day_sec['nmonth'] . ' ' . $obj->prepare_Eng_to_Nep($day_sec['date']) . ' ' . $day_sec['day'] . ' ' . ($time_display !== '' ? ' ' . $time_display : '') . '</time>
                    <p>' . $shortDesc . '...</p>
            </div>';

endwhile;
$json_arr = array("newsList" => $newslist, "numPage" => $numPage);
echo json_encode($json_arr);
?>