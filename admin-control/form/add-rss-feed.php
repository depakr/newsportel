<?php
if ($previlage != 'All' && !in_array(1, $arr_prev)) {
    $obj->redirect('?page=404');
}
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$row = null;
if ($id > 0) {
    $row = $obj->getRssFeedById($id);
    if (!$row) $obj->redirect('?page=rss-feeds');
}
$action = $id > 0 ? 'edit' : 'add';
?>
<article class="module">
    <header>
        <h2><?php echo $action === 'edit' ? 'Edit' : 'Add'; ?> Rss Feed</h2>
    </header>
    <section>
        <form method="post" action="?fol=actpages&amp;page=act_rss_feed">
            <input type="hidden" name="action" value="<?php echo $action; ?>">
            <input type="hidden" name="id" value="<?php echo (int) $id; ?>">
            <div class="form-group">
                <label for="title">Title</label>
                <input type="text" name="title" id="title" class="form-control" value="<?php echo $row ? htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8') : ''; ?>" required>
            </div>
            <div class="form-group">
                <label for="feed_url">Feed URL</label>
                <input type="url" name="feed_url" id="feed_url" class="form-control" value="<?php echo $row ? htmlspecialchars($row['feed_url'], ENT_QUOTES, 'UTF-8') : ''; ?>" placeholder="https://example.com/feed.xml" required>
            </div>
            <div class="form-group">
                <label for="site_url">Site URL (optional)</label>
                <input type="url" name="site_url" id="site_url" class="form-control" value="<?php echo $row ? htmlspecialchars($row['site_url'], ENT_QUOTES, 'UTF-8') : ''; ?>" placeholder="https://example.com">
            </div>
            <div class="form-group">
                <label for="sort_order">Sort order</label>
                <input type="number" name="sort_order" id="sort_order" class="form-control" value="<?php echo $row ? (int) $row['sort_order'] : 0; ?>">
            </div>
            <div class="form-group">
                <label for="status">Status</label>
                <select name="status" id="status" class="form-control">
                    <option value="1" <?php echo ($row && $row['status'] == 1) ? 'selected' : ''; ?>>Active</option>
                    <option value="0" <?php echo ($row && $row['status'] == 0) ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary"><?php echo $action === 'edit' ? 'Update' : 'Add'; ?> Rss Feed</button>
            <a href="?page=rss-feeds" class="btn btn-default">Cancel</a>
        </form>
    </section>
</article>
