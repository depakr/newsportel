<?php
$y = date('Y');
$m = date('n');
$d = date('d');



$ex = ($cal->eng_to_nep($y, $m, $d));
$header_today_en = date('l, j F Y');
$header_site_logo = isset($obj) ? $obj->getSiteSetting('site_logo', 'logo.png') : 'logo.png';
$header_site_title = isset($obj) ? $obj->getSiteSetting('site_title', 'Home') : 'Home';
$header_logo_fs_path = (defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__)) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . $header_site_logo;
$header_logo_v = (is_string($header_logo_fs_path) && file_exists($header_logo_fs_path)) ? filemtime($header_logo_fs_path) : time();
$header_logo_url = IMAGE_URL . $header_site_logo . '?v=' . $header_logo_v;
$header_logo_url_on_dark = isset($obj) ? $obj->getSiteLogoUrl(true) : $header_logo_url;
$halchal_has_header_ad = isset($obj) && $obj->hasActiveAdvertisement('2', array(0, 1));
$GLOBALS['halchal_has_header_ad'] = $halchal_has_header_ad;
?>
<span id="top" tabindex="-1" aria-hidden="true"></span>
<a href="#main-content" class="skip-link visually-hidden-focusable">Skip to main content</a>
<?php
$halchal_preloader_on = (isset($obj) && $obj->getSiteSetting('preloader_enabled', '1') === '1');
if ($halchal_preloader_on):
	$halchal_preloader_style = $obj->getSiteSetting('preloader_style', 'bars');
	if (!in_array($halchal_preloader_style, array('bars', 'logo', 'custom'), true)) {
		$halchal_preloader_style = 'bars';
	}
	$halchal_preloader_image = trim((string) $obj->getSiteSetting('preloader_image', ''));
	$halchal_preloader_img_url = '';
	if ($halchal_preloader_style === 'custom' && $halchal_preloader_image !== '') {
		$halchal_preloader_fs = APP_ROOT . '/assets/images/' . basename($halchal_preloader_image);
		if (is_file($halchal_preloader_fs)) {
			$halchal_preloader_img_url = IMAGE_URL . basename($halchal_preloader_image) . '?t=' . filemtime($halchal_preloader_fs);
		} else {
			$halchal_preloader_style = 'bars';
		}
	}
	if ($halchal_preloader_style === 'logo') {
		$halchal_logo_file = $obj->getSiteSetting('site_logo', 'logo.png');
		$halchal_logo_fs = APP_ROOT . '/assets/images/' . basename($halchal_logo_file);
		if ($halchal_logo_file !== '' && is_file($halchal_logo_fs)) {
			$halchal_preloader_img_url = IMAGE_URL . basename($halchal_logo_file) . '?t=' . filemtime($halchal_logo_fs);
		} else {
			$halchal_preloader_style = 'bars';
		}
	}
?>
<div id="page-preloader" class="page-preloader--<?php echo htmlspecialchars($halchal_preloader_style, ENT_QUOTES, 'UTF-8'); ?>" aria-hidden="true">
	<?php if ($halchal_preloader_style === 'bars'): ?>
	<div class="page-preloader-bars">
		<span></span><span></span><span></span><span></span><span></span>
	</div>
	<?php else: ?>
	<div class="page-preloader-media">
		<img src="<?php echo htmlspecialchars($halchal_preloader_img_url, ENT_QUOTES, 'UTF-8'); ?>" alt="" width="120" height="120">
	</div>
	<?php endif; ?>
</div>
<script>
(function(){function h(){var e=document.getElementById('page-preloader');if(e)e.classList.add('preloader-done');}
if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',h);}else{h();}
window.addEventListener('load',h);
setTimeout(h,600);})();
</script>
<?php endif; ?>
		<!--Website Loader-->
		
		<!--Header Starts-->
		<header id="site-header"<?php echo $halchal_has_header_ad ? ' class="halchal-header-has-ad"' : ''; ?>>
			<!--Header Top Starts-->
			<div class="header-top halchal-header-top-bar">
				<?php include __DIR__ . '/header-content-col-start.php'; ?>
					<div class="halchal-header-top-inner halchal-header-top-inner--utils">
						<div class="halchal-header-top-date">
							<span class="halchal-date-np">आज: <?php echo htmlspecialchars($obj->convertNepaliUnicode($ex['year']) . ' ' . $ex['nmonth'] . ' ' . $obj->convertNepaliUnicode($ex['date']) . ' ' . $ex['day'], ENT_QUOTES, 'UTF-8'); ?> <span id="halchal-header-time" class="halchal-header-time"><?php echo htmlspecialchars($obj->formatTimeNepali12(time(), false), ENT_QUOTES, 'UTF-8'); ?></span></span>
							<span class="halchal-date-sep" aria-hidden="true">|</span>
							<span class="halchal-date-en">Today: <?php echo htmlspecialchars($header_today_en, ENT_QUOTES, 'UTF-8'); ?></span>
						</div>
						<div class="halchal-header-top-social" aria-label="खोज र RSS">
							<button type="button" class="halchal-search-toggle" title="खोज खोल्नुहोस्" aria-label="Open search" aria-controls="halchal-search-overlay" aria-expanded="false">
								<i class="fa fa-search" aria-hidden="true"></i>
							</button>
							<a href="<?php echo htmlspecialchars(SITE_URL . 'rss.php', ENT_QUOTES, 'UTF-8'); ?>" class="halchal-soc-rss" title="RSS Feed"><i class="fa fa-rss" aria-hidden="true"></i></a>
						</div>
					</div>
				<?php include __DIR__ . '/header-content-col-end.php'; ?>
			</div>
			<!--Header Top Ends-->
			<!--Header Mid Starts-->
			<div class="header-mid d-none d-lg-block">
				<div class="container">
					<?php if ($halchal_has_header_ad): ?>
					<div class="halchal-header-mid-row">
						<div class="logo-div halchal-header-mid-logo">
							<a href="<?php echo SITE_URL; ?>" title="<?php echo htmlspecialchars($header_site_title, ENT_QUOTES, 'UTF-8'); ?>">
								<img src="<?php echo htmlspecialchars($header_logo_url, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($header_site_title, ENT_QUOTES, 'UTF-8'); ?>" class="site-logo-img">
							</a>
						</div>
						<div class="halchal-header-mid-ad">
							<?php $obj->getAdSimple('2', array(0, 1), 'header-ad'); ?>
						</div>
					</div>
					<?php else: ?>
					<div class="row">
						<div class="col-12 logo-div text-center">
							<a href="<?php echo SITE_URL; ?>" title="<?php echo htmlspecialchars($header_site_title, ENT_QUOTES, 'UTF-8'); ?>">
								<img src="<?php echo htmlspecialchars($header_logo_url, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($header_site_title, ENT_QUOTES, 'UTF-8'); ?>" class="site-logo-img">
							</a>
						</div>
					</div>
					<?php endif; ?>
				</div>
			</div>
			<!--Header Mid Ends-->
			<div class="halchal-nav-stack">
			<?php include __DIR__ . '/headline-ticker-bar.php'; ?>
			<?php
			$halchalShowFeatureNav = isset($obj) && (
				$obj->isFinancialManagerFrontendEnabled()
				|| $obj->isGoldSilverFrontendEnabled()
				|| $obj->isRashifalFrontendEnabled()
				|| $obj->isForexFrontendEnabled()
				|| $obj->isWeatherFrontendEnabled()
				|| $obj->isFuelFrontendEnabled()
				|| $obj->isNepseFrontendEnabled()
				|| $obj->isPatroFrontendEnabled()
				|| $obj->isExamResultsFrontendEnabled()
				|| $obj->isHelplineFrontendEnabled()
			);
			if (!isset($GLOBALS['halchal_ipo_menu_computed'])) {
				$GLOBALS['halchal_ipo_menu_computed'] = true;
				$GLOBALS['halchal_ipo_has_new'] = false;
				try {
					if (isset($obj) && $obj->isFinancialManagerFrontendEnabled()) {
						$obj->ensureIpoTables();
						$ipo_open_rows = $obj->getOpenIpos();
						$GLOBALS['halchal_ipo_has_new'] = !empty($ipo_open_rows);
					}
				} catch (Exception $e) {
					$GLOBALS['halchal_ipo_has_new'] = false;
				}
			}
			?>
			<div class="halchal-sticky-chrome">
			<div class="halchal-sticky-logo-bar" aria-hidden="true">
				<a href="<?php echo SITE_URL; ?>" class="halchal-sticky-logo-link" title="<?php echo htmlspecialchars($header_site_title, ENT_QUOTES, 'UTF-8'); ?>" tabindex="-1">
					<img src="<?php echo htmlspecialchars($header_logo_url, ENT_QUOTES, 'UTF-8'); ?>" alt="" class="halchal-sticky-logo-img" width="160" height="48" decoding="async">
				</a>
			</div>
			<!--Header Bottom Starts-->
			<div class="header-bottom halchal-header-sticky">
				<?php include __DIR__ . '/header-content-col-start.php'; ?>
					<nav class="navbar navbar-expand-lg halchal-main-navbar" aria-label="Main navigation">
						<div class="container-fluid">
							<a href="<?php echo SITE_URL; ?>" class="halchal-mobile-bar-brand d-lg-none" title="<?php echo htmlspecialchars($header_site_title, ENT_QUOTES, 'UTF-8'); ?>">
								<img src="<?php echo htmlspecialchars($header_logo_url_on_dark, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($header_site_title, ENT_QUOTES, 'UTF-8'); ?>" class="halchal-mobile-bar-logo" width="140" height="44" loading="eager" decoding="async">
							</a>
							<button type="button" class="navbar-toggler d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#myNavmenu" aria-controls="myNavmenu" aria-expanded="false" aria-label="Open menu">
								<span class="navbar-toggler-icon"></span>
							</button>
							<div class="collapse navbar-collapse d-none d-lg-flex" id="bs-desktop-navbar">
								<ul class="navbar-nav">
									<?php include 'menu.php'; ?>
								</ul>
							</div>
						</div>
					</nav>
				<?php include __DIR__ . '/header-content-col-end.php'; ?>
			</div>
			<!--Header Bottom Ends-->
			</div><!-- /.halchal-sticky-chrome -->
			<?php if ($halchalShowFeatureNav): ?>
			<section class="halchal-utility-strip" aria-label="उपयोगी सेवा">
				<?php include __DIR__ . '/header-content-col-start.php'; ?>
					<div class="halchal-utility-scroll" tabindex="0" role="region" aria-label="उपयोगी सेवा सूची">
						<ul class="halchal-utility-list">
							<?php include __DIR__ . '/menu-features.php'; ?>
						</ul>
					</div>
				<?php include __DIR__ . '/header-content-col-end.php'; ?>
			</section>
			<?php endif; ?>
			<?php include __DIR__ . '/trending-today-bar.php'; ?>
			</div><!-- /.halchal-nav-stack -->
			
		</header>
		<div class="offcanvas offcanvas-start halchal-mobile-offcanvas" tabindex="-1" id="myNavmenu" aria-labelledby="myNavmenuLabel">
			<div class="offcanvas-header halchal-offcanvas-header">
				<a href="<?php echo SITE_URL; ?>" class="halchal-offcanvas-logo-link" id="myNavmenuLabel" title="<?php echo htmlspecialchars($header_site_title, ENT_QUOTES, 'UTF-8'); ?>">
					<img src="<?php echo htmlspecialchars($header_logo_url_on_dark, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($header_site_title, ENT_QUOTES, 'UTF-8'); ?>" class="halchal-offcanvas-logo" width="140" height="44" loading="lazy" decoding="async">
				</a>
				<button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="मेनु बन्द गर्नुहोस्"></button>
			</div>
			<div class="offcanvas-body p-0">
				<ul class="navbar-nav flex-column w-100">
					<?php include 'menu.php'; ?>
				</ul>
			</div>
		</div>
		<div id="halchal-search-overlay" class="halchal-search-overlay" aria-hidden="true">
			<div class="halchal-search-overlay-backdrop"></div>
			<div class="halchal-search-overlay-panel" role="dialog" aria-modal="true" aria-label="Site search">
				<form method="get" action="<?php echo htmlspecialchars(rtrim(SITE_URL, '/') . '/search', ENT_QUOTES, 'UTF-8'); ?>" data-suggest-url="<?php echo htmlspecialchars(rtrim(SITE_URL, '/') . '/ajax/search-suggest.php', ENT_QUOTES, 'UTF-8'); ?>">
					<input type="search" name="q" placeholder="खोज..." aria-label="Search news" autocomplete="off">
					<button type="submit" class="halchal-search-submit" title="Search"><i class="fa fa-search" aria-hidden="true"></i></button>
					<button type="button" class="halchal-voice-search" title="आवाजमा खोज" aria-label="Search by voice"><i class="fa fa-microphone" aria-hidden="true"></i></button>
					<button type="button" class="halchal-search-close" title="Close search" aria-label="Close search"><i class="fa fa-times" aria-hidden="true"></i></button>
				</form>
				<ul class="halchal-search-suggest" role="listbox" aria-label="Search suggestions"></ul>
				<small class="halchal-voice-status" aria-live="polite"></small>
			</div>
		</div>
		
		
		<!--Header Ends-->