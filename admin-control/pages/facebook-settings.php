<?php
if ($previlage != 'All') {
    echo '<p class="alert alert-warning">Access denied. Only administrators can manage Facebook settings.</p>';
    return;
}
require_once dirname(dirname(__DIR__)) . '/system/facebook_api.php';
$s = $obj->getSiteSettings();
$connected = halchal_facebook_is_configured($s);
$pageName = isset($s['facebook_page_name']) ? $s['facebook_page_name'] : '';
$pageId = isset($s['facebook_page_id']) ? $s['facebook_page_id'] : '';
$connectedAt = isset($s['facebook_connected_at']) ? $s['facebook_connected_at'] : '';
$tokenExpires = isset($s['facebook_token_expires_at']) ? $s['facebook_token_expires_at'] : '';
$lastOk = isset($s['facebook_last_success']) ? $s['facebook_last_success'] : '';
$lastErr = isset($s['facebook_last_error']) ? $s['facebook_last_error'] : '';
$redirectUri = halchal_facebook_oauth_redirect_uri();
$appReady = halchal_facebook_app_credentials_ready($s);
$bundledApp = halchal_facebook_is_bundled_app() || halchal_facebook_config_app_id() !== '';
$pagePref = isset($s['facebook_page_preference']) ? $s['facebook_page_preference'] : 'udaypostnepal';
$autoPick = !isset($s['facebook_auto_pick_page']) || $s['facebook_auto_pick_page'] === '1';
$pendingPages = count(halchal_facebook_get_oauth_pages_session());
$connectUrl = 'facebook-connect-now.php';
$resCreds = halchal_facebook_resolve_app_credentials($s);
$effectiveAppId = isset($resCreds['app_id']) ? $resCreds['app_id'] : '';
$appIdValid = halchal_facebook_sanitize_app_id($effectiveAppId) !== '';
$appLiveOk = false;
$appLiveError = '';
if ($appReady) {
    $liveCheck = halchal_facebook_validate_app_credentials($resCreds['app_id'], $resCreds['app_secret']);
    $appLiveOk = !empty($liveCheck['ok']);
    if (!$appLiveOk) {
        $appLiveError = isset($liveCheck['error']) ? $liveCheck['error'] : 'Meta rejected the App ID or Secret.';
    }
}
$simpleConnect = $appReady && $appLiveOk;
?>
<style>
.fb-settings-status { padding: 14px 16px; border-radius: 6px; margin-bottom: 18px; }
.fb-settings-status.connected { background: #dff0d8; border: 1px solid #c9e2b3; color: #3c763d; }
.fb-settings-status.disconnected { background: #fcf8e3; border: 1px solid #faebcc; color: #8a6d3b; }
.fb-settings-steps { background: #f8f9fa; border: 1px solid #e5e5e5; border-radius: 6px; padding: 14px 18px; margin-top: 12px; }
.fb-settings-steps ol { margin-bottom: 0; padding-left: 20px; }
.fb-settings-steps li { margin-bottom: 8px; }
.fb-token-mask { font-family: monospace; font-size: 12px; word-break: break-all; }
.fb-quick-connect { background: linear-gradient(135deg, #eef4ff 0%, #fff 100%); border: 1px solid #c5d4f0; border-radius: 10px; padding: 22px 20px; margin-bottom: 20px; text-align: center; }
.fb-quick-connect h4 { margin-top: 0; color: #1877f2; font-size: 18px; }
.fb-btn-facebook { background: #1877f2; border-color: #1877f2; color: #fff; padding: 12px 28px; font-size: 16px; font-weight: 700; border-radius: 6px; }
.fb-btn-facebook:hover, .fb-btn-facebook:focus { background: #166fe5; border-color: #166fe5; color: #fff; }
.fb-connect-actions { margin-top: 14px; }
.fb-advanced-panel { margin-top: 20px; border: 1px solid #e5e5e5; border-radius: 6px; padding: 14px 16px; background: #fafafa; }
.fb-advanced-panel summary { cursor: pointer; font-weight: 700; color: #555; }
</style>

<article class="module">
    <header>
        <h2>Facebook Page — Auto Post</h2>
        <?php if ($connected && $pageName !== ''): ?>
        <span class="btn btn-default btn-sm" style="pointer-events:none;"><i class="fa fa-facebook"></i> <?php echo htmlspecialchars($pageName, ENT_QUOTES, 'UTF-8'); ?></span>
        <?php endif; ?>
    </header>
    <section>
        <div class="fb-settings-status <?php echo $connected ? 'connected' : 'disconnected'; ?>">
            <?php if ($connected): ?>
                <strong><i class="fa fa-check-circle"></i> Connected</strong>
                <?php if ($pageName !== ''): ?> — <?php echo htmlspecialchars($pageName, ENT_QUOTES, 'UTF-8'); ?><?php endif; ?>
                <?php if ($pageId !== ''): ?><br><small>Page ID: <code><?php echo htmlspecialchars($pageId, ENT_QUOTES, 'UTF-8'); ?></code></small><?php endif; ?>
                <?php if ($connectedAt !== ''): ?><br><small>Since <?php echo htmlspecialchars($connectedAt, ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?>
                <?php if ($tokenExpires !== ''): ?><br><small>Token expires: <?php echo htmlspecialchars($tokenExpires, ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?>
            <?php else: ?>
                <strong><i class="fa fa-exclamation-triangle"></i> Not connected</strong>
                <?php if ($simpleConnect): ?> — Click <strong>Connect with Facebook</strong> below and approve with your Page admin account.<?php endif; ?>
            <?php endif; ?>
        </div>

        <?php if ($appReady && !$appLiveOk): ?>
            <div class="alert alert-danger">
                <strong>Facebook App ID or Secret is wrong.</strong>
                <?php echo htmlspecialchars($appLiveError, ENT_QUOTES, 'UTF-8'); ?>
                <br><small>
                    1) Open <a href="https://developers.facebook.com/apps/" target="_blank" rel="noopener">developers.facebook.com</a> → your app → copy real <strong>App ID</strong> and <strong>App Secret</strong>.<br>
                    2) Put them in <code>system/config.php</code> as <code>FACEBOOK_APP_ID</code> and <code>FACEBOOK_APP_SECRET</code>.<br>
                    3) Add OAuth redirect: <code><?php echo htmlspecialchars($redirectUri, ENT_QUOTES, 'UTF-8'); ?></code>
                    <?php if ($effectiveAppId !== ''): ?><br>Current App ID: <code><?php echo htmlspecialchars($effectiveAppId, ENT_QUOTES, 'UTF-8'); ?></code><?php endif; ?>
                </small>
            </div>
        <?php endif; ?>

        <?php if (!$connected && isset($s['facebook_auto_post']) && $s['facebook_auto_post'] === '1'): ?>
            <div class="alert alert-warning">
                <strong>Auto-post is enabled but Page is not connected.</strong> Connect with Facebook to start posting.
            </div>
        <?php endif; ?>

        <?php if ($pendingPages > 0): ?>
            <div class="alert alert-info">
                <strong><?php echo (int) $pendingPages; ?> Page(s) waiting.</strong>
                <a href="facebook-select-page.php" class="alert-link">Choose your Facebook Page</a> to finish connecting.
            </div>
        <?php endif; ?>

        <?php if ($lastOk !== ''): ?>
            <div class="alert alert-success"><strong>Last success:</strong> <?php echo htmlspecialchars($lastOk, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        <?php if ($lastErr !== '' && isset($s['facebook_auto_post']) && $s['facebook_auto_post'] === '1'): ?>
            <div class="alert alert-danger">
                <strong>Last error:</strong> <?php echo htmlspecialchars($lastErr, ENT_QUOTES, 'UTF-8'); ?>
                <?php if (stripos($lastErr, '190') !== false || stripos($lastErr, 'malformed') !== false): ?>
                    <br><small>Token expired or invalid — click <strong>Connect with Facebook</strong> again.</small>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($simpleConnect): ?>
        <div class="fb-quick-connect">
            <h4><i class="fa fa-facebook-square"></i> Connect your Facebook Page</h4>
            <p class="help-block" style="margin-bottom:16px;">No App ID needed — log in with Facebook, pick your Page, and news will auto-post when published.</p>
            <a href="<?php echo htmlspecialchars($connectUrl, ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-lg fb-btn-facebook">
                <i class="fa fa-facebook"></i> <?php echo $connected ? 'Reconnect with Facebook' : 'Connect with Facebook'; ?>
            </a>
            <div class="fb-connect-actions">
                <?php if ($connected): ?>
                <button type="button" class="btn btn-default btn-sm" id="fb-test-connection"><i class="fa fa-plug"></i> Test connection</button>
                <?php endif; ?>
                <?php if (!$connected || $lastErr !== ''): ?>
                <form method="post" action="?fol=actpages&amp;page=act_facebook_settings" style="display:inline;" onsubmit="return confirm('Clear saved Facebook token?');">
                    <button type="submit" name="btn_facebook_clear" class="btn btn-warning btn-sm"><i class="fa fa-eraser"></i> Clear &amp; reconnect</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
        <?php elseif ($appReady && !$appLiveOk): ?>
        <div class="alert alert-warning">
            <strong>Fix App ID / Secret first</strong> (see red box above), then refresh this page and click Connect again.
            <?php if ($connected): ?>
            <br><small>Old Page token is still saved (“Connected”), but new OAuth will fail until Meta accepts the App Secret.</small>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="alert alert-danger">
            <strong>Facebook app not configured.</strong> The site developer must set <code>FACEBOOK_APP_ID</code> and <code>FACEBOOK_APP_SECRET</code> in <code>system/config.php</code> once. After that, admins only click Connect.
        </div>
        <?php endif; ?>

        <form method="post" action="?fol=actpages&amp;page=act_facebook_settings" id="facebook-settings-form">
            <div class="row">
                <div class="col-md-7">
                    <?php if (!$simpleConnect): ?>
                    <h4>Developer setup (one time)</h4>
                    <p class="help-block">Add to <code>system/config.php</code>:</p>
                    <pre class="fb-token-mask" style="background:#f5f5f5;padding:10px;border-radius:4px;">define('FACEBOOK_APP_ID', 'your-app-id');
define('FACEBOOK_APP_SECRET', 'your-app-secret');</pre>
                    <p class="help-block">OAuth redirect URI for Meta app: <code><?php echo htmlspecialchars($redirectUri, ENT_QUOTES, 'UTF-8'); ?></code></p>
                    <?php endif; ?>

                    <?php if ($simpleConnect): ?>
                    <details class="fb-advanced-panel">
                        <summary>Advanced / manual setup (optional)</summary>
                        <div style="margin-top:12px;">
                    <?php endif; ?>

                    <?php if (!$bundledApp): ?>
                    <div class="form-group">
                        <label for="facebook_app_id">App ID</label>
                        <input type="text" name="facebook_app_id" id="facebook_app_id" class="form-control" value="<?php echo htmlspecialchars(isset($s['facebook_app_id']) ? $s['facebook_app_id'] : '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="Only if not in config.php">
                    </div>
                    <div class="form-group">
                        <label for="facebook_app_secret">App Secret</label>
                        <input type="password" name="facebook_app_secret" id="facebook_app_secret" class="form-control" value="" placeholder="Only if not in config.php" autocomplete="new-password">
                    </div>
                    <?php else: ?>
                    <input type="hidden" name="facebook_app_id" id="facebook_app_id" value="<?php echo htmlspecialchars(halchal_facebook_config_app_id(), ENT_QUOTES, 'UTF-8'); ?>">
                    <p class="text-muted"><i class="fa fa-lock"></i> Facebook App is pre-configured on this site — no ID or secret needed here.</p>
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="facebook_page_preference">Preferred Page name (auto-select)</label>
                        <input type="text" name="facebook_page_preference" id="facebook_page_preference" class="form-control" value="<?php echo htmlspecialchars($pagePref, ENT_QUOTES, 'UTF-8'); ?>" placeholder="udaypostnepal">
                    </div>
                    <div class="form-group">
                        <label class="checkbox-inline">
                            <input type="checkbox" name="facebook_auto_pick_page" value="1"<?php echo $autoPick ? ' checked' : ''; ?>>
                            Auto-select matching Page after login
                        </label>
                    </div>
                    <hr>
                    <h5>Manual token (if OAuth fails)</h5>
                    <div class="form-group">
                        <label for="facebook_page_id">Page ID</label>
                        <input type="text" name="facebook_page_id" id="facebook_page_id" class="form-control" value="<?php echo htmlspecialchars($pageId, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Numeric Page ID">
                    </div>
                    <div class="form-group">
                        <label for="facebook_page_access_token">Page access token</label>
                        <textarea name="facebook_page_access_token" id="facebook_page_access_token" class="form-control" rows="2" placeholder="<?php echo $connected ? 'Leave blank to keep current token' : 'Paste only if Connect with Facebook fails'; ?>"></textarea>
                    </div>

                    <?php if ($simpleConnect): ?>
                        </div>
                    </details>
                    <?php endif; ?>
                </div>

                <div class="col-md-5">
                    <h4>Auto-post when news is published</h4>
                    <div class="form-group">
                        <label class="checkbox-inline">
                            <input type="checkbox" name="facebook_auto_post" value="1"<?php echo (isset($s['facebook_auto_post']) && $s['facebook_auto_post'] === '1') ? ' checked' : ''; ?>>
                            Automatically post to Facebook when admin publishes news
                        </label>
                        <p class="help-block">Posts when <strong>Draft = No</strong> and <strong>Scheduled = No</strong>. Each article is shared once.</p>
                    </div>
                    <div class="form-group">
                        <label for="facebook_post_template">Post caption template</label>
                        <textarea name="facebook_post_template" id="facebook_post_template" class="form-control" rows="3"><?php echo htmlspecialchars(isset($s['facebook_post_template']) ? $s['facebook_post_template'] : '{title}', ENT_QUOTES, 'UTF-8'); ?></textarea>
                        <p class="help-block">Placeholders: <code>{title}</code> <code>{url}</code> <code>{excerpt}</code></p>
                    </div>
                    <div class="form-group">
                        <label class="checkbox-inline">
                            <input type="checkbox" name="facebook_append_excerpt" value="1"<?php echo (!isset($s['facebook_append_excerpt']) || $s['facebook_append_excerpt'] === '1') ? ' checked' : ''; ?>>
                            Append short description below title
                        </label>
                    </div>

                    <hr>
                    <button type="submit" name="btn_facebook_settings" class="btn btn-success btn-block">Save settings</button>
                    <?php if ($connected): ?>
                    <button type="submit" name="btn_facebook_disconnect" class="btn btn-default btn-block" formaction="?fol=actpages&amp;page=act_facebook_settings" onclick="return confirm('Disconnect Facebook Page? Auto-post will stop.');">Disconnect Page</button>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </section>
</article>
<script>
(function() {
    var testBtn = document.getElementById('fb-test-connection');
    if (testBtn) {
        testBtn.addEventListener('click', function() {
            testBtn.disabled = true;
            fetch('ajax/facebook-test.php', { credentials: 'same-origin' })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    testBtn.disabled = false;
                    if (data.ok) {
                        var msg = 'Connected to: ' + (data.name || data.page_id);
                        if (data.link) msg += '\n' + data.link;
                        alert(msg);
                        location.reload();
                    } else {
                        alert(data.error || 'Connection failed');
                    }
                })
                .catch(function() {
                    testBtn.disabled = false;
                    alert('Request failed');
                });
        });
    }
})();
</script>
