<?php

include '../../system/application_top.php';
if (isset($_POST['date']) && $_POST['date'] != "") {
    $time = (int) $_POST['date'];
    $today = date('Y-m-d');
    switch ($time) {
        case 0: $cond = "DATE(mytime)='" . $today . "'";
            break;
        case 1: $cond = 'DATE(mytime) = DATE(DATE_SUB(NOW(), INTERVAL 1 DAY))';
            break;
        case 7: $cond = 'mytime >= DATE_SUB(NOW(), INTERVAL 1 WEEK)';
            break;
        case 30: $cond = 'mytime >= DATE_SUB(NOW(), INTERVAL 1 MONTH)';
            break;
        default: $cond = "DATE(mytime)='" . $today . "'";
            break;
    }
    $sn = 1; 
   $authid = $_SESSION['authid'];
   $previlage = $usrPrev->checkPrevilage($authid); 
  if($previlage=='All'){
    $sql = "SELECT * FROM " . NEWS . " WHERE " . $cond . $obj->adminNewsOrderBySql() . " LIMIT 400";
   }else{
   $sql = "SELECT * FROM " . NEWS . " WHERE user_id=" . (int) $authid . " AND " . $cond . $obj->adminNewsOrderBySql() . " LIMIT 400";
   }

    $query = $obj->db->query($sql);
     $count = $obj->countRow($query);
    if ($query->rowCount() > 0) {
        $newslist='';
        while ($row_news = $query->fetch()):
            $news_cat = $obj->getDataByField(NEWS_CAT, 'cat01id', $row_news['n01type']);
            $user= $obj->getDataByField("u01user", 'uin', $row_news['user_id']);
            $reactions = $obj->getNewsReactions($row_news['uin']);
            $reaction_total = isset($reactions['total']) ? (int) $reactions['total'] : 0;

            $newslist .='<tr id="' . $row_news['uin'] . '">
                       ' . ((isset($cat) && $cat == 19) ? '<td><span></span></td>' : '') . '
                        <th>' . $sn . '</th>
                        <td><a href="' . SITE_URL . 'news-details/' . $row_news['uin'] . '/' . $row_news['posted_on'] . '" target="_blank">' . stripslashes($row_news['n01title']) . ' ' . (($row_news['n01draft'] == 1) ? '<strong style="color:#f00;">Draft</strong>' : '') . ' ' . (($row_news['scheduled'] == 1) ? '<strong style="color:blue;">Scheduled</strong>' : '') . ' </a></td>
                        <td>' . $news_cat['cat01category'] . '</td>
                        <td>'.(($row_news['user_id']>1)?'' . $user['u01fullname'] . '' : 'Admin').'</td>
                        <td>' . htmlspecialchars(!empty($row_news['mytime']) ? $row_news['mytime'] : $row_news['posted_on'], ENT_QUOTES, 'UTF-8') . '</td>
                        ';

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
                     <td title="जम्मा प्रतिक्रिया">' . $reaction_total . '</td>
                     <td><a href="?fol=form&amp;page=add-news&action=edit&id=' . $row_news['uin'] . '&type=' . $row_news['n01type'] . '" title="" class="btn btn-primary btn-xs"><i class="fa fa-edit"></i>Edit</a>';
      
  if ($previlage=='All'):
            $newslist .='<a href="?fol=actpages&amp;page=act_adednews&delete=' . $row_news['uin'] . '&type=' . $row_news['n01type'] . '" title="" class="btn btn-danger btn-xs" onclick="return confirm(\'Delete / Uninstall cannot be undone! Are you sure you want to do this?\')"><i class="fa fa-close"></i>Delete</a>';
        endif;
        $newslist .= '</td></tr>';
            $sn++;
        endwhile;
        echo json_encode(array("result" => $newslist,"count"=>$count));
    }else {
        echo json_encode(array("result" => "No Result Found!"));
    }
 }

