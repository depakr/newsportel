<?php
if (!isset($obj) || !$obj->isFinancialManagerFrontendEnabled()) {
    return;
}
require_once dirname(__DIR__) . '/ipo/ipo_helpers.php';
$openIpos = $obj->getOpenIpos();
?>
<section class="ipo-tracker-wrap margin-top">
    <div class="row">
        <div class="col-md-12">
            <article class="module">
                <header><h2>आईपीओ ट्र्याकर</h2></header>
                <section>
                    <p><a href="<?php echo SITE_URL; ?>ipo.php">सबै आईपीओ हेर्नुहोस्</a></p>
                    <?php if (empty($openIpos)): ?>
                        <p>अहिले कुनै खुला आईपीओ छैन।</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>कम्पनी</th>
                                        <th>सिम्बल</th>
                                        <th>मूल्य</th>
                                        <th>कित्ता</th>
                                        <th>स्थिति</th>
                                        <th>बाँकी समय</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($openIpos as $ipo): ?>
                                        <?php $end = strtotime($ipo['closing_date'] . ' 23:59:59'); ?>
                                        <?php $logoUrl = $obj->getIpoAssetUrl(isset($ipo['logo']) ? $ipo['logo'] : '', 'logo'); ?>
                                        <?php $pdfUrl = $obj->getIpoAssetUrl(isset($ipo['prospectus_pdf']) ? $ipo['prospectus_pdf'] : '', 'pdf'); ?>
                                        <tr>
                                            <td>
                                                <?php if ($logoUrl !== ''): ?>
                                                    <img src="<?php echo htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="" style="height:26px;width:auto;margin-right:8px;">
                                                <?php endif; ?>
                                                <?php echo htmlspecialchars($ipo['company_name'], ENT_QUOTES, 'UTF-8'); ?>
                                                <?php if ($pdfUrl !== ''): ?>
                                                    <br><small><a target="_blank" rel="noopener" href="<?php echo htmlspecialchars($pdfUrl, ENT_QUOTES, 'UTF-8'); ?>">प्रॉस्पेक्टस</a></small>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($ipo['symbol'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td>रु. <?php echo number_format((float) $ipo['price'], 2); ?></td>
                                            <td><?php echo ipo_format_units((int) $ipo['units']); ?></td>
                                            <td><span class="ipo-live-badge">खुला</span></td>
                                            <td><span class="ipo-countdown" data-end="<?php echo (int) $end; ?>">—</span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </section>
            </article>
        </div>
    </div>
</section>
<style>
.ipo-tracker-wrap .ipo-live-badge { background:#e9f9ef; color:#1f8a4c; border:1px solid #bfe6cd; border-radius:999px; padding:2px 8px; font-size:11px; font-weight:700; }
</style>
<script>
(function() {
    function tick() {
        var nodes = document.querySelectorAll('.ipo-tracker-wrap .ipo-countdown');
        for (var i = 0; i < nodes.length; i++) {
            var end = parseInt(nodes[i].getAttribute('data-end') || '0', 10);
            var diff = end - Math.floor(Date.now() / 1000);
            if (diff <= 0) {
                nodes[i].textContent = 'बन्द';
                continue;
            }
            var d = Math.floor(diff / 86400);
            var h = Math.floor((diff % 86400) / 3600);
            var m = Math.floor((diff % 3600) / 60);
            if (d > 0) {
                nodes[i].textContent = d + ' दिन ' + h + ' घण्टा';
            } else {
                nodes[i].textContent = h + ' घण्टा ' + m + ' मिनेट';
            }
        }
    }
    tick();
    setInterval(tick, 1000);
})();
</script>
