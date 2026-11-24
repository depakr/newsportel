<?php
/**
 * Breaking-news ticker — directly above the main navbar.
 */
if (!isset($obj) || $obj->getSiteSetting('headline_ticker_show', '1') !== '1') {
    return;
}
$items = $obj->getHeadlineTickerItems(10);
if (empty($items)) {
    return;
}
?>
<div class="halchal-headline-ticker-wrap" role="region" aria-label="ताजा समाचार">
	<?php include __DIR__ . '/header-content-col-start.php'; ?>
		<div class="halchal-headline-ticker">
			<span class="halchal-headline-ticker-label">ताजा</span>
			<div class="halchal-headline-ticker-track">
				<div class="halchal-headline-ticker-scroll">
					<ul class="halchal-headline-ticker-list" aria-label="ताजा समाचार शीर्षक">
						<?php
						$ticker_items = array_merge($items, $items);
						foreach ($ticker_items as $item):
						?>
						<li>
							<a href="<?php echo htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8'); ?></a>
						</li>
						<?php endforeach; ?>
					</ul>
				</div>
			</div>
		</div>
	<?php include __DIR__ . '/header-content-col-end.php'; ?>
</div>
