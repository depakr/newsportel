<?php
if (!isset($error_code)) {
    $error_code = 404;
}
if (!isset($error_title)) {
    $error_title = 'Error';
}
if (!isset($error_message)) {
    $error_message = '';
}
if (!isset($error_image)) {
    $error_image = '';
}
include __DIR__ . '/headerSec.php';
?>
<body class="halchal-error-page-wrap">
<?php include __DIR__ . '/header.php'; ?>
<main id="main-content" class="site-section">
    <div class="container">
        <div class="halchal-error-panel margin-top margin-bottom">
            <?php if ($error_image !== ''): ?>
            <img src="<?php echo htmlspecialchars($error_image, ENT_QUOTES, 'UTF-8'); ?>" alt="" class="halchal-error-illustration" width="320" height="auto" loading="lazy">
            <?php endif; ?>
            <p class="halchal-error-code"><?php echo (int) $error_code; ?></p>
            <h1 class="halchal-error-title"><?php echo htmlspecialchars($error_title, ENT_QUOTES, 'UTF-8'); ?></h1>
            <p class="halchal-error-text"><?php echo nl2br(htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8')); ?></p>
            <p class="margin-top">
                <a href="<?php echo htmlspecialchars(SITE_URL, ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-primary">गृहपृष्ठ / Home</a>
            </p>
        </div>
    </div>
</main>
<?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
