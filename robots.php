<?php
/**
 * Dynamic robots.txt – uses SITE_URL from config (no static URLs).
 */
require __DIR__ . '/system/config.php';
require __DIR__ . '/system/database.php';
$db = new DataBase();
$settings = array();
try {
    $stmt = $db->db->query("SELECT option_key, option_value FROM site_settings");
    if ($stmt) while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) $settings[$row['option_key']] = $row['option_value'];
} catch (Exception $e) {}
$base = rtrim(defined('SITE_URL') ? SITE_URL : '', '/');
if ($base === '') $base = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost') . dirname($_SERVER['SCRIPT_NAME'] ?? '');
header('Content-Type: text/plain; charset=utf-8');
echo "User-agent: *\n";
echo "Allow: /\n";
echo "Disallow: /admin-control/\n";
echo "Disallow: /ajax/\n";
echo "Disallow: /system/\n";
echo "Disallow: /classes/\n";
echo "Disallow: /uploads/users/\n";
echo "\nSitemap: " . $base . "/sitemap.xml\n";
