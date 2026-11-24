<?php
$page = 'user';
$obj->ensureAuthorizationUserManagement();
if ($previlage != 'All' && !(isset($arr_prev) && in_array(4, $arr_prev))) {
    header('location:index.php?page=404');
    $obj->redirect('index.php?page=404');
}

$res_user_cat = $obj->select("p02prof_cat", "*", null, array("cat01id" => "asc"));
$cat_id_param = $obj->getREQUEST('cat_id') ? (int) $obj->getREQUEST('cat_id') : ($obj->getREQUEST('icat_id') ? (int) $obj->getREQUEST('icat_id') : 0);
if ($cat_id_param > 0) {
    $cat = 'category';
    $type = $cat_id_param;
    $rowType = $obj->getDataByField("p02prof_cat", 'cat01id', $type);
    $title = isset($rowType['cat01category']) ? $rowType['cat01category'] : 'Users';
    $add_url = '?fol=form&amp;page=add-user&type=' . $type;
} else {
    $title = 'All Users';
    $type = 0;
    $cat = 'all';
    $add_url = '?fol=form&amp;page=add-user';
}
?>
<article class="module">
    <header>
        <h2><?php echo $title; ?></h2>
        <a href="<?php echo $add_url ?>&action=add" title=""><i class="fa fa-plus"></i> Add User</a>
    </header>
    <section>
        <div class="action-wrap md-no-margin-form-group margin-bottom">
            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        <label>Filter by role (Our team)</label>
                        <select class="form-control" id="user-role-filter" onchange="window.location = '?page=user&cat_id=' + this.value">
                            <option value="0">All Users</option>
                            <?php
                            while ($row_user_cat = $res_user_cat->fetch()):
                                echo '<option value="' . (int) $row_user_cat['cat01id'] . '" '.(($row_user_cat['cat01id']==$type)?'selected':'').'>' . htmlspecialchars($row_user_cat['cat01category'], ENT_QUOTES, 'UTF-8') . '</option>';
                            endwhile;
                            ?>
                        </select>
                    </div>
                </div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover" id="news-table">
                <thead>
                    <tr class="active">
                        <th><input type="checkbox" id="check-all" value="check-all"></th>
                        <th>Full Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Post Count</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="result-list">


                </tbody>
            </table>
        </div>
        <div class="row">
            <div class="col-md-6 total-news-count">
                <p>Total User: <strong id="total-data"> </strong> </p>
            </div>
            <div class="col-md-6">
                <nav aria-label="Page navigation">
                    <ul class="pagination">                        
                        <li class="active"><a href="#" id="1">1</a></li>                        
                    </ul>
                </nav>
            </div>
        </div>
    </section>
</article>
<script>
$(function() {
    var url = '<?php echo ADMIN_URL; ?>ajax/pagination-user.php';
    var type = <?php echo (int) $type; ?>;
    var catKey = '<?php echo $cat === "category" ? "category" : "all"; ?>';
    function loadUserList(pageNum) {
        var page = String(pageNum || 1);
        $.ajax({
            url: url,
            type: 'POST',
            data: { perPage: 20, page: page, [catKey]: type },
            dataType: 'json',
            success: function(r) {
                $('#result-list').html(r.result || '<tr><td colspan="7">No Result Found</td></tr>');
                $('#total-data').text(r.total_data !== undefined ? r.total_data : '0');
                var np = r.numPage || 1;
                var pag = '';
                if (page == 1) pag += '<li class="disabled"><a href="#"><span>First</span></a></li><li class="disabled"><a href="#"><span>Previous</span></a></li>';
                else pag += '<li><a href="#" id="1">First</a></li><li><a href="#" id="' + (parseInt(page)-1) + '">Previous</a></li>';
                for (var i = Math.max(1, parseInt(page)-2); i <= Math.min(np, parseInt(page)+2); i++) {
                    pag += '<li class="' + (i == page ? 'active' : '') + '"><a href="#" id="' + i + '">' + i + '</a></li>';
                }
                if (page == np) pag += '<li class="disabled"><a href="#"><span>Next</span></a></li><li class="disabled"><a href="#"><span>Last</span></a></li>';
                else pag += '<li><a href="#" id="' + (parseInt(page)+1) + '">Next</a></li><li><a href="#" id="' + np + '">Last</a></li>';
                $('.pagination').html(pag);
            },
            error: function() {
                $('#result-list').html('<tr><td colspan="7">Unable to load users. Check console.</td></tr>');
                $('#total-data').text('—');
            }
        });
    }
    $('.pagination').on('click', 'a', function(e) {
        e.preventDefault();
        if ($(this).parent().hasClass('disabled')) return false;
        var id = $(this).attr('id');
        if (id) loadUserList(id);
        return false;
    });
    loadUserList(1);
});
</script>