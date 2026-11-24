<?php
if ($previlage != 'All') {
    echo '<p class="alert alert-warning">Access denied. Only administrators can manage PWA settings.</p>';
    return;
}
$pwa = $obj->getPwaSettings();
$pwaInstallStats = $obj->getPwaInstallStats();
$site = $obj->getSiteSettings();
$site_title = isset($site['site_title']) ? $site['site_title'] : 'Halchal News';
$manifestUrl = rtrim(SITE_URL, '/') . '/manifest.json';
$swUrl = rtrim(SITE_URL, '/') . '/sw.js';
$pwaImgBase = IMAGE_URL . 'pwa/';
$pwaDirFs = APP_ROOT . '/assets/images/pwa/';
$displayOpts = array('standalone' => 'Standalone (app-like)', 'fullscreen' => 'Fullscreen', 'minimal-ui' => 'Minimal UI', 'browser' => 'Browser tab');
$orientOpts = array(
    'portrait-primary' => 'Portrait (primary)',
    'portrait' => 'Portrait',
    'landscape-primary' => 'Landscape (primary)',
    'landscape' => 'Landscape',
    'any' => 'Any',
);
?>
<link href="assets/css/site-setup-tabs.css" rel="stylesheet">
<style>
.pwa-status-badge { display: inline-block; padding: 4px 10px; border-radius: 4px; font-size: 12px; font-weight: 600; margin-left: 8px; }
.pwa-status-on { background: #dff0d8; color: #3c763d; }
.pwa-status-off { background: #f2dede; color: #a94442; }
.pwa-preview-box { background: #f8f9fa; border: 1px solid #e0e0e0; border-radius: 6px; padding: 12px; margin-top: 12px; }
.pwa-preview-box pre { max-height: 220px; overflow: auto; font-size: 11px; margin: 0; border: none; background: transparent; }
.pwa-icon-preview img { max-height: 72px; max-width: 72px; margin-bottom: 8px; border: 1px solid #ddd; border-radius: 8px; padding: 4px; background: #fff; }
.pwa-color-row { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.pwa-color-row input[type="color"] { width: 48px; height: 36px; padding: 2px; cursor: pointer; }
.pwa-install-stats { margin: 0 0 14px; padding: 0; list-style: none; }
.pwa-install-stats li { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #e8ecf0; font-size: 14px; }
.pwa-install-stats li:last-child { border-bottom: none; }
.pwa-install-stats strong { font-size: 18px; color: var(--hc-admin-accent, #e85d04); }
</style>
<form method="post" action="?fol=actpages&amp;page=act_pwa_settings" enctype="multipart/form-data" id="pwa-settings-form">
    <div class="row">
        <div class="col-sm-8 col-md-8 col-lg-9">
            <article class="module">
                <header>
                    <h2>PWA Settings
                        <?php if ($pwa['pwa_enabled'] === '1'): ?>
                            <span class="pwa-status-badge pwa-status-on">Enabled</span>
                        <?php else: ?>
                            <span class="pwa-status-badge pwa-status-off">Disabled</span>
                        <?php endif; ?>
                    </h2>
                </header>
                <section class="site-setup-section">
                    <p class="help-block">Configure Progressive Web App install, icons, colors, offline cache, and install prompt. Changes apply to <code>manifest.json</code> and <code>sw.js</code> served dynamically.</p>

                    <ul class="nav nav-tabs site-setup-tabs" role="tablist">
                        <li role="presentation" class="active"><a href="#pwa-tab-general" role="tab">General</a></li>
                        <li role="presentation"><a href="#pwa-tab-appearance" role="tab">Appearance</a></li>
                        <li role="presentation"><a href="#pwa-tab-icons" role="tab">Icons</a></li>
                        <li role="presentation"><a href="#pwa-tab-offline" role="tab">Offline &amp; cache</a></li>
                        <li role="presentation"><a href="#pwa-tab-install" role="tab">Install prompt</a></li>
                        <li role="presentation"><a href="#pwa-tab-push" role="tab">Push notifications</a></li>
                        <li role="presentation"><a href="#pwa-tab-advanced" role="tab">Advanced</a></li>
                    </ul>

                    <div class="tab-content site-setup-tab-content">
                        <div role="tabpanel" class="tab-pane active" id="pwa-tab-general">
                            <div class="form-group">
                                <label class="checkbox-inline">
                                    <input type="checkbox" name="pwa_enabled" value="1"<?php echo ($pwa['pwa_enabled'] === '1') ? ' checked' : ''; ?>>
                                    Enable Progressive Web App
                                </label>
                                <p class="help-block">When off, manifest link and service worker are not loaded on the public site.</p>
                            </div>
                            <div class="form-group">
                                <label for="pwa_name">App name</label>
                                <input type="text" name="pwa_name" id="pwa_name" class="form-control" value="<?php echo htmlspecialchars($pwa['pwa_name'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="<?php echo htmlspecialchars($site_title, ENT_QUOTES, 'UTF-8'); ?>">
                                <p class="help-block">Full name shown on install splash. Leave empty to use site title.</p>
                            </div>
                            <div class="row">
                                <div class="col-sm-6">
                                    <div class="form-group">
                                        <label for="pwa_short_name">Short name</label>
                                        <input type="text" name="pwa_short_name" id="pwa_short_name" class="form-control" maxlength="12" value="<?php echo htmlspecialchars($pwa['pwa_short_name'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="Max 12 chars">
                                        <p class="help-block">Home screen label (12 characters max).</p>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="form-group">
                                        <label for="pwa_lang">Language</label>
                                        <input type="text" name="pwa_lang" id="pwa_lang" class="form-control" value="<?php echo htmlspecialchars($pwa['pwa_lang'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="ne">
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="pwa_description">Description</label>
                                <textarea name="pwa_description" id="pwa_description" class="form-control" rows="2" placeholder="Shown in install dialog and app info"><?php echo htmlspecialchars($pwa['pwa_description'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                            </div>
                        </div>

                        <div role="tabpanel" class="tab-pane" id="pwa-tab-appearance">
                            <div class="row">
                                <div class="col-sm-6">
                                    <div class="form-group">
                                        <label for="pwa_theme_color">Theme color</label>
                                        <div class="pwa-color-row">
                                            <input type="color" id="pwa_theme_color_swatch" value="<?php echo htmlspecialchars($pwa['pwa_theme_color'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <input type="text" name="pwa_theme_color" id="pwa_theme_color" class="form-control" style="max-width:140px" value="<?php echo htmlspecialchars($pwa['pwa_theme_color'], ENT_QUOTES, 'UTF-8'); ?>">
                                        </div>
                                        <p class="help-block">Browser UI / status bar on mobile.</p>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="form-group">
                                        <label for="pwa_background_color">Background color</label>
                                        <div class="pwa-color-row">
                                            <input type="color" id="pwa_background_color_swatch" value="<?php echo htmlspecialchars($pwa['pwa_background_color'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <input type="text" name="pwa_background_color" id="pwa_background_color" class="form-control" style="max-width:140px" value="<?php echo htmlspecialchars($pwa['pwa_background_color'], ENT_QUOTES, 'UTF-8'); ?>">
                                        </div>
                                        <p class="help-block">Splash screen while app loads.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-sm-6">
                                    <div class="form-group">
                                        <label for="pwa_display">Display mode</label>
                                        <select name="pwa_display" id="pwa_display" class="form-control">
                                            <?php foreach ($displayOpts as $val => $label): ?>
                                            <option value="<?php echo htmlspecialchars($val, ENT_QUOTES, 'UTF-8'); ?>"<?php echo ($pwa['pwa_display'] === $val) ? ' selected' : ''; ?>><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="form-group">
                                        <label for="pwa_orientation">Orientation</label>
                                        <select name="pwa_orientation" id="pwa_orientation" class="form-control">
                                            <?php foreach ($orientOpts as $val => $label): ?>
                                            <option value="<?php echo htmlspecialchars($val, ENT_QUOTES, 'UTF-8'); ?>"<?php echo ($pwa['pwa_orientation'] === $val) ? ' selected' : ''; ?>><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="pwa_dir">Text direction</label>
                                <select name="pwa_dir" id="pwa_dir" class="form-control" style="max-width:200px">
                                    <option value="ltr"<?php echo ($pwa['pwa_dir'] === 'ltr') ? ' selected' : ''; ?>>Left to right (LTR)</option>
                                    <option value="rtl"<?php echo ($pwa['pwa_dir'] === 'rtl') ? ' selected' : ''; ?>>Right to left (RTL)</option>
                                    <option value="auto"<?php echo ($pwa['pwa_dir'] === 'auto') ? ' selected' : ''; ?>>Auto</option>
                                </select>
                            </div>
                        </div>

                        <div role="tabpanel" class="tab-pane" id="pwa-tab-icons">
                            <div class="form-group">
                                <label>Default icon source</label>
                                <div>
                                    <label class="radio-inline">
                                        <input type="radio" name="pwa_icon_mode" value="logo"<?php echo ($pwa['pwa_icon_mode'] !== 'favicon') ? ' checked' : ''; ?>> Site logo
                                    </label>
                                    <label class="radio-inline">
                                        <input type="radio" name="pwa_icon_mode" value="favicon"<?php echo ($pwa['pwa_icon_mode'] === 'favicon') ? ' checked' : ''; ?>> Favicon
                                    </label>
                                </div>
                                <p class="help-block">Used when custom PWA icons below are not uploaded. Upload 192×192 and 512×512 PNG for best install support.</p>
                            </div>
                            <div class="row">
                                <div class="col-sm-4">
                                    <div class="form-group pwa-icon-preview text-center">
                                        <label>Icon 192×192</label>
                                        <?php if ($pwa['pwa_icon_192'] && file_exists($pwaDirFs . $pwa['pwa_icon_192'])): ?>
                                            <div><img src="<?php echo htmlspecialchars($pwaImgBase . $pwa['pwa_icon_192'], ENT_QUOTES, 'UTF-8'); ?>?t=<?php echo time(); ?>" alt="192"></div>
                                            <label class="checkbox-inline"><input type="checkbox" name="pwa_clear_icon_192" value="1"> Remove</label>
                                        <?php endif; ?>
                                        <input type="file" name="pwa_icon_192_file" class="form-control" accept="image/png,image/jpeg,image/webp">
                                    </div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="form-group pwa-icon-preview text-center">
                                        <label>Icon 512×512</label>
                                        <?php if ($pwa['pwa_icon_512'] && file_exists($pwaDirFs . $pwa['pwa_icon_512'])): ?>
                                            <div><img src="<?php echo htmlspecialchars($pwaImgBase . $pwa['pwa_icon_512'], ENT_QUOTES, 'UTF-8'); ?>?t=<?php echo time(); ?>" alt="512"></div>
                                            <label class="checkbox-inline"><input type="checkbox" name="pwa_clear_icon_512" value="1"> Remove</label>
                                        <?php endif; ?>
                                        <input type="file" name="pwa_icon_512_file" class="form-control" accept="image/png,image/jpeg,image/webp">
                                    </div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="form-group pwa-icon-preview text-center">
                                        <label>Apple touch icon</label>
                                        <?php if ($pwa['pwa_apple_touch'] && file_exists($pwaDirFs . $pwa['pwa_apple_touch'])): ?>
                                            <div><img src="<?php echo htmlspecialchars($pwaImgBase . $pwa['pwa_apple_touch'], ENT_QUOTES, 'UTF-8'); ?>?t=<?php echo time(); ?>" alt="Apple"></div>
                                            <label class="checkbox-inline"><input type="checkbox" name="pwa_clear_apple_touch" value="1"> Remove</label>
                                        <?php endif; ?>
                                        <input type="file" name="pwa_apple_touch_file" class="form-control" accept="image/png,image/jpeg,image/webp">
                                        <p class="help-block">180×180 recommended for iOS.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div role="tabpanel" class="tab-pane" id="pwa-tab-offline">
                            <div class="form-group">
                                <label class="checkbox-inline">
                                    <input type="checkbox" name="pwa_offline_enabled" value="1"<?php echo ($pwa['pwa_offline_enabled'] === '1') ? ' checked' : ''; ?>>
                                    Enable offline caching (service worker)
                                </label>
                                <p class="help-block">Caches core CSS/JS and optional paths. HTML pages use network-first so news stays fresh.</p>
                            </div>
                            <div class="form-group">
                                <label for="pwa_cache_version">Cache version</label>
                                <input type="text" name="pwa_cache_version" id="pwa_cache_version" class="form-control" style="max-width:120px" value="<?php echo htmlspecialchars($pwa['pwa_cache_version'], ENT_QUOTES, 'UTF-8'); ?>">
                                <p class="help-block">Bump after logo/icon changes. Saving this form auto-increments the version. Also clears cached install icon in browsers.</p>
                            </div>
                            <div class="form-group">
                                <label for="pwa_cache_extra">Extra cache paths</label>
                                <textarea name="pwa_cache_extra" id="pwa_cache_extra" class="form-control" rows="5" placeholder="One path per line, relative to site root&#10;assets/css/halchal-engagement.css"><?php echo htmlspecialchars($pwa['pwa_cache_extra'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                                <p class="help-block">Relative paths only (one per line). Do not add external URLs.</p>
                            </div>
                        </div>

                        <div role="tabpanel" class="tab-pane" id="pwa-tab-install">
                            <div class="form-group">
                                <label class="checkbox-inline">
                                    <input type="checkbox" name="pwa_install_prompt" value="1"<?php echo ($pwa['pwa_install_prompt'] === '1') ? ' checked' : ''; ?>>
                                    Show install banner on supported browsers
                                </label>
                            </div>
                            <div class="form-group">
                                <label for="pwa_install_title">Banner title</label>
                                <input type="text" name="pwa_install_title" id="pwa_install_title" class="form-control" value="<?php echo htmlspecialchars($pwa['pwa_install_title'], ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="pwa_install_message">Banner message</label>
                                <input type="text" name="pwa_install_message" id="pwa_install_message" class="form-control" value="<?php echo htmlspecialchars($pwa['pwa_install_message'], ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="pwa_install_delay">Delay before showing (seconds)</label>
                                <input type="number" name="pwa_install_delay" id="pwa_install_delay" class="form-control" style="max-width:100px" min="0" max="120" value="<?php echo htmlspecialchars($pwa['pwa_install_delay'], ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="pwa_install_repeat_delay">Show again after “Not now” (seconds)</label>
                                <input type="number" name="pwa_install_repeat_delay" id="pwa_install_repeat_delay" class="form-control" style="max-width:120px" min="15" max="86400" value="<?php echo htmlspecialchars(isset($pwa['pwa_install_repeat_delay']) ? $pwa['pwa_install_repeat_delay'] : '90', ENT_QUOTES, 'UTF-8'); ?>">
                                <p class="help-block">Banner returns on the same visit and on later visits until the user installs. Minimum 15 seconds.</p>
                            </div>
                            <div class="form-group">
                                <label for="pwa_install_repeat_max">Max “Not now” dismissals (0 = unlimited)</label>
                                <input type="number" name="pwa_install_repeat_max" id="pwa_install_repeat_max" class="form-control" style="max-width:120px" min="0" max="999" value="<?php echo htmlspecialchars(isset($pwa['pwa_install_repeat_max']) ? $pwa['pwa_install_repeat_max'] : '0', ENT_QUOTES, 'UTF-8'); ?>">
                                <p class="help-block">After this many “Not now” clicks, the prompt stops until browser data is cleared. Use <strong>0</strong> to keep asking every time the repeat delay passes.</p>
                            </div>
                        </div>

                        <div role="tabpanel" class="tab-pane" id="pwa-tab-push">
                            <div class="form-group">
                                <label class="checkbox-inline">
                                    <input type="checkbox" name="news_push_enabled" value="1"<?php echo (isset($site['news_push_enabled']) && $site['news_push_enabled'] === '1') ? ' checked' : ''; ?>>
                                    Send push notification when news is published
                                </label>
                                <p class="help-block">Notifies PWA / browser subscribers via OneSignal when you publish a new article (not draft, not scheduled). Each article is pushed once.</p>
                            </div>
                            <div class="form-group">
                                <label for="onesignal_app_id">OneSignal App ID</label>
                                <input type="text" name="onesignal_app_id" id="onesignal_app_id" class="form-control" value="<?php echo htmlspecialchars(isset($site['onesignal_app_id']) ? $site['onesignal_app_id'] : '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx">
                            </div>
                            <div class="form-group">
                                <label for="onesignal_rest_api_key">OneSignal REST API Key</label>
                                <input type="password" name="onesignal_rest_api_key" id="onesignal_rest_api_key" class="form-control" value="<?php echo htmlspecialchars(isset($site['onesignal_rest_api_key']) ? $site['onesignal_rest_api_key'] : '', ENT_QUOTES, 'UTF-8'); ?>" autocomplete="new-password">
                                <p class="help-block">From OneSignal dashboard → Settings → Keys &amp; IDs. Keep this secret.</p>
                            </div>
                            <div class="alert alert-info" style="margin-top:12px">
                                <strong>Setup steps</strong>
                                <ol class="small" style="margin:8px 0 0;padding-left:18px">
                                    <li>Create a free app at <a href="https://onesignal.com" target="_blank" rel="noopener">onesignal.com</a></li>
                                    <li>Choose <strong>Web Push</strong> and enter your site URL <code><?php echo htmlspecialchars(rtrim(SITE_URL, '/'), ENT_QUOTES, 'UTF-8'); ?></code></li>
                                    <li>Copy App ID and REST API Key into the fields above</li>
                                    <li>Enable push + save — visitors will see a subscribe prompt on the site</li>
                                    <li>Publish a news article — all subscribers get a notification</li>
                                </ol>
                            </div>
                            <?php if ($obj->isNewsPushConfigured()): ?>
                                <p class="text-success small"><i class="fa fa-check-circle"></i> OneSignal credentials are saved.</p>
                            <?php else: ?>
                                <p class="text-warning small"><i class="fa fa-exclamation-triangle"></i> Add App ID and REST API Key to enable push.</p>
                            <?php endif; ?>
                        </div>

                        <div role="tabpanel" class="tab-pane" id="pwa-tab-advanced">
                            <div class="row">
                                <div class="col-sm-6">
                                    <div class="form-group">
                                        <label for="pwa_start_url">Start URL</label>
                                        <input type="text" name="pwa_start_url" id="pwa_start_url" class="form-control" value="<?php echo htmlspecialchars($pwa['pwa_start_url'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="./">
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="form-group">
                                        <label for="pwa_scope">Scope</label>
                                        <input type="text" name="pwa_scope" id="pwa_scope" class="form-control" value="<?php echo htmlspecialchars($pwa['pwa_scope'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="./">
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="pwa_categories">Categories</label>
                                <input type="text" name="pwa_categories" id="pwa_categories" class="form-control" value="<?php echo htmlspecialchars($pwa['pwa_categories'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="news">
                                <p class="help-block">Comma-separated (e.g. <code>news</code>, <code>magazines</code>).</p>
                            </div>
                            <div class="form-group">
                                <label for="pwa_id">Manifest <code>id</code></label>
                                <input type="text" name="pwa_id" id="pwa_id" class="form-control" value="<?php echo htmlspecialchars($pwa['pwa_id'], ENT_QUOTES, 'UTF-8'); ?>" placeholder="<?php echo htmlspecialchars(rtrim(SITE_URL, '/') . '/?pwa=1', ENT_QUOTES, 'UTF-8'); ?>">
                                <p class="help-block">Unique app id (URL recommended). Leave empty for automatic.</p>
                            </div>
                            <div class="form-group">
                                <label for="pwa_manifest_id">Legacy manifest id (optional)</label>
                                <input type="text" name="pwa_manifest_id" id="pwa_manifest_id" class="form-control" value="<?php echo htmlspecialchars($pwa['pwa_manifest_id'], ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                        </div>
                    </div>
                </section>
            </article>
        </div>
        <div class="col-sm-4 col-md-4 col-lg-3">
            <article class="module site-setup-save-panel">
                <header><h2>Save &amp; preview</h2></header>
                <section>
                    <p><strong>Install statistics</strong></p>
                    <ul class="pwa-install-stats">
                        <li><span>Total installs</span><strong><?php echo number_format((int) $pwaInstallStats['total']); ?></strong></li>
                        <li><span>Last 7 days</span><strong><?php echo number_format((int) $pwaInstallStats['last_7_days']); ?></strong></li>
                        <li><span>Last 30 days</span><strong><?php echo number_format((int) $pwaInstallStats['last_30_days']); ?></strong></li>
                    </ul>
                    <p class="help-block small">Counts unique devices when users install the app or open it from the home screen. iOS manual installs may be undercounted. Tracking starts after you upload the updated files.</p>
                    <hr>
                    <button type="submit" name="btn_pwa_settings" class="btn btn-primary btn-block">Save PWA settings</button>
                    <hr>
                    <p><strong>Live endpoints</strong></p>
                    <p class="small"><a href="<?php echo htmlspecialchars($manifestUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">manifest.json</a></p>
                    <p class="small"><a href="<?php echo htmlspecialchars($swUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">sw.js</a></p>
                    <div class="pwa-preview-box">
                        <strong class="small">Current manifest preview</strong>
                        <pre><?php
                        echo htmlspecialchars(
                            json_encode($obj->getPwaManifestArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                            ENT_QUOTES,
                            'UTF-8'
                        );
                        ?></pre>
                    </div>
                    <p class="help-block small" style="margin-top:10px">Test install on HTTPS or <code>localhost</code>. Clear site data in DevTools if the service worker does not update.</p>
                </section>
            </article>
        </div>
    </div>
</form>
<script>
(function() {
    function hex6(v) {
        v = (v || '').trim();
        if (/^#[0-9A-Fa-f]{6}$/.test(v)) return v;
        if (/^#[0-9A-Fa-f]{3}$/.test(v)) {
            var h = v.slice(1);
            return '#' + h[0]+h[0]+h[1]+h[1]+h[2]+h[2];
        }
        return null;
    }
    [['pwa_theme_color','pwa_theme_color_swatch'],['pwa_background_color','pwa_background_color_swatch']].forEach(function(ids) {
        var textEl = document.getElementById(ids[0]);
        var swatchEl = document.getElementById(ids[1]);
        if (!textEl || !swatchEl) return;
        swatchEl.addEventListener('input', function() { textEl.value = this.value; });
        textEl.addEventListener('input', function() { var h = hex6(this.value); if (h) swatchEl.value = h; });
        textEl.addEventListener('blur', function() { var h = hex6(this.value); if (h) { swatchEl.value = h; this.value = h; } });
    });
})();
(function() {
    function activateTab(paneId) {
        var panes = document.querySelectorAll('#pwa-settings-form .site-setup-tab-content > .tab-pane');
        var items = document.querySelectorAll('#pwa-settings-form .site-setup-tabs > li');
        for (var i = 0; i < panes.length; i++) panes[i].classList.remove('active');
        for (var j = 0; j < items.length; j++) items[j].classList.remove('active');
        var pane = document.getElementById(paneId);
        var link = document.querySelector('#pwa-settings-form .site-setup-tabs a[href="#' + paneId + '"]');
        if (pane) pane.classList.add('active');
        if (link && link.parentNode) link.parentNode.classList.add('active');
    }
    var tabMap = {
        general: 'pwa-tab-general', appearance: 'pwa-tab-appearance', icons: 'pwa-tab-icons',
        offline: 'pwa-tab-offline', install: 'pwa-tab-install', push: 'pwa-tab-push', advanced: 'pwa-tab-advanced'
    };
    document.addEventListener('DOMContentLoaded', function() {
        var hash = window.location.hash.replace(/^#/, '');
        if (hash && tabMap[hash]) activateTab(tabMap[hash]);
        var tabLinks = document.querySelectorAll('#pwa-settings-form .site-setup-tabs a[role="tab"]');
        for (var k = 0; k < tabLinks.length; k++) {
            tabLinks[k].addEventListener('click', function(e) {
                e.preventDefault();
                var href = this.getAttribute('href') || '';
                if (href.indexOf('#') === 0) {
                    activateTab(href.slice(1));
                    if (window.history && history.replaceState) {
                        history.replaceState(null, '', window.location.pathname + window.location.search + '#' + href.slice(5).replace(/^pwa-tab-/, ''));
                    }
                }
            });
        }
    });
})();
</script>
