<?php
require_once __DIR__ . '/system/application_top.php';
if (!$obj->isGoldSilverFrontendEnabled()) {
    header('Location: ' . rtrim(SITE_URL, '/') . '/index.php', true, 302);
    exit;
}

$thePage = 'gold-silver';
$obj->ensureMetalRatesTable();

if ($obj->isGoldSilverAutoSyncEnabled()) {
    $obj->maybeRunGoldSilverAutoSyncOnAdmin();
}

$tz = new DateTimeZone('Asia/Kathmandu');
$today = (new DateTime('now', $tz))->format('Y-m-d');
$filterDate = isset($_GET['date']) ? trim((string) $_GET['date']) : $today;
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterDate)) {
    $filterDate = $today;
}
if ($filterDate > $today) {
    $filterDate = $today;
}

$row = $obj->getMetalRatesForDisplayDate($filterDate);
$hasData = is_array($row) && (int) $row['fine_gold_tola'] > 0;
$metalIsHistorical = $hasData && isset($row['rate_date']) && $row['rate_date'] !== $filterDate;
$metalDisplayDate = $filterDate;

$chartMetric = isset($_GET['chart']) ? trim((string) $_GET['chart']) : 'fine_tola';
$chartOptions = $obj->getMetalRatesChartMetricOptions();
if (!isset($chartOptions[$chartMetric])) {
    $chartMetric = 'fine_tola';
}
$metalChartMetric = $chartMetric;
$metalChartSeries = $hasData ? $obj->getMetalRatesChartSeries($chartMetric, 45) : array();

$metalPageUrl = rtrim(SITE_URL, '/') . '/gold-silver.php';
$metalSettings = $obj->getSiteSettings();
$metalOgMeta = null;
$metalRatesPublic = null;
if ($hasData) {
    require_once __DIR__ . '/inc/gold_silver/metal_chart.php';
    $metalRatesPublic = $obj->metalRatesRowToPublicArray($row);
    $metalOgMeta = metal_build_og_meta($metalRatesPublic, $metalPageUrl, $metalDisplayDate);
}

include __DIR__ . '/inc/headerSec.php';
?>
<body>
<?php include __DIR__ . '/inc/header.php'; ?>
<link rel="stylesheet" href="<?php echo SITE_URL; ?>assets/css/gold-silver-rates.css?v=9">
<main id="main-content" class="site-section halchal-metal-page">
    <div class="container margin-top margin-bottom">
        <article class="module">
            <header>
                <h1>सुनचाँदी दर <span class="halchal-metal-title-en">GOLD / SILVER PRICE</span></h1>
            </header>
            <section>
                <?php if ($hasData):
                    $metalImages = $obj->getMetalRateImagesForPublic();
                    include __DIR__ . '/inc/gold_silver/rates_display.php';
                else: ?>
                    <div class="alert alert-warning halchal-metal-empty" role="alert">
                        <p><strong>दर अहिले उपलब्ध छैन।</strong></p>
                        <p>प्रणालीले FENEGOSIDA बाट मान्य दर प्राप्त गरेपछि मात्र यहाँ देखाइनेछ — गलत संख्या देखाइँदैन।</p>
                        <p class="mb-0 small">कृपया केही समयपछि पुनः प्रयास गर्नुहोस् वा <a href="https://fenegosida.org/" target="_blank" rel="noopener">आधिकारिक साइट</a> हेर्नुहोस्।</p>
                    </div>
                <?php endif; ?>
            </section>
        </article>
    </div>
</main>
<?php if ($hasData): ?>
<script>
(function () {
    var form = document.querySelector('[data-metal-filter-form]');
    if (!form) return;
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var input = form.querySelector('input[name="date"]');
        var d = input && input.value ? input.value : '';
        if (!d) return;
        var root = document.querySelector('[data-metal-rates-root]');
        if (root) root.classList.add('halchal-metal-loading');
        fetch('<?php echo rtrim(SITE_URL, '/'); ?>/ajax/gold-silver-rates.php?date=' + encodeURIComponent(d), { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data || !data.ok) {
                    alert(data && data.message ? data.message : 'दर लोड हुन सकेन।');
                    return;
                }
                var chart = new URLSearchParams(window.location.search).get('chart');
                var url = '<?php echo rtrim(SITE_URL, '/'); ?>/gold-silver.php?date=' + encodeURIComponent(data.rate_date);
                if (chart) url += '&chart=' + encodeURIComponent(chart);
                window.location.href = url;
            })
            .catch(function () { alert('दर लोड हुन सकेन।'); })
            .finally(function () {
                if (root) root.classList.remove('halchal-metal-loading');
            });
    });
})();
</script>
<?php endif; ?>
<?php include __DIR__ . '/inc/footer.php'; ?>
</body>
</html>
