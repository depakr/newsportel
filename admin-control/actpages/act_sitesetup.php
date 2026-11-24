<?php
if (!($previlage == 'All' || (isset($arr_prev) && in_array(1, $arr_prev)))) {
    $obj->redirect('?page=404');
}
if (!isset($_POST['btn_site_setup'])) {
    $obj->redirect('?page=site-setup');
}

$site_title = isset($_POST['site_title']) ? trim($_POST['site_title']) : (isset($current['site_title']) ? $current['site_title'] : '');
$current = $obj->getSiteSettings();
$page_title_keys = array('page_title_home', 'page_title_news', 'page_title_about_us', 'page_title_team', 'page_title_contact_us', 'page_title_video', 'page_title_popular', 'page_title_latest');
$options = array(
    'site_title' => $site_title,
    'site_logo' => isset($current['site_logo']) ? $current['site_logo'] : 'logo.png',
    'site_logo_white' => isset($current['site_logo_white']) ? $current['site_logo_white'] : '',
    'site_favicon' => isset($current['site_favicon']) ? $current['site_favicon'] : 'fav.png',
    'meta_description' => isset($_POST['meta_description']) ? trim($_POST['meta_description']) : '',
    'meta_keywords' => isset($_POST['meta_keywords']) ? trim($_POST['meta_keywords']) : '',
    'ga_tracking_id' => isset($_POST['ga_tracking_id']) ? trim($_POST['ga_tracking_id']) : '',
    'primary_color' => Functions::normalizeHexColor(isset($_POST['primary_color']) ? $_POST['primary_color'] : '', '#0d6efd'),
    'secondary_color' => Functions::normalizeHexColor(isset($_POST['secondary_color']) ? $_POST['secondary_color'] : '', '#6c757d'),
    'header_bg' => Functions::normalizeHexColor(isset($_POST['header_bg']) ? $_POST['header_bg'] : '', '#3d4c54'),
    'header_top_bg' => Functions::normalizeHexColor(isset($_POST['header_top_bg']) ? $_POST['header_top_bg'] : '', '#ebebeb'),
    'footer_bg' => Functions::normalizeHexColor(isset($_POST['footer_bg']) ? $_POST['footer_bg'] : '', '#192836'),
    'footer_top_bg' => Functions::normalizeHexColor(isset($_POST['footer_top_bg']) ? $_POST['footer_top_bg'] : '', '#ffffff'),
    'link_color' => Functions::normalizeHexColor(isset($_POST['link_color']) ? $_POST['link_color'] : '', '#337ab7'),
    'link_hover_color' => Functions::normalizeHexColor(isset($_POST['link_hover_color']) ? $_POST['link_hover_color'] : '', '#23527c'),
    'body_color' => Functions::normalizeHexColor(isset($_POST['body_color']) ? $_POST['body_color'] : '', '#333333'),
    'body_bg' => Functions::normalizeHexColor(isset($_POST['body_bg']) ? $_POST['body_bg'] : '', '#ffffff'),
    'font_heading' => isset($_POST['font_heading']) ? trim($_POST['font_heading']) : '"Ek Mukta", "Noto Sans Devanagari", sans-serif',
    'font_body' => isset($_POST['font_body']) ? trim($_POST['font_body']) : '"Ek Mukta", "Noto Sans Devanagari", sans-serif',
    'font_size_base' => isset($_POST['font_size_base']) ? trim($_POST['font_size_base']) : '15',
    'font_url' => isset($_POST['font_url']) ? trim($_POST['font_url']) : '',
    'custom_css' => isset($_POST['custom_css']) ? trim($_POST['custom_css']) : '',
    'preloader_enabled' => isset($_POST['preloader_enabled']) ? '1' : '0',
    'preloader_style' => (isset($_POST['preloader_style']) && in_array($_POST['preloader_style'], array('bars', 'logo', 'custom'), true)) ? $_POST['preloader_style'] : 'bars',
    'preloader_image' => isset($current['preloader_image']) ? $current['preloader_image'] : '',
    'preloader_bg' => Functions::normalizeHexColor(isset($_POST['preloader_bg']) ? $_POST['preloader_bg'] : '', '#ffffff'),
    'earn_adsense_enabled' => isset($_POST['earn_adsense_enabled']) ? '1' : '0',
    'earn_adsense_client' => isset($_POST['earn_adsense_client']) ? trim($_POST['earn_adsense_client']) : '',
    'earn_adsense_code' => isset($_POST['earn_adsense_code']) ? trim($_POST['earn_adsense_code']) : '',
    'earn_donation_url' => isset($_POST['earn_donation_url']) ? trim($_POST['earn_donation_url']) : '',
    'earn_advertise_url' => isset($_POST['earn_advertise_url']) ? trim($_POST['earn_advertise_url']) : '',
    'earn_payment_url' => isset($_POST['earn_payment_url']) ? trim($_POST['earn_payment_url']) : '',
    'rss_auto_fetch_enabled' => isset($_POST['rss_auto_fetch_enabled']) ? '1' : '0',
    'rss_fetch_interval_minutes' => (function() {
        $v = isset($_POST['rss_fetch_interval_minutes']) ? $_POST['rss_fetch_interval_minutes'] : '30';
        return in_array($v, array('15', '30', '60', '120')) ? $v : '30';
    })()
);
$existing_key = $obj->getSiteSetting('rss_cron_key', '');
if ($existing_key === '') {
    $options['rss_cron_key'] = bin2hex(random_bytes(16));
} else {
    $options['rss_cron_key'] = $existing_key;
}
foreach ($page_title_keys as $k) {
    $options[$k] = isset($_POST[$k]) ? trim($_POST[$k]) : '';
}
$images_dir = APP_ROOT . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR;
if (!is_dir($images_dir)) {
    @mkdir($images_dir, 0755, true);
}

if (!empty($_POST['preloader_image_remove'])) {
    $oldPre = isset($current['preloader_image']) ? basename($current['preloader_image']) : '';
    if ($oldPre !== '' && is_file($images_dir . $oldPre) && strpos($oldPre, 'preloader.') === 0) {
        @unlink($images_dir . $oldPre);
    }
    $options['preloader_image'] = '';
}

if (isset($_FILES['preloader_image']['error']) && $_FILES['preloader_image']['error'] === UPLOAD_ERR_OK) {
    $tmp = $_FILES['preloader_image']['tmp_name'];
    $ext = strtolower(pathinfo($_FILES['preloader_image']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, array('gif', 'png', 'jpg', 'jpeg', 'webp', 'svg'), true)) {
        $ext = ($ext === 'jpeg') ? 'jpg' : $ext;
        $destName = 'preloader.' . $ext;
        $dest = $images_dir . $destName;
        // Remove previous preloader.* variants
        foreach (glob($images_dir . 'preloader.*') as $oldFile) {
            if (is_file($oldFile) && basename($oldFile) !== $destName) {
                @unlink($oldFile);
            }
        }
        if (move_uploaded_file($tmp, $dest)) {
            $options['preloader_image'] = $destName;
            if ($options['preloader_style'] === 'bars') {
                $options['preloader_style'] = 'custom';
            }
        }
    }
}

if (isset($_FILES['site_logo']['error']) && $_FILES['site_logo']['error'] === UPLOAD_ERR_OK) {
    $tmp = $_FILES['site_logo']['tmp_name'];
    $ext = strtolower(pathinfo($_FILES['site_logo']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, array('png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'))) {
        $dest = $images_dir . 'logo.' . ($ext === 'jpeg' ? 'jpg' : $ext);
        if (move_uploaded_file($tmp, $dest)) {
            $options['site_logo'] = 'logo.' . ($ext === 'jpeg' ? 'jpg' : $ext);
        }
    }
}

if (isset($_FILES['site_favicon']['error']) && $_FILES['site_favicon']['error'] === UPLOAD_ERR_OK) {
    $tmp = $_FILES['site_favicon']['tmp_name'];
    $ext = strtolower(pathinfo($_FILES['site_favicon']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, array('png', 'ico', 'jpg', 'jpeg', 'gif'))) {
        $dest = $images_dir . 'fav.' . ($ext === 'jpeg' ? 'jpg' : $ext);
        if (move_uploaded_file($tmp, $dest)) {
            $options['site_favicon'] = 'fav.' . ($ext === 'jpeg' ? 'jpg' : $ext);
        }
    }
}

if (isset($_FILES['site_logo_white']['error']) && $_FILES['site_logo_white']['error'] === UPLOAD_ERR_OK) {
    $tmp = $_FILES['site_logo_white']['tmp_name'];
    $ext = strtolower(pathinfo($_FILES['site_logo_white']['name'], PATHINFO_EXTENSION));
    if (in_array($ext, array('png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'))) {
        $dest = $images_dir . 'logo-white.' . ($ext === 'jpeg' ? 'jpg' : $ext);
        if (move_uploaded_file($tmp, $dest)) {
            $options['site_logo_white'] = 'logo-white.' . ($ext === 'jpeg' ? 'jpg' : $ext);
        }
    }
}

$logoChanged = isset($options['site_logo']) && isset($current['site_logo']) && $options['site_logo'] !== $current['site_logo'];
$logoWhiteChanged = isset($options['site_logo_white']) && isset($current['site_logo_white']) && $options['site_logo_white'] !== $current['site_logo_white'];
$favChanged = isset($options['site_favicon']) && isset($current['site_favicon']) && $options['site_favicon'] !== $current['site_favicon'];
if ($logoChanged || $logoWhiteChanged || $favChanged
    || (isset($_FILES['site_logo']['error']) && $_FILES['site_logo']['error'] === UPLOAD_ERR_OK)
    || (isset($_FILES['site_logo_white']['error']) && $_FILES['site_logo_white']['error'] === UPLOAD_ERR_OK)
    || (isset($_FILES['site_favicon']['error']) && $_FILES['site_favicon']['error'] === UPLOAD_ERR_OK)) {
    $curPwaVer = (int) $obj->getSiteSetting('pwa_cache_version', '1');
    $options['pwa_cache_version'] = (string) ($curPwaVer + 1);
}

$obj->saveSiteSettings($options);
Page_finder::set_message('Site settings saved successfully.', 'success');
$obj->redirect('?page=site-setup');
