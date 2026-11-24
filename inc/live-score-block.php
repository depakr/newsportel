<?php
if (!isset($obj) || $obj->getSiteSetting('live_score_show', '0') !== '1') return;
$live_score_url = rtrim(SITE_URL, '/') . '/ajax/live-score.php';
?>
<div class="udaypost-live-score-wrap margin-top margin-bottom" style="display:none;" data-live-score-url="<?php echo htmlspecialchars($live_score_url, ENT_QUOTES, 'UTF-8'); ?>">
	<?php include __DIR__ . '/header-content-col-start.php'; ?>
	<div class="udaypost-live-score-card" style="display:none;" aria-live="polite" aria-atomic="true">
		<div class="udaypost-live-score-header">
			<div class="udaypost-live-score-header-top">
				<h3 class="udaypost-live-score-title"></h3>
				<span class="udaypost-live-score-badge udaypost-live-score-badge--live" data-badge-live="LIVE" data-badge-finished="Finished">LIVE</span>
			</div>
			<div class="udaypost-live-score-meta">
				<span class="udaypost-live-score-date"><i class="fa fa-clock-o"></i> <span class="val"></span></span>
				<span class="udaypost-live-score-venue"><i class="fa fa-map-marker"></i> <span class="val"></span></span>
			</div>
		</div>
		<div class="udaypost-live-score-teams">
			<div class="udaypost-live-score-team udaypost-live-score-team1">
				<img class="udaypost-live-score-flag" src="" alt="" width="28" height="21">
				<div class="udaypost-live-score-team-main">
					<span class="udaypost-live-score-team-name"></span>
					<span class="udaypost-live-score-scoreline">
						<span class="udaypost-live-score-runs"></span>
						<span class="udaypost-live-score-overs"></span>
					</span>
				</div>
			</div>
			<div class="udaypost-live-score-vs">VS</div>
			<div class="udaypost-live-score-team udaypost-live-score-team2">
				<img class="udaypost-live-score-flag" src="" alt="" width="28" height="21">
				<div class="udaypost-live-score-team-main">
					<span class="udaypost-live-score-team-name"></span>
					<span class="udaypost-live-score-scoreline">
						<span class="udaypost-live-score-runs"></span>
						<span class="udaypost-live-score-overs"></span>
					</span>
				</div>
			</div>
			<button type="button" class="udaypost-live-score-refresh" aria-label="ताजा अपडेट">ताजा अपडेट</button>
		</div>
		<div class="udaypost-live-score-result">
			<div class="udaypost-live-score-summary" style="display:none;" role="status"></div>
			<p class="udaypost-live-score-updated" aria-hidden="true"></p>
		</div>
	</div>
	<div class="udaypost-live-score-loading" style="display:none;" aria-hidden="true"></div>
	<div class="udaypost-live-score-error" style="display:none;"></div>
	<div class="udaypost-live-score-no-match" style="display:none;"></div>
	<?php include __DIR__ . '/header-content-col-end.php'; ?>
</div>
