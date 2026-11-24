<?php
/**
 * News article router — works with clean URLs and direct ?_Id= links (Facebook/crawlers).
 */
$id = 0;
if (isset($_GET['_Id'])) {
    $id = (int) $_GET['_Id'];
}
if ($id <= 0 && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
}
if ($id <= 0 && !empty($_SERVER['REQUEST_URI'])) {
    if (preg_match('#/news-details(?:\.php)?/(\d+)#', (string) $_SERVER['REQUEST_URI'], $m)) {
        $id = (int) $m[1];
    }
}
if ($id <= 0) {
    require __DIR__ . '/error-404.php';
    exit;
}
$_GET['_Id'] = $id;
define('HALCHAL_SKIP_MAINTENANCE', true);
require __DIR__ . '/page-detail.php';
