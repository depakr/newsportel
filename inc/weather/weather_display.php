<?php
if (!isset($wxData) || !is_array($wxData) || empty($wxData['cities'])) {
    return;
}
$cities = $wxData['cities'];
$wxSettings = isset($wxSettings) && is_array($wxSettings) ? $wxSettings : array();
$wxGeoMode = !empty($wxGeoMode);
$wxShowAllCities = !empty($wxShowAllCities);
$wxAskLocation = wx_use_geolocation($wxSettings);
$activeKey = isset($wxActiveCity) ? $wxActiveCity : '';
if (!$wxGeoMode && !$wxShowAllCities) {
    if ($activeKey === '' || !isset($cities[$activeKey])) {
        $defKey = wx_setting($wxSettings, 'weather_default_city', 'kathmandu');
        $activeKey = isset($cities[$defKey]) ? $defKey : array_keys($cities)[0];
    }
}
$city = (!$wxGeoMode && isset($cities[$activeKey])) ? $cities[$activeKey] : null;
$current = ($city && isset($city['current'])) ? $city['current'] : array();
$meta = wx_weather_meta(isset($current['code']) ? $current['code'] : 0);
$pageUrl = isset($wxPageUrl) ? $wxPageUrl : rtrim(SITE_URL, '/') . '/mausam.php';
$geoApiUrl = rtrim(SITE_URL, '/') . '/ajax/weather-geo.php';
$showHourly = wx_show_hourly($wxSettings);
$showDetails = wx_show_details($wxSettings);
$syncedAt = isset($wxData['synced_at']) ? $wxData['synced_at'] : '';
?>
<div class="halchal-wx" data-weather-root
     data-geo-url="<?php echo htmlspecialchars($geoApiUrl, ENT_QUOTES, 'UTF-8'); ?>"
     data-ask-location="<?php echo $wxAskLocation ? '1' : '0'; ?>"
     data-geo-mode="<?php echo $wxGeoMode ? '1' : '0'; ?>"
     data-show-hourly="<?php echo $showHourly ? '1' : '0'; ?>"
     data-show-details="<?php echo $showDetails ? '1' : '0'; ?>"
     data-page-url="<?php echo htmlspecialchars($pageUrl, ENT_QUOTES, 'UTF-8'); ?>"
     data-share-url="<?php echo htmlspecialchars(rtrim(SITE_URL, '/') . '/ajax/weather-share.php', ENT_QUOTES, 'UTF-8'); ?>">

    <div class="halchal-wx-page-head">
        <p class="halchal-wx-page-head__intro">
            तपाईंको <strong>सही स्थान</strong>, नेपालका <strong>सबै प्रमुख शहर</strong> वा जिल्ला केन्द्रको स्वचालित मौसम पूर्वानुमान।
        </p>
    </div>

    <?php if ($wxAskLocation): ?>
    <div class="halchal-wx-loc-prompt" id="halchal-wx-loc-prompt"<?php echo $wxGeoMode ? '' : ' hidden'; ?>>
        <div class="halchal-wx-loc-prompt__card">
            <p class="halchal-wx-loc-prompt__title">📍 मेरो स्थानको मौसम</p>
            <p class="halchal-wx-loc-prompt__text">सही तापक्रम र पूर्वानुमानका लागि ब्राउजरमा स्थान (Location) अनुमति दिनुहोस्।</p>
            <button type="button" class="btn btn-halchal-wx-primary" id="halchal-wx-loc-btn">स्थान अनुमति दिनुहोस्</button>
            <p class="halchal-wx-loc-prompt__error" id="halchal-wx-loc-error" role="alert"></p>
        </div>
    </div>

    <div class="halchal-wx-loc-loading" id="halchal-wx-loc-loading" hidden>
        <div class="halchal-wx-loc-loading__inner">
            <span class="halchal-wx-loc-loading__spinner" aria-hidden="true"></span>
            <span>तपाईंको स्थान पत्ता लगाइँदैछ…</span>
        </div>
    </div>
    <?php endif; ?>

    <nav class="halchal-wx-cities" aria-label="शहर छान्नुहोस्">
        <?php if ($wxAskLocation): ?>
        <a class="halchal-wx-cities__btn halchal-wx-cities__btn--loc<?php echo $wxGeoMode ? ' is-active' : ''; ?>"
           href="<?php echo htmlspecialchars($pageUrl . '?loc=1', ENT_QUOTES, 'UTF-8'); ?>"
           id="halchal-wx-loc-tab">📍 मेरो स्थान</a>
        <?php endif; ?>
        <a class="halchal-wx-cities__btn halchal-wx-cities__btn--all<?php echo $wxShowAllCities ? ' is-active' : ''; ?>"
           href="<?php echo htmlspecialchars($pageUrl . '?city=all', ENT_QUOTES, 'UTF-8'); ?>">🗺️ सबै शहर</a>
        <?php foreach ($cities as $key => $c): ?>
        <?php
        $tabUrl = $pageUrl . '?city=' . rawurlencode($key);
        $isActive = (!$wxGeoMode && !$wxShowAllCities && $key === $activeKey);
        ?>
        <a class="halchal-wx-cities__btn<?php echo $isActive ? ' is-active' : ''; ?>"
           href="<?php echo htmlspecialchars($tabUrl, ENT_QUOTES, 'UTF-8'); ?>">
            <?php echo htmlspecialchars($c['name_np'], ENT_QUOTES, 'UTF-8'); ?>
        </a>
        <?php endforeach; ?>
    </nav>

    <div class="halchal-wx-cities-mobile">
        <label class="visually-hidden" for="halchal-wx-city">शहर</label>
        <select id="halchal-wx-city" class="halchal-wx-cities-mobile__select" onchange="if(this.value){window.location.href=this.value;}">
            <?php if ($wxAskLocation): ?>
            <option value="<?php echo htmlspecialchars($pageUrl . '?loc=1', ENT_QUOTES, 'UTF-8'); ?>"<?php echo $wxGeoMode ? ' selected' : ''; ?>>📍 मेरो स्थान</option>
            <?php endif; ?>
            <option value="<?php echo htmlspecialchars($pageUrl . '?city=all', ENT_QUOTES, 'UTF-8'); ?>"<?php echo $wxShowAllCities ? ' selected' : ''; ?>>🗺️ सबै शहर</option>
            <?php foreach ($cities as $key => $c): ?>
            <option value="<?php echo htmlspecialchars($pageUrl . '?city=' . rawurlencode($key), ENT_QUOTES, 'UTF-8'); ?>"<?php echo (!$wxGeoMode && !$wxShowAllCities && $key === $activeKey) ? ' selected' : ''; ?>>
                <?php echo htmlspecialchars($c['name_np'], ENT_QUOTES, 'UTF-8'); ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>

    <?php
    $wxShare = null;
    $wxShareSynced = isset($wxData['synced_at']) ? $wxData['synced_at'] : '';
    if ($wxShowAllCities) {
        // Share uses default city snapshot for OG; overview has no single-city share.
    } elseif (!$wxGeoMode && $city) {
        $wxShare = wx_get_social_share_data($city, $pageUrl, $activeKey, false, $wxSettings, $wxShareSynced);
        wx_render_share_bar($wxShare, false);
    } elseif ($wxGeoMode) {
        $shareKey = wx_share_link_city_key(array(), '', true, $wxSettings);
        if (!isset($cities[$shareKey])) {
            $shareKey = in_array('kathmandu', array_keys($cities), true) ? 'kathmandu' : array_keys($cities)[0];
        }
        $wxShare = wx_get_social_share_data($cities[$shareKey], $pageUrl, $shareKey, true, $wxSettings, $wxShareSynced);
        wx_render_share_bar($wxShare, true);
    }
    ?>

    <div class="halchal-wx-geo-view" id="halchal-wx-geo-view"<?php echo $wxGeoMode ? '' : ' hidden'; ?>></div>

    <?php if ($wxShowAllCities):
        include __DIR__ . '/weather_cities_overview.php';
    else: ?>
    <div class="halchal-wx-city-view" id="halchal-wx-city-view"<?php echo $wxGeoMode ? ' hidden' : ''; ?>>
    <?php if ($city): ?>
    <section class="halchal-wx-hero" aria-label="हालको मौसम">
        <div class="halchal-wx-hero__main">
            <p class="halchal-wx-hero__city"><?php echo htmlspecialchars($city['name_np'], ENT_QUOTES, 'UTF-8'); ?></p>
            <p class="halchal-wx-hero__condition"><?php echo htmlspecialchars($meta['label_np'], ENT_QUOTES, 'UTF-8'); ?></p>
            <p class="halchal-wx-hero__temp">
                <?php echo isset($current['temp']) ? htmlspecialchars(wx_format_temp($current['temp']), ENT_QUOTES, 'UTF-8') : '—'; ?>
            </p>
        </div>
        <div class="halchal-wx-hero__icon" aria-hidden="true"><?php echo $meta['icon']; ?></div>
    </section>

    <?php if ($showDetails): ?>
    <div class="halchal-wx-details">
        <div class="halchal-wx-detail">
            <span class="halchal-wx-detail__icon" aria-hidden="true">🌡️</span>
            <span class="halchal-wx-detail__label">अनुभूति</span>
            <strong><?php echo isset($current['feels']) ? htmlspecialchars(wx_format_temp($current['feels']), ENT_QUOTES, 'UTF-8') : '—'; ?></strong>
        </div>
        <div class="halchal-wx-detail">
            <span class="halchal-wx-detail__icon" aria-hidden="true">💧</span>
            <span class="halchal-wx-detail__label">आर्द्रता</span>
            <strong><?php echo isset($current['humidity']) ? (int) $current['humidity'] . '%' : '—'; ?></strong>
        </div>
        <div class="halchal-wx-detail">
            <span class="halchal-wx-detail__icon" aria-hidden="true">💨</span>
            <span class="halchal-wx-detail__label">हावा</span>
            <strong><?php echo isset($current['wind']) ? htmlspecialchars(wx_format_wind($current['wind']), ENT_QUOTES, 'UTF-8') : '—'; ?></strong>
        </div>
    </div>
    <?php endif; ?>

    <?php
    require_once __DIR__ . '/weather_forecast_render.php';
    if ($showHourly && !empty($city['hourly'])) {
        echo wx_render_hourly_forecast($city['hourly']);
    }
    if (!empty($city['daily'])) {
        echo wx_render_daily_forecast($city['daily']);
    }
    ?>
    <?php endif; ?>
    </div>
    <?php endif; ?>

    <footer class="halchal-wx-source">
        <?php if ($syncedAt !== '' && !$wxGeoMode): ?>
        <p class="halchal-wx-source__line"><strong>अद्यावधिक:</strong> <?php echo htmlspecialchars($syncedAt, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>
        <p class="halchal-wx-source__line">
            <strong>स्रोत:</strong>
            <a href="https://open-meteo.com/" target="_blank" rel="noopener">Open-Meteo</a>
            (CC BY 4.0)
        </p>
    </footer>
</div>
<?php if ($wxAskLocation): ?>
<script src="<?php echo SITE_URL; ?>assets/js/halchal-weather-geo.js?v=4"></script>
<?php endif; ?>
