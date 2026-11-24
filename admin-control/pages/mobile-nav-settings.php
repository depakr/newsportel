<?php
if ($previlage != 'All') {
    echo '<p class="alert alert-warning">Access denied. Only administrators can manage this setting.</p>';
    return;
}
$settings = $obj->getSiteSettings();
$mobile_nav_enabled = isset($settings['mobile_nav_enabled']) ? $settings['mobile_nav_enabled'] : '1';
$mobile_nav_items = isset($obj) ? $obj->getMobileNavItems() : array();
?>
<article class="module">
    <header>
        <h2>Small device nav</h2>
    </header>
    <section>
        <form method="post" action="?fol=actpages&amp;page=act_mobile_nav_settings">
            <div class="form-group">
                <label class="checkbox-inline">
                    <input type="checkbox" name="mobile_nav_enabled" value="1"<?php if ($mobile_nav_enabled === '1') echo ' checked'; ?>>
                    Enable small device nav
                </label>
                <p class="help-block">When enabled, the bar appears on small screens (e.g. phones). When disabled, it is hidden site-wide.</p>
            </div>
            <p class="help-block">Links shown in a horizontal bar on small screens (icon + label). Only rows with both label and URL are saved. Use Font Awesome classes for icons (e.g. <code>fa fa-home</code>, <code>fa fa-line-chart</code>).</p>
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Icon class</th>
                            <th>Label</th>
                            <th>URL</th>
                        </tr>
                    </thead>
                    <tbody id="mobile-nav-rows">
                        <?php
                        $mobile_rows = count($mobile_nav_items) > 0 ? $mobile_nav_items : array(array('icon' => 'fa fa-home', 'label' => '', 'url' => ''));
                        while (count($mobile_rows) < 8) {
                            $mobile_rows[] = array('icon' => '', 'label' => '', 'url' => '');
                        }
                        $mobile_rows = array_slice($mobile_rows, 0, 8);
                        foreach ($mobile_rows as $idx => $item):
                            $icon = isset($item['icon']) ? $item['icon'] : '';
                            $label = isset($item['label']) ? $item['label'] : '';
                            $url = isset($item['url']) ? $item['url'] : '';
                        ?>
                        <tr>
                            <td><input type="text" name="mobile_nav_icon[]" class="form-control input-sm" value="<?php echo htmlspecialchars($icon, ENT_QUOTES, 'UTF-8'); ?>" placeholder="fa fa-home"></td>
                            <td><input type="text" name="mobile_nav_label[]" class="form-control input-sm" value="<?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. गृहपृष्ठ"></td>
                            <td><input type="text" name="mobile_nav_url[]" class="form-control input-sm" value="<?php echo htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>" placeholder="/ or news?p_Id=1"></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <button type="submit" name="btn_mobile_nav_settings" class="btn btn-primary">Save small device nav</button>
        </form>
    </section>
</article>
