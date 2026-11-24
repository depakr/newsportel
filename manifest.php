<?php
/**
 * Dynamic Web App Manifest (admin → PWA Settings).
 */
require __DIR__ . '/system/config.php';
require __DIR__ . '/system/database.php';
require __DIR__ . '/system/pwa_helpers.php';

header('Content-Type: application/manifest+json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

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
    http_response_code(404);
    echo json_encode(array('name' => 'PWA disabled'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$manifest = halchal_pwa_build_manifest($pwa, $settings);
echo json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
