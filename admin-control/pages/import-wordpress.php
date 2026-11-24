<?php
if ($previlage != 'All' && !in_array(1, $arr_prev)) {
    $obj->redirect('?page=404');
}
$categories = array();
try {
    $resType = $obj->select(NEWS_CAT, "*");
    if ($resType) {
        while ($r = $resType->fetch(PDO::FETCH_ASSOC)) {
            $categories[] = $r;
        }
    }
} catch (Exception $e) {
    $categories = array();
}
?>
<article class="module">
    <header>
        <h2>Import from WordPress</h2>
    </header>
    <section>
        <p class="help-block">Import blog posts from a WordPress <strong>.xml</strong> export (WXR). Posts get <strong>proper paragraph HTML</strong>, <strong>featured thumbnails</strong>, and <strong>YouTube video IDs</strong> where applicable. Categories are mapped from WordPress tags. Only <strong>published</strong> posts are imported; duplicates are skipped.</p>
        <ol class="help-block" style="margin-bottom:20px;">
            <li>In WordPress: <strong>Tools → Export</strong> → Posts (or All content) → Download Export File.</li>
            <li>Upload the <strong>.xml</strong> file and choose a fallback category when a post has no matching tag.</li>
            <li>Large files: run <code>php system/import_wordpress_cli.php</code> from the site folder (uses <code>udaypost.WordPress.2026-05-31.xml</code> by default).</li>
        </ol>
        <form method="post" action="?fol=actpages&amp;page=act_import_wordpress" enctype="multipart/form-data" class="form-horizontal">
            <div class="form-group">
                <label for="wxr_file">WordPress export file (.xml data)</label>
                <input type="file" name="wxr_file" id="wxr_file" class="form-control" accept=".xml,application/xml,text/xml" required>
                <p class="help-block">Only .xml files from WordPress export are accepted. The file must contain valid XML data.</p>
            </div>
            <div class="form-group">
                <label for="default_category">Default category for imported posts</label>
                <select name="default_category" id="default_category" class="form-control" required>
                    <option value="">— Choose category —</option>
                    <?php foreach ($categories as $c): ?>
                    <option value="<?php echo (int) $c['cat01id']; ?>"><?php echo htmlspecialchars($c['cat01category'], ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="help-block">Used only when WordPress tags do not match a halchal category.</p>
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="import_publish" value="1" checked> Publish imported posts on the website</label>
                <p class="help-block">Uncheck to save as draft (review in All News before going live).</p>
            </div>
            <button type="submit" name="btn_import_wp" class="btn btn-primary">Import from WordPress</button>
            <a href="?page=news" class="btn btn-default">Cancel</a>
        </form>
    </section>
</article>
