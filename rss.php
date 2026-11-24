<?php
/**
 * RSS hub — aggregated external feeds + site subscribe link.
 */
require_once __DIR__ . '/system/application_top.php';

$thePage = 'rss';
require_once __DIR__ . '/inc/rss/rss_helpers.php';

$obj->deferRssAutoFetch();

$rssSettings = $obj->getSiteSettings();
$rssSiteTitle = !empty($rssSettings['site_title']) ? $rssSettings['site_title'] : 'Halchal News';
$rssSourceId = isset($_GET['source']) ? max(0, (int) $_GET['source']) : 0;
$rssFeeds = $obj->getRssFeeds(true);
$rssStats = $obj->getRssHubStats();
$feedFilter = $rssSourceId > 0 ? $rssSourceId : null;
$rssData = $obj->getRssFeedItemsPaginated(0, 10, $feedFilter);
$rssItems = $rssData['items'];
$rssTotal = $rssData['total'];
$rssOgMeta = rss_build_og_meta($rssStats, rss_page_url($rssSourceId), $rssSiteTitle);

include __DIR__ . '/inc/headerSec.php';
?>
<body>
<?php include __DIR__ . '/inc/header.php'; ?>
<link rel="stylesheet" href="<?php echo SITE_URL; ?>assets/css/halchal-rss.css?v=1">
<main id="main-content" class="site-section halchal-rss-page">
    <div class="container margin-top margin-bottom">
        <article class="module">
            <header>
                <h1>RSS Feed <span class="halchal-rss-title-en">समाचार फिड</span></h1>
            </header>
            <section>
                <?php
                include __DIR__ . '/inc/rss/rss_display.php';
                ?>
            </section>
        </article>
    </div>
</main>
<?php include __DIR__ . '/inc/footer.php'; ?>
<script>window.HALCHAL_RSS_LOAD_URL = <?php echo json_encode(rtrim(SITE_URL, '/') . '/rss-load.php'); ?>;</script>
<script src="<?php echo SITE_URL; ?>assets/js/halchal-rss.js?v=1"></script>
</body>
</html>
