<?php
if (!isset($fxPublic) || !is_array($fxPublic)) {
    return;
}
$rates = isset($fxPublic['rates']) && is_array($fxPublic['rates']) ? $fxPublic['rates'] : array();
$displayDate = isset($fxDisplayDate) ? $fxDisplayDate : (isset($fxPublic['rate_date']) ? $fxPublic['rate_date'] : '');
$isHistorical = !empty($fxIsHistorical);
$chartIso = isset($fxChartIso) ? $fxChartIso : 'INR';
$chartSeries = isset($fxChartSeries) && is_array($fxChartSeries) ? $fxChartSeries : array('buy' => array(), 'sell' => array());
$chartOptions = isset($chartOptions) && is_array($chartOptions) ? $chartOptions : array();
$chartTitle = isset($chartOptions[$chartIso]) ? strtoupper($chartOptions[$chartIso]) : 'INR - TREND';
$fxPrevByIso = isset($fxPrevByIso) && is_array($fxPrevByIso) ? $fxPrevByIso : array();
$pageUrl = rtrim(SITE_URL, '/') . '/forex.php';
$fxSettings = isset($fxSettings) && is_array($fxSettings) ? $fxSettings : (isset($obj) ? $obj->getSiteSettings() : array());
$updated = isset($fxPublic['rate_date']) ? $fxPublic['rate_date'] : '';
$fxShare = fx_get_social_share_data($fxPublic, $pageUrl, $displayDate, $fxSettings, $fxPrevByIso);
$chartBuyLatest = fx_chart_latest(isset($chartSeries['buy']) ? $chartSeries['buy'] : array());
$chartSellLatest = fx_chart_latest(isset($chartSeries['sell']) ? $chartSeries['sell'] : array());
$chartBuyChange = fx_chart_change_pct(isset($chartSeries['buy']) ? $chartSeries['buy'] : array());
$chartFlag = fx_flag_emoji($chartIso);
?>
<div class="halchal-fx" data-forex-root>
    <header class="halchal-fx-page-head">
        <p class="halchal-fx-page-head__intro">
            तलका दरहरू <strong>नेपाल राष्ट्र बैंक (NRB)</strong> ले प्रकाशित गरेको खुला बजार विनिमय दर हुन्।
            भारतीय रुपैयाँको दर NRB ले निर्धारण गरेको हुन्छ (सामान्यतः प्रति १०० INR)।
        </p>
    </header>

    <div class="halchal-fx-toolbar">
        <form class="halchal-fx-filter-form" method="get" action="<?php echo htmlspecialchars($pageUrl, ENT_QUOTES, 'UTF-8'); ?>">
            <div class="halchal-fx-filter-form__field">
                <label for="fx-rate-date">मिति</label>
                <input type="date" class="form-control halchal-fx-date-input" id="fx-rate-date" name="date"
                    value="<?php echo htmlspecialchars($displayDate, ENT_QUOTES, 'UTF-8'); ?>"
                    max="<?php echo htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <input type="hidden" name="currency" value="<?php echo htmlspecialchars($chartIso, ENT_QUOTES, 'UTF-8'); ?>">
            <button type="submit" class="btn btn-halchal-fx-primary">दर हेर्नुहोस्</button>
        </form>
        <?php if ($updated !== ''): ?>
        <p class="halchal-fx-updated"><span class="halchal-fx-updated__badge">Last Updated</span> <?php echo htmlspecialchars($updated, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
    </div>

    <?php if ($isHistorical): ?>
        <p class="halchal-fx-notice" role="status">यो मितिमा दर भेटिएन — नजिकको उपलब्ध दर देखाइएको छ।</p>
    <?php endif; ?>

    <?php fx_render_share_bar($fxShare); ?>

    <div class="halchal-fx-layout">
        <section class="halchal-fx-panel halchal-fx-layout__table" aria-label="विनिमय दर तालिका">
            <div class="halchal-fx-panel__head">
                <h3 class="halchal-fx-panel__title">Exchange Rates</h3>
            </div>
            <div class="halchal-fx-table-wrap">
                <table class="halchal-fx-table">
                    <thead>
                        <tr>
                            <th>Currency</th>
                            <th>Buy</th>
                            <th>Sell</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rates as $rate): ?>
                        <?php
                        $iso = isset($rate['iso3']) ? $rate['iso3'] : '';
                        $prev = ($iso !== '' && isset($fxPrevByIso[$iso])) ? $fxPrevByIso[$iso] : null;
                        $buyTrend = $prev ? fx_rate_trend($rate['buy'], $prev['buy']) : 'flat';
                        $sellTrend = $prev ? fx_rate_trend($rate['sell'], $prev['sell']) : 'flat';
                        $flag = fx_flag_emoji($iso);
                        $isChartRow = ($iso === $chartIso);
                        ?>
                        <tr class="<?php echo $isChartRow ? 'is-chart-currency' : ''; ?>">
                            <td class="halchal-fx-table__name">
                                <span class="halchal-fx-currency">
                                    <?php if ($flag !== ''): ?>
                                    <span class="halchal-fx-currency__flag" aria-hidden="true"><?php echo $flag; ?></span>
                                    <?php endif; ?>
                                    <span class="halchal-fx-currency__text">
                                        <span class="halchal-fx-currency__label"><?php echo htmlspecialchars(fx_format_currency_label($rate), ENT_QUOTES, 'UTF-8'); ?></span>
                                        <?php if ($iso !== ''): ?>
                                        <span class="halchal-fx-currency__code"><?php echo htmlspecialchars($iso, ENT_QUOTES, 'UTF-8'); ?></span>
                                        <?php endif; ?>
                                    </span>
                                </span>
                            </td>
                            <td class="halchal-fx-table__val">
                                <span class="halchal-fx-rate">
                                    <?php echo htmlspecialchars(fx_format_rate($rate['buy']), ENT_QUOTES, 'UTF-8'); ?>
                                    <span class="halchal-fx-trend halchal-fx-trend--<?php echo htmlspecialchars($buyTrend, ENT_QUOTES, 'UTF-8'); ?>" aria-hidden="true"></span>
                                </span>
                            </td>
                            <td class="halchal-fx-table__val">
                                <span class="halchal-fx-rate">
                                    <?php echo htmlspecialchars(fx_format_rate($rate['sell']), ENT_QUOTES, 'UTF-8'); ?>
                                    <span class="halchal-fx-trend halchal-fx-trend--<?php echo htmlspecialchars($sellTrend, ENT_QUOTES, 'UTF-8'); ?>" aria-hidden="true"></span>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <aside class="halchal-fx-panel halchal-fx-layout__chart" aria-label="मुद्रा ट्रेन्ड">
            <div class="halchal-fx-panel__head">
                <h3 class="halchal-fx-panel__title">Rate Trend</h3>
            </div>

            <form class="halchal-fx-chart-picker" method="get" action="<?php echo htmlspecialchars($pageUrl, ENT_QUOTES, 'UTF-8'); ?>">
                <label for="fx-chart-currency">मुद्रा</label>
                <select name="currency" id="fx-chart-currency" class="halchal-fx-chart-picker__select" onchange="this.form.submit()">
                    <?php foreach ($chartOptions as $iso => $label): ?>
                    <option value="<?php echo htmlspecialchars($iso, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $chartIso === $iso ? ' selected' : ''; ?>>
                        <?php echo htmlspecialchars(preg_replace('/\s*-\s*TREND$/i', '', $label), ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <input type="hidden" name="date" value="<?php echo htmlspecialchars($displayDate, ENT_QUOTES, 'UTF-8'); ?>">
            </form>

            <?php if ($chartBuyLatest || $chartSellLatest): ?>
            <div class="halchal-fx-chart-stats">
                <div class="halchal-fx-chart-stat halchal-fx-chart-stat--buy">
                    <span class="halchal-fx-chart-stat__label">Buy</span>
                    <strong class="halchal-fx-chart-stat__value"><?php echo $chartBuyLatest ? htmlspecialchars(fx_format_rate($chartBuyLatest['value']), ENT_QUOTES, 'UTF-8') : '—'; ?></strong>
                </div>
                <div class="halchal-fx-chart-stat halchal-fx-chart-stat--sell">
                    <span class="halchal-fx-chart-stat__label">Sell</span>
                    <strong class="halchal-fx-chart-stat__value"><?php echo $chartSellLatest ? htmlspecialchars(fx_format_rate($chartSellLatest['value']), ENT_QUOTES, 'UTF-8') : '—'; ?></strong>
                </div>
                <?php if ($chartBuyChange !== null): ?>
                <div class="halchal-fx-chart-stat halchal-fx-chart-stat--change<?php echo $chartBuyChange >= 0 ? ' is-up' : ' is-down'; ?>">
                    <span class="halchal-fx-chart-stat__label">Period</span>
                    <strong class="halchal-fx-chart-stat__value"><?php echo ($chartBuyChange >= 0 ? '+' : '') . number_format($chartBuyChange, 2); ?>%</strong>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <div class="halchal-fx-chart-wrap">
                <?php if ($chartFlag !== ''): ?>
                <span class="halchal-fx-chart-wrap__flag" aria-hidden="true"><?php echo $chartFlag; ?></span>
                <?php endif; ?>
                <?php echo halchal_forex_render_chart_svg($chartSeries['buy'], $chartSeries['sell'], $chartTitle); ?>
            </div>
        </aside>
    </div>

    <footer class="halchal-fx-source">
        <p class="halchal-fx-source__line">
            <strong>स्रोत:</strong>
            <a href="https://www.nrb.org.np/forex/" target="_blank" rel="noopener">Nepal Rastra Bank (NRB)</a>
        </p>
        <p class="halchal-fx-source__note">विभिन्न बैंकका खुला बजार दर फरक हुन सक्छन्। तुलना अघिल्लो कारोबार दिनको दरसँग गरिएको छ।</p>
    </footer>
</div>
