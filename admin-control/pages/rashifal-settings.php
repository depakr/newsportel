<?php
if ($previlage != 'All') {
    echo '<p class="alert alert-warning">Access denied. Only administrators can manage Rashifal settings.</p>';
    return;
}
require_once dirname(__DIR__, 2) . '/inc/rashifal/rashifal_helpers.php';

$settings = $obj->getSiteSettings();
$rf_show = isset($settings['rashifal_frontend_enabled']) ? $settings['rashifal_frontend_enabled'] : '1';
$rf_auto = isset($settings['rashifal_auto_enabled']) ? $settings['rashifal_auto_enabled'] : '1';
$lastSync = isset($settings['rashifal_last_sync_at']) ? $settings['rashifal_last_sync_at'] : '';
$lastStatus = isset($settings['rashifal_last_sync_status']) ? $settings['rashifal_last_sync_status'] : '';
$lastMsg = isset($settings['rashifal_last_sync_message']) ? $settings['rashifal_last_sync_message'] : '';
$cronUrl = $obj->getRashifalSyncCronUrl();

$preview = rf_load_rashifal('daily');
$previewCount = isset($preview['items']) ? count($preview['items']) : 0;
$rf_fb_auto = isset($settings['rashifal_facebook_auto']) ? $settings['rashifal_facebook_auto'] : '0';
$rf_fb_period = rf_facebook_share_period($settings);
$rf_fb_last = isset($settings['rashifal_facebook_last_post_at']) ? $settings['rashifal_facebook_last_post_at'] : '';
$rf_fb_last_id = isset($settings['rashifal_facebook_last_post_id']) ? $settings['rashifal_facebook_last_post_id'] : '';
require_once dirname(__DIR__, 2) . '/system/facebook_api.php';
$fbConnected = halchal_facebook_is_configured($settings);
?>
<article class="module">
    <header>
        <h2>राशिफल (Auto Sync)</h2>
    </header>
    <section>
        <p class="help-block">स्रोत: <a href="https://www.hamropatro.com/rashifal" target="_blank" rel="noopener">Hamro Patro</a> — निःशुल्क, API key चाहिँदैन। दैनिक / साप्ताहिक / मासिक / वार्षिक स्वचालित सिङ्क हुन्छ।</p>
        <p class="help-block">पृष्ठ: <a href="<?php echo htmlspecialchars(rtrim(SITE_URL, '/') . '/rashifal.php', ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">rashifal.php</a></p>

        <?php if ($lastSync !== ''): ?>
        <p class="help-block">
            <strong>Last sync:</strong> <?php echo htmlspecialchars($lastSync, ENT_QUOTES, 'UTF-8'); ?>
            <?php if ($lastStatus !== ''): ?>(<?php echo htmlspecialchars($lastStatus, ENT_QUOTES, 'UTF-8'); ?>)<?php endif; ?>
            <?php if ($lastMsg !== ''): ?><br><small><?php echo htmlspecialchars($lastMsg, ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?>
        </p>
        <?php endif; ?>

        <?php if ($previewCount > 0): ?>
        <p class="help-block"><strong>Preview:</strong> <?php echo htmlspecialchars(isset($preview['title']) ? $preview['title'] : '', ENT_QUOTES, 'UTF-8'); ?> (<?php echo (int) $previewCount; ?> राशि)</p>
        <?php endif; ?>

        <form method="post" action="?fol=actpages&amp;page=act_rashifal_settings">
            <div class="form-group">
                <label>
                    <input type="checkbox" name="rashifal_frontend_enabled" value="1" <?php echo ($rf_show === '1') ? 'checked' : ''; ?>>
                    Show Rashifal page &amp; menu link
                </label>
            </div>
            <div class="form-group">
                <label>
                    <input type="checkbox" name="rashifal_auto_enabled" value="1" <?php echo ($rf_auto === '1') ? 'checked' : ''; ?>>
                    Auto sync from Hamro Patro
                </label>
                <p class="help-block">पृष्ठ खोल्दा वा cron बाट प्रति घण्टा सम्म एक पटक सिङ्क।</p>
            </div>
            <h4>Preview text limit (थप पढ्नुहोस्)</h4>
            <p class="help-block">प्रत्येक राशि कार्डमा देखिने अक्षर सीमा। यसपछि <em>थप पढ्नुहोस्</em> देखिन्छ।</p>
            <div class="row">
                <?php
                $rfLimits = rf_preview_default_limits();
                foreach (rf_periods() as $pKey => $pMeta):
                    $sKey = 'rashifal_preview_chars_' . $pKey;
                    $val = isset($settings[$sKey]) && (int) $settings[$sKey] > 0
                        ? (int) $settings[$sKey]
                        : $rfLimits[$pKey];
                ?>
                <div class="col-sm-6 col-md-3">
                    <div class="form-group">
                        <label for="<?php echo htmlspecialchars($sKey, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($pMeta['label_en'], ENT_QUOTES, 'UTF-8'); ?> (chars)</label>
                        <input type="number" min="80" max="2000" step="10" class="form-control" name="<?php echo htmlspecialchars($sKey, ENT_QUOTES, 'UTF-8'); ?>" id="<?php echo htmlspecialchars($sKey, ENT_QUOTES, 'UTF-8'); ?>" value="<?php echo (int) $val; ?>">
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <h4>Social sharing (Facebook)</h4>
            <?php if (!$fbConnected): ?>
            <p class="help-block alert alert-warning">Facebook Page जोडिएको छैन। पहिले <a href="?page=facebook-settings">Facebook settings</a> मा Page connect गर्नुहोस्।</p>
            <?php endif; ?>
            <div class="form-group">
                <label><input type="checkbox" name="rashifal_facebook_auto" value="1" <?php echo ($rf_fb_auto === '1') ? 'checked' : ''; ?> <?php echo $fbConnected ? '' : 'disabled'; ?>> Daily auto-post to Facebook Page (sync पछि, दिनमा एक पटक)</label>
                <p class="help-block">चयन गरिएको अवधिको राशिफल + लिंक Page मा स्वचालित पोस्ट हुन्छ। Facebook ले OG preview (शीर्षक/विवरण) देखाउँछ।</p>
            </div>
            <div class="form-group">
                <label for="rashifal_facebook_period">Facebook post period</label>
                <select class="form-control" name="rashifal_facebook_period" id="rashifal_facebook_period" style="max-width:280px;">
                    <?php foreach (rf_periods() as $pKey => $pMeta): ?>
                    <option value="<?php echo htmlspecialchars($pKey, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $rf_fb_period === $pKey ? ' selected' : ''; ?>>
                        <?php echo htmlspecialchars($pMeta['label_np'] . ' / ' . $pMeta['label_en'], ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if ($rf_fb_last !== ''): ?>
            <p class="help-block"><strong>Last Facebook post:</strong> <?php echo htmlspecialchars($rf_fb_last, ENT_QUOTES, 'UTF-8'); ?>
                <?php if ($rf_fb_last_id !== ''): ?><br><small>Post ID: <?php echo htmlspecialchars($rf_fb_last_id, ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?>
            </p>
            <?php endif; ?>

            <div class="form-group">
                <label>Cron URL (cPanel / scheduled task)</label>
                <input type="text" class="form-control" readonly value="<?php echo htmlspecialchars($cronUrl, ENT_QUOTES, 'UTF-8'); ?>" onclick="this.select();">
                <p class="help-block">दिनमा २–४ पटक चलाउनुहोस्। Force: <code><?php echo htmlspecialchars($cronUrl . '&amp;force=1', ENT_QUOTES, 'UTF-8'); ?></code></p>
            </div>
            <button type="submit" name="btn_rashifal_settings" value="1" class="btn btn-primary">Save settings</button>
            <button type="submit" name="btn_rashifal_sync_now" value="1" class="btn btn-default">Sync now</button>
            <?php if ($fbConnected): ?>
            <button type="submit" name="btn_rashifal_fb_share" value="1" class="btn btn-info">Share to Facebook now</button>
            <?php endif; ?>
        </form>
    </section>
</article>
