<?php

include '../../system/application_top.php';

$page = (int) $_POST['page'];
$perPage = (int) $_POST['perPage'];
if ($page == 1) {
    $start = 0;
} else {
    $start = ($page - 1) * $perPage;
}

$sn = 1;
$query = $obj->select("tbl_news_cmnt", "*", NULL, array("uin" => "desc"), array($start, $perPage));
$count = $obj->countRow($obj->select("tbl_news_cmnt", "uin"));
$numPage = ceil($count / $perPage);
$newslist = '';
if ($query->rowCount() > 0) {
    $newslist .='<thead>
                    <tr class="active">
                        <th>Sn.</th>
                        <th>Charcha Title</th>                        
                        <th>Comment</th>
                        <th>Comment By</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="">';
    while ($data = $query->fetch()):
        $news = $obj->getDataByField("n01news", 'uin', $data['news_id']);
        $newslist .= '<tr>
    <th>' . $sn . '</th>
    <td>' . $news['n01title'] . '</td> 
    <td>' . $data['c02comment'] . '</td> 
    <td>' . $data['c02name'] . '</td> 
    <td>' . $data['posted_date'] . '</td> ';
        $newslist .= '<td>
                    ' . (($data['status'] == 1) ? '<a href="#" title="Published" onclick="change_status(' . $data['uin'] . ',0,\'status\',\'tbl_news_cmnt\',\'normal\'); return false;"><i class="fa fa-check-circle text-success"></i></a>' : '<a href="#" title="Unpublished" onclick="change_status(' . $data['uin'] . ',1,\'status\',\'tbl_news_cmnt\',\'normal\'); return false;"><i class="fa fa-times-circle text-muted"></i></a> ') . '
                     </td>';

        $newslist .= '<td><a href="?fol=actpages&amp;page=act_adedcomment&delete=' . $data['uin'] . '" title="" class="btn btn-danger btn-xs"><i class="fa fa-close"></i>Delete</a></td>
   </tr>';
        $sn++;
    endwhile;
    $newslist .= '</tbody>';
}else {
    $newslist.='No Result Found!!';
}
echo json_encode(array("result" => $newslist, "numPage" => $numPage, "total_data" => $count));
