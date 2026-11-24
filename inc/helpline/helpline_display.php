<?php
if (!isset($helplineData) || !is_array($helplineData) || empty($helplineData['categories'])) {
    return;
}
$categories = $helplineData['categories'];
$tips = isset($helplineData['tips_np']) && is_array($helplineData['tips_np']) ? $helplineData['tips_np'] : array();
$sourceNp = isset($helplineData['source_np']) ? $helplineData['source_np'] : '';
$syncedAt = isset($helplineData['synced_at']) ? $helplineData['synced_at'] : '';
$totalNumbers = helpline_count_numbers($helplineData);
$pageUrl = rtrim(SITE_URL, '/') . '/helpline.php';
$hlSettings = isset($hlSettings) && is_array($hlSettings) ? $hlSettings : (isset($obj) ? $obj->getSiteSettings() : array());
$hlShare = helpline_get_social_share_data($helplineData, $pageUrl, $hlSettings);
?>
<div class="halchal-helpline" data-helpline-root>
    <div class="halchal-helpline-hero">
        <div class="halchal-helpline-hero__main">
            <span class="halchal-helpline-hero__eyebrow">२४/७ आपतकालीन</span>
            <h2 class="halchal-helpline-hero__title">आपतकालीन हेल्पलाइन</h2>
            <p class="halchal-helpline-hero__desc">प्रहरी, दमकल, एम्बुलेन्स, विपद् उद्धार र अन्य महत्वपूर्ण नम्बर — नेपालभरि तत्काल सम्पर्क।</p>
        </div>
        <div class="halchal-helpline-quick">
            <a class="halchal-helpline-quick__btn halchal-helpline-quick__btn--police" href="tel:100">🚔 १००</a>
            <a class="halchal-helpline-quick__btn halchal-helpline-quick__btn--fire" href="tel:101">🔥 १०१</a>
            <a class="halchal-helpline-quick__btn halchal-helpline-quick__btn--ambulance" href="tel:102">🚑 १०२</a>
            <a class="halchal-helpline-quick__btn halchal-helpline-quick__btn--traffic" href="tel:103">🚦 १०३</a>
        </div>
    </div>

    <?php helpline_render_share_bar($hlShare); ?>

    <div class="halchal-helpline-search-wrap">
        <label class="visually-hidden" for="halchal-helpline-search">खोज्नुहोस्</label>
        <input type="search" id="halchal-helpline-search" class="halchal-helpline-search" placeholder="नम्बर वा सेवा खोज्नुहोस् (जस्तै: प्रहरी, १००, एम्बुलेन्स)…" autocomplete="off">
    </div>

    <?php foreach ($categories as $cat): ?>
    <section class="halchal-helpline-section" data-helpline-category="<?php echo htmlspecialchars($cat['key'], ENT_QUOTES, 'UTF-8'); ?>">
        <header class="halchal-helpline-section__head">
            <h3 class="halchal-helpline-section__title">
                <span aria-hidden="true"><?php echo isset($cat['icon']) ? $cat['icon'] : '📞'; ?></span>
                <?php echo htmlspecialchars($cat['name_np'], ENT_QUOTES, 'UTF-8'); ?>
            </h3>
        </header>
        <div class="halchal-helpline-grid">
            <?php if (!empty($cat['items']) && is_array($cat['items'])):
                foreach ($cat['items'] as $item):
                    $dial = helpline_format_dial(isset($item['dial']) ? $item['dial'] : $item['number']);
                    $searchText = mb_strtolower($item['name_np'] . ' ' . (isset($item['name_en']) ? $item['name_en'] : '') . ' ' . $item['number']);
            ?>
            <article class="halchal-helpline-card" data-helpline-search="<?php echo htmlspecialchars($searchText, ENT_QUOTES, 'UTF-8'); ?>">
                <div class="halchal-helpline-card__body">
                    <h4 class="halchal-helpline-card__name"><?php echo htmlspecialchars($item['name_np'], ENT_QUOTES, 'UTF-8'); ?></h4>
                    <?php if (!empty($item['name_en'])): ?>
                    <p class="halchal-helpline-card__en"><?php echo htmlspecialchars($item['name_en'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($item['note_np'])): ?>
                    <p class="halchal-helpline-card__note"><?php echo htmlspecialchars($item['note_np'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($item['available'])): ?>
                    <span class="halchal-helpline-card__avail"><?php echo htmlspecialchars($item['available'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php endif; ?>
                </div>
                <?php if ($dial !== ''): ?>
                <a class="halchal-helpline-card__dial" href="tel:<?php echo htmlspecialchars($dial, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php echo htmlspecialchars($item['number'], ENT_QUOTES, 'UTF-8'); ?>
                </a>
                <?php else: ?>
                <span class="halchal-helpline-card__dial halchal-helpline-card__dial--static"><?php echo htmlspecialchars($item['number'], ENT_QUOTES, 'UTF-8'); ?></span>
                <?php endif; ?>
            </article>
            <?php endforeach; endif; ?>
        </div>
    </section>
    <?php endforeach; ?>

    <p class="halchal-helpline-empty" id="halchal-helpline-empty" hidden>कुनै नतिजा फेला परेन। अर्को शब्द प्रयोग गर्नुहोस्।</p>

    <?php if (!empty($tips)): ?>
    <aside class="halchal-helpline-tips">
        <strong>सुरक्षा सुझाव</strong>
        <ul>
            <?php foreach ($tips as $tip): ?>
            <li><?php echo htmlspecialchars($tip, ENT_QUOTES, 'UTF-8'); ?></li>
            <?php endforeach; ?>
        </ul>
    </aside>
    <?php endif; ?>

    <footer class="halchal-helpline-source">
        <span>स्रोत: <?php echo $sourceNp !== '' ? htmlspecialchars($sourceNp, ENT_QUOTES, 'UTF-8') : 'नेपाल सरकार'; ?>
            · <a href="https://nepalpolice.gov.np/stations/emergency-contacts/" target="_blank" rel="noopener">नेपाल प्रहरी</a>
        </span>
        <span>कुल <?php echo (int) $totalNumbers; ?> नम्बर
        <?php if ($syncedAt !== ''): ?> · अद्यावधिक: <?php echo htmlspecialchars($syncedAt, ENT_QUOTES, 'UTF-8'); ?><?php endif; ?>
        </span>
    </footer>
</div>
<script>
(function () {
    var input = document.getElementById('halchal-helpline-search');
    var empty = document.getElementById('halchal-helpline-empty');
    if (!input) return;
    input.addEventListener('input', function () {
        var q = (input.value || '').toLowerCase().trim();
        var any = false;
        document.querySelectorAll('.halchal-helpline-card').forEach(function (card) {
            var hay = (card.getAttribute('data-helpline-search') || '').toLowerCase();
            var show = q === '' || hay.indexOf(q) !== -1;
            card.style.display = show ? '' : 'none';
            if (show) any = true;
        });
        document.querySelectorAll('.halchal-helpline-section').forEach(function (sec) {
            var visible = sec.querySelectorAll('.halchal-helpline-card:not([style*="display: none"])').length;
            if (q === '') {
                sec.style.display = '';
            } else {
                var cards = sec.querySelectorAll('.halchal-helpline-card');
                var has = false;
                cards.forEach(function (c) { if (c.style.display !== 'none') has = true; });
                sec.style.display = has ? '' : 'none';
            }
        });
        if (empty) empty.hidden = any || q === '';
    });
})();
</script>
