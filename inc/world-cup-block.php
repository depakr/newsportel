<?php
if (!isset($obj) || !$obj->isWorldCupFrontendEnabled()) {
    return;
}
require_once __DIR__ . '/worldcup/worldcup_helpers.php';

$wc_ttl = max(30, min(300, (int) $obj->getSiteSetting('world_cup_cache_ttl', '60')));
$wc_pin = $obj->getSiteSetting('world_cup_pin_match_id', '');
// Use long TTL on first paint so homepage never waits on remote if cache exists; AJAX refreshes later.
$wc_data = wc_load_dataset(max($wc_ttl, 60), false);
$wc_games = isset($wc_data['games']) ? $wc_data['games'] : array();
$wc_featured = wc_pick_featured_game($wc_games, $wc_pin);
$wc_url = rtrim(SITE_URL, '/') . '/ajax/world-cup.php';
$wc_page = rtrim(SITE_URL, '/') . '/world-cup.php';
$wc_refresh = max(0, (int) $obj->getSiteSetting('world_cup_auto_refresh', '60'));

if (!$wc_featured) {
    return;
}

$wc_live = !empty($wc_featured['is_live']) && empty($wc_featured['finished']);
$wc_badge = $wc_featured['status_np'];
$wc_badge_cls = $wc_live ? 'is-live' : (!empty($wc_featured['finished']) ? 'is-finished' : 'is-upcoming');
$wc_meta_stage = $wc_featured['type_np'];
if ($wc_featured['group'] !== '') {
    $wc_meta_stage .= ' · समूह ' . $wc_featured['group'];
}
$wc_datetime = wc_format_match_datetime_np($wc_featured['local_date'], isset($wc_featured['venue_timezone']) ? $wc_featured['venue_timezone'] : null);
$wc_score = wc_score_line($wc_featured);
?>
<div class="halchal-wc-strip-wrap margin-top margin-bottom" data-wc-url="<?php echo htmlspecialchars($wc_url, ENT_QUOTES, 'UTF-8'); ?>" data-wc-refresh="<?php echo (int) $wc_refresh; ?>">
	<?php include __DIR__ . '/header-content-col-start.php'; ?>
	<div class="halchal-wc-strip" aria-live="polite" aria-atomic="true">
		<div class="halchal-wc-strip-top">
			<div class="halchal-wc-strip-brand">
				<span class="halchal-wc-strip-emoji" aria-hidden="true">⚽</span>
				<div class="halchal-wc-strip-brand-text">
					<strong class="halchal-wc-strip-title">फिफा विश्वकप २०२६</strong>
					<span class="halchal-wc-strip-meta-line">
						<span class="halchal-wc-strip-stage"><i class="fa fa-trophy"></i> <span class="val"><?php echo htmlspecialchars($wc_meta_stage, ENT_QUOTES, 'UTF-8'); ?></span></span>
						<?php if ($wc_datetime !== ''): ?>
						<span class="halchal-wc-strip-date"><i class="fa fa-clock-o"></i> <span class="val"><?php echo htmlspecialchars($wc_datetime, ENT_QUOTES, 'UTF-8'); ?></span></span>
						<?php endif; ?>
					</span>
				</div>
			</div>
			<div class="halchal-wc-strip-actions">
				<span class="halchal-wc-strip-badge halchal-wc-strip-badge--<?php echo htmlspecialchars($wc_badge_cls, ENT_QUOTES, 'UTF-8'); ?> halchal-wc-strip-status"><?php echo htmlspecialchars($wc_badge, ENT_QUOTES, 'UTF-8'); ?></span>
				<a class="halchal-wc-btn halchal-wc-btn--explore" href="<?php echo htmlspecialchars($wc_page, ENT_QUOTES, 'UTF-8'); ?>">
					<i class="fa fa-th-large" aria-hidden="true"></i> थप हेर्नुहोस्
				</a>
				<button type="button" class="halchal-wc-btn halchal-wc-btn--refresh halchal-wc-refresh-btn" aria-label="ताजा अपडेट">
					<i class="fa fa-refresh" aria-hidden="true"></i> ताजा अपडेट
				</button>
			</div>
		</div>

		<div class="halchal-wc-strip-match">
			<div class="halchal-wc-side halchal-wc-side--home">
				<img class="halchal-wc-home-flag" src="<?php echo htmlspecialchars($wc_featured['home_flag'], ENT_QUOTES, 'UTF-8'); ?>" alt="" width="36" height="27" loading="lazy"<?php echo $wc_featured['home_flag'] === '' ? ' style="display:none;"' : ''; ?>>
				<span class="halchal-wc-home-name"><?php echo htmlspecialchars($wc_featured['home_np'], ENT_QUOTES, 'UTF-8'); ?></span>
			</div>
			<div class="halchal-wc-mid">
				<span class="halchal-wc-score halchal-wc-score-line"><?php echo htmlspecialchars($wc_score, ENT_QUOTES, 'UTF-8'); ?></span>
			</div>
			<div class="halchal-wc-side halchal-wc-side--away">
				<span class="halchal-wc-away-name"><?php echo htmlspecialchars($wc_featured['away_np'], ENT_QUOTES, 'UTF-8'); ?></span>
				<img class="halchal-wc-away-flag" src="<?php echo htmlspecialchars($wc_featured['away_flag'], ENT_QUOTES, 'UTF-8'); ?>" alt="" width="36" height="27" loading="lazy"<?php echo $wc_featured['away_flag'] === '' ? ' style="display:none;"' : ''; ?>>
			</div>
		</div>

		<div class="halchal-wc-strip-bottom">
			<span class="halchal-wc-updated" aria-live="polite"></span>
		</div>
		<a class="halchal-wc-explore-bar" href="<?php echo htmlspecialchars($wc_page, ENT_QUOTES, 'UTF-8'); ?>">
			<i class="fa fa-th-large" aria-hidden="true"></i>
			<span>सबै खेल, समूह र नकआउट हेर्नुहोस्</span>
			<i class="fa fa-angle-right" aria-hidden="true"></i>
		</a>
	</div>
	<?php include __DIR__ . '/header-content-col-end.php'; ?>
</div>
