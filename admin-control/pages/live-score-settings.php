<?php
if ($previlage != 'All') {
    echo '<p class="alert alert-warning">Access denied. Only administrators can manage Live Score settings.</p>';
    return;
}
$settings = $obj->getSiteSettings();
$live_show = isset($settings['live_score_show']) ? $settings['live_score_show'] : '0';
$cricapi_key = isset($settings['live_score_cricapi_key']) ? $settings['live_score_cricapi_key'] : '';
$auto_refresh = isset($settings['live_score_auto_refresh']) ? $settings['live_score_auto_refresh'] : '60';
$match_id = isset($settings['live_score_match_id']) ? $settings['live_score_match_id'] : '';
$credits_left = isset($settings['live_score_credits_left']) ? $settings['live_score_credits_left'] : '';
$prefer_nepal = isset($settings['live_score_prefer_nepal']) ? $settings['live_score_prefer_nepal'] : '1';
$series_title = isset($settings['live_score_series_title']) ? $settings['live_score_series_title'] : '';
$series_logo = isset($settings['live_score_series_logo']) ? $settings['live_score_series_logo'] : '';

$opts = isset($settings['live_score_display_options']) ? @json_decode($settings['live_score_display_options'], true) : array();
if (!is_array($opts)) $opts = array();
$def_opts = array(
    'show_title' => 1, 'show_date' => 1, 'show_venue' => 1, 'show_live_badge' => 1,
    'show_team1' => 1, 'show_team2' => 1, 'show_vs' => 1, 'show_refresh_btn' => 1,
    'show_overs_balls' => 1, 'show_bat_bowl' => 1, 'show_target' => 1
);
foreach ($def_opts as $k => $v) {
    if (!isset($opts[$k])) $opts[$k] = $v;
}
?>
<article class="module">
    <header>
        <h2>Live Score (Cricket)</h2>
    </header>
    <section>
        <p class="help-block"><strong>Advanced scoreboard:</strong> Nepali team names, नेपाली मिति, format badge (टी-२० / एकदिवसीय / टेस्ट), LIVE, target line, ताजा अपडेट.</p>
        <p class="help-block"><strong>Shortcode:</strong> <code>[udaypost_live_score]</code> — homepage / any page. Enable “Show live score” below.</p>
        <p class="help-block">API key from <a href="https://cricketdata.org/signup.aspx" target="_blank" rel="noopener">cricketdata.org</a> (CricAPI). Free tier: 100 requests/day. Ball-by-ball dots appear only when the API provides them.</p>

        <form method="post" action="?fol=actpages&amp;page=act_live_score_settings" id="live-score-form">
            <div class="form-group">
                <label>
                    <input type="checkbox" name="live_score_show" value="1" <?php echo ($live_show === '1') ? 'checked' : ''; ?>>
                    Show live score
                </label>
                <p class="help-block">Show advanced live score card on frontend. If unchecked, shortcode outputs nothing.</p>
            </div>

            <div class="form-group">
                <label>
                    <input type="checkbox" name="live_score_prefer_nepal" value="1" <?php echo ($prefer_nepal === '1') ? 'checked' : ''; ?>>
                    Prefer Nepal matches (T20 / ODI / Test / Rising Stars, etc.)
                </label>
                <p class="help-block">When no specific match is selected, auto-pick a Nepal game first (all formats).</p>
            </div>

            <h4>Series branding (left panel)</h4>
            <div class="form-group">
                <label for="live_score_series_title">Series title override (optional)</label>
                <input type="text" name="live_score_series_title" id="live_score_series_title" class="form-control" value="<?php echo htmlspecialchars($series_title, ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. ACC MEN'S ASIA CUP RISING STARS 2026">
                <p class="help-block">Leave blank to use series name from the match (API).</p>
            </div>
            <div class="form-group">
                <label for="live_score_series_logo">Series logo URL or filename</label>
                <input type="text" name="live_score_series_logo" id="live_score_series_logo" class="form-control" value="<?php echo htmlspecialchars($series_logo, ENT_QUOTES, 'UTF-8'); ?>" placeholder="https://… or logo file under assets/images/">
                <p class="help-block">Shown in the left white card like the tournament logo.</p>
            </div>

            <h4>CricAPI / Cricket Data API key</h4>
            <div class="form-group">
                <label for="live_score_cricapi_key">API key</label>
                <input type="text" name="live_score_cricapi_key" id="live_score_cricapi_key" class="form-control" value="<?php echo htmlspecialchars($cricapi_key, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Your CricAPI key">
                <p class="help-block">Free at <a href="https://cricketdata.org/signup.aspx" target="_blank" rel="noopener">cricketdata.org</a> (100 requests/day). Save and reload to load available matches.</p>
                <?php if ($credits_left !== ''): ?>
                <p class="text-muted small"><strong>API credits left:</strong> <?php echo htmlspecialchars($credits_left, ENT_QUOTES, 'UTF-8'); ?> (updated on last Save)</p>
                <?php endif; ?>
            </div>

            <h4>Display options (show/hide)</h4>
            <p class="help-block">Uncheck to hide each element on the live score card.</p>
            <div class="form-group">
                <label><input type="checkbox" name="display_show_title" value="1" <?php echo !empty($opts['show_title']) ? 'checked' : ''; ?>> Match title (Team vs Team, Tournament)</label>
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="display_show_date" value="1" <?php echo !empty($opts['show_date']) ? 'checked' : ''; ?>> Date &amp; time</label>
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="display_show_venue" value="1" <?php echo !empty($opts['show_venue']) ? 'checked' : ''; ?>> Venue</label>
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="display_show_live_badge" value="1" <?php echo !empty($opts['show_live_badge']) ? 'checked' : ''; ?>> LIVE badge</label>
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="display_show_team1" value="1" <?php echo !empty($opts['show_team1']) ? 'checked' : ''; ?>> Team 1 (flag, name, score, overs)</label>
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="display_show_team2" value="1" <?php echo !empty($opts['show_team2']) ? 'checked' : ''; ?>> Team 2 (flag, name, score, overs)</label>
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="display_show_vs" value="1" <?php echo !empty($opts['show_vs']) ? 'checked' : ''; ?>> VS circle</label>
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="display_show_refresh_btn" value="1" <?php echo !empty($opts['show_refresh_btn']) ? 'checked' : ''; ?>> Refresh button (ताजा अपडेट)</label>
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="display_show_overs_balls" value="1" <?php echo !empty($opts['show_overs_balls']) ? 'checked' : ''; ?>> Overs &amp; recent balls (when API provides balls)</label>
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="display_show_bat_bowl" value="1" <?php echo !empty($opts['show_bat_bowl']) ? 'checked' : ''; ?>> Batting / Bowling indicator</label>
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="display_show_target" value="1" <?php echo !empty($opts['show_target']) ? 'checked' : ''; ?>> Target / match summary</label>
            </div>

            <h4>Auto refresh (seconds)</h4>
            <div class="form-group">
                <input type="number" name="live_score_auto_refresh" class="form-control" style="width:120px;" value="<?php echo htmlspecialchars($auto_refresh, ENT_QUOTES, 'UTF-8'); ?>" min="0" max="300">
                <p class="help-block">Refresh live score automatically (e.g. 60 = every 60 seconds). Set 0 to disable.</p>
            </div>

            <h4>Available match (show this match)</h4>
            <p class="help-block">Choose which match to show on the site. If you do not select a match, the first available live match from the API is shown.</p>
            <div class="form-group">
                <label for="live_score_match_id">Match</label>
                <select name="live_score_match_id" id="live_score_match_id" class="form-control">
                    <option value="">First available live match (default)</option>
                    <?php
                    $matches_json = isset($settings['live_score_matches_cache']) ? $settings['live_score_matches_cache'] : '';
                    $matches_list = $matches_json ? @json_decode($matches_json, true) : array();
                    if (is_array($matches_list)) {
                        foreach ($matches_list as $m) {
                            $id = isset($m['id']) ? trim((string) $m['id']) : '';
                            if ($id === '') continue;
                            $name = isset($m['name']) && trim((string) $m['name']) !== '' ? trim($m['name']) : '';
                            if ($name === '' && !empty($m['teamInfo']) && is_array($m['teamInfo'])) {
                                $parts = array();
                                foreach ($m['teamInfo'] as $t) {
                                    $parts[] = isset($t['name']) ? trim($t['name']) : '';
                                }
                                $name = implode(' vs ', array_filter($parts));
                            }
                            if ($name === '') $name = 'Match ' . $id;
                            $mt = isset($m['matchType']) ? strtoupper(trim((string) $m['matchType'])) : '';
                            $isNp = (bool) preg_match('/\bnepal\b|\bnep\b/i', $name . ' ' . (isset($m['teams']) && is_array($m['teams']) ? implode(' ', $m['teams']) : ''));
                            $label = $name;
                            if ($mt !== '') $label .= ' [' . $mt . ']';
                            if ($isNp) $label .= ' ★ Nepal';
                            echo '<option value="' . htmlspecialchars($id, ENT_QUOTES, 'UTF-8') . '"' . ($match_id === $id ? ' selected' : '') . '>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</option>';
                        }
                    }
                    ?>
                </select>
                <p class="help-block">Only the match you select here will be shown on the site. If you do not select any match, the first available live match from the API is shown.</p>
                <p id="live-score-match-status" class="text-muted small"><?php
                    if (empty($cricapi_key)) echo 'Enter your API key and click Save to load matches.';
                    elseif (empty($matches_list)) echo 'No current matches returned by the API. Save again when a live match is on.';
                    else echo count($matches_list) . ' match(es) loaded. Select one or use first available.';
                ?></p>
            </div>

            <button type="submit" name="btn_live_score_settings" class="btn btn-primary">Save</button>
        </form>
    </section>
</article>
