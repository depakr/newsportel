<?php
/**
 * RSS items HTML fragment for AJAX load more.
 */
require_once __DIR__ . '/system/application_top.php';
require_once __DIR__ . '/inc/rss/rss_helpers.php';

$offset = isset($_GET['offset']) ? max(0, (int) $_GET['offset']) : 0;
$limit = isset($_GET['limit']) ? min(100, max(1, (int) $_GET['limit'])) : 8;
$feedId = isset($_GET['feed_id']) ? max(0, (int) $_GET['feed_id']) : 0;
$feedFilter = $feedId > 0 ? $feedId : null;

$rssData = $obj->getRssFeedItemsPaginated($offset, $limit, $feedFilter);
header('Content-Type: text/html; charset=UTF-8');
rss_render_items($rssData['items']);
