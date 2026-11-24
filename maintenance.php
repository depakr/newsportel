<?php
define('HALCHAL_SKIP_MAINTENANCE', true);
require_once __DIR__ . '/system/application_top.php';

http_response_code(503);
header('Retry-After: 3600');

$title = $obj->getSiteSetting('maintenance_title', 'Site under maintenance');
$message = $obj->getSiteSetting('maintenance_message', 'We are performing scheduled updates. Please check back soon.');
$logo = $obj->getSiteSetting('site_logo', 'logo.png');
$logoUrl = IMAGE_URL . rawurlencode($logo);
$siteName = $obj->getSiteSetting('site_title', 'Halchal');
?>
<!DOCTYPE html>
<html lang="ne">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?> — <?php echo htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8'); ?></title>
    <link href="<?php echo CSS_URL; ?>bootstrap.min.css" rel="stylesheet">
    <link href="<?php echo CSS_URL; ?>halchal-error-pages.css?v=1" rel="stylesheet">
</head>
<body class="halchal-error-page halchal-maintenance-page">
    <main class="halchal-error-card">
        <img src="<?php echo htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="" class="halchal-error-logo" width="180" height="auto">
        <h1><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></h1>
        <p><?php echo nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8')); ?></p>
        <p class="halchal-error-meta"><a href="<?php echo htmlspecialchars(SITE_URL, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8'); ?></a></p>
    </main>
</body>
</html>
