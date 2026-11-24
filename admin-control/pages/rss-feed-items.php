<?php
if ($previlage != 'All' && !in_array(1, $arr_prev)) {
    $obj->redirect('?page=404');
}
$feed_filter = isset($_GET['feed_id']) ? (int) $_GET['feed_id'] : 0;
$perPage = 25;
$page = max(1, (int) (isset($_GET['p']) ? $_GET['p'] : 1));
$offset = ($page - 1) * $perPage;

$list = array();
$total = 0;
$totalPages = 1;
$rss_feeds = array();
$rss_error = '';

try {
    $whereClause = $feed_filter > 0 ? ' WHERE i.feed_id = ' . $feed_filter : '';
    $countSql = "SELECT COUNT(*) FROM " . RSS_FEED_ITEMS . " i" . $whereClause;
    $sql = "SELECT i.*, f.title AS feed_title FROM " . RSS_FEED_ITEMS . " i LEFT JOIN " . RSS_FEEDS . " f ON f.id = i.feed_id" . $whereClause . " ORDER BY i.pub_date DESC, i.created_at DESC LIMIT " . (int) $offset . ", " . (int) $perPage;

    $total = (int) $obj->db->query($countSql)->fetchColumn();
    $list = $obj->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    $totalPages = $total ? (int) ceil($total / $perPage) : 1;
    $rss_feeds = $obj->getRssFeeds(false);
} catch (Exception $e) {
    $rss_error = $e->getMessage();
    if (strpos($rss_error, 'exist') !== false || strpos($rss_error, '1146') !== false) {
        $rss_error = 'RSS tables are missing. Run the SQL in <strong>database/rss_tables.sql</strong> in phpMyAdmin (or your MySQL client) to create them.';
    }
}
?>
<article class="module">
    <header>
        <h2>Dashboard / Rss Feed Items</h2>
        <a href="?fol=actpages&amp;page=act_rss_fetch" class="btn btn-info btn-sm"><i class="fa fa-download"></i> Fetch all active feeds</a>
    </header>
    <section>
        <?php if ($rss_error !== ''): ?>
        <div class="alert alert-warning">
            <strong>Setup required:</strong> <?php echo htmlspecialchars($rss_error, ENT_QUOTES, 'UTF-8'); ?>
            <p class="margin-top">Then add feeds in <a href="?page=rss-feeds">Rss Feeds</a> and use <strong>Fetch all active feeds</strong> to load items.</p>
        </div>
        <?php else: ?>
        <div class="well well-sm" style="background:#f5f5f5; margin-bottom:16px;">
            <form method="get" action="" class="form-inline">
                <input type="hidden" name="page" value="rss-feed-items">
                <div class="form-group">
                    <label for="feed_id">Feed</label>
                    <select name="feed_id" id="feed_id" class="form-control">
                        <option value="">All feeds</option>
                        <?php foreach ($rss_feeds as $f): ?>
                        <option value="<?php echo (int) $f['id']; ?>" <?php echo $feed_filter == $f['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($f['title'], ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Filter</button>
            </form>
        </div>
        <div class="table-responsive">
            <p class="text-muted">Showing <?php echo $total ? $offset + 1 : 0; ?>-<?php echo min($offset + $perPage, $total); ?> of <?php echo $total; ?></p>
            <table class="table table-bordered table-hover">
                <thead>
                    <tr class="active"><th>ID</th><th>Title</th><th>Feed</th><th>Link</th><th>Pub date</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($list) && $rss_error === ''): ?>
                    <tr><td colspan="5" class="text-center">No items yet. Add feeds in <a href="?page=rss-feeds">Rss Feeds</a>, then click <strong>Fetch all active feeds</strong> above to load items.</td></tr>
                    <?php else: foreach ($list as $row):
                        $tit = mb_strlen($row['title']) > 80 ? mb_substr($row['title'], 0, 80) . '...' : $row['title'];
                    ?>
                    <tr>
                        <td><?php echo (int) $row['id']; ?></td>
                        <td><?php echo htmlspecialchars($tit, ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($row['feed_title'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><a href="<?php echo htmlspecialchars($row['link'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">Open</a></td>
                        <td><?php echo $row['pub_date'] ? htmlspecialchars($row['pub_date'], ENT_QUOTES, 'UTF-8') : '-'; ?></td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($totalPages > 1): ?>
        <nav><ul class="pagination">
            <?php for ($i = 1; $i <= $totalPages; $i++): $q = $_GET; $q['page'] = 'rss-feed-items'; $q['p'] = $i; if ($feed_filter) $q['feed_id'] = $feed_filter; ?>
            <li class="<?php echo $i == $page ? 'active' : ''; ?>"><a href="?<?php echo http_build_query($q); ?>"><?php echo $i; ?></a></li>
            <?php endfor; ?>
        </ul></nav>
        <?php endif; ?>
        <?php endif; /* end no-error block */ ?>
    </section>
</article>
