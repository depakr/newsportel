<?php
if ($previlage != 'All') {
    echo '<p class="alert alert-warning">Access denied. Only administrators can manage Trending & Update settings.</p>';
    return;
}
$settings = $obj->getSiteSettings();
$legacy = isset($settings['trending_update_show']) ? $settings['trending_update_show'] : '1';
$trending_show = isset($settings['trending_show']) && $settings['trending_show'] !== ''
    ? $settings['trending_show']
    : $legacy;
$update_show = isset($settings['update_show']) && $settings['update_show'] !== ''
    ? $settings['update_show']
    : $legacy;
$tags_count = isset($settings['trending_tags_count']) ? (int) $settings['trending_tags_count'] : 10;
$posts_count = isset($settings['update_posts_count']) ? (int) $settings['update_posts_count'] : 5;
$trending_bg = isset($settings['trending_banner_bg']) ? $settings['trending_banner_bg'] : '';
$update_bg = isset($settings['update_banner_bg']) ? $settings['update_banner_bg'] : '';
$update_after_ad_show = isset($settings['update_after_ad_show']) ? $settings['update_after_ad_show'] : '0';
$update_after_ad_mandatory = isset($settings['update_after_ad_mandatory']) ? $settings['update_after_ad_mandatory'] : '0';
$update_after_ad_cat_id = isset($settings['update_after_ad_cat_id']) ? (int) $settings['update_after_ad_cat_id'] : 0;
$default_after_ad_cat = $obj->ensureUpdateAfterAdCategory();
if ($update_after_ad_cat_id <= 0 && $default_after_ad_cat > 0) {
    $update_after_ad_cat_id = $default_after_ad_cat;
}
$tags_count = max(1, min(50, $tags_count));
$posts_count = max(1, min(20, $posts_count));
?>
<article class="module">
    <header>
        <h2>आजको चर्चामा & अपडेट (Trending & Update)</h2>
    </header>
    <section>
        <p class="help-block">Enable or disable each block separately on the homepage. Colors use theme defaults if left empty.</p>
        <form method="post" action="?fol=actpages&amp;page=act_trending_update_settings">
            <h4>आजको चर्चामा (Trending today tags)</h4>
            <div class="form-group">
                <label>
                    <input type="checkbox" name="trending_show" value="1" <?php echo ($trending_show === '1') ? 'checked' : ''; ?>>
                    Show <strong>आजको चर्चामा</strong> on frontend
                </label>
            </div>
            <div class="form-group">
                <label for="trending_tags_count">Number of tags to show</label>
                <input type="number" name="trending_tags_count" id="trending_tags_count" class="form-control" style="width:100px;" value="<?php echo (int) $tags_count; ?>" min="1" max="50">
                <p class="help-block">Tags come from news Keywords (Add/Edit News). If no keywords are used, category names from recent news are shown.</p>
            </div>
            <div class="form-group">
                <label for="trending_banner_bg">Trending section background (optional)</label>
                <input type="text" name="trending_banner_bg" id="trending_banner_bg" class="form-control" value="<?php echo htmlspecialchars($trending_bg, ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. #f5f5f5 or leave empty for theme">
            </div>

            <hr>

            <h4>अपडेट (Recent updates banner)</h4>
            <div class="form-group">
                <label>
                    <input type="checkbox" name="update_show" value="1" <?php echo ($update_show === '1') ? 'checked' : ''; ?>>
                    Show <strong>अपडेट</strong> on frontend
                </label>
            </div>
            <div class="form-group">
                <label for="update_posts_count">Number of posts in update carousel</label>
                <input type="number" name="update_posts_count" id="update_posts_count" class="form-control" style="width:100px;" value="<?php echo (int) $posts_count; ?>" min="1" max="20">
            </div>
            <div class="form-group">
                <label for="update_banner_bg">Update banner background (optional)</label>
                <input type="text" name="update_banner_bg" id="update_banner_bg" class="form-control" value="<?php echo htmlspecialchars($update_bg, ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. #dc3545 or #FF9800 or leave empty for theme">
            </div>

            <hr>

            <h4>अपडेट पछि विज्ञापन (Ad after update banner)</h4>
            <div class="form-group">
                <label>
                    <input type="checkbox" name="update_after_ad_show" value="1" <?php echo ($update_after_ad_show === '1') ? 'checked' : ''; ?>>
                    Show advertisement <strong>after</strong> the अपडेट banner on homepage
                </label>
            </div>
            <div class="form-group">
                <label>
                    <input type="checkbox" name="update_after_ad_mandatory" value="1" <?php echo ($update_after_ad_mandatory === '1') ? 'checked' : ''; ?>>
                    <strong>Mandatory</strong> — require at least one active ad in the selected position (save will warn if missing)
                </label>
            </div>
            <div class="form-group">
                <label for="update_after_ad_cat_id">Advertisement position</label>
                <select name="update_after_ad_cat_id" id="update_after_ad_cat_id" class="form-control" style="max-width:420px;">
                    <?php
                    $res_ad_cat = $obj->getAllData('ad_cat');
                    if ($res_ad_cat) {
                        while ($row_cat_ad = $res_ad_cat->fetch()) {
                            $cid = (int) $row_cat_ad['cat01id'];
                            $sel = ($cid === $update_after_ad_cat_id) ? ' selected' : '';
                            echo '<option value="' . $cid . '"' . $sel . '>' . htmlspecialchars($row_cat_ad['cat01category'], ENT_QUOTES, 'UTF-8') . '</option>';
                        }
                    }
                    ?>
                </select>
                <p class="help-block">Add ads under <strong>Advertisement</strong> with this position (default: <em>After Update Banner</em>). First active ad is shown full width below अपडेट.</p>
            </div>
            <button type="submit" name="btn_trending_update_settings" class="btn btn-primary">Save</button>
        </form>
    </section>
</article>
