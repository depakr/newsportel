<?php
if (!isset($obj) || $obj->getSiteSetting('video_stories_show', '1') !== '1') {
    return;
}
$videos = $obj->getRecentVideoNews(4);
if (empty($videos)) {
    return;
}
?>
<div class="bg-light-gray padding margin-top margin-bottom no-padding-top">
	<article class="module margin-top halchal-video-stories-module">
		<header>
			<h2><span>भिडियो समाचार</span></h2>
		</header>
		<section>
			<div class="row halchal-video-stories-row">
				<?php foreach ($videos as $v):
					list($vy, $vm, $vd) = explode('-', $v['posted_on']);
					$v_day = isset($cal) ? $cal->eng_to_nep($vy, $vm, $vd) : array('year' => '', 'nmonth' => '', 'date' => '', 'day' => '');
					$yt_esc = htmlspecialchars($v['yt_code'], ENT_QUOTES, 'UTF-8');
				?>
				<div class="col-sm-6 col-md-3">
					<div class="box-news halchal-video-story-card margin-top">
						<figure>
							<a href="#" class="news-video-thumb-link" data-yt-code="<?php echo $yt_esc; ?>" title="<?php echo htmlspecialchars($v['title'], ENT_QUOTES, 'UTF-8'); ?>">
								<img src="<?php echo htmlspecialchars($v['thumb'], ENT_QUOTES, 'UTF-8'); ?>" alt="" class="news-video-thumb-img news-list-thumb-img" loading="lazy" width="320" height="180">
							</a>
						</figure>
						<h3>
							<a href="<?php echo htmlspecialchars($v['url'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($v['title'], ENT_QUOTES, 'UTF-8'); ?></a>
						</h3>
						<time pubdate datetime="<?php echo htmlspecialchars($v['posted_on'], ENT_QUOTES, 'UTF-8'); ?>" title="<?php echo htmlspecialchars($v['posted_on'], ENT_QUOTES, 'UTF-8'); ?>">
							<i class="fa fa-clock-o" aria-hidden="true"></i><?php
								echo htmlspecialchars(
									$obj->convertNepaliUnicode($v_day['year']) . ' ' . $v_day['nmonth'] . ' ' . $obj->prepare_Eng_to_Nep($v_day['date']) . ' ' . $v_day['day'],
									ENT_QUOTES,
									'UTF-8'
								);
							?>
						</time>
					</div>
				</div>
				<?php endforeach; ?>
			</div>
		</section>
	</article>
</div>
