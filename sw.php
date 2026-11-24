<?php
/**
 * Dynamic service worker (admin → PWA Settings).
 */
require __DIR__ . '/system/config.php';
require __DIR__ . '/system/database.php';
require __DIR__ . '/system/pwa_helpers.php';

header('Content-Type: application/javascript; charset=utf-8');
header('Service-Worker-Allowed: /');
header('Cache-Control: no-cache, no-store, must-revalidate');

$db = new DataBase();
$settings = array();
try {
    $stmt = $db->db->query("SELECT option_key, option_value FROM site_settings");
    if ($stmt) {
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $settings[$row['option_key']] = $row['option_value'];
        }
    }
} catch (Exception $e) {
}

$pwa = halchal_pwa_merge_settings($settings);
if (!isset($pwa['pwa_enabled']) || $pwa['pwa_enabled'] !== '1') {
    echo "// PWA disabled\n";
    exit;
}

echo halchal_pwa_build_sw_js($pwa);
