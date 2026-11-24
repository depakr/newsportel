<?php
/**
 * Import news data from a live phpMyAdmin SQL dump into local halchal DB.
 *
 * Usage:
 *   php system/import_freshdb_news.php
 *   php system/import_freshdb_news.php --file=freshdb/udaypost_coreNewsDP.sql
 *   php system/import_freshdb_news.php --skip-sql-import   (reuse staging DB)
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

$options = getopt('', ['file:', 'skip-sql-import', 'staging-db:', 'help']);

if (isset($options['help'])) {
    echo "Import live news SQL dump into halchal (news tables only).\n\n";
    echo "Options:\n";
    echo "  --file=PATH           SQL dump (default: freshdb/udaypost_coreNewsDP.sql)\n";
    echo "  --staging-db=NAME     Temp import DB (default: halchal_fresh_import)\n";
    echo "  --skip-sql-import     Skip loading SQL; copy from existing staging DB\n";
    echo "  --help                Show this help\n";
    exit(0);
}

$sqlFile = $options['file'] ?? (APP_ROOT . '/freshdb/udaypost_coreNewsDP.sql');
$stagingDb = $options['staging-db'] ?? 'halchal_fresh_import';
$skipSqlImport = isset($options['skip-sql-import']);

if (!is_file($sqlFile)) {
    fwrite(STDERR, "SQL file not found: {$sqlFile}\n");
    exit(1);
}

$mysqlBin = detectMysqlBin();
if ($mysqlBin === null) {
    fwrite(STDERR, "mysql.exe not found. Set MYSQL_BIN or install XAMPP MySQL.\n");
    exit(1);
}

$newsTables = [
  'n02news_cat',
  'tbl_author',
  'tbl_sub_cat_news',
  'n01news',
  'live_news',
  'live_news_updates',
  'news_tags',
  'news_reactions',
  'news_share_count',
  'news_feedback',
  'news_view_sessions',
];

$truncateOrder = array_reverse($newsTables);

echo "=== Halchal fresh news import ===\n";
echo "Target DB: " . DB_NAME . "\n";
echo "Staging DB: {$stagingDb}\n";
echo "SQL file: {$sqlFile}\n\n";

if (!$skipSqlImport) {
    echo "[1/3] Loading SQL into staging database...\n";
    runMysql($mysqlBin, '-e', "DROP DATABASE IF EXISTS `{$stagingDb}`;");
    runMysql($mysqlBin, '-e', "CREATE DATABASE `{$stagingDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
    importSqlFile($mysqlBin, $stagingDb, $sqlFile);
    echo "      Staging import complete.\n\n";
} else {
    echo "[1/3] Skipping SQL import (--skip-sql-import).\n\n";
}

$pdoTarget = pdoConnect(DB_NAME);
$pdoStaging = pdoConnect($stagingDb);

echo "[2/3] Clearing news tables in " . DB_NAME . "...\n";
$pdoTarget->exec('SET FOREIGN_KEY_CHECKS=0');
foreach ($truncateOrder as $table) {
    if (!tableExists($pdoTarget, $table)) {
        echo "      skip truncate (missing): {$table}\n";
        continue;
    }
    $pdoTarget->exec("TRUNCATE TABLE `{$table}`");
    echo "      truncated: {$table}\n";
}
$pdoTarget->exec('SET FOREIGN_KEY_CHECKS=1');
echo "\n";

echo "[3/3] Copying news data from staging...\n";
$pdoTarget->exec('SET FOREIGN_KEY_CHECKS=0');
foreach ($newsTables as $table) {
    if (!tableExists($pdoStaging, $table)) {
        echo "      skip copy (not in staging): {$table}\n";
        continue;
    }
    if (!tableExists($pdoTarget, $table)) {
        echo "      skip copy (missing in target): {$table}\n";
        continue;
    }
  $count = copyTable($pdoStaging, $pdoTarget, $stagingDb, DB_NAME, $table);
    echo "      {$table}: {$count} rows\n";
}
$pdoTarget->exec('SET FOREIGN_KEY_CHECKS=1');

echo "\n=== Done ===\n";
foreach (['n02news_cat', 'tbl_sub_cat_news', 'n01news', 'live_news', 'news_tags'] as $table) {
    if (!tableExists($pdoTarget, $table)) {
        continue;
    }
    $count = (int) $pdoTarget->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
    echo "{$table}: {$count}\n";
}

echo "\nCopy uploads/news/images/ from live server if images are missing locally.\n";

function detectMysqlBin(): ?string
{
    $env = getenv('MYSQL_BIN');
    if ($env && is_file($env)) {
        return $env;
    }

    $candidates = [
        'C:\\xampp\\mysql\\bin\\mysql.exe',
        'C:\\Program Files\\MySQL\\MySQL Server 8.0\\bin\\mysql.exe',
        'C:\\Program Files\\MariaDB 10.4\\bin\\mysql.exe',
    ];

    foreach ($candidates as $path) {
        if (is_file($path)) {
            return $path;
        }
    }

    $which = shell_exec('where mysql 2>nul');
    if ($which) {
        $line = trim(explode("\n", $which)[0]);
        if ($line !== '' && is_file($line)) {
            return $line;
        }
    }

    return null;
}

function runMysql(string $bin, string ...$args): void
{
    $cmd = escapeshellarg($bin);
    foreach ($args as $arg) {
        $cmd .= ' ' . escapeshellarg($arg);
    }
    $cmd .= ' -u' . escapeshellarg(DB_USER);
    if (DB_PASS !== '') {
        $cmd .= ' -p' . escapeshellarg(DB_PASS);
    }

    $output = [];
    $code = 0;
    exec($cmd . ' 2>&1', $output, $code);
    if ($code !== 0) {
        fwrite(STDERR, implode("\n", $output) . "\n");
        throw new RuntimeException('mysql command failed');
    }
}

function importSqlFile(string $bin, string $database, string $sqlFile): void
{
    $args = [
        $bin,
        '-u' . DB_USER,
    ];
    if (DB_PASS !== '') {
        $args[] = '-p' . DB_PASS;
    }
    $args[] = '--default-character-set=utf8mb4';
    $args[] = $database;

    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];

    $process = proc_open($args, $descriptors, $pipes);
    if (!is_resource($process)) {
        throw new RuntimeException('Could not start mysql process');
    }

    $in = fopen($sqlFile, 'rb');
    if ($in === false) {
        proc_close($process);
        throw new RuntimeException('Could not open SQL file');
    }

    stream_copy_to_stream($in, $pipes[0]);
    fclose($in);
    fclose($pipes[0]);

    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);

    $code = proc_close($process);
    if ($code !== 0) {
        if ($stderr !== '') {
            fwrite(STDERR, $stderr . "\n");
        }
        throw new RuntimeException('SQL import failed (exit ' . $code . ')');
    }
}

function pdoConnect(string $database): PDO
{
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . $database . ';charset=' . DB_CHARSET;
    return new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}

function tableExists(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
    $stmt->execute([$table]);
    return (int) $stmt->fetchColumn() > 0;
}

function copyTable(PDO $from, PDO $to, string $fromDb, string $toDb, string $table): int
{
    $columns = tableColumns($from, $table);
    $targetColumns = tableColumns($to, $table);
    $shared = array_values(array_intersect($columns, $targetColumns));

    if ($shared === []) {
        throw new RuntimeException("No shared columns for table {$table}");
    }

    $colList = implode(', ', array_map(static fn ($c) => "`{$c}`", $shared));
    $sql = "INSERT INTO `{$toDb}`.`{$table}` ({$colList}) SELECT {$colList} FROM `{$fromDb}`.`{$table}`";
    $to->exec($sql);

    return (int) $to->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
}

function tableColumns(PDO $pdo, string $table): array
{
    $stmt = $pdo->query("SHOW COLUMNS FROM `{$table}`");
    $cols = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $cols[] = $row['Field'];
    }
    return $cols;
}
