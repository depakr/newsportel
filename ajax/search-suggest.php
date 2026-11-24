<?php
ob_start();
if (file_exists('../system/application_top.php')) {
    include '../system/application_top.php';
}

header('Content-Type: application/json; charset=UTF-8');

if (ob_get_length()) {
    ob_clean();
}

$q = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
if ($q === '' || !isset($obj)) {
    echo json_encode(array('ok' => true, 'items' => array()));
    exit;
}

$rows = $obj->searchNewsBasic($q, 8, 0);
$items = array();
foreach ($rows as $row) {
    if (!isset($row['uin']) || !isset($row['posted_on']) || !isset($row['title'])) {
        continue;
    }
    $items[] = array(
        'title' => trim((string) $row['title']),
        'url' => SITE_URL . 'news-details/' . (int) $row['uin'] . '/' . $row['posted_on'],
    );
}

$payload = array('ok' => true, 'items' => $items);
$json = json_encode($payload);
if ($json === false) {
    $safeItems = array();
    foreach ($items as $item) {
        $safeItems[] = array(
            'title' => utf8_encode(utf8_decode((string) $item['title'])),
            'url' => (string) $item['url'],
        );
    }
    $json = json_encode(array('ok' => true, 'items' => $safeItems));
}

echo ($json !== false) ? $json : '{"ok":true,"items":[]}';
exit;
