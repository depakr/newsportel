<?php
if ($previlage != 'All' && !in_array(1, $arr_prev)) {
    $obj->redirect('?page=404');
}

$feed_id = isset($_GET['feed_id']) ? (int) $_GET['feed_id'] : 0;

if ($feed_id > 0) {
    $res = $obj->fetchAndStoreRssFeed($feed_id);
    Page_finder::set_message('Fetched: ' . $res['stored'] . ' new item(s).', 'success');
    $obj->redirect('?page=rss-feeds');
} else {
    $feeds = $obj->getRssFeeds(true);
    $totalStored = 0;
    foreach ($feeds as $f) {
        $res = $obj->fetchAndStoreRssFeed($f['id']);
        $totalStored += $res['stored'];
    }
    Page_finder::set_message('Fetched all active feeds: ' . $totalStored . ' new item(s).', 'success');
    $obj->redirect('?page=rss-feed-items');
}
exit;
