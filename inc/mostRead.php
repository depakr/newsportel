<?php
if (!isset($obj)) {
    return;
}
$trending = $obj->getTrendingNewsByViews(8, 48);
if (empty($trending)) {
    return;
}
?>
<article class="module halchal-smart-feed-block margin-top">
	<header>
		<h2 class="halchal-smart-feed-title"><i class="fa fa-line-chart text-danger"></i> आज धेरै पढिएको</h2>
		<p class="text-muted small halchal-smart-feed-hint">पछिल्लो ४८ घण्टामा धेरै पटक हेरिएका समाचार</p>
	</header>
	<section>
		<ul class="news-title-list halchal-smart-feed-list margin-top">
			<?php foreach ($trending as $t):
				$url = SITE_URL . 'news-details/' . $t['uin'] . '/' . $t['posted_on'];
			?>
			<li>
				<a href="<?php echo htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($t['title'], ENT_QUOTES, 'UTF-8'); ?></a>
				<span class="halchal-view-pill" title="Views"><?php echo (int) $t['view']; ?></span>
			</li>
			<?php endforeach; ?>
		</ul>
	</section>
</article>
