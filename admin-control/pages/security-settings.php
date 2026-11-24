<?php
if ($previlage != 'All') {
    echo '<p class="alert alert-warning">Access denied. Only administrators can manage website security settings.</p>';
    return;
}
require_once dirname(dirname(__DIR__)) . '/system/halchal_security.php';
$settings = $obj->getSiteSettings();
$maintenance_mode = isset($settings['maintenance_mode']) ? $settings['maintenance_mode'] : '0';
$maintenance_title = isset($settings['maintenance_title']) ? $settings['maintenance_title'] : 'Site under maintenance';
$maintenance_message = isset($settings['maintenance_message']) ? $settings['maintenance_message'] : 'We are performing scheduled updates. Please check back soon.';
$maintenance_allowed_ips = isset($settings['maintenance_allowed_ips']) ? $settings['maintenance_allowed_ips'] : '';
$error_404_title = isset($settings['error_404_title']) ? $settings['error_404_title'] : 'Page Not Found';
$error_404_message = isset($settings['error_404_message']) ? $settings['error_404_message'] : '';
$error_404_image = isset($settings['error_404_image']) ? trim($settings['error_404_image']) : '';
$error_400_title = isset($settings['error_400_title']) ? $settings['error_400_title'] : 'Bad Request';
$error_400_message = isset($settings['error_400_message']) ? $settings['error_400_message'] : '';
$error_400_image = isset($settings['error_400_image']) ? trim($settings['error_400_image']) : '';
$error_images_dir = APP_ROOT . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR;
function security_settings_error_image_url($rel) {
    $rel = trim((string) $rel);
    if ($rel === '' || strpos($rel, '..') !== false || strpos(str_replace('\\', '/', $rel), 'errors/') !== 0) {
        return '';
    }
    $parts = explode('/', str_replace('\\', '/', $rel));
    $encoded = array();
    foreach ($parts as $part) {
        $encoded[] = rawurlencode($part);
    }
    return IMAGE_URL . implode('/', $encoded);
}
function security_settings_error_image_exists($rel, $baseDir) {
    $rel = trim((string) $rel);
    if ($rel === '' || strpos($rel, '..') !== false) {
        return false;
    }
    $full = $baseDir . str_replace('/', DIRECTORY_SEPARATOR, $rel);
    return is_file($full);
}
$error_404_image_url = security_settings_error_image_url($error_404_image);
$error_400_image_url = security_settings_error_image_url($error_400_image);
$error_404_has_image = security_settings_error_image_exists($error_404_image, $error_images_dir);
$error_400_has_image = security_settings_error_image_exists($error_400_image, $error_images_dir);
$recaptcha_v3_enabled = isset($settings['recaptcha_v3_enabled']) ? $settings['recaptcha_v3_enabled'] : '0';
$recaptcha_v3_site_key = isset($settings['recaptcha_v3_site_key']) ? $settings['recaptcha_v3_site_key'] : '';
$recaptcha_v3_secret_key = isset($settings['recaptcha_v3_secret_key']) ? $settings['recaptcha_v3_secret_key'] : '';
$recaptcha_v3_min_score = isset($settings['recaptcha_v3_min_score']) ? $settings['recaptcha_v3_min_score'] : '0.5';
$recaptcha_v3_on_contact = isset($settings['recaptcha_v3_on_contact']) ? $settings['recaptcha_v3_on_contact'] : '1';
$recaptcha_v3_on_feedback = isset($settings['recaptcha_v3_on_feedback']) ? $settings['recaptcha_v3_on_feedback'] : '1';
$recaptcha_v3_on_admin_login = isset($settings['recaptcha_v3_on_admin_login']) ? $settings['recaptcha_v3_on_admin_login'] : '0';
$preview_maintenance = rtrim(SITE_URL, '/') . '/maintenance.php';
$preview_404 = rtrim(SITE_URL, '/') . '/error-404.php';
$preview_400 = rtrim(SITE_URL, '/') . '/error-400.php';
?>
<link href="assets/css/site-setup-tabs.css" rel="stylesheet">
<article class="module">
    <header>
        <h2><i class="fa fa-shield"></i> Website Security Settings</h2>
    </header>
    <section>
        <form method="post" action="?fol=actpages&amp;page=act_security_settings" enctype="multipart/form-data" id="security-settings-form">
            <ul class="nav nav-tabs site-setup-tabs" role="tablist" id="security-settings-tabs">
                <li role="presentation" class="active"><a href="#sec-maintenance" role="tab" data-toggle="tab">Maintenance mode</a></li>
                <li role="presentation"><a href="#sec-errors" role="tab" data-toggle="tab">Error pages (400 / 404)</a></li>
                <li role="presentation"><a href="#sec-recaptcha" role="tab" data-toggle="tab">reCAPTCHA v3</a></li>
            </ul>
            <div class="tab-content site-setup-tab-content" style="padding-top:16px;">
                <div role="tabpanel" class="tab-pane active" id="sec-maintenance">
                    <p class="help-block">When enabled, visitors see a maintenance page. <strong>Logged-in admins</strong> and optional IP addresses can still access the site and admin panel.</p>
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="maintenance_mode" value="1" <?php echo ($maintenance_mode === '1') ? 'checked' : ''; ?>>
                            Enable maintenance mode
                        </label>
                    </div>
                    <div class="form-group">
                        <label for="maintenance_title">Maintenance title</label>
                        <input type="text" class="form-control" name="maintenance_title" id="maintenance_title" value="<?php echo htmlspecialchars($maintenance_title, ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="form-group">
                        <label for="maintenance_message">Maintenance message</label>
                        <textarea class="form-control" name="maintenance_message" id="maintenance_message" rows="4"><?php echo htmlspecialchars($maintenance_message, ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>
                    <div class="form-group">
                        <label for="maintenance_allowed_ips">Allowed IPs (optional)</label>
                        <input type="text" class="form-control" name="maintenance_allowed_ips" id="maintenance_allowed_ips" value="<?php echo htmlspecialchars($maintenance_allowed_ips, ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. 127.0.0.1, 203.0.113.10">
                        <p class="help-block">Comma-separated. These IPs can browse the site while maintenance is on.</p>
                    </div>
                    <p class="small text-muted">Preview: <a href="<?php echo htmlspecialchars($preview_maintenance, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">maintenance page</a></p>
                </div>

                <div role="tabpanel" class="tab-pane" id="sec-errors">
                    <p class="help-block">Custom text and optional illustration for HTTP 404 and 400 pages. Apache must use <code>ErrorDocument</code> in <code>.htaccess</code> (already configured). Recommended width: about 600–800px (PNG, JPG, GIF, or WebP).</p>
                    <h4>404 — Page not found</h4>
                    <div class="form-group text-center site-setup-brand-preview">
                        <?php if ($error_404_has_image && $error_404_image_url !== ''): ?>
                            <img src="<?php echo htmlspecialchars($error_404_image_url, ENT_QUOTES, 'UTF-8'); ?>?t=<?php echo time(); ?>" alt="404 illustration" style="max-width:280px;max-height:180px;">
                            <div class="checkbox" style="margin-top:8px;">
                                <label><input type="checkbox" name="remove_error_404_image" value="1"> Remove 404 image</label>
                            </div>
                        <?php endif; ?>
                        <label for="error_404_image">404 page image (optional)</label>
                        <input type="file" name="error_404_image" id="error_404_image" class="form-control" accept="image/png,image/jpeg,image/gif,image/webp">
                    </div>
                    <div class="form-group">
                        <label for="error_404_title">404 title</label>
                        <input type="text" class="form-control" name="error_404_title" id="error_404_title" value="<?php echo htmlspecialchars($error_404_title, ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="form-group">
                        <label for="error_404_message">404 message</label>
                        <textarea class="form-control" name="error_404_message" id="error_404_message" rows="3"><?php echo htmlspecialchars($error_404_message, ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>
                    <p class="small text-muted">Preview: <a href="<?php echo htmlspecialchars($preview_404, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">404 page</a></p>
                    <hr>
                    <h4>400 — Bad request</h4>
                    <div class="form-group text-center site-setup-brand-preview">
                        <?php if ($error_400_has_image && $error_400_image_url !== ''): ?>
                            <img src="<?php echo htmlspecialchars($error_400_image_url, ENT_QUOTES, 'UTF-8'); ?>?t=<?php echo time(); ?>" alt="400 illustration" style="max-width:280px;max-height:180px;">
                            <div class="checkbox" style="margin-top:8px;">
                                <label><input type="checkbox" name="remove_error_400_image" value="1"> Remove 400 image</label>
                            </div>
                        <?php endif; ?>
                        <label for="error_400_image">400 page image (optional)</label>
                        <input type="file" name="error_400_image" id="error_400_image" class="form-control" accept="image/png,image/jpeg,image/gif,image/webp">
                    </div>
                    <div class="form-group">
                        <label for="error_400_title">400 title</label>
                        <input type="text" class="form-control" name="error_400_title" id="error_400_title" value="<?php echo htmlspecialchars($error_400_title, ENT_QUOTES, 'UTF-8'); ?>">
                    </div>
                    <div class="form-group">
                        <label for="error_400_message">400 message</label>
                        <textarea class="form-control" name="error_400_message" id="error_400_message" rows="3"><?php echo htmlspecialchars($error_400_message, ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>
                    <p class="small text-muted">Preview: <a href="<?php echo htmlspecialchars($preview_400, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">400 page</a></p>
                </div>

                <div role="tabpanel" class="tab-pane" id="sec-recaptcha">
                    <p class="help-block">Google <strong>reCAPTCHA v3</strong> runs in the background (no checkbox). Create keys at <a href="https://www.google.com/recaptcha/admin" target="_blank" rel="noopener">Google reCAPTCHA Admin</a> — choose <strong>v3</strong> and add your domain.</p>
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="recaptcha_v3_enabled" value="1" <?php echo ($recaptcha_v3_enabled === '1') ? 'checked' : ''; ?>>
                            Enable reCAPTCHA v3
                        </label>
                    </div>
                    <div class="form-group">
                        <label for="recaptcha_v3_site_key">Site key</label>
                        <input type="text" class="form-control" name="recaptcha_v3_site_key" id="recaptcha_v3_site_key" value="<?php echo htmlspecialchars($recaptcha_v3_site_key, ENT_QUOTES, 'UTF-8'); ?>" autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label for="recaptcha_v3_secret_key">Secret key</label>
                        <input type="password" class="form-control" name="recaptcha_v3_secret_key" id="recaptcha_v3_secret_key" value="<?php echo htmlspecialchars($recaptcha_v3_secret_key, ENT_QUOTES, 'UTF-8'); ?>" autocomplete="off">
                        <p class="help-block">Leave secret blank when saving to keep the existing secret.</p>
                    </div>
                    <div class="form-group">
                        <label for="recaptcha_v3_min_score">Minimum score (0.1 – 0.9)</label>
                        <input type="number" class="form-control" name="recaptcha_v3_min_score" id="recaptcha_v3_min_score" value="<?php echo htmlspecialchars($recaptcha_v3_min_score, ENT_QUOTES, 'UTF-8'); ?>" min="0.1" max="0.9" step="0.1">
                        <p class="help-block">Google returns 0.0 (bot) to 1.0 (human). Default 0.5.</p>
                    </div>
                    <h4>Protect forms</h4>
                    <div class="checkbox">
                        <label><input type="checkbox" name="recaptcha_v3_on_contact" value="1" <?php echo ($recaptcha_v3_on_contact === '1') ? 'checked' : ''; ?>> Contact form</label>
                    </div>
                    <div class="checkbox">
                        <label><input type="checkbox" name="recaptcha_v3_on_feedback" value="1" <?php echo ($recaptcha_v3_on_feedback === '1') ? 'checked' : ''; ?>> News feedback form</label>
                    </div>
                    <div class="checkbox">
                        <label><input type="checkbox" name="recaptcha_v3_on_admin_login" value="1" <?php echo ($recaptcha_v3_on_admin_login === '1') ? 'checked' : ''; ?>> Admin login</label>
                    </div>
                </div>
            </div>
            <div class="margin-top">
                <button type="submit" name="btn_security_settings" class="btn btn-primary">Save security settings</button>
            </div>
        </form>
    </section>
</article>
<script>
(function() {
    function activateTab(paneId) {
        var panes = document.querySelectorAll('#security-settings-form .site-setup-tab-content > .tab-pane');
        var items = document.querySelectorAll('#security-settings-tabs > li');
        var i;
        for (i = 0; i < panes.length; i++) {
            panes[i].classList.remove('active');
        }
        for (i = 0; i < items.length; i++) {
            items[i].classList.remove('active');
        }
        var pane = document.getElementById(paneId);
        var link = document.querySelector('#security-settings-tabs a[href="#' + paneId + '"]');
        if (pane) {
            pane.classList.add('active');
        }
        if (link && link.parentNode) {
            link.parentNode.classList.add('active');
        }
    }

    function initSecurityTabs() {
        var tabLinks = document.querySelectorAll('#security-settings-tabs a[role="tab"]');
        var hash = window.location.hash.replace(/^#/, '');
        if (hash && document.getElementById(hash)) {
            activateTab(hash);
        }
        for (var k = 0; k < tabLinks.length; k++) {
            tabLinks[k].addEventListener('click', function(e) {
                e.preventDefault();
                var href = this.getAttribute('href') || '';
                if (href.indexOf('#') !== 0) {
                    return;
                }
                var id = href.slice(1);
                activateTab(id);
                if (window.history && window.history.replaceState) {
                    history.replaceState(null, '', window.location.pathname + window.location.search + '#' + id);
                }
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initSecurityTabs);
    } else {
        initSecurityTabs();
    }
})();
</script>
