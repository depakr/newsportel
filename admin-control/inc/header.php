<?php
$date = date('Y-m-d');
$ex = $obj->getNepaliDate($date);
$logged_rep = $obj->getDataByField('u01user', 'uin', $auth);

$admin_user_name = isset($logged_rep['u01fullname']) ? trim((string) $logged_rep['u01fullname']) : 'Admin';
if ($admin_user_name === '') {
    $admin_user_name = 'Admin';
}
$admin_user_initial = function_exists('mb_substr')
    ? mb_strtoupper(mb_substr($admin_user_name, 0, 1, 'UTF-8'), 'UTF-8')
    : strtoupper(substr($admin_user_name, 0, 1));

$admin_cur_page = isset($_GET['page']) ? trim((string) $_GET['page']) : 'dashboard';
if ($admin_cur_page === '') {
    $admin_cur_page = 'dashboard';
}

$admin_page_meta = array(
    'dashboard' => array('Dashboard', 'Overview of website content and site activity.'),
    'news' => array('News', 'Create, edit, and manage articles.'),
    'category' => array('Categories', 'Organize news categories and menus.'),
    'tags' => array('Tags', 'Manage article tags.'),
    'authors' => array('Team', 'Manage team members and authors.'),
    'profile_cat' => array('Roles & Permissions', 'Control what each role can access.'),
    'add-user' => array('Team member', 'Add or edit a team member.'),
    'add-profilecat' => array('Role', 'Create or edit a team role.'),
    'add-news' => array('Add / Edit News', 'Write and publish articles.'),
    'shorts-list' => array('Shorts', 'Manage YouTube Shorts for the homepage.'),
    'epaper-list' => array('E-Papers', 'Manage digital newspaper editions.'),
    'epaper-category' => array('E-Paper Categories', 'Organize e-paper sections.'),
    'rss-feeds' => array('RSS Feeds', 'Manage RSS feed sources.'),
    'rss-feed-items' => array('RSS Feed Items', 'Review imported feed items.'),
    'ipo-dashboard' => array('Financial Manager', 'IPO overview and tools.'),
    'ipo-list' => array('IPO List', 'Browse and manage IPO listings.'),
    'ipo-results' => array('IPO Results', 'View and manage IPO allotment results.'),
    'gold-silver-rates' => array('Gold / Silver', 'Metal rates for the frontend.'),
    'advertisement' => array('Advertisement', 'Manage site ads and placements.'),
    'media-library' => array('Media Library', 'Upload and reuse images and files.'),
    'site-setup' => array('Site Setup', 'Brand, colors, and general settings.'),
    'homepage-settings' => array('Homepage layout', 'Control homepage sections and order.'),
    'feedback-list' => array('Feedback', 'Reader feedback and messages.'),
    'feedback-settings' => array('Feedback settings', 'Configure feedback options.'),
    'security-settings' => array('Website security', 'Maintenance, errors, and protection.'),
    'domain-license' => array('Domain license', 'License status and verification log.'),
    'demo-logins' => array('Demo Viewer logins', 'When and from which location the public demo logged in.'),
    'live-score-settings' => array('Live Score', 'Advanced cricket scoreboard — T20, ODI, Test, Nepal focus.'),
    'facebook-settings' => array('Facebook Auto Post', 'Connect pages and auto-publish.'),
    'pwa-settings' => array('PWA Settings', 'Installable app and offline options.'),
    'mobile-nav-settings' => array('Small device nav', 'Mobile bottom navigation.'),
    'changepassword' => array('Change password', 'Update your account password.'),
    'import-wordpress' => array('Import WordPress', 'Bring posts from WordPress.'),
    'news-migrate' => array('News Export / Import', 'Backup or restore news data.'),
);

if (isset($admin_page_meta[$admin_cur_page])) {
    $admin_page_title = $admin_page_meta[$admin_cur_page][0];
    $admin_page_sub = $admin_page_meta[$admin_cur_page][1];
} else {
    $admin_page_title = ucwords(str_replace(array('-', '_'), ' ', $admin_cur_page));
    $admin_page_sub = $obj->convertNepaliUnicode($ex['year']) . ' ' . $ex['nmonth'] . ' ' . $obj->convertNepaliUnicode($ex['date']) . ' ' . $ex['day']
        . ' · ' . date('jS F, Y', strtotime($date));
}

$admin_date_line = $obj->convertNepaliUnicode($ex['year']) . ' ' . $ex['nmonth'] . ' ' . $obj->convertNepaliUnicode($ex['date']) . ' ' . $ex['day']
    . ' · ' . date('jS F, Y', strtotime($date));
?>
<section class="halchal-admin-layout">
    <div class="container-fluid halchal-admin-shell">
        <div class="row halchal-admin-shell-row">
            <?php require_once('inc/sidebar.php'); ?>
            <div class="halchal-admin-main">
                <header class="halchal-admin-topbar" id="site-header">
                    <div class="halchal-admin-topbar-left">
                        <button type="button" class="halchal-admin-topbar-toggle sidebar-toggle" title="Toggle menu" aria-label="Toggle menu">
                            <i class="fa fa-bars" aria-hidden="true"></i>
                        </button>
                        <div class="halchal-admin-topbar-titles">
                            <h1 class="halchal-admin-page-title"><?php echo htmlspecialchars($admin_page_title, ENT_QUOTES, 'UTF-8'); ?></h1>
                            <p class="halchal-admin-page-sub"><?php echo htmlspecialchars($admin_page_sub, ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                    </div>
                    <div class="halchal-admin-topbar-right">
                        <span class="halchal-admin-topbar-date hidden-xs" title="Today"><?php echo htmlspecialchars($admin_date_line, ENT_QUOTES, 'UTF-8'); ?></span>
                        <a href="<?php echo htmlspecialchars(SITE_URL, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="halchal-admin-topbar-icon-btn" title="Visit website">
                            <i class="fa fa-globe" aria-hidden="true"></i>
                        </a>
                        <div class="dropdown halchal-admin-user-dropdown">
                            <a href="#" id="user-control" class="halchal-admin-user-btn" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <span class="halchal-admin-user-avatar" aria-hidden="true"><?php echo htmlspecialchars($admin_user_initial, ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="halchal-admin-user-name hidden-xs"><?php echo htmlspecialchars($admin_user_name, ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="caret"></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-right" aria-labelledby="user-control">
                                <?php if (empty($isDemoUser)): ?>
                                <li><a href="?page=changepassword"><i class="fa fa-lock"></i> Change password</a></li>
                                <li role="separator" class="divider"></li>
                                <?php endif; ?>
                                <li><a href="?page=logout"><i class="fa fa-sign-out"></i> Logout</a></li>
                            </ul>
                        </div>
                    </div>
                </header>
                <?php if (!empty($isDemoUser)): ?>
                <div class="halchal-demo-banner" role="status">
                    <strong>Demo mode (view only)</strong>
                    — You can explore all admin pages. Saving, editing, deleting, and uploads are disabled.
                </div>
                <?php endif; ?>
