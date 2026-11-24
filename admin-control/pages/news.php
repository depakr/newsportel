<?php
if ($previlage == 'All'){
$page = 'news';
}else{
$page = 'user-news';
}

         if ($previlage == 'All' || in_array(1, $arr_prev)){

$resType = $obj->select(NEWS_CAT, "*");
$resUser = $obj->select("u01user", "*","uin not in (1,2)");
$res_user = $obj->getAllUser();

// normalize filter params (ignore non-numeric e.g. "All Category" from dropdown)
$nidRaw = $obj->getREQUEST('nid', '');
$nid = (is_numeric($nidRaw) && (int) $nidRaw > 0) ? (int) $nidRaw : 0;
$uidRaw = $obj->getREQUEST('uid', '');
$uid = (is_numeric($uidRaw) && (int) $uidRaw > 0) ? (int) $uidRaw : 0;

if ($nid > 0) {
    $rowType = $obj->getDataByField(NEWS_CAT, 'cat01id', $nid);
    if (is_array($rowType) && isset($rowType['cat01category'])) {
        $cat = 'category';
        $type = $nid;
        $title = $rowType['cat01category'] . ' समाचार';
    } else {
        $title = 'News';
        $type = 0;
        $cat = 'latest';
    }
} elseif ($uid > 0) {
    $cat = 'author';
    $type = $uid;
    $rowType = $obj->getDataByField("u01user", 'uin', $uid);
    $title = (is_array($rowType) && isset($rowType['u01fullname'])) ? $rowType['u01fullname'] : 'News';
} else {
    $title = 'All News';
    $type = 0;
    $cat = 'all';
}

if (isset($_GET['nid'])) {
    $type_link = '&type=' . $type;
}
$highlight_added_id = isset($_GET['added']) ? (int) $_GET['added'] : 0;
?>

<article class="module">
    <header>
        <h2><?php echo $title; if (isset($_GET['nid'])): ?>  <a href="?page=category&cat=sub_cat_news&id=<?php echo $type; ?>" title=""><i class="fa fa-plus"></i> Add Sub Cat</a> <?php endif; ?> </h2>
        <a href="?fol=form&amp;page=add-news<?php if (isset($type_link)) echo $type_link; ?>" title=""><i class="fa fa-plus"></i> Add News</a>
    </header>
    <section>
        <div class="action-wrap md-no-margin-form-group margin-bottom">
            <div class="row">

                <div class="col-md-2">
                    <div class="form-group">
                        <select class="form-control"  onchange="if (this.value === '') { window.location = '?page=news'; } else { window.location = '?page=news&nid=' + this.value; }">
                            <option value=""<?php echo ($nid === 0) ? ' selected' : ''; ?>>All Category</option>
                            <?php
                            while ($row_type = $resType->fetch()):
                                $news = $obj->getAllDataByField(NEWS,"n01type",$row_type['cat01id']);
                                $count = $obj->countRow($news);
                                echo '<option value="' . $row_type['cat01id'] . '" '.(($row_type['cat01id']==$nid)?'selected':'').'>' . $row_type['cat01category'] . ' ('.$count.')</option>';
                            endwhile;
                            ?>
                        </select>
                    </div>
                </div>
    
                <div class="col-md-2">
                    <div class="form-group">                        
                        <select class="form-control" onchange="getReport(this.value)">
                            <option>--News Report--</option>
                            <option value="0">Today</option>
                            <option value="1">Yesterday</option>
                            <option value="7">Last Week</option>
                            <option value="30">Last Month</option>
                        </select>                      
                    </div>
                </div>

                <?php if ($previlage == 'All'): ?>
                <div class="col-md-4">
                    <div class="form-group">
                        <select class="form-control"  onchange="if (this.value === '') { window.location = '?page=news'; } else { window.location = '?page=news&uid=' + this.value; }">
                            <option value=""<?php echo ($uid === 0) ? ' selected' : ''; ?>>--Filter By Users--</option>
                            <?php
                            while ($row_user = $resUser->fetch()):
                                $news = $obj->getAllDataByField(NEWS,"user_id",$row_user['uin']);
                                $count = $obj->countRow($news);
                                echo '<option value="' . $row_user['uin'] . '" '.(($row_user['uin']==$uid)?'selected':'').'>' . $row_user['u01fullname'] . ' ('.$count.')</option>';
                            endwhile;
                            ?>
                        </select>
                    </div>
                </div>
                <?php endif; ?>

                <div class="col-md-4">
                    <div class="form-group">
                        <input type="text" id="search-news" placeholder="Search"  class="form-control">                        
                    </div>
                </div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover" id="news-table">
                <thead>
                    <tr class="active">
                        <?php if (isset($_GET['nid']) && (int) $_GET['nid'] == 22) echo '<td>Sort</td>'; ?>
                        <th>Sn.</th>
                        <th width="30%">Title</th>
                        <th>Category</th>
                        <th>Posted By</th>
                        <th>Last updated <small class="text-muted">(publish below)</small></th>                
                         <?php
                         
                         echo '<td>Featured</td>'; 
                         ?>
                         <th>Views</th>
                         <th title="जम्मा प्रतिक्रिया">प्रतिक्रिया</th>
                         <th>Action</th>
                    </tr>
                </thead>
                <tbody class="news-list" id="sortable">

                </tbody>
            </table>
        </div>
        <div class="row">
            <div class="col-md-6 total-news-count">
                <p id="total_count"></p>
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
    $('document').ready(function () {
        $(".pagination a").trigger('click'); // When page is loaded we trigger a click

    });

    $('.pagination').on('click', 'a', function (e) {
        var type = <?php echo $type; ?>;
        var page = this.id;
        var perPage = '100';
        var pagination = '';
        var data = {'perPage': perPage, 'page': page};
        <?php if ($cat === 'category' && $type > 0): ?>
        data.category = <?php echo (int) $type; ?>;
        <?php elseif ($cat === 'author' && $type > 0): ?>
        data.author = <?php echo (int) $type; ?>;
        <?php else: ?>
        data.all = 1;
        <?php endif; ?>
        $.ajax({
            url: '<?php echo ADMIN_URL ?>ajax/pagination-<?php echo $page; ?>.php',
            type: 'POST',
            data: data,
            dataType: 'json',
            success: function (response) {
                // alert(response.newsList);
                $('.news-list').html(response.newsList);
                $('#total_count').html('<strong>Total News:' + response.count + ' </strong>');
                $('html, body').animate({scrollTop: 0}, "slow");
                if (page == 1)
                    pagination += '<li class="disabled"><a href="#" aria-label="First"><span aria-hidden="true">First</span></a></li><li class="disabled"><a href="#" aria-label="Previous"><span aria-hidden="true">Previous</span></a></li>';
                else
                    pagination += '<li class=""><a href="#" id="1" aria-label="First"><span aria-hidden="true">First</span></a></li><li class=""><a href="#" id="' + (page - 1) + '" aria-label="Previous"><span aria-hidden="true">Previous</span></a></li>';

                for (var i = parseInt(page) - 3; i <= parseInt(page) + 3; i++) {
                    //	alert(i);
                    if (i >= 1 && i <= response.numPage) {

                        if (i == page)
                            pagination += '<li class="active"><a href="#" id="' + i + '">' + i + '</a></li>';
                        else
                            pagination += '<li><a href="#" id="' + i + '">' + i + '</a></li>';

                    } //end of if		  	
                } // end for loop

                if (page == response.numPage)
                    pagination += '<li class="disabled"><a href="#"  aria-label="Next"><span aria-hidden="true">Next</span></a></li><li class="disabled"><a href="#" aria-label="Last"><span aria-hidden="true">Last</span></a></li>';
                else
                    pagination += '<li><a href="#" id="' + (parseInt(page) + 1) + '" aria-label="Next"><span aria-hidden="true">Next</span></a></li><li><a href="#" id="' + response.numPage + '" aria-label="Last"><span aria-hidden="true">Last</span></a></li>';

                $('.pagination').html(pagination); // We update the pagination DIV

                var highlightAddedId = <?php echo (int) $highlight_added_id; ?>;
                if (highlightAddedId) {
                    var $addedRow = $('#' + highlightAddedId);
                    if ($addedRow.length) {
                        $addedRow.addClass('news-row-added');
                        $('html, body').animate({scrollTop: $addedRow.offset().top - 100}, 'slow');
                    }
                }

            }, // end of success

            error: function () { }

        });

        return false;

    });

    function change_status(id, value, field, table, tbl_type, el) {
        var instantToggle = { featured: 1, highlight: 1, headline: 1, n01draft: 1, scheduled: 1 };
        if (!instantToggle[field] && !confirm("Are you sure to perform this action ?")) {
            return false;
        }
        var $link = el ? $(el).closest('a') : $();
        $.ajax({
            url: "actpages/change_status.php",
            type: "post",
            data: { id: id, value: value, field: field, table: table, tbl_type: tbl_type },
            dataType: "json",
            success: function (response) {
                if (response.status != 1) {
                    alert('Could not update. Please try again.');
                    return;
                }
                if (instantToggle[field] && $link.length) {
                    var on = parseInt(value, 10) === 1;
                    var nextVal = on ? 0 : 1;
                    var titleOn = (field === 'featured') ? 'Featured' : 'Yes';
                    var titleOff = (field === 'featured') ? 'Not featured' : 'No';
                    $link.attr('title', on ? titleOn : titleOff);
                    $link.attr('onclick', "change_status(" + id + "," + nextVal + ",'" + field + "','" + table + "','" + tbl_type + "', this); return false;");
                    $link.find('i').attr('class', on ? 'fa fa-check-circle text-success' : 'fa fa-times-circle text-muted');
                }
                if (field === 'featured' && response.demoted && response.demoted.length) {
                    $.each(response.demoted, function (_, demotedId) {
                        demotedId = parseInt(demotedId, 10);
                        if (!demotedId) {
                            return;
                        }
                        $('a[onclick*="change_status(' + demotedId + ',"]').filter(function () {
                            return String($(this).attr('onclick') || '').indexOf("'featured'") !== -1;
                        }).each(function () {
                            var $demoted = $(this);
                            $demoted.attr('title', 'Not featured');
                            $demoted.attr('onclick', "change_status(" + demotedId + ",1,'featured','n01news','normal', this); return false;");
                            $demoted.find('i').attr('class', 'fa fa-times-circle text-muted');
                        });
                    });
                }
            },
            error: function () {
                alert('Could not update. Please try again.');
            }
        });
        return false;
    }

    function getReport(value) {
        $.ajax({
            url: "ajax/get-news-report.php",
            type: "post",
            data: {'date': value},
            dataType: "json",
            success: function (response) {
                $('.news-list').html(response.result);
//alert(response.count);
                 $('#total_count').html('<strong>Total News:' + response.count + ' </strong>');
            }
        });

    }

    $(function () {
        $('#search-news').keyup(function () {
            var value = $.trim(this.value);
            if (value === '') {
                $('.pagination li.active a').trigger('click');
                return;
            }
            $.ajax({
                url: "ajax/pagination-<?php echo $page; ?>.php",
                type: "post",
                data: {'perPage': '100', 'page': '1', 'search': value},
                dataType: "json",
                success: function (response) {
                    $('.news-list').html(response.newsList);
                    $('#total_count').html('<strong>Total News:' + response.count + ' </strong>');
                }

            });
        });
    });


</script>
<script type="text/javascript" src="<?php echo ADMIN_URL ?>assets/js/ajax/jquery-ui-1.10.4.custom.min.js"></script>
<script type="text/javascript" src="<?php echo ADMIN_URL ?>assets/js/ajax/script.js"></script>
<?php
}else{
echo 'here';
//header('location:index.php?page=home');
//$obj->redirect('index.php?page=home');
} ?>