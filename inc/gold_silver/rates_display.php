<?php
if (!isset($obj) || !isset($metalRatesPublic) || !is_array($metalRatesPublic)) {
    return;
}
require_once __DIR__ . '/metal_chart.php';

$r = $metalRatesPublic;
$displayDate = isset($metalDisplayDate) ? $metalDisplayDate : (isset($r['rate_date']) ? $r['rate_date'] : '');
$isHistorical = !empty($metalIsHistorical);
$chartMetric = isset($metalChartMetric) ? (string) $metalChartMetric : 'fine_tola';
$chartSeries = isset($metalChartSeries) && is_array($metalChartSeries) ? $metalChartSeries : array();
$chartOptions = isset($obj) ? $obj->getMetalRatesChartMetricOptions() : array();
$chartTitle = isset($chartOptions[$chartMetric]) ? strtoupper($chartOptions[$chartMetric]['en']) : 'GOLD HALLMARK - TOLA';
$updatedLine = halchal_metal_format_updated_line($r);
$pageUrl = rtrim(SITE_URL, '/') . '/gold-silver.php';
$metalSettings = isset($metalSettings) && is_array($metalSettings) ? $metalSettings : (isset($obj) ? $obj->getSiteSettings() : array());
$metalShare = metal_get_social_share_data($r, $pageUrl, $displayDate, $metalSettings);

$priceRows = array(
    array('en' => 'Gold Hallmark - tola', 'np' => 'छापावाल सुन', 'raw' => $r['fine_gold']['tola_raw'], 'allow_zero' => false),
    array('en' => 'Gold Tajabi - tola', 'np' => 'तेजाबी सुन', 'raw' => $r['tejabi_gold']['tola_raw'], 'allow_zero' => true),
    array('en' => 'Silver - tola', 'np' => 'चाँदी', 'raw' => $r['silver']['tola_raw'], 'allow_zero' => false),
    array('en' => 'Gold Hallmark - 10g', 'np' => 'छापावाल सुन', 'raw' => $r['fine_gold']['gram10_raw'], 'allow_zero' => false),
    array('en' => 'Gold Tajabi - 10g', 'np' => 'तेजाबी सुन', 'raw' => $r['tejabi_gold']['gram10_raw'], 'allow_zero' => true),
    array('en' => 'Silver - 10g', 'np' => 'चाँदी', 'raw' => $r['silver']['gram10_raw'], 'allow_zero' => false),
);
?>
<div class="halchal-metal-rates" data-metal-rates-root>
    <header class="halchal-metal-page-head">
        <p class="halchal-metal-page-head__intro">
            यो पृष्ठमा नेपालमा प्रचलित <strong>छापावाल सुन</strong>, <strong>तेजाबी सुन</strong> र <strong>चाँदी</strong> को दैनिक दर
            (<strong>१ तोला</strong> र <strong>१० ग्राम</strong>) देखाइन्छ। दर FENEGOSIDA बाट लिइन्छ।
        </p>
    </header>

    <div class="halchal-metal-toolbar halchal-metal-toolbar--compact">
        <form class="halchal-metal-filter-form" data-metal-filter-form>
            <div class="halchal-metal-filter-form__field">
                <label class="halchal-metal-filter-form__label" for="metal-rate-date">मिति</label>
                <input type="date" class="form-control halchal-metal-date-input" id="metal-rate-date" name="date"
                    value="<?php echo htmlspecialchars($displayDate, ENT_QUOTES, 'UTF-8'); ?>"
                    max="<?php echo htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <button type="submit" class="btn btn-halchal-primary">दर हेर्नुहोस्</button>
        </form>
    </div>

    <?php if ($isHistorical): ?>
        <p class="halchal-metal-notice" role="status">
            <i class="fa fa-info-circle" aria-hidden="true"></i>
            यो मितिमा दर भेटिएन — नजिकको पुरानो दर देखाइएको छ।
        </p>
    <?php endif; ?>

    <?php if ($updatedLine !== ''): ?>
    <p class="halchal-metal-last-updated" role="status">
        <strong>Last Updated:</strong> <?php echo htmlspecialchars($updatedLine, ENT_QUOTES, 'UTF-8'); ?>
    </p>
    <?php endif; ?>

    <?php metal_render_share_bar($metalShare); ?>

    <div class="halchal-metal-layout">
        <section class="halchal-metal-layout__prices" aria-label="आजको दर तालिका">
            <table class="halchal-metal-price-table">
                <tbody>
                    <?php foreach ($priceRows as $row): ?>
                    <tr>
                        <td class="halchal-metal-price-table__name">
                            <span class="halchal-metal-price-table__en"><?php echo htmlspecialchars($row['en'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <span class="halchal-metal-price-table__np">(<?php echo htmlspecialchars($row['np'], ENT_QUOTES, 'UTF-8'); ?>)</span>
                        </td>
                        <td class="halchal-metal-price-table__val">
                            <?php echo htmlspecialchars(halchal_metal_format_nrs($row['raw'], !empty($row['allow_zero'])), ENT_QUOTES, 'UTF-8'); ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <aside class="halchal-metal-layout__chart" aria-label="मूल्य चार्ट">
            <form class="halchal-metal-chart-picker" method="get" action="<?php echo htmlspecialchars($pageUrl, ENT_QUOTES, 'UTF-8'); ?>">
                <label for="metal-chart-metric" class="halchal-metal-chart-picker__label">चार्ट:</label>
                <select name="chart" id="metal-chart-metric" class="halchal-metal-chart-picker__select" onchange="this.form.submit()">
                    <?php foreach ($chartOptions as $key => $opt): ?>
                    <option value="<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $chartMetric === $key ? ' selected' : ''; ?>>
                        <?php echo htmlspecialchars($opt['en'], ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <input type="hidden" name="date" value="<?php echo htmlspecialchars($displayDate, ENT_QUOTES, 'UTF-8'); ?>">
            </form>
            <div class="halchal-metal-chart-wrap">
                <?php echo halchal_metal_render_chart_svg($chartSeries, $chartTitle); ?>
            </div>
        </aside>
    </div>

    <footer class="halchal-metal-source">
        <p class="halchal-metal-source__line">
            <strong>स्रोत:</strong>
            <a href="<?php echo htmlspecialchars($r['source_url'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener"><?php echo htmlspecialchars($r['source'], ENT_QUOTES, 'UTF-8'); ?></a>
        </p>
        <p class="halchal-metal-source__line halchal-metal-source__note">
            यो दर महासंघले प्रकाशित गरेपछि मात्र बदलिन्छ। अन्तर्राष्ट्रिय बजारको तातो दर होइन।
        </p>
    </footer>
</div>
