<?php
if (!($previlage == 'All' || in_array(1, $arr_prev))) {
    $obj->redirect('?page=404');
}

$obj->ensureIpoTables();
$action = 'add';
$row = array();
if (isset($_GET['id']) && (int) $_GET['id'] > 0) {
    $action = 'edit';
    $row = $obj->getIpoById((int) $_GET['id']);
}
?>
<form method="post" action="?fol=actpages&amp;page=act_ipo" enctype="multipart/form-data">
    <style>
    .ipo-admin-form .module { border-radius:8px; overflow:hidden; box-shadow:0 1px 6px rgba(0,0,0,.05); }
    .ipo-admin-form .help-soft { font-size:12px; color:#666; }
    </style>
    <div class="ipo-admin-form">
    <div class="row">
        <div class="col-sm-8">
            <article class="module">
                <header><h2><?php echo $action === 'edit' ? 'Edit IPO' : 'Add IPO'; ?></h2></header>
                <section>
                    <div class="form-group">
                        <label>Company Name</label>
                        <input type="text" class="form-control" name="company_name" required placeholder="e.g. Kalinchowk Hydropower Ltd." value="<?php echo isset($row['company_name']) ? htmlspecialchars($row['company_name'], ENT_QUOTES, 'UTF-8') : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>Symbol</label>
                        <input type="text" class="form-control" name="symbol" required placeholder="e.g. KHL" style="text-transform:uppercase;" value="<?php echo isset($row['symbol']) ? htmlspecialchars($row['symbol'], ENT_QUOTES, 'UTF-8') : ''; ?>">
                        <p class="help-soft">Use uppercase stock symbol for consistency.</p>
                    </div>
                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Units</label>
                                <input type="number" min="1" class="form-control" name="units" required value="<?php echo isset($row['units']) ? (int) $row['units'] : ''; ?>">
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Price Per Share</label>
                                <input type="number" min="0" step="0.01" class="form-control" name="price" required value="<?php echo isset($row['price']) ? htmlspecialchars($row['price'], ENT_QUOTES, 'UTF-8') : ''; ?>">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Opening Date</label>
                                <input type="date" class="form-control" name="opening_date" required value="<?php echo isset($row['opening_date']) ? htmlspecialchars($row['opening_date'], ENT_QUOTES, 'UTF-8') : ''; ?>">
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label>Closing Date</label>
                                <input type="date" class="form-control" name="closing_date" required value="<?php echo isset($row['closing_date']) ? htmlspecialchars($row['closing_date'], ENT_QUOTES, 'UTF-8') : ''; ?>">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <?php $status = isset($row['status']) ? $row['status'] : 'Upcoming'; ?>
                        <select name="status" class="form-control">
                            <?php foreach (array('Upcoming', 'Open', 'Closed', 'Allotted') as $s): ?>
                                <option value="<?php echo $s; ?>" <?php echo $status === $s ? 'selected' : ''; ?>><?php echo $s; ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="help-block">Cron will auto-change status based on date. Manual status is still allowed.</p>
                    </div>
                </section>
            </article>
        </div>
        <div class="col-sm-4">
            <article class="module">
                <header><h2>Files</h2></header>
                <section>
                    <div class="form-group">
                        <label>Company Logo</label>
                        <input type="file" name="logo" accept="image/*" class="form-control">
                        <p class="help-soft">Preferred: PNG/JPG, square or transparent, under 2MB.</p>
                        <?php if (!empty($row['logo'])): ?>
                            <?php $logoUrl = $obj->getIpoAssetUrl($row['logo'], 'logo'); ?>
                            <p class="help-block">Current: <?php echo htmlspecialchars($row['logo'], ENT_QUOTES, 'UTF-8'); ?></p>
                            <?php if ($logoUrl !== ''): ?>
                                <p><img src="<?php echo htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="Current logo" style="max-height:60px;width:auto;"></p>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label>Prospectus PDF</label>
                        <input type="file" name="prospectus_pdf" accept="application/pdf" class="form-control">
                        <p class="help-soft">Upload official prospectus file in PDF format.</p>
                        <?php if (!empty($row['prospectus_pdf'])): ?>
                            <?php $pdfUrl = $obj->getIpoAssetUrl($row['prospectus_pdf'], 'pdf'); ?>
                            <p class="help-block">Current: <?php echo htmlspecialchars($row['prospectus_pdf'], ENT_QUOTES, 'UTF-8'); ?></p>
                            <?php if ($pdfUrl !== ''): ?>
                                <p><a href="<?php echo htmlspecialchars($pdfUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">Open current prospectus</a></p>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Save IPO</button>
                    <input type="hidden" name="action" value="<?php echo $action; ?>">
                    <input type="hidden" name="id" value="<?php echo isset($row['id']) ? (int) $row['id'] : 0; ?>">
                </section>
            </article>
        </div>
    </div>
    </div>
</form>
