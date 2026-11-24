<?php
require_once __DIR__ . '/system/application_top.php';
if (!$obj->isRashifalFrontendEnabled()) {
    header('Location: ' . rtrim(SITE_URL, '/') . '/index.php', true, 302);
    exit;
}

$thePage = 'rashifal';
require_once __DIR__ . '/inc/rashifal/rashifal_helpers.php';

$obj->deferFeatureAutoSync('rashifal');

$period = isset($_GET['tab']) ? trim((string) $_GET['tab']) : 'daily';
$period = rf_normalize_period($period);
$periods = rf_periods();
$rfData = rf_load_rashifal($period);
$rfItems = isset($rfData['items']) && is_array($rfData['items']) ? $rfData['items'] : array();
$rfTitle = isset($rfData['title']) ? trim((string) $rfData['title']) : '';
$rfHasData = count($rfItems) >= 6;
$pageUrl = rtrim(SITE_URL, '/') . '/rashifal.php';
$rfSettings = $obj->getSiteSettings();
$rfOgMeta = null;
if ($rfHasData && is_array($rfData)) {
    $rfOgMeta = rf_build_og_meta($rfData, $period, $pageUrl);
}

include __DIR__ . '/inc/headerSec.php';
?>
<body>
<?php include __DIR__ . '/inc/header.php'; ?>
<link rel="stylesheet" href="<?php echo SITE_URL; ?>assets/css/halchal-rashifal.css?v=16">
<main id="main-content" class="site-section halchal-rashifal-page">
    <div class="container margin-top margin-bottom">
        <article class="module">
            <header>
                <h1><?php
                $rfPageTitle = ($rfTitle !== '') ? $rfTitle : 'राशिफल';
                echo htmlspecialchars($rfPageTitle, ENT_QUOTES, 'UTF-8');
                ?></h1>
            </header>
            <section>
                <?php if ($rfHasData):
                    include __DIR__ . '/inc/rashifal/rashifal_display.php';
                else: ?>
                    <div class="alert alert-warning halchal-rf-empty" role="alert">
                        <p><strong>राशिफल अहिले उपलब्ध छैन।</strong></p>
                        <p>प्रणालीले Hamro Patro बाट डाटा प्राप्त गरेपछि यहाँ देखाइनेछ। कृपया केही समयपछि पुनः प्रयास गर्नुहोस्।</p>
                    </div>
                <?php endif; ?>
            </section>
        </article>
    </div>
</main>
<?php include __DIR__ . '/inc/footer.php'; ?>
</body>
</html>
