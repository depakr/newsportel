<?php
if ($previlage != 'All' && !in_array(1, $arr_prev)) {
    $obj->redirect('?page=404');
}
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$row = null;
if ($id > 0) {
    $row = $obj->getDataByField(E_PAPER_CAT, 'id', $id);
    if (!$row) $obj->redirect('?page=epaper-category');
}
$action = $id > 0 ? 'edit' : 'add';
?>
<article class="module">
    <header>
        <h2><?php echo $action === 'edit' ? 'Edit' : 'Add'; ?> E-Paper Category</h2>
    </header>
    <section>
        <form method="post" action="?fol=actpages&amp;page=act_epaper_category">
            <input type="hidden" name="action" value="<?php echo $action; ?>">
            <input type="hidden" name="id" value="<?php echo (int) $id; ?>">
            <div class="form-group">
                <label for="name">Name</label>
                <input type="text" name="name" id="name" class="form-control" value="<?php echo $row ? htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8') : ''; ?>" required>
            </div>
            <div class="form-group">
                <label for="slug">Slug (URL-friendly)</label>
                <input type="text" name="slug" id="slug" class="form-control" value="<?php echo $row ? htmlspecialchars($row['slug'], ENT_QUOTES, 'UTF-8') : ''; ?>" placeholder="e.g. daily">
            </div>
            <div class="form-group">
                <label for="sort_order">Sort order</label>
                <input type="number" name="sort_order" id="sort_order" class="form-control" value="<?php echo $row ? (int) $row['sort_order'] : 0; ?>">
            </div>
            <div class="form-group">
                <label class="checkbox-inline">
                    <input type="checkbox" name="show_in_nav" value="1" <?php echo (!$row || $row['show_in_nav']) ? 'checked' : ''; ?>> Show in front navigation
                </label>
            </div>
            <div class="form-group">
                <label for="status">Status</label>
                <select name="status" id="status" class="form-control">
                    <option value="1" <?php echo (!$row || $row['status'] == 1) ? 'selected' : ''; ?>>Active</option>
                    <option value="0" <?php echo ($row && $row['status'] == 0) ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Save</button>
            <a href="?page=epaper-category" class="btn btn-default">Cancel</a>
        </form>
    </section>
</article>
