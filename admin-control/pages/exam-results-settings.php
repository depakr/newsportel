<?php
if ($previlage != 'All') {
    echo '<p class="alert alert-warning">Access denied.</p>';
    return;
}
$settings = $obj->getSiteSettings();
$show = isset($settings['exam_results_frontend_enabled']) ? $settings['exam_results_frontend_enabled'] : '1';
$auto = isset($settings['exam_results_auto_enabled']) ? $settings['exam_results_auto_enabled'] : '1';
$lastSync = isset($settings['exam_results_last_sync_at']) ? $settings['exam_results_last_sync_at'] : '';
$lastStatus = isset($settings['exam_results_last_sync_status']) ? $settings['exam_results_last_sync_status'] : '';
$lastMsg = isset($settings['exam_results_last_sync_message']) ? $settings['exam_results_last_sync_message'] : '';
$cronUrl = $obj->getExamResultsSyncCronUrl();
$preview = $obj->getExamResultsForDisplay();
$noticeCount = is_array($preview) && !empty($preview['notices']) ? count($preview['notices']) : 0;
?>
<article class="module">
    <header><h2>परीक्षा नतिजा / सूचना (Exam Results)</h2></header>
    <section>
        <p class="help-block">स्रोत: <a href="https://www.neb.gov.np/" target="_blank" rel="noopener">राष्ट्रिय परीक्षा बोर्ड (NEB)</a> + seed JSON</p>
        <p class="help-block">पृष्ठ: <a href="<?php echo htmlspecialchars(rtrim(SITE_URL, '/') . '/exam-results.php', ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">exam-results.php</a></p>
        <p class="help-block">डाटा फाइल: <code>data/nepal-exam-results.json</code> — सूचना/लिंक सम्पादन गर्न यो फाइल अपडेट गर्नुहोस्, पछि Sync now।</p>
        <?php if ($lastSync !== ''): ?>
        <p class="help-block"><strong>Last sync:</strong> <?php echo htmlspecialchars($lastSync, ENT_QUOTES, 'UTF-8'); ?>
            <?php if ($lastStatus !== ''): ?>(<?php echo htmlspecialchars($lastStatus, ENT_QUOTES, 'UTF-8'); ?>)<?php endif; ?>
            <?php if ($lastMsg !== ''): ?><br><small><?php echo htmlspecialchars($lastMsg, ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?>
        </p>
        <?php endif; ?>
        <?php if ($noticeCount > 0): ?>
        <p class="help-block"><strong>Cache preview:</strong> <?php echo (int) $noticeCount; ?> notices loaded.</p>
        <?php endif; ?>
        <form method="post" action="?fol=actpages&amp;page=act_exam_results_settings">
            <div class="form-group">
                <label><input type="checkbox" name="exam_results_frontend_enabled" value="1" <?php echo ($show === '1') ? 'checked' : ''; ?>> Show exam results page &amp; menu (परीक्षा नतिजा)</label>
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="exam_results_auto_enabled" value="1" <?php echo ($auto === '1') ? 'checked' : ''; ?>> Auto sync (NEB scrape + seed, max every 6 hours)</label>
            </div>
            <div class="form-group">
                <label>Cron URL</label>
                <input type="text" class="form-control" readonly value="<?php echo htmlspecialchars($cronUrl, ENT_QUOTES, 'UTF-8'); ?>" onclick="this.select();">
                <p class="help-block">Force: <code><?php echo htmlspecialchars($cronUrl . '&amp;force=1', ENT_QUOTES, 'UTF-8'); ?></code></p>
            </div>
            <button type="submit" name="btn_exam_results_settings" value="1" class="btn btn-primary">Save</button>
            <button type="submit" name="btn_exam_results_sync_now" value="1" class="btn btn-default">Sync now</button>
        </form>
    </section>
</article>
