<?php
header('Content-Type: application/json; charset=utf-8');
include '../../system/application_top.php';

$page = isset($_POST['page']) ? (int) $_POST['page'] : 1;
$perPage = isset($_POST['perPage']) ? (int) $_POST['perPage'] : 20;
if ($page < 1) $page = 1;
if ($perPage < 1) $perPage = 20;
$start = ($page - 1) * $perPage;

$query = null;
$count = 0;
try {
    if (isset($_POST['category']) && (int) $_POST['category'] > 0) {
        $cat = (int) $_POST['category'];
        $query = $obj->db->query("SELECT * FROM u01user WHERE role = " . $cat . " ORDER BY uin DESC LIMIT " . (int) $start . ", " . (int) $perPage);
        $countStmt = $obj->db->query("SELECT COUNT(*) FROM u01user WHERE role = " . $cat);
        $count = $countStmt ? (int) $countStmt->fetchColumn() : 0;
    } else {
        $query = $obj->db->query("SELECT * FROM u01user ORDER BY uin DESC LIMIT " . (int) $start . ", " . (int) $perPage);
        $countStmt = $obj->db->query("SELECT COUNT(*) FROM u01user");
        $count = $countStmt ? (int) $countStmt->fetchColumn() : 0;
    }
} catch (Exception $e) {
    $count = 0;
    $query = null;
}

$numPage = $perPage > 0 ? (int) ceil($count / $perPage) : 1;
if ($numPage < 1) $numPage = 1;
$newslist = '';
if ($query && $query->rowCount() > 0) {
    while ($user = $query->fetch(PDO::FETCH_ASSOC)) {
        $roleRow = $obj->getDataByField('p02prof_cat', 'cat01id', isset($user['role']) ? $user['role'] : 0);
        if (!is_array($roleRow) || !isset($roleRow['cat01category'])) {
            $roleRow = $obj->getDataByField('user_cat', 'cat01id', isset($user['role']) ? $user['role'] : 0);
        }
        $roleName = is_array($roleRow) && isset($roleRow['cat01category']) ? $roleRow['cat01category'] : '—';
        if ($roleName === '—' && isset($user['auth']) && $user['auth'] === 'All') {
            $roleName = 'Super Admin';
        }
        $status = (isset($user['status']) && (int)$user['status'] === 0) ? 'Locked' : 'Active';
        $newsRes = $obj->getAllDataByField(NEWS, 'user_id', $user['uin']);
        $postCount = $newsRes ? $newsRes->rowCount() : 0;
        $newslist .= '<tr>
    <th><input type="checkbox" value="' . (int) $user['uin'] . '"></th>
    <td>' . htmlspecialchars(isset($user['u01fullname']) ? $user['u01fullname'] : '', ENT_QUOTES, 'UTF-8') . '</td>
    <td>' . htmlspecialchars(isset($user['u01username']) ? $user['u01username'] : '', ENT_QUOTES, 'UTF-8') . '</td>
    <td>' . htmlspecialchars(isset($user['u01email']) ? $user['u01email'] : '', ENT_QUOTES, 'UTF-8') . '</td>
    <td>' . htmlspecialchars($roleName, ENT_QUOTES, 'UTF-8') . '</td>
    <td>' . htmlspecialchars($status, ENT_QUOTES, 'UTF-8') . '</td>
    <td>' . (int) $postCount . '</td>
    <td><a href="?fol=form&page=add-user&action=edit&id=' . (int) $user['uin'] . '" class="btn btn-primary btn-xs"><i class="fa fa-edit"></i> Edit</a>
        <a href="?fol=actpages&amp;page=act_adeduser&delete=' . (int) $user['uin'] . '" onclick="return confirm(\'Delete cannot be undone. Continue?\');" class="btn btn-danger btn-xs"><i class="fa fa-close"></i> Delete</a></td>
</tr>';
    }
} else {
    $newslist .= '<tr><td colspan="8">No Result Found</td></tr>';
}
echo json_encode(array("result" => $newslist, "numPage" => $numPage, "total_data" => $count));
