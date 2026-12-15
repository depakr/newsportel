<?php

/**
 * App config — LOCAL XAMPP (backup)
 * To develop locally again: copy this over config.php
 */

define('DEBUG_MODE', true);
define('HALCHAL_SKIP_MAINTENANCE', true);
define('HALCHAL_LICENSE_BYPASS', true);
define('HALCHAL_LICENSE_BYPASS_KEY', 'RtGuard#Hc#2061');

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'halchal');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

define('APP_ROOT', dirname(dirname(__FILE__)));
define('SITE_URL', 'http://localhost/halchal/');

define('ADMIN_URL', SITE_URL . 'admin-control/');
define('IMAGE_URL', SITE_URL . 'assets/images/');
define('CSS_URL', SITE_URL . 'assets/css/');
define('JS_URL', SITE_URL . 'assets/js/');
define('UPLOADS', SITE_URL . 'uploads/');
define('NEWS_IMAGE', SITE_URL . 'uploads/news/images/');
define('EDITIOR', SITE_URL . 'assets/editor/ckeditor/');
define('FILEMANAGER', SITE_URL . 'assets/editor/filemanager/');

define('NEWS', 'n01news');
define('NEWS_CAT', 'n02news_cat');
define('GALLERY', 'g01album');
define('CATEGORY', 'n02news_cat');
define('VIDEO', 'v01video');
define('ADVERTISE', 'a01ad');
define('E_PAPER', 'e01epaper');
define('E_PAPER_CAT', 'e02epaper_cat');
define('UPLOADS_EPAPER', 'uploads/epaper/');
define('RSS_FEEDS', 'r01rss_feeds');
define('RSS_FEED_ITEMS', 'r02rss_feed_items');
define('IPOS', 'ipos');
define('IPO_RESULTS', 'ipo_results');
define('METAL_RATES', 'metal_rates_daily');
define('FOREX_RATES', 'forex_rates_daily');
define('SHORTS', 's01shorts');
define('SITE_VISITORS', 'site_visitors');
define('NEWS_VIEW_SESSIONS', 'news_view_sessions');
define('PWA_INSTALLS', 'pwa_installs');
define('DEMO_LOGIN_LOG', 'demo_login_log');
define('CSS_VER', '5.0.3');

define('FEATURED_NEWS_LIMIT', 3);

define('FACEBOOK_APP_ID', '1177197184536031');
define('FACEBOOK_APP_SECRET', '4b8f71cb79e9b59ac621ad876211b336');

require_once __DIR__ . '/license.php';
