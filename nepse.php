<?php
require_once __DIR__ . '/system/application_top.php';
if (!$obj->isNepseFrontendEnabled()) {
    header('Location: ' . rtrim(SITE_URL, '/') . '/index.php', true, 302);
    exit;
}

$thePage = 'nepse';
require_once __DIR__ . '/inc/nepse/nepse_helpers.php';

$obj->deferFeatureAutoSync('nepse');

$nepseData = $obj->getNepseSnapshotForDisplay();
$hasData = is_array($nepseData) && !empty($nepseData['index']['value']);
$nepsePageUrl = rtrim(SITE_URL, '/') . '/nepse.php';
$nepseSettings = $obj->getSiteSettings();
$nepseOgMeta = null;
if ($hasData) {
    $nepseOgMeta = nepse_build_og_meta($nepseData, $nepsePageUrl, $nepseSettings);
}

include __DIR__ . '/inc/headerSec.php';
?>
<body>
<?php include __DIR__ . '/inc/header.php'; ?>
<link rel="stylesheet" href="<?php echo SITE_URL; ?>assets/css/halchal-nepse.css?v=4">
<main id="main-content" class="site-section halchal-nepse-page">
    <div class="container margin-top margin-bottom">
        <article class="module">
            <header>
                <h1>शेयर बजार <span class="halchal-nepse-title-en">NEPSE</span></h1>
            </header>
            <section>
                <?php if ($hasData):
                    $nepseSettings = $nepseSettings;
                    include __DIR__ . '/inc/nepse/nepse_display.php';
                else: ?>
                    <div class="alert alert-warning" role="alert">
                        <p><strong>NEPSE डाटा अहिले उपलब्ध छैन।</strong></p>
                        <p>बजार खुला हुँदा वा सिंक पछि यहाँ देखाइनेछ।</p>
                    </div>
                <?php endif; ?>
            </section>
        </article>
    </div>
</main>
<?php include __DIR__ . '/inc/footer.php'; ?>
</body>
</html>
