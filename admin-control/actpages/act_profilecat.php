<?php
if (!($previlage == 'All' || (isset($arr_prev) && in_array(4, $arr_prev)))) {
    $obj->redirect('?page=404');
}

$obj->ensureTeamPermissionCatalog();

if (isset($_POST['submit']) && isset($_POST['action'])) {
    $action = $_POST['action'] === 'edit' ? 'edit' : 'add';
    $title = isset($_POST['category']) ? trim($_POST['category']) : '';
    if ($title === '') {
        Page_finder::set_message('Role name is required.', 'error');
        $obj->redirect('?page=profile_cat');
    }

    $role_type = isset($_POST['role_type']) ? $_POST['role_type'] : 'jr_admin';
    if (!in_array($role_type, array('super_admin', 'admin', 'jr_admin'), true)) {
        $role_type = 'jr_admin';
    }
    if ($role_type === 'super_admin' && $previlage !== 'All') {
        $role_type = 'admin';
    }

    $permissions = '1';
    if (!empty($_POST['full_access']) || $role_type === 'super_admin') {
        $permissions = 'All';
        $role_type = 'super_admin';
    } elseif (isset($_POST['permissions']) && is_array($_POST['permissions'])) {
        $permissions = $obj->normalizePermissionString(implode(',', $_POST['permissions']));
    } elseif (isset($_POST['role_preset']) && $_POST['role_preset'] !== '') {
        $presets = $obj->getTeamRolePermissionPresets();
        $key = $_POST['role_preset'];
        if (isset($presets[$key])) {
            $permissions = $presets[$key];
        }
    }

    if ($action === 'edit' && isset($_POST['id']) && (int) $_POST['id'] > 0) {
        $id = (int) $_POST['id'];
        $obj->tbl = 'p02prof_cat';
        $obj->val = array(
            'cat01category' => $title,
            'role_type' => $role_type,
            'permissions' => $permissions,
        );
        $obj->cond = array('cat01id' => $id);
        $obj->update();
        $synced = $obj->syncUsersAuthFromRole($id);
        Page_finder::set_message('Role updated. Synced permissions to ' . (int) $synced . ' team member(s).', 'success');
        $obj->redirect('?page=profile_cat');
    } elseif ($action === 'add') {
        $obj->tbl = 'p02prof_cat';
        $obj->val = array(
            'cat01category' => $title,
            'role_type' => $role_type,
            'permissions' => $permissions,
        );
        $obj->insert();
        Page_finder::set_message('Role created successfully.', 'success');
        $obj->redirect('?page=profile_cat');
    }
}

if (isset($_GET['delete']) && (int) $_GET['delete'] > 0) {
    $id = (int) $_GET['delete'];
    // Block delete if members still assigned
    try {
        $cnt = (int) $obj->db->query('SELECT COUNT(*) FROM u01user WHERE role = ' . $id)->fetchColumn();
        if ($cnt > 0) {
            Page_finder::set_message('Cannot delete: ' . $cnt . ' team member(s) still use this role. Reassign them first.', 'error');
            $obj->redirect('?page=profile_cat');
        }
    } catch (Exception $e) {}
    $obj->tbl = 'p02prof_cat';
    $obj->cond = array('cat01id' => $id);
    $obj->delete();
    Page_finder::set_message('Role removed successfully.', 'success');
    $obj->redirect('?page=profile_cat');
}

$obj->redirect('?page=profile_cat');
?>
