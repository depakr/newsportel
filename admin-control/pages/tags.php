<?php
/**
 * Tags: predefined tags for news. Admin can add/delete. Used in Add/Edit News and for tag suggestions.
 */
if ($previlage != 'All' && !(isset($arr_prev) && in_array(1, $arr_prev))) {
    $obj->redirect('?page=404');
    exit;
}
$tags = $obj->getNewsTags();
?>
<article class="module">
    <header>
        <h2><i class="fa fa-tags"></i> Tags</h2>
        <p class="help-block" style="margin:0.5em 0 0 0;">Predefined tags can be used when adding news. In Add News you can type tags or use <strong>Suggest tags</strong> to analyze content.</p>
    </header>
    <section>
        <form method="post" action="index.php?fol=actpages&amp;page=act_tags" class="form-inline" style="margin-bottom:1em;">
            <div class="form-group">
                <label for="tag_name" class="sr-only">New tag</label>
                <input type="text" name="tag_name" id="tag_name" class="form-control" placeholder="Type tag name and Add" required maxlength="100" style="min-width:200px;">
            </div>
            <button type="submit" name="add_tag" class="btn btn-primary"><i class="fa fa-plus"></i> Add tag</button>
        </form>
        <div class="table-responsive">
            <table class="table table-hover table-bordered">
                <thead>
                    <tr class="active">
                        <th>S.n</th>
                        <th>Tag name</th>
                        <th>Slug</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sn = 1;
                    foreach ($tags as $t):
                    ?>
                    <tr>
                        <td><?php echo $sn++; ?></td>
                        <td><?php echo htmlspecialchars($t['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><code><?php echo htmlspecialchars($t['slug'], ENT_QUOTES, 'UTF-8'); ?></code></td>
                        <td>
                            <form method="post" action="index.php?fol=actpages&amp;page=act_tags" style="display:inline;" onsubmit="return confirm('Delete this tag?');">
                                <input type="hidden" name="delete_tag_id" value="<?php echo (int) $t['id']; ?>">
                                <button type="submit" class="btn btn-danger btn-xs"><i class="fa fa-trash"></i> Delete</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($tags)): ?>
                    <tr><td colspan="4">No tags yet. Add a tag above to create predefined tags for news.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</article>
