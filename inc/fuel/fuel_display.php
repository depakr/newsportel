<?php
if (!isset($fuelData) || !is_array($fuelData)) {
    return;
}
$zones = fuel_get_available_zones($fuelData);
$selectedKey = isset($_GET['zone']) ? trim((string) $_GET['zone']) : 'c';
$zone = fuel_get_zone($fuelData, $selectedKey);
if (!is_array($zone) && !empty($zones)) {
    $zone = $zones[0];
    $selectedKey = isset($zone['key']) ? $zone['key'] : 'c';
}
$history = isset($fuelData['history']) && is_array($fuelData['history']) ? $fuelData['history'] : array();
$prevRevision = isset($history[1]) && is_array($history[1]) ? $history[1] : null;
$pageUrl = rtrim(SITE_URL, '/') . '/fuel-prices.php';
$syncedAt = isset($fuelData['synced_at']) ? $fuelData['synced_at'] : '';
$rateDate = isset($fuelData['rate_date']) ? $fuelData['rate_date'] : '';
$bsDate = isset($fuelData['bs_date']) ? $fuelData['bs_date'] : '';

$fuelTypes = array(
    array('key' => 'petrol', 'label' => 'पेट्रोल', 'unit' => 'प्रति लिटर', 'icon' => '⛽'),
    array('key' => 'diesel', 'label' => 'डिजेल', 'unit' => 'प्रति लिटर', 'icon' => '🛢️'),
    array('key' => 'kerosene', 'label' => 'मट्टितेल', 'unit' => 'प्रति लिटर', 'icon' => '🔥'),
    array('key' => 'lpg', 'label' => 'एलपीजी ग्यास', 'unit' => 'प्रति सिलिन्डर', 'icon' => '🧯'),
);
?>
<div class="halchal-fuel" data-fuel-root>
    <div class="halchal-fuel-hero">
        <div class="halchal-fuel-hero__main">
            <span class="halchal-fuel-hero__eyebrow">नेपाल आयल निगम (NOC) — खुद्रा मूल्य</span>
            <?php if ($rateDate !== ''): ?>
            <p class="halchal-fuel-hero__date">हालको दर मिति: <strong><?php echo htmlspecialchars(fuel_format_date_display($rateDate, $bsDate), ENT_QUOTES, 'UTF-8'); ?></strong></p>
            <?php endif; ?>
            <?php if (is_array($zone)): ?>
            <p class="halchal-fuel-hero__zone">
                <span class="halchal-fuel-hero__zone-name"><?php echo htmlspecialchars(fuel_zone_display_name($zone), ENT_QUOTES, 'UTF-8'); ?></span>
                <span class="halchal-fuel-hero__zone-hint"><?php echo htmlspecialchars(fuel_zone_hint($zone), ENT_QUOTES, 'UTF-8'); ?></span>
            </p>
            <?php endif; ?>
        </div>
        <div class="halchal-fuel-hero__source">
            <span class="halchal-fuel-hero__source-label">स्रोत</span>
            <a href="https://noc.org.np/retailprice" target="_blank" rel="noopener">noc.org.np</a>
            <?php if ($syncedAt !== ''): ?>
            <span class="halchal-fuel-hero__sync">सिंक: <?php echo htmlspecialchars($syncedAt, ENT_QUOTES, 'UTF-8'); ?></span>
            <?php endif; ?>
        </div>
    </div>

    <?php
    if (is_array($zone)):
        $fuelSettings = isset($fuelSettings) && is_array($fuelSettings) ? $fuelSettings : (isset($obj) ? $obj->getSiteSettings() : array());
        $fuelShare = fuel_get_social_share_data($fuelData, $zone, $pageUrl, $selectedKey, $fuelSettings);
        fuel_render_share_bar($fuelShare);
    endif;
    ?>

    <?php if (count($zones) > 1): ?>
    <nav class="halchal-fuel-zones-nav" aria-label="क्षेत्र छान्नुहोस्">
        <?php foreach ($zones as $z):
            $zKey = isset($z['key']) ? $z['key'] : 'other';
            $isActive = ($zKey === $selectedKey);
            $href = $pageUrl . '?zone=' . rawurlencode($zKey);
        ?>
        <a href="<?php echo htmlspecialchars($href, ENT_QUOTES, 'UTF-8'); ?>" class="halchal-fuel-zones-nav__btn<?php echo $isActive ? ' is-active' : ''; ?>">
            <?php echo htmlspecialchars(fuel_zone_display_name($z), ENT_QUOTES, 'UTF-8'); ?>
        </a>
        <?php endforeach; ?>
    </nav>
    <?php endif; ?>

    <?php if (is_array($zone)): ?>
    <div class="halchal-fuel-cards">
        <?php foreach ($fuelTypes as $ft):
            $key = $ft['key'];
            $price = isset($zone[$key]) ? (float) $zone[$key] : 0;
            $delta = null;
            if (is_array($prevRevision) && isset($prevRevision[$key])) {
                $delta = fuel_price_delta($price, $prevRevision[$key]);
            }
            $cardClass = 'halchal-fuel-card halchal-fuel-card--' . $key;
            if ($key === 'lpg') {
                $cardClass .= ' halchal-fuel-card--lpg';
            }
        ?>
        <article class="<?php echo htmlspecialchars($cardClass, ENT_QUOTES, 'UTF-8'); ?>">
            <div class="halchal-fuel-card__top">
                <span class="halchal-fuel-card__icon" aria-hidden="true"><?php echo $ft['icon']; ?></span>
                <span class="halchal-fuel-card__label"><?php echo htmlspecialchars($ft['label'], ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <strong class="halchal-fuel-card__value"><?php echo fuel_format_npr($price); ?></strong>
            <span class="halchal-fuel-card__unit"><?php echo htmlspecialchars($ft['unit'], ENT_QUOTES, 'UTF-8'); ?></span>
            <?php if (is_array($delta)): ?>
            <span class="halchal-fuel-card__delta <?php echo fuel_delta_class($delta['diff']); ?>">
                अघिल्लो संशोधनबाट <?php echo fuel_delta_label($delta['diff']); ?>
            </span>
            <?php endif; ?>
        </article>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (count($zones) > 1): ?>
    <section class="halchal-fuel-section">
        <div class="halchal-fuel-section__head">
            <h2 class="halchal-fuel-section__title">सबै क्षेत्रका दर तुलना</h2>
            <p class="halchal-fuel-section__hint">पेट्रोल, डिजेल र एलपीजी — क्षेत्र अनुसार</p>
        </div>
        <div class="halchal-fuel-table-wrap">
            <table class="halchal-fuel-table">
                <thead>
                    <tr>
                        <th scope="col">क्षेत्र</th>
                        <th scope="col">पेट्रोल</th>
                        <th scope="col">डिजेल</th>
                        <th scope="col">मट्टितेल</th>
                        <th scope="col">एलपीजी</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($zones as $z):
                        $zKey = isset($z['key']) ? $z['key'] : '';
                        $rowActive = ($zKey === $selectedKey);
                    ?>
                    <tr class="<?php echo $rowActive ? 'is-active' : ''; ?>">
                        <td data-label="क्षेत्र">
                            <strong><?php echo htmlspecialchars(fuel_zone_display_name($z), ENT_QUOTES, 'UTF-8'); ?></strong>
                            <small><?php echo htmlspecialchars(fuel_zone_hint($z), ENT_QUOTES, 'UTF-8'); ?></small>
                        </td>
                        <td data-label="पेट्रोल"><?php echo fuel_format_npr_short($z['petrol']); ?></td>
                        <td data-label="डिजेल"><?php echo fuel_format_npr_short($z['diesel']); ?></td>
                        <td data-label="मट्टितेल"><?php echo fuel_format_npr_short($z['kerosene']); ?></td>
                        <td data-label="एलपीजी"><?php echo fuel_format_npr_short($z['lpg']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
    <?php endif; ?>

    <?php if (!empty($history)): ?>
    <section class="halchal-fuel-section">
        <div class="halchal-fuel-section__head">
            <h2 class="halchal-fuel-section__title">हालका मूल्य संशोधन</h2>
            <p class="halchal-fuel-section__hint">NOC ले घोषणा गरेका पछिल्ला दरहरू</p>
        </div>
        <div class="halchal-fuel-table-wrap">
            <table class="halchal-fuel-table halchal-fuel-table--history">
                <thead>
                    <tr>
                        <th scope="col">मिति</th>
                        <th scope="col">पेट्रोल</th>
                        <th scope="col">डिजेल</th>
                        <th scope="col">मट्टितेल</th>
                        <th scope="col">एलपीजी</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $i => $row):
                        $prev = isset($history[$i + 1]) ? $history[$i + 1] : null;
                        $dateLabel = !empty($row['rate_date']) ? fuel_format_date_display($row['rate_date'], isset($row['bs_date']) ? $row['bs_date'] : '') : $row['bs_date'];
                    ?>
                    <tr class="<?php echo $i === 0 ? 'is-latest' : ''; ?>">
                        <td data-label="मिति"><?php echo htmlspecialchars($dateLabel, ENT_QUOTES, 'UTF-8'); ?></td>
                        <?php foreach (array('petrol', 'diesel', 'kerosene', 'lpg') as $col):
                            $val = isset($row[$col]) ? (float) $row[$col] : 0;
                            $delta = (is_array($prev) && isset($prev[$col])) ? fuel_price_delta($val, $prev[$col]) : null;
                            $labels = array('petrol' => 'पेट्रोल', 'diesel' => 'डिजेल', 'kerosene' => 'मट्टितेल', 'lpg' => 'एलपीजी');
                        ?>
                        <td data-label="<?php echo $labels[$col]; ?>" class="<?php echo is_array($delta) ? fuel_delta_class($delta['diff']) : ''; ?>">
                            <?php echo fuel_format_npr_short($val); ?>
                            <?php if (is_array($delta) && $delta['diff'] != 0): ?>
                            <small class="halchal-fuel-cell-delta"><?php echo fuel_delta_label($delta['diff']); ?></small>
                            <?php endif; ?>
                        </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
    <?php endif; ?>

    <p class="halchal-fuel-note">नोट: मूल्य नेपाल आयल निगम (NOC) को आधिकारिक खुद्रा सूचीबाट स्वचालित रूपमा लिइन्छ। स्थानीय पम्प वा वितरकमा थोरै फरक हुन सक्छ।</p>
</div>
