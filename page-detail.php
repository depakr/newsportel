<?php 
$thePage = 'newsDetails';
include __DIR__ . '/system/application_top.php';
$obj->ensureCategoryParentColumn();

$_news_id = $obj->resolveNewsArticleIdFromRequest();

// Facebook/Meta: serve minimal OG page immediately (HTTP 200, no full site HTML)
if ($obj->isSocialPreviewCrawler() && $_news_id > 0) {
    $news = $obj->loadNewsForOgScrape($_news_id);
    if ($news && $obj->serveNewsOgToCrawler($news)) {
        exit;
    }
}

if ($_news_id <= 0) {
    if (defined('HALCHAL_NEWS_404_RECOVERY')) {
        http_response_code(404);
        require_once __DIR__ . '/system/halchal_security.php';
        $err = Halchal_Security::getErrorPageContent($obj, 404);
        $error_title = $err['title'];
        $error_message = $err['message'];
        $error_image = isset($err['image']) ? $err['image'] : '';
        $error_code = 404;
        $thePage = 'error';
        include __DIR__ . '/inc/error-page-shell.php';
        exit;
    }
    require __DIR__ . '/error-404.php';
    exit;
}
$news = $obj->loadNewsForPublicPage($_news_id);
if (!$news || !is_array($news)) {
    $news = $obj->loadNewsForOgScrape($_news_id);
}
if (!$news || !is_array($news)) {
    if (defined('HALCHAL_NEWS_404_RECOVERY')) {
        http_response_code(404);
        require_once __DIR__ . '/system/halchal_security.php';
        $err = Halchal_Security::getErrorPageContent($obj, 404);
        $error_title = $err['title'];
        $error_message = $err['message'];
        $error_image = isset($err['image']) ? $err['image'] : '';
        $error_code = 404;
        $thePage = 'error';
        include __DIR__ . '/inc/error-page-shell.php';
        exit;
    }
    require __DIR__ . '/error-404.php';
    exit;
}
$obj->forceHttpOkResponse();
if ($obj->isSocialPreviewCrawler()) {
    if ($obj->serveNewsOgToCrawler($news)) {
        exit;
    }
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}
if (!$obj->isSocialPreviewCrawler()) {
    $news['view'] = $obj->recordNewsArticleView($_news_id);
}
include __DIR__ . '/inc/headerSec.php';
$Posted = $news['posted_on'];
$getTitle = $obj->getDataByField(NEWS_CAT, 'cat01id', $news['n01type']);
$author_uin = (int)(isset($news['author']) ? $news['author'] : 0);
// Author (Our team) is stored as u01user.uin; resolve to user row for byline
$author_user = ($author_uin > 0) ? $obj->getDataByField('u01user', 'uin', $author_uin) : null;
if (!$author_user && $author_uin > 0) {
    $author_legacy = $obj->getReporterInfo($author_uin);
    if ($author_legacy && is_array($author_legacy) && !empty($author_legacy['cat01category'])) {
        $author_user = array('u01fullname' => $author_legacy['cat01category'], 'u01image' => isset($author_legacy['u01image']) ? $author_legacy['u01image'] : '');
    }
}
$categoryName = $getTitle['cat01category'];
$breadcrumbCats = $obj->getCategoryBreadcrumb($news['n01type']);
$uploader = null;
if (!empty($news['user_id'])) {
    $uploader = $obj->getDataByField('u01user', 'uin', (int)$news['user_id']);
}
// Byline: show selected Author (Our team) when set, else show admin who posted
$byline_name = '';
$byline_image = '';
if ($author_user && is_array($author_user) && !empty($author_user['u01fullname'])) {
    $byline_name = Functions::fixNepaliMojibake($author_user['u01fullname']);
    if (!empty($author_user['u01image'])) $byline_image = $author_user['u01image'];
} elseif ($uploader && is_array($uploader) && !empty($uploader['u01fullname'])) {
    $byline_name = Functions::fixNepaliMojibake($uploader['u01fullname']);
    if (!empty($uploader['u01image'])) $byline_image = $uploader['u01image'];
}
list($year, $month, $day) = explode('-', $Posted);
$day_sec = ($cal->eng_to_nep($year, $month, $day));
$time_display = $obj->formatTimeNepali12($news['mytime'], false);
$feedback_enabled = $obj->getSiteSetting('feedback_enabled', '1');
$feedback_list = ($feedback_enabled === '1') ? $obj->getFeedbackForNews($news['uin']) : array();
$feedback_max_length = (int) $obj->getSiteSetting('feedback_max_length', '500');
if ($feedback_max_length <= 0) $feedback_max_length = 500;
$feedback_require_email = $obj->getSiteSetting('feedback_require_email', '1');
$news_uin = (int) $news['uin'];
$popup_ad = $obj->getPopupAd();
$reading_title = Functions::fixNepaliMojibake(stripslashes($news['n01title']));
$reading_subtitle = Functions::fixNepaliMojibake(stripslashes(isset($news['sub_title']) ? $news['sub_title'] : ''));
$reading_body_html = $obj->expandNewsContentShortcodes(stripslashes($news['n01desc']));
$reading_date_en = date('F j, Y', strtotime($Posted));
$reading_by_phrase = $byline_name !== '' ? ('By ' . $byline_name) : '';
$rm_react = $obj->getNewsReactions($news['uin']);
$rm_good = (int) $rm_react['good'];
$rm_bad = (int) $rm_react['bad'];
$rm_neutral = (int) $rm_react['neutral'];
$rm_angry = (int) $rm_react['angry'];
$rm_total = (int) $rm_react['total'];
$rm_pct = function ($c, $t) {
	if ($t <= 0) {
		return 0;
	}
	return (int) round(($c * 100) / $t);
};
$rm_good_pct = $rm_pct($rm_good, $rm_total);
$rm_bad_pct = $rm_pct($rm_bad, $rm_total);
$rm_neutral_pct = $rm_pct($rm_neutral, $rm_total);
$rm_angry_pct = $rm_pct($rm_angry, $rm_total);
$rm_voted = isset($_SESSION['news_reactions'][$news['uin']]);
?>
	<body>
		<?php include 'inc/header.php';?>
		<?php if (!empty($popup_ad)): ?>
		<div id="news-ad-popup-overlay" class="news-ad-popup-overlay" role="dialog" aria-modal="true" aria-label="Advertisement">
			<div class="news-ad-popup-box">
				<button type="button" class="news-ad-popup-close" aria-label="Skip / Close"><i class="fa fa-times"></i></button>
				<div class="news-ad-popup-content">
					<?php
					$popup_ad_url = $obj->getAdvertisementClickUrl($popup_ad);
					$popup_ad_title = $obj->getAdvertisementTitle($popup_ad);
					if ($popup_ad_url !== ''):
						$popup_title_attr = $popup_ad_title !== '' ? ' title="' . htmlspecialchars($popup_ad_title, ENT_QUOTES, 'UTF-8') . '"' : '';
					?>
					<a href="<?php echo htmlspecialchars($popup_ad_url, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $popup_title_attr; ?> target="_blank" rel="noopener sponsored">
					<?php endif; ?>
						<?php if (!empty($popup_ad['a01image'])): ?>
						<img src="<?php echo htmlspecialchars(UPLOADS . 'advertise/' . $popup_ad['a01image'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($popup_ad_title !== '' ? $popup_ad_title : 'Advertisement', ENT_QUOTES, 'UTF-8'); ?>">
						<?php else:
							echo isset($popup_ad['a01code']) ? html_entity_decode($popup_ad['a01code']) : '';
						endif; ?>
					<?php if ($popup_ad_url !== ''): ?>
					</a>
					<?php endif; ?>
				</div>
				<button type="button" class="news-ad-popup-skip">Skip / Close</button>
			</div>
		</div>
		<?php endif; ?>
		<!--Section Starts-->
		<main id="main-content" class="site-section">
			<div class="container">
				<nav aria-label="breadcrumb" class="breadcrumb-nav">
					<ol class="breadcrumb" style="background:transparent; padding:0;">
						<li class="breadcrumb-item"><a href="<?php echo SITE_URL; ?>">गृहपृष्ठ</a></li>
						<?php
						if (!empty($breadcrumbCats)) {
							$last = count($breadcrumbCats) - 1;
							foreach ($breadcrumbCats as $i => $cat) {
								$label = htmlspecialchars(Functions::fixNepaliMojibake($cat['cat01category']), ENT_QUOTES, 'UTF-8');
								$slug = str_replace(' ', '-', isset($cat['eng_title']) ? $cat['eng_title'] : '');
								$url = SITE_URL . 'news-article/' . (int)$cat['cat01id'] . '/' . $slug;
								if ($i < $last) {
									echo '<li class="breadcrumb-item"><a href="' . $url . '">' . $label . '</a></li>';
								} else {
									echo '<li class="breadcrumb-item active" aria-current="page">' . $label . '</li>';
								}
							}
						} else {
							echo '<li class="breadcrumb-item active" aria-current="page">' . htmlspecialchars(Functions::fixNepaliMojibake($categoryName), ENT_QUOTES, 'UTF-8') . '</li>';
						}
						?>
					</ol>
				</nav>
				<div class="bg-white padding margin-top margin-bottom no-padding-top">
					<div class="row">
						<div class="col-md-8">
							<article class="module module-detail margin-top">
								<header class="sr-only">
									<?php if (!empty($news['live_status'])): ?>
									<span class="live-section-badge">LIVE</span>
									<?php endif; ?>
								</header>
								<section>
									<?php if (!empty($news['live_status'])): ?>
									<span class="live-section-badge live-section-badge-inline">LIVE</span>
									<?php endif; ?>
									<?php
									$detail_ribbon = trim(stripslashes(isset($news['ribbon_news']) ? $news['ribbon_news'] : ''));
									if ($detail_ribbon !== ''):
									?>
									<div class="news-detail-ribbon-wrap text-center margin-bottom">
										<span class="ribbon"><?php echo htmlspecialchars(Functions::fixNepaliMojibake($detail_ribbon), ENT_QUOTES, 'UTF-8'); ?></span>
									</div>
									<?php endif; ?>
									<h1><?php echo htmlspecialchars($reading_title, ENT_QUOTES, 'UTF-8'); ?></h1>
									<?php
									$listen_body = strip_tags(str_replace(array("\r", "\n"), ' ', stripslashes($news['n01desc'])));
									$listen_text = Functions::fixNepaliMojibake($reading_title) . '। ' . Functions::fixNepaliMojibake($listen_body);
									if (function_exists('mb_substr')) {
										$listen_text = mb_substr($listen_text, 0, 4500) . (mb_strlen($listen_text) > 4500 ? '…' : '');
									} else {
										$listen_text = substr($listen_text, 0, 4500) . (strlen($listen_text) > 4500 ? '…' : '');
									}
									?>
									<script type="application/json" id="halchal-article-listen-data"><?php echo json_encode($listen_text, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?></script>
									<div class="halchal-article-tools" role="group" aria-label="Article tools">
										<button type="button" class="halchal-listen-btn halchal-article-tool-card halchal-article-tool-card--listen" id="halchal-listen-news" aria-label="Listen to this article"
											data-listen-from="halchal-article-listen-data">
											<span class="halchal-article-tool-icon" aria-hidden="true"><i class="fa fa-headphones"></i></span>
											<span class="halchal-article-tool-text">
												<strong class="halchal-listen-btn-label">सुन्नुहोस् / Listen</strong>
												<small class="halchal-listen-voice-hint">Browser speech</small>
											</span>
										</button>
										<button type="button" id="reading-mode-open" class="halchal-article-tool-card halchal-article-tool-card--read reading-mode-open-btn" aria-haspopup="dialog" aria-controls="reading-mode-modal">
											<span class="halchal-article-tool-icon reading-mode-glasses" aria-hidden="true"><i class="fa fa-book"></i></span>
											<span class="halchal-article-tool-text">
												<strong>Reading mode</strong>
												<small>Focus view · dark/light · font size</small>
											</span>
										</button>
									</div>
									<script>
									(function(){ if (window.halchalInterest && <?php echo (int) $news['n01type']; ?> > 0) {
										halchalInterest.add(<?php echo (int) $news['n01type']; ?>);
									}})();
									</script>
									<?php if ($reading_subtitle !== ''): ?>
									<h3><?php echo htmlspecialchars($reading_subtitle, ENT_QUOTES, 'UTF-8'); ?></h3>
									<?php endif; ?>
									<?php
									$body_text = strip_tags(stripslashes($news['n01desc']));
									$title_text = stripslashes(isset($news['n01title']) ? $news['n01title'] : '') . ' ' . stripslashes(isset($news['sub_title']) ? $news['sub_title'] : '');
									$full_text = $body_text . ' ' . $title_text;
									$parts = @preg_split('/\s+/u', $full_text, -1, PREG_SPLIT_NO_EMPTY);
									$parts = is_array($parts) ? $parts : array();
									$word_count = count($parts);
									$read_mins = $word_count > 0 ? max(1, (int) ceil($word_count / 200)) : 1;
									$view_count = isset($news['view']) ? (int) $news['view'] : 0;
									$share_count = isset($obj) ? $obj->getNewsShareCount($news['uin']) : 0;
									?>
									<div class="post-info post-meta-bar">
										<?php if ($byline_name !== ''): ?>
										<span class="post-meta-author">
											<?php if ($byline_image !== ''): ?>
												<img src="<?php echo SITE_URL; ?>uploads/users/thumbs/<?php echo htmlspecialchars($byline_image, ENT_QUOTES, 'UTF-8'); ?>" alt="" class="post-meta-author-avatar">
											<?php endif; ?>
											<strong class="post-meta-author-name"><?php echo htmlspecialchars(Functions::fixNepaliMojibake($byline_name), ENT_QUOTES, 'UTF-8'); ?></strong>
										</span>
										<span class="post-meta-sep">|</span>
										<?php endif; ?>
										<time pubdate datetime="<?php echo htmlspecialchars($Posted, ENT_QUOTES, 'UTF-8'); ?>"><i class="fa fa-clock-o"></i> <?php echo $obj->convertNepaliUnicode($day_sec['year']) . " " . $day_sec['nmonth'] . " " . $obj->prepare_Eng_to_Nep($day_sec['date']) . " " . $day_sec['day'] . ($time_display !== '' ? ' ' . $time_display : ''); ?> प्रकाशित</time>
										<span class="post-meta-sep">|</span>
										<span class="post-read-time"><i class="fa fa-book"></i> <?php echo $read_mins; ?> Mins Read</span>
										<span class="post-meta-sep">|</span>
										<span class="post-views"><i class="fa fa-eye"></i> <?php echo $view_count; ?> Views</span>
										<?php if ($feedback_enabled === '1'): ?>
										<span class="post-meta-sep">|</span>
										<a href="#feedback-block" class="post-meta-comments scroll-to-feedback"><i class="fa fa-comment-o"></i> प्रतिक्रिया</a>
										<?php endif; ?>
									</div>
									<?php
									$share = $obj->getNewsSocialShareData($news);
									?>
									<div class="news-share-bar" aria-label="Share this article" data-news-id="<?php echo (int) $news['uin']; ?>">
										<strong class="news-share-label">शेयर गर्नुहोस्</strong>
										<span class="news-share-total" id="news-share-count-display"><?php echo (int) $share_count; ?> Shares</span>
										<div class="news-share-btns">
											<a href="<?php echo htmlspecialchars($share['facebook'], ENT_QUOTES, 'UTF-8'); ?>" class="news-share-btn news-share-fb" target="_blank" rel="noopener noreferrer" title="Facebook मा शेयर गर्नुहोस्" data-track-share="1"><i class="fa fa-facebook"></i></a>
											<a href="<?php echo htmlspecialchars($share['twitter'], ENT_QUOTES, 'UTF-8'); ?>" class="news-share-btn news-share-twitter" target="_blank" rel="noopener noreferrer" title="Twitter मा शेयर गर्नुहोस्" data-track-share="1"><i class="fa fa-twitter"></i></a>
											<a href="<?php echo htmlspecialchars($share['whatsapp'], ENT_QUOTES, 'UTF-8'); ?>" class="news-share-btn news-share-whatsapp" target="_blank" rel="noopener noreferrer" title="WhatsApp मा शेयर गर्नुहोस्" data-track-share="1"><i class="fa fa-whatsapp"></i></a>
											<a href="<?php echo htmlspecialchars($share['linkedin'], ENT_QUOTES, 'UTF-8'); ?>" class="news-share-btn news-share-linkedin" target="_blank" rel="noopener noreferrer" title="LinkedIn मा शेयर गर्नुहोस्" data-track-share="1"><i class="fa fa-linkedin"></i></a>
											<button type="button" class="news-share-btn news-share-copy" data-url="<?php echo htmlspecialchars($share['url'], ENT_QUOTES, 'UTF-8'); ?>" title="लिंक कपि गर्नुहोस्" data-track-share="1"><i class="fa fa-link"></i></button>
										</div>
									</div>
									<?php
									$is_live = !empty($news['live_status']);
									if ($is_live):
										$live_video_url = $obj->getLiveVideoUrl($news['uin']);
										$live_embed_url = Functions::getLiveVideoEmbedUrl($live_video_url);
										$live_updates = $obj->getLiveNewsUpdates($news['uin']);
									?>
									<div class="live-news-block">
										<div class="live-news-badge">LIVE</div>
										<?php if ($live_embed_url !== ''): ?>
										<div class="embed-responsive embed-responsive-16by9 margin-bottom">
											<iframe class="embed-responsive-item" src="<?php echo htmlspecialchars($live_embed_url, ENT_QUOTES, 'UTF-8'); ?>" allowfullscreen></iframe>
										</div>
										<?php endif; ?>
										<?php if (!empty($live_updates)): ?>
										<div class="live-news-updates">
											<h4 class="live-news-updates-title">हालका अद्यावधिकहरू / Latest updates</h4>
											<ul class="live-news-timeline">
												<?php foreach ($live_updates as $u): ?>
												<li class="live-news-update-item">
													<time class="live-news-update-time"><?php echo htmlspecialchars($u['created_at'], ENT_QUOTES, 'UTF-8'); ?></time>
													<div class="live-news-update-text"><?php echo nl2br(htmlspecialchars($u['text'], ENT_QUOTES, 'UTF-8')); ?></div>
												</li>
												<?php endforeach; ?>
											</ul>
										</div>
										<?php endif; ?>
									</div>
									<?php endif; ?>
									<?php
									$yt_code_raw = isset($news['yt_code']) ? trim((string) $news['yt_code']) : '';
									$has_video = $yt_code_raw !== '';
									$has_image = !$has_video && isset($news['n01image']) && trim((string) $news['n01image']) !== '';
									$news_thumb_placeholder = $obj->getNewsThumbnailPlaceholderUrl();
									if ($has_video):
										$yt_code = $yt_code_raw;
										$yt_esc = htmlspecialchars($yt_code, ENT_QUOTES, 'UTF-8');
									?>
									<div class="embed-responsive embed-responsive-16by9 margin-bottom">
										<iframe class="embed-responsive-item" src="https://www.youtube.com/embed/<?php echo $yt_esc; ?>?rel=0" allowfullscreen></iframe>
									</div>
									<?php elseif ($has_image):
										$main_img_src = $obj->getNewsImageDisplayUrl($news['n01image'], 'full');
									?>
									<figure class="news-detail-image">
										<button type="button" class="news-detail-image-click" data-full-src="<?php echo htmlspecialchars($main_img_src, ENT_QUOTES, 'UTF-8'); ?>" aria-label="Open image">
											<img src="<?php echo htmlspecialchars($main_img_src, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars(strip_tags(stripslashes($news['n01title'])), ENT_QUOTES, 'UTF-8'); ?>" class="halchal-news-thumb" data-placeholder="<?php echo htmlspecialchars($news_thumb_placeholder, ENT_QUOTES, 'UTF-8'); ?>">
										</button>
									</figure>
									<?php endif; ?>

									<?php
									$gemini_summary = isset($news['gemini_summary']) ? trim(stripslashes($news['gemini_summary'])) : '';
									if ($gemini_summary !== ''):
										$gemini_summary = Functions::fixNepaliMojibake($gemini_summary);
										$gemini_lines = array_filter(array_map('trim', preg_split('/[\r\n]+/', $gemini_summary)));
										// Strip leading bullet/pointer chars so only the CSS triangle is used (one pointer)
										$gemini_lines = array_map(function ($line) {
											return trim(preg_replace('/^[\s\*\•\-\–\—▶●◦▪▸►‣⁃◦\x{25B6}\x{25B8}\x{23F5}\x{2022}\x{2023}]+/u', '', $line));
										}, $gemini_lines);
										$gemini_lines = array_filter($gemini_lines);
									?>
									<div class="news-summary-card">
										<h3 class="news-summary-card-title">TL;DR · छोटो सार</h3>
										<div class="news-summary-card-body">
											<?php if (!empty($gemini_lines)): ?>
											<ul class="news-summary-list">
												<?php foreach ($gemini_lines as $line): ?>
												<li><?php echo htmlspecialchars($line, ENT_QUOTES, 'UTF-8'); ?></li>
												<?php endforeach; ?>
											</ul>
											<?php else: ?>
											<p><?php echo nl2br(htmlspecialchars($gemini_summary, ENT_QUOTES, 'UTF-8')); ?></p>
											<?php endif; ?>
											<p class="news-summary-attribution">Powered by Google Gemini</p>
										</div>
									</div>
									<?php endif; ?>

									   <div class="news-detail-content"><?php echo $reading_body_html; ?></div>
									   <?php
									   $news_keywords = isset($news['keyword']) ? trim(stripslashes((string) $news['keyword'])) : '';
									   $news_tags_list = array_filter(array_map('trim', preg_split('/[\s,;|]+/u', $news_keywords, -1, PREG_SPLIT_NO_EMPTY)));
									   if (!empty($news_tags_list)): ?>
									   <div class="news-detail-tags margin-top">
									   	<span class="news-detail-tags-label">ट्यागहरू:</span>
									   	<?php foreach ($news_tags_list as $tag): ?>
									   		<a href="<?php echo htmlspecialchars(SITE_URL . 'search?q=' . urlencode($tag), ENT_QUOTES, 'UTF-8'); ?>" class="news-detail-tag"><?php echo htmlspecialchars(Functions::fixNepaliMojibake($tag), ENT_QUOTES, 'UTF-8'); ?></a>
									   	<?php endforeach; ?>
									   </div>
									   <?php endif; ?>
									   <?php
									   $good = $rm_good;
									   $bad = $rm_bad;
									   $neutral = $rm_neutral;
									   $angry = $rm_angry;
									   $total_react = $rm_total;
									   $good_pct = $rm_good_pct;
									   $bad_pct = $rm_bad_pct;
									   $neutral_pct = $rm_neutral_pct;
									   $angry_pct = $rm_angry_pct;
									   ?>
									   <div class="news-feeling-block">
									   	<p class="news-feeling-title">खबर पढेर तपाईलाई कस्तो महसुस भयो ?</p>
									   <div class="news-feeling-options" data-news-id="<?php echo (int) $news['uin']; ?>"<?php if ($rm_voted) echo ' data-voted="1"'; ?>>
									   		<button type="button" class="news-feel-btn" data-type="good"<?php if ($rm_voted) echo ' disabled'; ?>>
									   			<span class="news-feel-icon">👍</span>
									   			<span class="news-feel-label">मन पर्यो</span>
									   			<span class="news-feel-percent">(<?php echo $good_pct; ?>%)</span>
									   		</button>
									   		<button type="button" class="news-feel-btn" data-type="bad"<?php if ($rm_voted) echo ' disabled'; ?>>
									   			<span class="news-feel-icon">👎</span>
									   			<span class="news-feel-label">मन परेन</span>
									   			<span class="news-feel-percent">(<?php echo $bad_pct; ?>%)</span>
									   		</button>
									   		<button type="button" class="news-feel-btn" data-type="neutral"<?php if ($rm_voted) echo ' disabled'; ?>>
									   			<span class="news-feel-icon">➖</span>
									   			<span class="news-feel-label">तटस्थ</span>
									   			<span class="news-feel-percent">(<?php echo $neutral_pct; ?>%)</span>
									   		</button>
									   		<button type="button" class="news-feel-btn" data-type="angry"<?php if ($rm_voted) echo ' disabled'; ?>>
									   			<span class="news-feel-icon">😡</span>
									   			<span class="news-feel-label">रिस उठ्यो</span>
									   			<span class="news-feel-percent">(<?php echo $angry_pct; ?>%)</span>
									   		</button>
									   	</div>
									   	<p class="news-feeling-total"<?php if ($total_react <= 0) echo ' style="display:none;"'; ?>><?php if ($total_react > 0) echo 'जम्मा प्रतिक्रिया: ' . (int) $total_react; ?></p>
									   </div>
									
								</section>
							</article>
							<?php if ($feedback_enabled === '1'): ?>
							<article class="module margin-top" id="feedback-block">
								<header>
									<h2>प्रतिक्रिया दिनुहोस्</h2>
								</header>
								<section>
									<div class="feedback-form-wrap halchal-feedback-form-wrap margin-bottom">
										<form id="feedback-main-form" class="halchal-feedback-form" data-parent-id="0">
											<input type="hidden" name="news_id" value="<?php echo $news_uin; ?>">
											<input type="hidden" name="parent_id" value="0">
											<div class="mb-3">
												<label class="form-label halchal-feedback-label" for="feedback-name">नाम <span class="text-danger">*</span></label>
												<input type="text" class="form-control" id="feedback-name" name="author_name" required maxlength="255" placeholder="आफ्नो नाम" autocomplete="name">
											</div>
											<div class="mb-3">
												<label class="form-label halchal-feedback-label" for="feedback-email">इमेल <?php if ($feedback_require_email === '1') echo '<span class="text-danger">*</span>'; ?></label>
												<input type="email" class="form-control" id="feedback-email" name="author_email" <?php if ($feedback_require_email === '1') echo 'required'; ?> maxlength="255" placeholder="इमेल ठेगाना" autocomplete="email">
											</div>
											<div class="mb-3">
												<label class="form-label halchal-feedback-label" for="feedback-body">प्रतिक्रिया <span class="text-danger">*</span></label>
												<textarea class="form-control" id="feedback-body" name="body" required maxlength="<?php echo $feedback_max_length; ?>" rows="5" placeholder="आफ्नो प्रतिक्रिया लेख्नुहोस्"></textarea>
											</div>
											<div class="halchal-feedback-form-actions">
												<button type="submit" class="btn btn-primary halchal-feedback-submit">पेश गर्नुहोस्</button>
												<small class="halchal-feedback-char-count text-muted"><span id="feedback-char-count">0</span> / <?php echo $feedback_max_length; ?></small>
												<span id="feedback-main-msg" class="text-muted"></span>
											</div>
										</form>
									</div>
									<hr>
									<div id="feedback-list" class="feedback-comments-list">
										<?php
										foreach ($feedback_list as $fb):
											$fb_name = htmlspecialchars(Functions::fixNepaliMojibake($fb['author_name']), ENT_QUOTES, 'UTF-8');
											$fb_body = nl2br(htmlspecialchars(Functions::fixNepaliMojibake($fb['body']), ENT_QUOTES, 'UTF-8'));
											$fb_date = date('Y-m-d H:i', strtotime($fb['created_at']));
										?>
										<article class="feedback-comment feedback-item" data-id="<?php echo (int)$fb['id']; ?>">
											<header class="feedback-comment-meta">
												<span class="feedback-comment-author"><?php echo $fb_name; ?></span>
												<time class="feedback-comment-date" datetime="<?php echo date('c', strtotime($fb['created_at'])); ?>"><?php echo $fb_date; ?></time>
											</header>
											<div class="feedback-comment-body"><?php echo $fb_body; ?></div>
											<div class="feedback-reply-wrap">
												<button type="button" class="feedback-reply-btn feedback-reply-btn-link" data-parent-id="<?php echo (int)$fb['id']; ?>">जवाफ दिनुहोस्</button>
												<div class="feedback-reply-form" style="display:none;" data-parent-id="<?php echo (int)$fb['id']; ?>">
													<input type="hidden" name="news_id" value="<?php echo $news_uin; ?>">
													<input type="hidden" name="parent_id" value="<?php echo (int)$fb['id']; ?>">
													<input type="text" class="form-control form-control-sm" name="author_name" placeholder="नाम" required maxlength="255">
													<input type="email" class="form-control form-control-sm" name="author_email" placeholder="इमेल" <?php if ($feedback_require_email === '1') echo 'required'; ?> maxlength="255">
													<textarea class="form-control form-control-sm" name="body" rows="2" placeholder="जवाफ" required maxlength="<?php echo $feedback_max_length; ?>"></textarea>
													<button type="button" class="btn btn-sm btn-primary feedback-submit-reply">पेश गर्नुहोस्</button>
													<span class="reply-msg feedback-reply-msg"></span>
												</div>
											</div>
											<?php if (!empty($fb['replies'])): ?>
											<div class="feedback-replies">
												<?php foreach ($fb['replies'] as $rep):
													$rep_name = htmlspecialchars(Functions::fixNepaliMojibake($rep['author_name']), ENT_QUOTES, 'UTF-8');
													$rep_body = nl2br(htmlspecialchars(Functions::fixNepaliMojibake($rep['body']), ENT_QUOTES, 'UTF-8'));
													$rep_date = date('Y-m-d H:i', strtotime($rep['created_at']));
												?>
												<article class="feedback-comment feedback-item feedback-reply" data-id="<?php echo (int)$rep['id']; ?>">
													<header class="feedback-comment-meta">
														<span class="feedback-comment-author"><?php echo $rep_name; ?></span>
														<time class="feedback-comment-date" datetime="<?php echo date('c', strtotime($rep['created_at'])); ?>"><?php echo $rep_date; ?></time>
													</header>
													<div class="feedback-comment-body"><?php echo $rep_body; ?></div>
												</article>
												<?php endforeach; ?>
											</div>
											<?php endif; ?>
										</article>
										<?php endforeach; ?>
									</div>
									<?php if (empty($feedback_list)): ?>
									<p class="halchal-feedback-empty">अहिले सम्म कुनै प्रतिक्रिया छैन। पहिलो प्रतिक्रिया दिनुहोस्।</p>
									<?php endif; ?>
								</section>
							</article>
							<?php endif; ?>
						</div>
						<div class="col-md-4">
							<?php include'inc/popularNews.php';?>
							<?php include'inc/fb.php';?>
						</div>
					</div>
				</div>
			</div>
		</main>
		<div id="reading-mode-modal" class="reading-mode reading-mode--dark" style="--reading-font-scale:1;" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="reading-mode-heading">
			<div class="reading-mode-backdrop" tabindex="-1"></div>
			<div class="reading-mode-page-fill" aria-hidden="true"></div>
			<div class="reading-mode-toolbar" role="toolbar" aria-label="Reading options">
				<div class="reading-mode-toolbar-group reading-mode-toolbar-group--listen">
					<button type="button" class="halchal-listen-btn reading-mode-listen-btn" id="reading-mode-listen" aria-label="Listen to article"
						data-listen-from="halchal-article-listen-data">
						<i class="fa fa-headphones" aria-hidden="true"></i>
						<span class="halchal-listen-btn-label">सुन्नुहोस् / Listen</span>
					</button>
				</div>
				<span class="reading-mode-tool-sep reading-mode-tool-sep--group" aria-hidden="true"></span>
				<div class="reading-mode-toolbar-group reading-mode-toolbar-group--display">
				<button type="button" id="reading-mode-theme-toggle" class="reading-mode-tool-btn reading-mode-theme-squircle" aria-label="Switch to light mode" title="Light mode"><i class="fa fa-moon-o"></i></button>
				<span class="reading-mode-tool-sep" aria-hidden="true"></span>
				<button type="button" id="reading-mode-font-down" class="reading-mode-tool-btn reading-mode-tool-font" aria-label="Smaller text">A-</button>
				<button type="button" id="reading-mode-font-up" class="reading-mode-tool-btn reading-mode-tool-font" aria-label="Larger text">A+</button>
				<span class="reading-mode-tool-sep" aria-hidden="true"></span>
				<button type="button" class="reading-mode-tool-btn is-active" data-reading-align="left" aria-label="Align left"><i class="fa fa-align-left"></i></button>
				<button type="button" class="reading-mode-tool-btn" data-reading-align="center" aria-label="Align center"><i class="fa fa-align-center"></i></button>
				<button type="button" class="reading-mode-tool-btn" data-reading-align="right" aria-label="Align right"><i class="fa fa-align-right"></i></button>
				<button type="button" class="reading-mode-tool-btn" data-reading-align="justify" aria-label="Justify text"><i class="fa fa-align-justify"></i></button>
				<span class="reading-mode-tool-sep" aria-hidden="true"></span>
				</div>
				<span class="reading-mode-tool-sep reading-mode-tool-sep--group" aria-hidden="true"></span>
				<button type="button" id="reading-mode-close" class="reading-mode-tool-btn reading-mode-tool-close" aria-label="Close reading mode"><i class="fa fa-times"></i></button>
			</div>
			<div class="reading-mode-scroll">
				<article class="reading-mode-article">
					<h1 id="reading-mode-heading" class="reading-mode-title"><?php echo htmlspecialchars($reading_title, ENT_QUOTES, 'UTF-8'); ?></h1>
					<?php if ($reading_subtitle !== ''): ?>
					<p class="reading-mode-subtitle"><?php echo htmlspecialchars($reading_subtitle, ENT_QUOTES, 'UTF-8'); ?></p>
					<?php endif; ?>
					<p class="reading-mode-meta">
						<time datetime="<?php echo htmlspecialchars($Posted, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($reading_date_en, ENT_QUOTES, 'UTF-8'); ?></time>
						<?php if ($reading_by_phrase !== ''): ?>
						<span class="reading-mode-by"><?php echo htmlspecialchars($reading_by_phrase, ENT_QUOTES, 'UTF-8'); ?></span>
						<?php endif; ?>
					</p>
					<hr class="reading-mode-divider">
					<div id="reading-mode-text" class="reading-mode-text"><?php echo $reading_body_html; ?></div>
					<div class="reading-mode-feel-wrap">
						<p class="news-feeling-title">खबर पढेर तपाईलाई कस्तो महसुस भयो ?</p>
						<div class="news-feeling-options" data-news-id="<?php echo (int) $news['uin']; ?>"<?php if ($rm_voted) echo ' data-voted="1"'; ?>>
							<button type="button" class="news-feel-btn" data-type="good"<?php if ($rm_voted) echo ' disabled'; ?>>
								<span class="news-feel-icon">👍</span>
								<span class="news-feel-label">मन पर्यो</span>
								<span class="news-feel-percent">(<?php echo $rm_good_pct; ?>%)</span>
							</button>
							<button type="button" class="news-feel-btn" data-type="bad"<?php if ($rm_voted) echo ' disabled'; ?>>
								<span class="news-feel-icon">👎</span>
								<span class="news-feel-label">मन परेन</span>
								<span class="news-feel-percent">(<?php echo $rm_bad_pct; ?>%)</span>
							</button>
							<button type="button" class="news-feel-btn" data-type="neutral"<?php if ($rm_voted) echo ' disabled'; ?>>
								<span class="news-feel-icon">➖</span>
								<span class="news-feel-label">तटस्थ</span>
								<span class="news-feel-percent">(<?php echo $rm_neutral_pct; ?>%)</span>
							</button>
							<button type="button" class="news-feel-btn" data-type="angry"<?php if ($rm_voted) echo ' disabled'; ?>>
								<span class="news-feel-icon">😡</span>
								<span class="news-feel-label">रिस उठ्यो</span>
								<span class="news-feel-percent">(<?php echo $rm_angry_pct; ?>%)</span>
							</button>
						</div>
						<?php if ($rm_total > 0): ?>
						<p class="news-feeling-total">जम्मा प्रतिक्रिया: <?php echo $rm_total; ?></p>
						<?php else: ?>
						<p class="news-feeling-total" style="display:none;"></p>
						<?php endif; ?>
					</div>
				</article>
			</div>
		</div>
		<!--Section Ends-->
		<?php include 'inc/footer.php'; ?>
		<script src="<?php echo htmlspecialchars(JS_URL . 'reading-mode.js?v=4', ENT_QUOTES, 'UTF-8'); ?>"></script>
		<script>
		(function() {
			var newsId = document.querySelector('.news-share-bar') && document.querySelector('.news-share-bar').getAttribute('data-news-id');
			var countEl = document.getElementById('news-share-count-display');
			function recordShareAndUpdate() {
				if (!newsId) return;
				var xhr = new XMLHttpRequest();
				xhr.open('POST', '<?php echo SITE_URL; ?>ajax/news-share-count.php', true);
				xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
				xhr.onreadystatechange = function() {
					if (xhr.readyState === 4 && xhr.status === 200 && countEl) {
						try {
							var d = JSON.parse(xhr.responseText);
							if (d.success && typeof d.count !== 'undefined') countEl.textContent = d.count + ' Shares';
						} catch (e) {}
					}
				};
				xhr.send('news_id=' + encodeURIComponent(newsId));
			}
			var copyBtn = document.querySelector('.news-share-copy');
			if (copyBtn) copyBtn.addEventListener('click', function() {
				var url = this.getAttribute('data-url');
				var btn = this;
				if (url && navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText(url).then(function() {
						var t = btn.getAttribute('title');
						btn.setAttribute('title', 'कपि भयो!');
						btn.classList.add('news-share-copied');
						setTimeout(function() { btn.setAttribute('title', t); btn.classList.remove('news-share-copied'); }, 2000);
						recordShareAndUpdate();
					});
				} else if (url) {
					var inp = document.createElement('input'); inp.value = url; document.body.appendChild(inp); inp.select(); document.execCommand('copy'); document.body.removeChild(inp);
					btn.classList.add('news-share-copied');
					setTimeout(function() { btn.classList.remove('news-share-copied'); }, 2000);
					recordShareAndUpdate();
				}
			});
			[].forEach.call(document.querySelectorAll('.news-share-bar [data-track-share="1"]'), function(link) {
				link.addEventListener('click', function() { recordShareAndUpdate(); });
			});
		})();
		(function() {
			var baseUrl = '<?php echo rtrim(SITE_URL, "/"); ?>' + '/ajax/news-reaction.php';
			function updateFeelingBlocks(newsId, d) {
				var blocks = document.querySelectorAll('.news-feeling-options[data-news-id="' + newsId + '"]');
				blocks.forEach(function(block) {
					block.setAttribute('data-voted', '1');
					block.querySelectorAll('.news-feel-btn').forEach(function(b) {
						var t = b.getAttribute('data-type');
						var key = t + '_pct';
						if (typeof d[key] !== 'undefined') {
							var sp = b.querySelector('.news-feel-percent');
							if (sp) sp.textContent = '(' + d[key] + '%)';
						}
						b.disabled = true;
					});
				});
				document.querySelectorAll('.news-feeling-total').forEach(function(el) {
					if (typeof d.total !== 'undefined') {
						el.style.display = '';
						el.textContent = 'जम्मा प्रतिक्रिया: ' + d.total;
					}
				});
			}
			document.querySelectorAll('.news-feeling-options').forEach(function(block) {
				if (block.getAttribute('data-voted')) return;
				var newsId = block.getAttribute('data-news-id');
				if (!newsId) return;
				block.querySelectorAll('.news-feel-btn').forEach(function(btn) {
					btn.addEventListener('click', function() {
						var type = btn.getAttribute('data-type');
						if (!type) return;
						var xhr = new XMLHttpRequest();
						xhr.open('POST', baseUrl, true);
						xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
						xhr.onreadystatechange = function() {
							if (xhr.readyState !== 4) return;
							try {
								var d = JSON.parse(xhr.responseText);
								if (!d.success) return;
								updateFeelingBlocks(newsId, d);
							} catch (e) {}
						};
						xhr.send('news_id=' + encodeURIComponent(newsId) + '&type=' + encodeURIComponent(type));
					});
				});
			});
		})();
		(function() {
			var feedbackBlock = document.getElementById('feedback-block');
			if (!feedbackBlock) return;
			var newsId = <?php echo $news_uin; ?>;
			var maxLen = <?php echo $feedback_max_length; ?>;
			var requireEmail = <?php echo $feedback_require_email === '1' ? 'true' : 'false'; ?>;
			var submitUrl = '<?php echo rtrim(SITE_URL, "/"); ?>' + '/ajax/submit-feedback.php';
			function submitFeedback(data, msgEl, onSuccess) {
				var xhr = new XMLHttpRequest();
				xhr.open('POST', submitUrl, true);
				xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
				xhr.onreadystatechange = function() {
					if (xhr.readyState !== 4) return;
					var msg = '';
					try {
						var d = JSON.parse(xhr.responseText);
						msg = d.message || (d.success ? 'धन्यवाद।' : 'त्रुटि।');
						if (d.success && typeof onSuccess === 'function') onSuccess(d);
					} catch (e) { msg = 'त्रुटि।'; }
					if (msgEl) msgEl.textContent = msg;
				};
				var params = [];
				for (var k in data) if (data.hasOwnProperty(k)) params.push(encodeURIComponent(k) + '=' + encodeURIComponent(data[k]));
				xhr.send(params.join('&'));
			}
			function sendFeedbackPayload(data, msgEl, onSuccess) {
				if (window.halchalRecaptcha && window.halchalRecaptcha.onFeedback && typeof window.halchalRecaptchaGetToken === 'function') {
					window.halchalRecaptchaGetToken('feedback').then(function(token) {
						data['g-recaptcha-response'] = token;
						submitFeedback(data, msgEl, onSuccess);
					}).catch(function() {
						if (msgEl) msgEl.textContent = 'Security verification failed.';
					});
					return;
				}
				submitFeedback(data, msgEl, onSuccess);
			}
			var mainForm = document.getElementById('feedback-main-form');
			if (mainForm) {
				var mainMsg = document.getElementById('feedback-main-msg');
				var bodyEl = document.getElementById('feedback-body');
				var charCount = document.getElementById('feedback-char-count');
				if (bodyEl && charCount) {
					bodyEl.addEventListener('input', function() { charCount.textContent = bodyEl.value.length; });
					bodyEl.addEventListener('keyup', function() { charCount.textContent = bodyEl.value.length; });
				}
				mainForm.addEventListener('submit', function(e) {
					e.preventDefault();
					var name = (mainForm.querySelector('[name="author_name"]') || {}).value;
					var email = (mainForm.querySelector('[name="author_email"]') || {}).value;
					var body = (mainForm.querySelector('[name="body"]') || {}).value;
					if (!name || !body) return;
					if (requireEmail && !email) return;
					sendFeedbackPayload({ news_id: newsId, parent_id: 0, author_name: name, author_email: email || '', body: body }, mainMsg, function(d) {
						mainForm.reset();
						if (charCount) charCount.textContent = '0';
						var list = document.getElementById('feedback-list');
						if (list) {
							var empty = list.querySelector('.text-muted');
							if (empty && empty.textContent.indexOf('अहिले सम्म') !== -1) empty.remove();
							var div = document.createElement('div');
							div.className = 'feedback-item margin-bottom';
							div.setAttribute('data-id', d.id);
							div.innerHTML = '<div class="feedback-author"><strong>' + (name.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')) + '</strong> <span class="text-muted small">अहिले</span></div><div class="feedback-body">' + (body.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/\n/g,'<br>')) + '</div><div class="feedback-reply-wrap margin-top-small"><button type="button" class="btn btn-sm btn-outline-secondary feedback-reply-btn" data-parent-id="' + d.id + '">जवाफ दिनुहोस्</button><div class="feedback-reply-form margin-top-small" style="display:none;" data-parent-id="' + d.id + '"><input type="hidden" name="news_id" value="' + newsId + '"><input type="hidden" name="parent_id" value="' + d.id + '"><input type="text" class="form-control form-control-sm margin-bottom-sm" name="author_name" placeholder="नाम" required maxlength="255"><input type="email" class="form-control form-control-sm margin-bottom-sm" name="author_email" placeholder="इमेल" maxlength="255"><textarea class="form-control form-control-sm margin-bottom-sm" name="body" rows="2" placeholder="जवाफ" required maxlength="' + maxLen + '"></textarea><button type="button" class="btn btn-sm btn-primary feedback-submit-reply">पेश गर्नुहोस्</button><span class="reply-msg small text-muted margin-left"></span></div></div><div class="feedback-replies margin-left margin-top"></div></div>';
							list.appendChild(div);
							bindReplyInItem(div);
						}
					});
				});
			}
			function bindReplyInItem(item) {
				var btn = item.querySelector('.feedback-reply-btn');
				var formWrap = item.querySelector('.feedback-reply-form');
				if (btn && formWrap) {
					btn.addEventListener('click', function() {
						formWrap.style.display = formWrap.style.display === 'none' ? 'block' : 'none';
					});
				}
				var submitBtn = item.querySelector('.feedback-submit-reply');
				if (submitBtn && formWrap) {
					submitBtn.addEventListener('click', function() {
						var f = formWrap;
						var name = (f.querySelector('[name="author_name"]') || {}).value;
						var email = (f.querySelector('[name="author_email"]') || {}).value;
						var body = (f.querySelector('[name="body"]') || {}).value;
						if (!name || !body) return;
						if (requireEmail && !email) return;
						var parentId = f.getAttribute('data-parent-id');
						var msgEl = f.querySelector('.reply-msg');
						sendFeedbackPayload({ news_id: newsId, parent_id: parentId, author_name: name, author_email: email || '', body: body }, msgEl, function(d) {
							f.style.display = 'none';
							f.querySelector('[name="body"]').value = '';
							var repliesEl = item.querySelector('.feedback-replies');
							if (repliesEl) {
								var replyDiv = document.createElement('div');
								replyDiv.className = 'feedback-item feedback-reply margin-bottom-small';
								replyDiv.setAttribute('data-id', d.id);
								replyDiv.innerHTML = '<div class="feedback-author"><strong>' + (name.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')) + '</strong> <span class="text-muted small">अहिले</span></div><div class="feedback-body">' + (body.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/\n/g,'<br>')) + '</div>';
								repliesEl.appendChild(replyDiv);
							}
						});
					});
				}
			}
			[].forEach.call(feedbackBlock.querySelectorAll('.feedback-item'), function(item) { bindReplyInItem(item); });
		})();
		</script>
		<script>
		(function() {
			// Image lightbox: single image or gallery (prev/next through all images)
			var lightbox = document.getElementById('news-image-lightbox');
			var lightboxImg = lightbox && lightbox.querySelector('.news-image-lightbox-img');
			var lightboxCaption = lightbox && lightbox.querySelector('.news-image-lightbox-caption');
			var lightboxPrev = lightbox && lightbox.querySelector('.news-image-lightbox-prev');
			var lightboxNext = lightbox && lightbox.querySelector('.news-image-lightbox-next');
			var lightboxClose = lightbox && lightbox.querySelector('.news-image-lightbox-close');
			var lightboxBackdrop = lightbox && lightbox.querySelector('.news-image-lightbox-backdrop');
			var galleryImages = [];
			var galleryTitles = [];
			var currentGalleryIndex = 0;

			function setLightboxImage(src, captionText) {
				if (!lightboxImg) return;
				lightboxImg.src = src || '';
				lightboxImg.alt = (captionText && captionText.length) ? captionText : 'Image';
				if (lightboxCaption) {
					lightboxCaption.textContent = captionText || '';
					lightboxCaption.style.display = (captionText && captionText.length) ? 'block' : 'none';
				}
			}
			function showPrevNext(show) {
				if (lightboxPrev) lightboxPrev.style.display = show ? 'block' : 'none';
				if (lightboxNext) lightboxNext.style.display = show ? 'block' : 'none';
			}
			function openImageLightbox(src, captionText) {
				if (!lightbox || !lightboxImg || !src) return;
				galleryImages = [];
				galleryTitles = [];
				showPrevNext(false);
				setLightboxImage(src, captionText);
				lightbox.classList.add('is-open');
				lightbox.setAttribute('aria-hidden', 'false');
				document.body.style.overflow = 'hidden';
			}
			function openGalleryLightbox(images, titles, index) {
				if (!lightbox || !lightboxImg || !images || !images.length) return;
				galleryImages = images;
				galleryTitles = titles && titles.length ? titles : [];
				currentGalleryIndex = Math.max(0, Math.min(index, images.length - 1));
				showPrevNext(images.length > 1);
				setLightboxImage(images[currentGalleryIndex], galleryTitles[currentGalleryIndex] || '');
				lightbox.classList.add('is-open');
				lightbox.setAttribute('aria-hidden', 'false');
				document.body.style.overflow = 'hidden';
			}
			function goPrev() {
				if (galleryImages.length <= 1) return;
				currentGalleryIndex = (currentGalleryIndex - 1 + galleryImages.length) % galleryImages.length;
				setLightboxImage(galleryImages[currentGalleryIndex], galleryTitles[currentGalleryIndex] || '');
			}
			function goNext() {
				if (galleryImages.length <= 1) return;
				currentGalleryIndex = (currentGalleryIndex + 1) % galleryImages.length;
				setLightboxImage(galleryImages[currentGalleryIndex], galleryTitles[currentGalleryIndex] || '');
			}
			function closeImageLightbox() {
				if (!lightbox) return;
				lightbox.classList.remove('is-open');
				lightbox.setAttribute('aria-hidden', 'true');
				document.body.style.overflow = '';
			}
			if (lightbox) {
				if (lightboxClose) lightboxClose.addEventListener('click', closeImageLightbox);
				if (lightboxBackdrop) lightboxBackdrop.addEventListener('click', closeImageLightbox);
				if (lightboxPrev) lightboxPrev.addEventListener('click', function(e) { e.stopPropagation(); goPrev(); });
				if (lightboxNext) lightboxNext.addEventListener('click', function(e) { e.stopPropagation(); goNext(); });
				document.addEventListener('keydown', function(e) {
					if (!lightbox || !lightbox.classList.contains('is-open')) return;
					if (e.key === 'Escape') closeImageLightbox();
					if (e.key === 'ArrowLeft') goPrev();
					if (e.key === 'ArrowRight') goNext();
				});
			}
			// Main news image: click to open full size or gallery (with prev/next) when gallery exists
			document.querySelectorAll('.news-detail-image-click').forEach(function(btn) {
				btn.addEventListener('click', function() {
					var imagesJson = this.getAttribute('data-gallery-images');
					var titlesJson = this.getAttribute('data-gallery-titles');
					if (imagesJson) {
						try {
							var images = JSON.parse(imagesJson);
							var titles = titlesJson ? JSON.parse(titlesJson) : [];
							if (images && images.length > 0) {
								openGalleryLightbox(images, titles, 0);
								return;
							}
						} catch (err) {}
					}
					var src = this.getAttribute('data-full-src');
					if (src) openImageLightbox(src);
				});
			});
			// Gallery thumbnails: click opens lightbox with all images, prev/next to browse
			function bindGalleryClicks() {
				document.querySelectorAll('.news-content-gallery a.thumbnail').forEach(function(a) {
					a.addEventListener('click', function(e) {
						e.preventDefault();
						var container = a.closest('.news-content-gallery');
						var src = a.getAttribute('data-image');
						if (!src || !container) return;
						var imagesJson = container.getAttribute('data-gallery-images');
						var titlesJson = container.getAttribute('data-gallery-titles');
						var index = parseInt(a.getAttribute('data-gallery-index'), 10) || 0;
						try {
							var images = imagesJson ? JSON.parse(imagesJson) : [];
							var titles = titlesJson ? JSON.parse(titlesJson) : [];
							if (images && images.length > 0) {
								openGalleryLightbox(images, titles, index);
								return;
							}
						} catch (err) {}
						openImageLightbox(src, a.getAttribute('data-title') || '');
					});
				});
				document.querySelectorAll('.news-detail-content img').forEach(function(img) {
					var src = img.src || img.getAttribute('src');
					if (!src) return;
					var parent = img.parentElement;
					if (parent && parent.tagName === 'A' && parent.getAttribute('data-image')) return;
					if (img.closest('.news-content-gallery')) return;
					img.style.cursor = 'pointer';
					img.addEventListener('click', function() {
						var full = this.getAttribute('data-full') || this.src;
						openImageLightbox(full);
					});
				});
			}
			if (document.readyState === 'loading') {
				document.addEventListener('DOMContentLoaded', bindGalleryClicks);
			} else {
				bindGalleryClicks();
			}
		})();
		</script>
		<script>
		(function() {
			var link = document.querySelector('.scroll-to-feedback');
			if (link) {
				link.addEventListener('click', function(e) {
					var target = document.getElementById('feedback-block');
					if (target) {
						e.preventDefault();
						target.scrollIntoView({ behavior: 'smooth', block: 'start' });
					}
				});
			}
		})();
		</script>
		<?php if (!empty($popup_ad)): ?>
		<script>
		(function() {
			var overlay = document.getElementById('news-ad-popup-overlay');
			if (!overlay) return;
			var closed = false;
			function closePopup() {
				if (closed) return;
				closed = true;
				overlay.classList.remove('is-visible');
				overlay.setAttribute('aria-hidden', 'true');
			}
			setTimeout(function() { overlay.classList.add('is-visible'); overlay.setAttribute('aria-hidden', 'false'); }, 600);
			overlay.querySelectorAll('.news-ad-popup-close, .news-ad-popup-skip').forEach(function(btn) {
				btn.addEventListener('click', function(e) { e.preventDefault(); closePopup(); });
			});
			overlay.addEventListener('click', function(e) { if (e.target === overlay) closePopup(); });
			setTimeout(closePopup, 45000);
		})();
		</script>
		<?php endif; ?>
	</body>
</html>