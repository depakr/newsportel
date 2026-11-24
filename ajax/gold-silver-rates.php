<?php
require_once dirname(__DIR__) . '/system/application_top.php';
header('Content-Type: application/json; charset=UTF-8');

if (!$obj->isGoldSilverFrontendEnabled()) {
    http_response_code(403);
    echo json_encode(array('ok' => false, 'message' => 'Disabled'));
    exit;
}

$obj->ensureMetalRatesTable();
$tz = new DateTimeZone('Asia/Kathmandu');
$today = (new DateTime('now', $tz))->format('Y-m-d');
$date = isset($_GET['date']) ? trim((string) $_GET['date']) : $today;
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    echo json_encode(array('ok' => false, 'message' => 'Invalid date'));
    exit;
}
if ($date > $today) {
    $date = $today;
}

$exact = $obj->getMetalRatesForDate($date);
$row = $obj->getMetalRatesForDisplayDate($date);
if (!$row || (int) $row['fine_gold_tola'] <= 0) {
    echo json_encode(array('ok' => false, 'message' => 'No verified rates for this date.'));
    exit;
}

$public = $obj->metalRatesRowToPublicArray($row);
echo json_encode(array(
    'ok' => true,
    'rate_date' => $row['rate_date'],
    'requested_date' => $date,
    'is_historical' => $exact ? false : ($row['rate_date'] !== $date),
    'rates' => $public,
));
