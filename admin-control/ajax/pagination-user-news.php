<?php

include '../../system/application_top.php';

$page = (int) $_POST['page'];
$perPage = (int) $_POST['perPage'];
if ($page == 1) {
    $start = 0;
} else {
    $start = ($page - 1) * $perPage;
}
$previlage = $usrPrev->checkPrevilage($_SESSION['authid']);
$authid = isset($_SESSION['authid']) ? (int) $_SESSION['authid'] : 0;

$obj->ensureNewsUpdatedAtColumn();
$newsOrderSql = $obj->adminNewsOrderBySql();

if (isset($_POST['category'])) {
    $cat = (int) $_POST['category'];
    $query = $obj->select(NEWS, "*", array("n01type" => $cat,"user_id"=>$authid), $obj->getAdminNewsOrderArray(), array($start, $perPage));
    $count = $obj->countRow($obj->select(NEWS, "uin", array("n01type" => $cat)));
} elseif (isset($_POST['draft'])) {
    $stmt = $obj->db->prepare("SELECT * FROM " . NEWS . " WHERE user_id = ? AND n01draft = 0 AND scheduled = 0 AND mytime >= DATE_SUB(NOW(), INTERVAL 1 WEEK) ORDER BY view DESC, mytime DESC, uin DESC LIMIT " . (int) $start . ", " . (int) $perPage);
    $stmt->execute(array($authid));
    $query = $stmt;
    $countStmt = $obj->db->prepare("SELECT COUNT(*) FROM " . NEWS . " WHERE user_id = ? AND n01draft = 0 AND scheduled = 0 AND mytime >= DATE_SUB(NOW(), INTERVAL 1 WEEK)");
    $countStmt->execute(array($authid));
    $count = (int) $countStmt->fetchColumn();
} elseif (isset($_POST['author'])) {
    $user= (int) $_POST['author'];
    $query = $obj->select(NEWS, "*", array("user_id" => $user), $obj->getNewsOrderArray(), array($start, $perPage));
    $count = $obj->countRow($obj->select(NEWS, "uin", array("user_id" => $user)));

} elseif (isset($_POST['search'])) {
    $searchid = $obj->StringInputCleaner($_POST['search']);
    $searchLike = '%' . $searchid . '%';
    $stmt = $obj->db->prepare("SELECT * FROM " . NEWS . " WHERE n01title LIKE ? AND user_id = ?" . $newsOrderSql . " LIMIT " . (int) $start . ", " . (int) $perPage);
    $stmt->execute(array($searchLike, $authid));
    $query = $stmt;
    $countStmt = $obj->db->prepare("SELECT uin FROM " . NEWS . " WHERE n01title LIKE ? AND user_id = ?");
    $countStmt->execute(array($searchLike, $authid));
    $count = $countStmt->rowCount();
} else {
    $query = $obj->db->query("SELECT * FROM " . NEWS . " WHERE user_id=" . (int) $authid . $newsOrderSql . " LIMIT " . (int) $start . ", " . (int) $perPage);
    $count = $obj->countRow($obj->select(NEWS, "uin",array("user_id"=>$authid)));
}
 

$sn = 1;
$numPage = ceil($count / $perPage);
$newslist = '';
if ($query && $query->rowCount() > 0) {

    while ($row_news = $query->fetch()):
        $news_cat = $obj->getDataByField(NEWS_CAT, 'cat01id', $row_news['n01type']);
        $user = $obj->getDataByField("u01user", 'uin', $row_news['user_id']);
        $reactions = $obj->getNewsReactions($row_news['uin']);
        $reaction_total = isset($reactions['total']) ? (int) $reactions['total'] : 0;
        $r_good = isset($reactions['good']) ? (int) $reactions['good'] : 0;
        $r_bad = isset($reactions['bad']) ? (int) $reactions['bad'] : 0;
        $r_neutral = isset($reactions['neutral']) ? (int) $reactions['neutral'] : 0;
        $r_angry = isset($reactions['angry']) ? (int) $reactions['angry'] : 0;
        $reaction_tooltip = 'मन पर्यो: ' . $r_good . ', मन परेन: ' . $r_bad . ', तटस्थ: ' . $r_neutral . ', रिस उठ्यो: ' . $r_angry;

        $newslist .='<tr id="' . $row_news['uin'] . '">
                       ' . ((isset($cat) && $cat == 19) ? '<td><span></span></td>' : '') . '
                        <th>' . $sn . '</th>
                        <td><a href="' . SITE_URL . 'news-details/' . $row_news['uin'] . '/' . $row_news['posted_on'] . '" target="_blank">' . stripslashes($row_news['n01title']) . ' ' . (($row_news['n01draft'] == 1) ? '<strong style="color:#f00;">Draft</strong>' : '') . ' ' . (($row_news['scheduled'] == 1) ? '<strong style="color:blue;">Scheduled</strong>' : '') . ' </a></td>
                        <td>' . $news_cat['cat01category'] . '</td>
                        <td>'.(($row_news['user_id']>1)?'' . $user['u01fullname'] . '' : 'Admin').'</td>
                        <td>' . htmlspecialchars(!empty($row_news['mytime']) ? $row_news['mytime'] : $row_news['posted_on'], ENT_QUOTES, 'UTF-8') . '</td>';

        if (isset($cat) && $cat == 19):

            $newslist .= '<td>
                       ' . (($row_news['highlight'] == 1) ? '<a href="#" title="Highlight" onclick="change_status(' . $row_news['uin'] . ',0,\'highlight\',\'n01news\',\'normal\', this); return false;"><i class="fa fa-check-circle text-success"></i></a>' : '<a href="#" title="Not highlight" onclick="change_status(' . $row_news['uin'] . ',1,\'highlight\',\'n01news\',\'normal\', this); return false;"><i class="fa fa-times-circle text-muted"></i></a> ') . '
                        </td>

              <td>
          ' . (($row_news['headline'] == 1) ? '<a href="#" title="Headline" onclick="change_status(' . $row_news['uin'] . ',0,\'headline\',\'n01news\',\'normal\', this); return false;"><i class="fa fa-check-circle text-success"></i></a>' : '<a href="#" title="Not headline" onclick="change_status(' . $row_news['uin'] . ',1,\'headline\',\'n01news\',\'normal\', this); return false;"><i class="fa fa-times-circle text-muted"></i></a> ') . '
          </td>';
        endif;

        if (isset($cat) && $cat != 19):
            $newslist .= '<td>
          ' . (($row_news['featured'] == 1) ? '<a href="#" title="Featured" onclick="change_status(' . $row_news['uin'] . ',0,\'featured\',\'n01news\',\'normal\', this); return false;"><i class="fa fa-check-circle text-success"></i></a>' : '<a href="#" title="Not featured" onclick="change_status(' . $row_news['uin'] . ',1,\'featured\',\'n01news\',\'normal\', this); return false;"><i class="fa fa-times-circle text-muted"></i></a> ') . '
          </td>';
        endif;


            $newslist .='<td>' . $row_news['view'] . '</td>
                                <td title="' . htmlspecialchars($reaction_tooltip, ENT_QUOTES, 'UTF-8') . '" class="news-reactions-cell">' . $reaction_total . ' <small class="text-muted">👍' . $r_good . ' 👎' . $r_bad . ' ➖' . $r_neutral . ' 😡' . $r_angry . '</small></td>
                                <td><a href="?fol=form&amp;page=add-news&action=edit&id=' . $row_news['uin'] . '&type=' . $row_news['n01type'] . '" title="" class="btn btn-primary btn-xs"><i class="fa fa-edit"></i>Edit</a>';
        if ($previlage=='All'):
                    $newslist .='<a href="?fol=actpages&amp;page=act_adednews&delete=' . $row_news['uin'] . '&type=' . $row_news['n01type'] . '" title="" class="btn btn-danger btn-xs" onclick="return confirm(\'Delete / Uninstall cannot be undone! Are you sure you want to do this?\')"><i class="fa fa-close"></i>Delete</a></td>';
        endif;
        $newslist .= '</tr>';

        $sn++;
    endwhile;
}else {
    $newslist.='No Result Found';
}
$json_arr = array("newsList" => $newslist, "numPage" => $numPage, "count" => $count);

$result = json_encode($json_arr);

if ($result != "") {
    echo $result;
} else {
    echo 'error';
}
