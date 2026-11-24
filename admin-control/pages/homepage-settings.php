<?php
if ($previlage != 'All') {
    echo '<p class="alert alert-warning">Access denied. Only administrators can manage homepage layout.</p>';
    return;
}
$defMap = $obj->getHomepageLayoutDefinitionMap();
$layout = $obj->getHomepageLayout();
$newsCats = $obj->getHomepageNewsCategoriesList();
?>
<style>
.homepage-category-fields { margin-top: 10px; padding-top: 10px; border-top: 1px dashed #ddd; max-width: 520px; }
.homepage-category-fields .form-group { margin-bottom: 8px; }
.homepage-category-fields label { font-weight: 600; font-size: 12px; margin-bottom: 2px; display: block; color: #555; }
.homepage-category-fields select.form-control { font-size: 13px; height: 30px; padding: 4px 8px; }
</style>
<article class="module">
    <header>
        <h2>Homepage layout</h2>
        <p class="text-muted" style="margin:0;">Drag rows to reorder sections, use <strong>Show</strong> to hide blocks, and assign <strong>news categories</strong> to each configurable block. New categories appear in the lists automatically. Save, then open the site homepage to see changes.</p>
    </header>
    <section>
        <form method="post" action="?fol=actpages&amp;page=act_homepage_settings" id="homepage-layout-form">
            <input type="hidden" name="section_order" id="homepage-section-order" value="">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="homepage-layout-table">
                    <thead>
                        <tr>
                            <th width="44" title="Drag to reorder"><span class="sr-only">Reorder</span><i class="fa fa-arrows-v text-muted"></i></th>
                            <th>Section &amp; category sources</th>
                            <th width="120" class="text-center">Visible</th>
                            <th width="100" class="text-center hidden-xs">Move</th>
                        </tr>
                    </thead>
                    <tbody id="homepage-section-sortable">
                        <?php foreach ($layout as $row):
                            $sid = $row['id'];
                            if (!isset($defMap[$sid])) {
                                continue;
                            }
                            $meta = $defMap[$sid];
                            $label = isset($meta['label']) ? $meta['label'] : $sid;
                            $desc = isset($meta['description']) ? $meta['description'] : '';
                            $vis = !empty($row['visible']);
                            $cfg = isset($row['config']) && is_array($row['config']) ? $row['config'] : array();
                            $hasCat = !empty($meta['category_slots']);
                        ?>
                        <tr data-section-id="<?php echo htmlspecialchars($sid, ENT_QUOTES, 'UTF-8'); ?>" class="homepage-section-row">
                            <td class="homepage-drag-handle text-center" style="cursor:move;" title="Drag to reorder"><i class="fa fa-bars text-muted"></i></td>
                            <td>
                                <strong><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></strong>
                                <?php if ($desc !== ''): ?>
                                <br><span class="text-muted small"><?php echo htmlspecialchars($desc, ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php endif; ?>

                                <?php if ($hasCat && $sid === 'main_grid'):
                                    $r0 = isset($cfg['rows'][0]) ? (int) $cfg['rows'][0] : 0;
                                    $r1 = isset($cfg['rows'][1]) ? (int) $cfg['rows'][1] : 0;
                                    $r2 = isset($cfg['rows'][2]) ? (int) $cfg['rows'][2] : 0;
                                ?>
                                <div class="homepage-category-fields">
                                    <p class="small text-muted" style="margin:0 0 8px;">Three large news rows under the slider (each row = one category). Choose <em>None</em> to hide a row.</p>
                                    <?php foreach (array(0 => 'News row 1 (top)', 1 => 'News row 2 (middle)', 2 => 'News row 3 (bottom)') as $idx => $lab):
                                        $sel = $idx === 0 ? $r0 : ($idx === 1 ? $r1 : $r2);
                                    ?>
                                    <div class="form-group">
                                        <label for="hp-main-r<?php echo $idx; ?>"><?php echo htmlspecialchars($lab, ENT_QUOTES, 'UTF-8'); ?></label>
                                        <select class="form-control" id="hp-main-r<?php echo $idx; ?>" name="hp_cfg[main_grid][rows][<?php echo $idx; ?>]">
                                            <option value="0">— None —</option>
                                            <?php foreach ($newsCats as $c): ?>
                                            <option value="<?php echo (int) $c['id']; ?>"<?php echo $sel === (int) $c['id'] ? ' selected' : ''; ?>><?php echo htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8'); ?> (ID <?php echo (int) $c['id']; ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php elseif ($hasCat && $sid === 'lower_content_zone'):
                                    $lg = isset($cfg['large_row']) ? (int) $cfg['large_row'] : 0;
                                    $s0 = isset($cfg['small_boxes'][0]) ? (int) $cfg['small_boxes'][0] : 0;
                                    $s1 = isset($cfg['small_boxes'][1]) ? (int) $cfg['small_boxes'][1] : 0;
                                ?>
                                <div class="homepage-category-fields">
                                    <p class="small text-muted" style="margin:0 0 8px;">Lower zone: one full-width style row, then two smaller columns side by side.</p>
                                    <div class="form-group">
                                        <label for="hp-low-lg">Large category row</label>
                                        <select class="form-control" id="hp-low-lg" name="hp_cfg[lower_content_zone][large_row]">
                                            <option value="0">— None —</option>
                                            <?php foreach ($newsCats as $c): ?>
                                            <option value="<?php echo (int) $c['id']; ?>"<?php echo $lg === (int) $c['id'] ? ' selected' : ''; ?>><?php echo htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8'); ?> (ID <?php echo (int) $c['id']; ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="hp-low-s0">Small column (left)</label>
                                        <select class="form-control" id="hp-low-s0" name="hp_cfg[lower_content_zone][small_boxes][0]">
                                            <option value="0">— None —</option>
                                            <?php foreach ($newsCats as $c): ?>
                                            <option value="<?php echo (int) $c['id']; ?>"<?php echo $s0 === (int) $c['id'] ? ' selected' : ''; ?>><?php echo htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8'); ?> (ID <?php echo (int) $c['id']; ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="hp-low-s1">Small column (right)</label>
                                        <select class="form-control" id="hp-low-s1" name="hp_cfg[lower_content_zone][small_boxes][1]">
                                            <option value="0">— None —</option>
                                            <?php foreach ($newsCats as $c): ?>
                                            <option value="<?php echo (int) $c['id']; ?>"<?php echo $s1 === (int) $c['id'] ? ' selected' : ''; ?>><?php echo htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8'); ?> (ID <?php echo (int) $c['id']; ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <input type="hidden" name="visible[<?php echo htmlspecialchars($sid, ENT_QUOTES, 'UTF-8'); ?>]" value="0">
                                <label class="checkbox-inline" style="margin:0;">
                                    <input type="checkbox" name="visible[<?php echo htmlspecialchars($sid, ENT_QUOTES, 'UTF-8'); ?>]" value="1"<?php echo $vis ? ' checked' : ''; ?>>
                                    Show
                                </label>
                            </td>
                            <td class="text-center hidden-xs">
                                <button type="button" class="btn btn-default btn-xs homepage-move-up" title="Move up"><i class="fa fa-arrow-up"></i></button>
                                <button type="button" class="btn btn-default btn-xs homepage-move-down" title="Move down"><i class="fa fa-arrow-down"></i></button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="help-block">Full-width sections: Live score and Trending. All other blocks sit inside the main container. Category lists are sorted alphabetically; when you add a category under <strong>News → Category</strong>, it appears here for assignment.</p>
            <button type="submit" name="btn_homepage_settings" class="btn btn-primary" id="homepage-save-btn">Save homepage layout</button>
        </form>
    </section>
</article>
<script type="text/javascript" src="<?php echo ADMIN_URL ?>assets/js/ajax/jquery-ui-1.10.4.custom.min.js"></script>
<script>
(function ($) {
    function serializeOrder() {
        var ids = [];
        $('#homepage-section-sortable tr[data-section-id]').each(function () {
            ids.push($(this).data('section-id'));
        });
        $('#homepage-section-order').val(ids.join(','));
    }
    function moveRow($tr, dir) {
        if (dir < 0) {
            var $p = $tr.prev('.homepage-section-row');
            if ($p.length) $tr.insertBefore($p);
        } else {
            var $n = $tr.next('.homepage-section-row');
            if ($n.length) $tr.insertAfter($n);
        }
        serializeOrder();
    }
    $(function () {
        serializeOrder();
        $('#homepage-section-sortable').sortable({
            handle: '.homepage-drag-handle',
            axis: 'y',
            cursor: 'move',
            tolerance: 'pointer',
            update: function () { serializeOrder(); }
        });
        $('#homepage-layout-form').on('submit', function () { serializeOrder(); });
        $(document).on('click', '.homepage-move-up', function () {
            moveRow($(this).closest('tr[data-section-id]'), -1);
        });
        $(document).on('click', '.homepage-move-down', function () {
            moveRow($(this).closest('tr[data-section-id]'), 1);
        });
    });
})(jQuery);
</script>
