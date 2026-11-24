<?php
if ($previlage != 'All' && !in_array(1, $arr_prev)) {
    $obj->redirect('?page=404');
}
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';
$cat_filter = isset($_GET['cat_id']) ? (int) $_GET['cat_id'] : 0;

$whereParts = array();
if ($search !== '') {
    $whereParts[] = " name LIKE " . $obj->db->quote('%' . $search . '%');
}
if ($status_filter !== '') {
    $whereParts[] = " status = " . ($status_filter === '1' ? 1 : 0);
}
if ($cat_filter > 0) {
    $whereParts[] = " category_id = " . (int) $cat_filter;
}
$whereClause = empty($whereParts) ? '' : ' WHERE ' . implode(' AND ', $whereParts);

$perPage = 20;
$page = max(1, (int) isset($_GET['p']) ? $_GET['p'] : 1);
$offset = ($page - 1) * $perPage;

$countSql = "SELECT COUNT(*) FROM " . E_PAPER . $whereClause;
$sql = "SELECT * FROM " . E_PAPER . $whereClause . " ORDER BY created_at DESC LIMIT " . $offset . ", " . $perPage;

$total = (int) $obj->db->query($countSql)->fetchColumn();
$list = $obj->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
$totalPages = $total ? (int) ceil($total / $perPage) : 1;

$epaper_cats = $obj->getEpaperCategories(false);
$base_url = SITE_URL . (defined('UPLOADS_EPAPER') ? UPLOADS_EPAPER : 'uploads/epaper/');
?>
<article class="module">
    <header>
        <h2>Dashboard / E-Paper List</h2>
        <a href="?fol=form&amp;page=add-epaper" class="btn btn-primary btn-sm"><i class="fa fa-plus"></i> Add E-Paper</a>
    </header>
    <section>
        <div class="well well-sm" style="background:#f5f5f5; margin-bottom:16px;">
            <h4 style="margin-top:0;">Filters</h4>
            <form method="get" action="" class="form-inline">
                <input type="hidden" name="page" value="epaper-list">
                <div class="form-group">
                    <label for="search">Search name</label>
                    <input type="text" name="search" id="search" class="form-control" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Search name">
                </div>
                <div class="form-group">
                    <label for="cat_id">Category</label>
                    <select name="cat_id" id="cat_id" class="form-control">
                        <option value="">All Categories</option>
                        <?php foreach ($epaper_cats as $c): ?>
                        <option value="<?php echo (int) $c['id']; ?>" <?php echo $cat_filter == $c['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="status">Select Status</label>
                    <select name="status" id="status" class="form-control">
                        <option value="">All</option>
                        <option value="1" <?php echo $status_filter === '1' ? 'selected' : ''; ?>>Published</option>
                        <option value="0" <?php echo $status_filter === '0' ? 'selected' : ''; ?>>Draft</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Search</button>
                <a href="?page=epaper-list" class="btn btn-default">Reset</a>
            </form>
        </div>

        <div class="table-responsive">
            <p class="text-muted">Showing <?php echo $total ? $offset + 1 : 0; ?>-<?php echo min($offset + $perPage, $total); ?> of <?php echo $total; ?></p>
            <table class="table table-bordered table-hover">
                <thead>
                    <tr class="active">
                        <th>ID</th>
                        <th>IMAGE</th>
                        <th>NAME</th>
                        <th>CATEGORY</th>
                        <th>PDF</th>
                        <th>SHARE COUNTS</th>
                        <th>STATUS</th>
                        <th>ACTION</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($list)): ?>
                    <tr><td colspan="8" class="text-center">No E-Papers found.</td></tr>
                    <?php else:
                        foreach ($list as $row):
                            $cat_name = '';
                            if (!empty($row['category_id'])) {
                                $cr = $obj->getDataByField(E_PAPER_CAT, 'id', $row['category_id']);
                                $cat_name = $cr ? $cr['name'] : '';
                            }
                            $img_src = !empty($row['image']) ? $base_url . $row['image'] : (defined('IMAGE_URL') ? IMAGE_URL : (SITE_URL . 'assets/images/')) . 'no-image.png';
                            $pdf_url = !empty($row['pdf_path']) ? $base_url . $row['pdf_path'] : '';
                    ?>
                    <tr>
                        <td><?php echo (int) $row['id']; ?></td>
                        <td><img src="<?php echo htmlspecialchars($img_src, ENT_QUOTES, 'UTF-8'); ?>" alt="" style="max-width:60px; max-height:50px; object-fit:cover;"></td>
                        <td><?php echo htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($cat_name, ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <?php if ($pdf_url): ?>
                            <a href="<?php echo htmlspecialchars($pdf_url, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="btn btn-xs btn-default" title="View"><i class="fa fa-eye"></i></a>
                            <a href="<?php echo htmlspecialchars($pdf_url, ENT_QUOTES, 'UTF-8'); ?>" download class="btn btn-xs btn-default" title="Download"><i class="fa fa-download"></i></a>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                        <td><?php echo (int) $row['share_count']; ?></td>
                        <td><?php echo (int) $row['status'] === 1 ? 'Published' : 'Draft'; ?></td>
                        <td>
                            <a href="?fol=form&amp;page=add-epaper&amp;id=<?php echo (int) $row['id']; ?>" class="btn btn-primary btn-xs"><i class="fa fa-edit"></i> Edit</a>
                            <a href="?fol=actpages&amp;page=act_epaper&amp;delete=<?php echo (int) $row['id']; ?>" class="btn btn-danger btn-xs" onclick="return confirm('Delete this E-Paper?');"><i class="fa fa-trash"></i> Delete</a>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($totalPages > 1): ?>
        <nav><ul class="pagination">
            <?php for ($i = 1; $i <= $totalPages; $i++): $q = $_GET; $q['page'] = 'epaper-list'; $q['p'] = $i; ?>
            <li class="<?php echo $i == $page ? 'active' : ''; ?>"><a href="?<?php echo http_build_query($q); ?>"><?php echo $i; ?></a></li>
            <?php endfor; ?>
        </ul></nav>
        <?php endif; ?>
    </section>
</article>
