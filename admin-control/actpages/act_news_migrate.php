<?php
if ($previlage != 'All' && !in_array(1, $arr_prev)) {
    $obj->redirect('?page=404');
}

@set_time_limit(0);
if (function_exists('ini_set')) {
    @ini_set('max_execution_time', '0');
    @ini_set('memory_limit', '512M');
}

require_once dirname(dirname(__DIR__)) . '/system/news_migrate.php';

$action = isset($_POST['migrate_action']) ? trim((string) $_POST['migrate_action']) : '';
if ($action === '') {
    $obj->redirect('?page=news-migrate');
}

if ($action === 'export' || $action === 'export_server') {
    $options = newsMigrateBuildExportOptionsFromPost($_POST);

    if ($action === 'export_server') {
        $saved = newsMigrateSaveExportToServer($obj, $options);
        if (empty($saved['ok'])) {
            Page_finder::set_message(isset($saved['error']) ? $saved['error'] : 'Server export failed.', 'danger');
        } else {
            $msg = 'Export saved on server: ' . $saved['path'] . ' (' . (int) $saved['articles'] . ' articles, ' . newsMigrateFormatBytes($saved['bytes']) . ').';
            $msg .= ' Paste this path in Import → Server file path: ' . $saved['path'];
            Page_finder::set_message($msg, 'success');
            $obj->redirect('?page=news-migrate&import_path=' . rawurlencode($saved['path']));
        }
        $obj->redirect('?page=news-migrate');
    }

    $payload = newsMigrateExport($obj, $options);
    $filename = 'halchal-news-export-' . date('Y-m-d-His') . '.json';
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    if ($json === false) {
        Page_finder::set_message('Export failed: could not encode JSON.', 'danger');
        $obj->redirect('?page=news-migrate');
    }

    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/json; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');
    echo $json;
    exit;
}

if ($action === 'import') {
    $defaultCategory = (int) (isset($_POST['import_default_category']) ? $_POST['import_default_category'] : 0);
    if ($defaultCategory < 1) {
        try {
            $stmt = $obj->db->query('SELECT cat01id FROM ' . NEWS_CAT . ' ORDER BY menu_order ASC, cat01id ASC LIMIT 1');
            $defaultCategory = (int) ($stmt ? $stmt->fetchColumn() : 0);
        } catch (Exception $e) {
            $defaultCategory = 0;
        }
    }
    if ($defaultCategory < 1) {
        Page_finder::set_message('No categories found in database. Please create categories first.', 'danger');
        $obj->redirect('?page=news-migrate');
    }

    $serverPath = isset($_POST['import_server_path']) ? trim((string) $_POST['import_server_path']) : '';
    $importFile = '';
    if ($serverPath !== '') {
        $importFile = newsMigrateResolveImportPath($serverPath);
        if ($importFile === '') {
            Page_finder::set_message('Server path not allowed or file not found. Use a path under the site root ending in .json (e.g. exports/news.json).', 'danger');
            $obj->redirect('?page=news-migrate');
        }
    } elseif (isset($_FILES['import_file']['error']) && $_FILES['import_file']['error'] === UPLOAD_ERR_OK) {
        $importFile = $_FILES['import_file']['tmp_name'];
    } else {
        $code = isset($_FILES['import_file']['error']) ? (int) $_FILES['import_file']['error'] : UPLOAD_ERR_NO_FILE;
        Page_finder::set_message(newsMigrateUploadErrorMessage($code), 'danger');
        $obj->redirect('?page=news-migrate');
    }

    $options = array(
        'duplicate_mode' => (isset($_POST['import_duplicate_mode']) && $_POST['import_duplicate_mode'] === 'skip') ? 'skip' : 'update',
        'preserve_uin' => isset($_POST['import_preserve_uin']) && $_POST['import_preserve_uin'] === '1',
        'create_missing_categories' => isset($_POST['import_create_categories']) && $_POST['import_create_categories'] === '1',
        'default_category_id' => $defaultCategory,
        'merge_tags' => isset($_POST['import_merge_tags']) && $_POST['import_merge_tags'] === '1',
        'import_live' => isset($_POST['import_live']) && $_POST['import_live'] === '1',
        'preserve_author_ids' => true,
    );

    $stats = newsMigrateImportFromFile($obj, $importFile, $options);
    $imported = (int) (isset($stats['imported']) ? $stats['imported'] : 0);
    $updated = (int) (isset($stats['updated']) ? $stats['updated'] : 0);
    $skipped = (int) (isset($stats['skipped']) ? $stats['skipped'] : 0);
    $errors = isset($stats['errors']) && is_array($stats['errors']) ? $stats['errors'] : array();

    if ($imported > 0 || $updated > 0) {
        $msg = 'Import complete: ' . $imported . ' new, ' . $updated . ' updated';
        if ($skipped > 0) {
            $msg .= ', ' . $skipped . ' skipped';
        }
        if (!empty($stats['categories_created'])) {
            $msg .= '. Categories created: ' . (int) $stats['categories_created'];
        }
        Page_finder::set_message($msg . '.', 'success');
    } elseif (!empty($errors)) {
        Page_finder::set_message($errors[0], 'danger');
    } else {
        Page_finder::set_message('No articles were imported. The file may be empty or all records were skipped.', 'warning');
    }

    if (count($errors) > 1) {
        Page_finder::set_message(implode('; ', array_slice($errors, 1, 4)), 'warning');
    }

    $obj->redirect('?page=news-migrate');
}

$obj->redirect('?page=news-migrate');
