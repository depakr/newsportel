<?php
/** @var Functions $obj */
/** @var array $openIpos optional — prefill calculator from first open IPO */
$calcPrice = 100;
$calcUnits = 10;
if (!empty($openIpos) && is_array($openIpos)) {
    $first = $openIpos[0];
    $calcPrice = (float) (isset($first['price']) ? $first['price'] : 100);
}
?>
<aside class="ipo-sidebar">
    <div class="ipo-sidebar-card">
        <h3 class="ipo-sidebar-title"><i class="fa fa-calculator" aria-hidden="true"></i> Application calculator</h3>
        <p class="ipo-sidebar-lead">Estimate how much you need to apply (minimum usually 10 kitta).</p>
        <div class="form-group">
            <label for="calc-units">Units (kitta)</label>
            <input type="number" id="calc-units" class="form-control" min="10" step="10" value="<?php echo (int) $calcUnits; ?>">
        </div>
        <div class="form-group">
            <label for="calc-price">Price per unit (Rs.)</label>
            <input type="number" id="calc-price" class="form-control" min="0" step="0.01" value="<?php echo htmlspecialchars((string) $calcPrice, ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <div class="form-group">
            <label for="calc-fees">Fees (SEBON / broker)</label>
            <input type="number" id="calc-fees" class="form-control" min="0" step="0.01" value="0">
        </div>
        <button type="button" id="calc-btn" class="btn btn-primary btn-block">Calculate total</button>
        <div id="calc-out" class="ipo-calc-out"></div>
    </div>

    <div class="ipo-sidebar-card ipo-sidebar-card--muted">
        <h3 class="ipo-sidebar-title"><i class="fa fa-external-link" aria-hidden="true"></i> Allotment results</h3>
        <p class="ipo-sidebar-lead">Official IPO allotment is published on CDSC only.</p>
        <a class="btn btn-default btn-block" href="https://iporesult.cdsc.com.np/" target="_blank" rel="noopener">
            Open CDSC result portal
        </a>
    </div>

    <div class="ipo-sidebar-card ipo-sidebar-card--muted">
        <h3 class="ipo-sidebar-title"><i class="fa fa-info-circle" aria-hidden="true"></i> Quick tips</h3>
        <ul class="ipo-tips-list">
            <li>Apply through your broker when status is <strong>Open</strong>.</li>
            <li>Confirm price and units in the company prospectus.</li>
            <li>Data is updated from public announcements — symbols/prices may need manual review.</li>
        </ul>
    </div>
</aside>
