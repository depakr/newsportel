<?php
$category = isset($_GET['cat']) ? trim((string) $_GET['cat']) : '';
$allowed_cats = array('news', 'author', 'trends', 'sub_cat_news');
if (!in_array($category, $allowed_cats, true)) {
    $category = 'news';
}
switch ($category) {
    case 'news': $table = 'n02news_cat'; break;
    case 'author': $table = 'tbl_author'; break;
    case 'trends': $table = 'tbl_trends'; break;
    case 'sub_cat_news': $table = 'tbl_sub_cat_news'; break;
    default: $table = 'n02news_cat'; break;
}
if (isset($obj) && $table === 'n02news_cat') {
    $obj->ensureCategoryParentColumn();
}
if ($category === 'sub_cat_news') {
    $type_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
    $getData = $obj->select($table, '*', array('type' => $type_id));
} else {
    $getData = $obj->select($table, "*");
}

$isNewsCat = ($table === 'n02news_cat');
$rows = array();
if ($getData) {
    while ($r = $getData->fetch(PDO::FETCH_ASSOC)) {
        $rows[] = $r;
    }
}

/* ---- News category: tree + counts ---- */
$flatRows = array();
$parentMap = array();
$newsCounts = array();
$totalNewsLinked = 0;
if ($isNewsCat) {
    $byParent = array();
    $byId = array();
    foreach ($rows as $r) {
        $id = (int) $r['cat01id'];
        $pid = isset($r['parent_id']) ? (int) $r['parent_id'] : 0;
        $byId[$id] = $r;
        if (!isset($byParent[$pid])) $byParent[$pid] = array();
        $byParent[$pid][] = $r;
        $parentMap[$id] = $pid;
    }
    foreach ($byParent as $pid => &$list) {
        usort($list, function ($a, $b) {
            $ma = isset($a['menu_order']) ? (int) $a['menu_order'] : 0;
            $mb = isset($b['menu_order']) ? (int) $b['menu_order'] : 0;
            if ($ma !== $mb) return $ma - $mb;
            return (int) $a['cat01id'] - (int) $b['cat01id'];
        });
    }
    unset($list);

    $walk = function ($pid, $depth) use (&$walk, &$byParent, &$flatRows) {
        if (empty($byParent[$pid])) return;
        foreach ($byParent[$pid] as $row) {
            $row['_depth'] = $depth;
            $flatRows[] = $row;
            $walk((int) $row['cat01id'], $depth + 1);
        }
    };
    $walk(0, 0);
    // orphans (parent missing)
    foreach ($rows as $r) {
        $pid = isset($r['parent_id']) ? (int) $r['parent_id'] : 0;
        if ($pid > 0 && !isset($byId[$pid])) {
            $r['_depth'] = 0;
            $flatRows[] = $r;
        }
    }

    try {
        $cq = $obj->db->query('SELECT n01type, COUNT(*) AS c FROM ' . NEWS . ' GROUP BY n01type');
        if ($cq) {
            while ($c = $cq->fetch(PDO::FETCH_ASSOC)) {
                $newsCounts[(int) $c['n01type']] = (int) $c['c'];
                $totalNewsLinked += (int) $c['c'];
            }
        }
    } catch (Exception $e) {}
} else {
    $flatRows = $rows;
}

$count_result = count($flatRows);
$hasRows = $count_result > 0;
$en_menu = array('news', 'trends');
$field = ($table === 'tbl_trends') ? 'trend' : 'n01type';

if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];
}

$reassignOptions = array();
if ($isNewsCat) {
    foreach ($flatRows as $r) {
        $reassignOptions[] = array(
            'id' => (int) $r['cat01id'],
            'title' => Functions::fixNepaliMojibake($r['cat01category']),
        );
    }
}
?>
<article class="module hc-cat-manager">
    <header>
        <h2><?php echo $isNewsCat ? 'News Category' : 'Category'; ?></h2>
        <a href="?fol=form&page=add-category&category=<?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?><?php if (isset($id)) echo '&cat_id=' . (int) $id; ?>"><i class="fa fa-plus"></i> Add Category</a>
    </header>
    <section>

        <?php if ($isNewsCat && $hasRows): ?>
        <div class="hc-cat-toolbar">
            <div class="hc-cat-toolbar-left">
                <div class="hc-cat-search-wrap">
                    <i class="fa fa-search"></i>
                    <input type="search" id="hc-cat-search" class="form-control" placeholder="खोज्नुहोस् (Nepali / English)…" autocomplete="off">
                </div>
                <select id="hc-cat-filter" class="form-control hc-cat-filter">
                    <option value="all">सबै</option>
                    <option value="menu">मेनुमा देखिने</option>
                    <option value="hidden">मेनुबाट लुकेको</option>
                    <option value="empty">खाली (० समाचार)</option>
                    <option value="top">Top-level मात्र</option>
                    <option value="sub">उप-श्रेणी मात्र</option>
                </select>
            </div>
            <div class="hc-cat-toolbar-right">
                <span class="hc-cat-stat" id="hc-cat-visible-count"><?php echo (int) $count_result; ?> श्रेणी</span>
                <div class="btn-group hc-cat-bulk" style="display:none;">
                    <button type="button" class="btn btn-default btn-sm" id="hc-cat-bulk-menu-on" title="Selected → show in menu"><i class="fa fa-check text-success"></i> Menu ON</button>
                    <button type="button" class="btn btn-default btn-sm" id="hc-cat-bulk-menu-off" title="Selected → hide from menu"><i class="fa fa-times text-muted"></i> Menu OFF</button>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($hasRows) { ?>
            <div class="table-responsive">
                <table class="table table-hover hc-cat-table" id="news-table">
                    <thead>
                        <tr class="active">
                            <?php if ($isNewsCat): ?><th class="hc-cat-check"><input type="checkbox" id="hc-cat-check-all" title="Select all visible"></th><?php endif; ?>
                            <th>S.n</th>
                            <th>Title</th>
                            <?php if ($isNewsCat): ?>
                            <th>English</th>
                            <th>Parent</th>
                            <?php endif; ?>
                            <?php if (in_array($category, $en_menu, true)): ?>
                            <th>News</th>
                            <th>Menu</th>
                            <?php if ($isNewsCat): ?><th>Status</th><?php endif; ?>
                            <?php endif; ?>
                            <?php if ($isNewsCat || $category === 'news'): ?>
                            <th>Order</th>
                            <?php endif; ?>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $sn = 1;
                        $nameById = array();
                        if ($isNewsCat) {
                            foreach ($rows as $rr) {
                                $nameById[(int) $rr['cat01id']] = Functions::fixNepaliMojibake($rr['cat01category']);
                            }
                        }
                        foreach ($flatRows as $row):
                            $cid = (int) $row['cat01id'];
                            $depth = isset($row['_depth']) ? (int) $row['_depth'] : 0;
                            $pid = isset($row['parent_id']) ? (int) $row['parent_id'] : 0;
                            if ($isNewsCat) {
                                $count = isset($newsCounts[$cid]) ? $newsCounts[$cid] : 0;
                            } else {
                                $news = $obj->getAllDataByField(NEWS, $field, $cid);
                                $count = $obj->countRow($news);
                            }
                            $parentName = ($pid && isset($nameById[$pid])) ? $nameById[$pid] : '';
                            $titleNp = Functions::fixNepaliMojibake($row['cat01category']);
                            $eng = isset($row['eng_title']) ? trim((string) $row['eng_title']) : '';
                            $menuOn = isset($row['menu']) && (int) $row['menu'] === 1;
                            $statusOn = !isset($row['status']) || (int) $row['status'] === 1;
                            $searchBlob = mb_strtolower($titleNp . ' ' . $eng . ' ' . $parentName, 'UTF-8');
                            ?>
                            <tr class="hc-cat-row<?php echo $depth > 0 ? ' hc-cat-row--child' : ''; ?>"
                                data-id="<?php echo $cid; ?>"
                                data-parent="<?php echo $pid; ?>"
                                data-depth="<?php echo $depth; ?>"
                                data-menu="<?php echo $menuOn ? '1' : '0'; ?>"
                                data-status="<?php echo $statusOn ? '1' : '0'; ?>"
                                data-news="<?php echo (int) $count; ?>"
                                data-search="<?php echo htmlspecialchars($searchBlob, ENT_QUOTES, 'UTF-8'); ?>">

                                <?php if ($isNewsCat): ?>
                                <td class="hc-cat-check"><input type="checkbox" class="hc-cat-row-check" value="<?php echo $cid; ?>"></td>
                                <?php endif; ?>
                                <td class="hc-cat-sn"><?php echo $sn; ?></td>
                                <td class="hc-cat-title">
                                    <?php if ($depth > 0): ?>
                                    <span class="hc-cat-indent" style="padding-left:<?php echo (18 * $depth); ?>px"><i class="fa fa-level-up fa-rotate-90 text-muted"></i></span>
                                    <?php endif; ?>
                                    <strong><?php echo htmlspecialchars($titleNp, ENT_QUOTES, 'UTF-8'); ?></strong>
                                </td>
                                <?php if ($isNewsCat): ?>
                                <td class="text-muted hc-cat-eng"><?php echo $eng !== '' ? htmlspecialchars($eng, ENT_QUOTES, 'UTF-8') : '—'; ?></td>
                                <td><?php echo $parentName !== '' ? htmlspecialchars($parentName, ENT_QUOTES, 'UTF-8') : '<span class="text-muted">—</span>'; ?></td>
                                <?php endif; ?>

                                <?php if (in_array($category, $en_menu, true)): ?>
                                <td><span class="badge <?php echo $count > 0 ? 'badge-info' : 'badge-default'; ?>"><?php echo (int) $count; ?></span></td>
                                <td class="hc-cat-menu-cell">
                                    <button type="button" class="hc-cat-toggle hc-cat-toggle-menu btn btn-link btn-xs" data-field="menu" data-value="<?php echo $menuOn ? 0 : 1; ?>" title="<?php echo $menuOn ? 'Hide from menu' : 'Show in menu'; ?>">
                                        <i class="fa <?php echo $menuOn ? 'fa-check-circle text-success' : 'fa-times-circle text-muted'; ?>"></i>
                                    </button>
                                </td>
                                <?php if ($isNewsCat): ?>
                                <td>
                                    <button type="button" class="hc-cat-toggle hc-cat-toggle-status btn btn-link btn-xs" data-field="status" data-value="<?php echo $statusOn ? 0 : 1; ?>" title="<?php echo $statusOn ? 'Disable' : 'Enable'; ?>">
                                        <i class="fa <?php echo $statusOn ? 'fa-eye text-success' : 'fa-eye-slash text-muted'; ?>"></i>
                                    </button>
                                </td>
                                <?php endif; ?>
                                <?php endif; ?>

                                <?php if ($isNewsCat || $category === 'news'): ?>
                                <td class="hc-cat-order-cell">
                                    <div class="hc-cat-order-btns">
                                        <button type="button" class="btn btn-default btn-xs hc-cat-move" data-dir="up" title="माथि"><i class="fa fa-arrow-up"></i></button>
                                        <button type="button" class="btn btn-default btn-xs hc-cat-move" data-dir="down" title="तल"><i class="fa fa-arrow-down"></i></button>
                                        <select class="hc-cat-order-select form-control input-sm" title="Order">
                                            <?php
                                            $sibCount = 0;
                                            foreach ($flatRows as $sib) {
                                                if ((int) (isset($sib['parent_id']) ? $sib['parent_id'] : 0) === $pid) $sibCount++;
                                            }
                                            if ($sibCount < 1) $sibCount = $count_result;
                                            $curOrd = isset($row['menu_order']) ? (int) $row['menu_order'] : 1;
                                            for ($i = 1; $i <= $sibCount; $i++):
                                            ?>
                                            <option value="<?php echo $i; ?>"<?php echo ($i === $curOrd) ? ' selected' : ''; ?>><?php echo $i; ?></option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                </td>
                                <?php endif; ?>

                                <td class="hc-cat-actions">
                                    <a href="?fol=form&amp;page=add-category&id=<?php echo $cid; ?>&category=<?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?><?php if (isset($id)) echo '&cat_id=' . (int) $id; ?>" class="btn btn-primary btn-xs"><i class="fa fa-edit"></i> Edit</a>
                                    <?php if ($isNewsCat): ?>
                                    <button type="button" class="btn btn-danger btn-xs hc-cat-delete" data-news="<?php echo (int) $count; ?>" title="Delete"><i class="fa fa-trash"></i></button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php
                            $sn++;
                        endforeach;
                        ?>
                    </tbody>
                </table>
            </div>

            <div class="row hc-cat-footer">
                <div class="col-md-8">
                    <p class="hc-cat-totals">
                        <strong>Total:</strong> <?php echo (int) $count_result; ?> categories
                        <?php if ($isNewsCat): ?>
                        · <strong>Linked news:</strong> <?php echo (int) $totalNewsLinked; ?>
                        <?php endif; ?>
                    </p>
                </div>
            </div>
        <?php } else { ?>
            <strong>No Contents Found!</strong>
        <?php } ?>

    </section>
</article>

<?php if ($isNewsCat): ?>
<!-- Delete / reassign modal -->
<div class="modal fade" id="hc-cat-delete-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">श्रेणी मेटाउने?</h4>
            </div>
            <div class="modal-body">
                <p id="hc-cat-delete-msg">के तपाईं यो श्रेणी मेटाउन चाहनुहुन्छ?</p>
                <div id="hc-cat-reassign-wrap" style="display:none;">
                    <label for="hc-cat-reassign">समाचार सारिने श्रेणी</label>
                    <select id="hc-cat-reassign" class="form-control">
                        <option value="">— छान्नुहोस् —</option>
                        <?php foreach ($reassignOptions as $opt): ?>
                        <option value="<?php echo (int) $opt['id']; ?>"><?php echo htmlspecialchars($opt['title'], ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <p class="text-danger small" id="hc-cat-delete-error" style="display:none;"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="hc-cat-delete-confirm">Delete</button>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
(function ($) {
    var ajaxUrl = 'ajax/category-manage.php';
    var deleteId = 0;

    function toast(msg, ok) {
        var $t = $('#hc-cat-toast');
        if (!$t.length) {
            $t = $('<div id="hc-cat-toast"></div>').appendTo('body');
        }
        $t.removeClass('ok err').addClass(ok ? 'ok' : 'err').text(msg).fadeIn(120);
        setTimeout(function () { $t.fadeOut(200); }, 2200);
    }

    function post(data, cb) {
        $.ajax({
            url: ajaxUrl,
            type: 'post',
            data: data,
            dataType: 'json'
        }).done(function (res) {
            cb(res || { ok: false, error: 'Empty response' });
        }).fail(function () {
            cb({ ok: false, error: 'Request failed' });
        });
    }

    function applyFilters() {
        var q = ($.trim($('#hc-cat-search').val() || '')).toLowerCase();
        var f = $('#hc-cat-filter').val() || 'all';
        var shown = 0;
        $('#news-table tbody tr.hc-cat-row').each(function () {
            var $r = $(this);
            var show = true;
            var menu = $r.attr('data-menu');
            var news = parseInt($r.attr('data-news'), 10) || 0;
            var depth = parseInt($r.attr('data-depth'), 10) || 0;
            var blob = $r.attr('data-search') || '';
            if (q && blob.indexOf(q) === -1) show = false;
            if (f === 'menu' && menu !== '1') show = false;
            if (f === 'hidden' && menu !== '0') show = false;
            if (f === 'empty' && news > 0) show = false;
            if (f === 'top' && depth > 0) show = false;
            if (f === 'sub' && depth < 1) show = false;
            $r.toggle(show);
            if (show) shown++;
        });
        $('#hc-cat-visible-count').text(shown + ' श्रेणी');
        // renumber visible SN
        var sn = 1;
        $('#news-table tbody tr.hc-cat-row:visible').each(function () {
            $(this).find('.hc-cat-sn').text(sn++);
        });
    }

    function updateBulkBar() {
        var n = $('.hc-cat-row-check:checked').length;
        $('.hc-cat-bulk').toggle(n > 0);
    }

    $('#hc-cat-search').on('input', applyFilters);
    $('#hc-cat-filter').on('change', applyFilters);

    $('#hc-cat-check-all').on('change', function () {
        var on = this.checked;
        $('#news-table tbody tr.hc-cat-row:visible .hc-cat-row-check').prop('checked', on);
        updateBulkBar();
    });
    $(document).on('change', '.hc-cat-row-check', updateBulkBar);

    function bulkMenu(val) {
        var ids = [];
        $('.hc-cat-row-check:checked').each(function () { ids.push($(this).val()); });
        if (!ids.length) return;
        post({ action: 'bulk_menu', ids: ids, value: val }, function (res) {
            if (!res.ok) { toast(res.error || 'Failed', false); return; }
            toast(val ? 'Menu ON' : 'Menu OFF', true);
            setTimeout(function () { location.reload(); }, 400);
        });
    }
    $('#hc-cat-bulk-menu-on').on('click', function () { bulkMenu(1); });
    $('#hc-cat-bulk-menu-off').on('click', function () { bulkMenu(0); });

    $(document).on('click', '.hc-cat-toggle', function (e) {
        e.preventDefault();
        var $btn = $(this);
        var $row = $btn.closest('tr');
        var id = $row.data('id');
        var field = $btn.data('field');
        var value = parseInt($btn.data('value'), 10);
        var action = field === 'status' ? 'toggle_status' : 'toggle_menu';
        post({ action: action, id: id, value: value }, function (res) {
            if (!res.ok) { toast(res.error || 'Failed', false); return; }
            if (field === 'menu') {
                $row.attr('data-menu', value ? '1' : '0');
                $btn.data('value', value ? 0 : 1);
                $btn.attr('title', value ? 'Hide from menu' : 'Show in menu');
                $btn.find('i').attr('class', value ? 'fa fa-check-circle text-success' : 'fa fa-times-circle text-muted');
            } else {
                $row.attr('data-status', value ? '1' : '0');
                $btn.data('value', value ? 0 : 1);
                $btn.find('i').attr('class', value ? 'fa fa-eye text-success' : 'fa fa-eye-slash text-muted');
            }
            toast('Updated', true);
            applyFilters();
        });
    });

    $(document).on('click', '.hc-cat-move', function (e) {
        e.preventDefault();
        var $row = $(this).closest('tr');
        var id = $row.data('id');
        var dir = $(this).data('dir');
        post({ action: 'move', id: id, dir: dir }, function (res) {
            if (!res.ok) { toast(res.error || 'Cannot move', false); return; }
            location.reload();
        });
    });

    $(document).on('change', '.hc-cat-order-select', function () {
        var $row = $(this).closest('tr');
        var id = $row.data('id');
        var order = $(this).val();
        post({ action: 'set_order', id: id, order: order }, function (res) {
            if (!res.ok) { toast(res.error || 'Failed', false); return; }
            location.reload();
        });
    });

    $(document).on('click', '.hc-cat-delete', function (e) {
        e.preventDefault();
        var $row = $(this).closest('tr');
        deleteId = $row.data('id');
        var news = parseInt($(this).data('news'), 10) || 0;
        var title = $.trim($row.find('.hc-cat-title strong').text());
        $('#hc-cat-delete-error').hide().text('');
        $('#hc-cat-reassign option').prop('disabled', false).show();
        $('#hc-cat-reassign option[value="' + deleteId + '"]').prop('disabled', true).hide();
        $('#hc-cat-reassign').val('');
        if (news > 0) {
            $('#hc-cat-delete-msg').text('“' + title + '” मा ' + news + ' समाचार छन्। मेटाउनु अघि समाचार अर्को श्रेणीमा सार्नुहोस्।');
            $('#hc-cat-reassign-wrap').show();
        } else {
            $('#hc-cat-delete-msg').text('“' + title + '” मेटाउने हो? यो कार्य उल्ट्याउन सकिँदैन।');
            $('#hc-cat-reassign-wrap').hide();
        }
        $('#hc-cat-delete-modal').modal('show');
    });

    $('#hc-cat-delete-confirm').on('click', function () {
        var data = { action: 'delete', id: deleteId };
        if ($('#hc-cat-reassign-wrap').is(':visible')) {
            var re = parseInt($('#hc-cat-reassign').val(), 10) || 0;
            if (!re) {
                $('#hc-cat-delete-error').text('कृपया समाचार सारिने श्रेणी छान्नुहोस्।').show();
                return;
            }
            data.reassign_to = re;
        }
        post(data, function (res) {
            if (!res.ok) {
                if (res.needs_reassign) {
                    $('#hc-cat-reassign-wrap').show();
                }
                $('#hc-cat-delete-error').text(res.error || 'Delete failed').show();
                return;
            }
            $('#hc-cat-delete-modal').modal('hide');
            toast('Deleted', true);
            setTimeout(function () { location.reload(); }, 350);
        });
    });
})(jQuery);
</script>
<?php else: ?>
<script type="text/javascript">
    function change_status(id, value, field, table, tbl_type) {
        if (confirm("Are you sure to perform this action ?")) {
            $.ajax({
                url: "actpages/change_status.php",
                type: "post",
                data: {'id': id, 'value': value, 'field': field, 'table': table, 'tbl_type': tbl_type},
                dataType: "json",
                success: function (response) {
                    if (response.status == 1) location.reload();
                }
            });
        }
    }
    function changeAppOrder(id, value, field, table, type) {
        if (confirm('Sure to perfom the action')) {
            $.ajax({
                url: 'ajax/change_adorder.php',
                type: 'post',
                data: {"id": id, "field": field, "table": table, 'tbl_type': type, "value": value},
                dataType: 'json',
                success: function (response) {
                    if (response.status == 1) location.reload();
                }
            });
        }
    }
</script>
<?php endif; ?>
