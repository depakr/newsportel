<?php
if ($previlage != 'All') {
    $obj->redirect('?page=404');
    exit;
}
if (!isset($_POST['btn_security_settings'])) {
    $obj->redirect('?page=security-settings');
    exit;
}

$current = $obj->getSiteSettings();
$secret = isset($_POST['recaptcha_v3_secret_key']) ? trim($_POST['recaptcha_v3_secret_key']) : '';
if ($secret === '' && isset($current['recaptcha_v3_secret_key'])) {
    $secret = $current['recaptcha_v3_secret_key'];
}
$minScore = isset($_POST['recaptcha_v3_min_score']) ? (float) $_POST['recaptcha_v3_min_score'] : 0.5;
if ($minScore < 0.1) {
    $minScore = 0.1;
}
if ($minScore > 0.9) {
    $minScore = 0.9;
}

$error404Image = isset($current['error_404_image']) ? trim($current['error_404_image']) : '';
$error400Image = isset($current['error_400_image']) ? trim($current['error_400_image']) : '';

if (!empty($_POST['remove_error_404_image'])) {
    $error404Image = '';
}
if (!empty($_POST['remove_error_400_image'])) {
    $error400Image = '';
}

$imagesRoot = APP_ROOT . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR;
$errorsDir = $imagesRoot . 'errors' . DIRECTORY_SEPARATOR;
if (!is_dir($errorsDir)) {
    @mkdir($errorsDir, 0755, true);
}

$uploadMap = array(
    'error_404_image' => array('field' => 'error_404_image', 'basename' => 'error-404'),
    'error_400_image' => array('field' => 'error_400_image', 'basename' => 'error-400'),
);
foreach ($uploadMap as $varName => $cfg) {
    $field = $cfg['field'];
    if (!isset($_FILES[$field]['error']) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        continue;
    }
    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        Page_finder::set_message('Image upload failed for ' . $cfg['basename'] . ' (error code ' . (int) $_FILES[$field]['error'] . ').', 'danger');
        continue;
    }
    $tmp = $_FILES[$field]['tmp_name'];
    $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, array('png', 'jpg', 'jpeg', 'gif', 'webp'), true)) {
        Page_finder::set_message('Invalid image type for ' . $cfg['basename'] . '. Use PNG, JPG, GIF, or WebP.', 'danger');
        continue;
    }
    $extOut = ($ext === 'jpeg') ? 'jpg' : $ext;
    $fname = $cfg['basename'] . '.' . $extOut;
    $dest = $errorsDir . $fname;
    if (move_uploaded_file($tmp, $dest)) {
        if ($varName === 'error_404_image') {
            $error404Image = 'errors/' . $fname;
        } else {
            $error400Image = 'errors/' . $fname;
        }
    } else {
        Page_finder::set_message('Could not save image for ' . $cfg['basename'] . '.', 'danger');
    }
}

$options = array(
    'maintenance_mode' => isset($_POST['maintenance_mode']) ? '1' : '0',
    'maintenance_title' => isset($_POST['maintenance_title']) ? trim($_POST['maintenance_title']) : '',
    'maintenance_message' => isset($_POST['maintenance_message']) ? trim($_POST['maintenance_message']) : '',
    'maintenance_allowed_ips' => isset($_POST['maintenance_allowed_ips']) ? trim($_POST['maintenance_allowed_ips']) : '',
    'error_404_title' => isset($_POST['error_404_title']) ? trim($_POST['error_404_title']) : '',
    'error_404_message' => isset($_POST['error_404_message']) ? trim($_POST['error_404_message']) : '',
    'error_404_image' => $error404Image,
    'error_400_title' => isset($_POST['error_400_title']) ? trim($_POST['error_400_title']) : '',
    'error_400_message' => isset($_POST['error_400_message']) ? trim($_POST['error_400_message']) : '',
    'error_400_image' => $error400Image,
    'recaptcha_v3_enabled' => isset($_POST['recaptcha_v3_enabled']) ? '1' : '0',
    'recaptcha_v3_site_key' => isset($_POST['recaptcha_v3_site_key']) ? trim($_POST['recaptcha_v3_site_key']) : '',
    'recaptcha_v3_secret_key' => $secret,
    'recaptcha_v3_min_score' => (string) $minScore,
    'recaptcha_v3_on_contact' => isset($_POST['recaptcha_v3_on_contact']) ? '1' : '0',
    'recaptcha_v3_on_feedback' => isset($_POST['recaptcha_v3_on_feedback']) ? '1' : '0',
    'recaptcha_v3_on_admin_login' => isset($_POST['recaptcha_v3_on_admin_login']) ? '1' : '0',
);

$obj->saveSiteSettings($options);
Page_finder::set_message('Website security settings saved successfully.', 'success');
$obj->redirect('?page=security-settings#sec-errors');
