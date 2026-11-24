<?php
/**
 * Dynamic XML sitemap – uses SITE_URL and DB only (no static URLs).
 */
include __DIR__ . '/system/application_top.php';
header('Content-Type: application/xml; charset=utf-8');
header('X-Robots-Tag: noindex');
$base = rtrim(SITE_URL, '/');

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

echo '  <url><loc>' . htmlspecialchars($base . '/', ENT_XML1, 'UTF-8') . '</loc><changefreq>daily</changefreq><priority>1.0</priority></url>' . "\n";

try {
    $catRes = $obj->db->query("SELECT cat01id, cat01category, eng_title FROM " . NEWS_CAT . " WHERE status = 1 ORDER BY menu_order ASC, cat01id ASC");
    if ($catRes) {
        while ($row = $catRes->fetch(PDO::FETCH_ASSOC)) {
            $slug = !empty($row['eng_title']) ? str_replace(' ', '-', trim($row['eng_title'])) : str_replace(' ', '-', trim($row['cat01category']));
            $loc = $base . '/news-article/' . (int) $row['cat01id'] . '/' . $slug;
            echo '  <url><loc>' . htmlspecialchars($loc, ENT_XML1, 'UTF-8') . '</loc><changefreq>daily</changefreq><priority>0.9</priority></url>' . "\n";
        }
    }
} catch (Exception $e) {}

try {
    $newsRes = $obj->db->query("SELECT uin, posted_on, mytime FROM " . NEWS . " WHERE (n01draft = 0 OR n01draft = '0') ORDER BY mytime DESC LIMIT 500");
    if ($newsRes) {
        while ($row = $newsRes->fetch(PDO::FETCH_ASSOC)) {
            $loc = $base . '/news-details/' . (int) $row['uin'] . '/' . trim($row['posted_on']);
            $lastmod = !empty($row['mytime']) ? date('c', strtotime($row['mytime'])) : date('c', strtotime($row['posted_on']));
            echo '  <url><loc>' . htmlspecialchars($loc, ENT_XML1, 'UTF-8') . '</loc><lastmod>' . htmlspecialchars($lastmod, ENT_XML1, 'UTF-8') . '</lastmod><changefreq>weekly</changefreq><priority>0.8</priority></url>' . "\n";
        }
    }
} catch (Exception $e) {}

echo '</urlset>';
