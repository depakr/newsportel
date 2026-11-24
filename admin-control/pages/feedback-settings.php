<?php
if ($previlage != 'All') {
    echo '<p class="alert alert-warning">Access denied. Only administrators can manage feedback settings.</p>';
    return;
}
$settings = $obj->getSiteSettings();
$feedback_enabled = isset($settings['feedback_enabled']) ? $settings['feedback_enabled'] : '1';
$feedback_banned_words = isset($settings['feedback_banned_words']) ? $settings['feedback_banned_words'] : '';
$feedback_max_length = isset($settings['feedback_max_length']) ? $settings['feedback_max_length'] : '500';
$feedback_require_email = isset($settings['feedback_require_email']) ? $settings['feedback_require_email'] : '1';
$feedback_disallow_urls = isset($settings['feedback_disallow_urls']) ? $settings['feedback_disallow_urls'] : '0';
$feedback_banned_chars = isset($settings['feedback_banned_chars']) ? $settings['feedback_banned_chars'] : '';
$feedback_min_length = isset($settings['feedback_min_length']) ? $settings['feedback_min_length'] : '0';
?>
<article class="module">
    <header>
        <h2>Feedback settings</h2>
        <a href="?page=feedback-list" class="btn btn-default btn-sm"><i class="fa fa-list"></i> Feedback list</a>
    </header>
    <section>
        <form method="post" action="?fol=actpages&amp;page=act_feedback_settings">
            <p class="help-block">Control what users can post on news articles. Rules below block or reject feedback that does not meet your criteria.</p>
            <div class="form-group">
                <label>
                    <input type="checkbox" name="feedback_enabled" value="1" <?php echo ($feedback_enabled === '1') ? 'checked' : ''; ?>>
                    Enable feedback on news posts
                </label>
                <p class="help-block">When enabled, users can post feedback and replies on each news article. When disabled, the feedback section is hidden.</p>
            </div>
            <div class="form-group">
                <label for="feedback_banned_words">Banned words/phrases</label>
                <textarea name="feedback_banned_words" id="feedback_banned_words" class="form-control" rows="3" placeholder="One word or phrase per line, or comma-separated"><?php echo htmlspecialchars($feedback_banned_words, ENT_QUOTES, 'UTF-8'); ?></textarea>
                <p class="help-block">Feedback containing any of these will be rejected. One per line or comma-separated. Case-insensitive.</p>
            </div>
            <div class="form-group">
                <label>
                    <input type="checkbox" name="feedback_disallow_urls" value="1" <?php echo ($feedback_disallow_urls === '1') ? 'checked' : ''; ?>>
                    Disallow URLs in feedback
                </label>
                <p class="help-block">When checked, users cannot post feedback that contains links (e.g. http://, https://, www.).</p>
            </div>
            <div class="form-group">
                <label for="feedback_banned_chars">Banned characters</label>
                <input type="text" name="feedback_banned_chars" id="feedback_banned_chars" class="form-control" value="<?php echo htmlspecialchars($feedback_banned_chars, ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. &lt;&gt; or leave empty" maxlength="100">
                <p class="help-block">Comma-separated characters only (e.g. <code>&lt;,&gt;,{,},[,]</code>). Nepali/Devanagari text is allowed. Do not use spaces between items unless they are banned themselves.</p>
            </div>
            <div class="form-group">
                <label for="feedback_min_length">Min feedback length (characters)</label>
                <input type="number" name="feedback_min_length" id="feedback_min_length" class="form-control" value="<?php echo htmlspecialchars($feedback_min_length, ENT_QUOTES, 'UTF-8'); ?>" min="0" max="500">
                <p class="help-block">Minimum required. Use 0 to allow very short feedback.</p>
            </div>
            <div class="form-group">
                <label for="feedback_max_length">Max feedback length (characters)</label>
                <input type="number" name="feedback_max_length" id="feedback_max_length" class="form-control" value="<?php echo htmlspecialchars($feedback_max_length, ENT_QUOTES, 'UTF-8'); ?>" min="100" max="2000">
            </div>
            <div class="form-group">
                <label>
                    <input type="checkbox" name="feedback_require_email" value="1" <?php echo ($feedback_require_email === '1') ? 'checked' : ''; ?>>
                    Require email for feedback
                </label>
            </div>
            <button type="submit" name="btn_feedback_settings" class="btn btn-primary">Save feedback settings</button>
        </form>
    </section>
</article>
