<?php
if (!isset($obj)) return;
$liveList = $obj->getLiveNewsForSection(8);
if (!$liveList || $liveList->rowCount() === 0) return;
?>
<div id="live-section" class="live-section-block bg-light-gray padding margin-top margin-bottom" role="region" aria-labelledby="live-section-heading">
		<h2 id="live-section-heading" class="live-section-title">लाइभ समाचार</h2>
		<div class="row">
			<?php
			while ($row = $liveList->fetch(PDO::FETCH_ASSOC)):
				$cat = $obj->getDataByField(NEWS_CAT, 'cat01id', isset($row['n01type']) ? $row['n01type'] : 0);
				$catName = is_array($cat) && isset($cat['cat01category']) ? $cat['cat01category'] : '';
				$title = Functions::fixNepaliMojibake(stripslashes($row['n01title']));
				$url = SITE_URL . 'news-details/' . $row['uin'] . '/' . (isset($row['posted_on']) ? $row['posted_on'] : '');
			?>
			<div class="col-sm-6 col-md-3 live-section-item">
				<a href="<?php echo htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>" class="live-section-link">
					<span class="live-section-cat"><?php echo htmlspecialchars($catName, ENT_QUOTES, 'UTF-8'); ?></span>
					<span class="live-section-badge">LIVE</span>
					<h3 class="live-section-headline"><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></h3>
				</a>
			</div>
			<?php endwhile; ?>
		</div>
</div>
