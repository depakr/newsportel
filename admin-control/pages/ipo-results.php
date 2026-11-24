<?php
if (!($previlage == 'All' || in_array(1, $arr_prev))) {
    $obj->redirect('?page=404');
}
$obj->ensureIpoTables();

$ipo_id = isset($_GET['ipo_id']) ? (int) $_GET['ipo_id'] : 0;
$boid = isset($_GET['boid']) ? preg_replace('/\D+/', '', $_GET['boid']) : '';

$ipos = array();
$rows = array();
try {
    $ipos = $obj->db->query("SELECT id, company_name, symbol FROM " . IPOS . " ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
    $sql = "SELECT r.id, r.ipo_id, r.boid, r.allotted_units, r.result_status, r.created_at, i.company_name, i.symbol
            FROM " . IPO_RESULTS . " r
            INNER JOIN " . IPOS . " i ON i.id=r.ipo_id
            WHERE 1=1";
    $args = array();
    if ($ipo_id > 0) { $sql .= " AND r.ipo_id=?"; $args[] = $ipo_id; }
    if ($boid !== '') { $sql .= " AND r.boid LIKE ?"; $args[] = '%' . $boid . '%'; }
    $sql .= " ORDER BY r.id DESC LIMIT 500";
    $st = $obj->db->prepare($sql);
    $st->execute($args);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}
?>
<article class="module">
    <header>
        <h2>IPO Results</h2>
        <a href="?fol=form&amp;page=add-ipo-result"><i class="fa fa-upload"></i> Import / Add Result</a>
    </header>
    <section>
        <form method="get" class="row">
            <input type="hidden" name="page" value="ipo-results">
            <div class="col-sm-4">
                <select name="ipo_id" class="form-control">
                    <option value="0">All IPO</option>
                    <?php foreach ($ipos as $ip): ?>
                        <option value="<?php echo (int) $ip['id']; ?>" <?php echo $ipo_id === (int)$ip['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($ip['company_name'] . ' (' . $ip['symbol'] . ')', ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-4"><input type="text" name="boid" class="form-control" value="<?php echo htmlspecialchars($boid, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Search BOID"></div>
            <div class="col-sm-4"><button type="submit" class="btn btn-primary">Filter</button></div>
        </form>
        <hr>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead><tr><th>#</th><th>IPO</th><th>BOID</th><th>Status</th><th>Units</th><th>Date</th><th>Action</th></tr></thead>
                <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="7">No result rows found.</td></tr>
                <?php else: foreach ($rows as $r): ?>
                    <tr>
                        <td><?php echo (int) $r['id']; ?></td>
                        <td><?php echo htmlspecialchars($r['company_name'] . ' (' . $r['symbol'] . ')', ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($r['boid'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($r['result_status'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo (int) $r['allotted_units']; ?></td>
                        <td><?php echo htmlspecialchars($r['created_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>
                            <a href="?fol=actpages&amp;page=act_ipo_result&amp;delete=<?php echo (int) $r['id']; ?>" class="btn btn-xs btn-danger" onclick="return confirm('Delete this result row?');">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</article>
