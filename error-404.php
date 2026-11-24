<?php
define('HALCHAL_SKIP_MAINTENANCE', true);

/**
 * If Apache/LiteSpeed could not rewrite /news-details/ID/..., load the article directly.
 * Fixes Facebook "Bad Response Code 404" when ErrorDocument serves HTML but keeps status 404.
 */
$script = isset($_SERVER['SCRIPT_NAME']) ? basename((string) $_SERVER['SCRIPT_NAME']) : '';
$uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
if ($script === 'error-404.php' && !defined('HALCHAL_NEWS_404_RECOVERY') && preg_match('#/news-details(?:\.php)?/(\d+)#', $uri, $m)) {
    $articleId = (int) $m[1];
    if ($articleId > 0) {
        define('HALCHAL_NEWS_404_RECOVERY', true);
        $_GET['_Id'] = $articleId;
        require_once __DIR__ . '/system/application_top.php';
        $news = $obj->loadNewsForOgScrape($articleId);
        if ($news && is_array($news)) {
            $obj->forceHttpOkResponse();
            require __DIR__ . '/page-detail.php';
            exit;
        }
    }
}

require_once __DIR__ . '/system/application_top.php';
require_once __DIR__ . '/system/halchal_security.php';

http_response_code(404);
$err = Halchal_Security::getErrorPageContent($obj, 404);
$error_title = $err['title'];
$error_message = $err['message'];
$error_image = isset($err['image']) ? $err['image'] : '';
$error_code = 404;
$thePage = 'error';
include __DIR__ . '/inc/error-page-shell.php';
