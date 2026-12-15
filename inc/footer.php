<?php
$footerPage = isset($getPage) && is_array($getPage) ? $getPage : array();
require_once __DIR__ . '/halchal-contact-data.php';
$hcContact = halchal_contact_build_data($footerPage, isset($obj) ? $obj : null);
$footer_emails = $hcContact['emails'];
$footer_ad_emails = $hcContact['ad_emails'];
$footer_org = $hcContact['org'];
$footer_fb_url = $hcContact['social']['fb'];
$footer_tw_url = $hcContact['social']['tw'];
$footer_yt_url = $hcContact['social']['yt'];
$footer_tt_url = $hcContact['social']['tt'];
$footer_logo_url = $hcContact['logo_url'];
$footer_advertise_url = isset($obj) ? $obj->getSiteSetting('earn_advertise_url', '') : '';
$footer_fb_embed = $footer_fb_url !== '' ? 'https://www.facebook.com/plugins/page.php?href=' . rawurlencode($footer_fb_url) . '&tabs=timeline&width=500&height=420&small_header=false&adapt_container_width=true&hide_cover=false&show_facepile=true' : '';
?>
<!--Footer Starts-->
<footer id="site-footer" class="site-footer halchal-footer-uday">
   <div class="footer-top">
      <div class="container">
         <div class="footer-uday-row">
            <div class="footer-uday-col footer-uday-col--org">
               <?php if ($footer_logo_url !== ''): ?>
               <a href="<?php echo htmlspecialchars(SITE_URL, ENT_QUOTES, 'UTF-8'); ?>" class="footer-uday-logo-link" title="<?php echo htmlspecialchars(isset($obj) ? $obj->getSiteSetting('site_title', 'Home') : 'Home', ENT_QUOTES, 'UTF-8'); ?>">
                  <img src="<?php echo htmlspecialchars($footer_logo_url, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars(isset($obj) ? $obj->getSiteSetting('site_title', '') : '', ENT_QUOTES, 'UTF-8'); ?>" class="footer-uday-logo" width="200" height="80" loading="lazy">
               </a>
               <?php endif; ?>
               <?php if ($footer_org !== ''): ?>
               <p class="footer-uday-org-name"><?php echo htmlspecialchars(Functions::fixNepaliMojibake($footer_org), ENT_QUOTES, 'UTF-8'); ?></p>
               <?php endif; ?>
               <?php if (!empty($footerPage['footer_chairperson'])): ?>
               <p class="footer-uday-line"><strong>अध्यक्ष:</strong> <?php echo htmlspecialchars(Functions::fixNepaliMojibake($footerPage['footer_chairperson']), ENT_QUOTES, 'UTF-8'); ?></p>
               <?php endif; ?>
               <?php if (!empty($footerPage['footer_editor'])): ?>
               <p class="footer-uday-line"><strong>सम्पादक:</strong> <?php echo htmlspecialchars(Functions::fixNepaliMojibake($footerPage['footer_editor']), ENT_QUOTES, 'UTF-8'); ?></p>
               <?php endif; ?>
               <?php if (!empty($footerPage['owner'])): ?>
               <p class="footer-uday-line"><strong>प्रबन्ध निर्देशक:</strong> <?php echo htmlspecialchars(Functions::fixNepaliMojibake($footerPage['owner']), ENT_QUOTES, 'UTF-8'); ?></p>
               <?php endif; ?>
               <?php if (!empty($footerPage['register_number'])): ?>
               <p class="footer-uday-reg"><strong>आमसंचार प्राधिकरणको दर्ता नं.:</strong> <?php echo htmlspecialchars($footerPage['register_number'], ENT_QUOTES, 'UTF-8'); ?></p>
               <?php endif; ?>
               <?php if (!empty($footerPage['footer_company_reg'])): ?>
               <p class="footer-uday-reg"><strong>कम्पनी दर्ता नं.:</strong> <?php echo htmlspecialchars($footerPage['footer_company_reg'], ENT_QUOTES, 'UTF-8'); ?></p>
               <?php endif; ?>
               <?php if ($footer_fb_url !== '' || $footer_tw_url !== '' || $footer_yt_url !== '' || $footer_tt_url !== ''): ?>
               <div class="halchal-section-head"><h3 class="halchal-section-title footer-uday-heading">सामाजिक संजाल</h3></div>
               <div class="footer-uday-social">
                  <?php if ($footer_fb_url !== ''): ?><a href="<?php echo htmlspecialchars($footer_fb_url, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" aria-label="Facebook"><i class="fa fa-facebook"></i></a><?php endif; ?>
                  <?php if ($footer_tw_url !== ''): ?><a href="<?php echo htmlspecialchars($footer_tw_url, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" aria-label="Twitter"><i class="fa fa-twitter"></i></a><?php endif; ?>
                  <?php if ($footer_yt_url !== ''): ?><a href="<?php echo htmlspecialchars($footer_yt_url, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" aria-label="YouTube"><i class="fa fa-youtube-play"></i></a><?php endif; ?>
                  <?php if ($footer_tt_url !== ''): ?><a href="<?php echo htmlspecialchars($footer_tt_url, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" aria-label="TikTok"><i class="fa fa-music"></i></a><?php endif; ?>
               </div>
               <?php endif; ?>
            </div>
            <div class="footer-uday-col footer-uday-col--contact">
               <div class="halchal-section-head"><h3 class="halchal-section-title footer-uday-heading">सम्पर्क</h3></div>
               <?php if (!empty($footerPage['p01address'])): ?>
               <p class="footer-uday-line"><strong>ठेगाना:</strong> <?php echo htmlspecialchars(Functions::fixNepaliMojibake($footerPage['p01address']), ENT_QUOTES, 'UTF-8'); ?></p>
               <?php endif; ?>
               <?php if (!empty($footerPage['p01contact'])): ?>
               <p class="footer-uday-line"><strong>सम्पर्क:</strong> <?php
                  $phones = preg_split('/[\s,;]+/', trim($footerPage['p01contact']), -1, PREG_SPLIT_NO_EMPTY);
                  $pi = 0;
                  foreach ($phones as $ph) {
                     if ($pi++) echo ', ';
                     $tel = preg_replace('/[^0-9+]/', '', $ph);
                     echo '<a href="tel:' . htmlspecialchars($tel ?: $ph, ENT_QUOTES, 'UTF-8') . '" class="footer-uday-link">' . htmlspecialchars(trim($ph), ENT_QUOTES, 'UTF-8') . '</a>';
                  }
               ?></p>
               <?php endif; ?>
               <?php if (!empty($footer_emails)): ?>
               <p class="footer-uday-line"><strong>इमेल:</strong> <?php
                  $ei = 0;
                  foreach ($footer_emails as $em) {
                     if ($ei++) echo ', ';
                     echo '<a href="mailto:' . htmlspecialchars($em, ENT_QUOTES, 'UTF-8') . '" class="footer-uday-link">' . htmlspecialchars($em, ENT_QUOTES, 'UTF-8') . '</a>';
                  }
               ?></p>
               <?php endif; ?>
               <?php if (!empty($footerPage['footer_ad_contact']) || !empty($footer_ad_emails)): ?>
               <div class="halchal-section-head"><h3 class="halchal-section-title footer-uday-heading">विज्ञापनका लागि सम्पर्क</h3></div>
               <?php if (!empty($footer_ad_emails)): ?>
               <p class="footer-uday-line"><strong>इमेल:</strong> <?php
                  $ai = 0;
                  foreach ($footer_ad_emails as $em) {
                     if ($ai++) echo ', ';
                     echo '<a href="mailto:' . htmlspecialchars($em, ENT_QUOTES, 'UTF-8') . '" class="footer-uday-link">' . htmlspecialchars($em, ENT_QUOTES, 'UTF-8') . '</a>';
                  }
               ?></p>
               <?php endif; ?>
               <?php if (!empty($footerPage['footer_ad_contact'])): ?>
               <p class="footer-uday-line"><strong>सम्पर्क:</strong> <?php echo htmlspecialchars($footerPage['footer_ad_contact'], ENT_QUOTES, 'UTF-8'); ?></p>
               <?php endif; ?>
               <?php endif; ?>
            </div>
            <div class="footer-uday-col footer-uday-col--links">
               <div class="halchal-section-head"><h3 class="halchal-section-title footer-uday-heading">द्रुत लिङ्क</h3></div>
               <nav class="footer-quick-nav" aria-label="द्रुत लिङ्क">
                  <p class="footer-uday-line"><a href="<?php echo SITE_URL; ?>about-us.php" class="footer-uday-link">हाम्रो बारेमा</a></p>
                  <p class="footer-uday-line"><a href="<?php echo htmlspecialchars(rtrim(SITE_URL, '/'), ENT_QUOTES, 'UTF-8'); ?>/e-paper" class="footer-uday-link">E-Paper</a></p>
                  <p class="footer-uday-line"><a href="<?php echo SITE_URL; ?>rss.php" class="footer-uday-link">RSS Feed</a></p>
                  <p class="footer-uday-line"><a href="<?php echo htmlspecialchars(halchal_resolve_advertise_url($footer_advertise_url), ENT_QUOTES, 'UTF-8'); ?>" class="footer-uday-link">विज्ञापनको लागी</a></p>
                  <p class="footer-uday-line"><a href="<?php echo SITE_URL; ?>contact-us.php" class="footer-uday-link">सम्पर्क</a></p>
               </nav>
            </div>
         </div>
      </div>
   </div>
   <!--Footer Bottom-->
   <div class="footer-bottom">
      <div class="container">
         <?php if (isset($obj)): ?>
         <div class="footer-visitor-wrap">
            <?php echo $obj->renderSiteVisitorCounter(); ?>
         </div>
         <?php endif; ?>
         <div class="row">
            <div class="col-md-12">
               <p class="footer-copyright">
                  &copy; 2016 / <?php echo (int) date('Y'); ?> <?php echo htmlspecialchars(isset($obj) ? $obj->getSiteSetting('site_title', 'Siraha Times') : 'Siraha Times', ENT_QUOTES, 'UTF-8'); ?>. All Rights Reserved.
                  <?php $earn_donation = isset($obj) ? $obj->getSiteSetting('earn_donation_url', '') : ''; if ($earn_donation !== ''): ?> | <a href="<?php echo htmlspecialchars($earn_donation, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="footer-link">दान / सहयोग गर्नुहोस्</a><?php endif; ?>
               </p>
            </div>
         </div>
      </div>
   </div>
</footer>
<!--Footer Ends-->
<!-- Video modal: click news video thumbnail to play without leaving page -->
<div id="news-video-modal" class="news-video-modal" role="dialog" aria-label="Play video" aria-hidden="true">
	<div class="news-video-modal-backdrop"></div>
	<div class="news-video-modal-content">
		<button type="button" class="news-video-modal-close" aria-label="Close">&times;</button>
		<div class="news-video-modal-inner">
			<iframe id="news-video-iframe" src="" title="Video" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
		</div>
	</div>
</div>
<!-- Image lightbox: gallery (prev/next) and single image click to open -->
<div id="news-image-lightbox" class="news-image-lightbox" role="dialog" aria-label="View image" aria-hidden="true">
	<div class="news-image-lightbox-backdrop"></div>
	<button type="button" class="news-image-lightbox-close" aria-label="Close">&times;</button>
	<button type="button" class="news-image-lightbox-prev" aria-label="Previous image" style="display:none;">&#10094;</button>
	<button type="button" class="news-image-lightbox-next" aria-label="Next image" style="display:none;">&#10095;</button>
	<div class="news-image-lightbox-body">
		<img class="news-image-lightbox-img" src="" alt="Image">
		<p class="news-image-lightbox-caption" id="news-image-lightbox-caption"></p>
	</div>
</div>
<style>
/* Tap targets: minimum 48x48px on touch devices (Lighthouse) */
@media (max-width: 767px) {
	.header-top .anchor-list a,
	.to-top .top-anchor {
		min-width: 48px;
		min-height: 48px;
		display: inline-flex;
		align-items: center;
		justify-content: center;
		padding: 12px;
	}
	.header-bottom .navbar-toggler {
		min-width: 48px;
		min-height: 48px;
		padding: 12px;
	}
}
/* Prevent horizontal (and stray vertical) scroll on small viewport */
html, body { overflow-x: hidden; max-width: 100%; }
body { min-height: 100vh; }
#page-preloader { max-width: 100vw; max-height: 100vh; overflow: hidden; }
.news-detail-tags { padding-top: 1rem; border-top: 1px solid var(--color-secondary, #e0e0e0); }
.news-detail-tags-label { font-weight: 600; margin-right: 0.5rem; color: var(--color-body, #333); }
.news-detail-tag { display: inline-block; margin: 0.25rem 0.5rem 0.25rem 0; padding: 0.4rem 1rem; background: #fff; color: #333; border: 1px solid #d0d0d0; border-radius: 999px; text-decoration: none; font-size: 0.9em; transition: background 0.2s, color 0.2s, border-color 0.2s; }
.news-detail-tag:hover { background: var(--color-primary); color: var(--color-on-primary, #fff); border-color: var(--color-primary); }
.news-ad-popup-overlay { position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.6); z-index: 100000; display: flex; align-items: center; justify-content: center; padding: 1rem; opacity: 0; visibility: hidden; transition: opacity 0.3s, visibility 0.3s; }
.news-ad-popup-overlay.is-visible { opacity: 1; visibility: visible; }
.news-ad-popup-box { position: relative; background: #fff; border-radius: 12px; max-width: 90%; max-height: 90vh; overflow: auto; box-shadow: 0 10px 40px rgba(0,0,0,0.3); }
.news-ad-popup-close { position: absolute; top: 8px; right: 8px; width: 36px; height: 36px; border: 0; background: #eee; border-radius: 50%; cursor: pointer; display: flex; align-items: center; justify-content: center; z-index: 2; }
.news-ad-popup-close:hover { background: #ddd; }
.news-ad-popup-content { padding: 2rem 2rem 1rem; }
.news-ad-popup-content a { display: block; }
.news-ad-popup-content img { max-width: 100%; height: auto; display: block; }
.news-ad-popup-skip { display: block; margin: 0 2rem 1.5rem; padding: 0.5rem 1rem; border: 1px solid #ccc; background: #fff; border-radius: 6px; cursor: pointer; font-size: 0.95em; }
.news-ad-popup-skip:hover { background: #f5f5f5; }
.post-meta-comments.scroll-to-feedback { color: inherit; text-decoration: none; }
.post-meta-comments.scroll-to-feedback:hover { color: var(--color-link, #0d6efd); text-decoration: none; }
.post-meta-comments.scroll-to-feedback i { margin-right: 0.2em; }
/* Professional burger icon – theme colors (Bootstrap 5) */
.header-bottom .navbar-toggler {
	border: 2px solid var(--color-on-primary, #fff);
	border-radius: 8px;
	padding: 10px 12px;
	margin-top: 8px;
	margin-bottom: 8px;
	background: transparent;
	transition: background 0.2s, border-color 0.2s;
}
.header-bottom .navbar-toggler:hover,
.header-bottom .navbar-toggler:focus {
	background: rgba(255,255,255,0.1);
	border-color: var(--color-on-primary, #fff);
	outline: 0;
	box-shadow: none;
}
.header-bottom .navbar-toggler .navbar-toggler-icon {
	filter: invert(1) brightness(2);
}
/* Professional side menu (offcanvas) – like reference image */
@media (max-width: 767px) {
	#myNavmenu.navmenu,
	.navmenu-fixed-left.navmenu-default {
		width: 280px;
		max-width: 85vw;
		background-color: var(--color-header-bg);
		border: none;
		box-shadow: 4px 0 20px rgba(0,0,0,0.2);
		transition: transform 0.3s ease;
	}
	#myNavmenu .navmenu-nav {
		margin: 0;
		padding: 1rem 0;
	}
	#myNavmenu .navmenu-nav > li > a {
		color: var(--color-on-primary, #fff);
		padding: 12px 20px;
		font-size: 1rem;
		border-left: 4px solid transparent;
		transition: background 0.2s, border-color 0.2s;
	}
	#myNavmenu .navmenu-nav > li > a:hover,
	#myNavmenu .navmenu-nav > li > a:focus {
		background: rgba(255,255,255,0.08);
		color: var(--color-on-primary, #fff);
	}
	#myNavmenu .navmenu-nav > li.active > a,
	#myNavmenu .navmenu-nav > li.active > a:hover,
	#myNavmenu .navmenu-nav > li.active > a:focus {
		background: rgba(255,255,255,0.15);
		border-left-color: var(--color-primary, #fff);
		color: var(--color-on-primary, #fff);
	}
	#myNavmenu .navmenu-nav .dropdown-menu {
		background: rgba(0,0,0,0.2);
		border: none;
		padding: 0;
	}
	#myNavmenu .navmenu-nav .dropdown-menu > li > a {
		color: var(--color-on-primary, #fff);
		padding: 10px 20px 10px 28px;
	}
	#myNavmenu .navmenu-nav .dropdown.open > a {
		background: rgba(255,255,255,0.1);
	}
}
.news-video-modal { position: fixed; top: 0; left: 0; right: 0; bottom: 0; z-index: 10000; display: none; align-items: center; justify-content: center; padding: 15px; }
.news-video-modal.is-open { display: flex; }
.news-video-modal-backdrop { position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.8); }
.news-video-modal-content { position: relative; width: 100%; max-width: 900px; }
.news-video-modal-close { position: absolute; top: -40px; right: 0; background: #fff; border: 0; width: 36px; height: 36px; border-radius: 50%; font-size: 24px; line-height: 1; cursor: pointer; z-index: 2; color: #333; }
.news-video-modal-inner { position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden; background: #000; }
.news-video-modal-inner iframe { position: absolute; top: 0; left: 0; width: 100%; height: 100%; }
.news-video-thumb-link { display: block; position: relative; width: 100%; height: 100%; }
.news-video-thumb-link .news-video-thumb-img { width: 100%; height: 100%; object-fit: cover; display: block; }
.news-image-lightbox { position: fixed; top: 0; left: 0; right: 0; bottom: 0; z-index: 10001; display: none; align-items: center; justify-content: center; padding: 15px; }
.news-image-lightbox.is-open { display: flex; }
.news-image-lightbox-backdrop { position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.85); cursor: pointer; }
.news-image-lightbox-close { position: absolute; top: 15px; right: 15px; background: #fff; border: 0; width: 40px; height: 40px; border-radius: 50%; font-size: 28px; line-height: 1; cursor: pointer; z-index: 2; color: #333; box-shadow: 0 2px 8px rgba(0,0,0,0.3); }
.news-image-lightbox-prev, .news-image-lightbox-next { position: absolute; top: 50%; transform: translateY(-50%); background: rgba(255,255,255,0.9); border: 0; width: 44px; height: 44px; border-radius: 50%; font-size: 24px; line-height: 1; cursor: pointer; z-index: 2; color: #333; box-shadow: 0 2px 8px rgba(0,0,0,0.2); }
.news-image-lightbox-prev { left: 15px; }
.news-image-lightbox-next { right: 15px; }
.news-image-lightbox-body { position: relative; z-index: 1; text-align: center; }
.news-image-lightbox-img { max-width: 95%; max-height: 85vh; width: auto; height: auto; display: block; margin: 0 auto; }
.news-image-lightbox-caption { margin: 8px 0 0; color: #fff; text-shadow: 0 1px 2px rgba(0,0,0,0.8); font-size: 14px; }
.news-detail-image-click { display: block; width: 100%; padding: 0; border: 0; background: 0; cursor: pointer; margin: 0; }
.news-detail-image-click img { width: 100%; height: auto; display: block; }
.news-content-gallery .thumbnail { cursor: pointer; }
/* Frontend gallery grid (gallery.php) */
.gallery-card-link { display: block; text-decoration: none; color: inherit; }
.gallery-card { border: 1px solid #dee2e6; border-radius: 8px; overflow: hidden; transition: box-shadow 0.2s; }
.gallery-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.12); }
.gallery-card-image-wrap { position: relative; padding-bottom: 75%; background: #f0f0f0; overflow: hidden; }
.gallery-card-img { position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover; }
.gallery-card-placeholder { position: absolute; top: 0; left: 0; right: 0; bottom: 0; display: flex; align-items: center; justify-content: center; font-size: 1rem; color: #888; text-align: center; padding: 0.5rem; }
.gallery-card-info { padding: 0.6rem 0.75rem; }
.gallery-card-name { font-weight: 600; display: block; }
.gallery-card-count { font-size: 0.9em; color: #6c757d; }
/* Breadcrumb: proper spacing from header and content */
nav.breadcrumb-nav { padding-top: 14px; padding-bottom: 14px; margin-top: 0; margin-bottom: 0; }
nav.breadcrumb-nav .breadcrumb { margin-bottom: 0; }
/* Feedback comments: font sizes follow admin base (--font-size-base from Site Setup) */
.feedback-comments-list { margin-top: 1rem; }
.feedback-comment { padding: 0.9rem 1rem; margin-bottom: 0.75rem; background: #f8f9fa; border-radius: 6px; border-left: 3px solid #dee2e6; }
.feedback-comment-meta { display: flex; align-items: baseline; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.4rem; }
.feedback-comment-author { font-size: var(--font-size-base, 15px); font-weight: 600; color: #333; }
.feedback-comment-date { font-size: calc(var(--font-size-base, 15px) * 0.85); color: #6c757d; }
.feedback-comment-body { font-size: var(--font-size-base, 15px); line-height: 1.5; color: #212529; word-wrap: break-word; overflow-wrap: break-word; white-space: pre-wrap; }
.feedback-comment-body br { display: block; content: ""; margin-top: 0.25em; }
.feedback-reply-wrap { margin-top: 0.6rem; }
.feedback-reply-btn-link { background: none; border: 0; padding: 0; font-size: calc(var(--font-size-base, 15px) * 0.875); color: #0d6efd; cursor: pointer; text-decoration: none; }
.feedback-reply-btn-link:hover { text-decoration: none; }
.feedback-reply-form { margin-top: 0.75rem; padding: 0.75rem; background: #fff; border-radius: 4px; border: 1px solid #dee2e6; max-width: 400px; }
.feedback-reply-form .form-control { margin-bottom: 0.5rem; }
.feedback-reply-form .form-control:last-of-type { margin-bottom: 0.5rem; }
.feedback-reply-msg { margin-left: 0.5rem; font-size: calc(var(--font-size-base, 15px) * 0.875); color: #6c757d; }
.feedback-replies { margin-top: 0.75rem; padding-left: 1.25rem; border-left: 2px solid #dee2e6; }
.feedback-replies .feedback-comment { padding: 0.6rem 0.75rem; margin-bottom: 0.5rem; font-size: calc(var(--font-size-base, 15px) * 0.9); }
.feedback-replies .feedback-comment-meta { margin-bottom: 0.25rem; }
.feedback-replies .feedback-comment-author { font-size: calc(var(--font-size-base, 15px) * 0.9); }
.feedback-replies .feedback-comment-date { font-size: calc(var(--font-size-base, 15px) * 0.8); }
/* Legacy class names (AJAX-inserted items) – same look, tied to base font size */
#feedback-list .feedback-item { padding: 0.9rem 1rem; margin-bottom: 0.75rem; background: #f8f9fa; border-radius: 6px; border-left: 3px solid #dee2e6; }
#feedback-list .feedback-item .feedback-author { display: block; margin-bottom: 0.4rem; font-size: var(--font-size-base, 15px); }
#feedback-list .feedback-item .feedback-author strong { font-weight: 600; color: #333; }
#feedback-list .feedback-item .feedback-author .text-muted { font-weight: normal; font-size: calc(var(--font-size-base, 15px) * 0.85); color: #6c757d; margin-left: 0.35rem; }
#feedback-list .feedback-item .feedback-body { font-size: var(--font-size-base, 15px); line-height: 1.5; color: #212529; word-wrap: break-word; overflow-wrap: break-word; }
#feedback-list .feedback-item.feedback-reply { padding: 0.6rem 0.75rem; margin-bottom: 0.5rem; font-size: calc(var(--font-size-base, 15px) * 0.9); }
#feedback-list .feedback-item.feedback-reply .feedback-author { font-size: calc(var(--font-size-base, 15px) * 0.9); }
#feedback-list .feedback-item .feedback-reply-btn-link { background: none; border: 0; padding: 0; font-size: calc(var(--font-size-base, 15px) * 0.875); color: #0d6efd; cursor: pointer; }
#feedback-list .feedback-item .btn.btn-sm.btn-outline-secondary.feedback-reply-btn { font-size: calc(var(--font-size-base, 15px) * 0.875); padding: 0.2rem 0.5rem; }
/* Trending & Update (आजको चर्चामा / अपडेट) – theme colors only */
.trending-update-wrap { font-family: var(--font-body, inherit); }
.trending-update-inner { display: flex; flex-direction: column; gap: 0.75rem; }
.trending-today { display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem 0.75rem; padding: 0.6rem 0; font-size: var(--font-size-base, 15px); color: var(--color-body); }
.trending-today-label { font-weight: 600; }
.trending-today-sep { color: var(--color-secondary); margin-right: 0.25rem; }
.trending-tags { display: flex; flex-wrap: wrap; align-items: center; gap: 0.35rem 0.6rem; }
.trending-tag { color: var(--color-link); text-decoration: none; }
.trending-tag:hover { color: var(--color-link-hover); text-decoration: none; }
/* Large device: one row, pill shape, full width */
.update-banner-wrap { position: relative; width: 100%; }
.update-banner { display: flex; flex-wrap: nowrap; align-items: center; gap: 0.5rem 0.75rem; padding: 0.65rem 1.25rem; border-radius: 999px; min-height: 48px; position: relative; background: var(--color-primary); color: var(--color-on-primary); }
.update-banner-label { font-weight: 700; font-size: 0.95em; flex-shrink: 0; color: inherit; }
.update-banner-dot { width: 8px; height: 8px; border-radius: 50%; background: currentColor; opacity: 0.9; flex-shrink: 0; }
.update-banner-slider { flex: 1; min-width: 0; overflow: hidden; }
.update-banner-slide { display: none !important; }
.update-banner-slide.active { display: block !important; }
.update-banner-slide a { color: inherit; text-decoration: none; font-weight: 500; }
.update-banner-slide a:hover { text-decoration: none; opacity: 0.92; }
.update-banner-controls { display: flex; align-items: center; gap: 0.35rem; margin-left: auto; flex-shrink: 0; }
.update-banner-prev, .update-banner-close { width: 32px; height: 32px; border: 0; border-radius: 50%; color: var(--color-on-primary); cursor: pointer; display: flex; align-items: center; justify-content: center; padding: 0; transition: opacity 0.2s; }
.update-banner-prev { background: rgba(0, 0, 0, 0.25); }
.update-banner-close { background: rgba(0, 0, 0, 0.35); }
.update-banner-prev:hover, .update-banner-close:hover { opacity: 0.9; }
.update-banner-dots { display: none !important; }
.update-banner-dots .update-banner-dot { width: 8px; height: 8px; border-radius: 50%; border: 0; background: var(--color-secondary); opacity: 0.5; cursor: pointer; padding: 0; }
.update-banner-dots .update-banner-dot.active { background: var(--color-primary); opacity: 1; }
.update-after-ad-wrap { width: 100%; text-align: center; }
.update-after-ad-wrap .update-after-ad-inner,
.update-after-ad-wrap .ad-full-width { display: block; width: 100%; max-width: 100%; margin: 0 auto; }
.update-after-ad-wrap img { max-width: 100%; height: auto; display: block; margin: 0 auto; }
/* Custom Brand bg: always keep light text on the colored bar */
.update-banner.update-banner-has-bg,
.update-banner.update-banner-has-bg .update-banner-label,
.update-banner.update-banner-has-bg .update-banner-slide a {
	color: #fff !important;
}
.update-banner.update-banner-has-bg .update-banner-dot {
	background: #fff;
}
/* Small device: rounded rect, label+controls row then headline; light card only when NO custom bg */
@media (max-width: 767px) {
	.trending-update-inner { gap: 0.5rem; }
	.trending-today { flex-direction: column; align-items: flex-start; padding: 0.5rem 0; }
	.trending-today-sep { display: none; }
	.update-banner { border-radius: 12px; padding: 0.75rem 1rem; min-height: auto; flex-wrap: wrap; }
	.update-banner:not(.update-banner-has-bg) {
		background: var(--color-body-bg);
		color: var(--color-body);
		border: 1px solid var(--color-secondary);
	}
	.update-banner:not(.update-banner-has-bg) .update-banner-label { color: var(--color-primary); }
	.update-banner:not(.update-banner-has-bg) .update-banner-dot { background: var(--color-primary); }
	.update-banner:not(.update-banner-has-bg) .update-banner-slide a { color: var(--color-body); }
	.update-banner-slider { width: 100%; order: 3; margin-top: 0.35rem; }
	.update-banner-controls { order: 2; margin-left: auto; margin-right: 0; }
	.update-banner-prev { background: rgba(0, 0, 0, 0.25); color: #fff; }
	.update-banner-close { background: rgba(0, 0, 0, 0.35); color: #fff; }
	.update-banner:not(.update-banner-has-bg) .update-banner-prev { background: var(--color-secondary); color: var(--color-on-primary); }
	.update-banner:not(.update-banner-has-bg) .update-banner-close { background: var(--color-body); color: var(--color-on-primary); }
}
</style>
<?php
$mobile_nav_enabled = isset($obj) ? $obj->getSiteSetting('mobile_nav_enabled', '1') : '1';
$mobile_nav_items = isset($obj) ? $obj->getMobileNavItems() : array();
if ($mobile_nav_enabled === '1' && !empty($mobile_nav_items)):
?>
<nav class="mobile-bottom-nav" aria-label="Quick links (mobile)">
	<div class="mobile-bottom-nav-inner">
		<?php foreach ($mobile_nav_items as $item):
			$icon = isset($item['icon']) ? trim($item['icon']) : '';
			$label = isset($item['label']) ? $item['label'] : '';
			$url = isset($item['url']) ? trim($item['url']) : '#';
			$href = (strpos($url, 'http') === 0 || strpos($url, '//') === 0) ? $url : (defined('SITE_URL') ? rtrim(SITE_URL, '/') . '/' . ltrim($url, '/') : $url);
		?>
		<a href="<?php echo htmlspecialchars($href, ENT_QUOTES, 'UTF-8'); ?>" class="mobile-bottom-nav-item">
			<?php if ($icon !== ''): ?><i class="<?php echo htmlspecialchars($icon, ENT_QUOTES, 'UTF-8'); ?>"></i><?php endif; ?>
			<span><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></span>
		</a>
		<?php endforeach; ?>
	</div>
</nav>
<style>
.mobile-bottom-nav { display: none; }
@media (max-width: 767px) {
	.mobile-bottom-nav {
		display: block;
		position: fixed;
		bottom: 0;
		left: 0;
		right: 0;
		background: var(--color-body-bg, #f5f5f5);
		border-top: 1px solid var(--color-secondary, #e0e0e0);
		padding: 8px 0 10px;
		z-index: 9999;
		box-shadow: 0 -2px 10px rgba(0,0,0,0.06);
	}
	.mobile-bottom-nav-inner {
		display: flex;
		justify-content: space-around;
		align-items: center;
		max-width: 100%;
	}
	.mobile-bottom-nav-item {
		display: flex;
		flex-direction: column;
		align-items: center;
		justify-content: center;
		text-decoration: none;
		color: var(--color-body, #444);
		font-size: 11px;
		font-weight: 500;
		padding: 4px 8px;
		flex: 1;
		transition: color 0.2s ease, opacity 0.2s ease;
	}
	.mobile-bottom-nav-item:hover,
	.mobile-bottom-nav-item:focus {
		color: var(--color-primary);
		opacity: 0.95;
	}
	.mobile-bottom-nav-item i {
		font-size: 22px;
		margin-bottom: 4px;
		color: var(--color-primary);
		transition: color 0.2s ease;
	}
	.mobile-bottom-nav-item:hover i,
	.mobile-bottom-nav-item:focus i {
		color: var(--color-primary);
	}
	body { padding-bottom: 58px; }
}
</style>
<?php endif; ?>
<div class="to-top" id="halchal-back-to-top" hidden>
   <a href="#top" class="top-anchor" aria-label="Back to top" title="Back to top">
      <svg class="top-anchor-icon" xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="18 15 12 9 6 15"/></svg>
   </a>
</div>
<script src="<?php echo JS_URL;?>jquery.min.js"></script>
<script src="<?php echo JS_URL; ?>bootstrap.bundle.min.js?v=5.3.3"></script>
<script src="<?php echo JS_URL;?>jquery.lazyload.min.js"></script>
<script src="<?php echo JS_URL;?>custom.js"></script>
<?php
$halchal_sw = '';
$halchal_pwa_js = array('install' => false, 'trackInstall' => false);
if (isset($obj) && $obj->isPwaEnabled()) {
	$pwaSwVer = $obj->getPwaAssetVersion();
	$pwaBase = function_exists('halchal_pwa_site_url') ? halchal_pwa_site_url() : rtrim(SITE_URL, '/');
	$halchal_sw = $pwaBase . '/sw.js?v=' . rawurlencode($pwaSwVer);
	$halchal_pwa_js['trackInstall'] = true;
	$halchal_pwa_js['trackUrl'] = rtrim(SITE_URL, '/') . '/ajax/pwa-install-track.php';
	$pwaFoot = $obj->getPwaSettings();
	if (isset($pwaFoot['pwa_install_prompt']) && $pwaFoot['pwa_install_prompt'] === '1') {
		$repeatDelay = (int) (isset($pwaFoot['pwa_install_repeat_delay']) ? $pwaFoot['pwa_install_repeat_delay'] : 90);
		if ($repeatDelay < 15) {
			$repeatDelay = 15;
		}
		if ($repeatDelay > 86400) {
			$repeatDelay = 86400;
		}
		$repeatMax = (int) (isset($pwaFoot['pwa_install_repeat_max']) ? $pwaFoot['pwa_install_repeat_max'] : 0);
		if ($repeatMax < 0) {
			$repeatMax = 0;
		}
		$halchal_pwa_js = array(
			'install' => true,
			'title' => isset($pwaFoot['pwa_install_title']) ? $pwaFoot['pwa_install_title'] : 'Install app',
			'message' => isset($pwaFoot['pwa_install_message']) ? $pwaFoot['pwa_install_message'] : '',
			'delay' => (int) (isset($pwaFoot['pwa_install_delay']) ? $pwaFoot['pwa_install_delay'] : 8),
			'repeatDelay' => $repeatDelay,
			'repeatMax' => $repeatMax,
		);
	}
}
?>
<script>window.HALCHAL_SW_URL=<?php echo json_encode($halchal_sw, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>;window.HALCHAL_PWA=<?php echo json_encode($halchal_pwa_js, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_UNESCAPED_UNICODE); ?>;<?php if (isset($obj)): ?>window.halchalNewsThumbPlaceholder=<?php echo json_encode($obj->getNewsThumbnailPlaceholderUrl(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_UNESCAPED_SLASHES); ?>;<?php endif; ?></script>
<script src="<?php echo JS_URL; ?>halchal-news-images.js?v=1"></script>
<script src="<?php echo JS_URL; ?>halchal-sticky-header.js?v=2"></script>
<script src="<?php echo JS_URL; ?>halchal-listen.js?v=4"></script>
<script src="<?php echo JS_URL; ?>halchal-engagement.js?v=5"></script>
<?php
$onesignal_id = isset($obj) ? trim($obj->getSiteSetting('onesignal_app_id', '')) : '';
$onesignal_push_on = isset($obj) && $obj->getSiteSetting('news_push_enabled', '0') === '1';
if ($onesignal_id !== '' && strlen($onesignal_id) >= 8):
?>
<script src="https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js" defer></script>
<script>
window.OneSignalDeferred = window.OneSignalDeferred || [];
OneSignalDeferred.push(async function(OneSignal) {
	await OneSignal.init({
		appId: <?php echo json_encode($onesignal_id, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>,
		allowLocalhostAsSecureOrigin: true
	});
	<?php if ($onesignal_push_on): ?>
	setTimeout(async function() {
		try {
			if (OneSignal.Slidedown && OneSignal.Slidedown.promptPush) {
				await OneSignal.Slidedown.promptPush();
			}
		} catch (e) {}
	}, 12000);
	<?php endif; ?>
});
</script>
<?php endif; ?>
<?php if (isset($obj) && $obj->getSiteSetting('live_score_show', '0') === '1'): ?>
<script>
(function() {
	var wraps = document.querySelectorAll('.udaypost-live-score-wrap');
	if (!wraps.length) return;
	var autoRefresh = 60, timer = null;
	function formatDate(s) {
		if (!s) return '';
		try { var d = new Date(s); return isNaN(d.getTime()) ? s : d.toLocaleString(undefined, { year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit' }); } catch (e) { return s; }
	}
	function setUpdatedTime(wrap) {
		var el = wrap.querySelector('.udaypost-live-score-updated');
		if (!el) return;
		wrap._lastUpdateAt = Date.now();
		function tick() {
			if (!wrap._lastUpdateAt) return;
			var sec = Math.floor((Date.now() - wrap._lastUpdateAt) / 1000);
			if (sec < 5) el.textContent = 'भर्खर अपडेट';
			else if (sec < 60) el.textContent = sec + ' सेकेन्ड अघि अपडेट';
			else el.textContent = Math.floor(sec / 60) + ' मिनेट अघि अपडेट';
			el.style.display = '';
		}
		tick();
		if (wrap._updatedTimer) clearInterval(wrap._updatedTimer);
		wrap._updatedTimer = setInterval(tick, 10000);
	}
	function setTeamBlock(teamEl, team, showOvers, showBat) {
		if (!teamEl) return;
		var flag = teamEl.querySelector('.udaypost-live-score-flag');
		var name = teamEl.querySelector('.udaypost-live-score-team-name');
		var runs = teamEl.querySelector('.udaypost-live-score-runs');
		var overs = teamEl.querySelector('.udaypost-live-score-overs');
		var scoreline = teamEl.querySelector('.udaypost-live-score-scoreline');
		var labelNp = (team && team.name_np) ? team.name_np : '';
		var label = labelNp || ((team && team.name) ? team.name : ((team && team.short) ? team.short : ''));
		if (flag) {
			flag.src = (team && team.img) ? team.img : '';
			flag.alt = label ? (label + ' flag') : '';
			flag.style.display = (team && team.img) ? '' : 'none';
		}
		if (name) name.textContent = label;
		if (showBat !== 0 && team && Number(team.batting) === 1) teamEl.classList.add('is-batting');
		else teamEl.classList.remove('is-batting');
		var score = (team && team.score) ? String(team.score).trim() : '';
		var ov = (team && team.overs) ? String(team.overs).trim() : '';
		if (runs) {
			if (score) { runs.textContent = score; runs.style.display = ''; }
			else { runs.textContent = ''; runs.style.display = 'none'; }
		}
		if (overs) {
			if (showOvers !== 0 && ov) {
				var ovTxt = /over/i.test(ov) ? ov : (ov + ' overs');
				overs.textContent = '(' + ovTxt + ')';
				overs.style.display = '';
			} else { overs.textContent = ''; overs.style.display = 'none'; }
		}
		if (scoreline) scoreline.style.display = (score || (showOvers !== 0 && ov)) ? '' : 'none';
	}
	function renderBalls(wrap, m, d) {
		var wrapEl = wrap.querySelector('.udaypost-live-score-balls-wrap');
		var oversEl = wrap.querySelector('.udaypost-live-score-balls-overs');
		var ballsEl = wrap.querySelector('.udaypost-live-score-balls');
		if (!wrapEl) return;
		if (d.show_overs_balls === 0) { wrapEl.style.display = 'none'; return; }
		var ov = m.currentOvers || '';
		var balls = Array.isArray(m.recentBalls) ? m.recentBalls : [];
		if (!ov && !balls.length) { wrapEl.style.display = 'none'; return; }
		wrapEl.style.display = '';
		if (oversEl) oversEl.textContent = ov || '—';
		if (ballsEl) {
			ballsEl.innerHTML = '';
			balls.forEach(function(b) {
				var v = String(b == null ? '' : b);
				var span = document.createElement('span');
				span.className = 'udaypost-live-score-ball';
				if (/^w$/i.test(v)) span.className += ' udaypost-live-score-ball--wicket';
				else if (v === '4') span.className += ' udaypost-live-score-ball--four';
				else if (v === '6') span.className += ' udaypost-live-score-ball--six';
				span.textContent = v;
				ballsEl.appendChild(span);
			});
		}
	}
	function render(wrap, data) {
		var card = wrap.querySelector('.udaypost-live-score-card');
		var loading = wrap.querySelector('.udaypost-live-score-loading');
		var errEl = wrap.querySelector('.udaypost-live-score-error');
		var noMatchEl = wrap.querySelector('.udaypost-live-score-no-match');
		if (loading) loading.style.display = 'none';
		if (!data.success) {
			if (card) card.style.display = 'none';
			if (noMatchEl) noMatchEl.style.display = 'none';
			if (errEl) { errEl.style.display = 'block'; errEl.textContent = data.error || 'स्कोर लोड गर्न सकिएन'; }
			return;
		}
		if (errEl) errEl.style.display = 'none';
		if (!data.match) {
			if (card) card.style.display = 'none';
			if (noMatchEl) {
				noMatchEl.style.display = 'block';
				noMatchEl.textContent = data.message || 'अहिले कुनै लाइभ खेल छैन।';
			}
			wrap.style.display = '';
			return;
		}
		wrap.style.display = '';
		if (noMatchEl) noMatchEl.style.display = 'none';
		if (card) card.style.display = 'flex';
		setUpdatedTime(wrap);
		var m = data.match, d = data.display || {}, t1 = m.team1 || {}, t2 = m.team2 || {};
		var titleEl = wrap.querySelector('.udaypost-live-score-title');
		if (titleEl) titleEl.textContent = m.name || '';
		var seriesEl = wrap.querySelector('.udaypost-live-score-series');
		if (seriesEl) seriesEl.textContent = m.series || m.matchTypeLabelNp || m.name || '';
		var logoEl = wrap.querySelector('.udaypost-live-score-series-logo');
		if (logoEl) {
			if (m.seriesLogo) { logoEl.src = m.seriesLogo; logoEl.style.display = ''; logoEl.alt = m.series || 'Series'; }
			else { logoEl.removeAttribute('src'); logoEl.style.display = 'none'; }
		}
		var fmtEl = wrap.querySelector('.udaypost-live-score-format-badge');
		if (fmtEl) {
			fmtEl.textContent = m.matchTypeLabelNp || m.matchTypeLabel || '';
			fmtEl.setAttribute('data-type', m.matchType || 'other');
			fmtEl.style.display = (m.matchTypeLabelNp || m.matchTypeLabel) ? '' : 'none';
		}
		var dateEl = wrap.querySelector('.udaypost-live-score-date');
		if (dateEl) {
			dateEl.querySelector('.val').textContent = m.dateTimeNp || formatDate(m.dateTimeGMT);
			dateEl.style.display = d.show_date === 0 ? 'none' : '';
		}
		var venueEl = wrap.querySelector('.udaypost-live-score-venue');
		if (venueEl) {
			venueEl.querySelector('.val').textContent = m.venue || '';
			venueEl.style.display = d.show_venue === 0 ? 'none' : '';
		}
		if (d.show_live_badge !== 0) {
			var b = wrap.querySelector('.udaypost-live-score-badge');
			if (b) {
				b.classList.remove('udaypost-live-score-badge--live', 'udaypost-live-score-badge--finished', 'udaypost-live-score-badge--upcoming');
				if (m.matchFinished) {
					b.textContent = b.getAttribute('data-badge-finished') || 'समाप्त';
					b.classList.add('udaypost-live-score-badge--finished');
					b.style.display = '';
				} else if (m.matchStarted) {
					b.textContent = b.getAttribute('data-badge-live') || 'LIVE';
					b.classList.add('udaypost-live-score-badge--live');
					b.style.display = '';
				} else {
					b.textContent = b.getAttribute('data-badge-upcoming') || 'आगामी';
					b.classList.add('udaypost-live-score-badge--upcoming');
					b.style.display = '';
				}
			}
		}
		var showOvers = (d.show_overs_balls === undefined || d.show_overs_balls === null) ? 1 : d.show_overs_balls;
		var showBat = (d.show_bat_bowl === undefined || d.show_bat_bowl === null) ? 1 : d.show_bat_bowl;
		if (d.show_team1 !== 0) { var team1 = wrap.querySelector('.udaypost-live-score-team1'); if (team1) { setTeamBlock(team1, t1, showOvers, showBat); team1.style.display = ''; } }
		if (d.show_team2 !== 0) { var team2 = wrap.querySelector('.udaypost-live-score-team2'); if (team2) { setTeamBlock(team2, t2, showOvers, showBat); team2.style.display = ''; } }
		if (d.show_vs !== 0) { var vs = wrap.querySelector('.udaypost-live-score-vs'); if (vs) vs.style.display = ''; }
		if (d.show_refresh_btn !== 0) { var btn = wrap.querySelector('.udaypost-live-score-refresh'); if (btn) btn.style.display = ''; }
		renderBalls(wrap, m, d);
		var summaryEl = wrap.querySelector('.udaypost-live-score-summary');
		if (summaryEl && d.show_target !== 0) {
			var statusText = m.status || '';
			if (statusText) { summaryEl.textContent = statusText; summaryEl.style.display = ''; }
			else { summaryEl.textContent = ''; summaryEl.style.display = 'none'; }
		} else if (summaryEl) summaryEl.style.display = 'none';
	}
	function fetchScore(wrap) {
		var url = wrap.getAttribute('data-live-score-url') || '';
		if (!url) return;
		var loading = wrap.querySelector('.udaypost-live-score-loading');
		var errEl = wrap.querySelector('.udaypost-live-score-error');
		var btn = wrap.querySelector('.udaypost-live-score-refresh');
		if (errEl) errEl.style.display = 'none';
		if (btn) { btn.disabled = true; btn.setAttribute('aria-busy', 'true'); }
		var xhr = new XMLHttpRequest();
		xhr.open('GET', url);
		xhr.timeout = 10000;
		xhr.onload = function() {
			if (loading) loading.style.display = 'none';
			if (btn) { btn.disabled = false; btn.removeAttribute('aria-busy'); }
			try {
				var data = JSON.parse(xhr.responseText);
				autoRefresh = data.autoRefresh || 0;
				render(wrap, data);
				if (autoRefresh > 0 && typeof startTimer === 'function') startTimer(autoRefresh);
			} catch (e) {
				if (errEl) { errEl.style.display = 'block'; errEl.textContent = 'स्कोर लोड गर्न सकिएन'; }
			}
		};
		xhr.onerror = function() {
			if (loading) loading.style.display = 'none';
			if (btn) { btn.disabled = false; btn.removeAttribute('aria-busy'); }
			if (errEl) { errEl.style.display = 'block'; errEl.textContent = 'नेटवर्क त्रुटि'; }
		};
		xhr.ontimeout = function() {
			if (loading) loading.style.display = 'none';
			if (btn) { btn.disabled = false; btn.removeAttribute('aria-busy'); }
			if (errEl) { errEl.style.display = 'block'; errEl.textContent = 'समय सकियो'; }
		};
		xhr.send();
	}
	function startTimer(sec) {
		if (timer) return;
		if ((sec || autoRefresh) > 0) timer = setInterval(function() { wraps.forEach(fetchScore); }, (sec || autoRefresh) * 1000);
	}
	wraps.forEach(function(wrap) {
		fetchScore(wrap);
		var btn = wrap.querySelector('.udaypost-live-score-refresh');
		if (btn) btn.addEventListener('click', function() { fetchScore(wrap); });
	});
})();
</script>
<?php endif; ?>
<?php if (isset($obj) && $obj->isWorldCupFrontendEnabled()): ?>
<script>
(function() {
	function wcSetUpdated(el, ts) {
		if (!el) return;
		el._wcAt = ts || Date.now();
		function tick() {
			if (!el._wcAt) return;
			var sec = Math.floor((Date.now() - el._wcAt) / 1000);
			if (sec < 8) el.textContent = 'भर्खर अपडेट';
			else if (sec < 60) el.textContent = sec + ' सेकेन्ड अघि अपडेट';
			else el.textContent = Math.floor(sec / 60) + ' मिनेट अघि अपडेट';
		}
		tick();
		if (el._wcTimer) clearInterval(el._wcTimer);
		el._wcTimer = setInterval(tick, 12000);
	}
	function wcRenderStrip(wrap, game) {
		if (!wrap || !game) return;
		var live = game.is_live && !game.finished;
		var status = game.finished ? 'समाप्त' : (live ? 'प्रत्यक्ष' : 'आगामी');
		var badge = wrap.querySelector('.halchal-wc-strip-status');
		if (badge) {
			badge.textContent = status;
			badge.className = 'halchal-wc-strip-badge halchal-wc-strip-status halchal-wc-strip-badge--' + (live ? 'is-live' : (game.finished ? 'is-finished' : 'is-upcoming'));
		}
		var stage = wrap.querySelector('.halchal-wc-strip-stage .val');
		if (stage) {
			var st = game.type_np || '';
			if (game.group) st += (st ? ' · ' : '') + 'समूह ' + game.group;
			stage.textContent = st;
		}
		var homeFlag = wrap.querySelector('.halchal-wc-home-flag');
		var awayFlag = wrap.querySelector('.halchal-wc-away-flag');
		if (homeFlag) { homeFlag.src = game.home_flag || ''; homeFlag.style.display = game.home_flag ? '' : 'none'; }
		if (awayFlag) { awayFlag.src = game.away_flag || ''; awayFlag.style.display = game.away_flag ? '' : 'none'; }
		var homeName = wrap.querySelector('.halchal-wc-home-name');
		var awayName = wrap.querySelector('.halchal-wc-away-name');
		if (homeName) homeName.textContent = game.home_np || game.home_en || '';
		if (awayName) awayName.textContent = game.away_np || game.away_en || '';
		var scoreLine = wrap.querySelector('.halchal-wc-score-line');
		if (scoreLine) {
			if (game.home_score === null && game.away_score === null) scoreLine.textContent = 'vs';
			else scoreLine.textContent = (game.home_score === null ? '-' : game.home_score) + ' - ' + (game.away_score === null ? '-' : game.away_score);
		}
	}
	function wcFetchWrap(wrap) {
		var url = wrap.getAttribute('data-wc-url') || '';
		if (!url) return;
		fetch(url + (url.indexOf('?') >= 0 ? '&' : '?') + 'action=summary', { credentials: 'same-origin' })
			.then(function(r) { return r.json(); })
			.then(function(data) {
				if (!data || !data.success) return;
				if (data.featured) wcRenderStrip(wrap, data.featured);
				wcSetUpdated(wrap.querySelector('.halchal-wc-updated'));
			})
			.catch(function() {});
	}
	document.querySelectorAll('.halchal-wc-strip-wrap').forEach(function(wrap) {
		wcSetUpdated(wrap.querySelector('.halchal-wc-updated'));
		var btn = wrap.querySelector('.halchal-wc-refresh-btn');
		if (btn) btn.addEventListener('click', function() { wcFetchWrap(wrap); });
		var sec = parseInt(wrap.getAttribute('data-wc-refresh') || '0', 10);
		if (sec > 0) setInterval(function() { wcFetchWrap(wrap); }, sec * 1000);
	});
	var page = document.querySelector('[data-wc-page]');
	if (page) {
		var pageBtn = document.getElementById('halchal-wc-page-refresh');
		var pageUpd = document.getElementById('halchal-wc-page-updated');
		wcSetUpdated(pageUpd);
		if (pageBtn) pageBtn.addEventListener('click', function() { window.location.reload(); });
		var pageSec = parseInt(page.getAttribute('data-wc-refresh') || '0', 10);
		if (pageSec > 0) setInterval(function() { window.location.reload(); }, pageSec * 1000);
	}
})();
</script>
<?php endif; ?>
<script>
   (function(){
   var modal = document.getElementById('news-video-modal');
   var iframe = document.getElementById('news-video-iframe');
   if (modal && iframe) {
      function openVideo(ytCode) {
         iframe.src = 'https://www.youtube.com/embed/' + encodeURIComponent(ytCode) + '?autoplay=1&rel=0';
         modal.classList.add('is-open');
         modal.setAttribute('aria-hidden', 'false');
      }
      function closeVideo() {
         modal.classList.remove('is-open');
         modal.setAttribute('aria-hidden', 'true');
         iframe.src = '';
      }
      document.addEventListener('click', function(e) {
         var link = e.target.closest('.news-video-thumb-link');
         if (link) {
            e.preventDefault();
            var code = link.getAttribute('data-yt-code');
            if (code) openVideo(code);
         }
      });
      modal.querySelector('.news-video-modal-backdrop').addEventListener('click', closeVideo);
      modal.querySelector('.news-video-modal-close').addEventListener('click', closeVideo);
      document.addEventListener('keydown', function(e) {
         if (e.key === 'Escape' && modal.classList.contains('is-open')) closeVideo();
      });
   }
   })();
   $(document).ready(function(){
   loadGallery(true, 'a.thumbnail');
   //This function disables buttons when needed
   function disableButtons(counter_max, counter_current){
   	$('#show-previous-image, #show-next-image').show();
   	if(counter_max == counter_current){
   		$('#show-next-image').hide();
   	} else if (counter_current == 1){
   		$('#show-previous-image').hide();
   	}
   }
   function loadGallery(setIDs, setClickAttr){
   	var current_image,
   		selector,
   		counter = 0;
   
   	$('#show-next-image, #show-previous-image').click(function(){
   		if($(this).attr('id') == 'show-previous-image'){
   			current_image--;
   		} else {
   			current_image++;
   		}
   
   		selector = $('[data-image-id="' + current_image + '"]');
   		updateGallery(selector);
   	});
   
   	function updateGallery(selector) {
   		var $sel = selector;
   		current_image = $sel.data('image-id');
   		$('#image-gallery-caption').text($sel.data('caption'));
   		$('#image-gallery-title').text($sel.data('title'));
   		$('#image-gallery-image').attr('src', $sel.data('image'));
   		disableButtons(counter, $sel.data('image-id'));
   	}
   	if(setIDs == true){
   		$('[data-image-id]').each(function(){
   			counter++;
   			$(this).attr('data-image-id',counter);
   		});
   	}
   	$(setClickAttr).on('click',function(){
   		updateGallery($(this));
   	});
   }
   });
</script>
<script>
(function() {
	function hidePreloader() {
		var el = document.getElementById('page-preloader');
		if (el && !el.classList.contains('preloader-done')) el.classList.add('preloader-done');
	}
	// Hide as soon as DOM is ready so content appears fast (don't wait for all images/ads)
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function() { setTimeout(hidePreloader, 80); });
	} else {
		setTimeout(hidePreloader, 80);
	}
	// Also hide on full load in case DOMContentLoaded already fired
	window.addEventListener('load', function() { setTimeout(hidePreloader, 50); });
	// Safety: always hide after 4s so user never stays stuck on preloader
	setTimeout(hidePreloader, 4000);
})();
</script>
<script>
(function () {
	var el = document.getElementById('halchal-header-time');
	if (!el) return;
	var nep = ['०', '१', '२', '३', '४', '५', '६', '७', '८', '९'];
	function nepNum(n) {
		return String(n).replace(/\d/g, function (d) { return nep[parseInt(d, 10)] || d; });
	}
	function tick() {
		var d = new Date();
		var h = d.getHours();
		var ap = h >= 12 ? 'PM' : 'AM';
		h = h % 12;
		if (h === 0) h = 12;
		var m = d.getMinutes();
		el.textContent = nepNum(h) + ':' + nepNum(String(m).length < 2 ? '0' + m : m) + ' ' + ap;
	}
	tick();
	setInterval(tick, 30000);
})();
</script>
<?php include __DIR__ . '/recaptcha-v3.php'; ?>