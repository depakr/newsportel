<?php
if (!isset($obj) || $obj->getSiteSetting('youtube_shorts_show', '1') !== '1') {
    return;
}
$shorts = $obj->getActiveShorts();
if (empty($shorts)) {
    return;
}
$shorts_slides = array_chunk($shorts, 4);
?>
<div class="bg-light-gray padding margin-top margin-bottom no-padding-top" id="halchal-shorts">
	<article class="module margin-top halchal-shorts-module">
		<header>
			<h2 id="halchal-shorts-heading"><span>शर्टस्</span></h2>
		</header>
		<section class="halchal-shorts-section" aria-labelledby="halchal-shorts-heading">
			<div class="halchal-shorts-carousel-wrap">
				<button type="button" class="halchal-shorts-carousel-btn halchal-shorts-carousel-prev" aria-label="अघिल्लो">
					<i class="fa fa-chevron-left" aria-hidden="true"></i>
				</button>
				<div class="halchal-shorts-carousel-viewport">
					<div class="halchal-shorts-carousel-track" tabindex="0">
						<?php foreach ($shorts_slides as $slide): ?>
						<div class="halchal-shorts-slide">
							<?php foreach ($slide as $short): ?>
							<a href="<?php echo htmlspecialchars($short['viewer_url'], ENT_QUOTES, 'UTF-8'); ?>" class="halchal-shorts-card halchal-shorts-card--<?php echo htmlspecialchars($short['platform'], ENT_QUOTES, 'UTF-8'); ?>" data-short-index="<?php echo isset($short['index']) ? (int) $short['index'] : 0; ?>">
								<span class="halchal-shorts-card-media">
									<?php if ($short['thumb'] !== ''): ?>
									<img src="<?php echo htmlspecialchars($short['thumb'], ENT_QUOTES, 'UTF-8'); ?>" alt="" class="halchal-shorts-card-img" loading="lazy" width="180" height="320" onerror="this.classList.add('is-broken');">
									<?php endif; ?>
									<span class="halchal-shorts-card-placeholder<?php echo ($short['thumb'] === '') ? ' is-visible' : ''; ?>" aria-hidden="true">
										<?php if ($short['platform'] === 'tiktok'): ?>
										<i class="fa fa-music"></i>
										<?php elseif ($short['platform'] === 'facebook'): ?>
										<i class="fa fa-facebook"></i>
										<?php else: ?>
										<i class="fa fa-youtube-play"></i>
										<?php endif; ?>
									</span>
									<span class="halchal-shorts-card-play" aria-hidden="true"><i class="fa fa-play"></i></span>
									<span class="halchal-shorts-card-caption"><?php echo htmlspecialchars($short['title'], ENT_QUOTES, 'UTF-8'); ?></span>
								</span>
							</a>
							<?php endforeach; ?>
						</div>
						<?php endforeach; ?>
					</div>
				</div>
				<button type="button" class="halchal-shorts-carousel-btn halchal-shorts-carousel-next" aria-label="अर्को">
					<i class="fa fa-chevron-right" aria-hidden="true"></i>
				</button>
			</div>
		</section>
	</article>
</div>
<script src="<?php echo htmlspecialchars(JS_URL . 'halchal-shorts-carousel.js?v=3', ENT_QUOTES, 'UTF-8'); ?>"></script>
