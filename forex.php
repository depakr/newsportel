<?php
require_once __DIR__ . '/system/application_top.php';
if (!$obj->isForexFrontendEnabled()) {
    header('Location: ' . rtrim(SITE_URL, '/') . '/index.php', true, 302);
    exit;
}

$thePage = 'forex';
$obj->ensureForexRatesTable();

$obj->deferFeatureAutoSync('forex');

require_once __DIR__ . '/inc/forex/forex_helpers.php';
require_once __DIR__ . '/inc/forex/forex_chart.php';

$tz = new DateTimeZone('Asia/Kathmandu');
$today = (new DateTime('now', $tz))->format('Y-m-d');
$filterDate = isset($_GET['date']) ? trim((string) $_GET['date']) : $today;
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterDate)) {
    $filterDate = $today;
}
if ($filterDate > $today) {
    $filterDate = $today;
}

$fxRow = $obj->getForexRatesForDisplayDate($filterDate);
$hasData = is_array($fxRow) && !empty($fxRow['rates']);
$fxIsHistorical = $hasData && isset($fxRow['rate_date']) && $fxRow['rate_date'] !== $filterDate;
$fxDisplayDate = $filterDate;

$chartIso = isset($_GET['currency']) ? strtoupper(trim((string) $_GET['currency'])) : 'INR';
$chartOptions = $hasData ? $obj->getForexChartCurrencyOptions($fxRow['rates']) : array();
if (!isset($chartOptions[$chartIso])) {
    $chartIso = 'INR';
}
$fxChartIso = $chartIso;
$fxChartSeries = $hasData ? $obj->getForexChartSeries($chartIso, 45) : array('buy' => array(), 'sell' => array());
$fxPrevByIso = $hasData ? $obj->getForexPreviousRatesMap($fxRow['rate_date']) : array();

$fxPageUrl = rtrim(SITE_URL, '/') . '/forex.php';
$fxSettings = $obj->getSiteSettings();
$fxOgMeta = null;
if ($hasData) {
    $fxOgMeta = fx_build_og_meta($fxRow, $fxPageUrl, $fxDisplayDate, $fxPrevByIso);
}

include __DIR__ . '/inc/headerSec.php';
?>
<body>
<?php include __DIR__ . '/inc/header.php'; ?>
<link rel="stylesheet" href="<?php echo SITE_URL; ?>assets/css/halchal-forex.css?v=8">
<main id="main-content" class="site-section halchal-forex-page">
    <div class="container margin-top margin-bottom">
        <article class="module">
            <header>
                <h1>विदेशी मुद्रा विनिमय दर <span class="halchal-fx-title-en">FOREX</span></h1>
            </header>
            <section>
                <?php if ($hasData):
                    $fxPublic = $fxRow;
                    $fxSettings = $fxSettings;
                    include __DIR__ . '/inc/forex/forex_display.php';
                else: ?>
                    <div class="alert alert-warning halchal-fx-empty" role="alert">
                        <p><strong>विनिमय दर अहिले उपलब्ध छैन।</strong></p>
                        <p>प्रणालीले नेपाल राष्ट्र बैंक (NRB) बाट दर प्राप्त गरेपछि यहाँ देखाइनेछ।</p>
                    </div>
                <?php endif; ?>
            </section>
        </article>
    </div>
</main>
<?php include __DIR__ . '/inc/footer.php'; ?>
</body>
</html>
