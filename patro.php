<?php
require_once __DIR__ . '/system/application_top.php';
if (!$obj->isPatroFrontendEnabled()) {
    header('Location: ' . rtrim(SITE_URL, '/') . '/index.php', true, 302);
    exit;
}

$thePage = 'patro';
require_once __DIR__ . '/inc/calendar/calendar_helpers.php';

$obj->deferFeatureAutoSync('patro');

$patroData = $obj->getPatroForDisplay();
$hasData = is_array($patroData) && !empty($patroData['today_bs']);
$patroPageUrl = rtrim(SITE_URL, '/') . '/patro.php';
$patroSettings = $obj->getSiteSettings();
$patroOgMeta = null;
if ($hasData) {
    $patroOgMeta = patro_build_og_meta($patroData, $patroPageUrl, $patroSettings);
}

include __DIR__ . '/inc/headerSec.php';
?>
<body>
<?php include __DIR__ . '/inc/header.php'; ?>
<link rel="stylesheet" href="<?php echo SITE_URL; ?>assets/css/halchal-patro.css?v=4">
<main id="main-content" class="site-section halchal-patro-page">
    <div class="container margin-top margin-bottom">
        <article class="module">
            <header>
                <h1>नेपाली पात्रो <span class="halchal-patro-title-en">CALENDAR</span></h1>
            </header>
            <section>
                <?php if ($hasData):
                    $patroSettings = $patroSettings;
                    include __DIR__ . '/inc/calendar/calendar_display.php';
                else: ?>
                    <div class="alert alert-warning" role="alert">
                        <p><strong>पात्रो डाटा अहिले उपलब्ध छैन।</strong></p>
                    </div>
                <?php endif; ?>
            </section>
        </article>
    </div>
</main>
<?php include __DIR__ . '/inc/footer.php'; ?>
</body>
</html>
