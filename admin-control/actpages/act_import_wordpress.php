<?php
if ($previlage != 'All' && !in_array(1, $arr_prev)) {
    $obj->redirect('?page=404');
}
if (!isset($_POST['btn_import_wp'])) {
    $obj->redirect('?page=import-wordpress');
}

@set_time_limit(0);
if (function_exists('ini_set')) {
    @ini_set('max_execution_time', '0');
    @ini_set('memory_limit', '512M');
}

require_once dirname(dirname(__DIR__)) . '/system/wordpress_import.php';

$default_category = (int) (isset($_POST['default_category']) ? $_POST['default_category'] : 0);
if ($default_category < 1) {
    Page_finder::set_message('Please choose a default category.', 'danger');
    $obj->redirect('?page=import-wordpress');
}

$publish = isset($_POST['import_publish']) && $_POST['import_publish'] === '1';

if (!isset($_FILES['wxr_file']['error']) || $_FILES['wxr_file']['error'] !== UPLOAD_ERR_OK) {
    Page_finder::set_message('Please upload a valid WordPress export (XML) file.', 'danger');
    $obj->redirect('?page=import-wordpress');
}

$tmp = $_FILES['wxr_file']['tmp_name'];
$auth = isset($_SESSION['authid']) ? (int) $_SESSION['authid'] : 0;

$stats = wpImportFromFile($obj, $tmp, array(
    'default_category' => $default_category,
    'user_id' => $auth,
    'publish' => $publish,
    'skip_images' => false,
    'skip_drafts' => true,
    'dry_run' => false,
    'limit' => 0,
));

$imported = (int) $stats['imported'];
$skipped = (int) $stats['skipped'];

if ($imported > 0) {
    $msg = 'Imported ' . $imported . ' post(s)';
    if ($publish) {
        $msg .= ' as published news with mapped categories';
    } else {
        $msg .= ' as draft with mapped categories';
    }
    if ($skipped > 0) {
        $msg .= '. Skipped ' . $skipped . ' (already imported or WP draft).';
    }
    Page_finder::set_message($msg . '.', 'success');
} else {
    Page_finder::set_message('No posts were imported. The file may contain no published posts or they were already imported.', 'warning');
}

if (!empty($stats['errors']) && defined('DEBUG_MODE') && DEBUG_MODE) {
    Page_finder::set_message(implode('; ', array_slice($stats['errors'], 0, 3)), 'danger');
}

$obj->redirect('?page=import-wordpress');
