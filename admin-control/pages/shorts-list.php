<?php
if (!($previlage == 'All' || in_array(1, $arr_prev))) {
    $obj->redirect('?page=404');
}
$obj->ensureShortsTable();
$shorts = $obj->getAllShortsAdmin();
$editId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$editRow = $editId > 0 ? $obj->getShortById($editId) : null;
$editPlatform = $editRow && isset($editRow['platform']) ? $editRow['platform'] : 'auto';
$editVideo = $editRow ? $editRow['youtube_id'] : '';
?>
<article class="module">
    <header>
        <h2>शर्टस् (YouTube / Facebook / TikTok)</h2>
    </header>
    <section>
        <p class="help-block">Paste a video link from <strong>YouTube Shorts</strong>, <strong>Facebook</strong> (Reel/Watch), or <strong>TikTok</strong>. Platform is auto-detected, or choose it manually.</p>

        <div class="panel panel-default" style="max-width:720px;">
            <div class="panel-heading"><strong><?php echo $editRow ? 'Edit short' : 'Add new short'; ?></strong></div>
            <div class="panel-body">
                <form method="post" action="?fol=actpages&amp;page=act_shorts">
                    <input type="hidden" name="action" value="<?php echo $editRow ? 'edit' : 'add'; ?>">
                    <?php if ($editRow): ?>
                    <input type="hidden" name="id" value="<?php echo (int) $editRow['id']; ?>">
                    <?php endif; ?>
                    <div class="form-group">
                        <label for="short_platform">Platform</label>
                        <select name="platform" id="short_platform" class="form-control">
                            <option value="auto" <?php echo $editPlatform === 'auto' ? 'selected' : ''; ?>>Auto-detect from URL</option>
                            <option value="youtube" <?php echo $editPlatform === 'youtube' ? 'selected' : ''; ?>>YouTube</option>
                            <option value="facebook" <?php echo $editPlatform === 'facebook' ? 'selected' : ''; ?>>Facebook</option>
                            <option value="tiktok" <?php echo $editPlatform === 'tiktok' ? 'selected' : ''; ?>>TikTok</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="video_input">Video URL <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="video_input" id="video_input" required
                            placeholder="YouTube / Facebook / TikTok link"
                            value="<?php echo htmlspecialchars($editVideo, ENT_QUOTES, 'UTF-8'); ?>">
                        <p class="help-block" style="margin-top:8px;">
                            <strong>YouTube:</strong> https://youtube.com/shorts/… or youtu.be/…<br>
                            <strong>Facebook:</strong> https://facebook.com/reel/… or fb.watch/…<br>
                            <strong>TikTok:</strong> https://www.tiktok.com/@user/video/…
                        </p>
                    </div>
                    <div class="form-group">
                        <label>Title (caption)</label>
                        <input type="text" class="form-control" name="title" placeholder="शीर्षक" value="<?php echo $editRow ? htmlspecialchars($editRow['title'], ENT_QUOTES, 'UTF-8') : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="thumb_url">Thumbnail URL <span class="text-muted">(optional)</span></label>
                        <input type="url" class="form-control" name="thumb_url" id="thumb_url" placeholder="Auto-fetched on save; paste image URL if missing"
                            value="<?php echo $editRow && !empty($editRow['thumb_url']) ? htmlspecialchars($editRow['thumb_url'], ENT_QUOTES, 'UTF-8') : ''; ?>">
                        <p class="help-block">Facebook/TikTok thumbnails are fetched automatically. If the preview stays blank, paste a direct image link here.</p>
                    </div>
                    <div class="form-group">
                        <label>Sort order (higher = first)</label>
                        <input type="number" class="form-control" name="sort_order" value="<?php echo $editRow ? (int) $editRow['sort_order'] : 0; ?>">
                    </div>
                    <div class="checkbox">
                        <label><input type="checkbox" name="is_active" value="1" <?php echo (!$editRow || !empty($editRow['is_active'])) ? 'checked' : ''; ?>> Active (show on site)</label>
                    </div>
                    <button type="submit" class="btn btn-primary"><?php echo $editRow ? 'Update' : 'Add short'; ?></button>
                    <?php if ($editRow): ?>
                    <a href="?page=shorts-list" class="btn btn-default">Cancel</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <div class="table-responsive margin-top">
            <table class="table table-bordered table-hover">
                <thead>
                    <tr class="active">
                        <th>#</th>
                        <th>Thumb</th>
                        <th>Platform</th>
                        <th>Video</th>
                        <th>Title</th>
                        <th>Order</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($shorts)): ?>
                    <tr><td colspan="8">No shorts yet. Add one above.</td></tr>
                    <?php else: ?>
                    <?php foreach ($shorts as $k => $s):
                        $plat = isset($s['platform']) ? strtolower($s['platform']) : 'youtube';
                        $ref = $s['youtube_id'];
                        $stored = isset($s['thumb_url']) ? $s['thumb_url'] : '';
                        $thumb = $obj->resolveShortThumbUrl($plat, $ref, $stored);
                        $platLabel = $obj->getShortPlatformLabel($plat);
                    ?>
                    <tr>
                        <td><?php echo (int) ($k + 1); ?></td>
                        <td>
                            <?php if ($thumb !== ''): ?>
                            <img src="<?php echo htmlspecialchars($thumb, ENT_QUOTES, 'UTF-8'); ?>" alt="" width="54" height="96" style="object-fit:cover;border-radius:4px;">
                            <?php else: ?>
                            <span class="label label-default" style="display:inline-block;min-width:54px;padding:36px 8px;text-align:center;"><?php echo htmlspecialchars($platLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php endif; ?>
                        </td>
                        <td><span class="label label-info"><?php echo htmlspecialchars($platLabel, ENT_QUOTES, 'UTF-8'); ?></span></td>
                        <td style="max-width:200px;word-break:break-all;"><code><?php echo htmlspecialchars($ref, ENT_QUOTES, 'UTF-8'); ?></code></td>
                        <td><?php echo htmlspecialchars($s['title'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo (int) $s['sort_order']; ?></td>
                        <td><?php echo !empty($s['is_active']) ? '<span class="label label-success">Active</span>' : '<span class="label label-default">Hidden</span>'; ?></td>
                        <td>
                            <a href="?page=shorts-list&amp;id=<?php echo (int) $s['id']; ?>" class="btn btn-xs btn-primary">Edit</a>
                            <a href="?fol=actpages&amp;page=act_shorts&amp;delete=<?php echo (int) $s['id']; ?>" class="btn btn-xs btn-danger" onclick="return confirm('Delete this short?');">Delete</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</article>
