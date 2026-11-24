<?php
if (!($previlage == 'All' || (isset($arr_prev) && in_array(4, $arr_prev)))) {
    $obj->redirect('?page=404');
}
$obj->ensureTeamPermissionCatalog();
$total_cat = $obj->countRow($obj->select('p02prof_cat', 'cat01id'));
$resType = $obj->select('p02prof_cat', '*', null, array('cat01id' => 'asc'));
?>
<article class="module">
    <header>
        <h2>Team Roles &amp; Permissions</h2>
        <a href="?fol=form&amp;page=add-profilecat" class="btn btn-primary btn-sm"><i class="fa fa-plus"></i> Add Role</a>
    </header>
    <section>
        <p class="help-block">Define roles for your newsroom (Editor, Reporter, Ads…). Permissions control what each role can open in admin. Changing a role updates members who use it.</p>
        <div class="table-responsive">
            <table class="table table-hover table-bordered">
                <thead>
                    <tr class="active">
                        <th style="width:50px;">#</th>
                        <th>Role</th>
                        <th>Permissions</th>
                        <th style="width:90px;">Members</th>
                        <th style="width:160px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sn = 1;
                    if ($resType) {
                        while ($row_type = $resType->fetch(PDO::FETCH_ASSOC)):
                            $perm = $obj->getProfCatPermissions((int) $row_type['cat01id']);
                            $labels = $obj->formatPermissionLabels($perm);
                            $memberCount = 0;
                            try {
                                $memberCount = (int) $obj->db->query('SELECT COUNT(*) FROM u01user WHERE role = ' . (int) $row_type['cat01id'])->fetchColumn();
                            } catch (Exception $e) {}
                    ?>
                        <tr>
                            <td><?php echo $sn; ?></td>
                            <td><strong><?php echo htmlspecialchars(Functions::fixNepaliMojibake($row_type['cat01category']), ENT_QUOTES, 'UTF-8'); ?></strong></td>
                            <td>
                                <?php foreach ($labels as $lb): ?>
                                <span class="label label-info" style="display:inline-block;margin:2px 3px 2px 0;padding:4px 8px;font-weight:500;"><?php echo htmlspecialchars($lb, ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php endforeach; ?>
                            </td>
                            <td><?php echo (int) $memberCount; ?></td>
                            <td>
                                <a href="?fol=form&amp;page=add-profilecat&amp;id=<?php echo (int) $row_type['cat01id']; ?>" class="btn btn-primary btn-xs"><i class="fa fa-edit"></i> Edit</a>
                                <a href="?fol=actpages&amp;page=act_profilecat&amp;delete=<?php echo (int) $row_type['cat01id']; ?>" onclick="return confirm('Delete this role?');" class="btn btn-danger btn-xs"><i class="fa fa-close"></i></a>
                            </td>
                        </tr>
                    <?php
                            $sn++;
                        endwhile;
                    }
                    if ($sn === 1):
                    ?>
                        <tr><td colspan="5">No roles yet. <a href="?fol=form&amp;page=add-profilecat">Create your first role</a>.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <p><strong>Total roles: <?php echo (int) $total_cat; ?></strong></p>
    </section>
</article>
