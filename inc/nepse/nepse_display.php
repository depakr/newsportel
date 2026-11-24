<?php
if (!isset($nepseData) || !is_array($nepseData) || empty($nepseData['index'])) {
    return;
}
$index = $nepseData['index'];
$gainers = isset($nepseData['gainers']) && is_array($nepseData['gainers']) ? $nepseData['gainers'] : array();
$losers = isset($nepseData['losers']) && is_array($nepseData['losers']) ? $nepseData['losers'] : array();
$indexChange = isset($index['change']) ? (float) $index['change'] : 0;
$indexPct = isset($index['pct']) ? (float) $index['pct'] : 0;
$indexClass = nepse_trend_class($indexChange);
$snapDate = isset($nepseData['snap_date']) ? $nepseData['snap_date'] : '';
$syncedAt = isset($nepseData['synced_at']) ? $nepseData['synced_at'] : '';
$pageUrl = rtrim(SITE_URL, '/') . '/nepse.php';
$nepseSettings = isset($nepseSettings) && is_array($nepseSettings) ? $nepseSettings : (isset($obj) ? $obj->getSiteSettings() : array());
$nepseShare = nepse_get_social_share_data($nepseData, $pageUrl, $nepseSettings);

$renderStockRows = function (array $rows, $emptyMsg) {
    if (empty($rows)) {
        echo '<p class="halchal-nepse-empty">' . htmlspecialchars($emptyMsg, ENT_QUOTES, 'UTF-8') . '</p>';
        return;
    }
    echo '<ul class="halchal-nepse-stocklist">';
    foreach ($rows as $row) {
        $pct = isset($row['pct']) ? (float) $row['pct'] : 0;
        $change = isset($row['change']) ? (float) $row['change'] : 0;
        $trend = nepse_trend_class($pct);
        ?>
        <li class="halchal-nepse-stock <?php echo $trend; ?>">
            <div class="halchal-nepse-stock__main">
                <strong class="halchal-nepse-stock__symbol"><?php echo htmlspecialchars($row['symbol'], ENT_QUOTES, 'UTF-8'); ?></strong>
                <span class="halchal-nepse-stock__name"><?php echo htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="halchal-nepse-stock__price">
                <span class="halchal-nepse-stock__ltp"><?php echo number_format((float) $row['ltp'], 2); ?></span>
                <span class="halchal-nepse-stock__change">
                    <span aria-hidden="true"><?php echo nepse_trend_arrow($pct); ?></span>
                    <?php echo nepse_format_signed($change); ?>
                    (<?php echo nepse_format_signed($pct); ?>%)
                </span>
            </div>
        </li>
        <?php
    }
    echo '</ul>';
};
?>
<div class="halchal-nepse" data-nepse-root>
    <div class="halchal-nepse-hero <?php echo $indexClass; ?>">
        <div class="halchal-nepse-hero__top">
            <div>
                <span class="halchal-nepse-hero__eyebrow">NEPSE सूचकांक</span>
                <span class="halchal-nepse-hero__mood"><?php echo htmlspecialchars(nepse_market_mood_label($indexPct), ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <?php if ($snapDate !== ''): ?>
            <span class="halchal-nepse-hero__date">बजार मिति: <?php echo htmlspecialchars(nepse_format_date_display($snapDate), ENT_QUOTES, 'UTF-8'); ?></span>
            <?php endif; ?>
        </div>
        <strong class="halchal-nepse-hero__value"><?php echo number_format((float) $index['value'], 2); ?></strong>
        <span class="halchal-nepse-hero__change">
            <span aria-hidden="true"><?php echo nepse_trend_arrow($indexChange); ?></span>
            <?php echo nepse_format_signed($indexChange); ?>
            (<?php echo nepse_format_signed($indexPct); ?>%)
        </span>
        <div class="halchal-nepse-stats">
            <div class="halchal-nepse-stat">
                <span class="halchal-nepse-stat__label">उच्च</span>
                <span class="halchal-nepse-stat__value"><?php echo !empty($index['high']) ? number_format((float) $index['high'], 2) : '—'; ?></span>
            </div>
            <div class="halchal-nepse-stat">
                <span class="halchal-nepse-stat__label">न्यून</span>
                <span class="halchal-nepse-stat__value"><?php echo !empty($index['low']) ? number_format((float) $index['low'], 2) : '—'; ?></span>
            </div>
            <div class="halchal-nepse-stat">
                <span class="halchal-nepse-stat__label">शीर्ष बढी</span>
                <span class="halchal-nepse-stat__value"><?php echo count($gainers); ?></span>
            </div>
            <div class="halchal-nepse-stat">
                <span class="halchal-nepse-stat__label">शीर्ष घटी</span>
                <span class="halchal-nepse-stat__value"><?php echo count($losers); ?></span>
            </div>
        </div>
    </div>

    <?php nepse_render_share_bar($nepseShare); ?>

    <div class="halchal-nepse-source">
        <span>स्रोत: <a href="https://www.nepalstock.com/" target="_blank" rel="noopener">Nepal Stock Exchange</a></span>
        <?php if ($syncedAt !== ''): ?>
        <span>अद्यावधिक: <?php echo htmlspecialchars($syncedAt, ENT_QUOTES, 'UTF-8'); ?> (नेपाल समय)</span>
        <?php endif; ?>
    </div>

    <div class="halchal-nepse-grid">
        <section class="halchal-nepse-panel halchal-nepse-panel--gainers">
            <div class="halchal-nepse-panel__head">
                <h2 class="halchal-nepse-panel__title">शीर्ष बढी</h2>
                <span class="halchal-nepse-panel__badge is-up">▲ बढी</span>
            </div>
            <?php $renderStockRows($gainers, 'आज शीर्ष बढी सूची उपलब्ध छैन। बजार बन्द वा डाटा अपडेट हुन बाँकी हुन सक्छ।'); ?>
        </section>
        <section class="halchal-nepse-panel halchal-nepse-panel--losers">
            <div class="halchal-nepse-panel__head">
                <h2 class="halchal-nepse-panel__title">शीर्ष घटी</h2>
                <span class="halchal-nepse-panel__badge is-down">▼ घटी</span>
            </div>
            <?php $renderStockRows($losers, 'आज शीर्ष घटी सूची उपलब्ध छैन।'); ?>
        </section>
    </div>

    <p class="halchal-nepse-note">नोट: यो जानकारी सार्वजनिक API बाट स्वचालित रूपमा लिइन्छ। लगानी निर्णय गर्नु अघि आधिकारिक NEPSE वा दलालसँग पुष्टि गर्नुहोस्।</p>
</div>
