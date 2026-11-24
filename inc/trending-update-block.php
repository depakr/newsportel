<?php
if (!isset($obj)) {
    return;
}
$trending_enabled = $obj->isTrendingTodayEnabled();
$update_enabled = $obj->isUpdateBannerEnabled();
$after_ad_enabled = $obj->isUpdateAfterAdEnabled();
$trending_in_header = !empty($GLOBALS['halchal_trending_in_header']);
if (!$update_enabled && !$after_ad_enabled) {
    return;
}

$tags = array();
$updates = array();
if ($trending_enabled && !$trending_in_header) {
    $tags_count = max(1, min(50, (int) $obj->getSiteSetting('trending_tags_count', '10')));
    $tags = $obj->getTrendingTagsFromNews($tags_count);
}
if ($update_enabled) {
    $posts_count = max(1, min(20, (int) $obj->getSiteSetting('update_posts_count', '5')));
    $updates = $obj->getRecentUpdatesForBanner($posts_count);
}
$after_ad_cat_id = $after_ad_enabled ? $obj->getUpdateAfterAdCategoryId() : 0;
$has_after_ad = $after_ad_cat_id > 0 && $obj->hasActiveAdvertisement((string) $after_ad_cat_id, array(0, 1));
$will_show_after_ad = $after_ad_enabled && ($has_after_ad || $obj->isUpdateAfterAdMandatory());
if (empty($updates) && !$will_show_after_ad) {
    return;
}

$trending_bg = $obj->getSiteSetting('trending_banner_bg', '');
$update_bg = $obj->getSiteSetting('update_banner_bg', '');
$trending_style = $trending_bg !== '' ? ' style="background:' . htmlspecialchars($trending_bg, ENT_QUOTES, 'UTF-8') . ';"' : '';
$update_banner_style = $update_bg !== '' ? ' style="background:' . htmlspecialchars($update_bg, ENT_QUOTES, 'UTF-8') . ';"' : '';
?>
<div class="trending-update-wrap container trending-update-wrap--below-header<?php echo (!$update_enabled || empty($updates)) ? ' trending-update-wrap--no-update' : ''; ?>">
	<div class="trending-update-inner">
		<?php if ($trending_enabled && !empty($tags) && !$trending_in_header): ?>
		<div class="trending-today"<?php echo $trending_style; ?>>
			<span class="trending-today-label">आजको चर्चामा</span>
			<span class="trending-today-sep">&gt;</span>
			<div class="trending-tags">
				<?php foreach ($tags as $tag): ?>
				<a href="<?php echo htmlspecialchars(SITE_URL . 'search?q=' . urlencode($tag), ENT_QUOTES, 'UTF-8'); ?>" class="trending-tag"><?php echo htmlspecialchars($tag, ENT_QUOTES, 'UTF-8'); ?></a>
				<?php endforeach; ?>
			</div>
		</div>
		<?php endif; ?>
		<?php if ($update_enabled && !empty($updates)): ?>
		<div class="update-banner-wrap">
			<div class="update-banner<?php echo $update_bg !== '' ? ' update-banner-has-bg' : ''; ?>" id="update-banner-<?php echo (int) mt_rand(1, 9999); ?>"<?php echo $update_banner_style; ?>>
				<span class="update-banner-label">अपडेट</span>
				<span class="update-banner-dot"></span>
				<div class="update-banner-slider">
					<?php foreach ($updates as $i => $u): ?>
					<div class="update-banner-slide<?php echo $i === 0 ? ' active' : ''; ?>" data-index="<?php echo $i; ?>">
						<a href="<?php echo htmlspecialchars($u['url'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($u['title'], ENT_QUOTES, 'UTF-8'); ?></a>
					</div>
					<?php endforeach; ?>
				</div>
				<div class="update-banner-controls">
					<button type="button" class="update-banner-prev" aria-label="Previous"><i class="fa fa-chevron-left"></i></button>
					<button type="button" class="update-banner-close" aria-label="Close banner"><i class="fa fa-times"></i></button>
				</div>
			</div>
			<?php if (count($updates) > 1): ?>
			<div class="update-banner-dots">
				<?php for ($i = 0; $i < count($updates); $i++): ?>
				<button type="button" class="update-banner-dot<?php echo $i === 0 ? ' active' : ''; ?>" data-index="<?php echo $i; ?>" aria-label="Slide <?php echo $i + 1; ?>"></button>
				<?php endfor; ?>
			</div>
			<?php endif; ?>
		</div>
		<?php endif; ?>
		<?php if ($after_ad_enabled): ?>
			<?php $obj->renderUpdateAfterAdBlock(); ?>
		<?php endif; ?>
	</div>
</div>
<?php if ($update_enabled && !empty($updates) && count($updates) > 1): ?>
<script>
(function() {
	var wrap = document.querySelector('.trending-update-wrap');
	if (!wrap) return;
	var banner = wrap.querySelector('.update-banner');
	var slides = wrap.querySelectorAll('.update-banner-slide');
	var dots = wrap.querySelectorAll('.update-banner-dots .update-banner-dot');
	var prev = wrap.querySelector('.update-banner-prev');
	var close = wrap.querySelector('.update-banner-close');
	var current = 0, total = slides.length, timer = null;
	function go(n) {
		current = (n + total) % total;
		slides.forEach(function(s, i) { s.classList.toggle('active', i === current); });
		dots.forEach(function(d, i) { d.classList.toggle('active', i === current); });
	}
	function next() { go(current + 1); }
	function startAuto() {
		clearInterval(timer);
		timer = setInterval(next, 5000);
	}
	if (prev) prev.addEventListener('click', function() { go(current - 1); startAuto(); });
	dots.forEach(function(d, i) { d.addEventListener('click', function() { go(i); startAuto(); }); });
	if (close && banner) close.addEventListener('click', function() { banner.style.display = 'none'; if (wrap.querySelector('.update-banner-dots')) wrap.querySelector('.update-banner-dots').style.display = 'none'; clearInterval(timer); });
	slides.forEach(function(s) { s.querySelector('a') && s.querySelector('a').addEventListener('focus', startAuto); });
	startAuto();
})();
</script>
<?php endif; ?>
