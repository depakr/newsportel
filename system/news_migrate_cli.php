<?php
/**
 * CLI news export/import — for large datasets or server deploy scripts.
 *
 * Export: php system/news_migrate_cli.php export [--output=path.json] [--from=YYYY-MM-DD] [--to=YYYY-MM-DD] [--category=ID] [--no-drafts]
 * Import: php system/news_migrate_cli.php import path.json [--skip] [--no-uin] [--default-category=ID] [--no-create-categories]
 */
if (php_sapi_name() !== 'cli') {
    fwrite(STDERR, "Run from command line only.\n");
    exit(1);
}

$root = dirname(__DIR__);
require_once $root . '/system/application_top.php';
require_once $root . '/system/news_migrate.php';

$args = array_slice($argv, 1);
if (count($args) < 1) {
    fwrite(STDERR, "Usage: export|import [options]\n");
    exit(1);
}

$command = strtolower(trim($args[0]));
$opts = array();
$positional = array();
for ($i = 1; $i < count($args); $i++) {
    $a = $args[$i];
    if (strpos($a, '--') === 0) {
        $parts = explode('=', substr($a, 2), 2);
        $opts[$parts[0]] = isset($parts[1]) ? $parts[1] : true;
    } else {
        $positional[] = $a;
    }
}

if ($command === 'export') {
    $options = array(
        'include_drafts' => empty($opts['no-drafts']),
        'include_live' => empty($opts['no-live']),
        'date_from' => isset($opts['from']) ? $opts['from'] : '',
        'date_to' => isset($opts['to']) ? $opts['to'] : '',
        'category_id' => isset($opts['category']) ? (int) $opts['category'] : 0,
    );
    $payload = newsMigrateExport($obj, $options);
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    if ($json === false) {
        fwrite(STDERR, "JSON encode failed.\n");
        exit(1);
    }
    $out = isset($opts['output']) ? $opts['output'] : ('halchal-news-export-' . date('Y-m-d-His') . '.json');
    if (file_put_contents($out, $json) === false) {
        fwrite(STDERR, "Could not write: $out\n");
        exit(1);
    }
    $count = isset($payload['counts']['articles']) ? (int) $payload['counts']['articles'] : 0;
    echo "Exported $count article(s) to $out\n";
    exit(0);
}

if ($command === 'import') {
    $file = isset($positional[0]) ? $positional[0] : (isset($opts['file']) ? $opts['file'] : '');
    if ($file === '' || !is_readable($file)) {
        fwrite(STDERR, "Provide readable import file path.\n");
        exit(1);
    }
    $defaultCat = isset($opts['default-category']) ? (int) $opts['default-category'] : 0;
    if ($defaultCat < 1) {
        try {
            $defaultCat = (int) $obj->db->query('SELECT cat01id FROM ' . NEWS_CAT . ' ORDER BY cat01id ASC LIMIT 1')->fetchColumn();
        } catch (Exception $e) {
            $defaultCat = 0;
        }
    }
    if ($defaultCat < 1) {
        fwrite(STDERR, "No categories in database. Pass --default-category=ID\n");
        exit(1);
    }
    $options = array(
        'duplicate_mode' => !empty($opts['skip']) ? 'skip' : 'update',
        'preserve_uin' => empty($opts['no-uin']),
        'create_missing_categories' => empty($opts['no-create-categories']),
        'default_category_id' => $defaultCat,
        'merge_tags' => empty($opts['no-tags']),
        'import_live' => empty($opts['no-live']),
    );
    $stats = newsMigrateImportFromFile($obj, $file, $options);
    echo 'Imported: ' . (int) $stats['imported'] . ', updated: ' . (int) $stats['updated'] . ', skipped: ' . (int) $stats['skipped'] . "\n";
    if (!empty($stats['errors'])) {
        foreach (array_slice($stats['errors'], 0, 10) as $err) {
            fwrite(STDERR, "  - $err\n");
        }
    }
    exit(empty($stats['errors']) ? 0 : 2);
}

fwrite(STDERR, "Unknown command: $command\n");
exit(1);
