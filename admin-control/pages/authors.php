<?php
/**
 * Team list: our_team = Yes (news authors) + Super Admins (auth = All).
 * Super Admin always appears here so name / username / password can be edited.
 */
if ($previlage != 'All' && !(isset($arr_prev) && in_array(1, $arr_prev))) {
    $obj->redirect('?page=404');
    exit;
}
$filter_role = isset($_GET['role']) ? (int) $_GET['role'] : 0;
$res_prof_cat = $obj->select('p02prof_cat', '*', null, array('cat01category' => 'asc'));
$profile_cats = array();
if ($res_prof_cat) {
    while ($r = $res_prof_cat->fetch(PDO::FETCH_ASSOC)) $profile_cats[] = $r;
}
// Team members + Super Admins (auth All/ALL/all); optionally filter by role
$where = "(our_team = 1 OR our_team = '1' OR UPPER(TRIM(COALESCE(auth, ''))) = 'ALL')";
$params = array();
if ($filter_role > 0) {
    $where .= " AND (role = :role OR UPPER(TRIM(COALESCE(auth, ''))) = 'ALL')";
    $params[':role'] = $filter_role;
}
try {
    $sql = "SELECT * FROM u01user WHERE " . $where . " ORDER BY CASE WHEN UPPER(TRIM(COALESCE(auth, ''))) = 'ALL' THEN 0 ELSE 1 END, u01fullname ASC";
    $stmt = $obj->db->prepare($sql);
    $stmt->execute($params);
    $team_members = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : array();
} catch (Exception $e) {
    $team_members = array();
}
// Always include the logged-in Super Admin if missing (auth casing / edge cases)
if ($previlage === 'All' && !empty($auth)) {
    $seen = false;
    foreach ($team_members as $tm) {
        if ((int) $tm['uin'] === (int) $auth) {
            $seen = true;
            break;
        }
    }
    if (!$seen) {
        $self = $obj->getDataByField('u01user', 'uin', (int) $auth);
        if (is_array($self) && !empty($self['uin'])) {
            array_unshift($team_members, $self);
        }
    }
}
$title = 'Team';
$cat_name = '';
if ($filter_role > 0) {
    $cr = $obj->getDataByField('p02prof_cat', 'cat01id', $filter_role);
    $cat_name = $cr && isset($cr['cat01category']) ? $cr['cat01category'] : '';
    if ($cat_name !== '') $title = 'Team — ' . $cat_name;
}
?>
<article class="module">
    <header>
        <h2><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></h2>
        <a href="?fol=form&amp;page=add-user&amp;action=add" class="btn btn-primary btn-sm"><i class="fa fa-plus"></i> Add Member</a>
    </header>
    <section>
        <p class="help-block">Team members appear as news authors. <strong>Super Admin</strong> is always listed here so you can edit name and login. Set other roles under Team → Roles.</p>
        <div class="form-group margin-bottom">
            <label for="author-role-filter">Filter by role</label>
            <select class="form-control" id="author-role-filter" style="max-width:280px;" onchange="window.location='?page=authors&role='+this.value;">
                <option value="0">— All team members —</option>
                <?php foreach ($profile_cats as $pc): ?>
                <option value="<?php echo (int) $pc['cat01id']; ?>"<?php echo ($filter_role === (int) $pc['cat01id']) ? ' selected' : ''; ?>><?php echo htmlspecialchars(Functions::fixNepaliMojibake($pc['cat01category']), ENT_QUOTES, 'UTF-8'); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-bordered">
                <thead>
                    <tr class="active">
                        <th>S.n</th>
                        <th>Full Name</th>
                        <th>Role</th>
                        <th>Username</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sn = 1;
                    foreach ($team_members as $u):
                        $is_super = (isset($u['auth']) && strtoupper(trim((string) $u['auth'])) === 'ALL');
                        $role_id = isset($u['role']) ? (int) $u['role'] : 0;
                        $roleRow = $role_id > 0 ? $obj->getDataByField('p02prof_cat', 'cat01id', $role_id) : null;
                        $roleName = $roleRow && isset($roleRow['cat01category']) ? Functions::fixNepaliMojibake($roleRow['cat01category']) : '—';
                        if ($is_super) {
                            $roleName = 'Super Admin';
                        }
                    ?>
                    <tr>
                        <td><?php echo $sn++; ?></td>
                        <td><?php echo htmlspecialchars(isset($u['u01fullname']) ? $u['u01fullname'] : '', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($roleName, ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars(isset($u['u01username']) ? $u['u01username'] : '', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <a href="?fol=form&amp;page=add-user&amp;action=edit&amp;id=<?php echo (int) $u['uin']; ?>" class="btn btn-primary btn-xs"><i class="fa fa-edit"></i> Edit</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($team_members)): ?>
                    <tr><td colspan="5">No team members yet. <a href="?fol=form&amp;page=add-user&amp;action=add">Add a member</a>.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="row">
            <div class="col-md-6">
                <p><strong>Total : <?php echo count($team_members); ?></strong></p>
            </div>
        </div>
    </section>
</article>
