<?php
if ($previlage != 'All') {
    echo '<p class="alert alert-warning">Access denied.</p>';
    return;
}
$settings = $obj->getSiteSettings();
$show = isset($settings['nepse_frontend_enabled']) ? $settings['nepse_frontend_enabled'] : '1';
$auto = isset($settings['nepse_auto_enabled']) ? $settings['nepse_auto_enabled'] : '1';
$lastSync = isset($settings['nepse_last_sync_at']) ? $settings['nepse_last_sync_at'] : '';
$lastStatus = isset($settings['nepse_last_sync_status']) ? $settings['nepse_last_sync_status'] : '';
$lastMsg = isset($settings['nepse_last_sync_message']) ? $settings['nepse_last_sync_message'] : '';
$cronUrl = $obj->getNepseSyncCronUrl();
$preview = $obj->getNepseSnapshotForDisplay();
?>
<article class="module">
    <header><h2>NEPSE (Auto Sync)</h2></header>
    <section>
        <p class="help-block">स्रोत: Nepal Stock Exchange (unofficial public API)</p>
        <p class="help-block">पृष्ठ: <a href="<?php echo htmlspecialchars(rtrim(SITE_URL, '/') . '/nepse.php', ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">nepse.php</a></p>
        <?php if (is_array($preview) && !empty($preview['index']['value'])): ?>
        <p class="help-block"><strong>Latest index:</strong> <?php echo number_format((float) $preview['index']['value'], 2); ?></p>
        <?php endif; ?>
        <?php if ($lastSync !== ''): ?>
        <p class="help-block"><strong>Last sync:</strong> <?php echo htmlspecialchars($lastSync, ENT_QUOTES, 'UTF-8'); ?>
            <?php if ($lastStatus !== ''): ?>(<?php echo htmlspecialchars($lastStatus, ENT_QUOTES, 'UTF-8'); ?>)<?php endif; ?>
            <?php if ($lastMsg !== ''): ?><br><small><?php echo htmlspecialchars($lastMsg, ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?>
        </p>
        <?php endif; ?>
        <form method="post" action="?fol=actpages&amp;page=act_nepse_settings">
            <div class="form-group">
                <label><input type="checkbox" name="nepse_frontend_enabled" value="1" <?php echo ($show === '1') ? 'checked' : ''; ?>> Show NEPSE page &amp; menu</label>
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="nepse_auto_enabled" value="1" <?php echo ($auto === '1') ? 'checked' : ''; ?>> Auto sync NEPSE data</label>
            </div>
            <div class="form-group">
                <label>Cron URL</label>
                <input type="text" class="form-control" readonly value="<?php echo htmlspecialchars($cronUrl, ENT_QUOTES, 'UTF-8'); ?>" onclick="this.select();">
            </div>
            <button type="submit" name="btn_nepse_settings" value="1" class="btn btn-primary">Save</button>
            <button type="submit" name="btn_nepse_sync_now" value="1" class="btn btn-default">Sync now</button>
        </form>
    </section>
</article>
