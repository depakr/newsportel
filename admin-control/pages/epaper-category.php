<?php
if ($previlage != 'All' && !in_array(1, $arr_prev)) {
    $obj->redirect('?page=404');
}
$getData = $obj->select(E_PAPER_CAT, "*", null, array('sort_order' => 'ASC', 'id' => 'ASC'));
$count_result = $getData ? $getData->rowCount() : 0;
?>
<article class="module">
    <header>
        <h2>E-Paper Categories</h2>
        <a href="?fol=form&amp;page=add-epaper-category" class="btn btn-primary btn-sm"><i class="fa fa-plus"></i> Add Category</a>
    </header>
    <section>
        <?php if ($getData && $getData->rowCount() > 0): ?>
        <div class="table-responsive">
            <table class="table table-hover table-bordered">
                <thead>
                    <tr class="active">
                        <th>S.n</th>
                        <th>Name</th>
                        <th>Slug</th>
                        <th>Show in nav</th>
                        <th>Status</th>
                        <th>E-Papers</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $sn = 1; while ($row = $getData->fetch(PDO::FETCH_ASSOC)):
                        $epCount = $obj->db->query("SELECT COUNT(*) FROM " . E_PAPER . " WHERE category_id = " . (int) $row['id'])->fetchColumn();
                    ?>
                    <tr>
                        <td><?php echo $sn++; ?></td>
                        <td><?php echo htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($row['slug'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo (int) $row['show_in_nav'] ? 'Yes' : 'No'; ?></td>
                        <td><?php echo (int) $row['status'] ? 'Active' : 'Inactive'; ?></td>
                        <td><?php echo (int) $epCount; ?></td>
                        <td>
                            <a href="?fol=form&amp;page=add-epaper-category&amp;id=<?php echo (int) $row['id']; ?>" class="btn btn-primary btn-xs"><i class="fa fa-edit"></i> Edit</a>
                            <a href="?fol=actpages&amp;page=act_epaper_category&amp;delete=<?php echo (int) $row['id']; ?>" class="btn btn-danger btn-xs" onclick="return confirm('Delete this category?');"><i class="fa fa-trash"></i> Delete</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <p>No categories. <a href="?fol=form&amp;page=add-epaper-category">Add one</a>.</p>
        <?php endif; ?>
    </section>
</article>
