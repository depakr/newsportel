<?php
if (!isset($_SESSION['authid']) || $previlage != 'All') {
    $obj->redirect(ADMIN_URL);
    exit;
}
if (!isset($_POST['btn_trending_update_settings'])) {
    $obj->redirect('?page=trending-update-settings');
    exit;
}

$trending_show = isset($_POST['trending_show']) ? '1' : '0';
$update_show = isset($_POST['update_show']) ? '1' : '0';
$tags_count = max(1, min(50, (int) $_POST['trending_tags_count']));
$posts_count = max(1, min(20, (int) $_POST['update_posts_count']));
$trending_bg = isset($_POST['trending_banner_bg']) ? trim($_POST['trending_banner_bg']) : '';
$update_bg = isset($_POST['update_banner_bg']) ? trim($_POST['update_banner_bg']) : '';
$update_after_ad_show = isset($_POST['update_after_ad_show']) ? '1' : '0';
$update_after_ad_mandatory = isset($_POST['update_after_ad_mandatory']) ? '1' : '0';
$update_after_ad_cat_id = isset($_POST['update_after_ad_cat_id']) ? (int) $_POST['update_after_ad_cat_id'] : 0;
if ($update_after_ad_cat_id <= 0) {
    $update_after_ad_cat_id = $obj->ensureUpdateAfterAdCategory();
}

$obj->saveSiteSettings(array(
    'trending_show' => $trending_show,
    'update_show' => $update_show,
    'trending_update_show' => ($trending_show === '1' || $update_show === '1') ? '1' : '0',
    'trending_tags_count' => (string) $tags_count,
    'update_posts_count' => (string) $posts_count,
    'trending_banner_bg' => $trending_bg,
    'update_banner_bg' => $update_bg,
    'update_after_ad_show' => $update_after_ad_show,
    'update_after_ad_mandatory' => $update_after_ad_mandatory,
    'update_after_ad_cat_id' => (string) $update_after_ad_cat_id,
));
$msg = 'Trending & Update settings saved.';
$msgType = 'success';
if ($update_after_ad_show === '1' && $update_after_ad_mandatory === '1' && $update_after_ad_cat_id > 0
    && !$obj->hasActiveAdvertisement((string) $update_after_ad_cat_id, array(0, 1))) {
    $msg = 'Settings saved, but mandatory ad is enabled and no active ad was found for the selected position. Add one under Advertisement.';
    $msgType = 'warning';
}
Page_finder::set_message($msg, $msgType);
$obj->redirect('?page=trending-update-settings');
