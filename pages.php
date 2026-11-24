<?php
/**
 * Legacy pages/{id}/{slug} → static page by cat01id
 */
require_once __DIR__ . '/system/application_top.php';

$pid = (int) (isset($_GET['_Id']) ? $_GET['_Id'] : 0);
if ($pid < 1) {
    header('Location: ' . SITE_URL);
    exit;
}

$pages = $obj->getPage($pid);
if (!$pages || !is_array($pages)) {
    header('HTTP/1.0 404 Not Found');
    include __DIR__ . '/index.php';
    exit;
}

$thePage = 'about-us';
include __DIR__ . '/inc/headerSec.php';
?>
<body>
<?php include __DIR__ . '/inc/header.php'; ?>
<main id="main-content" class="site-section">
    <div class="container margin-top margin-bottom">
        <article class="module">
            <header><h1><?php echo htmlspecialchars(Functions::fixNepaliMojibake(stripslashes(isset($pages['cat01category']) ? $pages['cat01category'] : '')), ENT_QUOTES, 'UTF-8'); ?></h1></header>
            <section><?php echo stripslashes(isset($pages['p01desc']) ? $pages['p01desc'] : ''); ?></section>
        </article>
    </div>
</main>
<?php include __DIR__ . '/inc/footer.php'; ?>
</body>
</html>
