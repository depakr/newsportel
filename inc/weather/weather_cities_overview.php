<?php
/**
 * All-cities weather overview grid (Nepal).
 */
if (!isset($cities) || !is_array($cities) || empty($cities)) {
    return;
}
$pageUrl = isset($pageUrl) ? $pageUrl : rtrim(SITE_URL, '/') . '/mausam.php';
$syncedAt = isset($syncedAt) ? $syncedAt : '';

$byProvince = array();
foreach ($cities as $key => $city) {
    $cat = wx_city_by_key($key);
    $province = ($cat && !empty($cat['province_np'])) ? $cat['province_np'] : 'अन्य';
    if (!isset($byProvince[$province])) {
        $byProvince[$province] = array();
    }
    $byProvince[$province][] = array('key' => $key, 'city' => $city);
}
uksort($byProvince, 'strnatcasecmp');
?>
<section class="halchal-wx-overview" aria-label="नेपालका सबै शहरको मौसम">
    <header class="halchal-wx-overview__head">
        <h2 class="halchal-wx-overview__title">नेपालका शहरहरू — हालको मौसम</h2>
        <p class="halchal-wx-overview__hint">शहरमा क्लिक गर्दा विस्तृत पूर्वानुमान खुल्छ। कुल <?php echo count($cities); ?> शहर।</p>
    </header>

    <?php foreach ($byProvince as $provinceName => $rows): ?>
    <div class="halchal-wx-overview__province">
        <h3 class="halchal-wx-overview__province-title"><?php echo htmlspecialchars($provinceName, ENT_QUOTES, 'UTF-8'); ?></h3>
        <div class="halchal-wx-overview__grid">
            <?php foreach ($rows as $row):
                $key = $row['key'];
                $city = $row['city'];
                $current = isset($city['current']) ? $city['current'] : array();
                $daily = isset($city['daily'][0]) ? $city['daily'][0] : array();
                $meta = wx_weather_meta(isset($current['code']) ? $current['code'] : 0);
                $detailUrl = $pageUrl . '?city=' . rawurlencode($key);
            ?>
            <a class="halchal-wx-overview__card" href="<?php echo htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8'); ?>">
                <div class="halchal-wx-overview__card-top">
                    <strong class="halchal-wx-overview__city"><?php echo htmlspecialchars($city['name_np'], ENT_QUOTES, 'UTF-8'); ?></strong>
                    <span class="halchal-wx-overview__icon" aria-hidden="true"><?php echo $meta['icon']; ?></span>
                </div>
                <p class="halchal-wx-overview__temp"><?php echo isset($current['temp']) ? htmlspecialchars(wx_format_temp($current['temp']), ENT_QUOTES, 'UTF-8') : '—'; ?></p>
                <p class="halchal-wx-overview__cond"><?php echo htmlspecialchars($meta['label_np'], ENT_QUOTES, 'UTF-8'); ?></p>
                <?php if (!empty($daily['temp_max']) || !empty($daily['temp_min'])): ?>
                <p class="halchal-wx-overview__range">
                    <?php if (!empty($daily['temp_max'])): ?>↑ <?php echo htmlspecialchars(wx_format_temp($daily['temp_max']), ENT_QUOTES, 'UTF-8'); ?><?php endif; ?>
                    <?php if (!empty($daily['temp_min'])): ?> · ↓ <?php echo htmlspecialchars(wx_format_temp($daily['temp_min']), ENT_QUOTES, 'UTF-8'); ?><?php endif; ?>
                </p>
                <?php endif; ?>
                <?php if (!empty($current['humidity']) || !empty($current['wind'])): ?>
                <p class="halchal-wx-overview__meta">
                    <?php if (!empty($current['humidity'])): ?>💧 <?php echo (int) $current['humidity']; ?>%<?php endif; ?>
                    <?php if (!empty($current['wind'])): ?><?php echo !empty($current['humidity']) ? ' · ' : ''; ?>💨 <?php echo htmlspecialchars(wx_format_wind($current['wind']), ENT_QUOTES, 'UTF-8'); ?><?php endif; ?>
                </p>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>

    <?php if ($syncedAt !== ''): ?>
    <p class="halchal-wx-overview__sync">अद्यावधिक: <?php echo htmlspecialchars($syncedAt, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>
</section>
