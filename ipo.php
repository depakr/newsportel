<?php
require_once __DIR__ . '/system/application_top.php';
if (!$obj->isFinancialManagerFrontendEnabled()) {
    header('Location: ' . rtrim(SITE_URL, '/') . '/index.php', true, 302);
    exit;
}

$thePage = 'ipo';
require_once __DIR__ . '/inc/ipo/ipo_helpers.php';

$type = isset($_GET['type']) ? trim((string) $_GET['type']) : '';
if (!in_array($type, array('', 'open', 'upcoming', 'past'), true)) {
    if ($type === 'results') {
        header('Location: ' . rtrim(SITE_URL, '/') . '/ipo.php', true, 302);
        exit;
    }
    $type = '';
}

$ipoHighlightId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$ipoPageUrl = rtrim(SITE_URL, '/') . '/ipo.php';
$ipoSettings = $obj->getSiteSettings();
$ipoOgMeta = null;

$obj->ensureIpoTables();
$obj->autoUpdateIpoStatuses();
$all = $obj->getAllIposAdmin();
$openOnly = array();
$upcomingOnly = array();
$active = array();
$closed = array();

foreach ($all as $i) {
    if ($i['status'] === 'Open') {
        $openOnly[] = $i;
        $active[] = $i;
    } elseif ($i['status'] === 'Upcoming') {
        $upcomingOnly[] = $i;
        $active[] = $i;
    } else {
        $closed[] = $i;
    }
}

if ($ipoHighlightId > 0) {
    $highlightRow = $obj->getIpoById($ipoHighlightId);
    if (is_array($highlightRow) && !empty($highlightRow['id'])) {
        $logoUrl = $obj->getIpoAssetUrl(isset($highlightRow['logo']) ? $highlightRow['logo'] : '', 'logo');
        $ipoOgMeta = ipo_build_og_meta($highlightRow, $obj, $ipoPageUrl, $logoUrl);
    }
}

$statsTotal = count($all);
$statsOpen = count($openOnly);
$statsUpcoming = count($upcomingOnly);
$statsClosed = 0;
$statsAllotted = 0;
foreach ($all as $s) {
    if ($s['status'] === 'Closed') {
        $statsClosed++;
    } elseif ($s['status'] === 'Allotted') {
        $statsAllotted++;
    }
}

$allSorted = $all;
ipo_sort_by_status($allSorted);
$activeSorted = $active;
ipo_sort_by_status($activeSorted);

$baseUrl = $ipoPageUrl;
$listIpos = $allSorted;
$listTitle = 'सबै आईपीओ';
$listEmpty = 'अहिले कुनै आईपीओ विवरण छैन।';
$showTimeline = true;

if ($type === 'open') {
    $listIpos = $openOnly;
    $listTitle = 'आवेदन खुला आईपीओ';
    $listEmpty = 'अहिले कुनै आईपीओमा आवेदन खुला छैन।';
} elseif ($type === 'upcoming') {
    $listIpos = $upcomingOnly;
    $listTitle = 'आगामी आईपीओ';
    $listEmpty = 'कुनै आगामी आईपीओ तोकिएको छैन।';
} elseif ($type === 'past') {
    $listIpos = $closed;
    $listTitle = 'विगतका आईपीओ';
    $listEmpty = 'विगतको आईपीओ अभिलेख खाली छ।';
    $showTimeline = false;
} else {
    $listIpos = $allSorted;
}

include __DIR__ . '/inc/headerSec.php';
?>
<body>
<?php include 'inc/header.php'; ?>
<link rel="stylesheet" href="<?php echo SITE_URL; ?>assets/css/ipo-page.css?v=5">
<main id="main-content" class="site-section ipo-page" data-ipo-page>
    <div class="container margin-top margin-bottom">
        <article class="module ipo-module">
            <header>
                <h1>आईपीओ सूची</h1>
            </header>
            <section>
                <p class="ipo-intro">नेपालका खुला, आगामी र विगतका सार्वजनिक निर्गमण — कित्ता, मूल्य र आवेदन मिति (ई. सं. र वि. सं.)।</p>

                <ul class="ipo-tabs" role="tablist">
                    <li class="<?php echo $type === '' ? 'active' : ''; ?>"><a href="<?php echo $baseUrl; ?>"><i class="fa fa-th-list" aria-hidden="true"></i> सबै <span class="ipo-tab-count"><?php echo (int) $statsTotal; ?></span></a></li>
                    <li class="<?php echo $type === 'open' ? 'active' : ''; ?>"><a href="<?php echo $baseUrl; ?>?type=open"><i class="fa fa-circle" aria-hidden="true"></i> खुला <span class="ipo-tab-count"><?php echo (int) $statsOpen; ?></span></a></li>
                    <li class="<?php echo $type === 'upcoming' ? 'active' : ''; ?>"><a href="<?php echo $baseUrl; ?>?type=upcoming"><i class="fa fa-calendar" aria-hidden="true"></i> आगामी <span class="ipo-tab-count"><?php echo (int) $statsUpcoming; ?></span></a></li>
                    <li class="<?php echo $type === 'past' ? 'active' : ''; ?>"><a href="<?php echo $baseUrl; ?>?type=past"><i class="fa fa-history" aria-hidden="true"></i> विगत <span class="ipo-tab-count"><?php echo (int) ($statsClosed + $statsAllotted); ?></span></a></li>
                </ul>

                <div class="ipo-stats" role="group" aria-label="स्थिति अनुसार छान्नुहोस्">
                    <button type="button" class="ipo-stat-btn is-active" data-ipo-stat-filter data-filter="all">
                        <span class="ipo-stat-num"><?php echo (int) $statsTotal; ?></span>
                        <span class="ipo-stat-label">सबै</span>
                    </button>
                    <button type="button" class="ipo-stat-btn" data-ipo-stat-filter data-filter="Open">
                        <span class="ipo-stat-num"><?php echo (int) $statsOpen; ?></span>
                        <span class="ipo-stat-label">खुला</span>
                    </button>
                    <button type="button" class="ipo-stat-btn" data-ipo-stat-filter data-filter="Upcoming">
                        <span class="ipo-stat-num"><?php echo (int) $statsUpcoming; ?></span>
                        <span class="ipo-stat-label">आगामी</span>
                    </button>
                    <button type="button" class="ipo-stat-btn" data-ipo-stat-filter data-filter="Closed">
                        <span class="ipo-stat-num"><?php echo (int) $statsClosed; ?></span>
                        <span class="ipo-stat-label">बन्द</span>
                    </button>
                    <button type="button" class="ipo-stat-btn" data-ipo-stat-filter data-filter="Allotted">
                        <span class="ipo-stat-num"><?php echo (int) $statsAllotted; ?></span>
                        <span class="ipo-stat-label">वितरण</span>
                    </button>
                </div>

                <div class="ipo-toolbar">
                    <div class="ipo-search-wrap">
                        <i class="fa fa-search" aria-hidden="true"></i>
                        <input type="search" class="ipo-search" data-ipo-search placeholder="कम्पनी वा सिम्बल खोज्नुहोस्…" autocomplete="off">
                    </div>
                    <div class="ipo-sort-wrap">
                        <label for="ipo-sort">क्रम</label>
                        <select id="ipo-sort" class="ipo-sort" data-ipo-sort>
                            <option value="status">स्थिति (खुला पहिले)</option>
                            <option value="close">बन्द हुने मिति</option>
                            <option value="company">कम्पनी नाम</option>
                        </select>
                    </div>
                </div>

                <?php if ($type === '' && !empty($activeSorted)): ?>
                    <div class="ipo-active-banner">
                        <i class="fa fa-bolt" aria-hidden="true"></i>
                        <strong><?php echo count($activeSorted); ?></strong> सक्रिय आईपीओ
                        (<?php echo (int) $statsOpen; ?> खुला, <?php echo (int) $statsUpcoming; ?> आगामी)
                    </div>
                <?php endif; ?>

                <?php
                $ipos = $listIpos;
                $sectionTitle = $listTitle;
                $emptyMessage = $listEmpty;
                include __DIR__ . '/inc/ipo/ipo-list-section.php';
                ?>

                <div class="ipo-filter-empty" data-ipo-filter-empty>
                    <p><i class="fa fa-filter" aria-hidden="true"></i> खोज वा फिल्टर अनुसार कुनै आईपीओ फेला परेन।</p>
                </div>
            </section>
        </article>
    </div>
</main>
<script src="<?php echo SITE_URL; ?>assets/js/ipo-page.js?v=5"></script>
<?php include 'inc/footer.php'; ?>
</body>
</html>
