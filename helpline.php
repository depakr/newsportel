<?php
require_once __DIR__ . '/system/application_top.php';
if (!$obj->isHelplineFrontendEnabled()) {
    header('Location: ' . rtrim(SITE_URL, '/') . '/index.php', true, 302);
    exit;
}

$thePage = 'helpline';
require_once __DIR__ . '/inc/helpline/helpline_helpers.php';

$obj->deferFeatureAutoSync('helpline');

$helplineData = $obj->getHelplineForDisplay();
$hasData = is_array($helplineData) && !empty($helplineData['categories']);
$helplinePageUrl = rtrim(SITE_URL, '/') . '/helpline.php';
$hlSettings = $obj->getSiteSettings();
$hlOgMeta = null;
if ($hasData) {
    $hlOgMeta = helpline_build_og_meta($helplineData, $helplinePageUrl, $hlSettings);
}

include __DIR__ . '/inc/headerSec.php';
?>
<body>
<?php include __DIR__ . '/inc/header.php'; ?>
<link rel="stylesheet" href="<?php echo SITE_URL; ?>assets/css/halchal-helpline.css?v=1">
<main id="main-content" class="site-section halchal-helpline-page">
    <div class="container margin-top margin-bottom">
        <article class="module">
            <header>
                <h1>आपतकालीन हेल्पलाइन <span class="halchal-helpline-title-en">Emergency Helplines</span></h1>
            </header>
            <section>
                <?php if ($hasData):
                    include __DIR__ . '/inc/helpline/helpline_display.php';
                else: ?>
                    <div class="alert alert-warning" role="alert">
                        <p><strong>हेल्पलाइन डाटा अहिले उपलब्ध छैन।</strong></p>
                        <p>Admin → Emergency Helplines → Sync now चलाउनुहोस्।</p>
                    </div>
                <?php endif; ?>
            </section>
        </article>
    </div>
</main>
<?php include __DIR__ . '/inc/footer.php'; ?>
</body>
</html>
