<?php
$category = $_GET['category'];
switch ($category) {
    case 'news': $table = 'n02news_cat';  $act = 'newscat';  break;

    default :
        $table = "tbl_" . $category; $act = 'allcat';  break;
}
if ($obj->getREQUEST('id')) {
    $id = (int) $_GET['id'];
    if ($category === 'news') {
        $obj->ensureCategorySeoColumns();
        $obj->ensureCategoryParentColumn();
    }
    $row = $obj->getDataByField($table, 'cat01id', $id);
    $action = "edit";
} else {
    $action = 'add';
}
if(isset($_GET['cat_id'])){
    $id = (int)$_GET['cat_id'];
}
$topLevelCats = array();
if ($category === 'news' && $table === 'n02news_cat') {
    $obj->ensureCategoryParentColumn();
    $res = $obj->db->query("SELECT cat01id, cat01category FROM " . NEWS_CAT . " WHERE parent_id = 0 ORDER BY menu_order ASC, cat01id ASC");
    if ($res) while ($r = $res->fetch(PDO::FETCH_ASSOC)) $topLevelCats[] = $r;
}
?>
<article class="module">
    <header>
        <h2><?php echo $action === 'edit' ? 'Edit' : 'Add'; ?> Category</h2>
    </header>
    <section>
        <form method="post" id="form" action="?fol=actpages&amp;page=act_<?php echo $act; ?>">
            <div class="row">
                <div class="col-md-6">
                    <?php if ($category === 'news' && !empty($topLevelCats)): ?>
                    <div class="form-group">
                        <label for="parent_id">Parent category (subcategory)</label>
                        <select name="parent_id" id="parent_id" class="form-control">
                            <option value="0">— None (top-level) —</option>
                            <?php
                            $currentParent = isset($row['parent_id']) ? (int)$row['parent_id'] : 0;
                            foreach ($topLevelCats as $tc):
                                if ($action === 'edit' && (int)$tc['cat01id'] === (int)$row['cat01id']) continue;
                                $sel = ($currentParent === (int)$tc['cat01id']) ? ' selected' : '';
                            ?>
                            <option value="<?php echo (int)$tc['cat01id']; ?>"<?php echo $sel; ?>><?php echo htmlspecialchars(Functions::fixNepaliMojibake($tc['cat01category']), ENT_QUOTES, 'UTF-8'); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="help-block">Select a parent to make this a subcategory. Subcategories appear in the menu dropdown under the parent.</p>
                    </div>
                    <?php endif; ?>
                    <div class="fields">
                        <div class="form-group">
                            <label for="categoryTitle">Title (Nepali)</label>
                            <input type="text" name="category[]" value="<?php if (isset($row)) echo htmlspecialchars($row['cat01category'], ENT_QUOTES, 'UTF-8'); ?>" class="form-control more-class" id="categoryTitle" placeholder="e.g. राजनीति">
                        </div>
                        <?php if ($category == 'news'): ?>
                            <div class="form-group">
                                <label for="categoryETitle">English Title</label>
                                <input type="text" name="eng_title[]" value="<?php if (isset($row)) echo htmlspecialchars(isset($row['eng_title']) ? $row['eng_title'] : '', ENT_QUOTES, 'UTF-8'); ?>" class="form-control more-class" id="categoryETitle" placeholder="e.g. Politics">
                            </div>
                            <div class="form-group">
                                <label class="checkbox-inline">
                                    <input type="checkbox" name="menu" value="1"<?php echo (!isset($row) || (isset($row['menu']) && (int)$row['menu'] === 1)) ? ' checked' : ''; ?>> Show in website menu
                                </label>
                                <label class="checkbox-inline" style="margin-left:16px;">
                                    <input type="checkbox" name="status" value="1"<?php echo (!isset($row) || !isset($row['status']) || (int)$row['status'] === 1) ? ' checked' : ''; ?>> Active
                                </label>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <?php if ($category === 'news' && $action === 'edit'): ?>
            <div class="row">
                <div class="col-md-12">
                    <div class="well" style="background:#f9f9f9; padding:14px; margin-top:12px;">
                        <h4 style="margin-top:0;">SEO (Google) — so this category shows in search</h4>
                        <p class="text-muted small">Meta description and keywords for this category page. Leave empty to auto-fill on save.</p>
                        <div class="form-group">
                            <label for="cat_meta_description">Meta Description <small>(~155 chars)</small></label>
                            <textarea name="meta_description" class="form-control" id="cat_meta_description" rows="2" maxlength="500"><?php if (isset($row)) echo htmlspecialchars(isset($row['meta_description']) ? $row['meta_description'] : '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                            <small class="text-muted" id="cat_meta_desc_count">0 / 155</small>
                        </div>
                        <div class="form-group">
                            <label for="cat_meta_keywords">Meta Keywords</label>
                            <input type="text" name="meta_keywords" class="form-control" id="cat_meta_keywords" value="<?php if (isset($row)) echo htmlspecialchars(isset($row['meta_keywords']) ? $row['meta_keywords'] : '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="Comma-separated">
                        </div>
                        <button type="button" class="btn btn-default btn-sm" id="cat-suggest-seo">Suggest SEO</button>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($action == 'add'): ?>
                <div class="form-group">
                    <button type="button" id="addmore" class="btn btn-info">Add More</button>
                </div>
            <?php endif; ?>

            <div class="form-group" style="margin-top:16px;">
                <button type="submit" name="submit" class="btn btn-primary"><?php echo $action === 'edit' ? 'Update' : 'Add'; ?> Category</button>
                <input type="hidden" name="id" value="<?php if (isset($row)) echo $row['cat01id']; ?> "/>
                <input type="hidden" name="type" value="<?php if (isset($id)) echo $id; ?> "/>
                <input type="hidden" name="cat" value="<?php echo $category; ?> "/>
                <input type="hidden" name="action" value="<?php echo $action; ?> "/>
            </div>

        </form>
    </section>
</article>
<script>
    $(document).ready(function () {
        var i = 1;
        var InnerHtml = '<div id="fields' + i + '"><div class="form-group"><label for="categoryTitle">Title</label><input type="text" name="category[]" class="form-control" id="categoryTitle"></div>'
                + '<?php if($category=='news'): ?><div class="form-group"><label for="categoryETitle">English Title</label> <input type="text" name="eng_title[]" class="form-control" id="categoryETitle"></div><?php endif; ?><button type="button"  name="remove" id="' + i + '" class="btn btn-danger btn_remove pull-right">X</button></div>';
        $("#addmore").click(function () {
            i++;
            $('.fields').before(InnerHtml);
        });

        $(document).on('click', '.btn_remove', function () {
            var button_id = $(this).attr("id");
            $('#fields' + button_id + '').remove();
        });

        function updateCatMetaCount() {
            var len = ($('#cat_meta_description').val() || '').length;
            $('#cat_meta_desc_count').text(len + ' / 155');
        }
        $('#cat_meta_description').on('input', updateCatMetaCount);
        $(document).ready(function() { if ($('#cat_meta_description').length) updateCatMetaCount(); });

        $('#cat-suggest-seo').on('click', function() {
            var title = ($('#categoryTitle').val() || '').trim();
            var eng = ($('#categoryETitle').val() || '').trim();
            var max = 155;
            var metaDesc = title;
            if (eng) metaDesc = title + ' — ' + eng + ' news, articles, Nepal';
            if (metaDesc.length > max) metaDesc = metaDesc.substring(0, max - 1) + '…';
            $('#cat_meta_description').val(metaDesc);
            updateCatMetaCount();
            var parts = (title + ' ' + eng).split(/[\s,\/]+/).filter(Boolean);
            var combined = {};
            parts.forEach(function(k){ combined[k] = true; });
            ['news', 'Nepal', 'समाचार'].forEach(function(k){ combined[k] = true; });
            $('#cat_meta_keywords').val(Object.keys(combined).slice(0, 12).join(', '));
        });

    });


</script>