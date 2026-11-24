<?php
if (!($previlage == 'All' || in_array(1, $arr_prev))) {
    $obj->redirect('?page=404');
}
$obj->ensureIpoTables();
$obj->autoUpdateIpoStatuses();

$autoSyncRan = null;
if ($obj->isIpoAutoSyncEnabled()) {
    $autoSyncRan = $obj->maybeRunIpoAutoSyncOnAdmin();
}

$stats = array('total' => 0, 'upcoming' => 0, 'open' => 0, 'closed' => 0, 'allotted' => 0, 'results' => 0);
try {
    $q = $obj->db->query("SELECT status, COUNT(*) c FROM " . IPOS . " GROUP BY status");
    while ($r = $q->fetch(PDO::FETCH_ASSOC)) {
        $s = strtolower($r['status']);
        $stats[$s] = (int) $r['c'];
        $stats['total'] += (int) $r['c'];
    }
    $q2 = $obj->db->query("SELECT COUNT(*) c FROM " . IPO_RESULTS);
    $stats['results'] = (int) $q2->fetch(PDO::FETCH_ASSOC)['c'];
} catch (Exception $e) {}

$recent = array();
try {
    $q3 = $obj->db->query("SELECT id, company_name, symbol, status, opening_date, closing_date FROM " . IPOS . " ORDER BY id DESC LIMIT 10");
    $recent = $q3 ? $q3->fetchAll(PDO::FETCH_ASSOC) : array();
} catch (Exception $e) {}

$fmFrontendEnabled = $obj->isFinancialManagerFrontendEnabled();
$ipoSyncUrls = $obj->getSiteSetting('ipo_sync_urls', 'https://raw.githubusercontent.com/Shubhamnpk/yonepse/main/data/ipo/upcoming.json');
$ipoSyncPrice = $obj->getSiteSetting('ipo_sync_default_price', '100');
$ipoSyncSkipReserved = $obj->getSiteSetting('ipo_sync_skip_reserved', '1') === '1';
$ipoSyncLastRun = $obj->getSiteSetting('ipo_sync_last_run', '');
$ipoSyncLastMsg = $obj->getSiteSetting('ipo_sync_last_message', '');
$ipoSyncAutoEnabled = $obj->isIpoAutoSyncEnabled();
$ipoSyncAutoTime = $obj->getIpoAutoSyncTime();
$ipoSyncLastAuto = $obj->getSiteSetting('ipo_sync_last_auto_run', '');
$ipoSyncLastManual = $obj->getSiteSetting('ipo_sync_last_manual_run', '');
$ipoSyncCronUrl = $obj->getIpoSyncCronUrl();
$cronPhpPath = str_replace('\\', '/', dirname(dirname(__DIR__)) . '/cron/ipo-sync-cron.php');
$cronBatPath = str_replace('\\', '/', dirname(dirname(__DIR__)) . '/cron/run-ipo-sync.bat');
?>
<article class="module">
    <header>
        <h2><i class="fa fa-cloud-download"></i> IPO data sync (API / JSON feed)</h2>
    </header>
    <section>
        <p class="help-block">
            <strong>CDSC and NEPSE do not offer a free public API</strong> for third-party websites to pull IPO listings automatically.
            You can sync from a <strong>JSON feed URL</strong> (default: community Yonepse feed scraped from Merolagani announcements)
            or paste your own API endpoint if you have one. After sync, edit symbol and price in <a href="?page=ipo-list">IPO List</a> if needed.
        </p>
        <?php if ($autoSyncRan !== null && isset($autoSyncRan['message'])): ?>
            <div class="alert alert-info" style="margin-bottom:12px;">
                <strong>Morning auto-sync ran:</strong> <?php echo htmlspecialchars($autoSyncRan['message'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>
        <?php if ($ipoSyncLastRun !== ''): ?>
            <p class="help-block"><strong>Last sync:</strong> <?php echo htmlspecialchars($ipoSyncLastRun, ENT_QUOTES, 'UTF-8'); ?>
            <?php if ($ipoSyncLastMsg !== ''): ?> — <?php echo htmlspecialchars($ipoSyncLastMsg, ENT_QUOTES, 'UTF-8'); ?><?php endif; ?></p>
        <?php endif; ?>
        <?php if ($ipoSyncLastAuto !== '' || $ipoSyncLastManual !== ''): ?>
            <p class="help-block">
                <?php if ($ipoSyncLastAuto !== ''): ?><strong>Last automatic:</strong> <?php echo htmlspecialchars($ipoSyncLastAuto, ENT_QUOTES, 'UTF-8'); ?><?php endif; ?>
                <?php if ($ipoSyncLastManual !== ''): ?> &nbsp;|&nbsp; <strong>Last manual:</strong> <?php echo htmlspecialchars($ipoSyncLastManual, ENT_QUOTES, 'UTF-8'); ?><?php endif; ?>
            </p>
        <?php endif; ?>
        <form method="post" action="?fol=actpages&amp;page=act_ipo_sync" class="form-horizontal" style="margin-bottom:16px;">
            <div class="form-group">
                <label>JSON feed URL(s)</label>
                <textarea class="form-control" name="ipo_sync_urls" rows="3" placeholder="One URL per line or comma-separated"><?php echo htmlspecialchars($ipoSyncUrls, ENT_QUOTES, 'UTF-8'); ?></textarea>
                <p class="help-block">Default: <code>https://raw.githubusercontent.com/Shubhamnpk/yonepse/main/data/ipo/upcoming.json</code></p>
            </div>
            <div class="row">
                <div class="col-sm-4">
                    <div class="form-group">
                        <label>Default price per share (when feed has no price)</label>
                        <input type="number" min="1" step="0.01" class="form-control" name="ipo_sync_default_price" value="<?php echo htmlspecialchars($ipoSyncPrice, ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                </div>
                <div class="col-sm-8">
                    <div class="form-group" style="margin-top:24px;">
                        <label>
                            <input type="checkbox" name="ipo_sync_skip_reserved" value="1" <?php echo $ipoSyncSkipReserved ? 'checked' : ''; ?>>
                            Skip reserved IPOs (local residents, foreign employment, etc.) — import general public only
                        </label>
                    </div>
                </div>
            </div>
            <hr>
            <h4 style="margin-top:0;">Daily automatic sync (morning)</h4>
            <div class="row">
                <div class="col-sm-6">
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="ipo_sync_auto_enabled" value="1" <?php echo $ipoSyncAutoEnabled ? 'checked' : ''; ?>>
                            Enable automatic fetch every morning
                        </label>
                        <p class="help-block">Runs once per day after the time below (Nepal time). You can still use <strong>Sync now</strong> anytime.</p>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="form-group">
                        <label for="ipo_sync_auto_time">Morning time (24h, Nepal)</label>
                        <input type="time" class="form-control" id="ipo_sync_auto_time" name="ipo_sync_auto_time" value="<?php echo htmlspecialchars($ipoSyncAutoTime, ENT_QUOTES, 'UTF-8'); ?>" style="max-width:160px;">
                        <p class="help-block">Default 06:00 = 6:00 AM</p>
                    </div>
                </div>
            </div>
            <button type="submit" name="btn_save_ipo_sync" class="btn btn-default btn-sm">Save sync settings</button>
        </form>
        <form method="post" action="?fol=actpages&amp;page=act_ipo_sync" style="margin-top:12px;" onsubmit="return confirm('Import new IPO rows from the configured feed now?');">
            <button type="submit" name="btn_sync_ipo_now" class="btn btn-success"><i class="fa fa-refresh"></i> Sync IPO data now (manual)</button>
        </form>

        <div class="well" style="margin-top:16px;background:#f9fafb;">
            <h4 style="margin-top:0;"><i class="fa fa-clock-o"></i> Set up server schedule (recommended)</h4>
            <p class="help-block">Choose <strong>one</strong> method so sync runs even if no admin logs in.</p>
            <p><strong>Option A — Live hosting (cPanel / web cron)</strong><br>
            Add a daily cron that opens this URL at your morning time:</p>
            <p><input type="text" class="form-control" readonly onclick="this.select();" value="<?php echo htmlspecialchars($ipoSyncCronUrl, ENT_QUOTES, 'UTF-8'); ?>"></p>
            <p><strong>Option B — Linux cron</strong> (e.g. every day at 6:05 AM):</p>
            <pre style="background:#fff;padding:10px;border:1px solid #ddd;border-radius:4px;overflow:auto;">5 6 * * * php <?php echo htmlspecialchars($cronPhpPath, ENT_QUOTES, 'UTF-8'); ?></pre>
            <p><strong>Option C — Windows (XAMPP) Task Scheduler</strong></p>
            <p>Program: <code><?php echo htmlspecialchars($cronBatPath, ENT_QUOTES, 'UTF-8'); ?></code><br>
            Trigger: Daily at <?php echo htmlspecialchars($ipoSyncAutoTime, ENT_QUOTES, 'UTF-8'); ?></p>
            <p class="help-block" style="margin-bottom:0;"><strong>Backup:</strong> If server cron is not set, opening this IPO Overview page after morning time will run auto-sync once per day.</p>
        </div>
    </section>
</article>
<article class="module">
    <header>
        <h2><i class="fa fa-globe"></i> Public website</h2>
    </header>
    <section>
        <form method="post" action="?fol=actpages&amp;page=act_ipo_frontend" class="form-horizontal">
            <div class="form-group">
                <label>
                    <input type="checkbox" name="financial_manager_frontend_enabled" value="1" <?php echo $fmFrontendEnabled ? 'checked' : ''; ?>>
                    Show <strong>Financial Manager</strong> on the frontend (IPO menu, IPO pages, homepage IPO tracker)
                </label>
            </div>
            <p class="help-block">When unchecked, visitors will not see IPO links or pages. Admin → Financial Manager stays available for managing data.</p>
            <button type="submit" name="btn_ipo_frontend" class="btn btn-primary btn-sm">Save visibility</button>
        </form>
    </section>
</article>
<article class="module">
    <header>
        <h2>IPO Overview</h2>
        <a href="?fol=form&amp;page=add-ipo"><i class="fa fa-plus"></i> Add IPO</a>
    </header>
    <section>
        <div class="row">
            <div class="col-sm-2"><div class="well text-center"><h4><?php echo $stats['total']; ?></h4><small>Total IPO</small></div></div>
            <div class="col-sm-2"><div class="well text-center"><h4><?php echo $stats['upcoming']; ?></h4><small>Upcoming</small></div></div>
            <div class="col-sm-2"><div class="well text-center"><h4><?php echo $stats['open']; ?></h4><small>Open</small></div></div>
            <div class="col-sm-2"><div class="well text-center"><h4><?php echo $stats['closed']; ?></h4><small>Closed</small></div></div>
            <div class="col-sm-2"><div class="well text-center"><h4><?php echo $stats['allotted']; ?></h4><small>Allotted</small></div></div>
            <div class="col-sm-2"><div class="well text-center"><h4><?php echo $stats['results']; ?></h4><small>Result Rows</small></div></div>
        </div>
        <h4>Recent IPO Entries</h4>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>#</th><th>Company</th><th>Symbol</th><th>Status</th><th>Open</th><th>Close</th></tr></thead>
                <tbody>
                <?php if (empty($recent)): ?>
                    <tr><td colspan="6">No data available.</td></tr>
                <?php else: foreach ($recent as $r): ?>
                    <tr>
                        <td><?php echo (int) $r['id']; ?></td>
                        <td><?php echo htmlspecialchars($r['company_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($r['symbol'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($r['status'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($r['opening_date'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($r['closing_date'], ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</article>
