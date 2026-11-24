<?php
$thePage = 'following';
include 'inc/headerSec.php';
$ids = isset($obj) ? $obj->parseInterestCategoryIdsFromCookie() : array();
$catNames = array();
if (!empty($ids) && isset($obj)) {
	foreach ($ids as $cid) {
		$row = $obj->getDataByField(NEWS_CAT, 'cat01id', $cid);
		if ($row && !empty($row['cat01category'])) {
			$catNames[$cid] = Functions::fixNepaliMojibake(stripslashes($row['cat01category']));
		}
	}
}
?>
	<body>
		<?php include 'inc/header.php'; ?>
		<main id="main-content" class="site-section">
			<div class="container">
				<div class="bg-white padding margin-top margin-bottom">
					<article class="module">
						<header>
							<h1>फलो गरिएका श्रेणी / Your interests</h1>
						</header>
						<section>
							<p class="text-muted">हामीले तपाईंले हेरेका समाचार श्रेणी सम्झिन्छौं र गृहपृष्ठमा <strong>तपाईंका लागि सिफारिस</strong> देखाउँछौं। यो जानकारी केवल तपाईंको ब्राउजरमा रहन्छ।</p>
							<?php if (empty($ids)): ?>
							<p>अहिले कुनै श्रेणी रेकर्ड छैन। समाचार श्रेणी वा लेखहरू हेर्नुहोस्।</p>
							<?php else: ?>
							<ul>
								<?php foreach ($ids as $cid):
									if (!isset($catNames[$cid])) continue;
									$slug = SITE_URL . 'news-article/' . $cid . '/';
								?>
								<li><a href="<?php echo htmlspecialchars($slug, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($catNames[$cid], ENT_QUOTES, 'UTF-8'); ?></a> <span class="text-muted">(ID <?php echo (int) $cid; ?>)</span></li>
								<?php endforeach; ?>
							</ul>
							<?php endif; ?>
							<p class="margin-top">
								<button type="button" class="btn btn-secondary" id="halchal-clear-interests">रुचि मेटाउनुहोस् / Clear interests</button>
								<a href="<?php echo SITE_URL; ?>" class="btn btn-link">गृहपृष्ठ</a>
							</p>
						</section>
					</article>
				</div>
			</div>
		</main>
		<?php include 'inc/footer.php'; ?>
		<script>
		document.getElementById('halchal-clear-interests') && document.getElementById('halchal-clear-interests').addEventListener('click', function() {
			if (window.halchalInterest) halchalInterest.clear();
			location.reload();
		});
		</script>
	</body>
</html>
