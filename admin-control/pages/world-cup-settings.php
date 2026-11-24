<?php
if ($previlage != 'All') {
    echo '<p class="alert alert-warning">Access denied. Only administrators can manage World Cup settings.</p>';
    return;
}
$settings = $obj->getSiteSettings();
$wc_show = isset($settings['world_cup_show']) ? $settings['world_cup_show'] : '0';
$wc_refresh = isset($settings['world_cup_auto_refresh']) ? $settings['world_cup_auto_refresh'] : '60';
$wc_cache = isset($settings['world_cup_cache_ttl']) ? $settings['world_cup_cache_ttl'] : '60';
$wc_pin = isset($settings['world_cup_pin_match_id']) ? $settings['world_cup_pin_match_id'] : '';

require_once dirname(__DIR__, 2) . '/inc/worldcup/worldcup_helpers.php';
$preview = wc_load_dataset(60);
$previewGames = $preview['games'];
?>
<article class="module">
    <header>
        <h2>FIFA World Cup 2026</h2>
    </header>
    <section>
        <p class="help-block"><strong>Shortcode:</strong> <code>[udaypost_world_cup]</code> — कुनै पनि समाचार वा पृष्ठमा राख्नुहोस्।</p>
        <p class="help-block">गृहपृष्ठमा क्रिकेट Live Score जस्तै स्ट्रिप देखिन्छ। अन्त्यमा <strong>थप हेर्नुहोस्</strong> ले पूरा तालिका (<a href="<?php echo htmlspecialchars(rtrim(SITE_URL, '/') . '/world-cup.php', ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">world-cup.php</a>) खोल्छ।</p>
        <p class="help-block">Data source: <a href="https://worldcup26.ir" target="_blank" rel="noopener">worldcup26.ir</a> (free, no API key).</p>

        <form method="post" action="?fol=actpages&amp;page=act_world_cup_settings" id="world-cup-form">
            <div class="form-group">
                <label>
                    <input type="checkbox" name="world_cup_show" value="1" <?php echo ($wc_show === '1') ? 'checked' : ''; ?>>
                    Show World Cup score
                </label>
                <p class="help-block">गृहपृष्ठमा क्रिकेट जस्तै लाइभ स्ट्रिप देखाउँछ। बन्द गर्दा शर्टकोड पनि केही देखाउँदैन। Homepage layout मा “World Cup 2026” सेक्सन पनि अन हुनुपर्छ।</p>
            </div>

            <h4>Display</h4>
            <div class="form-group">
                <label for="world_cup_auto_refresh">Auto refresh (seconds)</label>
                <input type="number" min="0" max="600" name="world_cup_auto_refresh" id="world_cup_auto_refresh" class="form-control" value="<?php echo htmlspecialchars($wc_refresh, ENT_QUOTES, 'UTF-8'); ?>" style="max-width:120px;">
                <p class="help-block">0 = no auto refresh. Recommended: 60.</p>
            </div>
            <div class="form-group">
                <label for="world_cup_cache_ttl">Server cache (seconds)</label>
                <input type="number" min="30" max="300" name="world_cup_cache_ttl" id="world_cup_cache_ttl" class="form-control" value="<?php echo htmlspecialchars($wc_cache, ENT_QUOTES, 'UTF-8'); ?>" style="max-width:120px;">
            </div>
            <div class="form-group">
                <label for="world_cup_pin_match_id">Pin match ID (optional)</label>
                <input type="text" name="world_cup_pin_match_id" id="world_cup_pin_match_id" class="form-control" value="<?php echo htmlspecialchars($wc_pin, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Leave empty for auto (live / today)">
                <p class="help-block">शर्टकोड कार्डमा देखाउने खेल। तलको सूचीबाट ID छान्नुहोस्।</p>
            </div>

            <?php if (!empty($previewGames)): ?>
            <h4>Available matches (preview)</h4>
            <div class="table-responsive" style="max-height:280px;overflow:auto;">
                <table class="table table-condensed table-striped">
                    <thead><tr><th>ID</th><th>Match</th><th>Date</th><th>Stage</th></tr></thead>
                    <tbody>
                    <?php foreach (array_slice($previewGames, 0, 40) as $g): ?>
                        <tr>
                            <td><code><?php echo htmlspecialchars($g['id'], ENT_QUOTES, 'UTF-8'); ?></code></td>
                            <td><?php echo htmlspecialchars($g['home_np'] . ' vs ' . $g['away_np'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars(wc_format_match_datetime_np($g['local_date'], isset($g['venue_timezone']) ? $g['venue_timezone'] : null), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($g['type_np'], ENT_QUOTES, 'UTF-8'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <p class="text-muted">Could not load match list from API. Save settings and try again when API is reachable.</p>
            <?php endif; ?>

            <div class="form-group" style="margin-top:1rem;">
                <button type="submit" name="btn_world_cup_settings" value="1" class="btn btn-primary">Save settings</button>
            </div>
        </form>
    </section>
</article>
