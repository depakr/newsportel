<?php
$obj->ensureTeamPermissionCatalog();
if (isset($_GET['id']) && (int) $_GET['id'] > 0) {
    $action = 'edit';
    $id = (int) $_GET['id'];
    $row = $obj->getDataByField('p02prof_cat', 'cat01id', $id);
    if (!is_array($row) || !isset($row['cat01id'])) {
        $row = null;
        $action = 'add';
    }
} else {
    $action = 'add';
    $row = null;
}
$catalog = $obj->getTeamPermissionCatalog();
$presets = $obj->getTeamRolePermissionPresets();
$role_type = isset($row['role_type']) ? $row['role_type'] : 'jr_admin';
$permRaw = isset($row['permissions']) && $row['permissions'] !== ''
    ? $obj->normalizePermissionString($row['permissions'])
    : (isset($presets[$role_type]) ? $presets[$role_type] : '1,3');
$selected = ($permRaw === 'All')
    ? array_keys($catalog)
    : array_map('intval', array_filter(explode(',', $permRaw)));
$is_super = ($role_type === 'super_admin' || $permRaw === 'All');
?>
<article class="module">
    <header>
        <h2><?php echo $action === 'edit' ? 'Edit Team Role' : 'Add Team Role'; ?></h2>
        <a href="?page=profile_cat" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> Back to Roles</a>
    </header>
    <section>
        <form method="post" id="form-team-role" action="?fol=actpages&amp;page=act_profilecat">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="categoryTitle">Role name</label>
                        <input type="text" name="category" value="<?php echo isset($row['cat01category']) ? htmlspecialchars($row['cat01category'], ENT_QUOTES, 'UTF-8') : ''; ?>" class="form-control" id="categoryTitle" required placeholder="e.g. सम्पादक, रिपोर्टर, Ads Manager">
                    </div>
                    <div class="form-group">
                        <label for="role_preset">Quick preset</label>
                        <select name="role_preset" id="role_preset" class="form-control">
                            <option value="">— Choose a preset —</option>
                            <option value="jr_admin" data-type="jr_admin" data-perm="1,3">Reporter — News + Media</option>
                            <option value="editor" data-type="admin" data-perm="1,3,5">Editor — News, Media, E-Paper</option>
                            <option value="admin" data-type="admin" data-perm="1,2,3,4,5,6,7">Editor-in-Chief — almost full</option>
                            <option value="ads" data-type="jr_admin" data-perm="2,3">Ads Manager — Ads + Media</option>
                            <option value="media" data-type="jr_admin" data-perm="3">Media only</option>
                            <?php if ($previlage === 'All'): ?>
                            <option value="super_admin" data-type="super_admin" data-perm="All">Publisher / Super Admin — full access</option>
                            <?php endif; ?>
                        </select>
                        <p class="help-block">Presets fill the checkboxes below. You can still customize.</p>
                    </div>
                    <input type="hidden" name="role_type" id="role_type" value="<?php echo htmlspecialchars($role_type, ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Permissions</label>
                        <p class="help-block" style="margin-top:0;">What this role can access in admin. Saving updates all team members with this role.</p>
                        <div class="team-perm-grid" id="team-perm-grid"<?php echo $is_super ? ' style="opacity:.55;pointer-events:none;"' : ''; ?>>
                            <?php foreach ($catalog as $pid => $meta): ?>
                            <label class="team-perm-item">
                                <input type="checkbox" name="permissions[]" value="<?php echo (int) $pid; ?>" class="team-perm-cb" <?php echo in_array((int) $pid, $selected, true) ? 'checked' : ''; ?><?php echo $is_super ? ' disabled' : ''; ?>>
                                <span class="team-perm-text">
                                    <strong><?php echo htmlspecialchars($meta['label'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                    <small><?php echo htmlspecialchars($meta['desc'], ENT_QUOTES, 'UTF-8'); ?></small>
                                </span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                        <?php if ($previlage === 'All'): ?>
                        <label class="team-perm-item team-perm-item--full" style="margin-top:10px;">
                            <input type="checkbox" name="full_access" id="full_access" value="1" <?php echo $is_super ? 'checked' : ''; ?>>
                            <span class="team-perm-text">
                                <strong>Full access (Super Admin)</strong>
                                <small>Site settings + all modules. Only assign to trusted publishers.</small>
                            </span>
                        </label>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="form-group">
                <input type="hidden" name="action" value="<?php echo htmlspecialchars($action, ENT_QUOTES, 'UTF-8'); ?>">
                <?php if ($action === 'edit' && isset($row['cat01id'])): ?>
                <input type="hidden" name="id" value="<?php echo (int) $row['cat01id']; ?>">
                <?php endif; ?>
                <button type="submit" name="submit" class="btn btn-primary btn-lg"><?php echo $action === 'edit' ? 'Update Role' : 'Create Role'; ?></button>
            </div>
        </form>
    </section>
</article>
<style>
.team-perm-grid { display: flex; flex-direction: column; gap: 8px; }
.team-perm-item { display: flex; gap: 10px; align-items: flex-start; padding: 10px 12px; border: 1px solid #dde3ea; border-radius: 8px; background: #fff; margin: 0; cursor: pointer; }
.team-perm-item:hover { border-color: #2c7ab9; }
.team-perm-item--full { border-color: #c9a227; background: #fffbeb; }
.team-perm-text { display: flex; flex-direction: column; gap: 2px; }
.team-perm-text small { color: #666; font-weight: normal; }
.team-perm-item input { margin-top: 3px; }
</style>
<script>
(function () {
    var preset = document.getElementById('role_preset');
    var roleType = document.getElementById('role_type');
    var full = document.getElementById('full_access');
    var grid = document.getElementById('team-perm-grid');
    var boxes = document.querySelectorAll('.team-perm-cb');
    function setFull(on) {
        if (full) full.checked = !!on;
        if (grid) {
            grid.style.opacity = on ? '.55' : '1';
            grid.style.pointerEvents = on ? 'none' : '';
        }
        boxes.forEach(function (cb) {
            cb.disabled = !!on;
            if (on) cb.checked = true;
        });
        if (on) roleType.value = 'super_admin';
    }
    function applyPerm(csv) {
        if (csv === 'All') { setFull(true); return; }
        setFull(false);
        var set = {};
        (csv || '').split(',').forEach(function (p) { set[String(parseInt(p, 10))] = true; });
        boxes.forEach(function (cb) { cb.checked = !!set[cb.value]; });
    }
    if (preset) {
        preset.addEventListener('change', function () {
            var opt = preset.options[preset.selectedIndex];
            if (!opt || !opt.value) return;
            roleType.value = opt.getAttribute('data-type') || 'jr_admin';
            applyPerm(opt.getAttribute('data-perm') || '1');
        });
    }
    if (full) {
        full.addEventListener('change', function () {
            if (full.checked) {
                setFull(true);
            } else {
                setFull(false);
                roleType.value = 'admin';
            }
        });
    }
})();
</script>
