<?php
/**
 * @var Functions $obj
 * @var array $ipos
 * @var string $sectionTitle
 * @var string $emptyMessage
 * @var bool $showTimeline
 */
if (!isset($ipos) || !is_array($ipos)) {
    $ipos = array();
}
$sectionTitle = isset($sectionTitle) ? $sectionTitle : 'आईपीओ';
$emptyMessage = isset($emptyMessage) ? $emptyMessage : 'यस खण्डमा कुनै आईपीओ छैन।';
$showTimeline = !empty($showTimeline);
require_once __DIR__ . '/ipo_helpers.php';
$ipoPageUrl = isset($ipoPageUrl) ? $ipoPageUrl : rtrim(SITE_URL, '/') . '/ipo.php';
$ipoSettings = isset($ipoSettings) && is_array($ipoSettings) ? $ipoSettings : array();
$ipoHighlightId = isset($ipoHighlightId) ? (int) $ipoHighlightId : 0;
?>
<section class="ipo-list-section" data-ipo-section>
    <div class="ipo-list-section-head">
        <h3 class="ipo-list-section-title"><?php echo htmlspecialchars($sectionTitle, ENT_QUOTES, 'UTF-8'); ?></h3>
        <span class="ipo-list-section-count" data-ipo-visible-count><?php echo count($ipos); ?></span>
    </div>

    <?php if (empty($ipos)): ?>
        <div class="ipo-empty-state">
            <i class="fa fa-inbox" aria-hidden="true"></i>
            <p><?php echo htmlspecialchars($emptyMessage, ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
    <?php else: ?>
        <div class="ipo-cards" data-ipo-cards>
            <?php foreach ($ipos as $r): ?>
                <?php
                $logoUrl = $obj->getIpoAssetUrl(isset($r['logo']) ? $r['logo'] : '', 'logo');
                $pdfUrl = $obj->getIpoAssetUrl(isset($r['prospectus_pdf']) ? $r['prospectus_pdf'] : '', 'pdf');
                $status = isset($r['status']) ? $r['status'] : '';
                $statusClass = ipo_status_css_class($status);
                $openAd = isset($r['opening_date']) ? $r['opening_date'] : '';
                $closeAd = isset($r['closing_date']) ? $r['closing_date'] : '';
                $openNp = ipo_format_nepali_date($obj, $openAd);
                $closeNp = ipo_format_nepali_date($obj, $closeAd);
                $units = (int) (isset($r['units']) ? $r['units'] : 0);
                $price = (float) (isset($r['price']) ? $r['price'] : 0);
                $issueSize = ipo_issue_size($units, $price);
                $timeline = ipo_timeline_meta($openAd, $closeAd);
                $searchBlob = strtolower(
                    (isset($r['company_name']) ? $r['company_name'] : '') . ' ' .
                    (isset($r['symbol']) ? $r['symbol'] : '') . ' ' .
                    $status
                );
                $endTs = strtotime($closeAd . ' 23:59:59');
                $openTs = strtotime($openAd . ' 00:00:00');
                $cardMod = 'ipo-card--' . strtolower($status);
                $ipoId = (int) (isset($r['id']) ? $r['id'] : 0);
                $isHighlighted = $ipoHighlightId > 0 && $ipoId === $ipoHighlightId;
                ?>
                <article class="ipo-card <?php echo htmlspecialchars($cardMod, ENT_QUOTES, 'UTF-8'); ?><?php echo $isHighlighted ? ' is-highlighted' : ''; ?>"
                    id="<?php echo $ipoId > 0 ? 'ipo-' . $ipoId : ''; ?>"
                    data-ipo-item
                    data-status="<?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?>"
                    data-search="<?php echo htmlspecialchars($searchBlob, ENT_QUOTES, 'UTF-8'); ?>"
                    data-close-ts="<?php echo (int) $endTs; ?>">
                    <div class="ipo-card-main">
                        <div class="ipo-card-brand">
                            <?php if ($logoUrl !== ''): ?>
                                <img class="ipo-card-logo" src="<?php echo htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="">
                            <?php else: ?>
                                <div class="ipo-card-logo ipo-card-logo--placeholder" aria-hidden="true">
                                    <?php echo htmlspecialchars(strtoupper(substr(isset($r['symbol']) ? $r['symbol'] : 'I', 0, 2)), ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                            <?php endif; ?>
                            <div class="ipo-card-titles">
                                <h4 class="ipo-card-company"><?php echo htmlspecialchars($r['company_name'], ENT_QUOTES, 'UTF-8'); ?></h4>
                                <span class="ipo-card-symbol">सिम्बल: <strong><?php echo htmlspecialchars($r['symbol'], ENT_QUOTES, 'UTF-8'); ?></strong></span>
                            </div>
                        </div>
                        <span class="ipo-status <?php echo $statusClass; ?>"><?php echo htmlspecialchars(ipo_status_label_np($status), ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>

                    <div class="ipo-card-metrics">
                        <div class="ipo-metric">
                            <span class="ipo-metric-label">प्रति कित्ता मूल्य</span>
                            <strong class="ipo-metric-value">रु. <?php echo number_format($price, 2); ?></strong>
                        </div>
                        <div class="ipo-metric">
                            <span class="ipo-metric-label">कुल कित्ता</span>
                            <strong class="ipo-metric-value"><?php echo ipo_format_units($units); ?></strong>
                            <small class="ipo-metric-sub">कित्ता</small>
                        </div>
                        <div class="ipo-metric">
                            <span class="ipo-metric-label">जारी रकम (अनुमानित)</span>
                            <strong class="ipo-metric-value"><?php echo ipo_format_money($issueSize); ?></strong>
                            <small class="ipo-metric-sub"><?php echo ipo_format_units($units); ?> × रु.<?php echo number_format($price, 0); ?></small>
                        </div>
                        <div class="ipo-metric ipo-metric--dates">
                            <span class="ipo-metric-label">आवेदन अवधि</span>
                            <strong class="ipo-metric-value ipo-metric-dates">
                                <time datetime="<?php echo htmlspecialchars($openAd, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($openAd, ENT_QUOTES, 'UTF-8'); ?></time>
                                <span class="ipo-date-sep">देखि</span>
                                <time datetime="<?php echo htmlspecialchars($closeAd, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($closeAd, ENT_QUOTES, 'UTF-8'); ?></time>
                            </strong>
                            <?php if ($openNp !== '' && $closeNp !== ''): ?>
                                <small class="ipo-metric-nepali"><i class="fa fa-calendar"></i> <?php echo htmlspecialchars($openNp, ENT_QUOTES, 'UTF-8'); ?> — <?php echo htmlspecialchars($closeNp, ENT_QUOTES, 'UTF-8'); ?></small>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($showTimeline && $timeline['state'] !== 'unknown'): ?>
                        <div class="ipo-timeline ipo-timeline--<?php echo htmlspecialchars($timeline['state'], ENT_QUOTES, 'UTF-8'); ?>">
                            <div class="ipo-timeline-bar" role="progressbar" aria-valuenow="<?php echo (int) $timeline['pct']; ?>" aria-valuemin="0" aria-valuemax="100">
                                <span class="ipo-timeline-fill" style="width:<?php echo (int) $timeline['pct']; ?>%"></span>
                            </div>
                            <div class="ipo-timeline-meta">
                                <span class="ipo-timeline-label"><?php echo htmlspecialchars($timeline['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php if (($status === 'Open' || $status === 'Upcoming') && $endTs > 0 && $timeline['state'] !== 'ended'): ?>
                                    <span class="ipo-countdown" data-end="<?php echo (int) $endTs; ?>" data-open="<?php echo (int) $openTs; ?>">—</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="ipo-card-inline-calc" data-price="<?php echo htmlspecialchars((string) $price, ENT_QUOTES, 'UTF-8'); ?>">
                        <span class="ipo-inline-calc-label"><i class="fa fa-calculator"></i> १० कित्ताको लागत:</span>
                        <strong class="ipo-inline-calc-value">रु. <?php echo number_format(10 * $price, 2); ?></strong>
                        <span class="ipo-inline-calc-sep">|</span>
                        <label class="ipo-inline-calc-custom">अन्य:
                            <input type="number" class="ipo-calc-units ipo-calc-units--inline" min="10" step="10" value="10" aria-label="कित्ता">
                        </label>
                        <button type="button" class="ipo-btn ipo-btn--sm ipo-calc-run">गणना</button>
                        <span class="ipo-calc-result ipo-calc-result--inline"></span>
                    </div>

                    <div class="ipo-card-actions">
                        <?php if ($pdfUrl !== ''): ?>
                            <a class="ipo-btn ipo-btn--outline" href="<?php echo htmlspecialchars($pdfUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">
                                <i class="fa fa-file-pdf-o" aria-hidden="true"></i> प्रॉस्पेक्टस पीडीएफ
                            </a>
                        <?php endif; ?>
                    </div>

                    <?php
                    $ipoShare = ipo_get_social_share_data($r, $obj, $ipoPageUrl, $ipoSettings);
                    ipo_render_card_share($ipoShare);
                    ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
