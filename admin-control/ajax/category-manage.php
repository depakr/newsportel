<?php
/**
 * AJAX: news category manage — reorder, move, delete, bulk menu.
 */
include '../../system/application_top.php';
header('Content-Type: application/json; charset=UTF-8');

if (empty($_SESSION['authid'])) {
    echo json_encode(array('ok' => false, 'error' => 'Unauthorized'));
    exit;
}

$obj->ensureCategoryParentColumn();
$action = isset($_POST['action']) ? trim((string) $_POST['action']) : '';

function hc_cat_json($ok, $extra = array()) {
    echo json_encode(array_merge(array('ok' => (bool) $ok), $extra));
    exit;
}

function hc_cat_siblings(PDO $db, $parentId) {
    $st = $db->prepare('SELECT cat01id, menu_order FROM n02news_cat WHERE parent_id = ? ORDER BY menu_order ASC, cat01id ASC');
    $st->execute(array((int) $parentId));
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

function hc_cat_renumber(PDO $db, $parentId) {
    $siblings = hc_cat_siblings($db, $parentId);
    $ord = 1;
    $up = $db->prepare('UPDATE n02news_cat SET menu_order = ? WHERE cat01id = ?');
    foreach ($siblings as $row) {
        $up->execute(array($ord++, (int) $row['cat01id']));
    }
}

if ($action === 'toggle_menu') {
    $id = (int) (isset($_POST['id']) ? $_POST['id'] : 0);
    $value = (int) (isset($_POST['value']) ? $_POST['value'] : 0);
    if ($id < 1) hc_cat_json(false, array('error' => 'Invalid id'));
    $st = $obj->db->prepare('UPDATE n02news_cat SET menu = ? WHERE cat01id = ?');
    $st->execute(array($value ? 1 : 0, $id));
    hc_cat_json(true, array('menu' => $value ? 1 : 0));
}

if ($action === 'toggle_status') {
    $id = (int) (isset($_POST['id']) ? $_POST['id'] : 0);
    $value = (int) (isset($_POST['value']) ? $_POST['value'] : 0);
    if ($id < 1) hc_cat_json(false, array('error' => 'Invalid id'));
    $st = $obj->db->prepare('UPDATE n02news_cat SET status = ? WHERE cat01id = ?');
    $st->execute(array($value ? 1 : 0, $id));
    hc_cat_json(true, array('status' => $value ? 1 : 0));
}

if ($action === 'bulk_menu') {
    $ids = isset($_POST['ids']) && is_array($_POST['ids']) ? $_POST['ids'] : array();
    $value = (int) (isset($_POST['value']) ? $_POST['value'] : 0);
    $clean = array();
    foreach ($ids as $id) {
        $id = (int) $id;
        if ($id > 0) $clean[] = $id;
    }
    if (empty($clean)) hc_cat_json(false, array('error' => 'No categories selected'));
    $in = implode(',', $clean);
    $obj->db->exec('UPDATE n02news_cat SET menu = ' . ($value ? 1 : 0) . ' WHERE cat01id IN (' . $in . ')');
    hc_cat_json(true, array('count' => count($clean)));
}

if ($action === 'move') {
    $id = (int) (isset($_POST['id']) ? $_POST['id'] : 0);
    $dir = isset($_POST['dir']) ? trim((string) $_POST['dir']) : '';
    if ($id < 1 || ($dir !== 'up' && $dir !== 'down')) hc_cat_json(false, array('error' => 'Invalid'));
    $st = $obj->db->prepare('SELECT cat01id, parent_id, menu_order FROM n02news_cat WHERE cat01id = ?');
    $st->execute(array($id));
    $cur = $st->fetch(PDO::FETCH_ASSOC);
    if (!$cur) hc_cat_json(false, array('error' => 'Not found'));
    $siblings = hc_cat_siblings($obj->db, (int) $cur['parent_id']);
    $idx = -1;
    foreach ($siblings as $i => $s) {
        if ((int) $s['cat01id'] === $id) { $idx = $i; break; }
    }
    if ($idx < 0) hc_cat_json(false, array('error' => 'Not in list'));
    $swap = ($dir === 'up') ? $idx - 1 : $idx + 1;
    if ($swap < 0 || $swap >= count($siblings)) hc_cat_json(false, array('error' => 'Already at edge'));
    $a = (int) $siblings[$idx]['cat01id'];
    $b = (int) $siblings[$swap]['cat01id'];
    $oa = (int) $siblings[$idx]['menu_order'];
    $ob = (int) $siblings[$swap]['menu_order'];
    if ($oa === $ob) {
        hc_cat_renumber($obj->db, (int) $cur['parent_id']);
        $siblings = hc_cat_siblings($obj->db, (int) $cur['parent_id']);
        foreach ($siblings as $i => $s) {
            if ((int) $s['cat01id'] === $id) $idx = $i;
        }
        $swap = ($dir === 'up') ? $idx - 1 : $idx + 1;
        if ($swap < 0 || $swap >= count($siblings)) hc_cat_json(false, array('error' => 'Already at edge'));
        $a = (int) $siblings[$idx]['cat01id'];
        $b = (int) $siblings[$swap]['cat01id'];
        $oa = (int) $siblings[$idx]['menu_order'];
        $ob = (int) $siblings[$swap]['menu_order'];
    }
    $up = $obj->db->prepare('UPDATE n02news_cat SET menu_order = ? WHERE cat01id = ?');
    $up->execute(array($ob, $a));
    $up->execute(array($oa, $b));
    hc_cat_renumber($obj->db, (int) $cur['parent_id']);
    hc_cat_json(true);
}

if ($action === 'set_order') {
    $id = (int) (isset($_POST['id']) ? $_POST['id'] : 0);
    $order = (int) (isset($_POST['order']) ? $_POST['order'] : 0);
    if ($id < 1 || $order < 1) hc_cat_json(false, array('error' => 'Invalid'));
    $st = $obj->db->prepare('UPDATE n02news_cat SET menu_order = ? WHERE cat01id = ?');
    $st->execute(array($order, $id));
    $p = $obj->db->prepare('SELECT parent_id FROM n02news_cat WHERE cat01id = ?');
    $p->execute(array($id));
    $row = $p->fetch(PDO::FETCH_ASSOC);
    if ($row) hc_cat_renumber($obj->db, (int) $row['parent_id']);
    // After renumber, place this id at desired slot among siblings
    $siblings = hc_cat_siblings($obj->db, (int) $row['parent_id']);
    $ids = array();
    foreach ($siblings as $s) $ids[] = (int) $s['cat01id'];
    $ids = array_values(array_filter($ids, function ($x) use ($id) { return $x !== $id; }));
    $pos = max(0, min(count($ids), $order - 1));
    array_splice($ids, $pos, 0, array($id));
    $up = $obj->db->prepare('UPDATE n02news_cat SET menu_order = ? WHERE cat01id = ?');
    $n = 1;
    foreach ($ids as $cid) $up->execute(array($n++, $cid));
    hc_cat_json(true);
}

if ($action === 'delete') {
    $id = (int) (isset($_POST['id']) ? $_POST['id'] : 0);
    $reassign = (int) (isset($_POST['reassign_to']) ? $_POST['reassign_to'] : 0);
    if ($id < 1) hc_cat_json(false, array('error' => 'Invalid id'));

    $st = $obj->db->prepare('SELECT cat01id, cat01category, parent_id FROM n02news_cat WHERE cat01id = ?');
    $st->execute(array($id));
    $cat = $st->fetch(PDO::FETCH_ASSOC);
    if (!$cat) hc_cat_json(false, array('error' => 'Category not found'));

    $ch = $obj->db->prepare('SELECT COUNT(*) FROM n02news_cat WHERE parent_id = ?');
    $ch->execute(array($id));
    $childCount = (int) $ch->fetchColumn();
    if ($childCount > 0) {
        hc_cat_json(false, array('error' => 'यस श्रेणीमा ' . $childCount . ' वटा उप-श्रेणी छन्। पहिले उप-श्रेणी हटाउनुहोस् वा अर्को parent मा सार्नुहोस्।'));
    }

    $nc = $obj->db->prepare('SELECT COUNT(*) FROM n01news WHERE n01type = ?');
    $nc->execute(array($id));
    $newsCount = (int) $nc->fetchColumn();
    if ($newsCount > 0) {
        if ($reassign < 1 || $reassign === $id) {
            hc_cat_json(false, array(
                'error' => 'यस श्रेणीमा ' . $newsCount . ' समाचार छन्। Delete गर्नु अघि अर्को श्रेणी रोज्नुहोस्।',
                'needs_reassign' => true,
                'news_count' => $newsCount,
            ));
        }
        $chk = $obj->db->prepare('SELECT cat01id FROM n02news_cat WHERE cat01id = ?');
        $chk->execute(array($reassign));
        if (!$chk->fetch()) hc_cat_json(false, array('error' => 'Reassign category not found'));
        $mv = $obj->db->prepare('UPDATE n01news SET n01type = ? WHERE n01type = ?');
        $mv->execute(array($reassign, $id));
    }

    $del = $obj->db->prepare('DELETE FROM n02news_cat WHERE cat01id = ?');
    $del->execute(array($id));
    hc_cat_renumber($obj->db, (int) $cat['parent_id']);
    hc_cat_json(true, array('deleted' => $id));
}

hc_cat_json(false, array('error' => 'Unknown action'));
