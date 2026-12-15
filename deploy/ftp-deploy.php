<?php
/**
 * FTP auto-deploy
 *
 * Usage:
 *   php deploy/ftp-deploy.php
 *   php deploy/ftp-deploy.php --target=udaypost
 *   php deploy/ftp-deploy.php --config=deploy/ftp.udaypost.local.php
 *   php deploy/ftp-deploy.php --with-uploads
 *   php deploy/ftp-deploy.php --with-config
 *   php deploy/ftp-deploy.php --dry-run
 *   php deploy/ftp-deploy.php --only=system/function.php,index.php
 */
$root = dirname(__DIR__);

$target = null;
$configFile = __DIR__ . '/ftp.config.local.php';
$dry = in_array('--dry-run', $argv, true);
$withUploads = in_array('--with-uploads', $argv, true);
$withConfig = in_array('--with-config', $argv, true);
$only = null;
foreach ($argv as $a) {
    if (strpos($a, '--only=') === 0) {
        $only = array_filter(array_map('trim', explode(',', substr($a, 7))));
    }
    if (strpos($a, '--target=') === 0) {
        $target = trim(substr($a, 9));
    }
    if (strpos($a, '--config=') === 0) {
        $configFile = $root . '/' . ltrim(str_replace('\\', '/', substr($a, 9)), '/');
    }
}
if ($target !== null && $target !== '') {
    $configFile = __DIR__ . '/ftp.' . preg_replace('/[^a-z0-9_-]/i', '', $target) . '.local.php';
    if (!is_file($configFile)) {
        $configFile = __DIR__ . '/ftp.config.' . preg_replace('/[^a-z0-9_-]/i', '', $target) . '.local.php';
    }
}

if (!is_file($configFile)) {
    fwrite(STDERR, "Missing FTP config: {$configFile}\n");
    fwrite(STDERR, "Copy deploy/ftp.config.udaypost.sample.php → deploy/ftp.udaypost.local.php\n");
    fwrite(STDERR, "Or use existing deploy/ftp.config.local.php for cscenter.\n");
    exit(1);
}
$cfg = require $configFile;

$skipDirNames = array(
    '.git' => 1,
    '.github' => 1,
    'deploy' => 1,
    'marketing' => 1,
    'freshdb' => 1,
    'exports' => 1,
    'tests' => 1,
    'node_modules' => 1,
    '.idea' => 1,
    '.vscode' => 1,
);
$skipFileExact = array(
    'halchal.zip' => 1,
    'error_log' => 1,
    'udaypost_coreNewsDP.sql' => 1,
    'udaypost_Updatelicense.sql' => 1,
    'details.txt' => 1,
    '_err.html' => 1,
    '.cpanel.yml' => 1,
    'ftp.config.local.php' => 1,
);
$skipSuffixes = array('.zip', '.log', '.bak', '.bak_07122020', '.md');

function shouldSkip($rel, $withUploads, $withConfig, $skipDirNames, $skipFileExact, $skipSuffixes) {
    $rel = str_replace('\\', '/', $rel);
    if ($rel === '' || $rel === '.' || $rel === './') {
        return true;
    }
    if (!$withConfig && ($rel === 'system/config.php' || $rel === 'system/config.live.php')) {
        return true;
    }
    if ($rel === 'system/license.lock' || $rel === 'system/license.log') {
        return true;
    }
    $parts = explode('/', $rel);
    foreach ($parts as $p) {
        if ($p === '' || $p === '.') {
            continue;
        }
        if (isset($skipDirNames[$p])) {
            return true;
        }
    }
    $base = basename($rel);
    if (isset($skipFileExact[$base])) {
        return true;
    }
    if (preg_match('/^ftp\..*\.local\.php$/', $base) || $base === 'ftp.config.local.php') {
        return true;
    }
    foreach ($skipSuffixes as $suf) {
        if (substr($base, -strlen($suf)) === $suf) {
            if ($suf === '.md' && strpos($rel, '/') !== false) {
                continue;
            }
            if ($suf === '.md') {
                return true;
            }
            return true;
        }
    }
    if (!$withUploads && (strpos($rel, 'uploads/') === 0 || $rel === 'uploads')) {
        if (substr($base, 0, 1) === '.' || $base === '.gitkeep' || $base === 'index.html') {
            return false;
        }
        if (is_dir(dirname(__DIR__) . '/' . $rel)) {
            return false;
        }
        if (preg_match('/\.(jpe?g|png|gif|webp|mp4|pdf|svg)$/i', $base)) {
            return true;
        }
        return true;
    }
    return false;
}

function listFiles($root, $withUploads, $withConfig, $skipDirNames, $skipFileExact, $skipSuffixes) {
    $out = array();
    $iter = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    foreach ($iter as $item) {
        $full = $item->getPathname();
        $rel = substr($full, strlen($root) + 1);
        $rel = str_replace('\\', '/', $rel);
        if (shouldSkip($rel, $withUploads, $withConfig, $skipDirNames, $skipFileExact, $skipSuffixes)) {
            continue;
        }
        $out[] = array(
            'rel' => $rel,
            'full' => $full,
            'is_dir' => $item->isDir(),
            'mtime' => $item->isFile() ? $item->getMTime() : 0,
            'size' => $item->isFile() ? $item->getSize() : 0,
        );
    }
    return $out;
}

function ftpMkdirRecursive($conn, $dir) {
    $dir = trim(str_replace('\\', '/', $dir), '/');
    if ($dir === '') {
        return true;
    }
    $parts = explode('/', $dir);
    $path = '';
    foreach ($parts as $p) {
        $path .= '/' . $p;
        if (@ftp_chdir($conn, $path)) {
            continue;
        }
        @ftp_mkdir($conn, $path);
    }
    return true;
}

$host = $cfg['host'];
$port = (int) (isset($cfg['port']) ? $cfg['port'] : 21);
$timeout = (int) (isset($cfg['timeout']) ? $cfg['timeout'] : 45);
echo "Connecting {$host}:{$port} as {$cfg['user']} ...\n";
$conn = @ftp_ssl_connect($host, $port, $timeout);
if ($conn) {
    echo "Using FTPS\n";
} else {
    $conn = @ftp_connect($host, $port, $timeout);
}
if (!$conn && !empty($cfg['alt_host'])) {
    echo "Primary host failed, trying {$cfg['alt_host']} ...\n";
    $conn = @ftp_connect($cfg['alt_host'], $port, $timeout);
}
if (!$conn) {
    fwrite(STDERR, "FTP connect failed.\n");
    fwrite(STDERR, "Create an FTP account in cPanel (or ask host to enable FTP Accounts), then retry.\n");
    exit(1);
}
if (!@ftp_login($conn, $cfg['user'], $cfg['pass'])) {
    fwrite(STDERR, "FTP login failed. Check username/password.\n");
    exit(1);
}
ftp_pasv($conn, !empty($cfg['passive']));
echo "Logged in. Remote PWD: " . ftp_pwd($conn) . "\n";

$remoteRoot = isset($cfg['remote_root']) ? rtrim(str_replace('\\', '/', $cfg['remote_root']), '/') : '';

if ($only !== null) {
    $files = array();
    foreach ($only as $rel) {
        $rel = str_replace('\\', '/', ltrim($rel, '/'));
        $full = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
        if (!is_file($full)) {
            echo "SKIP missing: {$rel}\n";
            continue;
        }
        $files[] = array('rel' => $rel, 'full' => $full, 'is_dir' => false, 'mtime' => filemtime($full), 'size' => filesize($full));
    }
} else {
    echo "Scanning local files...\n";
    $files = listFiles($root, $withUploads, $withConfig, $skipDirNames, $skipFileExact, $skipSuffixes);
}

$total = 0;
$uploaded = 0;
$dirs = 0;
$failed = 0;
$bytes = 0;
foreach ($files as $f) {
    if (!empty($f['is_dir'])) {
        $remote = ($remoteRoot === '' ? '' : $remoteRoot) . '/' . $f['rel'];
        $remote = preg_replace('#/+#', '/', $remote);
        if ($dry) {
            echo "[dry] mkdir {$remote}\n";
        } else {
            ftpMkdirRecursive($conn, $remote);
        }
        $dirs++;
        continue;
    }
    $total++;
    $remote = ($remoteRoot === '' ? '' : $remoteRoot) . '/' . $f['rel'];
    $remote = preg_replace('#/+#', '/', $remote);
    $remoteDir = dirname($remote);
    if ($dry) {
        echo "[dry] put {$f['rel']} ({$f['size']} bytes)\n";
        $uploaded++;
        $bytes += (int) $f['size'];
        continue;
    }
    if ($remoteDir !== '/' && $remoteDir !== '.') {
        ftpMkdirRecursive($conn, $remoteDir);
    }
    $ok = @ftp_put($conn, $remote, $f['full'], FTP_BINARY);
    if ($ok) {
        $uploaded++;
        $bytes += (int) $f['size'];
        if ($uploaded % 25 === 0 || $uploaded <= 5) {
            echo "OK ({$uploaded}/{$total}) {$f['rel']}\n";
        }
    } else {
        $failed++;
        echo "FAIL {$f['rel']}\n";
    }
}

ftp_close($conn);
$mb = round($bytes / 1048576, 2);
echo "\nDone. dirs~{$dirs} uploaded={$uploaded}/{$total} failed={$failed} size={$mb} MB";
echo $dry ? " (dry-run)\n" : "\n";
echo $withUploads ? "Uploads media included.\n" : "Uploads media skipped (use --with-uploads to include).\n";
echo $withConfig ? "system/config.php included.\n" : "system/config.php skipped (use --with-config to overwrite).\n";
