<?php
if (!isset($obj) || $obj->getSiteSetting('live_score_show', '0') !== '1') return;
$live_score_url = rtrim(SITE_URL, '/') . '/ajax/live-score.php';
?>
<div class="udaypost-live-score-wrap margin-top margin-bottom" style="display:none;" data-live-score-url="<?php echo htmlspecialchars($live_score_url, ENT_QUOTES, 'UTF-8'); ?>">
	<?php include __DIR__ . '/header-content-col-start.php'; ?>
	<div class="udaypost-live-score-card udaypost-live-score-card--advanced" style="display:none;" aria-live="polite" aria-atomic="true">
		<aside class="udaypost-live-score-brand" aria-hidden="false">
			<div class="udaypost-live-score-brand-logo-wrap">
				<img class="udaypost-live-score-series-logo" src="" alt="" width="72" height="72" style="display:none;">
				<span class="udaypost-live-score-format-badge" title="Format"></span>
			</div>
			<p class="udaypost-live-score-series"></p>
		</aside>
		<div class="udaypost-live-score-main">
			<div class="udaypost-live-score-header">
				<div class="udaypost-live-score-meta">
					<span class="udaypost-live-score-date"><i class="fa fa-clock-o" aria-hidden="true"></i> <span class="val"></span></span>
					<span class="udaypost-live-score-venue"><i class="fa fa-map-marker" aria-hidden="true"></i> <span class="val"></span></span>
				</div>
				<span class="udaypost-live-score-badge udaypost-live-score-badge--live" data-badge-live="LIVE" data-badge-finished="समाप्त" data-badge-upcoming="आगामी">LIVE</span>
			</div>
			<h3 class="udaypost-live-score-title visually-hidden"></h3>
			<div class="udaypost-live-score-teams">
				<div class="udaypost-live-score-team udaypost-live-score-team1">
					<img class="udaypost-live-score-flag" src="" alt="" width="48" height="48">
					<div class="udaypost-live-score-team-main">
						<span class="udaypost-live-score-team-name"></span>
						<span class="udaypost-live-score-scoreline">
							<span class="udaypost-live-score-runs"></span>
							<span class="udaypost-live-score-overs"></span>
						</span>
					</div>
				</div>
				<div class="udaypost-live-score-vs" aria-hidden="true">VS</div>
				<div class="udaypost-live-score-team udaypost-live-score-team2">
					<img class="udaypost-live-score-flag" src="" alt="" width="48" height="48">
					<div class="udaypost-live-score-team-main">
						<span class="udaypost-live-score-team-name"></span>
						<span class="udaypost-live-score-scoreline">
							<span class="udaypost-live-score-runs"></span>
							<span class="udaypost-live-score-overs"></span>
						</span>
					</div>
				</div>
			</div>
			<div class="udaypost-live-score-footer-row">
				<div class="udaypost-live-score-balls-wrap" style="display:none;">
					<span class="udaypost-live-score-balls-label">Overs <span class="udaypost-live-score-balls-overs"></span></span>
					<span class="udaypost-live-score-balls" aria-label="Recent balls"></span>
				</div>
				<div class="udaypost-live-score-summary" style="display:none;" role="status"></div>
				<button type="button" class="udaypost-live-score-refresh" aria-label="ताजा अपडेट">ताजा अपडेट</button>
			</div>
			<p class="udaypost-live-score-updated" aria-hidden="true"></p>
		</div>
	</div>
	<div class="udaypost-live-score-loading" style="display:none;" aria-hidden="true"></div>
	<div class="udaypost-live-score-error" style="display:none;"></div>
	<div class="udaypost-live-score-no-match" style="display:none;"></div>
	<?php include __DIR__ . '/header-content-col-end.php'; ?>
</div>
