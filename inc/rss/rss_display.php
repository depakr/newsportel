<?php
if (!isset($rssItems) || !is_array($rssItems)) {
    $rssItems = array();
}
$rssStats = isset($rssStats) && is_array($rssStats) ? $rssStats : array('total_items' => 0, 'feed_count' => 0, 'last_updated' => '');
$rssFeeds = isset($rssFeeds) && is_array($rssFeeds) ? $rssFeeds : array();
$rssTotal = isset($rssTotal) ? (int) $rssTotal : 0;
$rssShown = count($rssItems);
$rssSourceId = isset($rssSourceId) ? (int) $rssSourceId : 0;
$siteTitle = isset($rssSiteTitle) ? $rssSiteTitle : 'Halchal';
$siteFeedUrl = rss_site_feed_url();
$pageUrl = rss_page_url($rssSourceId);
$rssSettings = isset($rssSettings) && is_array($rssSettings) ? $rssSettings : array();
$rssShare = rss_get_social_share_data($rssStats, $pageUrl, $siteTitle, $rssSettings);
?>
<div class="halchal-rss" data-rss-root data-source="<?php echo (int) $rssSourceId; ?>">
    <div class="halchal-rss-hero">
        <div class="halchal-rss-hero__main">
            <span class="halchal-rss-hero__eyebrow"><i class="fa fa-rss" aria-hidden="true"></i> RSS समाचार</span>
            <h2 class="halchal-rss-hero__title">ताजा समाचार फिड</h2>
            <p class="halchal-rss-hero__desc"><?php echo htmlspecialchars($siteTitle, ENT_QUOTES, 'UTF-8'); ?> र अन्य स्रोतबाट समेकिएका समाचार — एकै ठाउँमा पढ्नुहोस् वा RSS reader मा सदस्यता लिनुहोस्।</p>
        </div>
        <div class="halchal-rss-hero__stats">
            <div class="halchal-rss-stat">
                <strong><?php echo (int) $rssStats['total_items']; ?></strong>
                <span>लेख</span>
            </div>
            <div class="halchal-rss-stat">
                <strong><?php echo (int) $rssStats['feed_count']; ?></strong>
                <span>स्रोत</span>
            </div>
            <?php if (!empty($rssStats['last_updated'])): ?>
            <p class="halchal-rss-hero__sync">अद्यावधिक: <?php echo htmlspecialchars(rss_format_date($rssStats['last_updated']), ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>
        </div>
    </div>

    <div class="halchal-rss-subscribe">
        <div class="halchal-rss-subscribe__box halchal-rss-subscribe__box--site">
            <h3 class="halchal-rss-subscribe__title">🏠 <?php echo htmlspecialchars($siteTitle, ENT_QUOTES, 'UTF-8'); ?> को RSS</h3>
            <p class="halchal-rss-subscribe__hint">यो साइटका आफ्नै समाचार Feedly, Inoreader वा कुनै RSS app मा।</p>
            <div class="halchal-rss-subscribe__actions">
                <a class="halchal-rss-subscribe__btn" href="<?php echo htmlspecialchars($siteFeedUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="alternate"><i class="fa fa-rss"></i> Subscribe</a>
                <button type="button" class="halchal-rss-subscribe__copy" data-copy-url="<?php echo htmlspecialchars($siteFeedUrl, ENT_QUOTES, 'UTF-8'); ?>">लिंक कपि</button>
            </div>
        </div>
        <div class="halchal-rss-subscribe__box">
            <h3 class="halchal-rss-subscribe__title">📋 समेकित फिड हब</h3>
            <p class="halchal-rss-subscribe__hint">धेरै स्रोतका समाचार यही पृष्ठमा — खोज र फिल्टर सहित।</p>
            <a class="halchal-rss-subscribe__btn halchal-rss-subscribe__btn--ghost" href="<?php echo htmlspecialchars(rss_page_url(), ENT_QUOTES, 'UTF-8'); ?>">सबै स्रोत हेर्नुहोस्</a>
        </div>
    </div>

    <?php rss_render_share_bar($rssShare); ?>

    <?php if (!empty($rssFeeds)): ?>
    <nav class="halchal-rss-sources" aria-label="स्रोत छान्नुहोस्">
        <a class="halchal-rss-sources__btn<?php echo $rssSourceId === 0 ? ' is-active' : ''; ?>" href="<?php echo htmlspecialchars(rss_page_url(), ENT_QUOTES, 'UTF-8'); ?>">सबै</a>
        <?php foreach ($rssFeeds as $feed): ?>
        <a class="halchal-rss-sources__btn<?php echo $rssSourceId === (int) $feed['id'] ? ' is-active' : ''; ?>"
           href="<?php echo htmlspecialchars(rss_page_url((int) $feed['id']), ENT_QUOTES, 'UTF-8'); ?>">
            <?php echo htmlspecialchars($feed['title'], ENT_QUOTES, 'UTF-8'); ?>
        </a>
        <?php endforeach; ?>
    </nav>
    <div class="halchal-rss-sources-mobile">
        <label class="visually-hidden" for="halchal-rss-source">स्रोत</label>
        <select id="halchal-rss-source" class="halchal-rss-sources-mobile__select" onchange="if(this.value){window.location.href=this.value;}">
            <option value="<?php echo htmlspecialchars(rss_page_url(), ENT_QUOTES, 'UTF-8'); ?>"<?php echo $rssSourceId === 0 ? ' selected' : ''; ?>>सबै स्रोत</option>
            <?php foreach ($rssFeeds as $feed): ?>
            <option value="<?php echo htmlspecialchars(rss_page_url((int) $feed['id']), ENT_QUOTES, 'UTF-8'); ?>"<?php echo $rssSourceId === (int) $feed['id'] ? ' selected' : ''; ?>>
                <?php echo htmlspecialchars($feed['title'], ENT_QUOTES, 'UTF-8'); ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php endif; ?>

    <div class="halchal-rss-toolbar">
        <label class="visually-hidden" for="halchal-rss-search">खोज्नुहोस्</label>
        <input type="search" id="halchal-rss-search" class="halchal-rss-search" placeholder="शीर्षक वा सारांश खोज्नुहोस्…" autocomplete="off">
    </div>

    <section class="halchal-rss-list-wrap" aria-label="समाचार सूची">
        <h3 class="halchal-rss-list__title">ताजा लेख</h3>
        <?php if (empty($rssItems)): ?>
        <p class="halchal-rss-empty">अहिले कुनै लेख छैन। Admin → Rss Feeds मा स्रोत थपेर <strong>Fetch</strong> गर्नुहोस्।</p>
        <?php else: ?>
        <ul class="halchal-rss-list" id="rss-feed-list" data-total="<?php echo (int) $rssTotal; ?>" data-shown="<?php echo (int) $rssShown; ?>" data-source="<?php echo (int) $rssSourceId; ?>">
            <?php rss_render_items($rssItems); ?>
        </ul>
        <p class="halchal-rss-empty halchal-rss-empty--search" id="halchal-rss-search-empty" hidden>कुनै लेख फेला परेन।</p>
        <div class="halchal-rss-actions">
            <button type="button" class="btn btn-default btn-sm" id="rss-load-more" data-load="8">थप लोड (८)</button>
            <button type="button" class="btn btn-default btn-sm" id="rss-show-less" style="display:none;">कम देखाउनुहोस्</button>
            <button type="button" class="btn btn-default btn-sm" id="rss-show-all">सबै देखाउनुहोस्</button>
            <span class="halchal-rss-count text-muted"></span>
        </div>
        <?php endif; ?>
    </section>
</div>
