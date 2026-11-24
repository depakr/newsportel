<?php
if ($previlage != 'All') {
    echo '<p class="alert alert-warning">Access denied.</p>';
    return;
}
$settings = $obj->getSiteSettings();
$show = isset($settings['patro_frontend_enabled']) ? $settings['patro_frontend_enabled'] : '1';
$auto = isset($settings['patro_auto_enabled']) ? $settings['patro_auto_enabled'] : '1';
$lastSync = isset($settings['patro_last_sync_at']) ? $settings['patro_last_sync_at'] : '';
$lastStatus = isset($settings['patro_last_sync_status']) ? $settings['patro_last_sync_status'] : '';
$lastMsg = isset($settings['patro_last_sync_message']) ? $settings['patro_last_sync_message'] : '';
$cronUrl = $obj->getPatroSyncCronUrl();
$preview = $obj->getPatroForDisplay();
?>
<article class="module">
    <header><h2>नेपाली पात्रो (Calendar)</h2></header>
    <section>
        <p class="help-block">बिदा/पर्व सूची: <code>data/nepal-holidays.json</code> (सम्पादन गर्न सकिन्छ)</p>
        <p class="help-block">पृष्ठ: <a href="<?php echo htmlspecialchars(rtrim(SITE_URL, '/') . '/patro.php', ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">patro.php</a></p>
        <?php if (is_array($preview) && !empty($preview['holidays'])): ?>
        <p class="help-block"><strong>Holidays loaded:</strong> <?php echo count($preview['holidays']); ?></p>
        <?php endif; ?>
        <?php if ($lastSync !== ''): ?>
        <p class="help-block"><strong>Last sync:</strong> <?php echo htmlspecialchars($lastSync, ENT_QUOTES, 'UTF-8'); ?>
            <?php if ($lastStatus !== ''): ?>(<?php echo htmlspecialchars($lastStatus, ENT_QUOTES, 'UTF-8'); ?>)<?php endif; ?>
            <?php if ($lastMsg !== ''): ?><br><small><?php echo htmlspecialchars($lastMsg, ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?>
        </p>
        <?php endif; ?>
        <form method="post" action="?fol=actpages&amp;page=act_patro_settings">
            <div class="form-group">
                <label><input type="checkbox" name="patro_frontend_enabled" value="1" <?php echo ($show === '1') ? 'checked' : ''; ?>> Show calendar page &amp; menu (पात्रो)</label>
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="patro_auto_enabled" value="1" <?php echo ($auto === '1') ? 'checked' : ''; ?>> Auto refresh calendar cache</label>
            </div>
            <div class="form-group">
                <label>Cron URL</label>
                <input type="text" class="form-control" readonly value="<?php echo htmlspecialchars($cronUrl, ENT_QUOTES, 'UTF-8'); ?>" onclick="this.select();">
            </div>
            <button type="submit" name="btn_patro_settings" value="1" class="btn btn-primary">Save</button>
            <button type="submit" name="btn_patro_sync_now" value="1" class="btn btn-default">Sync now</button>
        </form>
    </section>
</article>
