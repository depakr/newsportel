<?php
if ($previlage != 'All') {
    echo '<p class="alert alert-warning">Access denied.</p>';
    return;
}
$settings = $obj->getSiteSettings();
$show = isset($settings['helpline_frontend_enabled']) ? $settings['helpline_frontend_enabled'] : '1';
$auto = isset($settings['helpline_auto_enabled']) ? $settings['helpline_auto_enabled'] : '1';
$lastSync = isset($settings['helpline_last_sync_at']) ? $settings['helpline_last_sync_at'] : '';
$lastStatus = isset($settings['helpline_last_sync_status']) ? $settings['helpline_last_sync_status'] : '';
$lastMsg = isset($settings['helpline_last_sync_message']) ? $settings['helpline_last_sync_message'] : '';
$cronUrl = $obj->getHelplineSyncCronUrl();
require_once dirname(__DIR__, 2) . '/inc/helpline/helpline_helpers.php';
$preview = $obj->getHelplineForDisplay();
$numCount = is_array($preview) ? helpline_count_numbers($preview) : 0;
?>
<article class="module">
    <header><h2>आपतकालीन हेल्पलाइन (Emergency Helplines)</h2></header>
    <section>
        <p class="help-block">स्रोत: <a href="https://nepalpolice.gov.np/stations/emergency-contacts/" target="_blank" rel="noopener">नेपाल प्रहरी</a> / गृह मन्त्रालय सूची</p>
        <p class="help-block">पृष्ठ: <a href="<?php echo htmlspecialchars(rtrim(SITE_URL, '/') . '/helpline.php', ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">helpline.php</a></p>
        <p class="help-block">डाटा फाइल: <code>data/nepal-emergency-helplines.json</code> — नम्बर थप्न/सच्याउन यो फाइल सम्पादन गर्नुहोस्।</p>
        <?php if ($lastSync !== ''): ?>
        <p class="help-block"><strong>Last sync:</strong> <?php echo htmlspecialchars($lastSync, ENT_QUOTES, 'UTF-8'); ?>
            <?php if ($lastStatus !== ''): ?>(<?php echo htmlspecialchars($lastStatus, ENT_QUOTES, 'UTF-8'); ?>)<?php endif; ?>
            <?php if ($lastMsg !== ''): ?><br><small><?php echo htmlspecialchars($lastMsg, ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?>
        </p>
        <?php endif; ?>
        <?php if ($numCount > 0): ?>
        <p class="help-block"><strong>Cache preview:</strong> <?php echo (int) $numCount; ?> helpline numbers.</p>
        <?php endif; ?>
        <form method="post" action="?fol=actpages&amp;page=act_helpline_settings">
            <div class="form-group">
                <label><input type="checkbox" name="helpline_frontend_enabled" value="1" <?php echo ($show === '1') ? 'checked' : ''; ?>> Show helpline page &amp; menu (हेल्पलाइन)</label>
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="helpline_auto_enabled" value="1" <?php echo ($auto === '1') ? 'checked' : ''; ?>> Auto sync from seed JSON (max every 24 hours)</label>
            </div>
            <div class="form-group">
                <label>Cron URL</label>
                <input type="text" class="form-control" readonly value="<?php echo htmlspecialchars($cronUrl, ENT_QUOTES, 'UTF-8'); ?>" onclick="this.select();">
                <p class="help-block">Force: <code><?php echo htmlspecialchars($cronUrl . '&amp;force=1', ENT_QUOTES, 'UTF-8'); ?></code></p>
            </div>
            <button type="submit" name="btn_helpline_settings" value="1" class="btn btn-primary">Save</button>
            <button type="submit" name="btn_helpline_sync_now" value="1" class="btn btn-default">Sync now</button>
        </form>
    </section>
</article>
