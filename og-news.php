<?php
/**
 * Open Graph endpoint for Facebook / WhatsApp scrapers.
 * Humans are redirected to the full article page.
 *
 * Test: https://yoursite.com/og-news.php?id=123
 */
define('HALCHAL_SKIP_MAINTENANCE', true);
require_once __DIR__ . '/system/application_top.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    $id = $obj->resolveNewsArticleIdFromRequest();
}
if ($id <= 0) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Not found';
    exit;
}

$news = $obj->loadNewsForPublicPage($id);
if (!$news) {
    $alt = $obj->getNews($id);
    if ($alt && is_array($alt) && (int) $alt['n01draft'] !== 1) {
        $news = $alt;
    }
}
if (!$news || !is_array($news)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Not found';
    exit;
}

if (!$obj->isSocialPreviewCrawler()) {
    header('Location: ' . $obj->buildNewsPublicUrl($news), true, 302);
    exit;
}

$obj->renderMinimalNewsOgPage($news);
