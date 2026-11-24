<?php
if (!($previlage == 'All' || !empty($arr_prev))) {
    $obj->redirect('?page=404');
}

$isAllAccess = ($previlage == 'All');
$authUserId = (int) (isset($_SESSION['authid']) ? $_SESSION['authid'] : 0);
$maintenanceOn = $obj->getSiteSetting('maintenance_mode', '0') === '1';
$userFilter = $isAllAccess ? '' : (' AND user_id=' . $authUserId);

$stats = array(
    'total_news' => 0,
    'today_news' => 0,
    'week_news' => 0,
    'month_news' => 0,
    'categories' => 0,
    'users' => 0,
    'total_views' => 0,
    'drafts' => 0,
    'scheduled' => 0,
    'shorts' => 0,
    'feedback_pending' => 0,
    'feedback_total' => 0,
    'visitors_unique' => 0,
    'visitors_hits' => 0,
    'visitors_live' => 0,
    'visitors_today' => 0,
    'visitors_week' => 0,
    'avg_views' => 0,
);
$recentNews = array();
$topNews = array();
$chartNewsLabels = array();
$chartNewsCounts = array();
$chartVisitorLabels = array();
$chartVisitorNew = array();
$chartVisitorActive = array();
$chartCatLabels = array();
$chartCatCounts = array();

$fillDays = function ($days) {
    $out = array();
    for ($i = $days - 1; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime('-' . $i . ' days'));
        $out[$d] = 0;
    }
    return $out;
};

try {
    $stats['total_news'] = (int) $obj->db->query("SELECT COUNT(*) c FROM " . NEWS . " WHERE scheduled=0 AND n01draft=0" . $userFilter)->fetch(PDO::FETCH_ASSOC)['c'];
    $stats['today_news'] = (int) $obj->db->query("SELECT COUNT(*) c FROM " . NEWS . " WHERE DATE(mytime)=CURDATE() AND scheduled=0 AND n01draft=0" . $userFilter)->fetch(PDO::FETCH_ASSOC)['c'];
    $stats['week_news'] = (int) $obj->db->query("SELECT COUNT(*) c FROM " . NEWS . " WHERE mytime >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND scheduled=0 AND n01draft=0" . $userFilter)->fetch(PDO::FETCH_ASSOC)['c'];
    $stats['month_news'] = (int) $obj->db->query("SELECT COUNT(*) c FROM " . NEWS . " WHERE mytime >= DATE_SUB(NOW(), INTERVAL 30 DAY) AND scheduled=0 AND n01draft=0" . $userFilter)->fetch(PDO::FETCH_ASSOC)['c'];
    $stats['categories'] = (int) $obj->db->query("SELECT COUNT(*) c FROM " . NEWS_CAT)->fetch(PDO::FETCH_ASSOC)['c'];
    $stats['users'] = $isAllAccess
        ? (int) $obj->db->query("SELECT COUNT(*) c FROM u01user WHERE uin NOT IN (1,2)")->fetch(PDO::FETCH_ASSOC)['c']
        : 1;
    $stats['total_views'] = (int) $obj->db->query("SELECT COALESCE(SUM(view),0) c FROM " . NEWS . " WHERE scheduled=0 AND n01draft=0" . $userFilter)->fetch(PDO::FETCH_ASSOC)['c'];
    $stats['drafts'] = (int) $obj->db->query("SELECT COUNT(*) c FROM " . NEWS . " WHERE n01draft=1" . $userFilter)->fetch(PDO::FETCH_ASSOC)['c'];
    $stats['scheduled'] = (int) $obj->db->query("SELECT COUNT(*) c FROM " . NEWS . " WHERE scheduled=1" . $userFilter)->fetch(PDO::FETCH_ASSOC)['c'];
    $stats['avg_views'] = $stats['total_news'] > 0 ? (int) round($stats['total_views'] / $stats['total_news']) : 0;

    try {
        $stats['shorts'] = (int) $obj->db->query("SELECT COUNT(*) c FROM " . SHORTS)->fetch(PDO::FETCH_ASSOC)['c'];
    } catch (Exception $e) {
        $stats['shorts'] = 0;
    }
    try {
        $stats['feedback_pending'] = (int) $obj->db->query("SELECT COUNT(*) c FROM news_feedback WHERE status=0")->fetch(PDO::FETCH_ASSOC)['c'];
        $stats['feedback_total'] = (int) $obj->db->query("SELECT COUNT(*) c FROM news_feedback")->fetch(PDO::FETCH_ASSOC)['c'];
    } catch (Exception $e) {
        $stats['feedback_pending'] = 0;
        $stats['feedback_total'] = 0;
    }

    if ($isAllAccess) {
        $vStats = $obj->getSiteVisitorStats();
        $stats['visitors_unique'] = (int) $vStats['unique'];
        $stats['visitors_hits'] = (int) $vStats['hits'];
        $stats['visitors_live'] = (int) $vStats['live'];
        try {
            $stats['visitors_today'] = (int) $obj->db->query("SELECT COUNT(*) c FROM " . SITE_VISITORS . " WHERE DATE(last_seen)=CURDATE()")->fetch(PDO::FETCH_ASSOC)['c'];
            $stats['visitors_week'] = (int) $obj->db->query("SELECT COUNT(*) c FROM " . SITE_VISITORS . " WHERE last_seen >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetch(PDO::FETCH_ASSOC)['c'];
        } catch (Exception $e) {
        }
    }

    $rq = $obj->db->query("SELECT uin, n01title, posted_on, mytime, view FROM " . NEWS . " WHERE scheduled=0 AND n01draft=0" . $userFilter . " ORDER BY mytime DESC LIMIT 8");
    if ($rq) {
        $recentNews = $rq->fetchAll(PDO::FETCH_ASSOC);
    }
    $tq = $obj->db->query("SELECT uin, n01title, posted_on, view FROM " . NEWS . " WHERE scheduled=0 AND n01draft=0" . $userFilter . " ORDER BY view DESC, mytime DESC LIMIT 8");
    if ($tq) {
        $topNews = $tq->fetchAll(PDO::FETCH_ASSOC);
    }

    $newsByDay = $fillDays(14);
    $nq = $obj->db->query("SELECT DATE(mytime) d, COUNT(*) c FROM " . NEWS . " WHERE mytime >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) AND scheduled=0 AND n01draft=0" . $userFilter . " GROUP BY DATE(mytime)");
    if ($nq) {
        foreach ($nq->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if (isset($newsByDay[$row['d']])) {
                $newsByDay[$row['d']] = (int) $row['c'];
            }
        }
    }
    foreach ($newsByDay as $d => $c) {
        $chartNewsLabels[] = date('M j', strtotime($d));
        $chartNewsCounts[] = $c;
    }

    if ($isAllAccess) {
        $newByDay = $fillDays(14);
        $activeByDay = $fillDays(14);
        try {
            $vq = $obj->db->query("SELECT DATE(first_seen) d, COUNT(*) c FROM " . SITE_VISITORS . " WHERE first_seen >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) GROUP BY DATE(first_seen)");
            if ($vq) {
                foreach ($vq->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    if (isset($newByDay[$row['d']])) {
                        $newByDay[$row['d']] = (int) $row['c'];
                    }
                }
            }
            $aq = $obj->db->query("SELECT DATE(last_seen) d, COUNT(*) c FROM " . SITE_VISITORS . " WHERE last_seen >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) GROUP BY DATE(last_seen)");
            if ($aq) {
                foreach ($aq->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    if (isset($activeByDay[$row['d']])) {
                        $activeByDay[$row['d']] = (int) $row['c'];
                    }
                }
            }
        } catch (Exception $e) {
        }
        foreach ($newByDay as $d => $c) {
            $chartVisitorLabels[] = date('M j', strtotime($d));
            $chartVisitorNew[] = $c;
            $chartVisitorActive[] = isset($activeByDay[$d]) ? $activeByDay[$d] : 0;
        }
    }

    $cq = $obj->db->query(
        "SELECT c.cat01category AS label, COUNT(n.uin) AS cnt
         FROM " . NEWS_CAT . " c
         INNER JOIN " . NEWS . " n ON n.n01type = c.cat01id AND n.scheduled=0 AND n.n01draft=0" . ($isAllAccess ? '' : (' AND n.user_id=' . $authUserId)) . "
         GROUP BY c.cat01id
         ORDER BY cnt DESC
         LIMIT 8"
    );
    if ($cq) {
        foreach ($cq->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $chartCatLabels[] = $row['label'];
            $chartCatCounts[] = (int) $row['cnt'];
        }
    }
} catch (Exception $e) {
}

$flowPublished = (int) $stats['total_news'];
$flowViews = (int) $stats['total_views'];
$flowVisitors = $isAllAccess ? (int) $stats['visitors_live'] : 0;
$flowMax = max(1, $flowPublished, min($flowViews, 100000), $flowVisitors, (int) $stats['drafts'], (int) $stats['scheduled']);
?>

<?php if ($maintenanceOn && $isAllAccess): ?>
<div class="dashboard-alert-maint">
    <i class="fa fa-wrench"></i>
    <strong>Maintenance mode is ON</strong> — visitors see the maintenance page.
    <a href="index.php?page=security-settings#sec-maintenance">Change in Website security</a>
</div>
<?php endif; ?>

<?php if ($isAllAccess && function_exists('halchal_license_status_info')):
    $licDash = halchal_license_status_info();
    if ($licDash['status'] === 'verified'): ?>
<div class="dashboard-alert-maint" style="background:#e8f5e9;border-color:#a5d6a7;color:#1b5e20">
    <i class="fa fa-key"></i>
    <strong>Domain license: Verified</strong>
    <?php if ($licDash['domain'] !== ''): ?>
        — <?php echo htmlspecialchars($licDash['domain'], ENT_QUOTES, 'UTF-8'); ?>
    <?php endif; ?>
    <?php if ($licDash['verified_at'] !== ''): ?>
        (<?php echo htmlspecialchars($licDash['verified_at'], ENT_QUOTES, 'UTF-8'); ?>)
    <?php endif; ?>
    <a href="index.php?page=domain-license">View log</a>
</div>
<?php elseif ($licDash['status'] === 'pending'): ?>
<div class="dashboard-alert-maint" style="background:#fff8e1;border-color:#ffe082;color:#6d4c00">
    <i class="fa fa-key"></i>
    <strong>Domain license: Pending</strong> — waiting for developer approval.
    <a href="index.php?page=domain-license">View status</a>
</div>
<?php else: ?>
<div class="dashboard-alert-maint" style="background:#ffebee;border-color:#ef9a9a;color:#b71c1c">
    <i class="fa fa-key"></i>
    <strong>Domain license: Inactive</strong> — site is not licensed for this domain.
    <a href="domain-verify.php">Verify now</a>
</div>
<?php endif; endif; ?>

<?php if ($isAllAccess): ?>
<div class="dashboard-quick-grid">
    <a class="dashboard-quick-link" href="?fol=form&amp;page=add-news"><i class="fa fa-plus-circle"></i> Add news</a>
    <a class="dashboard-quick-link" href="?page=news"><i class="fa fa-newspaper-o"></i> All news</a>
    <a class="dashboard-quick-link" href="?page=site-setup"><i class="fa fa-cog"></i> Site setup</a>
    <a class="dashboard-quick-link" href="?page=homepage-settings"><i class="fa fa-th-large"></i> Homepage</a>
    <a class="dashboard-quick-link" href="?page=security-settings"><i class="fa fa-shield"></i> Security</a>
    <a class="dashboard-quick-link" href="?page=media-library"><i class="fa fa-folder-open-o"></i> Media</a>
    <a class="dashboard-quick-link" href="?page=feedback-list"><i class="fa fa-comments-o"></i> Feedback<?php if ($stats['feedback_pending'] > 0): ?> <span class="dashboard-quick-badge"><?php echo (int) $stats['feedback_pending']; ?></span><?php endif; ?></a>
    <a class="dashboard-quick-link" href="<?php echo htmlspecialchars(SITE_URL, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener"><i class="fa fa-external-link"></i> View site</a>
</div>
<?php endif; ?>

<article class="module dashboard-module">
    <header>
        <h2><i class="fa fa-dashboard"></i> Analytics overview</h2>
        <a href="?fol=form&amp;page=add-news" title=""><i class="fa fa-plus"></i> Add News</a>
    </header>
    <section>
        <div class="dashboard-intro">
            <strong>Site performance at a glance</strong>
            <p>News publishing, visitor traffic, and engagement — charts update from live site data.</p>
        </div>

        <div class="row dashboard-stats-row">
            <div class="col-md-3 col-sm-6">
                <div class="dashboard-stat-card dashboard-stat-green">
                    <span class="dashboard-stat-icon"><i class="fa fa-file-text-o"></i></span>
                    <div class="dashboard-stat-label">Total News</div>
                    <div class="dashboard-stat-value"><?php echo (int) $stats['total_news']; ?></div>
                    <div class="dashboard-stat-sub"><?php echo (int) $stats['month_news']; ?> in last 30 days</div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="dashboard-stat-card dashboard-stat-red">
                    <span class="dashboard-stat-icon"><i class="fa fa-calendar-check-o"></i></span>
                    <div class="dashboard-stat-label">Published today</div>
                    <div class="dashboard-stat-value"><?php echo (int) $stats['today_news']; ?></div>
                    <div class="dashboard-stat-sub"><?php echo (int) $stats['week_news']; ?> this week</div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="dashboard-stat-card dashboard-stat-yellow">
                    <span class="dashboard-stat-icon"><i class="fa fa-eye"></i></span>
                    <div class="dashboard-stat-label">Article views</div>
                    <div class="dashboard-stat-value"><?php echo number_format((int) $stats['total_views']); ?></div>
                    <div class="dashboard-stat-sub">Avg <?php echo number_format((int) $stats['avg_views']); ?> / article</div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <?php if ($isAllAccess): ?>
                <div class="dashboard-stat-card dashboard-stat-blue">
                    <span class="dashboard-stat-icon"><i class="fa fa-users"></i></span>
                    <div class="dashboard-stat-label">Unique visitors</div>
                    <div class="dashboard-stat-value"><?php echo number_format((int) $stats['visitors_unique']); ?></div>
                    <div class="dashboard-stat-sub"><?php echo number_format((int) $stats['visitors_today']); ?> active today</div>
                </div>
                <?php else: ?>
                <div class="dashboard-stat-card dashboard-stat-gray">
                    <span class="dashboard-stat-icon"><i class="fa fa-line-chart"></i></span>
                    <div class="dashboard-stat-label">Last 7 days</div>
                    <div class="dashboard-stat-value"><?php echo (int) $stats['week_news']; ?></div>
                    <div class="dashboard-stat-sub">Your published news</div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($isAllAccess): ?>
        <div class="row dashboard-stats-row dashboard-stats-row--secondary">
            <div class="col-md-3 col-sm-6">
                <div class="dashboard-mini-stat">
                    <span class="dashboard-mini-label">Page hits</span>
                    <span class="dashboard-mini-value"><?php echo number_format((int) $stats['visitors_hits']); ?></span>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="dashboard-mini-stat">
                    <span class="dashboard-mini-label">Active (7 days)</span>
                    <span class="dashboard-mini-value"><?php echo number_format((int) $stats['visitors_week']); ?></span>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="dashboard-mini-stat">
                    <span class="dashboard-mini-label">Shorts</span>
                    <span class="dashboard-mini-value"><?php echo (int) $stats['shorts']; ?></span>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="dashboard-mini-stat<?php echo $stats['feedback_pending'] > 0 ? ' dashboard-mini-stat--alert' : ''; ?>">
                    <span class="dashboard-mini-label">Pending feedback</span>
                    <span class="dashboard-mini-value"><?php echo (int) $stats['feedback_pending']; ?></span>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="dashboard-flow">
            <h4><i class="fa fa-sitemap"></i> Content &amp; traffic flow</h4>
            <p class="dashboard-flow-help">How content moves from draft to published, then into reader views and site visitors.</p>
            <div class="dashboard-flow-track">
                <div class="dashboard-flow-step">
                    <div class="dashboard-flow-num"><?php echo (int) $stats['drafts']; ?></div>
                    <div class="dashboard-flow-label">Drafts</div>
                    <div class="dashboard-flow-bar"><span style="width:<?php echo min(100, round(((int) $stats['drafts'] / $flowMax) * 100)); ?>%"></span></div>
                </div>
                <span class="dashboard-flow-arrow" aria-hidden="true"><i class="fa fa-long-arrow-right"></i></span>
                <div class="dashboard-flow-step">
                    <div class="dashboard-flow-num"><?php echo (int) $stats['scheduled']; ?></div>
                    <div class="dashboard-flow-label">Scheduled</div>
                    <div class="dashboard-flow-bar"><span style="width:<?php echo min(100, round(((int) $stats['scheduled'] / $flowMax) * 100)); ?>%"></span></div>
                </div>
                <span class="dashboard-flow-arrow" aria-hidden="true"><i class="fa fa-long-arrow-right"></i></span>
                <div class="dashboard-flow-step dashboard-flow-step--primary">
                    <div class="dashboard-flow-num"><?php echo (int) $flowPublished; ?></div>
                    <div class="dashboard-flow-label">Published</div>
                    <div class="dashboard-flow-bar"><span style="width:<?php echo min(100, round(($flowPublished / $flowMax) * 100)); ?>%"></span></div>
                </div>
                <span class="dashboard-flow-arrow" aria-hidden="true"><i class="fa fa-long-arrow-right"></i></span>
                <div class="dashboard-flow-step">
                    <div class="dashboard-flow-num"><?php echo number_format($flowViews); ?></div>
                    <div class="dashboard-flow-label">Article views</div>
                    <div class="dashboard-flow-bar"><span style="width:<?php echo min(100, round((min($flowViews, $flowMax) / $flowMax) * 100)); ?>%"></span></div>
                </div>
                <?php if ($isAllAccess): ?>
                <span class="dashboard-flow-arrow" aria-hidden="true"><i class="fa fa-long-arrow-right"></i></span>
                <div class="dashboard-flow-step dashboard-flow-step--accent">
                    <div class="dashboard-flow-num"><?php echo number_format($flowVisitors); ?></div>
                    <div class="dashboard-flow-label">Tracked visitors</div>
                    <div class="dashboard-flow-bar"><span style="width:<?php echo min(100, round((min($flowVisitors, $flowMax) / $flowMax) * 100)); ?>%"></span></div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="row dashboard-charts-row">
            <div class="col-md-7">
                <div class="dashboard-chart-card">
                    <h4><i class="fa fa-bar-chart"></i> News published (14 days)</h4>
                    <div class="dashboard-chart-wrap">
                        <canvas id="chartNewsTrend" height="140" aria-label="News published chart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-5">
                <div class="dashboard-chart-card">
                    <h4><i class="fa fa-pie-chart"></i> News by category</h4>
                    <div class="dashboard-chart-wrap dashboard-chart-wrap--donut">
                        <?php if (empty($chartCatLabels)): ?>
                            <p class="text-muted dashboard-chart-empty">No category data yet.</p>
                        <?php else: ?>
                            <canvas id="chartNewsCats" height="140" aria-label="Category chart"></canvas>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($isAllAccess): ?>
        <div class="row dashboard-charts-row">
            <div class="col-md-12">
                <div class="dashboard-chart-card">
                    <h4><i class="fa fa-line-chart"></i> Visitors (14 days)</h4>
                    <p class="dashboard-chart-caption">New unique IPs vs visitors active that day (from site tracker).</p>
                    <div class="dashboard-chart-wrap">
                        <canvas id="chartVisitors" height="110" aria-label="Visitors chart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="row dashboard-action-row">
            <div class="col-md-4">
                <div class="dashboard-action-card">
                    <h4><i class="fa fa-newspaper-o"></i> News</h4>
                    <p>Create, edit, and manage website news posts.</p>
                    <a class="btn btn-primary btn-sm" href="?page=news">Open News</a>
                    <a class="btn btn-default btn-sm" href="?fol=form&amp;page=add-news">Add News</a>
                </div>
            </div>
            <div class="col-md-4">
                <div class="dashboard-action-card">
                    <h4><i class="fa fa-sitemap"></i> Categories</h4>
                    <p>Organize content and improve navigation.</p>
                    <a class="btn btn-primary btn-sm" href="?page=category&amp;cat=news">Open Categories</a>
                    <span class="dashboard-pill">Total: <?php echo (int) $stats['categories']; ?></span>
                </div>
            </div>
            <div class="col-md-4">
                <div class="dashboard-action-card">
                    <h4><i class="fa fa-users"></i> Team</h4>
                    <p>Manage team members and author roles.</p>
                    <?php if ($isAllAccess): ?>
                    <a class="btn btn-primary btn-sm" href="?page=authors">Open Team</a>
                    <?php endif; ?>
                    <span class="dashboard-pill">Total: <?php echo (int) $stats['users']; ?></span>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="table-responsive dashboard-recent-table">
                    <h4><i class="fa fa-trophy"></i> Top viewed news</h4>
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Title</th>
                                <th>Views</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($topNews)): ?>
                            <tr><td colspan="4" class="text-muted">No articles yet.</td></tr>
                        <?php else:
                            $maxTop = max(1, (int) $topNews[0]['view']);
                            foreach ($topNews as $idx => $row):
                                $pct = min(100, round(((int) $row['view'] / $maxTop) * 100));
                        ?>
                            <tr>
                                <td><?php echo (int) ($idx + 1); ?></td>
                                <td>
                                    <div class="dashboard-title-cell"><?php echo htmlspecialchars(stripslashes($row['n01title']), ENT_QUOTES, 'UTF-8'); ?></div>
                                    <div class="dashboard-view-meter"><span style="width:<?php echo $pct; ?>%"></span></div>
                                </td>
                                <td><?php echo number_format((int) $row['view']); ?></td>
                                <td><a href="?fol=form&amp;page=add-news&amp;action=edit&amp;id=<?php echo (int) $row['uin']; ?>" class="btn btn-xs btn-info">Edit</a></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="col-md-6">
                <div class="table-responsive dashboard-recent-table">
                    <h4><i class="fa fa-clock-o"></i> Recent news</h4>
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Title</th>
                                <th>Date</th>
                                <th>Views</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($recentNews)): ?>
                            <tr><td colspan="5" class="text-muted">No recent records found. <a href="?fol=form&amp;page=add-news">Add your first article</a>.</td></tr>
                        <?php else: foreach ($recentNews as $idx => $row): ?>
                            <tr>
                                <td><?php echo (int) ($idx + 1); ?></td>
                                <td><?php echo htmlspecialchars(stripslashes($row['n01title']), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['posted_on'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo number_format((int) $row['view']); ?></td>
                                <td><a href="?fol=form&amp;page=add-news&amp;action=edit&amp;id=<?php echo (int) $row['uin']; ?>" class="btn btn-xs btn-info">Edit</a></td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
</article>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    if (typeof Chart === 'undefined') return;
    var navy = '#1e3a5f';
    var accent = '#2563eb';
    var green = '#059669';
    var amber = '#d97706';
    var muted = '#94a3b8';

    var newsLabels = <?php echo json_encode($chartNewsLabels, JSON_UNESCAPED_UNICODE); ?>;
    var newsCounts = <?php echo json_encode($chartNewsCounts); ?>;
    var newsEl = document.getElementById('chartNewsTrend');
    if (newsEl) {
        new Chart(newsEl, {
            type: 'bar',
            data: {
                labels: newsLabels,
                datasets: [{
                    label: 'Published',
                    data: newsCounts,
                    backgroundColor: 'rgba(37, 99, 235, 0.75)',
                    borderRadius: 4,
                    maxBarThickness: 28
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 7 } },
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: 'rgba(148,163,184,0.25)' } }
                }
            }
        });
    }

    var catLabels = <?php echo json_encode($chartCatLabels, JSON_UNESCAPED_UNICODE); ?>;
    var catCounts = <?php echo json_encode($chartCatCounts); ?>;
    var catEl = document.getElementById('chartNewsCats');
    if (catEl && catLabels.length) {
        var palette = ['#2563eb','#059669','#d97706','#dc2626','#7c3aed','#0891b2','#db2777','#4f46e5'];
        new Chart(catEl, {
            type: 'doughnut',
            data: {
                labels: catLabels,
                datasets: [{
                    data: catCounts,
                    backgroundColor: palette.slice(0, catLabels.length),
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'right', labels: { boxWidth: 12, font: { size: 11 } } }
                },
                cutout: '58%'
            }
        });
    }

    <?php if ($isAllAccess): ?>
    var vLabels = <?php echo json_encode($chartVisitorLabels, JSON_UNESCAPED_UNICODE); ?>;
    var vNew = <?php echo json_encode($chartVisitorNew); ?>;
    var vActive = <?php echo json_encode($chartVisitorActive); ?>;
    var vEl = document.getElementById('chartVisitors');
    if (vEl) {
        new Chart(vEl, {
            type: 'line',
            data: {
                labels: vLabels,
                datasets: [
                    {
                        label: 'New visitors',
                        data: vNew,
                        borderColor: accent,
                        backgroundColor: 'rgba(37, 99, 235, 0.12)',
                        fill: true,
                        tension: 0.35,
                        pointRadius: 3,
                        pointHoverRadius: 5
                    },
                    {
                        label: 'Active visitors',
                        data: vActive,
                        borderColor: green,
                        backgroundColor: 'transparent',
                        fill: false,
                        tension: 0.35,
                        pointRadius: 3,
                        borderDash: [5, 4]
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'top', align: 'end', labels: { boxWidth: 12, font: { size: 12 } } }
                },
                scales: {
                    x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 8 } },
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: 'rgba(148,163,184,0.25)' } }
                }
            }
        });
    }
    <?php endif; ?>
})();
</script>
