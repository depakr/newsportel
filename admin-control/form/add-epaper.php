<?php
if ($previlage != 'All' && !in_array(1, $arr_prev)) {
    $obj->redirect('?page=404');
}
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$row = null;
if ($id > 0) {
    $row = $obj->getEpaperById($id);
    if (!$row) $obj->redirect('?page=epaper-list');
}
$action = $id > 0 ? 'edit' : 'add';
$epaper_cats = $obj->getEpaperCategories(false);
$base_url = SITE_URL . (defined('UPLOADS_EPAPER') ? UPLOADS_EPAPER : 'uploads/epaper/');
?>
<article class="module">
    <header>
        <h2><?php echo $action === 'edit' ? 'Edit' : 'Add'; ?> E-Paper</h2>
    </header>
    <section>
        <form method="post" action="?fol=actpages&amp;page=act_epaper" enctype="multipart/form-data">
            <input type="hidden" name="action" value="<?php echo $action; ?>">
            <input type="hidden" name="id" value="<?php echo (int) $id; ?>">
            <div class="form-group">
                <label for="category_id">Category</label>
                <select name="category_id" id="category_id" class="form-control" required>
                    <option value="">-- Select Category --</option>
                    <?php foreach ($epaper_cats as $c): ?>
                    <option value="<?php echo (int) $c['id']; ?>" <?php echo ($row && $row['category_id'] == $c['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8'); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="name">Name</label>
                <input type="text" name="name" id="name" class="form-control" value="<?php echo $row ? htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8') : ''; ?>" required>
            </div>
            <div class="form-group">
                <label for="image">Image (cover/thumbnail)</label>
                <?php if ($row && !empty($row['image'])): ?>
                <div class="margin-bottom"><img src="<?php echo htmlspecialchars($base_url . $row['image'], ENT_QUOTES, 'UTF-8'); ?>" alt="" style="max-width:120px; max-height:90px; object-fit:cover;"></div>
                <?php endif; ?>
                <input type="file" name="image" id="image" class="form-control" accept="image/*">
                <p class="help-block">Leave empty to keep current image.</p>
            </div>
            <div class="form-group">
                <label for="pdf_file">PDF file</label>
                <?php if ($row && !empty($row['pdf_path'])): ?>
                <p class="text-muted">Current: <?php echo htmlspecialchars($row['pdf_path'], ENT_QUOTES, 'UTF-8'); ?></p>
                <?php endif; ?>
                <input type="file" name="pdf_file" id="pdf_file" class="form-control" accept=".pdf,application/pdf">
                <p class="help-block">Leave empty to keep current PDF.</p>
            </div>
            <div class="form-group">
                <label for="status">Status</label>
                <select name="status" id="status" class="form-control">
                    <option value="1" <?php echo ($row && $row['status'] == 1) ? 'selected' : ''; ?>>Published</option>
                    <option value="0" <?php echo ($row && $row['status'] == 0) ? 'selected' : ''; ?>>Draft</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary"><?php echo $action === 'edit' ? 'Update' : 'Add'; ?> E-Paper</button>
            <a href="?page=epaper-list" class="btn btn-default">Cancel</a>
        </form>
    </section>
</article>
