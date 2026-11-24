<?php
if ($previlage != 'All' && !in_array(1, $arr_prev)) {
    $obj->redirect('?page=404');
}
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';

$whereParts = array();
if ($search !== '') {
    $whereParts[] = " title LIKE " . $obj->db->quote('%' . $search . '%');
}
if ($status_filter !== '') {
    $whereParts[] = " status = " . ($status_filter === '1' ? 1 : 0);
}
$whereClause = empty($whereParts) ? '' : ' WHERE ' . implode(' AND ', $whereParts);

$perPage = 20;
$page = max(1, (int) (isset($_GET['p']) ? $_GET['p'] : 1));
$offset = ($page - 1) * $perPage;

$countSql = "SELECT COUNT(*) FROM " . RSS_FEEDS . $whereClause;
$sql = "SELECT * FROM " . RSS_FEEDS . $whereClause . " ORDER BY sort_order ASC, id ASC LIMIT " . $offset . ", " . $perPage;

$total = (int) $obj->db->query($countSql)->fetchColumn();
$list = $obj->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
$totalPages = $total ? (int) ceil($total / $perPage) : 1;
?>
<article class="module">
    <header>
        <h2>Dashboard / Rss Feeds</h2>
        <a href="?fol=form&amp;page=add-rss-feed" class="btn btn-primary btn-sm"><i class="fa fa-plus"></i> Add Rss Feed</a>
    </header>
    <section>
        <?php
        $rss_auto = $obj->getSiteSetting('rss_auto_fetch_enabled', '0');
        $rss_interval = (int) $obj->getSiteSetting('rss_fetch_interval_minutes', '30');
        if ($rss_auto === '1'): ?>
        <p class="alert alert-info" style="margin-bottom:16px;"><i class="fa fa-clock-o"></i> <strong>Auto-fetch is on.</strong> Active feeds are fetched every <strong><?php echo $rss_interval; ?> minutes</strong> via cron. Configure in <a href="?page=site-setup#rss">Site Setup → RSS auto-fetch</a>.</p>
        <?php else: ?>
        <p class="alert alert-warning" style="margin-bottom:16px;"><i class="fa fa-info-circle"></i> To fetch feeds automatically without clicking "Fetch", enable <strong>RSS auto-fetch</strong> in <a href="?page=site-setup">Site Setup</a> and set a cron job to call the given URL at your chosen interval.</p>
        <?php endif; ?>
        <div class="well well-sm" style="background:#f5f5f5; margin-bottom:16px;">
            <h4 style="margin-top:0;">Filters</h4>
            <form method="get" action="" class="form-inline">
                <input type="hidden" name="page" value="rss-feeds">
                <div class="form-group">
                    <label for="search">Search title</label>
                    <input type="text" name="search" id="search" class="form-control" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Search title">
                </div>
                <div class="form-group">
                    <label for="status">Status</label>
                    <select name="status" id="status" class="form-control">
                        <option value="">All</option>
                        <option value="1" <?php echo $status_filter === '1' ? 'selected' : ''; ?>>Active</option>
                        <option value="0" <?php echo $status_filter === '0' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Search</button>
                <a href="?page=rss-feeds" class="btn btn-default">Reset</a>
            </form>
        </div>

        <div class="table-responsive">
            <p class="text-muted">Showing <?php echo $total ? $offset + 1 : 0; ?>-<?php echo min($offset + $perPage, $total); ?> of <?php echo $total; ?></p>
            <table class="table table-bordered table-hover">
                <thead>
                    <tr class="active">
                        <th>ID</th>
                        <th>Title</th>
                        <th>Feed URL</th>
                        <th>Last fetched</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($list)): ?>
                    <tr><td colspan="6" class="text-center">No Rss Feeds found.</td></tr>
                    <?php else:
                        foreach ($list as $row):
                    ?>
                    <tr>
                        <td><?php echo (int) $row['id']; ?></td>
                        <td><?php echo htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><a href="<?php echo htmlspecialchars($row['feed_url'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener"><?php echo htmlspecialchars(strlen($row['feed_url']) > 50 ? substr($row['feed_url'], 0, 50) . '…' : $row['feed_url'], ENT_QUOTES, 'UTF-8'); ?></a></td>
                        <td><?php echo $row['last_fetched_at'] ? htmlspecialchars($row['last_fetched_at'], ENT_QUOTES, 'UTF-8') : '—'; ?></td>
                        <td><?php echo (int) $row['status'] === 1 ? 'Active' : 'Inactive'; ?></td>
                        <td>
                            <a href="?fol=form&amp;page=add-rss-feed&amp;id=<?php echo (int) $row['id']; ?>" class="btn btn-primary btn-xs"><i class="fa fa-edit"></i> Edit</a>
                            <a href="?fol=actpages&amp;page=act_rss_fetch&amp;feed_id=<?php echo (int) $row['id']; ?>" class="btn btn-info btn-xs" title="Fetch items now"><i class="fa fa-download"></i> Fetch</a>
                            <a href="?fol=actpages&amp;page=act_rss_feed&amp;delete=<?php echo (int) $row['id']; ?>" class="btn btn-danger btn-xs" onclick="return confirm('Delete this feed and all its items?');"><i class="fa fa-trash"></i> Delete</a>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($totalPages > 1): ?>
        <nav><ul class="pagination">
            <?php for ($i = 1; $i <= $totalPages; $i++): $q = $_GET; $q['page'] = 'rss-feeds'; $q['p'] = $i; ?>
            <li class="<?php echo $i == $page ? 'active' : ''; ?>"><a href="?<?php echo http_build_query($q); ?>"><?php echo $i; ?></a></li>
            <?php endfor; ?>
        </ul></nav>
        <?php endif; ?>
    </section>
</article>
