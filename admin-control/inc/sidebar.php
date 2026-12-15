<?php
if ($previlage === 'All' || (is_string($previlage) && strtoupper(trim($previlage)) === 'ALL')) {
    $previlage = 'All';
    $arr_prev = array(1, 2, 3, 4, 5, 6, 7);
} else {
    $arr_prev = is_string($previlage) ? array_map('intval', array_filter(explode(',', $previlage))) : array();
}
$can = function ($id) use ($previlage, $arr_prev) {
    return $previlage === 'All' || in_array((int) $id, $arr_prev, true);
};

$curPage = isset($_GET['page']) ? trim((string) $_GET['page']) : 'dashboard';
if ($curPage === '') {
    $curPage = 'dashboard';
}
$navIs = function ($pages) use ($curPage) {
    return in_array($curPage, (array) $pages, true);
};
$navActive = function ($pages) use ($navIs) {
    return $navIs($pages) ? ' active' : '';
};
$navOpen = function ($pages) use ($navIs) {
    return $navIs($pages) ? ' toggled' : '';
};
$navSubShow = function ($pages) use ($navIs) {
    return $navIs($pages) ? ' show' : '';
};

$sidebar_site_title = isset($obj) ? trim((string) $obj->getSiteSetting('site_title', 'Admin')) : 'Admin';
if ($sidebar_site_title === '') {
    $sidebar_site_title = 'Admin';
}
/* Dark sidebar → prefer white branding logo; fall back to main logo */
$sidebar_logo_url = isset($obj) ? $obj->getSiteLogoUrl(true, true) : (IMAGE_URL . 'logo.png');

$newsPages = array('news', 'category', 'tags', 'import-wordpress', 'news-migrate', 'add-news');
$epaperPages = array('epaper-list', 'epaper-category', 'add-epaper', 'add-epaper-category');
$rssPages = array('rss-feeds', 'rss-feed-items', 'add-rss-feed');
$financePages = array('ipo-dashboard', 'ipo-list', 'ipo-results', 'add-ipo', 'add-ipo-result', 'gold-silver-rates');
$teamPages = array('authors', 'add-user', 'profile_cat', 'add-profilecat');
$settingsGeneralPages = array('site-setup', 'homepage-settings', 'mobile-nav-settings', 'pwa-settings');
$settingsEngagePages = array('feedback-list', 'feedback-settings', 'trending-update-settings', 'mood-survey-settings');
$settingsSecurityPages = array('security-settings', 'domain-license', 'demo-logins');
$settingsIntegratePages = array('facebook-settings', 'gemini-settings');
$settingsWidgetPages = array(
    'live-score-settings', 'world-cup-settings', 'rashifal-settings', 'forex-settings',
    'weather-settings', 'fuel-settings', 'nepse-settings', 'patro-settings',
    'exam-results-settings', 'helpline-settings',
);
$settingsPagePages = array('about-company');
$settingsPages = array_merge(
    $settingsGeneralPages,
    $settingsEngagePages,
    $settingsSecurityPages,
    $settingsIntegratePages,
    $settingsWidgetPages,
    $settingsPagePages
);
?>
<div class="col-md-2 left-sidebar">
    <div class="halchal-sidebar-inner">
        <div class="halchal-sidebar-brand">
            <a href="<?php echo htmlspecialchars(ADMIN_URL, ENT_QUOTES, 'UTF-8'); ?>" class="halchal-sidebar-brand-link" title="<?php echo htmlspecialchars($sidebar_site_title, ENT_QUOTES, 'UTF-8'); ?>">
                <img src="<?php echo htmlspecialchars($sidebar_logo_url, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($sidebar_site_title, ENT_QUOTES, 'UTF-8'); ?>" class="halchal-sidebar-brand-logo">
            </a>
            <button type="button" class="halchal-sidebar-collapse sidebar-toggle" title="Collapse menu" aria-label="Collapse menu">
                <i class="fa fa-angle-double-left" aria-hidden="true"></i>
            </button>
        </div>

        <div class="sm-menu-control visible-xs visible-sm">
            <h5>Menu</h5>
            <button type="button" class="navbar-toggle collapsed" data-toggle="collapse" data-target="#bs-navbar" aria-expanded="false">
                <span class="sr-only">Toggle navigation</span>
                <span class="icon-bar"></span>
                <span class="icon-bar"></span>
                <span class="icon-bar"></span>
            </button>
        </div>

        <nav class="halchal-sidebar-nav" aria-label="Admin">
            <ul id="bs-navbar" class="main-menu collapse">
                <li class="nav-section-label"><span>Overview</span></li>
                <li class="<?php echo trim($navActive(array('dashboard'))); ?>">
                    <a href="<?php echo htmlspecialchars(ADMIN_URL, ENT_QUOTES, 'UTF-8'); ?>" title="Dashboard">
                        <i class="fa fa-th-large"></i> <span class="text">Dashboard</span>
                    </a>
                </li>

                <?php if ($can(1)): ?>
                <li class="nav-section-label"><span>Content</span></li>
                <li class="menu-toggle<?php echo $navOpen($newsPages); echo $navActive($newsPages); ?>">
                    <a href="#" title="News">
                        <i class="fa fa-newspaper-o"></i>
                        <span class="text">News</span>
                        <i class="fa fa-angle-right nav-caret"></i>
                    </a>
                    <ul class="sub-menu<?php echo $navSubShow($newsPages); ?>">
                        <li class="<?php echo trim($navActive(array('news', 'add-news'))); ?>"><a href="index.php?page=news"><i class="fa fa-list"></i> <span>All News</span></a></li>
                        <li class="<?php echo trim($navActive(array('category'))); ?>"><a href="index.php?page=category&amp;cat=news"><i class="fa fa-sitemap"></i> <span>Category</span></a></li>
                        <li class="<?php echo trim($navActive(array('tags'))); ?>"><a href="index.php?page=tags"><i class="fa fa-tags"></i> <span>Tags</span></a></li>
                        <?php if ($previlage == 'All'): ?>
                        <li class="<?php echo trim($navActive(array('import-wordpress'))); ?>"><a href="index.php?page=import-wordpress"><i class="fa fa-download"></i> <span>Import WordPress</span></a></li>
                        <li class="<?php echo trim($navActive(array('news-migrate'))); ?>"><a href="index.php?page=news-migrate"><i class="fa fa-exchange"></i> <span>Export / Import</span></a></li>
                        <?php endif; ?>
                    </ul>
                </li>
                <?php endif; ?>

                <?php if ($can(6)): ?>
                <li class="<?php echo trim($navActive(array('shorts-list'))); ?>">
                    <a href="index.php?page=shorts-list" title="Shorts">
                        <i class="fa fa-youtube-play"></i> <span class="text">Shorts</span>
                    </a>
                </li>
                <?php endif; ?>

                <?php if ($can(5) || $can(1)): ?>
                <li class="menu-toggle<?php echo $navOpen($epaperPages); echo $navActive($epaperPages); ?>">
                    <a href="#" title="E-Papers">
                        <i class="fa fa-file-pdf-o"></i>
                        <span class="text">E-Papers</span>
                        <i class="fa fa-angle-right nav-caret"></i>
                    </a>
                    <ul class="sub-menu<?php echo $navSubShow($epaperPages); ?>">
                        <li class="<?php echo trim($navActive(array('epaper-list', 'add-epaper'))); ?>"><a href="index.php?page=epaper-list"><i class="fa fa-list"></i> <span>E-Paper List</span></a></li>
                        <li class="<?php echo trim($navActive(array('epaper-category', 'add-epaper-category'))); ?>"><a href="index.php?page=epaper-category"><i class="fa fa-sitemap"></i> <span>Categories</span></a></li>
                    </ul>
                </li>
                <li class="menu-toggle<?php echo $navOpen($rssPages); echo $navActive($rssPages); ?>">
                    <a href="#" title="RSS">
                        <i class="fa fa-rss"></i>
                        <span class="text">RSS</span>
                        <i class="fa fa-angle-right nav-caret"></i>
                    </a>
                    <ul class="sub-menu<?php echo $navSubShow($rssPages); ?>">
                        <li class="<?php echo trim($navActive(array('rss-feeds', 'add-rss-feed'))); ?>"><a href="index.php?page=rss-feeds"><i class="fa fa-list"></i> <span>Feeds</span></a></li>
                        <li class="<?php echo trim($navActive(array('rss-feed-items'))); ?>"><a href="index.php?page=rss-feed-items"><i class="fa fa-file-text-o"></i> <span>Feed Items</span></a></li>
                    </ul>
                </li>
                <?php endif; ?>

                <?php if ($can(7) || $can(1)): ?>
                <li class="nav-section-label"><span>Tools</span></li>
                <li class="menu-toggle<?php echo $navOpen($financePages); echo $navActive($financePages); ?>">
                    <a href="#" title="Financial Manager">
                        <i class="fa fa-line-chart"></i>
                        <span class="text">Financial Manager</span>
                        <i class="fa fa-angle-right nav-caret"></i>
                    </a>
                    <ul class="sub-menu<?php echo $navSubShow($financePages); ?>">
                        <li class="<?php echo trim($navActive(array('ipo-dashboard'))); ?>"><a href="index.php?page=ipo-dashboard"><i class="fa fa-dashboard"></i> <span>Overview</span></a></li>
                        <li class="<?php echo trim($navActive(array('ipo-list'))); ?>"><a href="index.php?page=ipo-list"><i class="fa fa-list"></i> <span>IPO List</span></a></li>
                        <li class="<?php echo trim($navActive(array('add-ipo'))); ?>"><a href="index.php?fol=form&amp;page=add-ipo"><i class="fa fa-plus"></i> <span>Add IPO</span></a></li>
                        <li class="<?php echo trim($navActive(array('ipo-results'))); ?>"><a href="index.php?page=ipo-results"><i class="fa fa-check-square-o"></i> <span>IPO Results</span></a></li>
                        <li class="<?php echo trim($navActive(array('add-ipo-result'))); ?>"><a href="index.php?fol=form&amp;page=add-ipo-result"><i class="fa fa-upload"></i> <span>Import Result</span></a></li>
                        <li class="<?php echo trim($navActive(array('gold-silver-rates'))); ?>"><a href="index.php?page=gold-silver-rates"><i class="fa fa-diamond"></i> <span>Gold / Silver</span></a></li>
                    </ul>
                </li>
                <?php endif; ?>

                <?php if ($can(4) || $can(2)): ?>
                <li class="nav-section-label"><span>Team</span></li>
                <li class="menu-toggle<?php echo $navOpen($teamPages); echo $navActive($teamPages); ?>">
                    <a href="#" title="Team">
                        <i class="fa fa-users"></i>
                        <span class="text">Team</span>
                        <i class="fa fa-angle-right nav-caret"></i>
                    </a>
                    <ul class="sub-menu<?php echo $navSubShow($teamPages); ?>">
                        <li class="<?php echo trim($navActive(array('authors'))); ?>"><a href="index.php?page=authors"><i class="fa fa-users"></i> <span>All Team</span></a></li>
                        <?php if ($can(4)): ?>
                        <li class="<?php echo trim($navActive(array('add-user'))); ?>"><a href="index.php?fol=form&amp;page=add-user&amp;action=add"><i class="fa fa-plus"></i> <span>Add Member</span></a></li>
                        <li class="<?php echo trim($navActive(array('profile_cat', 'add-profilecat'))); ?>"><a href="index.php?page=profile_cat"><i class="fa fa-id-badge"></i> <span>Roles &amp; Permissions</span></a></li>
                        <?php endif; ?>
                    </ul>
                </li>
                <?php endif; ?>

                <?php if ($can(2) || $can(3)): ?>
                <li class="nav-section-label"><span>Media &amp; Ads</span></li>
                <?php if ($can(2)): ?>
                <li class="<?php echo trim($navActive(array('advertisement', 'add-advertisement'))); ?>">
                    <a href="index.php?page=advertisement&amp;cid=1" title="Advertisement">
                        <i class="fa fa-bullhorn"></i> <span class="text">Advertisement</span>
                    </a>
                </li>
                <?php endif; ?>
                <?php if ($can(3)): ?>
                <li class="<?php echo trim($navActive(array('media-library'))); ?>">
                    <a href="index.php?page=media-library" title="Media Library">
                        <i class="fa fa-folder-open-o"></i> <span class="text">Media Library</span>
                    </a>
                </li>
                <?php endif; ?>
                <?php endif; ?>

                <?php if ($previlage == 'All'): ?>
                <li class="nav-section-label"><span>Settings</span></li>

                <li class="menu-toggle<?php echo $navOpen($settingsGeneralPages); echo $navActive($settingsGeneralPages); ?>">
                    <a href="#" title="Site &amp; layout">
                        <i class="fa fa-desktop"></i>
                        <span class="text">Site &amp; layout</span>
                        <i class="fa fa-angle-right nav-caret"></i>
                    </a>
                    <ul class="sub-menu<?php echo $navSubShow($settingsGeneralPages); ?>">
                        <li class="<?php echo trim($navActive(array('site-setup'))); ?>"><a href="index.php?page=site-setup"><i class="fa fa-cog"></i> <span>Site Setup</span></a></li>
                        <li class="<?php echo trim($navActive(array('homepage-settings'))); ?>"><a href="index.php?page=homepage-settings"><i class="fa fa-th"></i> <span>Homepage layout</span></a></li>
                        <li class="<?php echo trim($navActive(array('mobile-nav-settings'))); ?>"><a href="index.php?page=mobile-nav-settings"><i class="fa fa-mobile"></i> <span>Small device nav</span></a></li>
                        <li class="<?php echo trim($navActive(array('pwa-settings'))); ?>"><a href="index.php?page=pwa-settings"><i class="fa fa-cloud-download"></i> <span>PWA Settings</span></a></li>
                    </ul>
                </li>

                <li class="menu-toggle<?php echo $navOpen($settingsEngagePages); echo $navActive($settingsEngagePages); ?>">
                    <a href="#" title="Engagement">
                        <i class="fa fa-comments-o"></i>
                        <span class="text">Engagement</span>
                        <i class="fa fa-angle-right nav-caret"></i>
                    </a>
                    <ul class="sub-menu<?php echo $navSubShow($settingsEngagePages); ?>">
                        <li class="<?php echo trim($navActive(array('feedback-list'))); ?>"><a href="index.php?page=feedback-list"><i class="fa fa-comments-o"></i> <span>Feedback</span></a></li>
                        <li class="<?php echo trim($navActive(array('feedback-settings'))); ?>"><a href="index.php?page=feedback-settings"><i class="fa fa-sliders"></i> <span>Feedback settings</span></a></li>
                        <li class="<?php echo trim($navActive(array('trending-update-settings'))); ?>"><a href="index.php?page=trending-update-settings"><i class="fa fa-fire"></i> <span>Trending &amp; Update</span></a></li>
                        <li class="<?php echo trim($navActive(array('mood-survey-settings'))); ?>"><a href="index.php?page=mood-survey-settings"><i class="fa fa-thumbs-up"></i> <span>ताली र गाली</span></a></li>
                    </ul>
                </li>

                <li class="menu-toggle<?php echo $navOpen($settingsSecurityPages); echo $navActive($settingsSecurityPages); ?>">
                    <a href="#" title="Security &amp; license">
                        <i class="fa fa-shield"></i>
                        <span class="text">Security &amp; license</span>
                        <i class="fa fa-angle-right nav-caret"></i>
                    </a>
                    <ul class="sub-menu<?php echo $navSubShow($settingsSecurityPages); ?>">
                        <li class="<?php echo trim($navActive(array('security-settings'))); ?>"><a href="index.php?page=security-settings"><i class="fa fa-shield"></i> <span>Website security</span></a></li>
                        <li class="<?php echo trim($navActive(array('domain-license'))); ?>"><a href="index.php?page=domain-license"><i class="fa fa-key"></i> <span>Domain license</span></a></li>
                        <li class="<?php echo trim($navActive(array('demo-logins'))); ?>"><a href="index.php?page=demo-logins"><i class="fa fa-map-marker"></i> <span>Demo logins</span></a></li>
                    </ul>
                </li>

                <li class="menu-toggle<?php echo $navOpen($settingsIntegratePages); echo $navActive($settingsIntegratePages); ?>">
                    <a href="#" title="Integrations">
                        <i class="fa fa-plug"></i>
                        <span class="text">Integrations</span>
                        <i class="fa fa-angle-right nav-caret"></i>
                    </a>
                    <ul class="sub-menu<?php echo $navSubShow($settingsIntegratePages); ?>">
                        <li class="<?php echo trim($navActive(array('facebook-settings'))); ?>"><a href="index.php?page=facebook-settings"><i class="fa fa-facebook"></i> <span>Facebook Auto Post</span></a></li>
                        <li class="<?php echo trim($navActive(array('gemini-settings'))); ?>"><a href="index.php?page=gemini-settings"><i class="fa fa-magic"></i> <span>Gemini Settings</span></a></li>
                    </ul>
                </li>

                <li class="menu-toggle<?php echo $navOpen($settingsWidgetPages); echo $navActive($settingsWidgetPages); ?>">
                    <a href="#" title="Widgets &amp; services">
                        <i class="fa fa-th-large"></i>
                        <span class="text">Widgets &amp; services</span>
                        <i class="fa fa-angle-right nav-caret"></i>
                    </a>
                    <ul class="sub-menu<?php echo $navSubShow($settingsWidgetPages); ?>">
                        <li class="<?php echo trim($navActive(array('live-score-settings'))); ?>"><a href="index.php?page=live-score-settings"><i class="fa fa-futbol-o"></i> <span>Live Score</span></a></li>
                        <li class="<?php echo trim($navActive(array('world-cup-settings'))); ?>"><a href="index.php?page=world-cup-settings"><i class="fa fa-globe"></i> <span>World Cup 2026</span></a></li>
                        <li class="<?php echo trim($navActive(array('rashifal-settings'))); ?>"><a href="index.php?page=rashifal-settings"><i class="fa fa-star"></i> <span>Rashifal</span></a></li>
                        <li class="<?php echo trim($navActive(array('forex-settings'))); ?>"><a href="index.php?page=forex-settings"><i class="fa fa-exchange"></i> <span>FOREX</span></a></li>
                        <li class="<?php echo trim($navActive(array('weather-settings'))); ?>"><a href="index.php?page=weather-settings"><i class="fa fa-cloud"></i> <span>Weather</span></a></li>
                        <li class="<?php echo trim($navActive(array('fuel-settings'))); ?>"><a href="index.php?page=fuel-settings"><i class="fa fa-tint"></i> <span>Fuel (NOC)</span></a></li>
                        <li class="<?php echo trim($navActive(array('nepse-settings'))); ?>"><a href="index.php?page=nepse-settings"><i class="fa fa-line-chart"></i> <span>NEPSE</span></a></li>
                        <li class="<?php echo trim($navActive(array('patro-settings'))); ?>"><a href="index.php?page=patro-settings"><i class="fa fa-calendar"></i> <span>Patro</span></a></li>
                        <li class="<?php echo trim($navActive(array('exam-results-settings'))); ?>"><a href="index.php?page=exam-results-settings"><i class="fa fa-graduation-cap"></i> <span>Exam Results</span></a></li>
                        <li class="<?php echo trim($navActive(array('helpline-settings'))); ?>"><a href="index.php?page=helpline-settings"><i class="fa fa-phone"></i> <span>Helplines</span></a></li>
                    </ul>
                </li>

                <li class="menu-toggle<?php echo $navOpen($settingsPagePages); echo $navActive($settingsPagePages); ?>">
                    <a href="#" title="Static pages">
                        <i class="fa fa-file-text-o"></i>
                        <span class="text">Static pages</span>
                        <i class="fa fa-angle-right nav-caret"></i>
                    </a>
                    <ul class="sub-menu<?php echo $navSubShow($settingsPagePages); ?>">
                        <li class="<?php echo (isset($_GET['id']) && (string) $_GET['id'] === '2') ? 'active' : ''; ?>"><a href="index.php?page=about-company&amp;id=2"><i class="fa fa-book"></i> <span>Contact Info</span></a></li>
                        <li class="<?php echo (isset($_GET['id']) && (string) $_GET['id'] === '1') ? 'active' : ''; ?>"><a href="index.php?page=about-company&amp;id=1"><i class="fa fa-info-circle"></i> <span>About Us</span></a></li>
                        <li class="<?php echo (isset($_GET['id']) && (string) $_GET['id'] === '3') ? 'active' : ''; ?>"><a href="index.php?page=about-company&amp;id=3"><i class="fa fa-bullhorn"></i> <span>Ad page</span></a></li>
                    </ul>
                </li>
                <?php endif; ?>
            </ul>
        </nav>

        <div class="halchal-sidebar-footer">
            <a href="<?php echo htmlspecialchars(SITE_URL, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="halchal-sidebar-footer-link" title="View website">
                <i class="fa fa-external-link"></i> <span class="text">View Website</span>
            </a>
            <a href="?page=logout" class="halchal-sidebar-footer-link" title="Logout">
                <i class="fa fa-sign-out"></i> <span class="text">Logout</span>
            </a>
            <button type="button" class="halchal-sidebar-footer-link sidebar-toggle visible-xs visible-sm" title="Collapse menu">
                <i class="fa fa-angle-double-left"></i> <span class="text">Collapse</span>
            </button>
        </div>
    </div>
</div>
