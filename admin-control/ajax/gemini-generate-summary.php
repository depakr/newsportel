<?php
/**
 * AJAX: Generate article summary via Google Gemini and save to news.gemini_summary.
 * POST: news_id
 * Returns JSON: { "success": true, "summary": "..." } or { "success": false, "error": "..." }
 */
header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/../../system/application_top.php';

$out = array('success' => false, 'error' => '', 'summary' => '');

if (!isset($_SESSION['authid'])) {
    $out['error'] = 'Not logged in';
    echo json_encode($out);
    exit;
}
$authid = $_SESSION['authid'];
$usrPrev = isset($usrPrev) ? $usrPrev : null;
$previlage = $usrPrev ? $usrPrev->checkPrevilage($authid) : '';
if ($previlage != 'All') {
    $out['error'] = 'Access denied';
    echo json_encode($out);
    exit;
}

$news_id = isset($_POST['news_id']) ? (int) $_POST['news_id'] : 0;
if ($news_id <= 0) {
    $out['error'] = 'Invalid news ID';
    echo json_encode($out);
    exit;
}

$api_key = $obj->getSiteSetting('gemini_api_key', '');
$enabled = $obj->getSiteSetting('gemini_enabled_posts', '0');
if ($enabled !== '1' || $api_key === '') {
    $out['error'] = 'Gemini is not enabled or API key is missing. Check Setting → Gemini Settings.';
    echo json_encode($out);
    exit;
}

$obj->ensureGeminiSummaryColumn();
$row = $obj->getDataByField(NEWS, 'uin', $news_id);
if (!$row || empty($row['n01title'])) {
    $out['error'] = 'Article not found';
    echo json_encode($out);
    exit;
}

$title = trim(strip_tags(stripslashes($row['n01title'])));
$body = trim(strip_tags(stripslashes(isset($row['n01desc']) ? $row['n01desc'] : '')));
$text = $title . "\n\n" . $body;
if (function_exists('mb_substr')) {
    $text = mb_substr($text, 0, 28000);
} else {
    $text = substr($text, 0, 28000);
}
if ($text === '') {
    $out['error'] = 'Article has no text to summarize';
    echo json_encode($out);
    exit;
}

$prompt = "Summarize the following article in the same language as the content (e.g. Nepali or English). " .
    "Return only bullet points, one per line. No extra heading or numbering. Keep each point concise.\n\n" . $text;

$payload = array(
    'contents' => array(
        array(
            'parts' => array(
                array('text' => $prompt)
            )
        )
    )
);

$models = array('gemini-2.0-flash', 'gemini-2.5-flash', 'gemini-1.5-flash', 'gemini-1.5-pro');
$response = false;
$http_code = 0;
$data = null;

foreach ($models as $model) {
    $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . $model . ':generateContent?key=' . urlencode($api_key);
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => array('Content-Type: application/json'),
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT => 60
    ));
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($response !== false && $http_code === 200) {
        $data = @json_decode($response, true);
        if (is_array($data) && !empty($data['candidates'][0]['content']['parts'][0]['text'])) {
            break;
        }
    }
    $data = @json_decode($response, true);
}

if ($response === false) {
    $out['error'] = 'Request to Gemini failed';
    echo json_encode($out);
    exit;
}

if ($http_code !== 200 || !is_array($data)) {
    $out['error'] = 'Gemini API error. Check your API key and quota.';
    if (is_array($data) && !empty($data['error']['message'])) {
        $out['error'] = $data['error']['message'];
    }
    echo json_encode($out);
    exit;
}

$summary = '';
if (!empty($data['candidates'][0]['content']['parts'][0]['text'])) {
    $summary = trim($data['candidates'][0]['content']['parts'][0]['text']);
}

if ($summary === '') {
    $out['error'] = 'Gemini returned no summary';
    echo json_encode($out);
    exit;
}

try {
    $obj->tbl = NEWS;
    $obj->val = array('gemini_summary' => $summary);
    $obj->cond = array('uin' => $news_id);
    $obj->update();
} catch (Exception $e) {
    $out['error'] = 'Failed to save summary';
    echo json_encode($out);
    exit;
}

$out['success'] = true;
$out['summary'] = $summary;
echo json_encode($out);
