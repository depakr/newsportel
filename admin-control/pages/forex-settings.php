<?php
if ($previlage != 'All') {
    echo '<p class="alert alert-warning">Access denied.</p>';
    return;
}
$settings = $obj->getSiteSettings();
$fx_show = isset($settings['forex_frontend_enabled']) ? $settings['forex_frontend_enabled'] : '1';
$fx_auto = isset($settings['forex_auto_enabled']) ? $settings['forex_auto_enabled'] : '1';
$fx_fb_auto = isset($settings['forex_facebook_auto']) ? $settings['forex_facebook_auto'] : '0';
$fx_fb_last = isset($settings['forex_facebook_last_post_at']) ? $settings['forex_facebook_last_post_at'] : '';
$fx_fb_last_id = isset($settings['forex_facebook_last_post_id']) ? $settings['forex_facebook_last_post_id'] : '';
$fbConnected = false;
require_once dirname(__DIR__, 2) . '/system/facebook_api.php';
$fbConnected = halchal_facebook_is_configured($settings);
$lastSync = isset($settings['forex_last_sync_at']) ? $settings['forex_last_sync_at'] : '';
$lastStatus = isset($settings['forex_last_sync_status']) ? $settings['forex_last_sync_status'] : '';
$lastMsg = isset($settings['forex_last_sync_message']) ? $settings['forex_last_sync_message'] : '';
$cronUrl = $obj->getForexSyncCronUrl();
$preview = $obj->getForexRatesForDisplayDate(date('Y-m-d'));
?>
<article class="module">
    <header><h2>FOREX (NRB Auto Sync)</h2></header>
    <section>
        <p class="help-block">स्रोत: <a href="https://www.nrb.org.np/forex/" target="_blank" rel="noopener">Nepal Rastra Bank</a> — आधिकारिक निःशुल्क API।</p>
        <p class="help-block">पृष्ठ: <a href="<?php echo htmlspecialchars(rtrim(SITE_URL, '/') . '/forex.php', ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">forex.php</a></p>
        <?php if ($lastSync !== ''): ?>
        <p class="help-block"><strong>Last sync:</strong> <?php echo htmlspecialchars($lastSync, ENT_QUOTES, 'UTF-8'); ?>
            <?php if ($lastStatus !== ''): ?>(<?php echo htmlspecialchars($lastStatus, ENT_QUOTES, 'UTF-8'); ?>)<?php endif; ?>
            <?php if ($lastMsg !== ''): ?><br><small><?php echo htmlspecialchars($lastMsg, ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?>
        </p>
        <?php endif; ?>
        <?php if (is_array($preview) && !empty($preview['rates'])): ?>
        <p class="help-block"><strong>Latest:</strong> <?php echo htmlspecialchars($preview['rate_date'], ENT_QUOTES, 'UTF-8'); ?> — <?php echo count($preview['rates']); ?> currencies</p>
        <?php endif; ?>
        <form method="post" action="?fol=actpages&amp;page=act_forex_settings">
            <div class="form-group">
                <label><input type="checkbox" name="forex_frontend_enabled" value="1" <?php echo ($fx_show === '1') ? 'checked' : ''; ?>> Show FOREX page &amp; menu</label>
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="forex_auto_enabled" value="1" <?php echo ($fx_auto === '1') ? 'checked' : ''; ?>> Auto sync from NRB</label>
            </div>

            <h4>Social sharing (Facebook)</h4>
            <?php if (!$fbConnected): ?>
            <p class="help-block alert alert-warning">Facebook Page जोडिएको छैन। पहिले <a href="?page=facebook-settings">Facebook settings</a> मा Page connect गर्नुहोस्।</p>
            <?php endif; ?>
            <div class="form-group">
                <label><input type="checkbox" name="forex_facebook_auto" value="1" <?php echo ($fx_fb_auto === '1') ? 'checked' : ''; ?> <?php echo $fbConnected ? '' : 'disabled'; ?>> Daily auto-post to Facebook Page (sync पछि, दिनमा एक पटक)</label>
                <p class="help-block">आजको NRB विनिमय दर + लिंक स्वचालित रूपमा Page मा पोस्ट हुन्छ।</p>
            </div>
            <?php if ($fx_fb_last !== ''): ?>
            <p class="help-block"><strong>Last Facebook post:</strong> <?php echo htmlspecialchars($fx_fb_last, ENT_QUOTES, 'UTF-8'); ?>
                <?php if ($fx_fb_last_id !== ''): ?><br><small>Post ID: <?php echo htmlspecialchars($fx_fb_last_id, ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?>
            </p>
            <?php endif; ?>

            <div class="form-group">
                <label>Cron URL</label>
                <input type="text" class="form-control" readonly value="<?php echo htmlspecialchars($cronUrl, ENT_QUOTES, 'UTF-8'); ?>" onclick="this.select();">
            </div>
            <button type="submit" name="btn_forex_settings" value="1" class="btn btn-primary">Save</button>
            <button type="submit" name="btn_forex_sync_now" value="1" class="btn btn-default">Sync now</button>
            <?php if ($fbConnected): ?>
            <button type="submit" name="btn_forex_fb_share" value="1" class="btn btn-info">Share to Facebook now</button>
            <?php endif; ?>
        </form>
    </section>
</article>
