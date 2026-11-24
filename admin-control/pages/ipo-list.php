<?php
if (!($previlage == 'All' || in_array(1, $arr_prev))) {
    $obj->redirect('?page=404');
}

$obj->ensureIpoTables();
$obj->autoUpdateIpoStatuses();
$ipos = $obj->getAllIposAdmin();
$resultCounts = array();
try {
    $rc = $obj->db->query("SELECT ipo_id, COUNT(*) c FROM " . IPO_RESULTS . " GROUP BY ipo_id");
    while ($rr = $rc->fetch(PDO::FETCH_ASSOC)) {
        $resultCounts[(int) $rr['ipo_id']] = (int) $rr['c'];
    }
} catch (Exception $e) {}
?>
<article class="module">
    <style>
    .ipo-admin-list .module { border-radius:8px; overflow:hidden; box-shadow:0 1px 6px rgba(0,0,0,.05); }
    .ipo-admin-list .status-pill { display:inline-block; padding:2px 8px; border-radius:999px; font-size:11px; font-weight:700; }
    .ipo-admin-list .status-open { background:#e9f9ef; color:#1f8a4c; }
    .ipo-admin-list .status-upcoming { background:#fff4e5; color:#b56a00; }
    .ipo-admin-list .status-closed { background:#f3f4f6; color:#4b5563; }
    .ipo-admin-list .status-allotted { background:#e8f3ff; color:#145ea8; }
    </style>
    <div class="ipo-admin-list">
    <header>
        <h2>IPO List</h2>
        <a href="?page=ipo-dashboard" title=""><i class="fa fa-dashboard"></i> Overview</a>
        <a href="?fol=form&amp;page=add-ipo" title=""><i class="fa fa-plus"></i> Add IPO</a>
    </header>
    <section>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr class="active">
                        <th>#</th>
                        <th>Company</th>
                        <th>Symbol</th>
                        <th>Units</th>
                        <th>Price</th>
                        <th>Open</th>
                        <th>Close</th>
                        <th>Status</th>
                        <th>Results</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($ipos)): ?>
                        <tr><td colspan="10">No IPO records yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($ipos as $k => $ipo): ?>
                            <tr>
                                <td><?php echo (int) ($k + 1); ?></td>
                                <td><?php echo htmlspecialchars($ipo['company_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($ipo['symbol'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo (int) $ipo['units']; ?></td>
                                <td><?php echo number_format((float) $ipo['price'], 2); ?></td>
                                <td><?php echo htmlspecialchars($ipo['opening_date'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($ipo['closing_date'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <?php
                                $sClass = 'status-closed';
                                if ($ipo['status'] === 'Open') $sClass = 'status-open';
                                elseif ($ipo['status'] === 'Upcoming') $sClass = 'status-upcoming';
                                elseif ($ipo['status'] === 'Allotted') $sClass = 'status-allotted';
                                ?>
                                <td><span class="status-pill <?php echo $sClass; ?>"><?php echo htmlspecialchars($ipo['status'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                                <td>
                                    <?php $rcount = isset($resultCounts[(int) $ipo['id']]) ? (int) $resultCounts[(int) $ipo['id']] : 0; ?>
                                    <a href="?page=ipo-results&amp;ipo_id=<?php echo (int) $ipo['id']; ?>" class="btn btn-xs btn-default"><?php echo $rcount; ?> rows</a>
                                </td>
                                <td>
                                    <a href="?fol=form&amp;page=add-ipo&amp;id=<?php echo (int) $ipo['id']; ?>" class="btn btn-xs btn-primary">Edit</a>
                                    <a href="?fol=actpages&amp;page=act_ipo&amp;delete=<?php echo (int) $ipo['id']; ?>" class="btn btn-xs btn-danger" onclick="return confirm('Delete this IPO?');">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
    </div>
</article>
