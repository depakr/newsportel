<?php
if ($previlage != 'All' && !in_array(3, $arr_prev)) {
    $obj->redirect('?page=404');
}

$root = defined('APP_ROOT') ? rtrim(APP_ROOT, DIRECTORY_SEPARATOR) : dirname(dirname(dirname(__DIR__)));
$uploads_dir = $root . DIRECTORY_SEPARATOR . 'uploads';
$allowed_ext = array('jpg', 'jpeg', 'png', 'gif', 'webp');
$media_items = array();

$sort = isset($_GET['sort']) ? (string) $_GET['sort'] : 'date_desc';
$allowed_sorts = array('date_desc', 'date_asc', 'size_desc', 'size_asc', 'name_asc', 'name_desc');
if (!in_array($sort, $allowed_sorts, true)) {
    $sort = 'date_desc';
}
$folder_filter = isset($_GET['folder']) ? (string) $_GET['folder'] : '';
$search_q = isset($_GET['q']) ? trim((string) $_GET['q']) : '';

function mediaLibraryFormatBytes($bytes)
{
    $bytes = (int) $bytes;
    if ($bytes >= 1048576) {
        return round($bytes / 1048576, 1) . ' MB';
    }
    if ($bytes >= 1024) {
        return round($bytes / 1024, 1) . ' KB';
    }
    return $bytes . ' B';
}

function scanMediaInDir($uploads_dir, $rel_dir, $label, $allowed_ext, &$media_items)
{
    $full_dir = $uploads_dir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel_dir);
    if (!is_dir($full_dir)) {
        return;
    }
    $rel_dir_normalized = str_replace('\\', '/', $rel_dir);
    if ($rel_dir_normalized === 'news/images/thumbs') {
        return;
    }
    $files = @scandir($full_dir);
    if (!$files) {
        return;
    }
    foreach ($files as $file) {
        if ($file === '.' || $file === '..' || $file === 'thumbs') {
            continue;
        }
        $full_path = $full_dir . DIRECTORY_SEPARATOR . $file;
        if (is_dir($full_path)) {
            continue;
        }
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed_ext, true)) {
            continue;
        }
        $rel_path = $rel_dir_normalized . '/' . $file;
        $thumb_path = ($rel_dir_normalized === 'news/images') ? ('news/images/thumbs/' . $file) : $rel_path;
        $thumb_full = $uploads_dir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $thumb_path);
        $size = @filesize($full_path);
        $mtime = @filemtime($full_path);
        $media_items[] = array(
            'rel_path' => $rel_path,
            'file' => $file,
            'url' => rtrim(SITE_URL, '/') . '/uploads/' . $rel_path,
            'thumb_url' => (($rel_dir_normalized === 'news/images') && is_file($thumb_full))
                ? (rtrim(SITE_URL, '/') . '/uploads/' . $thumb_path)
                : (rtrim(SITE_URL, '/') . '/uploads/' . $rel_path),
            'folder' => $label,
            'folder_key' => $rel_dir_normalized,
            'size' => $size !== false ? (int) $size : 0,
            'mtime' => $mtime !== false ? (int) $mtime : 0,
            'size_label' => mediaLibraryFormatBytes($size !== false ? $size : 0),
            'date_label' => $mtime ? date('Y-m-d H:i', $mtime) : '—',
        );
    }
}

$scan_dirs = array(
    'news/images' => 'News images',
    'epaper' => 'E-Paper',
);
foreach ($scan_dirs as $rel_dir => $label) {
    scanMediaInDir($uploads_dir, $rel_dir, $label, $allowed_ext, $media_items);
}

if ($folder_filter !== '') {
    $media_items = array_values(array_filter($media_items, function ($item) use ($folder_filter) {
        return isset($item['folder_key']) && $item['folder_key'] === $folder_filter;
    }));
}

if ($search_q !== '') {
    $q = function_exists('mb_strtolower') ? mb_strtolower($search_q, 'UTF-8') : strtolower($search_q);
    $media_items = array_values(array_filter($media_items, function ($item) use ($q) {
        $file = function_exists('mb_strtolower') ? mb_strtolower($item['file'], 'UTF-8') : strtolower($item['file']);
        $path = function_exists('mb_strtolower') ? mb_strtolower($item['rel_path'], 'UTF-8') : strtolower($item['rel_path']);
        return (function_exists('mb_strpos') ? mb_strpos($file, $q) : strpos($file, $q)) !== false
            || (function_exists('mb_strpos') ? mb_strpos($path, $q) : strpos($path, $q)) !== false;
    }));
}

usort($media_items, function ($a, $b) use ($sort) {
    switch ($sort) {
        case 'date_asc':
            return $a['mtime'] <=> $b['mtime'];
        case 'size_desc':
            return $b['size'] <=> $a['size'];
        case 'size_asc':
            return $a['size'] <=> $b['size'];
        case 'name_desc':
            return strcasecmp($b['file'], $a['file']);
        case 'name_asc':
            return strcasecmp($a['file'], $b['file']);
        case 'date_desc':
        default:
            return $b['mtime'] <=> $a['mtime'];
    }
});

$total_count = count($media_items);
$total_bytes = 0;
foreach ($media_items as $item) {
    $total_bytes += (int) $item['size'];
}
?>
<link href="assets/css/media-library.css" rel="stylesheet">
<article class="module">
    <header>
        <h2>Media Library</h2>
        <p class="help-block" style="margin:0.5em 0 0 0;">Manage uploads from news and e-paper. Sort, filter, select items, and move them to trash.</p>
    </header>
    <section>
        <form method="get" action="index.php" class="media-library-filters">
            <input type="hidden" name="page" value="media-library">
            <div class="form-group">
                <label for="media-q">Search filename</label>
                <input type="search" name="q" id="media-q" class="form-control input-sm" value="<?php echo htmlspecialchars($search_q, ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. exchange rate">
            </div>
            <div class="form-group">
                <label for="media-folder">Folder</label>
                <select name="folder" id="media-folder" class="form-control input-sm">
                    <option value="">All folders</option>
                    <?php foreach ($scan_dirs as $rel => $label): ?>
                    <option value="<?php echo htmlspecialchars($rel, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $folder_filter === $rel ? 'selected' : ''; ?>><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="media-sort">Sort by</label>
                <select name="sort" id="media-sort" class="form-control input-sm">
                    <option value="date_desc" <?php echo $sort === 'date_desc' ? 'selected' : ''; ?>>Date — newest first</option>
                    <option value="date_asc" <?php echo $sort === 'date_asc' ? 'selected' : ''; ?>>Date — oldest first</option>
                    <option value="size_desc" <?php echo $sort === 'size_desc' ? 'selected' : ''; ?>>Size — largest first</option>
                    <option value="size_asc" <?php echo $sort === 'size_asc' ? 'selected' : ''; ?>>Size — smallest first</option>
                    <option value="name_asc" <?php echo $sort === 'name_asc' ? 'selected' : ''; ?>>Name — A to Z</option>
                    <option value="name_desc" <?php echo $sort === 'name_desc' ? 'selected' : ''; ?>>Name — Z to A</option>
                </select>
            </div>
            <div class="form-group">
                <label>&nbsp;</label>
                <button type="submit" class="btn btn-primary btn-sm">Apply</button>
                <a href="?page=media-library" class="btn btn-default btn-sm">Reset</a>
            </div>
        </form>

        <p class="media-library-stats">
            <strong><?php echo (int) $total_count; ?></strong> file(s) · <?php echo htmlspecialchars(mediaLibraryFormatBytes($total_bytes), ENT_QUOTES, 'UTF-8'); ?> total
        </p>

        <div class="media-library-toolbar">
            <button type="button" class="btn btn-default btn-sm" id="media-select-all"><i class="fa fa-check-square-o"></i> Select all</button>
            <button type="button" class="btn btn-default btn-sm" id="media-deselect-all"><i class="fa fa-square-o"></i> Deselect all</button>
            <button type="button" class="btn btn-danger btn-sm" id="media-trash-selected" disabled><i class="fa fa-trash"></i> Trash selected</button>
            <button type="button" class="btn btn-danger btn-sm" id="media-trash-all" <?php echo $total_count === 0 ? 'disabled' : ''; ?>><i class="fa fa-trash"></i> Trash all</button>
            <span class="text-muted" id="media-selected-count"></span>
        </div>

        <form method="post" action="?fol=actpages&amp;page=act_media_library_trash" id="media-library-form">
            <input type="hidden" name="redirect_sort" value="<?php echo htmlspecialchars($sort, ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="redirect_folder" value="<?php echo htmlspecialchars($folder_filter, ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="redirect_q" value="<?php echo htmlspecialchars($search_q, ENT_QUOTES, 'UTF-8'); ?>">
            <?php if (empty($media_items)): ?>
            <p class="text-muted">No media files found. Try another search or folder.</p>
            <?php else: ?>
            <div class="row" id="media-library-grid">
                <?php foreach ($media_items as $item): ?>
                <div class="col-xs-6 col-sm-4 col-md-3 col-lg-2 media-library-item margin-bottom" data-path="<?php echo htmlspecialchars($item['rel_path'], ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="thumbnail media-library-thumb">
                        <label class="media-library-check-wrap">
                            <input type="checkbox" name="media_paths[]" value="<?php echo htmlspecialchars($item['rel_path'], ENT_QUOTES, 'UTF-8'); ?>" class="media-item-check">
                            <span class="media-library-check-label">Select</span>
                        </label>
                        <a href="<?php echo htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">
                            <img src="<?php echo htmlspecialchars($item['thumb_url'], ENT_QUOTES, 'UTF-8'); ?>" alt="" class="media-library-img" loading="lazy" onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22100%22 height=%22100%22%3E%3Crect fill=%22%23eee%22 width=%22100%22 height=%22100%22/%3E%3Ctext x=%2250%22 y=%2255%22 fill=%22%23999%22 text-anchor=%22middle%22 font-size=%2212%22%3E?%3C/text%3E%3C/svg%3E';">
                        </a>
                        <div class="media-library-meta">
                            <span class="media-library-folder"><?php echo htmlspecialchars($item['folder'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <span class="media-library-filename"><?php echo htmlspecialchars($item['file'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php echo htmlspecialchars($item['date_label'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($item['size_label'], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </form>
    </section>
</article>
<script>
(function() {
    var form = document.getElementById('media-library-form');
    var trashSelectedBtn = document.getElementById('media-trash-selected');
    var trashAllBtn = document.getElementById('media-trash-all');
    var selectAllBtn = document.getElementById('media-select-all');
    var deselectAllBtn = document.getElementById('media-deselect-all');
    var countEl = document.getElementById('media-selected-count');
    var grid = document.getElementById('media-library-grid');
    if (!form || !grid) return;

    function getChecks() {
        return grid.querySelectorAll('.media-item-check');
    }

    function updateUi() {
        var checks = getChecks();
        var n = 0;
        checks.forEach(function(c) {
            var item = c.closest('.media-library-item');
            if (c.checked) {
                n++;
                if (item) item.classList.add('is-selected');
            } else if (item) {
                item.classList.remove('is-selected');
            }
        });
        var total = checks.length;
        countEl.textContent = n > 0 ? (n + ' of ' + total + ' selected') : (total + ' file(s)');
        trashSelectedBtn.disabled = n === 0;
    }

    function setAll(checked) {
        getChecks().forEach(function(c) { c.checked = checked; });
        updateUi();
    }

    selectAllBtn.addEventListener('click', function() { setAll(true); });
    deselectAllBtn.addEventListener('click', function() { setAll(false); });

    grid.addEventListener('change', function(e) {
        if (e.target && e.target.classList.contains('media-item-check')) {
            updateUi();
        }
    });

    trashSelectedBtn.addEventListener('click', function() {
        var n = 0;
        getChecks().forEach(function(c) { if (c.checked) n++; });
        if (n === 0) return;
        if (!confirm('Move ' + n + ' selected file(s) to trash? This cannot be undone.')) return;
        form.submit();
    });

    trashAllBtn.addEventListener('click', function() {
        var total = getChecks().length;
        if (total === 0) return;
        if (!confirm('Move ALL ' + total + ' file(s) shown on this page to trash? This cannot be undone.')) return;
        setAll(true);
        form.submit();
    });

    updateUi();
})();
</script>
