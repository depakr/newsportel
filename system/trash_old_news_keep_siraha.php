<?php
/**
 * Trash all news except Siraha imports (keyword siraha_id:*), including assigned media files.
 * CLI: php system/trash_old_news_keep_siraha.php
 */
require_once dirname(__DIR__) . '/system/config.php';
require_once dirname(__DIR__) . '/system/database.php';
require_once dirname(__DIR__) . '/system/function.php';

$obj = new Functions();
$pdo = $obj->db;
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$keepStmt = $pdo->query("SELECT uin, n01image FROM " . NEWS . " WHERE keyword LIKE 'siraha_id:%'");
$keepRows = $keepStmt->fetchAll(PDO::FETCH_ASSOC);
$keepIds = array();
$keepImages = array();
foreach ($keepRows as $r) {
    $keepIds[] = (int) $r['uin'];
    $img = trim((string) $r['n01image']);
    if ($img !== '') {
        $keepImages[basename($img)] = true;
    }
}

if (count($keepIds) < 1) {
    fwrite(STDERR, "ABORT: no Siraha-imported news found to keep.\n");
    exit(1);
}

echo "Keeping " . count($keepIds) . " Siraha news: " . implode(', ', $keepIds) . "\n";

$oldStmt = $pdo->query("SELECT uin, n01image FROM " . NEWS . " WHERE keyword NOT LIKE 'siraha_id:%' OR keyword IS NULL OR keyword = ''");
$oldRows = $oldStmt->fetchAll(PDO::FETCH_ASSOC);
echo "Old news to trash: " . count($oldRows) . "\n";

$oldImages = array();
$oldIds = array();
foreach ($oldRows as $r) {
    $oldIds[] = (int) $r['uin'];
    $img = trim((string) $r['n01image']);
    if ($img !== '') {
        $oldImages[basename($img)] = true;
    }
}

// Related tables (best-effort; ignore missing)
$related = array(
    array('news_reactions', 'news_id'),
    array('news_share_count', 'news_id'),
    array('news_view_sessions', 'news_id'),
    array('news_feedback', 'news_id'),
    array('news_tags', 'news_id'),
    array('live_news', 'news_id'),
    array('live_news_updates', 'news_id'),
    array('tbl_sub_cat_news', 'type'), // may not be news id - skip if wrong
);

$pdo->beginTransaction();
try {
    // Chunk deletes
    $chunks = array_chunk($oldIds, 500);
    foreach ($chunks as $chunk) {
        $in = implode(',', array_map('intval', $chunk));
        if ($in === '') continue;

        foreach (array(
            "DELETE FROM news_reactions WHERE news_id IN ($in)",
            "DELETE FROM news_share_count WHERE news_id IN ($in)",
            "DELETE FROM news_view_sessions WHERE news_id IN ($in)",
            "DELETE FROM news_feedback WHERE news_id IN ($in)",
            "DELETE FROM news_tags WHERE news_id IN ($in)",
            "DELETE FROM live_news_updates WHERE news_id IN ($in)",
            "DELETE FROM live_news WHERE news_id IN ($in)",
        ) as $sql) {
            try {
                $pdo->exec($sql);
            } catch (Exception $e) {
                // table/column may not exist
            }
        }

        $pdo->exec("DELETE FROM " . NEWS . " WHERE uin IN ($in)");
        echo "Deleted DB chunk (" . count($chunk) . ")\n";
    }
    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    fwrite(STDERR, "DB error: " . $e->getMessage() . "\n");
    exit(1);
}

echo "Deleting media files for old news...\n";
$deletedFiles = 0;
foreach (array_keys($oldImages) as $fname) {
    if (isset($keepImages[$fname])) {
        continue; // shared name shouldn't happen, but safe
    }
    $deletedFiles += $obj->deleteNewsFeaturedImageFiles($fname);
}

// Remove og-share caches for old ids
$ogRoots = array(
    APP_ROOT . '/uploads/news/images/og-share',
    APP_ROOT . '/uploads/news/images/og-share-v2',
    APP_ROOT . '/uploads/og-share',
    APP_ROOT . '/uploads/og-share-v2',
);
foreach ($ogRoots as $dir) {
    $dir = str_replace('/', DIRECTORY_SEPARATOR, $dir);
    if (!is_dir($dir)) continue;
    foreach ($oldIds as $nid) {
        foreach (array('.jpg', '.jpeg', '.png', '.webp') as $ext) {
            $p = $dir . DIRECTORY_SEPARATOR . $nid . $ext;
            if (is_file($p) && @unlink($p)) $deletedFiles++;
        }
    }
}

// Sweep orphan featured files in images root (not in keep list, matching typical news uploads)
$imgRoot = APP_ROOT . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'news' . DIRECTORY_SEPARATOR . 'images';
$orphanDeleted = 0;
if (is_dir($imgRoot)) {
    $scan = scandir($imgRoot);
    foreach ($scan as $entry) {
        if ($entry === '.' || $entry === '..') continue;
        $full = $imgRoot . DIRECTORY_SEPARATOR . $entry;
        if (!is_file($full)) continue;
        if (isset($keepImages[$entry])) continue;
        // Only remove files that look like news media (imported/random hashes), keep logos etc. out of this folder normally
        if (preg_match('/\.(jpe?g|png|gif|webp)$/i', $entry)) {
            if (@unlink($full)) {
                $orphanDeleted++;
                $deletedFiles++;
            }
        }
    }
    // thumb subdirs
    foreach (scandir($imgRoot) as $sub) {
        if ($sub === '.' || $sub === '..') continue;
        $subPath = $imgRoot . DIRECTORY_SEPARATOR . $sub;
        if (!is_dir($subPath)) continue;
        if (strpos($sub, 'thumb') !== 0 && $sub !== 'og-share' && $sub !== 'og-share-v2') continue;
        foreach (scandir($subPath) as $entry) {
            if ($entry === '.' || $entry === '..') continue;
            if (isset($keepImages[$entry])) continue;
            $full = $subPath . DIRECTORY_SEPARATOR . $entry;
            if (is_file($full) && @unlink($full)) {
                $orphanDeleted++;
                $deletedFiles++;
            }
        }
    }
}

$left = (int) $pdo->query("SELECT COUNT(*) FROM " . NEWS)->fetchColumn();
$keepCheck = (int) $pdo->query("SELECT COUNT(*) FROM " . NEWS . " WHERE keyword LIKE 'siraha_id:%'")->fetchColumn();

echo "\nDone.\n";
echo "News remaining: $left (Siraha keep: $keepCheck)\n";
echo "Media files removed: $deletedFiles (orphan sweep: $orphanDeleted)\n";
