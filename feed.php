<?php
/**
 * RSS 2.0 feed – latest news from this site (n01news).
 * URL: SITE_URL/feed.php or SITE_URL/rss.xml (via .htaccess)
 */
require_once __DIR__ . '/system/config.php';
require_once __DIR__ . '/system/database.php';
require_once __DIR__ . '/system/function.php';

$obj = new Functions();
$settings = $obj->getSiteSettings();
$siteTitle = !empty($settings['site_title']) ? $settings['site_title'] : 'Halchal News';
$siteDesc = !empty($settings['meta_description']) ? $settings['meta_description'] : 'Latest news from Halchal';
$channelLink = rtrim(SITE_URL, '/');
$feedLink = $channelLink . '/feed.php';

$cond = array('n01draft' => 0, 'scheduled' => 0);
$result = $obj->select(NEWS, 'uin, n01title, n01desc, posted_on, mytime', $cond, array('mytime' => 'DESC'), array(0, 50));
$items = $result ? $result->fetchAll(PDO::FETCH_ASSOC) : array();

/** Decode HTML entities so we don't double-encode in XML (e.g. &nbsp; -> real space, then only & < > encoded). */
$rssDecode = function($s) {
    $s = (string) $s;
    if ($s === '') return '';
    return html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
};
header('Content-Type: application/rss+xml; charset=UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
<channel>
    <title><?php echo htmlspecialchars($rssDecode($siteTitle), ENT_XML1, 'UTF-8'); ?></title>
    <link><?php echo htmlspecialchars($channelLink, ENT_XML1, 'UTF-8'); ?></link>
    <description><?php echo htmlspecialchars($rssDecode($siteDesc), ENT_XML1, 'UTF-8'); ?></description>
    <language>ne</language>
    <lastBuildDate><?php echo date('r'); ?></lastBuildDate>
    <atom:link href="<?php echo htmlspecialchars($feedLink, ENT_XML1, 'UTF-8'); ?>" rel="self" type="application/rss+xml"/>
<?php foreach ($items as $row):
    $link = $channelLink . '/news-details/' . (int)$row['uin'] . '/' . $row['posted_on'];
    $title = Functions::fixNepaliMojibake(stripslashes($row['n01title']));
    $desc = Functions::fixNepaliMojibake(stripslashes($row['n01desc']));
    $title = $rssDecode($title);
    $desc = $rssDecode(strip_tags($desc));
    $pubDate = !empty($row['posted_on']) ? date('r', strtotime($row['posted_on'])) : date('r', strtotime($row['mytime']));
    $guid = $channelLink . '/news/' . (int)$row['uin'];
?>
    <item>
        <title><?php echo htmlspecialchars($title, ENT_XML1, 'UTF-8'); ?></title>
        <link><?php echo htmlspecialchars($link, ENT_XML1, 'UTF-8'); ?></link>
        <description><?php echo htmlspecialchars($desc, ENT_XML1, 'UTF-8'); ?></description>
        <pubDate><?php echo $pubDate; ?></pubDate>
        <guid isPermaLink="true"><?php echo htmlspecialchars($guid, ENT_XML1, 'UTF-8'); ?></guid>
    </item>
<?php endforeach; ?>
</channel>
</rss>
