<?php
if ($previlage != 'All') {
    echo '<p class="alert alert-warning">Access denied. Only administrators can manage Gemini settings.</p>';
    return;
}
$settings = $obj->getSiteSettings();
$gemini_api_key = isset($settings['gemini_api_key']) ? $settings['gemini_api_key'] : '';
$gemini_enabled_posts = isset($settings['gemini_enabled_posts']) ? $settings['gemini_enabled_posts'] : '1';
?>
<article class="module">
    <header>
        <h2>Gemini Settings</h2>
    </header>
    <section>
        <form method="post" action="?fol=actpages&amp;page=act_gemini_settings">
            <p class="help-block">Configure Google Gemini for AI-generated article summaries. Summaries appear on the frontend below the post thumbnail when generated.</p>

            <h4>API Settings</h4>
            <div class="form-group">
                <label for="gemini_api_key">Gemini API Key</label>
                <input type="password" name="gemini_api_key" id="gemini_api_key" class="form-control" value="<?php echo htmlspecialchars($gemini_api_key, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Enter your API key" autocomplete="off">
                <p class="help-block">Get your API key from <a href="https://aistudio.google.com/app/apikey" target="_blank" rel="noopener">Google AI Studio</a> or <a href="https://console.cloud.google.com/" target="_blank" rel="noopener">Google Cloud Console</a>. Leave empty to keep existing key.</p>
            </div>

            <h4>Enabled for content</h4>
            <div class="form-group">
                <label>
                    <input type="checkbox" name="gemini_enabled_posts" value="1" <?php echo ($gemini_enabled_posts === '1') ? 'checked' : ''; ?>>
                    Enable for News (Posts)
                </label>
                <p class="help-block">When enabled, you can use "Analyze &amp; Regenerate Summary" when editing a news article. The summary is shown on the article page below the main image.</p>
            </div>

            <button type="submit" name="btn_gemini_settings" class="btn btn-primary">Save Changes</button>
        </form>
    </section>
</article>
