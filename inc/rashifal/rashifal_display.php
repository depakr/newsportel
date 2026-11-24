<?php
if (!isset($rfData) || !is_array($rfData)) {
    return;
}
$rfItems = isset($rfItems) && is_array($rfItems) ? $rfItems : array();
$rfTitle = isset($rfTitle) ? trim((string) $rfTitle) : '';
$period = isset($period) ? rf_normalize_period($period) : 'daily';
$periods = isset($periods) && is_array($periods) ? $periods : rf_periods();
$pageUrl = isset($pageUrl) ? $pageUrl : rtrim(SITE_URL, '/') . '/rashifal.php';
$fetchedLine = rf_format_fetched_line($rfData);
$rfSiteSettings = (isset($obj) && is_object($obj) && method_exists($obj, 'getSiteSettings'))
    ? $obj->getSiteSettings()
    : array();
$rfPreviewLimit = rf_preview_char_limit($period, $rfSiteSettings);
?>
<div class="halchal-rf" data-rashifal-root>
    <div class="halchal-rf-headbar">
        <nav class="halchal-rf-tabs" aria-label="राशिफल अवधि">
            <?php foreach ($periods as $key => $meta): ?>
                <?php
                $isActive = ($key === $period);
                $tabUrl = $pageUrl . '?tab=' . rawurlencode($key);
                ?>
                <a class="halchal-rf-tabs__btn<?php echo $isActive ? ' is-active' : ''; ?>"
                   href="<?php echo htmlspecialchars($tabUrl, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php echo htmlspecialchars($meta['label_en'], ENT_QUOTES, 'UTF-8'); ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="halchal-rf-tabs-mobile">
            <label class="visually-hidden" for="halchal-rf-period">राशिफल अवधि</label>
            <select id="halchal-rf-period" class="halchal-rf-tabs-mobile__select" onchange="if(this.value){window.location.href=this.value;}">
                <?php foreach ($periods as $key => $meta): ?>
                    <option value="<?php echo htmlspecialchars($pageUrl . '?tab=' . rawurlencode($key), ENT_QUOTES, 'UTF-8'); ?>"<?php echo $key === $period ? ' selected' : ''; ?>>
                        <?php echo htmlspecialchars($meta['label_en'], ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <?php
    $rfShare = rf_get_social_share_data($rfData, $period, $pageUrl, $rfSiteSettings);
    rf_render_share_bar($rfShare);
    ?>

    <div class="halchal-rf-grid">
        <?php foreach ($rfItems as $item): ?>
            <?php
            $fullText = isset($item['text']) ? trim((string) $item['text']) : '';
            $needsMore = ($fullText !== '' && mb_strlen($fullText) > $rfPreviewLimit);
            $previewText = $needsMore ? rf_truncate_preview($fullText, $rfPreviewLimit) : $fullText;
            $cardClass = 'halchal-rf-card' . ($needsMore ? ' halchal-rf-card--clamped' : '');
            ?>
            <?php
            $rashiIconUrl = !empty($item['icon_url']) ? $item['icon_url'] : rf_rashi_icon_url(isset($item['key']) ? $item['key'] : '');
            ?>
            <article class="<?php echo $cardClass; ?>" id="rashi-<?php echo htmlspecialchars($item['key'], ENT_QUOTES, 'UTF-8'); ?>">
                <header class="halchal-rf-card__head">
                    <span class="halchal-rf-card__icon" aria-hidden="true">
                        <?php if ($rashiIconUrl !== ''): ?>
                        <img class="halchal-rf-card__icon-img" src="<?php echo htmlspecialchars($rashiIconUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="" width="32" height="32" loading="lazy" decoding="async">
                        <?php endif; ?>
                    </span>
                    <h3 class="halchal-rf-card__name"><?php echo htmlspecialchars($item['name_np'], ENT_QUOTES, 'UTF-8'); ?></h3>
                </header>
                <div class="halchal-rf-card__body">
                    <p class="halchal-rf-card__text halchal-rf-card__text--preview"><?php echo nl2br(htmlspecialchars($previewText, ENT_QUOTES, 'UTF-8')); ?></p>
                    <?php if ($needsMore): ?>
                    <p class="halchal-rf-card__text halchal-rf-card__text--full" hidden><?php echo nl2br(htmlspecialchars($fullText, ENT_QUOTES, 'UTF-8')); ?></p>
                    <div class="halchal-rf-card__actions">
                        <button type="button" class="halchal-rf-read-more" aria-expanded="false" aria-label="थप पढ्नुहोस्" title="थप पढ्नुहोस्">
                            <span class="halchal-rf-read-more__arrow" aria-hidden="true">
                                <span class="halchal-rf-read-more__shaft"></span>
                                <span class="halchal-rf-read-more__head"></span>
                            </span>
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <footer class="halchal-rf-source">
        <?php if ($fetchedLine !== ''): ?>
            <p class="halchal-rf-source__line"><strong>अद्यावधिक:</strong> <?php echo htmlspecialchars($fetchedLine, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <p class="halchal-rf-source__line">
            <strong>स्रोत:</strong>
            <a href="<?php echo htmlspecialchars($rfData['source_url'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">Hamro Patro</a>
        </p>
    </footer>
</div>
<script>
(function() {
    document.querySelectorAll('[data-rashifal-root]').forEach(function(root) {
        root.addEventListener('click', function(e) {
            var btn = e.target.closest('.halchal-rf-read-more');
            if (!btn) return;
            var card = btn.closest('.halchal-rf-card');
            if (!card) return;
            var expanded = card.classList.toggle('is-expanded');
            var preview = card.querySelector('.halchal-rf-card__text--preview');
            var full = card.querySelector('.halchal-rf-card__text--full');
            if (preview) preview.hidden = expanded;
            if (full) full.hidden = !expanded;
            btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            btn.setAttribute('aria-label', expanded ? 'कम पढ्नुहोस्' : 'थप पढ्नुहोस्');
            btn.setAttribute('title', expanded ? 'कम पढ्नुहोस्' : 'थप पढ्नुहोस्');
        });
    });
})();
</script>
