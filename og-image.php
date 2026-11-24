<?php

/**
 * Legacy og-share/{id}.jpg — streams admin news thumbnail (no duplicate JPEG on disk).
 */

define('HALCHAL_SKIP_MAINTENANCE', true);
define('HALCHAL_LITE_REQUEST', true);
require_once __DIR__ . '/system/application_top.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    http_response_code(400);
    exit('Missing id');
}

$news = $obj->loadNewsForOgScrape($id);
if ($news && is_array($news) && $obj->streamNewsOgShareImage($news)) {
    exit;
}

if ($obj->streamShareFallbackImage()) {
    exit;
}

http_response_code(404);
exit('Image not available');
