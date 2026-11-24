<?php
require_once __DIR__ . '/system/application_top.php';
if (!$obj->isFuelFrontendEnabled()) {
    header('Location: ' . rtrim(SITE_URL, '/') . '/index.php', true, 302);
    exit;
}

$thePage = 'fuel-prices';
require_once __DIR__ . '/inc/fuel/fuel_helpers.php';

$obj->deferFeatureAutoSync('fuel');

$fuelData = $obj->getFuelRatesForDisplay();
$hasData = is_array($fuelData) && (!empty($fuelData['zones']) || !empty($fuelData['history']));
$fuelPageUrl = rtrim(SITE_URL, '/') . '/fuel-prices.php';
$fuelSettings = $obj->getSiteSettings();
$fuelZoneKey = isset($_GET['zone']) ? trim((string) $_GET['zone']) : 'c';
$fuelOgMeta = null;
if ($hasData) {
    $fuelOgMeta = fuel_build_og_meta($fuelData, $fuelPageUrl, $fuelZoneKey, $fuelSettings);
}

include __DIR__ . '/inc/headerSec.php';
?>
<body>
<?php include __DIR__ . '/inc/header.php'; ?>
<link rel="stylesheet" href="<?php echo SITE_URL; ?>assets/css/halchal-fuel.css?v=4">
<main id="main-content" class="site-section halchal-fuel-page">
    <div class="container margin-top margin-bottom">
        <article class="module">
            <header>
                <h1>इन्धन मूल्य <span class="halchal-fuel-title-en">PETROL / DIESEL / LPG</span></h1>
            </header>
            <section>
                <?php if ($hasData):
                    $fuelSettings = $fuelSettings;
                    include __DIR__ . '/inc/fuel/fuel_display.php';
                else: ?>
                    <div class="alert alert-warning" role="alert">
                        <p><strong>इन्धन मूल्य अहिले उपलब्ध छैन।</strong></p>
                        <p>प्रणालीले NOC बाट दर प्राप्त गरेपछि यहाँ देखाइनेछ।</p>
                    </div>
                <?php endif; ?>
            </section>
        </article>
    </div>
</main>
<?php include __DIR__ . '/inc/footer.php'; ?>
</body>
</html>
