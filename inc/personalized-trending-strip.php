<?php
/**
 * Sidebar: "Recommended for you" (cookie interests). Not shown on the home page.
 */
if (!isset($obj)) {
    return;
}
if (isset($thePage) && $thePage === 'home') {
    return;
}
if ($obj->getSiteSetting('personalized_feed_enabled', '1') !== '1') {
    return;
}
$interestIds = $obj->parseInterestCategoryIdsFromCookie();
$recommended = !empty($interestIds) ? $obj->getRecommendedNewsForInterests($interestIds, 8) : array();
if (empty($recommended)) {
    return;
}
?>
<article class="module halchal-smart-feed-block margin-top">
	<header>
		<h2 class="halchal-smart-feed-title"><i class="fa fa-user-circle text-primary"></i> तपाईंका लागि सिफारिस</h2>
		<p class="text-muted small halchal-smart-feed-hint">तपाईंले हेरेका श्रेणीका आधारमा (यो उपकरणले गोप्य रूपमा मात्र रुचि सम्झिन्छ)</p>
	</header>
	<section>
		<ul class="news-title-list halchal-smart-feed-list margin-top">
			<?php foreach ($recommended as $r):
				$url = SITE_URL . 'news-details/' . $r['uin'] . '/' . $r['posted_on'];
			?>
			<li><a href="<?php echo htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($r['title'], ENT_QUOTES, 'UTF-8'); ?></a></li>
			<?php endforeach; ?>
		</ul>
		<p class="small margin-top"><a href="<?php echo htmlspecialchars(SITE_URL . 'following', ENT_QUOTES, 'UTF-8'); ?>" class="text-muted">श्रेणी फलो / रुचि बारे</a></p>
	</section>
</article>
