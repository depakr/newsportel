<?php
$obj->ensureAuthorizationUserManagement();
if (isset($_GET['id'])) {
    $action = "edit";
    $id = (int) $_GET['id'];
    $row = $obj->getDataByField("u01user", 'uin', $id);
} else {
    $action = "add";
    $id = 0;
}
$res_prof_cat = $obj->select("p02prof_cat", "*", null, array("cat01id" => "asc"));
$current_user_row = isset($auth) ? $obj->getDataByField("u01user", "uin", $auth) : null;
$is_super_admin = ($previlage === 'All');
$editing_super_admin = (isset($row['auth']) && $row['auth'] === 'All');
?>

<link href="assets/css/password.css" rel="stylesheet">
<form method="post" action="?fol=actpages&amp;page=act_adeduser" enctype="multipart/form-data">
    <div class="row">
        <div class="col-sm-8 col-md-8  col-lg-9">
            <article class="module">
                <header>
                    <h2>Add User</h2>
                </header>
                <section>
                    <div class="form-group">
                        <label for="userFirstName">First Name</label>
                        <input type="text" name="fullname" class="form-control" id="userFirstName" value="<?php if (isset($row)) echo stripslashes($row['u01fullname']); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="userEmail">Email</label>
                        <input type="email" name="email" class="form-control" id="userEmail" value="<?php if (isset($row)) echo stripslashes($row['u01email']); ?>" >
                    </div>
                    
                    <div class="form-group">
                        <label for="userUsername">Username</label>
                        <input type="text" name="username" value="<?php if (isset($row)) echo stripslashes($row['u01username']); ?>" class="form-control" id="userUsername">
                    </div>
                    
                    <!--<div class="form-group">
                        <label for="userContact">Contact Number</label>
                        <input type="number" name="contact" class="form-control" id="userContact" value="<?php if (isset($row)) echo stripslashes($row['u01contact']); ?>">
                    </div>

                    <div class="form-group">
                        <label for="userAddress">Address</label>
                        <input type="text" name="address" class="form-control" id="userAddress" value="<?php if (isset($row)) echo stripslashes($row['u01address']); ?>">
                    </div>-->

                    <div class="form-group">
                        <label for="userRole">Team role</label>
                        <?php if ($editing_super_admin): ?>
                            <p class="form-control-static"><strong>Super Admin</strong> – full access</p>
                            <input type="hidden" name="role" value="<?php echo isset($row['role']) ? (int)$row['role'] : 0; ?>">
                        <?php else:
                            $rolePermMap = array();
                            $res_prof_cat2 = $obj->select("p02prof_cat", "*", null, array("cat01id" => "asc"));
                        ?>
                        <select class="form-control" name="role" id="userRole" required>
                            <option value="">Choose role</option>
                            <?php
                            while ($row_cat = $res_prof_cat->fetch()):
                                $rt = isset($row_cat['role_type']) ? $row_cat['role_type'] : 'jr_admin';
                                $label = htmlspecialchars(Functions::fixNepaliMojibake($row_cat['cat01category']), ENT_QUOTES, 'UTF-8');
                                $permStr = $obj->getProfCatPermissions((int) $row_cat['cat01id']);
                                $rolePermMap[(int) $row_cat['cat01id']] = $permStr;
                                if ($rt === 'super_admin' && !$is_super_admin) continue;
                            ?>
                            <option value="<?php echo (int) $row_cat['cat01id']; ?>" data-perm="<?php echo htmlspecialchars($permStr, ENT_QUOTES, 'UTF-8'); ?>"<?php if (isset($row) && (int)$row_cat['cat01id'] == (int)$row['role']) echo ' selected'; ?>><?php echo $label; ?></option>
                            <?php endwhile; ?>
                        </select>
                        <p class="help-block" id="role-perm-hint">Permissions come from <strong>Team → Roles</strong>. Changing the role updates access below.</p>
                        <?php endif; ?>
                    </div>

                    <?php if ($action == 'add'): ?>
                        <div class="form-group">
                            <label for="userPassword">Password</label> (Strong password is more secured)
                            <input type="password" name="password" id="password" class="form-control" id="userPassword">
                        </div>
                        <div class="form-group" style="display: none;" id="p-bar">
                            <div class="pass_progress red">
                                <span class="bar" style="width:0%"></span>
                                <small class="feedback"></small>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="userRePassword">Confirm Password</label>
                            <input type="password"  class="form-control" id="repass">
                        </div>
                    <?php else: ?>
                        <div class="form-group">
                            <label>Change password</label> (leave blank to keep current)
                            <input type="password" name="new_password" class="form-control" id="new_password" placeholder="New password" autocomplete="new-password">
                        </div>
                        <div class="form-group">
                            <label for="confirm_password">Confirm new password</label>
                            <input type="password" name="confirm_password" class="form-control" id="confirm_password" placeholder="Confirm new password" autocomplete="new-password">
                        </div>
                    <?php endif; ?>

                </section>
            </article>
        </div>
        <div class="col-sm-4 col-md-4 col-lg-3">
            <article class="module">
                <header>
                    <h2>Image</h2>
                </header>
                <section>
                    <div class="bs-upload-image" <?php
                    if ($action == 'add') {
                        echo 'style="display: none;"';
                    }
                    ?> id="thumbnail" data-toggle="modal" data-target=".bs-modal-lg">
                        <?php if (isset($row) && $row['u01image'] != ""): ?>
                            <img src="../uploads/users/thumbs/<?php echo $row['u01image']; ?>">
<?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="userImage"></label>
                        <input type="file" name="image" onchange="readURL(this);" class="form-control" id="image">
                    </div>
                </section>
            </article>

            <article class="module">
                <header>
                    <h2>Permissions</h2>
                </header>
                <section>
                    <?php if ($editing_super_admin): ?>
                        <p class="form-control-static text-success"><strong>Super Admin – full access.</strong></p>
                    <?php else:
                        $obj->ensureTeamPermissionCatalog();
                        $catalog = $obj->getTeamPermissionCatalog();
                        $auth = array();
                        if (isset($row) && isset($row['auth'])) {
                            if (strtoupper(trim((string)$row['auth'])) === 'ALL') {
                                $auth = array_map('strval', array_keys($catalog));
                            } else {
                                $auth = array_map('strval', array_filter(explode(',', (string)$row['auth'])));
                            }
                        }
                    ?>
                    <p class="help-block">Auto-filled from the selected role. Super Admin can tweak per member if needed.</p>
                    <div class="bs-multiselect" id="member-perm-box">
                        <ul>
                            <?php foreach ($catalog as $pid => $meta): ?>
                            <li>
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox" name="auth[]" class="member-perm-cb" value="<?php echo (int) $pid; ?>" <?php echo in_array((string)$pid, $auth, true) ? 'checked' : ''; ?><?php echo $is_super_admin ? '' : ' onclick="return false;"'; ?>>
                                        <?php echo htmlspecialchars($meta['label'], ENT_QUOTES, 'UTF-8'); ?>
                                        <small class="text-muted"> — <?php echo htmlspecialchars($meta['desc'], ENT_QUOTES, 'UTF-8'); ?></small>
                                    </label>
                                </div>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <script>
                    (function(){
                        var sel = document.getElementById('userRole');
                        if (!sel) return;
                        function apply() {
                            var opt = sel.options[sel.selectedIndex];
                            if (!opt) return;
                            var perm = opt.getAttribute('data-perm') || '';
                            var boxes = document.querySelectorAll('.member-perm-cb');
                            if (perm === 'All') {
                                boxes.forEach(function(cb){ cb.checked = true; });
                                return;
                            }
                            var set = {};
                            perm.split(',').forEach(function(p){ set[String(parseInt(p,10))] = true; });
                            boxes.forEach(function(cb){ cb.checked = !!set[cb.value]; });
                        }
                        sel.addEventListener('change', apply);
                        if (sel.value) apply();
                    })();
                    </script>
                    <?php endif; ?>
                </section>
            </article>

            <div class="form-group">
                <label>Account status</label>
                <input type="radio" name="status" value="1" id="status_active" <?php if (!isset($row['status']) || (int)$row['status'] === 1) echo 'checked'; ?>> <label for="status_active">Active</label>
                <input type="radio" name="status" value="0" id="status_locked" <?php if (isset($row['status']) && (int)$row['status'] === 0) echo 'checked'; ?>> <label for="status_locked">Locked</label>
                <p class="help-block">Locked users cannot log in. They will see &quot;User account is locked&quot; when they try.</p>
            </div>
            <div class="form-group">
                <label>Team member</label>
                <input type="radio" name="our_team" value="1" id="our_team_yes" <?php if (!isset($row) || (isset($row['our_team']) && (int)$row['our_team'] === 1)) echo 'checked'; ?>> <label for="our_team_yes">Yes</label>
                <input type="radio" name="our_team" value="0" id="our_team_no" <?php if (isset($row) && (int)$row['our_team'] === 0) echo 'checked'; ?>> <label for="our_team_no">No</label>
                <p class="help-block">Team members can be selected as news authors.</p>
            </div>

            <input type="hidden" name="id" value="<?php echo $id ?>" class="form-control">
            <input type="hidden" name="action" value="<?php echo $action ?>" class="form-control">
            <button type="submit" name="submit" class="btn margin-top btn-primary btn-lg btn-block">Save</button>

        </div>
    </div>
</form>

<script src="http://malsup.github.com/jquery.form.js"></script>
<script src="assets/js/moment.js"></script>
<script>
                            var password = document.getElementById("password"), confirm_password = document.getElementById("repass");
                            function validatePassword() {
                                if (password.value != repass.value) {
                                    confirm_password.setCustomValidity("Passwords Don't Match");
                                } else {
                                    confirm_password.setCustomValidity('');
                                }
                            }
                            password.onchange = validatePassword;
                            confirm_password.onkeyup = validatePassword;
                            var newPass = document.getElementById("new_password");
                            var confirmPass = document.getElementById("confirm_password");
                            if (newPass && confirmPass) {
                                function validateNewPassword() {
                                    if (newPass.value !== "" && newPass.value !== confirmPass.value) confirmPass.setCustomValidity("Passwords don't match");
                                    else confirmPass.setCustomValidity("");
                                }
                                newPass.onchange = validateNewPassword;
                                confirmPass.onkeyup = validateNewPassword;
                            }

                            function readURL(input) {

                                $('#thumbnail').show();
                                if (input.files && input.files[0]) {
                                    var reader = new FileReader();

                                    reader.onload = function (e) {
                                        $('#thumbnail').html('<img src="' + e.target.result + '"  height="200"/>');

                                    };

                                    reader.readAsDataURL(input.files[0]);
                                }
                            }
</script>
<script src="assets/js/password.js"></script>
