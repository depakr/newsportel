<?php
require_once __DIR__ . '/system/application_top.php';
if (!$obj->isWeatherFrontendEnabled()) {
    header('Location: ' . rtrim(SITE_URL, '/') . '/index.php', true, 302);
    exit;
}

$thePage = 'mausam';

require_once __DIR__ . '/inc/weather/weather_helpers.php';

$wxSettings = $obj->getSiteSettings();
$wxData = wx_load_weather($wxSettings);
$obj->deferFeatureAutoSync('weather');

$wxUseGeo = wx_use_geolocation($wxSettings);
$wxGeoMode = $wxUseGeo && isset($_GET['loc']) && !isset($_GET['city']);
$wxActiveCity = isset($_GET['city']) ? strtolower(trim((string) $_GET['city'])) : '';
if (!$wxGeoMode && $wxActiveCity !== '') {
    $wxActiveCity = wx_normalize_city_key($wxActiveCity);
}
$wxShowAllCities = (!$wxGeoMode && $wxActiveCity === 'all');
if (!$wxGeoMode && $wxActiveCity === '' && !$wxShowAllCities) {
    $wxActiveCity = wx_normalize_city_key(wx_setting($wxSettings, 'weather_default_city', 'kathmandu'));
}
$wxPageUrl = rtrim(SITE_URL, '/') . '/mausam.php';

$wxOgMeta = null;
if (is_array($wxData) && !empty($wxData['cities'])) {
    if ($wxShowAllCities) {
        $cityCount = count($wxData['cities']);
        $siteTitle = $obj->getSiteSetting('site_title', 'Halchal');
        $wxOgMeta = array(
            'title' => 'नेपालका ' . $cityCount . ' शहरको मौसम | ' . $siteTitle,
            'description' => 'नेपालका सबै प्रमुख शहर र जिल्ला केन्द्रको हालको तापक्रम, मौसम अवस्था र दैनिक पूर्वानुमान। प्रदेश अनुसार हेर्नुहोस्।',
            'url' => $wxPageUrl . '?city=all',
        );
    } else {
        if ($wxGeoMode) {
            $ogCityKey = wx_share_link_city_key(array(), '', true, $wxSettings);
        } else {
            $ogCityKey = $wxActiveCity;
        }
        if ($ogCityKey === '' || !isset($wxData['cities'][$ogCityKey])) {
            $ogCityKey = wx_share_link_city_key(array(), 'kathmandu', false, $wxSettings);
        }
        if (!isset($wxData['cities'][$ogCityKey])) {
            $cityKeys = array_keys($wxData['cities']);
            $ogCityKey = in_array('kathmandu', $cityKeys, true) ? 'kathmandu' : $cityKeys[0];
        }
        $wxOgMeta = wx_build_og_meta($wxData['cities'][$ogCityKey], $wxPageUrl, $ogCityKey, $wxGeoMode, $wxSettings);
    }
}

include __DIR__ . '/inc/headerSec.php';
?>
<body>
<?php include __DIR__ . '/inc/header.php'; ?>
<link rel="stylesheet" href="<?php echo SITE_URL; ?>assets/css/halchal-weather.css?v=10">
<link rel="stylesheet" href="<?php echo SITE_URL; ?>assets/css/halchal-weather-forecast.css?v=1">
<main id="main-content" class="site-section halchal-weather-page">
    <div class="container margin-top margin-bottom">
        <article class="module">
            <header>
                <h1>मौसम पूर्वानुमान</h1>
            </header>
            <section>
                <?php if (is_array($wxData) && !empty($wxData['cities'])):
                    include __DIR__ . '/inc/weather/weather_display.php';
                else: ?>
                    <div class="alert alert-warning" role="alert">
                        <p><strong>मौसम डाटा अहिले उपलब्ध छैन।</strong></p>
                        <p>प्रणालीले Open-Meteo बाट स्वचालित सिङ्क गरेपछि यहाँ देखाइनेछ। Admin → Weather → Sync now चलाउनुहोस्।</p>
                    </div>
                <?php endif; ?>
            </section>
        </article>
    </div>
</main>
<?php include __DIR__ . '/inc/footer.php'; ?>
</body>
</html>
