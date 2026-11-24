<?php
$thePage = 'shorts';
include 'inc/headerSec.php';
if (!isset($obj)) {
    header('Location: ' . SITE_URL);
    exit;
}
$shorts = $obj->getActiveShorts();
if (empty($shorts)) {
    $obj->redirect('index.php');
}
$index = isset($_GET['i']) ? (int) $_GET['i'] : 0;
if ($index < 0 || $index >= count($shorts)) {
    $index = 0;
}
$page_title = 'शर्टस् — ' . (isset($obj) ? $obj->getSiteSetting('site_title', '') : '');
$shorts_json = array();
foreach ($shorts as $s) {
    $shorts_json[] = array(
        'platform' => $s['platform'],
        'video_ref' => $s['video_ref'],
        'embed_url' => $s['embed_url'],
        'title' => $s['title'],
    );
}
?>
<body class="halchal-shorts-viewer-page">
	<a href="<?php echo htmlspecialchars(SITE_URL, ENT_QUOTES, 'UTF-8'); ?>" class="halchal-shorts-viewer-close" aria-label="बन्द गर्नुहोस्">&times;</a>
	<div class="halchal-shorts-viewer" id="halchal-shorts-viewer"
		data-index="<?php echo (int) $index; ?>"
		data-base-url="<?php echo htmlspecialchars(rtrim(SITE_URL, '/') . '/shorts-viewer/', ENT_QUOTES, 'UTF-8'); ?>">
		<div class="halchal-shorts-viewer-stage">
			<div class="halchal-shorts-viewer-frame" id="halchal-shorts-viewer-frame">
				<iframe id="halchal-shorts-iframe"
					title="Short video"
					allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
					allowfullscreen></iframe>
			</div>
			<p class="halchal-shorts-viewer-title" id="halchal-shorts-viewer-title"></p>
		</div>
		<div class="halchal-shorts-viewer-nav" aria-label="Navigate shorts">
			<button type="button" class="halchal-shorts-nav-btn halchal-shorts-nav-prev" id="halchal-shorts-prev" aria-label="अघिल्लो">
				<i class="fa fa-chevron-up" aria-hidden="true"></i>
			</button>
			<button type="button" class="halchal-shorts-nav-btn halchal-shorts-nav-next" id="halchal-shorts-next" aria-label="अर्को">
				<i class="fa fa-chevron-down" aria-hidden="true"></i>
			</button>
		</div>
		<p class="halchal-shorts-viewer-hint d-none d-md-block">माथि / तल swipe वा बटन थिच्नुहोस्</p>
	</div>
	<script>
	window.HALCHAL_SHORTS = <?php echo json_encode($shorts_json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
	window.HALCHAL_SHORTS_INDEX = <?php echo (int) $index; ?>;
	</script>
	<script src="<?php echo htmlspecialchars(JS_URL . 'halchal-shorts-viewer.js?v=2', ENT_QUOTES, 'UTF-8'); ?>"></script>
</body>
</html>
