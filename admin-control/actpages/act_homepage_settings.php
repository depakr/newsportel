<?php
if (!isset($_SESSION['authid']) || $previlage != 'All') {
    $obj->redirect(ADMIN_URL);
    exit;
}
if (!isset($_POST['btn_homepage_settings'])) {
    $obj->redirect('?page=homepage-settings');
    exit;
}
$allowed = array();
foreach ($obj->getHomepageLayoutDefinitions() as $d) {
    if (isset($d['id'])) {
        $allowed[$d['id']] = true;
    }
}
$orderRaw = isset($_POST['section_order']) ? trim((string) $_POST['section_order']) : '';
$orderIds = $orderRaw !== '' ? explode(',', $orderRaw) : array();
$visiblePost = isset($_POST['visible']) && is_array($_POST['visible']) ? $_POST['visible'] : array();
$cfgPost = isset($_POST['hp_cfg']) && is_array($_POST['hp_cfg']) ? $_POST['hp_cfg'] : array();
$defMap = $obj->getHomepageLayoutDefinitionMap();

$oldDecoded = json_decode($obj->getSiteSetting('homepage_layout', ''), true);
$oldConfigById = array();
if (is_array($oldDecoded)) {
    foreach ($oldDecoded as $o) {
        if (is_array($o) && isset($o['id']) && isset($o['config']) && is_array($o['config'])) {
            $oldConfigById[$o['id']] = $o['config'];
        }
    }
}

$resolveConfig = function ($id) use ($obj, $cfgPost, $oldConfigById, $defMap) {
    $slots = isset($defMap[$id]['category_slots']) && $defMap[$id]['category_slots'];
    if (!$slots) {
        return array();
    }
    if (isset($cfgPost[$id])) {
        return $obj->buildHomepageSectionConfigFromPost($id, $cfgPost[$id]);
    }
    if (isset($oldConfigById[$id])) {
        return $oldConfigById[$id];
    }
    return $obj->getHomepageDefaultSectionConfig($id);
};

$layout = array();
$placed = array();
foreach ($orderIds as $rawId) {
    $id = preg_replace('/[^a-z0-9_]/', '', $rawId);
    if ($id === '' || !isset($allowed[$id]) || isset($placed[$id])) {
        continue;
    }
    $layout[] = array(
        'id' => $id,
        'visible' => isset($visiblePost[$id]) && (string) $visiblePost[$id] === '1',
        'config' => $resolveConfig($id),
    );
    $placed[$id] = true;
}
foreach ($allowed as $id => $_) {
    if (!isset($placed[$id])) {
        $layout[] = array(
            'id' => $id,
            'visible' => isset($visiblePost[$id]) && (string) $visiblePost[$id] === '1',
            'config' => $resolveConfig($id),
        );
    }
}
$obj->saveSiteSettings(array('homepage_layout' => json_encode($layout)));
Page_finder::set_message('Homepage layout saved.', 'success');
$obj->redirect('?page=homepage-settings');
