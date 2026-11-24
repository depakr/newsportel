<?php
if (!($previlage == 'All' || in_array(1, $arr_prev))) {
    $obj->redirect('?page=404');
}
$obj->ensureIpoTables();
$ipos = array();
try {
    $ipos = $obj->db->query("SELECT id, company_name, symbol FROM " . IPOS . " ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}
?>
<div class="row">
    <div class="col-sm-6">
        <article class="module">
            <header><h2>Add Single IPO Result</h2></header>
            <section>
                <form method="post" action="?fol=actpages&amp;page=act_ipo_result">
                    <div class="form-group">
                        <label>IPO</label>
                        <select name="ipo_id" class="form-control" required>
                            <option value="">--Select IPO--</option>
                            <?php foreach ($ipos as $ip): ?>
                                <option value="<?php echo (int) $ip['id']; ?>"><?php echo htmlspecialchars($ip['company_name'] . ' (' . $ip['symbol'] . ')', ENT_QUOTES, 'UTF-8'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group"><label>BOID (16 digit)</label><input type="text" maxlength="16" name="boid" class="form-control" required></div>
                    <div class="form-group"><label>Result Status</label>
                        <select name="result_status" class="form-control">
                            <option value="Allotted">Allotted</option>
                            <option value="Not Allotted">Not Allotted</option>
                        </select>
                    </div>
                    <div class="form-group"><label>Allotted Units</label><input type="number" min="0" name="allotted_units" class="form-control" value="0"></div>
                    <input type="hidden" name="action" value="single_add">
                    <button class="btn btn-primary">Save Result</button>
                </form>
            </section>
        </article>
    </div>
    <div class="col-sm-6">
        <article class="module">
            <header><h2>Bulk Import CSV</h2></header>
            <section>
                <p class="help-block">CSV columns: <strong>ipo_id, boid, result_status, allotted_units</strong></p>
                <p class="help-block">Example: <code>2,1301234567890123,Allotted,10</code></p>
                <form method="post" action="?fol=actpages&amp;page=act_ipo_result" enctype="multipart/form-data">
                    <div class="form-group"><label>Upload CSV</label><input type="file" name="csv_file" accept=".csv,text/csv" class="form-control" required></div>
                    <input type="hidden" name="action" value="bulk_import">
                    <button class="btn btn-success">Import CSV</button>
                </form>
            </section>
        </article>
    </div>
</div>
