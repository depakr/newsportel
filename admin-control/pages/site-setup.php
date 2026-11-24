<?php
$settings = $obj->getSiteSettings();
$site_title = isset($settings['site_title']) ? $settings['site_title'] : '';
$site_logo = isset($settings['site_logo']) ? $settings['site_logo'] : 'logo.png';
$site_logo_white = isset($settings['site_logo_white']) ? $settings['site_logo_white'] : '';
$site_favicon = isset($settings['site_favicon']) ? $settings['site_favicon'] : 'fav.png';
$meta_description = isset($settings['meta_description']) ? $settings['meta_description'] : '';
$meta_keywords = isset($settings['meta_keywords']) ? $settings['meta_keywords'] : '';
$ga_tracking_id = isset($settings['ga_tracking_id']) ? $settings['ga_tracking_id'] : '';
$primary_color = isset($settings['primary_color']) ? $settings['primary_color'] : '#0d6efd';
$secondary_color = isset($settings['secondary_color']) ? $settings['secondary_color'] : '#6c757d';
$header_bg = isset($settings['header_bg']) ? $settings['header_bg'] : '#3d4c54';
$header_top_bg = isset($settings['header_top_bg']) ? $settings['header_top_bg'] : '#ebebeb';
$footer_bg = isset($settings['footer_bg']) ? $settings['footer_bg'] : '#192836';
$footer_top_bg = isset($settings['footer_top_bg']) ? $settings['footer_top_bg'] : '#ffffff';
$link_color = isset($settings['link_color']) ? $settings['link_color'] : '#337ab7';
$link_hover_color = isset($settings['link_hover_color']) ? $settings['link_hover_color'] : '#23527c';
$body_color = isset($settings['body_color']) ? $settings['body_color'] : '#333333';
$body_bg = isset($settings['body_bg']) ? $settings['body_bg'] : '#ffffff';
$font_heading = isset($settings['font_heading']) ? $settings['font_heading'] : '"Ek Mukta", "Noto Sans Devanagari", sans-serif';
$font_body = isset($settings['font_body']) ? $settings['font_body'] : '"Ek Mukta", "Noto Sans Devanagari", sans-serif';
$font_size_base = isset($settings['font_size_base']) ? $settings['font_size_base'] : '15';
$font_url = isset($settings['font_url']) ? $settings['font_url'] : '';
$custom_css = isset($settings['custom_css']) ? $settings['custom_css'] : '';
$preloader_enabled = isset($settings['preloader_enabled']) ? $settings['preloader_enabled'] : '1';
$preloader_style = isset($settings['preloader_style']) ? $settings['preloader_style'] : 'bars';
if (!in_array($preloader_style, array('bars', 'logo', 'custom'), true)) {
    $preloader_style = 'bars';
}
$preloader_image = isset($settings['preloader_image']) ? trim($settings['preloader_image']) : '';
$preloader_bg = isset($settings['preloader_bg']) ? $settings['preloader_bg'] : '#ffffff';
$preloader_bg = Functions::normalizeHexColor($preloader_bg, '#ffffff');
$preloader_image_fs = ($preloader_image !== '') ? (APP_ROOT . '/assets/images/' . basename($preloader_image)) : '';
$preloader_image_ok = ($preloader_image_fs !== '' && is_file($preloader_image_fs));
$preloader_logo_preview = '';
if ($site_logo && is_file(APP_ROOT . '/assets/images/' . $site_logo)) {
    $preloader_logo_preview = IMAGE_URL . $site_logo . '?t=' . time();
}
$earn_adsense_enabled = isset($settings['earn_adsense_enabled']) ? $settings['earn_adsense_enabled'] : '0';
$earn_adsense_client = isset($settings['earn_adsense_client']) ? $settings['earn_adsense_client'] : '';
$earn_adsense_code = isset($settings['earn_adsense_code']) ? $settings['earn_adsense_code'] : '';
$earn_donation_url = isset($settings['earn_donation_url']) ? $settings['earn_donation_url'] : '';
$earn_advertise_url = isset($settings['earn_advertise_url']) ? $settings['earn_advertise_url'] : '';
$earn_payment_url = isset($settings['earn_payment_url']) ? $settings['earn_payment_url'] : '';
$rss_auto_fetch_enabled = isset($settings['rss_auto_fetch_enabled']) ? $settings['rss_auto_fetch_enabled'] : '0';
$rss_fetch_interval_minutes = isset($settings['rss_fetch_interval_minutes']) ? $settings['rss_fetch_interval_minutes'] : '30';
$rss_cron_key = isset($settings['rss_cron_key']) ? $settings['rss_cron_key'] : '';
$page_titles = array(
    'page_title_home' => isset($settings['page_title_home']) ? $settings['page_title_home'] : '',
    'page_title_news' => isset($settings['page_title_news']) ? $settings['page_title_news'] : '',
    'page_title_about_us' => isset($settings['page_title_about_us']) ? $settings['page_title_about_us'] : '',
    'page_title_team' => isset($settings['page_title_team']) ? $settings['page_title_team'] : '',
    'page_title_contact_us' => isset($settings['page_title_contact_us']) ? $settings['page_title_contact_us'] : '',
    'page_title_video' => isset($settings['page_title_video']) ? $settings['page_title_video'] : '',
    'page_title_popular' => isset($settings['page_title_popular']) ? $settings['page_title_popular'] : '',
    'page_title_latest' => isset($settings['page_title_latest']) ? $settings['page_title_latest'] : '',
);
$theme_presets = Functions::getThemeColorPresets();
$hc_theme_color_field = function ($name, $label, $value, $fallback) {
    $safe = Functions::normalizeHexColor($value, $fallback);
    echo '<div class="form-group">';
    echo '<label for="' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</label>';
    echo '<div class="input-group color-picker-group">';
    echo '<span class="input-group-addon color-swatch-wrap">';
    echo '<input type="color" id="' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '_swatch" class="color-swatch" value="' . htmlspecialchars($safe, ENT_QUOTES, 'UTF-8') . '" title="Pick color">';
    echo '</span>';
    echo '<input type="text" name="' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '" id="' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '" class="form-control color-hex-input" value="' . htmlspecialchars($safe, ENT_QUOTES, 'UTF-8') . '" placeholder="' . htmlspecialchars($fallback, ENT_QUOTES, 'UTF-8') . '">';
    echo '</div></div>';
};
?>
<link href="assets/css/site-setup-tabs.css" rel="stylesheet">
<form method="post" action="?fol=actpages&amp;page=act_sitesetup" enctype="multipart/form-data" id="site-setup-form">
    <div class="row">
        <div class="col-sm-8 col-md-8 col-lg-9">
            <article class="module">
                <header>
                    <h2>Basic Website Setup</h2>
                </header>
                <section class="site-setup-section">
                    <ul class="nav nav-tabs site-setup-tabs" role="tablist">
                        <li role="presentation" class="active"><a href="#tab-general" aria-controls="tab-general" role="tab">General</a></li>
                        <li role="presentation"><a href="#tab-branding" aria-controls="tab-branding" role="tab">Branding</a></li>
                        <li role="presentation"><a href="#tab-page-titles" aria-controls="tab-page-titles" role="tab">Page Titles</a></li>
                        <li role="presentation"><a href="#tab-theme" aria-controls="tab-theme" role="tab">Theme</a></li>
                        <li role="presentation"><a href="#tab-seo" aria-controls="tab-seo" role="tab">SEO</a></li>
                        <li role="presentation"><a href="#tab-monetization" aria-controls="tab-monetization" role="tab">Monetization</a></li>
                        <li role="presentation"><a href="#tab-rss" aria-controls="tab-rss" role="tab">RSS</a></li>
                    </ul>
                    <div class="tab-content site-setup-tab-content">
                    <div role="tabpanel" class="tab-pane active" id="tab-general">
                    <div class="form-group">
                        <label for="site_title">Site Title</label>
                        <input type="text" name="site_title" id="site_title" class="form-control" value="<?php echo htmlspecialchars($site_title, ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. My News Portal">
                        <p class="help-block">Used in browser tab and as default page title when a page title is not set below.</p>
                    </div>
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="preloader_enabled" id="preloader_enabled" value="1" <?php echo ($preloader_enabled === '1') ? 'checked' : ''; ?>>
                            Enable page preloader
                        </label>
                        <p class="help-block">Shows a loading screen until the page finishes loading.</p>
                    </div>

                    <div class="halchal-preloader-setup" id="halchal-preloader-setup">
                        <h4 style="margin-top:0;">Page preloader</h4>
                        <div class="row">
                            <div class="col-sm-5">
                                <label class="control-label">Current preview</label>
                                <div class="halchal-preloader-preview" id="halchal-preloader-preview" style="background:<?php echo htmlspecialchars($preloader_bg, ENT_QUOTES, 'UTF-8'); ?>;">
                                    <div class="halchal-preloader-preview-bars" data-preview="bars"<?php echo $preloader_style !== 'bars' ? ' style="display:none;"' : ''; ?>>
                                        <span></span><span></span><span></span><span></span><span></span>
                                    </div>
                                    <div class="halchal-preloader-preview-logo" data-preview="logo"<?php echo $preloader_style !== 'logo' ? ' style="display:none;"' : ''; ?>>
                                        <?php if ($preloader_logo_preview !== ''): ?>
                                            <img src="<?php echo htmlspecialchars($preloader_logo_preview, ENT_QUOTES, 'UTF-8'); ?>" alt="Logo preloader">
                                        <?php else: ?>
                                            <span class="text-muted">Upload a main logo in Branding first</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="halchal-preloader-preview-custom" data-preview="custom"<?php echo $preloader_style !== 'custom' ? ' style="display:none;"' : ''; ?>>
                                        <?php if ($preloader_image_ok): ?>
                                            <img src="<?php echo htmlspecialchars(IMAGE_URL . basename($preloader_image) . '?t=' . filemtime($preloader_image_fs), ENT_QUOTES, 'UTF-8'); ?>" alt="Custom preloader">
                                        <?php else: ?>
                                            <span class="text-muted">No custom image yet — upload below</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <p class="help-block">Live preview of what visitors see while the page loads.</p>
                            </div>
                            <div class="col-sm-7">
                                <div class="form-group">
                                    <label>Preloader style</label>
                                    <div class="radio">
                                        <label>
                                            <input type="radio" name="preloader_style" value="bars" <?php echo $preloader_style === 'bars' ? 'checked' : ''; ?>>
                                            Animated bars (default)
                                        </label>
                                    </div>
                                    <div class="radio">
                                        <label>
                                            <input type="radio" name="preloader_style" value="logo" <?php echo $preloader_style === 'logo' ? 'checked' : ''; ?>>
                                            Site logo (from Branding)
                                        </label>
                                    </div>
                                    <div class="radio">
                                        <label>
                                            <input type="radio" name="preloader_style" value="custom" <?php echo $preloader_style === 'custom' ? 'checked' : ''; ?>>
                                            Custom image / GIF
                                        </label>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="preloader_image">Custom preloader file</label>
                                    <input type="file" name="preloader_image" id="preloader_image" class="form-control" accept=".gif,.png,.jpg,.jpeg,.webp,.svg,image/gif,image/png,image/jpeg,image/webp,image/svg+xml">
                                    <p class="help-block">Supported: <strong>GIF</strong>, PNG, JPG, WebP, SVG. Best for animated loaders: GIF or WebP.</p>
                                    <?php if ($preloader_image_ok): ?>
                                    <label class="checkbox-inline" style="margin-top:6px;">
                                        <input type="checkbox" name="preloader_image_remove" value="1">
                                        Remove current custom image
                                    </label>
                                    <p class="help-block" style="margin-bottom:0;">Current file: <code><?php echo htmlspecialchars(basename($preloader_image), ENT_QUOTES, 'UTF-8'); ?></code></p>
                                    <?php endif; ?>
                                </div>
                                <div class="form-group">
                                    <label for="preloader_bg">Preloader background</label>
                                    <div class="input-group color-picker-group">
                                        <span class="input-group-addon color-swatch-wrap">
                                            <input type="color" id="preloader_bg_swatch" class="color-swatch" value="<?php echo htmlspecialchars($preloader_bg, ENT_QUOTES, 'UTF-8'); ?>" title="Pick color">
                                        </span>
                                        <input type="text" name="preloader_bg" id="preloader_bg" class="form-control color-hex-input" value="<?php echo htmlspecialchars($preloader_bg, ENT_QUOTES, 'UTF-8'); ?>" placeholder="#ffffff">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    </div><!-- /tab-general -->

                    <div role="tabpanel" class="tab-pane" id="tab-branding">
                    <h4>Brand Logo &amp; Favicon</h4>
                    <div class="row">
                        <div class="col-sm-4">
                            <div class="form-group text-center site-setup-brand-preview">
                                <?php if ($site_logo && file_exists(APP_ROOT . '/assets/images/' . $site_logo)): ?>
                                    <img src="<?php echo IMAGE_URL . $site_logo; ?>?t=<?php echo time(); ?>" alt="Logo">
                                <?php endif; ?>
                                <label for="site_logo">Upload new logo</label>
                                <input type="file" name="site_logo" id="site_logo" class="form-control" accept="image/*">
                                <p class="help-block">Main logo for desktop header, footer, and light backgrounds.</p>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group text-center site-setup-brand-preview site-setup-brand-preview--on-dark">
                                <?php if ($site_logo_white && file_exists(APP_ROOT . '/assets/images/' . $site_logo_white)): ?>
                                    <img src="<?php echo IMAGE_URL . $site_logo_white; ?>?t=<?php echo time(); ?>" alt="White logo">
                                <?php else: ?>
                                    <p class="site-setup-brand-placeholder">No white logo yet</p>
                                <?php endif; ?>
                                <label for="site_logo_white">Upload white logo</label>
                                <input type="file" name="site_logo_white" id="site_logo_white" class="form-control" accept="image/*">
                                <p class="help-block">Light/white version for mobile menu and orange navbar. Falls back to main logo if empty.</p>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group text-center site-setup-brand-preview favicon-preview">
                                <?php if ($site_favicon && file_exists(APP_ROOT . '/assets/images/' . $site_favicon)): ?>
                                    <img src="<?php echo IMAGE_URL . $site_favicon; ?>?t=<?php echo time(); ?>" alt="Favicon">
                                <?php endif; ?>
                                <label for="site_favicon">Upload new favicon</label>
                                <input type="file" name="site_favicon" id="site_favicon" class="form-control" accept="image/*">
                                <p class="help-block">Browser tab icon (PNG, ICO, or SVG).</p>
                            </div>
                        </div>
                    </div>
                    </div><!-- /tab-branding -->

                    <div role="tabpanel" class="tab-pane" id="tab-page-titles">
                    <h4>Page Titles (dynamic)</h4>
                    <p class="help-block">Browser title for each section. Leave empty to use Site Title. Category pages use the category name from the database.</p>
                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="page_title_home">Home</label>
                                <input type="text" name="page_title_home" id="page_title_home" class="form-control" value="<?php echo htmlspecialchars($page_titles['page_title_home'], ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="page_title_news">News</label>
                                <input type="text" name="page_title_news" id="page_title_news" class="form-control" value="<?php echo htmlspecialchars($page_titles['page_title_news'], ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="page_title_about_us">About us</label>
                                <input type="text" name="page_title_about_us" id="page_title_about_us" class="form-control" value="<?php echo htmlspecialchars($page_titles['page_title_about_us'], ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="page_title_team">Team</label>
                                <input type="text" name="page_title_team" id="page_title_team" class="form-control" value="<?php echo htmlspecialchars($page_titles['page_title_team'], ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="page_title_contact_us">Contact</label>
                                <input type="text" name="page_title_contact_us" id="page_title_contact_us" class="form-control" value="<?php echo htmlspecialchars($page_titles['page_title_contact_us'], ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="page_title_video">Video</label>
                                <input type="text" name="page_title_video" id="page_title_video" class="form-control" value="<?php echo htmlspecialchars($page_titles['page_title_video'], ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="page_title_popular">Popular news (label)</label>
                                <input type="text" name="page_title_popular" id="page_title_popular" class="form-control" value="<?php echo htmlspecialchars($page_titles['page_title_popular'], ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="page_title_latest">Latest news (label)</label>
                                <input type="text" name="page_title_latest" id="page_title_latest" class="form-control" value="<?php echo htmlspecialchars($page_titles['page_title_latest'], ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                        </div>
                    </div>
                    </div><!-- /tab-page-titles -->

                    <div role="tabpanel" class="tab-pane" id="tab-theme">
                    <h4>Theme &amp; Appearance</h4>
                    <p class="help-block" style="margin-top:0;">Colors control the <strong>frontend</strong> (nav, buttons, links, headings) and <strong>admin</strong> (sidebar, primary buttons, accents). Pick a preset or fine-tune below, then Save.</p>

                    <div class="halchal-theme-presets">
                        <label class="control-label">Static color presets</label>
                        <div class="halchal-theme-preset-grid">
                            <?php foreach ($theme_presets as $presetKey => $preset): ?>
                            <button type="button"
                                class="halchal-theme-preset-btn"
                                data-preset="<?php echo htmlspecialchars($presetKey, ENT_QUOTES, 'UTF-8'); ?>"
                                title="<?php echo htmlspecialchars($preset['label'], ENT_QUOTES, 'UTF-8'); ?>">
                                <span class="halchal-theme-preset-swatches" aria-hidden="true">
                                    <i style="background:<?php echo htmlspecialchars($preset['primary_color'], ENT_QUOTES, 'UTF-8'); ?>"></i>
                                    <i style="background:<?php echo htmlspecialchars($preset['header_bg'], ENT_QUOTES, 'UTF-8'); ?>"></i>
                                    <i style="background:<?php echo htmlspecialchars($preset['footer_bg'], ENT_QUOTES, 'UTF-8'); ?>"></i>
                                </span>
                                <span class="halchal-theme-preset-label"><?php echo htmlspecialchars($preset['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </button>
                            <?php endforeach; ?>
                        </div>
                        <p class="help-block">Presets fill all color fields at once. You can still edit any field after applying.</p>
                    </div>

                    <div class="row">
                        <div class="col-sm-6">
                            <h5 class="halchal-theme-group-title">Brand &amp; chrome</h5>
                            <?php
                            $hc_theme_color_field('primary_color', 'Primary color (buttons, accents, admin)', $primary_color, '#0d6efd');
                            $hc_theme_color_field('header_bg', 'Header / nav bar background', $header_bg, '#3d4c54');
                            $hc_theme_color_field('header_top_bg', 'Header top strip background', $header_top_bg, '#ebebeb');
                            $hc_theme_color_field('footer_bg', 'Footer bar background', $footer_bg, '#192836');
                            $hc_theme_color_field('footer_top_bg', 'Footer top area background', $footer_top_bg, '#ffffff');
                            ?>
                        </div>
                        <div class="col-sm-6">
                            <h5 class="halchal-theme-group-title">Content &amp; links</h5>
                            <?php
                            $hc_theme_color_field('link_color', 'Link color', $link_color, '#337ab7');
                            $hc_theme_color_field('link_hover_color', 'Link hover color', $link_hover_color, '#23527c');
                            $hc_theme_color_field('body_color', 'Body text color', $body_color, '#333333');
                            $hc_theme_color_field('body_bg', 'Page background', $body_bg, '#ffffff');
                            $hc_theme_color_field('secondary_color', 'Secondary / muted color', $secondary_color, '#6c757d');
                            ?>
                            <div class="form-group">
                                <button type="button" class="btn btn-default btn-sm" id="halchal-sync-links-primary">
                                    <i class="fa fa-link"></i> Match links to primary
                                </button>
                                <button type="button" class="btn btn-default btn-sm" id="halchal-sync-header-primary">
                                    <i class="fa fa-header"></i> Match header to primary
                                </button>
                                <p class="help-block">Quick sync: set link / header colors from the primary color.</p>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="font_body">Body font family</label>
                        <input type="text" name="font_body" id="font_body" class="form-control" value="<?php echo htmlspecialchars($font_body, ENT_QUOTES, 'UTF-8'); ?>" placeholder='e.g. "Ek Mukta", "Noto Sans Devanagari", sans-serif'>
                        <p class="help-block">CSS font-family value. Use quotes for font names with spaces.</p>
                    </div>
                    <div class="form-group">
                        <label for="font_heading">Heading font family</label>
                        <input type="text" name="font_heading" id="font_heading" class="form-control" value="<?php echo htmlspecialchars($font_heading, ENT_QUOTES, 'UTF-8'); ?>" placeholder='e.g. "Ek Mukta", "Noto Sans Devanagari", sans-serif'>
                    </div>
                    <div class="form-group">
                        <label for="font_size_base">Base font size (px)</label>
                        <input type="number" name="font_size_base" id="font_size_base" class="form-control" value="<?php echo htmlspecialchars($font_size_base, ENT_QUOTES, 'UTF-8'); ?>" min="12" max="24" placeholder="15">
                        <p class="help-block">Body text size in pixels (12–24). Headings scale from this.</p>
                    </div>
                    <div class="form-group">
                        <label for="font_url">Custom font / CSS URL</label>
                        <input type="url" name="font_url" id="font_url" class="form-control" value="<?php echo htmlspecialchars($font_url, ENT_QUOTES, 'UTF-8'); ?>" placeholder="https://fonts.googleapis.com/css2?family=...">
                        <p class="help-block">Optional. Paste a Google Fonts or other stylesheet URL to load custom fonts. Must match font names used above.</p>
                    </div>
                    <div class="form-group">
                        <label for="custom_css">Custom CSS</label>
                        <textarea name="custom_css" id="custom_css" class="form-control" rows="6" placeholder="Extra CSS rules (e.g. .my-class { color: red; })"><?php echo htmlspecialchars($custom_css, ENT_QUOTES, 'UTF-8'); ?></textarea>
                        <p class="help-block">Additional CSS applied site-wide. Use for overrides or extra styling.</p>
                    </div>
                    </div><!-- /tab-theme -->

                    <div role="tabpanel" class="tab-pane" id="tab-seo">
                    <h4>Search Engine Optimization (SEO)</h4>
                    <div class="form-group">
                        <label for="meta_description">Default Meta Description</label>
                        <textarea name="meta_description" id="meta_description" class="form-control" rows="3" placeholder="Short description for search results (150–160 chars recommended)"><?php echo htmlspecialchars($meta_description, ENT_QUOTES, 'UTF-8'); ?></textarea>
                        <p class="help-block">Shown in Google/search results. Keep it under 160 characters for best display.</p>
                    </div>
                    <div class="form-group">
                        <label for="meta_keywords">Default Meta Keywords</label>
                        <input type="text" name="meta_keywords" id="meta_keywords" class="form-control" value="<?php echo htmlspecialchars($meta_keywords, ENT_QUOTES, 'UTF-8'); ?>" placeholder="keyword1, keyword2, keyword3">
                        <p class="help-block">Comma-separated keywords (optional; many search engines ignore this).</p>
                    </div>
                    <div class="form-group">
                        <label for="ga_tracking_id">Google Analytics ID</label>
                        <input type="text" name="ga_tracking_id" id="ga_tracking_id" class="form-control" value="<?php echo htmlspecialchars($ga_tracking_id, ENT_QUOTES, 'UTF-8'); ?>" placeholder="G-XXXXXXXXXX or UA-XXXXXXXXX-X">
                        <p class="help-block">e.g. G-XXXXXXXXXX (GA4) or UA-XXXXXXXXX-X (Universal). Leave empty to disable.</p>
                    </div>
                    </div><!-- /tab-seo -->

                    <div role="tabpanel" class="tab-pane" id="tab-monetization">
                    <h4>Earn money — News Portal (Monetization)</h4>
                    <p class="help-block">Connect your site to earn from ads, donations, and advertisers. Fill the options you want to use; leave others empty to disable.</p>
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="earn_adsense_enabled" value="1" <?php echo ($earn_adsense_enabled === '1') ? 'checked' : ''; ?>>
                            Enable Google AdSense
                        </label>
                        <p class="help-block">When enabled, AdSense loads after the page finishes loading (better performance). The Publisher ID is public by design when ads run. Disable this checkbox to remove AdSense from every page.</p>
                    </div>
                    <div class="form-group">
                        <label for="earn_adsense_client">AdSense Publisher ID (ca-pub-xxxx)</label>
                        <input type="text" name="earn_adsense_client" id="earn_adsense_client" class="form-control" value="<?php echo htmlspecialchars($earn_adsense_client, ENT_QUOTES, 'UTF-8'); ?>" placeholder="ca-pub-XXXXXXXXXXXXXXXX">
                        <p class="help-block">From your <a href="https://www.google.com/adsense" target="_blank" rel="noopener">Google AdSense</a> account. Used for auto ads or with custom code.</p>
                    </div>
                    <div class="form-group">
                        <label for="earn_adsense_code">AdSense / ad code (optional)</label>
                        <textarea name="earn_adsense_code" id="earn_adsense_code" class="form-control" rows="4" placeholder="Paste full &lt;script&gt;...&lt;/script&gt; from AdSense or any ad network"><?php echo htmlspecialchars($earn_adsense_code, ENT_QUOTES, 'UTF-8'); ?></textarea>
                        <p class="help-block">Paste the full script tag from AdSense (Auto ads or unit code). This is inserted in the site head when AdSense is enabled. Leave empty to use only Publisher ID.</p>
                    </div>
                    <hr>
                    <h4>Support &amp; revenue links</h4>
                    <div class="form-group">
                        <label for="earn_donation_url">Donation / Support URL</label>
                        <input type="url" name="earn_donation_url" id="earn_donation_url" class="form-control" value="<?php echo htmlspecialchars($earn_donation_url, ENT_QUOTES, 'UTF-8'); ?>" placeholder="https://...">
                        <p class="help-block">e.g. PayPal Donate, Ko-fi, or a "Support us" page. Shown where you add a support/donate link.</p>
                    </div>
                    <div class="form-group">
                        <label for="earn_advertise_url">Advertise with us URL</label>
                        <input type="url" name="earn_advertise_url" id="earn_advertise_url" class="form-control" value="<?php echo htmlspecialchars($earn_advertise_url, ENT_QUOTES, 'UTF-8'); ?>" placeholder="<?php echo htmlspecialchars(rtrim(SITE_URL, '/') . '/contact-us.php?for=advertise', ENT_QUOTES, 'UTF-8'); ?>">
                        <p class="help-block">Link for "विज्ञापनको लागी" in footer. Leave empty to use the contact form (<code>contact-us.php?for=advertise</code>).</p>
                    </div>
                    <div class="form-group">
                        <label for="earn_payment_url">Payment receive link (eSewa / IME Pay / PayPal)</label>
                        <input type="url" name="earn_payment_url" id="earn_payment_url" class="form-control" value="<?php echo htmlspecialchars($earn_payment_url, ENT_QUOTES, 'UTF-8'); ?>" placeholder="https://...">
                        <p class="help-block">Nepal: eSewa, IME Pay merchant link, or PayPal.me. Use for "Pay" or "Subscribe" buttons where needed.</p>
                    </div>
                    </div><!-- /tab-monetization -->

                    <div role="tabpanel" class="tab-pane" id="tab-rss">
                    <h4>RSS auto-fetch</h4>
                    <p class="help-block">Fetch RSS feeds automatically at the interval you set, without clicking "Fetch" in Rss Feeds. Set up a cron job (or scheduled task) to call the URL below.</p>
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="rss_auto_fetch_enabled" value="1" <?php echo ($rss_auto_fetch_enabled === '1') ? 'checked' : ''; ?>>
                            Enable automatic RSS fetch
                        </label>
                    </div>
                    <div class="form-group">
                        <label for="rss_fetch_interval_minutes">Fetch interval (minutes)</label>
                        <select name="rss_fetch_interval_minutes" id="rss_fetch_interval_minutes" class="form-control">
                            <option value="15" <?php echo $rss_fetch_interval_minutes === '15' ? 'selected' : ''; ?>>Every 15 minutes</option>
                            <option value="30" <?php echo $rss_fetch_interval_minutes === '30' ? 'selected' : ''; ?>>Every 30 minutes</option>
                            <option value="60" <?php echo $rss_fetch_interval_minutes === '60' ? 'selected' : ''; ?>>Every 60 minutes (1 hour)</option>
                            <option value="120" <?php echo $rss_fetch_interval_minutes === '120' ? 'selected' : ''; ?>>Every 120 minutes (2 hours)</option>
                        </select>
                        <p class="help-block">Only feeds that were last fetched longer ago than this interval will be fetched when the cron runs.</p>
                    </div>
                    <?php
                    $cron_url = '';
                    if ($rss_cron_key !== '') {
                        $cron_url = rtrim(SITE_URL, '/') . '/cron/rss-fetch.php?key=' . rawurlencode($rss_cron_key);
                    }
                    ?>
                    <div class="form-group">
                        <label>Cron URL</label>
                        <?php if ($rss_cron_key !== ''): ?>
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($cron_url, ENT_QUOTES, 'UTF-8'); ?>" readonly onclick="this.select();" style="cursor:pointer;">
                        <p class="help-block">Save settings once to generate a key, then set a cron job to GET this URL (e.g. every 15 min). <strong>Keep this URL private.</strong></p>
                        <?php else: ?>
                        <p class="text-muted">Save settings to generate a secret key and show the cron URL here.</p>
                        <?php endif; ?>
                    </div>
                    </div><!-- /tab-rss -->
                    </div><!-- /.tab-content -->
                </section>
            </article>
        </div>
        <div class="col-sm-4 col-md-4 col-lg-3">
            <div class="site-setup-save-panel">
            <article class="module margin-top">
                <header><h2>Save</h2></header>
                <section>
                    <p class="help-block" style="margin-bottom:12px;">Changes apply to all tabs. Click save after editing any section.</p>
                    <button type="submit" name="btn_site_setup" class="btn btn-primary btn-lg btn-block">Save Settings</button>
                </section>
            </article>
            </div>
        </div>
    </div>
</form>
<style>
.color-picker-group .color-swatch-wrap { padding: 2px 6px; background: #fff; }
.color-picker-group .color-swatch { width: 36px; height: 28px; border: 1px solid #ccc; border-radius: 2px; cursor: pointer; padding: 0; display: block; }
.color-picker-group .color-swatch::-webkit-color-swatch-wrapper { padding: 2px; }
.color-picker-group .color-swatch::-webkit-color-swatch { border: none; border-radius: 2px; }
.halchal-theme-presets { margin: 0 0 22px; padding: 14px 16px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; }
.halchal-theme-preset-grid { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 8px; }
.halchal-theme-preset-btn {
	display: inline-flex; align-items: center; gap: 8px;
	padding: 8px 12px; border-radius: 8px; border: 1px solid #d0d7de;
	background: #fff; cursor: pointer; font-size: 13px; font-weight: 600; color: #1e293b;
}
.halchal-theme-preset-btn:hover, .halchal-theme-preset-btn:focus { border-color: #94a3b8; outline: none; }
.halchal-theme-preset-swatches { display: inline-flex; border-radius: 4px; overflow: hidden; border: 1px solid rgba(0,0,0,.08); }
.halchal-theme-preset-swatches i { width: 14px; height: 18px; display: block; }
.halchal-theme-group-title { margin: 0 0 12px; font-size: 14px; font-weight: 700; color: #334155; }
.halchal-preloader-setup {
	margin: 8px 0 4px;
	padding: 14px 16px;
	background: #f8fafc;
	border: 1px solid #e2e8f0;
	border-radius: 10px;
}
.halchal-preloader-preview {
	display: flex;
	align-items: center;
	justify-content: center;
	min-height: 160px;
	border: 1px solid #d0d7de;
	border-radius: 8px;
	overflow: hidden;
}
.halchal-preloader-preview-bars {
	display: flex;
	align-items: flex-end;
	justify-content: center;
	gap: 6px;
	height: 40px;
}
.halchal-preloader-preview-bars span {
	display: block;
	width: 6px;
	background: var(--color-primary, #0d6efd);
	border-radius: 2px;
	animation: halchal-preloader-bar 0.6s ease-in-out infinite both;
}
.halchal-preloader-preview-bars span:nth-child(1) { height: 32px; animation-delay: 0s; }
.halchal-preloader-preview-bars span:nth-child(2) { height: 26px; animation-delay: 0.08s; }
.halchal-preloader-preview-bars span:nth-child(3) { height: 20px; animation-delay: 0.16s; }
.halchal-preloader-preview-bars span:nth-child(4) { height: 14px; animation-delay: 0.24s; }
.halchal-preloader-preview-bars span:nth-child(5) { height: 8px; animation-delay: 0.32s; }
@keyframes halchal-preloader-bar {
	0%, 100% { transform: scaleY(0.4); }
	50% { transform: scaleY(1); }
}
.halchal-preloader-preview-logo,
.halchal-preloader-preview-custom { text-align: center; padding: 12px; }
.halchal-preloader-preview-logo img,
.halchal-preloader-preview-custom img {
	max-width: 160px;
	max-height: 120px;
	object-fit: contain;
}
</style>
<script>
(function() {
    function hex6(val) {
        if (!val || typeof val !== 'string') return null;
        val = val.replace(/^\s*#?/, '');
        if (/^[0-9a-fA-F]{6}$/.test(val)) return '#' + val.toLowerCase();
        if (/^[0-9a-fA-F]{3}$/.test(val)) return '#' + (val[0]+val[0]+val[1]+val[1]+val[2]+val[2]).toLowerCase();
        return null;
    }
    function darken(hex, pct) {
        hex = hex6(hex);
        if (!hex) return '#000000';
        var n = parseInt(hex.slice(1), 16);
        var r = (n >> 16) & 255, g = (n >> 8) & 255, b = n & 255;
        var t = Math.max(0, Math.min(100, pct)) / 100;
        r = Math.round(r + (0 - r) * t);
        g = Math.round(g + (0 - g) * t);
        b = Math.round(b + (0 - b) * t);
        return '#' + ((1 << 24) + (r << 16) + (g << 8) + b).toString(16).slice(1);
    }
    function setColorField(id, value) {
        var h = hex6(value);
        if (!h) return;
        var textEl = document.getElementById(id);
        var swatchEl = document.getElementById(id + '_swatch');
        if (textEl) textEl.value = h;
        if (swatchEl) swatchEl.value = h;
    }
    var pairs = [
        ['primary_color', 'primary_color_swatch'],
        ['header_bg', 'header_bg_swatch'],
        ['header_top_bg', 'header_top_bg_swatch'],
        ['footer_bg', 'footer_bg_swatch'],
        ['footer_top_bg', 'footer_top_bg_swatch'],
        ['link_color', 'link_color_swatch'],
        ['link_hover_color', 'link_hover_color_swatch'],
        ['body_color', 'body_color_swatch'],
        ['body_bg', 'body_bg_swatch'],
        ['secondary_color', 'secondary_color_swatch'],
        ['preloader_bg', 'preloader_bg_swatch']
    ];
    pairs.forEach(function(ids) {
        var textId = ids[0], swatchId = ids[1];
        var textEl = document.getElementById(textId);
        var swatchEl = document.getElementById(swatchId);
        if (!textEl || !swatchEl) return;
        swatchEl.addEventListener('input', function() {
            textEl.value = this.value;
            if (textId === 'preloader_bg') {
                var prev = document.getElementById('halchal-preloader-preview');
                if (prev) prev.style.background = this.value;
            }
        });
        swatchEl.addEventListener('change', function() {
            textEl.value = this.value;
            if (textId === 'preloader_bg') {
                var prev = document.getElementById('halchal-preloader-preview');
                if (prev) prev.style.background = this.value;
            }
        });
        textEl.addEventListener('input', function() {
            var h = hex6(this.value);
            if (h) {
                swatchEl.value = h;
                if (textId === 'preloader_bg') {
                    var prev = document.getElementById('halchal-preloader-preview');
                    if (prev) prev.style.background = h;
                }
            }
        });
        textEl.addEventListener('blur', function() {
            var h = hex6(this.value);
            if (h) { swatchEl.value = h; this.value = h; }
        });
    });

    function syncPreloaderPreview(style) {
        var nodes = document.querySelectorAll('[data-preview]');
        for (var i = 0; i < nodes.length; i++) {
            nodes[i].style.display = (nodes[i].getAttribute('data-preview') === style) ? '' : 'none';
        }
    }
    var styleRadios = document.querySelectorAll('input[name="preloader_style"]');
    for (var r = 0; r < styleRadios.length; r++) {
        styleRadios[r].addEventListener('change', function() {
            if (this.checked) syncPreloaderPreview(this.value);
        });
    }
    var fileInput = document.getElementById('preloader_image');
    if (fileInput) {
        fileInput.addEventListener('change', function() {
            var f = this.files && this.files[0];
            if (!f) return;
            var custom = document.querySelector('[data-preview="custom"]');
            if (!custom) return;
            custom.innerHTML = '<img src="' + URL.createObjectURL(f) + '" alt="Custom preloader">';
            var customRadio = document.querySelector('input[name="preloader_style"][value="custom"]');
            if (customRadio) {
                customRadio.checked = true;
                syncPreloaderPreview('custom');
            }
        });
    }

    var PRESETS = <?php echo json_encode($theme_presets, JSON_UNESCAPED_SLASHES); ?>;
    var presetBtns = document.querySelectorAll('.halchal-theme-preset-btn');
    for (var i = 0; i < presetBtns.length; i++) {
        presetBtns[i].addEventListener('click', function() {
            var key = this.getAttribute('data-preset');
            var p = PRESETS[key];
            if (!p) return;
            Object.keys(p).forEach(function(k) {
                if (k === 'label') return;
                setColorField(k, p[k]);
            });
        });
    }

    var syncLinks = document.getElementById('halchal-sync-links-primary');
    if (syncLinks) {
        syncLinks.addEventListener('click', function() {
            var p = hex6((document.getElementById('primary_color') || {}).value || '');
            if (!p) return;
            setColorField('link_color', p);
            setColorField('link_hover_color', darken(p, 18));
        });
    }
    var syncHeader = document.getElementById('halchal-sync-header-primary');
    if (syncHeader) {
        syncHeader.addEventListener('click', function() {
            var p = hex6((document.getElementById('primary_color') || {}).value || '');
            if (!p) return;
            setColorField('header_bg', p);
        });
    }
})();
(function() {
    function activateTab(paneId) {
        var panes = document.querySelectorAll('.site-setup-tab-content > .tab-pane');
        var items = document.querySelectorAll('.site-setup-tabs > li');
        for (var i = 0; i < panes.length; i++) panes[i].classList.remove('active');
        for (var j = 0; j < items.length; j++) items[j].classList.remove('active');
        var pane = document.getElementById(paneId);
        var link = document.querySelector('.site-setup-tabs a[href="#' + paneId + '"]');
        if (pane) pane.classList.add('active');
        if (link && link.parentNode) link.parentNode.classList.add('active');
    }
    var tabMap = {
        general: 'tab-general', branding: 'tab-branding', 'page-titles': 'tab-page-titles',
        theme: 'tab-theme', seo: 'tab-seo', monetization: 'tab-monetization', rss: 'tab-rss'
    };
    document.addEventListener('DOMContentLoaded', function() {
        var hash = window.location.hash.replace(/^#/, '');
        if (hash && tabMap[hash]) activateTab(tabMap[hash]);
        var tabLinks = document.querySelectorAll('.site-setup-tabs a[role="tab"]');
        for (var k = 0; k < tabLinks.length; k++) {
            tabLinks[k].addEventListener('click', function(e) {
                e.preventDefault();
                var href = this.getAttribute('href') || '';
                if (href.indexOf('#') === 0) {
                    var id = href.slice(1);
                    activateTab(id);
                    var short = id.replace(/^tab-/, '');
                    if (window.history && history.replaceState) {
                        history.replaceState(null, '', window.location.pathname + window.location.search + '#' + short);
                    }
                }
            });
        }
    });
})();
</script>
