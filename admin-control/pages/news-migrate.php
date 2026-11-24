<?php
if ($previlage != 'All' && !in_array(1, $arr_prev)) {
    $obj->redirect('?page=404');
}
require_once dirname(dirname(__DIR__)) . '/system/news_migrate.php';

$categories = array();
try {
    $resType = $obj->select(NEWS_CAT, '*', null, array('menu_order' => 'ASC', 'cat01id' => 'ASC'));
    if ($resType) {
        while ($r = $resType->fetch(PDO::FETCH_ASSOC)) {
            $categories[] = $r;
        }
    }
} catch (Exception $e) {
    $categories = array();
}

$newsCount = 0;
try {
    $newsCount = (int) $obj->db->query('SELECT COUNT(*) FROM ' . NEWS)->fetchColumn();
} catch (Exception $e) {
    $newsCount = 0;
}
$phpUploadMax = function_exists('ini_get') ? ini_get('upload_max_filesize') : '';
$phpPostMax = function_exists('ini_get') ? ini_get('post_max_size') : '';
$serverExports = newsMigrateListServerExports(5);
$prefillImportPath = isset($_GET['import_path']) ? trim((string) $_GET['import_path']) : '';
if ($prefillImportPath === '' && !empty($serverExports)) {
    $prefillImportPath = $serverExports[0]['path'];
}
?>
<article class="module">
    <header>
        <h2>News Export / Import</h2>
    </header>
    <section>
        <p class="help-block">
            Safely move <strong>live news content</strong> to a new Halchal version without overwriting the whole database.
            Export news from the live server, deploy the new code (with schema updates), copy the <code>uploads/news/images/</code> folder, then import the JSON file here.
        </p>
        <ol class="help-block" style="margin-bottom:24px;">
            <li><strong>Live server:</strong> Export news → download <code>.json</code> file.</li>
            <li><strong>Deploy:</strong> Install new version; run the site once so database migrations apply.</li>
            <li><strong>Media:</strong> Copy <code>uploads/news/images/</code> from old server to new (paths stay the same).</li>
            <li><strong>New server:</strong> Import the JSON — duplicates are matched by <code>halchal_export_uin:{id}</code> in meta keywords.</li>
        </ol>

        <div class="alert alert-warning">
            <strong>Same server / localhost?</strong> Do not upload a partial JSON file. Click
            <strong>Save export on server</strong>, then import using the path shown (e.g. <code>exports/halchal-news-export-….json</code>).
            The file must contain <code>"format": "halchal_news_export"</code> and thousands of articles — not a small <code>[0,1,2…]</code> array.
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="panel panel-default">
                    <div class="panel-heading"><strong><i class="fa fa-upload"></i> Export news</strong></div>
                    <div class="panel-body">
                        <p class="text-muted">Current database: <strong><?php echo (int) $newsCount; ?></strong> news row(s).</p>
                        <form method="post" action="?fol=actpages&amp;page=act_news_migrate" class="form-horizontal">
                            <input type="hidden" name="migrate_action" value="export">
                            <div class="form-group">
                                <label for="export_date_from">From date (optional)</label>
                                <input type="date" class="form-control" name="export_date_from" id="export_date_from">
                            </div>
                            <div class="form-group">
                                <label for="export_date_to">To date (optional)</label>
                                <input type="date" class="form-control" name="export_date_to" id="export_date_to">
                            </div>
                            <div class="form-group">
                                <label for="export_category">Category filter (optional)</label>
                                <select name="export_category" id="export_category" class="form-control">
                                    <option value="0">— All categories —</option>
                                    <?php foreach ($categories as $c): ?>
                                    <option value="<?php echo (int) $c['cat01id']; ?>"><?php echo htmlspecialchars($c['cat01category'], ENT_QUOTES, 'UTF-8'); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="checkbox">
                                <label><input type="checkbox" name="export_include_drafts" value="1" checked> Include drafts</label>
                            </div>
                            <div class="checkbox">
                                <label><input type="checkbox" name="export_include_live" value="1" checked> Include live news updates</label>
                            </div>
                            <button type="submit" class="btn btn-primary"><i class="fa fa-download"></i> Download export (.json)</button>
                            <button type="submit" class="btn btn-success" name="migrate_action" value="export_server" formaction="?fol=actpages&amp;page=act_news_migrate"><i class="fa fa-hdd-o"></i> Save export on server</button>
                        </form>
                        <?php if (!empty($serverExports)): ?>
                        <p class="help-block" style="margin-top:12px;"><strong>Recent server exports:</strong></p>
                        <ul class="help-block" style="margin-top:0;padding-left:18px;">
                            <?php foreach ($serverExports as $ex): ?>
                            <li><code><?php echo htmlspecialchars($ex['path'], ENT_QUOTES, 'UTF-8'); ?></code>
                                — <?php echo htmlspecialchars(newsMigrateFormatBytes($ex['bytes']), ENT_QUOTES, 'UTF-8'); ?>
                                — <?php echo date('Y-m-d H:i', $ex['mtime']); ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <?php endif; ?>
                        <p class="help-block" style="margin-top:12px;">CLI: <code>php system/news_migrate_cli.php export --output=exports/news.json</code></p>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="panel panel-default">
                    <div class="panel-heading"><strong><i class="fa fa-download"></i> Import news</strong></div>
                    <div class="panel-body">
                        <form method="post" action="?fol=actpages&amp;page=act_news_migrate" enctype="multipart/form-data" class="form-horizontal">
                            <input type="hidden" name="migrate_action" value="import">
                            <div class="form-group">
                                <label for="import_file">Export file (.json)</label>
                                <input type="file" name="import_file" id="import_file" class="form-control" accept=".json,application/json">
                                <p class="help-block">PHP upload limit: <strong><?php echo htmlspecialchars($phpUploadMax !== '' ? $phpUploadMax : 'unknown', ENT_QUOTES, 'UTF-8'); ?></strong>
                                (post max: <?php echo htmlspecialchars($phpPostMax !== '' ? $phpPostMax : 'unknown', ENT_QUOTES, 'UTF-8'); ?>).
                                Large exports (~3,500+ articles) often exceed this — use server path or CLI below.</p>
                            </div>
                            <div class="form-group">
                                <label for="import_server_path">Or server file path (optional)</label>
                                <input type="text" name="import_server_path" id="import_server_path" class="form-control" placeholder="exports/halchal-news-export.json" value="<?php echo htmlspecialchars($prefillImportPath, ENT_QUOTES, 'UTF-8'); ?>">
                                <p class="help-block"><strong>Recommended:</strong> use path from <em>Save export on server</em> (full file, all <?php echo (int) $newsCount; ?> articles).</p>
                            </div>
                            <div class="form-group">
                                <label for="import_duplicate_mode">If article already imported</label>
                                <select name="import_duplicate_mode" id="import_duplicate_mode" class="form-control">
                                    <option value="update" selected>Update existing record</option>
                                    <option value="skip">Skip (keep existing)</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="import_default_category">Fallback category (optional)</label>
                                <select name="import_default_category" id="import_default_category" class="form-control">
                                    <option value="">— Choose category —</option>
                                    <?php foreach ($categories as $c): ?>
                                    <option value="<?php echo (int) $c['cat01id']; ?>"><?php echo htmlspecialchars($c['cat01category'], ENT_QUOTES, 'UTF-8'); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <p class="help-block">If left empty, importer picks the first available category automatically.</p>
                            </div>
                            <div class="checkbox">
                                <label><input type="checkbox" name="import_preserve_uin" value="1" checked> Preserve original news IDs (keeps URLs like <code>/news-details/123/...</code>)</label>
                            </div>
                            <div class="checkbox">
                                <label><input type="checkbox" name="import_create_categories" value="1" checked> Create missing categories from export</label>
                            </div>
                            <div class="checkbox">
                                <label><input type="checkbox" name="import_merge_tags" value="1" checked> Merge tag dictionary (<code>news_tags</code>)</label>
                            </div>
                            <div class="checkbox">
                                <label><input type="checkbox" name="import_live" value="1" checked> Import live news video &amp; updates</label>
                            </div>
                            <button type="submit" class="btn btn-success" onclick="return confirm('Import news from this file? Existing matched articles will be updated according to your settings.');"><i class="fa fa-cloud-upload"></i> Import news</button>
                            <a href="?page=news" class="btn btn-default">Cancel</a>
                        </form>
                        <p class="help-block" style="margin-top:12px;">CLI (recommended for large files):<br>
                        <code>php system/news_migrate_cli.php export --output=exports/news.json</code><br>
                        <code>php system/news_migrate_cli.php import exports/news.json --update</code></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="alert alert-info">
            <strong>Not included in export:</strong> images (copy folder manually), comments, reactions, view counts, feedback, Facebook post IDs.
            <strong>Dedup key:</strong> each article is tagged <code>halchal_export_uin:{original_id}</code> in <code>meta_keywords</code>.
            Categories match by <code>eng_title</code> or Nepali name; authors match by display name when IDs differ.
        </div>
    </section>
</article>
