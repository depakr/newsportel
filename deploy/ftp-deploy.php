<?php
/**
 * FTP auto-deploy to cscenter.com.np
 *
 * Usage:
 *   php deploy/ftp-deploy.php
 *   php deploy/ftp-deploy.php --with-uploads
 *   php deploy/ftp-deploy.php --dry-run
 *   php deploy/ftp-deploy.php --only=system/config.php,index.php
 */
$root = dirname(__DIR__);
$configFile = __DIR__ . '/ftp.config.local.php';
if (!is_file($configFile)) {
    fwrite(STDERR, "Missing deploy/ftp.config.local.php\n");
    exit(1);
}
$cfg = require $configFile;
$dry = in_array('--dry-run', $argv, true);
$withUploads = in_array('--with-uploads', $argv, true);
$only = null;
foreach ($argv as $a) {
    if (strpos($a, '--only=') === 0) {
        $only = array_filter(array_map('trim', explode(',', substr($a, 7))));
    }
}

$skipDirNames = array(
    '.git' => 1,
    'deploy' => 1,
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
    'details.txt' => 1,
    '_err.html' => 1,
);
$skipSuffixes = array('.zip', '.log', '.bak', '.bak_07122020', '.md');

function shouldSkip($rel, $withUploads, $skipDirNames, $skipFileExact, $skipSuffixes) {
    $rel = str_replace('\\', '/', $rel);
    if ($rel === '' || $rel === '.' || $rel === './') {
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
    if ($base === 'ftp.config.local.php') {
        return true;
    }
    foreach ($skipSuffixes as $suf) {
        if (substr($base, -strlen($suf)) === $suf) {
            // keep README in mailer etc? skip root md only via exact list above for PROJECT guide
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
        // keep folder markers only
        if (substr($base, 0, 1) === '.' || $base === '.gitkeep' || $base === 'index.html') {
            return false;
        }
        if (is_dir(dirname(__DIR__) . '/' . $rel)) {
            return false; // allow mkdir walk
        }
        // skip binary media under uploads
        if (preg_match('/\.(jpe?g|png|gif|webp|mp4|pdf|svg)$/i', $base)) {
            return true;
        }
        return true;
    }
    return false;
}

function listFiles($root, $withUploads, $skipDirNames, $skipFileExact, $skipSuffixes) {
    $out = array();
    $iter = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    foreach ($iter as $item) {
        $full = $item->getPathname();
        $rel = substr($full, strlen($root) + 1);
        $rel = str_replace('\\', '/', $rel);
        if (shouldSkip($rel, $withUploads, $skipDirNames, $skipFileExact, $skipSuffixes)) {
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
        if (!@ftp_mkdir($conn, $path)) {
            // may already exist
        }
    }
    return true;
}

echo "Connecting {$cfg['host']}:{$cfg['port']} as {$cfg['user']} ...\n";
$conn = @ftp_connect($cfg['host'], (int) $cfg['port'], (int) $cfg['timeout']);
if (!$conn) {
    // fallback hostname from cPanel
    $alt = 's3701.sgp1.stableserver.net';
    echo "Primary host failed, trying {$alt} ...\n";
    $conn = @ftp_connect($alt, (int) $cfg['port'], (int) $cfg['timeout']);
}
if (!$conn) {
    fwrite(STDERR, "FTP connect failed. Create the FTP account in cPanel first, then retry.\n");
    exit(1);
}
if (!@ftp_login($conn, $cfg['user'], $cfg['pass'])) {
    fwrite(STDERR, "FTP login failed. Check username/password and that the account was created.\n");
    exit(1);
}
ftp_pasv($conn, !empty($cfg['passive']));
$pwd = ftp_pwd($conn);
echo "Logged in. Remote PWD: {$pwd}\n";

$remoteRoot = isset($cfg['remote_root']) ? rtrim(str_replace('\\', '/', $cfg['remote_root']), '/') : '';
if ($remoteRoot === '') {
    $remoteRoot = '';
}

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
    $files = listFiles($root, $withUploads, $skipDirNames, $skipFileExact, $skipSuffixes);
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
echo "After first deploy open:\n";
echo "  https://cscenter.com.np/hl-live-activate.php?key=CsCenter#LiveActivate2061\n";
echo "Then delete hl-live-activate.php from the server.\n";
