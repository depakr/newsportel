<?php
/**
 * आजको चर्चामा — tag strip directly below main navbar (homepage).
 */
if (!isset($obj) || !isset($thePage) || $thePage !== 'home' || !$obj->isTrendingTodayEnabled()) {
    return;
}
$tags_count = max(1, min(50, (int) $obj->getSiteSetting('trending_tags_count', '10')));
$tags = $obj->getTrendingTagsFromNews($tags_count);
if (empty($tags)) {
    return;
}
$GLOBALS['halchal_trending_in_header'] = true;
$trending_bg = $obj->getSiteSetting('trending_banner_bg', '');
$trending_style = $trending_bg !== '' ? ' style="background:' . htmlspecialchars($trending_bg, ENT_QUOTES, 'UTF-8') . ';"' : '';
?>
<div class="halchal-trending-today-wrap" role="region" aria-label="आजको चर्चामा">
	<?php include __DIR__ . '/header-content-col-start.php'; ?>
		<div class="halchal-trending-today"<?php echo $trending_style; ?>>
			<div class="halchal-header-strip-label">
				<span class="halchal-trending-today-label">आजको चर्चामा</span>
				<span class="halchal-trending-today-sep" aria-hidden="true">&gt;</span>
			</div>
			<div class="halchal-trending-today-tags">
				<?php foreach ($tags as $tag): ?>
				<a href="<?php echo htmlspecialchars(SITE_URL . 'search?q=' . urlencode($tag), ENT_QUOTES, 'UTF-8'); ?>" class="halchal-trending-today-tag"><?php echo htmlspecialchars($tag, ENT_QUOTES, 'UTF-8'); ?></a>
				<?php endforeach; ?>
			</div>
		</div>
	<?php include __DIR__ . '/header-content-col-end.php'; ?>
</div>
