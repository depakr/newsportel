<?php
if ($previlage != 'All') {
    echo '<p class="alert alert-warning">Access denied.</p>';
    return;
}
require_once dirname(__DIR__, 2) . '/inc/weather/weather_helpers.php';

$settings = $obj->getSiteSettings();
$wx_show = wx_setting($settings, 'weather_frontend_enabled', '1');
$wx_auto = wx_setting($settings, 'weather_auto_enabled', '1');
$wx_interval = (int) wx_setting($settings, 'weather_sync_interval_min', '60');
$wx_forecast = (int) wx_setting($settings, 'weather_forecast_days', '7');
$wx_default = wx_setting($settings, 'weather_default_city', 'kathmandu');
$wx_hourly = wx_setting($settings, 'weather_show_hourly', '1');
$wx_details = wx_setting($settings, 'weather_show_details', '1');
$wx_ask_loc = wx_setting($settings, 'weather_ask_location', '1');
$wx_fb_auto = wx_setting($settings, 'weather_facebook_auto', '0');
$wx_fb_city = wx_facebook_share_city_key($settings);
$wx_fb_last = wx_setting($settings, 'weather_facebook_last_post_at', '');
$wx_fb_last_id = wx_setting($settings, 'weather_facebook_last_post_id', '');
$fbConnected = function_exists('halchal_facebook_is_configured') ? halchal_facebook_is_configured($settings) : false;
if (!$fbConnected) {
    require_once dirname(__DIR__, 2) . '/system/facebook_api.php';
    $fbConnected = halchal_facebook_is_configured($settings);
}
$enabled = wx_parse_enabled_cities(wx_setting($settings, 'weather_enabled_cities', implode(',', wx_default_enabled_city_keys())));
$lastSync = wx_setting($settings, 'weather_last_sync_at', '');
$lastStatus = wx_setting($settings, 'weather_last_sync_status', '');
$lastMsg = wx_setting($settings, 'weather_last_sync_message', '');
$cronUrl = $obj->getWeatherSyncCronUrl();
$preview = wx_load_weather($settings);
$previewCount = is_array($preview) && !empty($preview['cities']) ? count($preview['cities']) : 0;
?>
<article class="module">
    <header><h2>मौसम / Weather (Open-Meteo Auto Sync)</h2></header>
    <section>
        <p class="help-block">स्रोत: <a href="https://open-meteo.com/" target="_blank" rel="noopener">Open-Meteo</a> — निःशुल्क, API key चाहिँदैन, स्वचालित।</p>
        <p class="help-block">पृष्ठ: <a href="<?php echo htmlspecialchars(rtrim(SITE_URL, '/') . '/mausam.php', ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">mausam.php</a></p>
        <?php if ($lastSync !== ''): ?>
        <p class="help-block"><strong>Last sync:</strong> <?php echo htmlspecialchars($lastSync, ENT_QUOTES, 'UTF-8'); ?>
            <?php if ($lastStatus !== ''): ?>(<?php echo htmlspecialchars($lastStatus, ENT_QUOTES, 'UTF-8'); ?>)<?php endif; ?>
            <?php if ($lastMsg !== ''): ?><br><small><?php echo htmlspecialchars($lastMsg, ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?>
        </p>
        <?php endif; ?>
        <?php if ($previewCount > 0): ?>
        <p class="help-block"><strong>Cache:</strong> <?php echo (int) $previewCount; ?> cities loaded</p>
        <?php endif; ?>

        <form method="post" action="?fol=actpages&amp;page=act_weather_settings">
            <h4>Basic</h4>
            <div class="form-group">
                <label><input type="checkbox" name="weather_frontend_enabled" value="1" <?php echo ($wx_show === '1') ? 'checked' : ''; ?>> Show मौसम page &amp; menu</label>
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="weather_auto_enabled" value="1" <?php echo ($wx_auto === '1') ? 'checked' : ''; ?>> Auto sync from Open-Meteo</label>
                <p class="help-block">पृष्ठ खोल्दा वा cron बाट सेट गरिएको अन्तरालमा सिङ्क।</p>
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="weather_ask_location" value="1" <?php echo ($wx_ask_loc === '1') ? 'checked' : ''; ?>> Ask browser location permission (मेरो स्थान)</label>
                <p class="help-block">सक्रिय हुँदा मौसम पृष्ठमा प्रयोगकर्ताको सही GPS स्थानबाट लाइभ मौसम देखिन्छ।</p>
            </div>

            <h4>Advanced settings</h4>
            <div class="row">
                <div class="col-sm-6 col-md-3">
                    <div class="form-group">
                        <label for="weather_sync_interval_min">Sync interval (minutes)</label>
                        <select class="form-control" name="weather_sync_interval_min" id="weather_sync_interval_min">
                            <?php foreach (array(30, 60, 120, 180, 360) as $opt): ?>
                            <option value="<?php echo (int) $opt; ?>"<?php echo $wx_interval === $opt ? ' selected' : ''; ?>><?php echo (int) $opt; ?> min</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-sm-6 col-md-3">
                    <div class="form-group">
                        <label for="weather_forecast_days">Forecast days</label>
                        <select class="form-control" name="weather_forecast_days" id="weather_forecast_days">
                            <?php for ($d = 3; $d <= 10; $d++): ?>
                            <option value="<?php echo $d; ?>"<?php echo $wx_forecast === $d ? ' selected' : ''; ?>><?php echo $d; ?> days</option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
                <div class="col-sm-6 col-md-3">
                    <div class="form-group">
                        <label for="weather_default_city">Default city</label>
                        <select class="form-control" name="weather_default_city" id="weather_default_city">
                            <?php foreach (wx_city_catalog() as $c): ?>
                            <option value="<?php echo htmlspecialchars($c['key'], ENT_QUOTES, 'UTF-8'); ?>"<?php echo $wx_default === $c['key'] ? ' selected' : ''; ?>>
                                <?php echo htmlspecialchars($c['name_np'] . ' / ' . $c['name_en'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-sm-6">
                    <div class="form-group">
                        <label><input type="checkbox" name="weather_show_hourly" value="1" <?php echo ($wx_hourly === '1') ? 'checked' : ''; ?>> Show 24-hour forecast</label>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="form-group">
                        <label><input type="checkbox" name="weather_show_details" value="1" <?php echo ($wx_details === '1') ? 'checked' : ''; ?>> Show feels / humidity / wind</label>
                    </div>
                </div>
            </div>

            <h4>Enabled cities <small>(<?php echo count(wx_city_catalog()); ?> Nepal locations)</small></h4>
            <p class="help-block">चयन गरिएका शहरहरू मात्र सिङ्क र सार्वजनिक पृष्ठमा देखिन्छन्। सबै शहर सक्षम गर्न Admin → Sync now चलाउनुहोस् (पहिलो पटक १–२ मिनेट लाग्न सक्छ)।</p>
            <p class="help-block">
                <button type="button" class="btn btn-xs btn-default" id="wx-select-all-cities">सबै छान्नुहोस्</button>
                <button type="button" class="btn btn-xs btn-default" id="wx-select-none-cities">सबै हटाउनुहोस्</button>
                <button type="button" class="btn btn-xs btn-default" id="wx-select-default-cities">पूर्वनिर्धारित (११ शहर)</button>
            </p>
            <?php foreach (wx_city_catalog_grouped() as $group): ?>
            <h5 style="margin-top:1rem;"><?php echo htmlspecialchars($group['province_np'], ENT_QUOTES, 'UTF-8'); ?></h5>
            <div class="row">
                <?php foreach ($group['cities'] as $c): ?>
                <div class="col-sm-6 col-md-4">
                    <label style="font-weight:normal;display:block;margin-bottom:8px;">
                        <input type="checkbox" class="wx-city-checkbox" name="weather_enabled_cities[]" value="<?php echo htmlspecialchars($c['key'], ENT_QUOTES, 'UTF-8'); ?>"
                            <?php echo in_array($c['key'], $enabled, true) ? 'checked' : ''; ?>>
                        <?php echo htmlspecialchars($c['name_np'] . ' (' . $c['name_en'] . ')', ENT_QUOTES, 'UTF-8'); ?>
                    </label>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>
            <script>
            (function () {
                var allBtn = document.getElementById('wx-select-all-cities');
                var noneBtn = document.getElementById('wx-select-none-cities');
                var defBtn = document.getElementById('wx-select-default-cities');
                var boxes = document.querySelectorAll('.wx-city-checkbox');
                var defaults = <?php echo json_encode(wx_default_enabled_city_keys()); ?>;
                if (allBtn) allBtn.addEventListener('click', function () {
                    boxes.forEach(function (b) { b.checked = true; });
                });
                if (noneBtn) noneBtn.addEventListener('click', function () {
                    boxes.forEach(function (b) { b.checked = false; });
                });
                if (defBtn) defBtn.addEventListener('click', function () {
                    boxes.forEach(function (b) {
                        b.checked = defaults.indexOf(b.value) !== -1;
                    });
                });
            })();
            </script>

            <h4>Social sharing (Facebook)</h4>
            <?php if (!$fbConnected): ?>
            <p class="help-block alert alert-warning">Facebook Page जोडिएको छैन। पहिले <a href="?page=facebook-settings">Facebook settings</a> मा Page connect गर्नुहोस्।</p>
            <?php endif; ?>
            <div class="form-group">
                <label><input type="checkbox" name="weather_facebook_auto" value="1" <?php echo ($wx_fb_auto === '1') ? 'checked' : ''; ?> <?php echo $fbConnected ? '' : 'disabled'; ?>> Daily auto-post to Facebook Page (cron sync पछि, दिनमा एक पटक)</label>
                <p class="help-block">चयन गरिएको शहरको मौसम + लिंक स्वचालित रूपमा Page मा पोस्ट हुन्छ।</p>
            </div>
            <div class="form-group">
                <label for="weather_facebook_city">Facebook post city</label>
                <select class="form-control" name="weather_facebook_city" id="weather_facebook_city" style="max-width:320px;">
                    <?php foreach (wx_city_catalog() as $c): ?>
                    <option value="<?php echo htmlspecialchars($c['key'], ENT_QUOTES, 'UTF-8'); ?>"<?php echo $wx_fb_city === $c['key'] ? ' selected' : ''; ?>>
                        <?php echo htmlspecialchars($c['name_np'] . ' / ' . $c['name_en'], ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($wx_fb_last !== ''): ?>
            <p class="help-block"><strong>Last Facebook post:</strong> <?php echo htmlspecialchars($wx_fb_last, ENT_QUOTES, 'UTF-8'); ?>
                <?php if ($wx_fb_last_id !== ''): ?><br><small>Post ID: <?php echo htmlspecialchars($wx_fb_last_id, ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?>
            </p>
            <?php endif; ?>

            <div class="form-group" style="margin-top:1rem;">
                <label>Cron URL</label>
                <input type="text" class="form-control" readonly value="<?php echo htmlspecialchars($cronUrl, ENT_QUOTES, 'UTF-8'); ?>" onclick="this.select();">
                <p class="help-block">हरेक १–२ घण्टामा चलाउनुहोस्। Force: <code><?php echo htmlspecialchars($cronUrl . '&amp;force=1', ENT_QUOTES, 'UTF-8'); ?></code></p>
            </div>

            <button type="submit" name="btn_weather_settings" value="1" class="btn btn-primary">Save settings</button>
            <button type="submit" name="btn_weather_sync_now" value="1" class="btn btn-default">Sync now</button>
            <?php if ($fbConnected): ?>
            <button type="submit" name="btn_weather_fb_share" value="1" class="btn btn-info">Share to Facebook now</button>
            <?php endif; ?>
        </form>
    </section>
</article>
