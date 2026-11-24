<?php
if ($previlage == 'All' || in_array(1, $arr_prev)) {
    
} else {
    $obj->redirect('?page=404');
}
if (isset($_GET['id'])) {
    $action = "edit";
    $id = (int) $_GET['id'];
    $obj->ensureNewsSeoColumns();
    $obj->ensureGeminiSummaryColumn();
    $row = $obj->getDataByField(NEWS, 'uin', $id);
    if (!$row) {
        Page_finder::set_message('News article not found.', 'danger');
        $obj->redirect('?page=news');
    }
    $res_news_type = $obj->select("tbl_sub_cat_news", "*", array("type" => $row['n01type']));
    $time = date('H:i:s', strtotime($row['mytime']));
    $cat_size = $obj->getDataByField(NEWS_CAT, 'cat01id', $row['n01type']);
} else {
    $action = "add";
}
// Author (Our team): same list as Admin → Author (Our team) page (u01user where our_team=1)
$team_members = array();
try {
    $sql = "SELECT * FROM u01user WHERE (our_team = 1 OR our_team = '1') ORDER BY u01fullname ASC";
    $stmt = $obj->db->query($sql);
    if ($stmt) $team_members = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}
$res_trend = $obj->getAllData("tbl_trends");
$predefined_tags = $obj->getNewsTags();


if (isset($_GET['type'])) {
    $type = '&type=' . (int) $_GET['type'];
}
?>

<form method="post" action="?fol=actpages&amp;page=act_adednews<?php if (isset($type)) echo $type; ?>" enctype="multipart/form-data" id="form-data">
    <div class="row">
        <div class="col-sm-8 col-md-8  col-lg-9">
            <article class="module">
                <header>
                    <h2>Add News</h2>
                </header>
                <section>
                    <div class="form-group">
                        <label for="newsTitle">Title (Short title will be best)</label>
                        <input type="text" name="title" class="form-control" id="newsTitle" value="<?php if (isset($row)) echo stripslashes($row['n01title']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="newsSubTitle">Sub Title</label>
                        <input type="text" name="sub_title" class="form-control" value="<?php if (isset($row)) echo stripslashes($row['sub_title']); ?>" id="newsSubTitle">
                    </div>

                  <div class="form-group" id="ribbon-news">
                        <label for="ribbon-news">Ribbon Title</label>
                        <input type="text" class="form-control"  name="ribbon_news" value="<?php if (isset($row)) echo stripslashes($row['ribbon_news']); ?>" />   
                    </div>


                    <div class="form-group">
                        <label for="newsKeywords">Keywords / Tags</label>
                        <input type="text" name="keyword" value="<?php if (isset($row)) echo stripslashes($row['keyword']); ?>" class="form-control tokenfield" id="newsKeywords" placeholder="Type & Hit Enter" autocomplete="off" />
                        <small class="text-muted">Used for article tags and for the meta keywords tag (Google SEO). One field only.</small>
                        <p style="margin-top:6px;">
                            <button type="button" class="btn btn-default btn-sm" id="suggest-tags"><i class="fa fa-tags"></i> Suggest tags from content</button>
                        </p>
                        <?php if (!empty($predefined_tags)): ?>
                        <p class="small text-muted" style="margin-top:8px;">Quick add from Tags:</p>
                        <div class="news-quick-tags margin-bottom">
                            <?php foreach ($predefined_tags as $pt): ?>
                            <button type="button" class="btn btn-default btn-xs news-quick-tag-btn" data-tag="<?php echo htmlspecialchars($pt['name'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($pt['name'], ENT_QUOTES, 'UTF-8'); ?></button>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group well" style="background:#f9f9f9; padding:12px;">
                        <h4 style="margin-top:0;">SEO (Google) — 100% aligned</h4>
                        <p class="text-muted small">Google uses <strong>title</strong> + <strong>meta description</strong> for search snippets. Meta keywords are taken from the Keywords field above.</p>
                        <div class="form-group">
                            <label for="meta_description">Meta Description <small>(~155 chars, used by Google)</small></label>
                            <textarea name="meta_description" class="form-control" id="meta_description" rows="3" maxlength="500" placeholder="Leave empty to auto-generate from title & content"><?php if (isset($row)) echo htmlspecialchars(isset($row['meta_description']) ? $row['meta_description'] : '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                            <small class="text-muted" id="meta_desc_count">0 / 155</small>
                        </div>
                        <button type="button" class="btn btn-default" id="suggest-seo">Suggest SEO</button>
                    </div>

                    <!--<div class="form-group" id="live">
                       <label for="live">Live Code(For Live Video)</label>
                       <input type="text" name="live" value="<?php if (isset($row)) echo stripslashes($row['live_code']); ?>" class="form-control" id="live" />
                   </div>-->


                    <div class="form-group" id="shortdesc_div" <?php if ($action == 'add') echo 'style="display: none;"'; ?>>
                        <label for="content-editor">Short Content</label>
                        <div class="halchal-editor-media-bar btn-group btn-group-sm" role="group" style="margin-bottom:8px;">
                            <button type="button" class="btn btn-default halchal-btn-add-image" data-editor="content-editor"><i class="fa fa-picture-o"></i> Add image</button>
                            <button type="button" class="btn btn-default halchal-btn-add-video" data-editor="content-editor"><i class="fa fa-youtube-play"></i> Add video</button>
                            <button type="button" class="btn btn-default halchal-btn-add-pdf" data-editor="content-editor"><i class="fa fa-file-pdf-o"></i> Add PDF</button>
                        </div>
                        <textarea class="form-control" name="shortdesc" id="content-editor"><?php if (isset($row)) echo stripslashes($row['shortdesc']); ?></textarea>
                    </div>    

                    <div class="form-group">
                        <label for="scontent-editor">Content</label>
                        <div class="halchal-editor-media-bar btn-group btn-group-sm" role="group" style="margin-bottom:8px;">
                            <button type="button" class="btn btn-default halchal-btn-add-image" data-editor="scontent-editor"><i class="fa fa-picture-o"></i> Add image</button>
                            <button type="button" class="btn btn-default halchal-btn-add-video" data-editor="scontent-editor"><i class="fa fa-youtube-play"></i> Add video</button>
                            <button type="button" class="btn btn-default halchal-btn-add-pdf" data-editor="scontent-editor"><i class="fa fa-file-pdf-o"></i> Add PDF</button>
                            <button type="button" class="btn btn-default halchal-btn-add-related" data-editor="scontent-editor"><i class="fa fa-link"></i> यो पनि पढ्नुहोस्</button>
                        </div>
                        <textarea class="form-control" name="desc" id="scontent-editor"><?php if (isset($row)) echo stripslashes($row['n01desc']); ?></textarea>
                    </div>
                </section>
            </article>
        </div>
        <div class="col-sm-4 col-md-4 col-lg-3">
            <article class="module">
                <header>
                    <h2>News Category</h2>
                </header>
                <section>
                    <div class="bs-multiselect">
                        <ul>
                            <!--<li>
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox" name="category[]" onclick="showHiddenThings(19)" value="19" <?php if (isset($row) && $row['n01type'] == 19) echo 'checked'; ?>> विशेष
                                    </label>
                                </div>
                            </li>-->
                            <?php
                            $res_cat_list = $obj->db->query(
                                'SELECT cat01id, cat01category, parent_id FROM ' . NEWS_CAT
                                . ' WHERE cat01id != 30 ORDER BY parent_id ASC, menu_order ASC, cat01id ASC'
                            );
                            if ($res_cat_list) {
                                while ($row_type = $res_cat_list->fetch(PDO::FETCH_ASSOC)) {
                                    $cat_label = htmlspecialchars(Functions::fixNepaliMojibake($row_type['cat01category']), ENT_QUOTES, 'UTF-8');
                                    $cat_indent = ((int) $row_type['parent_id'] > 0) ? ' style="padding-left:18px;"' : '';
                                    ?>
                                    <li<?php echo $cat_indent; ?>>
                                        <div class="checkbox">
                                            <label>
                                                <input type="checkbox" name="category[]" onclick="showHiddenThings(<?php echo (int) $row_type['cat01id']; ?>)" value="<?php echo (int) $row_type['cat01id']; ?>" <?php if (isset($row) && (int) $row['n01type'] === (int) $row_type['cat01id']) echo 'checked'; ?>> <?php echo $cat_label; ?>
                                            </label>
                                        </div>
                                    </li>
                                    <?php
                                }
                            }
                            ?>

                        </ul>
                    </div>
                </section>
            </article>

            <article class="module margin-top sub_cat" style="display:none;">
                <header><h2>Sub Category</h2></header>
                <section>                    
                    <div class="form-group" id="sub_cat">
                        <?php if ($action == 'edit' && isset($res_news_type) && $res_news_type && $res_news_type->rowCount() > 0): ?>
                            <label for="Subnews">News Sub Category</label>
                            <select name="sub_cat" id="Subnews" class="form-control">
                                <option selected disabled>--Select--</option>
                                <?php while ($row_type = $res_news_type->fetch()) { ?>                
                                    <option value ="<?php echo $row_type['cat01id']; ?>" <?php if ($row['sub_cat'] == $row_type['cat01id']) echo 'selected'; ?>> <?php echo $row_type['cat01category']; ?></option>                
                                <?php } ?> 
                            </select>
                        <?php endif; ?>
                    </div>
                </section>
            </article>

            <article class="module margin-top">
                <header><h2>Author (Our team)</h2></header>
                <section>
                    <p class="help-block">Select who is shown as the author of this news. Uses the same list as <strong>Author (Our team)</strong> (users with Is our team = Yes). If you choose "Show as admin", the logged-in user who posts will be shown.</p>
                    <a href="#" class="thumbnail" id="thumbnail-author" style="display: none;"><img id="author-det" src="" alt=""></a>
                    <div class="form-group">
                        <label for="author">Select author to show on news</label>
                        <select name="author" onchange="getAuthor()" id="author" class="form-control">
                            <option value="0" <?php if (isset($row) && (int)$row['author'] === 0) echo 'selected'; ?>><?php echo isset($row) ? '— Show as admin —' : '— Show as admin / No author —'; ?></option>
                            <?php
                            foreach ($team_members as $tm):
                                $role_id = isset($tm['role']) ? (int)$tm['role'] : 0;
                                $role_name = '';
                                if ($role_id > 0) {
                                    $roleRow = $obj->getDataByField('p02prof_cat', 'cat01id', $role_id);
                                    $role_name = ($roleRow && isset($roleRow['cat01category'])) ? ' (' . Functions::fixNepaliMojibake($roleRow['cat01category']) . ')' : '';
                                }
                                $label = Functions::fixNepaliMojibake(isset($tm['u01fullname']) ? $tm['u01fullname'] : '') . $role_name;
                                $uin = (int)(isset($tm['uin']) ? $tm['uin'] : 0);
                                if ($uin === 0) continue;
                            ?>
                                <option value="<?php echo $uin; ?>" <?php if (isset($row) && (int)$row['author'] === $uin) echo 'selected'; ?>><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </section>
            </article>

            <article class="module margin-top">
                <header>
                    <h2>Image</h2>
                </header>
                <section>
                    <input id="img-input" type="hidden" name="image" value="">
                    
                    <?php 
                    $thumb_fallback = '';
                    if (isset($row) && $row['n01image'] != '') {
                        $thumb_fallback = $obj->getNewsImagePublicUrl($row['n01image'], 'thumb350');
                        if (!empty($cat_size['img_width'])) {
                            $firstW = (int) preg_replace('/[^0-9].*$/', '', (string) $cat_size['img_width']);
                            if ($firstW > 0) {
                                $catRoot = APP_ROOT . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'news' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'thumb' . $firstW . DIRECTORY_SEPARATOR . $row['n01image'];
                                if (is_file($catRoot)) {
                                    $thumb_fallback = NEWS_IMAGE . 'thumb' . $firstW . '/' . $row['n01image'];
                                }
                            }
                        }
                    }
                    ?>
                    <div class="bs-upload-image" id="thumbnail" data-toggle="modal" data-target=".bs-modal-lg" data-image-fallback="<?php echo htmlspecialchars($thumb_fallback, ENT_QUOTES, 'UTF-8'); ?>">
                        <?php 
                        if (isset($row) && !empty(trim($row['yt_code']))) { 
                            $vid = htmlspecialchars(trim($row['yt_code']), ENT_QUOTES, 'UTF-8');
                            ?> 
                            <img src="https://img.youtube.com/vi/<?php echo $vid; ?>/hqdefault.jpg" alt="Video thumbnail" class="video-thumb">
                        <?php } elseif ($thumb_fallback !== '') {
                            $full_img = NEWS_IMAGE . $row['n01image'];
                            ?> 
                            <img src="<?php echo htmlspecialchars($thumb_fallback, ENT_QUOTES, 'UTF-8'); ?>" alt=""
                                 onerror="this.onerror=null;this.src='<?php echo htmlspecialchars($full_img, ENT_QUOTES, 'UTF-8'); ?>';"> 
                        <?php } ?>
                    </div>
                    <div class="modal fade bs-modal-lg hc-media-modal" tabindex="-1" role="dialog" aria-labelledby="mediaModal">
                        <div class="modal-dialog modal-lg" role="document">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                                    <h4 class="modal-title" id="mediaModal"><i class="fa fa-picture-o" aria-hidden="true"></i> Insert Media</h4>
                                </div>
                                <div class="modal-body">
                                    <div class="hc-media-modal-inner">
                                        <ul class="nav nav-tabs hc-media-tabs" role="tablist">
                                            <li role="presentation" class="active"><a href="#uploadMedia" aria-controls="uploadMedia" role="tab" data-toggle="tab"><i class="fa fa-cloud-upload" aria-hidden="true"></i> Upload</a></li>
                                            <li role="presentation"><a href="#mediaLibrary" aria-controls="mediaLibrary" role="tab" data-toggle="tab"><i class="fa fa-folder-open-o" aria-hidden="true"></i> Media Library</a></li>
                                        </ul>
                                        <div class="tab-content hc-media-tab-content">
                                            <div role="tabpanel" class="tab-pane active" id="uploadMedia">
                                                <div class="hc-media-upload">
                                                    <label class="hc-media-file-label" for="Image" id="hc-media-file-label">
                                                        <span class="hc-media-file-icon" id="hc-media-file-icon"><i class="fa fa-image" aria-hidden="true"></i></span>
                                                        <span class="hc-media-file-title" id="hc-media-file-title">Choose featured image</span>
                                                        <span class="hc-media-file-hint" id="hc-media-file-hint">JPG, PNG, WebP · Recommended 700×600px or larger</span>
                                                        <img src="" alt="" id="hc-media-file-preview" class="hc-media-file-preview" style="display:none;">
                                                    </label>
                                                    <input type="file" onchange="readURL(this);" name="image" id="Image" accept="image/jpeg,image/png,image/gif,image/webp,.jpg,.jpeg,.png,.gif,.webp" class="hc-media-file-input">
                                                    <p class="hc-media-help">Best quality: images above <strong>700 × 600</strong> pixels. After you choose a file, the sidebar preview updates and this dialog closes.</p>
                                                </div>
                                            </div>
                                            <div role="tabpanel" class="tab-pane" id="mediaLibrary">
                                                <div class="row margin-top hc-media-library-toolbar">
                                                    <div class="col-md-6">
                                                        <div class="input-group">
                                                            <span class="input-group-addon"><i class="fa fa-search" aria-hidden="true"></i></span>
                                                            <input type="text" class="form-control search" placeholder="Search images…" aria-label="Search images">
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <nav class="hc-media-pagination">
                                                            <ul class="pagination">
                                                                <li class="active"><a href="#" id="1">1 <span class="sr-only">(current)</span></a></li>
                                                            </ul>
                                                        </nav>
                                                    </div>
                                                </div>

                                                <div class="album clearfix hc-media-album" id="img-album">
                                                    <ul class="row" id="search-list">
                                                        <ul class="pagination">    
                                                            <li class="active"><a href="#" id="1">1 <span class="sr-only">(current)</span></a></li> 

                                                        </ul>

                                                    </ul>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>

                                </div>
                            </div>


                        </div>
                    </div><br>

                    <div class="form-group">
                        <label for="img_caption">Image Caption</label>
                        <input type="text" name="img_caption" class="form-control" value="<?php if (isset($row)) echo $row['img_caption']; ?>" id="img_caption">
                    </div>

                    <div class="form-group">
                        <label for="code">Or Video Code (Image Alternative)</label>
                        <input type="text" name="yt_code" class="form-control" value="<?php if (isset($row)) echo htmlspecialchars($row['yt_code'], ENT_QUOTES, 'UTF-8'); ?>" id="code" placeholder="YouTube video ID">
                        <p class="help-block">Main story video: paste YouTube ID here (sidebar thumbnail). For video inside article text, use <strong>Iframe</strong> in the Content editor toolbar.</p>
                    </div>
                    <style>
                    #thumbnail img.video-thumb,
                    #thumbnail img { display: block; max-width: 100%; height: auto; min-height: 120px; }
                    </style>

                </section>
            </article>

            <?php if ($action === 'edit' && $obj->getSiteSetting('gemini_enabled_posts', '0') === '1'): ?>
            <?php $gemini_summary = isset($row['gemini_summary']) ? trim(stripslashes($row['gemini_summary'])) : ''; ?>
            <article class="module margin-top" id="gemini-summary-module">
                <header>
                    <h2>AI Summary (Gemini)</h2>
                </header>
                <section>
                    <p class="help-block">Generate a short summary with Google Gemini. It will appear on the article page below the main image.</p>
                    <div id="gemini-summary-display" class="well" style="white-space: pre-wrap; min-height: 60px;"><?php echo $gemini_summary !== '' ? htmlspecialchars($gemini_summary, ENT_QUOTES, 'UTF-8') : 'No summary yet. Click the button below to generate.'; ?></div>
                    <button type="button" class="btn btn-primary" id="gemini-regenerate-btn"><i class="fa fa-refresh"></i> Analyze &amp; Regenerate Summary</button>
                    <span id="gemini-summary-status" class="margin-left" aria-live="polite"></span>
                </section>
            </article>
            <script>
            (function() {
                var btn = document.getElementById('gemini-regenerate-btn');
                var display = document.getElementById('gemini-summary-display');
                var status = document.getElementById('gemini-summary-status');
                if (!btn || !display) return;
                btn.addEventListener('click', function() {
                    btn.disabled = true;
                    status.textContent = 'Generating…';
                    status.className = 'margin-left text-muted';
                    var formData = new FormData();
                    formData.append('news_id', <?php echo (int) $id; ?>);
                    var xhr = new XMLHttpRequest();
                    xhr.open('POST', '<?php echo ADMIN_URL; ?>ajax/gemini-generate-summary.php');
                    xhr.onload = function() {
                        btn.disabled = false;
                        try {
                            var res = JSON.parse(xhr.responseText);
                            if (res.success) {
                                display.textContent = res.summary || 'Summary generated.';
                                status.textContent = 'Saved.';
                                status.className = 'margin-left text-success';
                            } else {
                                status.textContent = res.error || 'Error';
                                status.className = 'margin-left text-danger';
                            }
                        } catch (e) {
                            status.textContent = 'Request failed.';
                            status.className = 'margin-left text-danger';
                        }
                    };
                    xhr.onerror = function() {
                        btn.disabled = false;
                        status.textContent = 'Request failed.';
                        status.className = 'margin-left text-danger';
                    };
                    xhr.send(formData);
                });
            })();
            </script>
            <?php endif; ?>

            <article class="module margin-top">
                <header>
                   <h2>Schedule</h2>
                </header>
                <section>
                   <div class="form-group">
                        <div class="input-group date" id="datePicker">
                            <input type="text" name="date"  value="<?php
                            if (isset($row)) {
                                echo date('Y-m-d', strtotime($row['mytime']));
                            } else {
                                echo date('Y-m-d');
                            }
                            ?>" class="form-control" />
                            <span class="input-group-addon">
                                <span class="glyphicon glyphicon-calendar"></span>
                            </span>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="input-group date timePicker">
                            <input type="text" name="input_time" value="<?php
                            if (isset($row)) {
                                echo $time;
                            } else {
                                echo date('H:i:s');
                            }
                            ?>" class="form-control" />
                            <span class="input-group-addon">
                                <span class="glyphicon glyphicon-time"></span>
                            </span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Hide Time</label>
                        <div class="input-group date timePicker">
                            <input type="text" name="hide_time" value="<?php
                            if (isset($row)) {
                                echo $time;
                            } else {
                                echo date('H:i:s');
                            }
                            ?>" class="form-control" />
                            <span class="input-group-addon">
                                <span class="glyphicon glyphicon-time"></span>
                            </span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>is important news? </label>
                           <input type="radio" name="imp_news" value="1" <?php if (isset($row) && isset($row['imp_news']) && $row['imp_news'] == 1) echo "checked"; ?>>Yes
                           <input type="radio" name="imp_news" value="0" <?php if (!isset($row) || !isset($row['imp_news']) || $row['imp_news'] == 0) echo "checked"; ?>>No
                      </div>


                    <div class="form-group">
                        <label>Draft</label>
                        <input type="radio" name="draft" value="1" <?php if (isset($row) && (int) $row['n01draft'] === 1) echo 'checked'; ?>>Yes
                        <input type="radio" name="draft" value="0" <?php if (!isset($row) || (int) $row['n01draft'] === 0) echo 'checked'; ?>>No
                    </div>

                    <div class="form-group">
                        <label>Schedule</label>
                        <input type="radio" name="schedule" value="1" <?php if (isset($row) && (int) $row['scheduled'] === 1) echo 'checked'; ?>>Yes
                        <input type="radio" name="schedule" value="0" <?php if (!isset($row) || (int) $row['scheduled'] === 0) echo 'checked'; ?>>No
                    </div>

                    <div class="form-group" id="show_title">
                        <label for="Showtitle">Show Title</label>
                        <input type="radio" name="show_title" value="1" <?php if (!isset($row) || (int) $row['show_title'] === 1) echo 'checked'; ?> />Yes
                        <input type="radio" name="show_title" value="0" <?php if (isset($row) && (int) $row['show_title'] === 0) echo 'checked'; ?>/>No
                    </div>

                </section>
            </article>

            <article class="module margin-top">
                <header><h2>Live News / लाइभ समाचार</h2></header>
                <section>
                    <div class="form-group">
                        <div class="checkbox">
                            <label>
                                <input type="checkbox" name="live_status" value="1" <?php if (isset($row) && !empty($row['live_status'])) echo 'checked'; ?>>
                                Enable Live News for this post / यो पोस्टमा लाइभ समाचार सक्षम गर्नुहोस्
                            </label>
                        </div>
                        <p class="help-block">When enabled, visitors see a LIVE label and a running timeline of updates. Turn off when the event ends.</p>
                    </div>
                    <div class="form-group">
                        <label for="live_video_url">Live video (YouTube / Facebook Live) / लाइभ भिडियो URL</label>
                        <input type="url" name="live_video_url" id="live_video_url" class="form-control" value="<?php echo isset($row) ? htmlspecialchars($obj->getLiveVideoUrl($row['uin']), ENT_QUOTES, 'UTF-8') : ''; ?>" placeholder="https://www.youtube.com/watch?v=... or https://facebook.com/.../videos/...">
                        <p class="help-block">Paste YouTube Live or Facebook Live URL. Also saved when you click "Add update" below.</p>
                    </div>
                    <?php if (isset($row) && isset($row['uin'])): ?>
                    <div class="form-group">
                        <label>Add new update / नयाँ अद्यावधिक थप्नुहोस्</label>
                        <textarea id="live_update_text" class="form-control" rows="2" placeholder="Type your short update (1-2 lines)..."></textarea>
                        <button type="button" id="btn_add_live_update" class="btn btn-primary margin-top">Add update / अद्यावधिक थप्नुहोस्</button>
                    </div>
                    <div class="form-group">
                        <label>Current updates (newest first) / हालका अद्यावधिकहरू</label>
                        <?php $updates = $obj->getLiveNewsUpdates($row['uin']); ?>
                        <p class="help-block small" id="live_clear_all_wrap" <?php echo empty($updates) ? 'style="display:none;"' : ''; ?>>
                            <button type="button" id="btn_clear_all_live_updates" class="btn btn-default btn-xs">Clear all updates / सबै अद्यावधिक हटाउनुहोस्</button>
                        </p>
                        <ul id="live_updates_list" class="list-group">
                            <?php
                            if (empty($updates)) echo '<li class="list-group-item text-muted">No updates yet. Add one above.</li>';
                            else foreach ($updates as $u) {
                                $uid = (int)(isset($u['id']) ? $u['id'] : 0);
                                echo '<li class="list-group-item" data-update-id="' . $uid . '">';
                                echo '<div class="pull-right"><button type="button" class="btn btn-danger btn-xs btn-remove-live-update" data-update-id="' . $uid . '" title="Remove this update">Remove</button></div>';
                                echo '<span class="text-muted small">' . htmlspecialchars($u['created_at'], ENT_QUOTES, 'UTF-8') . '</span><br>' . nl2br(htmlspecialchars($u['text'], ENT_QUOTES, 'UTF-8'));
                                echo '</li>';
                            }
                            ?>
                        </ul>
                    </div>
                    <script>
                    (function() {
                        var newsId = <?php echo (int) $row['uin']; ?>;
                        var $list = $('#live_updates_list');
                        var $text = $('#live_update_text');
                        var $url = $('#live_video_url');
                        var $btn = $('#btn_add_live_update');
                        var deleteUrl = '<?php echo ADMIN_URL; ?>ajax/delete-live-update.php';
                        var addUrl = '<?php echo ADMIN_URL; ?>ajax/add-live-update.php';
                        function refreshList(updates) {
                            $list.empty();
                            if (!updates || updates.length === 0) {
                                $list.append('<li class="list-group-item text-muted">No updates yet. Add one above.</li>');
                                $('#live_clear_all_wrap').hide();
                            } else {
                                $('#live_clear_all_wrap').show();
                                for (var i = 0; i < updates.length; i++) {
                                    var u = updates[i];
                                    var uid = (u.id || 0);
                                    var li = '<li class="list-group-item" data-update-id="' + uid + '">';
                                    li += '<div class="pull-right"><button type="button" class="btn btn-danger btn-xs btn-remove-live-update" data-update-id="' + uid + '" title="Remove this update">Remove</button></div>';
                                    li += '<span class="text-muted small">' + (u.created_at || '') + '</span><br>' + (u.text || '').replace(/\n/g, '<br>');
                                    li += '</li>';
                                    $list.append(li);
                                }
                            }
                        }
                        function doDelete(updateId, clearAll) {
                            var data = { news_id: newsId };
                            if (clearAll) data.clear_all = '1'; else data.update_id = updateId;
                            $.post(deleteUrl, data, function(res) {
                                if (res && res.success) refreshList(res.updates || []);
                            }, 'json');
                        }
                        $list.on('click', '.btn-remove-live-update', function() {
                            var id = $(this).data('update-id');
                            if (id) doDelete(id, false);
                        });
                        $(document).on('click', '#btn_clear_all_live_updates', function() {
                            if (confirm('Remove all live updates for this post? / यो पोस्टका सबै अद्यावधिक हटाउनुहुन्छ?')) doDelete(0, true);
                        });
                        $btn.on('click', function() {
                            var text = ($text.val() || '').trim();
                            var url = ($url.val() || '').trim();
                            if (!text && !url) {
                                alert('Add a short update and/or paste the live video URL, then click Add update.');
                                return;
                            }
                            $btn.prop('disabled', true);
                            $.post(addUrl, { news_id: newsId, update_text: text, live_video_url: url }, function(res) {
                                $btn.prop('disabled', false);
                                if (res && res.success) {
                                    refreshList(res.updates || []);
                                    $text.val('');
                                    $btn.after('<span class="text-success small" style="margin-left:8px;">Post is now LIVE on the website. No need to click Publish.</span>');
                                    setTimeout(function() { $btn.next('.text-success').remove(); }, 4000);
                                } else {
                                    var err = (res && res.error === 'login') ? 'Please log in again.' : (res && res.error === 'permission') ? 'You do not have permission.' : 'Update could not be saved. Try again.';
                                    alert(err);
                                }
                            }, 'json').fail(function() {
                                $btn.prop('disabled', false);
                                alert('Request failed. Check that you are logged in and try again.');
                            });
                        });
                    })();
                    </script>
                    <?php endif; ?>
                </section>
            </article>




            <button type="submit" title="Add Category First" <?php if ($action == 'add') echo 'disabled'; ?> class="btn margin-top btn-primary btn-lg btn-block">Publish</button>
            <input type="hidden" name="id" value="<?php if (isset($row)) echo $id; ?>">
            <input type="hidden" name="action" value="<?php echo $action; ?>">
        </div>
    </div>
</form>

<!-- Editor: insert image (upload or URL) -->
<div class="modal fade" id="halchal-insert-image-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title">Insert image</h4>
            </div>
            <div class="modal-body">
                <p class="help-block">Upload from your computer or paste an image URL, then click Accept.</p>
                <div class="form-group">
                    <label>Upload image</label>
                    <input type="file" id="halchal-media-file" accept="image/jpeg,image/png,image/gif,image/webp,image/bmp" class="form-control">
                    <p id="halchal-media-upload-status" class="help-block text-muted" style="margin-top:6px;"></p>
                </div>
                <div class="form-group">
                    <label for="halchal-media-url">Image URL</label>
                    <input type="url" class="form-control" id="halchal-media-url" placeholder="https://… or leave empty after upload">
                </div>
                <div id="halchal-media-preview" style="display:none;margin-top:10px;text-align:center;">
                    <img src="" alt="Preview" style="max-width:100%;max-height:200px;border:1px solid #ddd;">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="halchal-media-accept">Accept</button>
            </div>
        </div>
    </div>
</div>

<!-- Editor: smart video / social embed -->
<div class="modal fade" id="halchal-insert-video-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title">Insert video (smart embed)</h4>
            </div>
            <div class="modal-body">
                <p class="help-block">Paste any video link — YouTube, Facebook, TikTok, Instagram, Vimeo, X (Twitter), Dailymotion, Twitch, or direct .mp4/.webm. Responsive player is added automatically.</p>
                <div class="form-group">
                    <label for="halchal-video-url">Video URL</label>
                    <input type="text" class="form-control" id="halchal-video-url" placeholder="https://…">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="halchal-video-accept">Accept</button>
            </div>
        </div>
    </div>
</div>

<!-- Editor: PDF upload or URL -->
<div class="modal fade" id="halchal-insert-pdf-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title">Insert PDF</h4>
            </div>
            <div class="modal-body">
                <p class="help-block">Upload a PDF or paste a PDF link. Readers can view it inside the article.</p>
                <div class="form-group">
                    <label>Upload PDF</label>
                    <input type="file" id="halchal-pdf-file" accept="application/pdf,.pdf" class="form-control">
                    <p id="halchal-pdf-upload-status" class="help-block text-muted" style="margin-top:6px;"></p>
                </div>
                <div class="form-group">
                    <label for="halchal-pdf-url">PDF URL</label>
                    <input type="url" class="form-control" id="halchal-pdf-url" placeholder="https://…/file.pdf">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="halchal-pdf-accept">Accept</button>
            </div>
        </div>
    </div>
</div>

<!-- Editor: insert related news block -->
<div class="modal fade" id="halchal-insert-related-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title">Insert related news (यो पनि पढ्नुहोस्)</h4>
            </div>
            <div class="modal-body">
                <p class="help-block">Search published news, select one or more articles, then insert a related-news block into the article body. You can add multiple blocks anywhere in the content.</p>
                <div class="form-group">
                    <label for="halchal-related-title">Section title</label>
                    <input type="text" class="form-control" id="halchal-related-title" value="यो पनि पढ्नुहोस्" maxlength="120">
                </div>
                <div class="form-group">
                    <label for="halchal-related-search">Search news by title</label>
                    <input type="search" class="form-control" id="halchal-related-search" placeholder="Type to search… (leave empty for recent news)">
                </div>
                <div id="halchal-related-search-status" class="help-block text-muted" style="margin-top:-6px;"></div>
                <div id="halchal-related-results" class="list-group" style="max-height:280px;overflow:auto;margin-bottom:12px;"></div>
                <div class="form-group" style="margin-bottom:0;">
                    <label>Selected (<span id="halchal-related-selected-count">0</span>)</label>
                    <div id="halchal-related-selected" class="well well-sm" style="min-height:48px;margin-bottom:0;">
                        <span class="text-muted">No articles selected yet.</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="halchal-related-accept">Insert block</button>
            </div>
        </div>
    </div>
</div>

<script src="assets/js/bootstrap-tokenfield.min.js"></script>
<script src="<?php echo EDITIOR ?>ckeditor.js"></script>
<?php
$halchalFmBase = rtrim(FILEMANAGER, '/');
$halchalFmLang = 'en_EN';
$halchalFmImages = $halchalFmBase . '/dialog.php?type=1&editor=ckeditor&lang=' . $halchalFmLang . '&fldr=images%2F';
$halchalFmFiles = $halchalFmBase . '/dialog.php?type=2&editor=ckeditor&lang=' . $halchalFmLang . '&fldr=files%2F';
$halchalFmVideo = $halchalFmBase . '/dialog.php?type=3&editor=ckeditor&lang=' . $halchalFmLang . '&fldr=videos%2F';
$halchalFmUpload = $halchalFmBase . '/upload.php';
$halchalCkUpload = $halchalFmBase . '/ckeditor_upload.php?fldr=files';
$halchalCkUploadPdf = $halchalFmBase . '/ckeditor_upload.php?fldr=files&kind=pdf';
?>
<script src="assets/js/dropzone.js"></script>
<script src="assets/js/moment.js"></script>
<script src="assets/js/bootstrap-datetimepicker.js"></script>
<script src="assets/js/require.js"></script>
<script src="http://malsup.github.com/jquery.form.js"></script>
<script>


                                                    $(function () {
                                                        $('#datePicker').datetimepicker({
                                                            format: "YYYY-MM-DD",
                                                            showTodayButton: true,
                                                            showClose: true
                                                        });
                                                        $('.timePicker').datetimepicker({
                                                            format: 'LT',
                                                            showClose: true
                                                        });
                                                    });

                                                    var halchalNewsImageBase = <?php echo json_encode(rtrim(NEWS_IMAGE, '/') . '/'); ?>;

                                                    function getName(img) {
                                                        var imgSrc = halchalNewsImageBase + img;
                                                        var $img_src = '<img src="' + imgSrc + '" alt="">';
                                                        document.getElementById("thumbnail").style.display = "block";
                                                        $('#thumbnail').html($img_src);
                                                        $('#thumbnail').attr('data-image-fallback', imgSrc);
                                                        $('#code').val('');
                                                        document.getElementById('img-input').value = img;
                                                        // Clear file input so library pick wins on save
                                                        var fileInput = document.getElementById('Image');
                                                        if (fileInput) {
                                                            fileInput.value = '';
                                                        }
                                                        hcMediaResetUploadLabel();
                                                        $('.bs-modal-lg').modal('hide');
                                                    }

                                                    function hcMediaResetUploadLabel() {
                                                        $('#hc-media-file-preview').hide().attr('src', '');
                                                        $('#hc-media-file-icon').show();
                                                        $('#hc-media-file-title').text('Choose featured image');
                                                        $('#hc-media-file-hint').text('JPG, PNG, WebP · Recommended 700×600px or larger');
                                                        $('#hc-media-file-label').removeClass('is-selected');
                                                    }

                                                    function hcMediaShowUploadPreview(dataUrl, fileName) {
                                                        $('#hc-media-file-icon').hide();
                                                        $('#hc-media-file-preview').attr('src', dataUrl).show();
                                                        $('#hc-media-file-title').text(fileName || 'Image selected');
                                                        $('#hc-media-file-hint').text('Sidebar preview updated · Ready to save');
                                                        $('#hc-media-file-label').addClass('is-selected');
                                                    }

                                                    function readURL(input) {
                                                        if (input.files && input.files[0]) {
                                                            var file = input.files[0];
                                                            // Featured upload must not conflict with library hidden field
                                                            $('#img-input').val('');
                                                            var reader = new FileReader();
                                                            reader.onload = function (e) {
                                                                var dataUrl = e.target.result;
                                                                $('#thumbnail').show();
                                                                $('#thumbnail').html('<img src="' + dataUrl + '" height="200" alt="">');
                                                                $('#thumbnail').attr('data-image-fallback', dataUrl);
                                                                $('#code').val('');
                                                                hcMediaShowUploadPreview(dataUrl, file.name);
                                                                $('.bs-modal-lg').modal('hide');
                                                            };
                                                            reader.onerror = function () {
                                                                alert('Could not read that image. Please try another file.');
                                                            };
                                                            reader.readAsDataURL(file);
                                                        }
                                                    }

                                                    function updateThumbnailFromVideoCode() {
                                                        var code = ($('#code').val() || '').trim();
                                                        var $thumb = $('#thumbnail');
                                                        var fallback = $thumb.attr('data-image-fallback') || '';
                                                        if (code !== '') {
                                                            $thumb.show().html('<img src="https://img.youtube.com/vi/' + code + '/hqdefault.jpg" alt="Video thumbnail" class="video-thumb" height="200">');
                                                        } else {
                                                            if (fallback !== '') {
                                                                $thumb.show().html('<img src="' + fallback + '" height="200">');
                                                            } else {
                                                                $thumb.empty();
                                                            }
                                                        }
                                                    }
                                                    $(function () {
                                                        $('#code').on('input change', updateThumbnailFromVideoCode);
                                                        updateThumbnailFromVideoCode();
                                                    });

                                                    $(function () {
                                                        $(".search").keyup(function ()
                                                        {
                                                            var searchid = $(this).val();
                                                            var dataString = 'search=' + searchid;
                                                            if (searchid != '')
                                                            {
                                                                $.ajax({
                                                                    type: "POST",
                                                                    url: "ajax/news_img_search.php",
                                                                    data: dataString,
                                                                    cache: false,
                                                                    success: function (response)
                                                                    {

                                                                        $("#search-list").fadeOut('fast');
                                                                        $("#img-album").html(response);
                                                                    }
                                                                });
                                                            }
                                                            return false;
                                                        });



                                                    });


                                                    function showHiddenThings(value) {

                                                        var selected = value;
                                                        //alert(selected);
                                                        if (selected == 18) {


                                                            $.ajax({
                                                                type: "POST",
                                                                url: "ajax/sub_newscat.php",
                                                                data: {'id': value},
                                                                dataType: 'text',
                                                                success: function (response)
                                                                {
                                                                    $("#sub_cat").html(response);
                                                                }
                                                            });
                                                        }
                                                    }


                                                    var checkboxes = $("input[type='checkbox']"),
                                                            submitButt = $("button[type='submit']");

                                                    checkboxes.click(function () {
                                                        submitButt.attr("disabled", !checkboxes.is(":checked"));
                                                    });

                                                    function getAuthor() {
                                                        var clicked = document.getElementById('author');
                                                        var authorid = clicked.options[clicked.selectedIndex].value;

                                                        $.ajax({
                                                            url: 'ajax/load-reporter-image.php',
                                                            type: 'post',
                                                            data: {"authorid": authorid},
                                                            dataType: 'json',
                                                            success: function (response)
                                                            {
                                                                document.getElementById('thumbnail-author').style.display = "block";
                                                                $('#author-det').html(response.image);
                                                            }
                                                        });


                                                    }

                                                    function showHiddenThings(value) {
                                                        var selected = value;
                                                        //alert(selected);
                                                        if (selected == 19) {
                                                            $('#ribbon-news').show();
                                                            $('#show_title').show();
                                                            $("#shortdesc_div").show();
                                                            $("#hide-time").show();
                                                        }
                                                        $.ajax({
                                                            type: "POST",
                                                            url: "ajax/sub_newscat.php",
                                                            data: {'id': value},
                                                            dataType: 'text',
                                                            success: function (response)
                                                            {
                                                                $(".sub_cat").show();
                                                                $("#sub_cat").html(response);
                                                            }
                                                        });
                                                    }

                                                    $('.tokenfield').tokenfield();

                                                    CKEDITOR.config.toolbar_MyToolbar = [
                                                        { name: 'document', items: ['Source'] },
                                                        { name: 'clipboard', items: ['Cut', 'Copy', 'Paste', 'PasteText', 'PasteFromWord', '-', 'Undo', 'Redo'] },
                                                        { name: 'basicstyles', items: ['Bold', 'Italic', 'Underline', 'Strike', 'Subscript', 'Superscript', '-', 'RemoveFormat'] },
                                                        { name: 'paragraph', items: ['NumberedList', 'BulletedList', '-', 'Outdent', 'Indent', '-', 'Blockquote'] },
                                                        { name: 'links', items: ['Link', 'Unlink'] },
                                                        { name: 'insert', items: ['Image', 'Iframe', 'Table', 'HorizontalRule', 'SpecialChar'] },
                                                        { name: 'styles', items: ['Format', 'Font', 'FontSize'] },
                                                        { name: 'colors', items: ['TextColor', 'BGColor'] },
                                                        { name: 'tools', items: ['Maximize'] }
                                                    ];

                                                    var halchalEditorUploadUrl = <?php echo json_encode($halchalCkUpload . '&ajax=1'); ?>;
                                                    var halchalEditorUploadPdfUrl = <?php echo json_encode($halchalCkUploadPdf . '&ajax=1'); ?>;
                                                    var halchalSiteHost = <?php
                                                        $h = parse_url(SITE_URL, PHP_URL_HOST);
                                                        echo json_encode($h ? $h : 'localhost');
                                                    ?>;
                                                    var halchalRelatedNewsExcludeId = <?php echo isset($id) ? (int) $id : 0; ?>;

                                                    function halchalIsMobileEditor() {
                                                        return window.matchMedia('(max-width: 767px)').matches
                                                            || (typeof CKEDITOR !== 'undefined' && CKEDITOR.env && CKEDITOR.env.mobile)
                                                            || (('ontouchstart' in window) && window.innerWidth < 900);
                                                    }

                                                    var halchalEditorConfig = {
                                                        toolbar: 'MyToolbar',
                                                        height: 380,
                                                        extraPlugins: 'iframe',
                                                        removePlugins: 'flash',
                                                        allowedContent: true,
                                                        extraAllowedContent: 'div(halchal-video-embed,halchal-pdf-embed,halchal-related-news,halchal-related-news__title,halchal-related-news__list,halchal-related-news__item,halchal-related-news__link,halchal-related-news__thumb,halchal-related-news__item-title); aside(halchal-related-news); ul(halchal-related-news__list); li(halchal-related-news__item); h3(halchal-related-news__title); iframe[*]{*}; video[*]{*}; source[*]{*}; img[*]{*}; p a[*]{*}',
                                                        contentsCss: CKEDITOR.basePath + 'halchal-editable.css'
                                                    };

                                                    function halchalFixEditorTouchSelection(ed) {
                                                        var body = ed.document && ed.document.getBody();
                                                        if (body) {
                                                            body.setStyles({
                                                                '-webkit-user-select': 'text',
                                                                'user-select': 'text',
                                                                '-webkit-touch-callout': 'default',
                                                                'touch-action': 'manipulation'
                                                            });
                                                        }
                                                        var divEd = ed.container && ed.container.findOne('.cke_wysiwyg_div');
                                                        if (divEd) {
                                                            divEd.setStyles({
                                                                '-webkit-user-select': 'text',
                                                                'user-select': 'text',
                                                                '-webkit-touch-callout': 'default',
                                                                'touch-action': 'manipulation'
                                                            });
                                                        }
                                                    }

                                                    var halchalEditorTarget = null;

                                                    function halchalGetEditor(name) {
                                                        return CKEDITOR.instances[name] || null;
                                                    }

                                                    function halchalMediaPreview(url) {
                                                        var $box = $('#halchal-media-preview');
                                                        if (!url) {
                                                            $box.hide();
                                                            return;
                                                        }
                                                        $box.find('img').attr('src', url);
                                                        $box.show();
                                                    }

                                                    function halchalUploadEditorImage(file, done) {
                                                        var fd = new FormData();
                                                        fd.append('upload', file);
                                                        $('#halchal-media-upload-status').text('Uploading…');
                                                        fetch(halchalEditorUploadUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
                                                            .then(function (r) { return r.json(); })
                                                            .then(function (data) {
                                                                if (data && data.uploaded && data.url) {
                                                                    $('#halchal-media-url').val(data.url);
                                                                    halchalMediaPreview(data.url);
                                                                    $('#halchal-media-upload-status').text('Uploaded.');
                                                                    if (done) done(data.url);
                                                                } else {
                                                                    $('#halchal-media-upload-status').text((data && data.error) ? data.error : 'Upload failed.');
                                                                }
                                                            })
                                                            .catch(function () {
                                                                $('#halchal-media-upload-status').text('Upload failed.');
                                                            });
                                                    }

                                                    function halchalOpenImageModal(editor) {
                                                        halchalEditorTarget = editor;
                                                        $('#halchal-media-file').val('');
                                                        $('#halchal-media-url').val('');
                                                        $('#halchal-media-upload-status').text('');
                                                        halchalMediaPreview('');
                                                        $('#halchal-insert-image-modal').modal('show');
                                                    }

                                                    function halchalAcceptImage() {
                                                        var editor = halchalEditorTarget;
                                                        var url = ($('#halchal-media-url').val() || '').trim();
                                                        if (!editor || !url) {
                                                            alert('Upload an image or paste an image URL.');
                                                            return;
                                                        }
                                                        editor.insertHtml(
                                                            '<img alt="" src="' + CKEDITOR.tools.htmlEncode(url) + '" style="max-width:100%;height:auto;" />'
                                                        );
                                                        $('#halchal-insert-image-modal').modal('hide');
                                                    }

                                                    function halchalSmartMediaEmbed(raw) {
                                                        raw = (raw || '').trim();
                                                        if (!raw) return null;
                                                        var m, enc = CKEDITOR.tools.htmlEncode;

                                                        if (/\.pdf(\?|#|$)/i.test(raw) && /^https?:\/\//i.test(raw)) {
                                                            return {
                                                                html: '<div class="halchal-pdf-embed" style="margin:12px 0;max-width:100%;">' +
                                                                    '<iframe src="' + enc(raw) + '" style="width:100%;height:min(70vh,620px);border:1px solid #ddd;" title="PDF document" loading="lazy"></iframe>' +
                                                                    '<p style="margin:8px 0 0;"><a href="' + enc(raw) + '" target="_blank" rel="noopener noreferrer">Open / download PDF</a></p></div><p>&nbsp;</p>'
                                                            };
                                                        }

                                                        if (/\.(mp4|webm|ogg|mov)(\?|#|$)/i.test(raw) && /^https?:\/\//i.test(raw)) {
                                                            return {
                                                                html: '<div class="halchal-video-embed" style="margin:12px 0;max-width:100%;">' +
                                                                    '<video controls playsinline style="width:100%;max-height:70vh;"><source src="' + enc(raw) + '"></video></div><p>&nbsp;</p>'
                                                            };
                                                        }

                                                        m = raw.match(/(?:youtube\.com\/watch\?[^#]*v=|youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/|youtube\.com\/shorts\/)([a-zA-Z0-9_-]{11})/i);
                                                        if (m) return { iframe: 'https://www.youtube.com/embed/' + m[1], ratio: 56.25 };

                                                        m = raw.match(/vimeo\.com\/(?:channels\/[^/]+\/|groups\/[^/]+\/videos\/|video\/)?(\d+)/i);
                                                        if (m) return { iframe: 'https://player.vimeo.com/video/' + m[1], ratio: 56.25 };

                                                        m = raw.match(/dailymotion\.com\/video\/([^_?#/]+)|dai\.ly\/([^_?#/]+)/i);
                                                        if (m) return { iframe: 'https://www.dailymotion.com/embed/video/' + (m[1] || m[2]), ratio: 56.25 };

                                                        m = raw.match(/tiktok\.com\/@[^/]+\/video\/(\d+)|tiktok\.com\/v\/(\d+)|tiktok\.com\/embed\/v2\/(\d+)/i);
                                                        if (m) return { iframe: 'https://www.tiktok.com/embed/v2/' + (m[1] || m[2] || m[3]), ratio: 120 };

                                                        m = raw.match(/instagram\.com\/(?:reel|p|tv)\/([A-Za-z0-9_-]+)/i);
                                                        if (m) return { iframe: 'https://www.instagram.com/p/' + m[1] + '/embed', ratio: 120 };

                                                        if (/facebook\.com|fb\.watch|fb\.com/i.test(raw) && /^https?:\/\//i.test(raw)) {
                                                            return {
                                                                iframe: 'https://www.facebook.com/plugins/video.php?href=' + encodeURIComponent(raw) + '&show_text=0&width=560',
                                                                ratio: 56.25
                                                            };
                                                        }

                                                        m = raw.match(/(?:twitter\.com|x\.com)\/\w+\/status\/(\d+)/i);
                                                        if (m) return { iframe: 'https://platform.twitter.com/embed/Tweet.html?id=' + m[1], ratio: 56.25 };

                                                        m = raw.match(/twitch\.tv\/videos\/(\d+)|twitch\.tv\/(\w+)/i);
                                                        if (m && m[1]) return { iframe: 'https://player.twitch.tv/?video=' + m[1] + '&parent=' + encodeURIComponent(halchalSiteHost || location.hostname), ratio: 56.25 };

                                                        m = raw.match(/streamable\.com\/([a-z0-9]+)/i);
                                                        if (m) return { iframe: 'https://streamable.com/e/' + m[1], ratio: 56.25 };

                                                        if (/^https?:\/\//i.test(raw) && /(embed|player\.|\/video\/|watch)/i.test(raw)) {
                                                            return { iframe: raw, ratio: 56.25 };
                                                        }

                                                        return null;
                                                    }

                                                    function halchalIframeEmbedHtml(embedUrl, ratioPct) {
                                                        ratioPct = ratioPct || 56.25;
                                                        return '<div class="halchal-video-embed" style="position:relative;padding-bottom:' + ratioPct + '%;height:0;overflow:hidden;max-width:100%;margin:12px 0;">' +
                                                            '<iframe src="' + CKEDITOR.tools.htmlEncode(embedUrl) + '" style="position:absolute;top:0;left:0;width:100%;height:100%;border:0;" allowfullscreen allow="accelerometer;autoplay;clipboard-write;encrypted-media;gyroscope;picture-in-picture;web-share" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe></div><p>&nbsp;</p>';
                                                    }

                                                    function halchalMediaEmbedToHtml(result) {
                                                        if (!result) return '';
                                                        if (result.html) return result.html;
                                                        if (result.iframe) return halchalIframeEmbedHtml(result.iframe, result.ratio);
                                                        return '';
                                                    }

                                                    function halchalOpenVideoModal(editor) {
                                                        halchalEditorTarget = editor;
                                                        $('#halchal-video-url').val('');
                                                        $('#halchal-insert-video-modal').modal('show');
                                                    }

                                                    function halchalAcceptVideo() {
                                                        var editor = halchalEditorTarget;
                                                        var raw = ($('#halchal-video-url').val() || '').trim();
                                                        var result = halchalSmartMediaEmbed(raw);
                                                        var html = halchalMediaEmbedToHtml(result);
                                                        if (!editor || !html) {
                                                            alert('Could not embed this link. Use a video URL from YouTube, Facebook, TikTok, Instagram, Vimeo, X, or a direct .mp4 link.');
                                                            return;
                                                        }
                                                        editor.insertHtml(html);
                                                        $('#halchal-insert-video-modal').modal('hide');
                                                    }

                                                    function halchalUploadEditorPdf(file) {
                                                        var fd = new FormData();
                                                        fd.append('upload', file);
                                                        $('#halchal-pdf-upload-status').text('Uploading…');
                                                        fetch(halchalEditorUploadPdfUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
                                                            .then(function (r) { return r.json(); })
                                                            .then(function (data) {
                                                                if (data && data.uploaded && data.url) {
                                                                    $('#halchal-pdf-url').val(data.url);
                                                                    $('#halchal-pdf-upload-status').text('Uploaded.');
                                                                } else {
                                                                    $('#halchal-pdf-upload-status').text((data && data.error) ? data.error : 'Upload failed.');
                                                                }
                                                            })
                                                            .catch(function () {
                                                                $('#halchal-pdf-upload-status').text('Upload failed.');
                                                            });
                                                    }

                                                    function halchalOpenPdfModal(editor) {
                                                        halchalEditorTarget = editor;
                                                        $('#halchal-pdf-file').val('');
                                                        $('#halchal-pdf-url').val('');
                                                        $('#halchal-pdf-upload-status').text('');
                                                        $('#halchal-insert-pdf-modal').modal('show');
                                                    }

                                                    function halchalAcceptPdf() {
                                                        var editor = halchalEditorTarget;
                                                        var raw = ($('#halchal-pdf-url').val() || '').trim();
                                                        var result = halchalSmartMediaEmbed(raw);
                                                        var html = halchalMediaEmbedToHtml(result);
                                                        if (!editor || !html) {
                                                            alert('Upload a PDF or paste a valid PDF URL (must end with .pdf or be a direct PDF link).');
                                                            return;
                                                        }
                                                        editor.insertHtml(html);
                                                        $('#halchal-insert-pdf-modal').modal('hide');
                                                    }

                                                    var halchalRelatedSelected = {};

                                                    function halchalRelatedRenderSelected() {
                                                        var ids = Object.keys(halchalRelatedSelected);
                                                        $('#halchal-related-selected-count').text(ids.length);
                                                        var $box = $('#halchal-related-selected');
                                                        if (!ids.length) {
                                                            $box.html('<span class="text-muted">No articles selected yet.</span>');
                                                            return;
                                                        }
                                                        var html = '<ul class="list-unstyled" style="margin:0;">';
                                                        ids.forEach(function (id) {
                                                            var item = halchalRelatedSelected[id];
                                                            html += '<li style="margin-bottom:6px;"><span class="label label-default" style="display:inline-block;max-width:100%;white-space:normal;text-align:left;">'
                                                                + CKEDITOR.tools.htmlEncode(item.title)
                                                                + ' <a href="#" class="halchal-related-remove text-danger" data-id="' + id + '" style="margin-left:6px;">&times;</a></span></li>';
                                                        });
                                                        html += '</ul>';
                                                        $box.html(html);
                                                    }

                                                    function halchalRelatedToggleItem(item, checked) {
                                                        var id = String(item.id);
                                                        if (checked) {
                                                            halchalRelatedSelected[id] = item;
                                                        } else if (halchalRelatedSelected[id]) {
                                                            delete halchalRelatedSelected[id];
                                                        }
                                                        halchalRelatedRenderSelected();
                                                    }

                                                    function halchalRelatedRenderResults(items) {
                                                        var $list = $('#halchal-related-results');
                                                        if (!items || !items.length) {
                                                            $list.html('<p class="text-muted" style="padding:8px 4px;margin:0;">No matching news found.</p>');
                                                            return;
                                                        }
                                                        var html = '';
                                                        items.forEach(function (item) {
                                                            var id = String(item.id);
                                                            var checked = !!halchalRelatedSelected[id];
                                                            var thumb = item.thumb
                                                                ? '<img src="' + CKEDITOR.tools.htmlEncode(item.thumb) + '" alt="" style="width:48px;height:36px;object-fit:cover;border-radius:4px;margin-right:10px;">'
                                                                : '<span style="display:inline-block;width:48px;height:36px;background:#eee;border-radius:4px;margin-right:10px;"></span>';
                                                            html += '<label class="list-group-item" style="display:flex;align-items:center;cursor:pointer;margin-bottom:0;">'
                                                                + '<input type="checkbox" class="halchal-related-pick" data-id="' + id + '" style="margin:0 10px 0 0;"' + (checked ? ' checked' : '') + '>'
                                                                + thumb
                                                                + '<span style="flex:1;line-height:1.35;">' + CKEDITOR.tools.htmlEncode(item.title) + '</span>'
                                                                + '</label>';
                                                            $list.data('item-' + id, item);
                                                        });
                                                        $list.html(html);
                                                    }

                                                    function halchalRelatedSearch() {
                                                        var q = ($('#halchal-related-search').val() || '').trim();
                                                        $('#halchal-related-search-status').text('Searching…');
                                                        $.ajax({
                                                            url: 'ajax/search-news-for-related.php',
                                                            data: { q: q, exclude_id: halchalRelatedNewsExcludeId, limit: 25 },
                                                            dataType: 'json',
                                                            cache: false
                                                        }).done(function (data) {
                                                            if (!data || !data.ok) {
                                                                $('#halchal-related-search-status').text((data && data.error) ? data.error : 'Search failed.');
                                                                $('#halchal-related-results').empty();
                                                                return;
                                                            }
                                                            var label = q === '' ? 'Showing recent published news.' : ('Found ' + data.items.length + ' article(s).');
                                                            $('#halchal-related-search-status').text(label);
                                                            var stored = {};
                                                            $('#halchal-related-results label').each(function () {
                                                                var id = $(this).find('.halchal-related-pick').data('id');
                                                                if (id && halchalRelatedSelected[String(id)]) {
                                                                    stored[String(id)] = halchalRelatedSelected[String(id)];
                                                                }
                                                            });
                                                            halchalRelatedRenderResults(data.items);
                                                            data.items.forEach(function (item) {
                                                                $('#halchal-related-results').data('item-' + item.id, item);
                                                            });
                                                        }).fail(function () {
                                                            $('#halchal-related-search-status').text('Search failed. Check that you are logged in.');
                                                            $('#halchal-related-results').empty();
                                                        });
                                                    }

                                                    function halchalOpenRelatedModal(editor) {
                                                        halchalEditorTarget = editor;
                                                        halchalRelatedSelected = {};
                                                        $('#halchal-related-title').val('यो पनि पढ्नुहोस्');
                                                        $('#halchal-related-search').val('');
                                                        halchalRelatedRenderSelected();
                                                        $('#halchal-insert-related-modal').modal('show');
                                                        halchalRelatedSearch();
                                                    }

                                                    function halchalBuildRelatedNewsHtml(title, items) {
                                                        var enc = CKEDITOR.tools.htmlEncode;
                                                        var html = '<aside class="halchal-related-news" data-halchal-related="1">'
                                                            + '<h3 class="halchal-related-news__title">' + enc(title) + '</h3>'
                                                            + '<ul class="halchal-related-news__list">';
                                                        items.forEach(function (item) {
                                                            html += '<li class="halchal-related-news__item"><a class="halchal-related-news__link" href="' + enc(item.url) + '">'
                                                                + enc(item.title) + '</a></li>';
                                                        });
                                                        html += '</ul></aside><p>&nbsp;</p>';
                                                        return html;
                                                    }

                                                    function halchalAcceptRelated() {
                                                        var editor = halchalEditorTarget;
                                                        var title = ($('#halchal-related-title').val() || '').trim() || 'यो पनि पढ्नुहोस्';
                                                        var ids = Object.keys(halchalRelatedSelected);
                                                        if (!editor) {
                                                            alert('Editor not ready. Please try again.');
                                                            return;
                                                        }
                                                        if (!ids.length) {
                                                            alert('Select at least one news article.');
                                                            return;
                                                        }
                                                        var items = ids.map(function (id) { return halchalRelatedSelected[id]; });
                                                        editor.insertHtml(halchalBuildRelatedNewsHtml(title, items));
                                                        $('#halchal-insert-related-modal').modal('hide');
                                                    }

                                                    CKEDITOR.replace('content-editor', halchalEditorConfig);
                                                    CKEDITOR.replace('scontent-editor', halchalEditorConfig);

                                                    $(function () {
                                                        $('#halchal-media-file').on('change', function () {
                                                            var file = this.files && this.files[0];
                                                            if (!file) return;
                                                            halchalUploadEditorImage(file);
                                                        });
                                                        $('#halchal-media-url').on('input', function () {
                                                            halchalMediaPreview(($(this).val() || '').trim());
                                                        });
                                                        $('#halchal-media-accept').on('click', halchalAcceptImage);
                                                        $('#halchal-video-accept').on('click', halchalAcceptVideo);
                                                        $('#halchal-pdf-file').on('change', function () {
                                                            var file = this.files && this.files[0];
                                                            if (file) halchalUploadEditorPdf(file);
                                                        });
                                                        $('#halchal-pdf-accept').on('click', halchalAcceptPdf);
                                                        $('.halchal-btn-add-image').on('click', function () {
                                                            var ed = halchalGetEditor($(this).data('editor'));
                                                            if (ed) halchalOpenImageModal(ed);
                                                        });
                                                        $('.halchal-btn-add-video').on('click', function () {
                                                            var ed = halchalGetEditor($(this).data('editor'));
                                                            if (ed) halchalOpenVideoModal(ed);
                                                        });
                                                        $('.halchal-btn-add-pdf').on('click', function () {
                                                            var ed = halchalGetEditor($(this).data('editor'));
                                                            if (ed) halchalOpenPdfModal(ed);
                                                        });
                                                        $('.halchal-btn-add-related').on('click', function () {
                                                            var ed = halchalGetEditor($(this).data('editor'));
                                                            if (ed) halchalOpenRelatedModal(ed);
                                                        });
                                                        var halchalRelatedSearchTimer = null;
                                                        $('#halchal-related-search').on('input', function () {
                                                            clearTimeout(halchalRelatedSearchTimer);
                                                            halchalRelatedSearchTimer = setTimeout(halchalRelatedSearch, 320);
                                                        });
                                                        $('#halchal-related-results').on('change', '.halchal-related-pick', function () {
                                                            var id = String($(this).data('id'));
                                                            var item = $('#halchal-related-results').data('item-' + id);
                                                            if (!item && halchalRelatedSelected[id]) {
                                                                item = halchalRelatedSelected[id];
                                                            }
                                                            if (item) {
                                                                halchalRelatedToggleItem(item, this.checked);
                                                            }
                                                        });
                                                        $('#halchal-related-selected').on('click', '.halchal-related-remove', function (e) {
                                                            e.preventDefault();
                                                            var id = String($(this).data('id'));
                                                            delete halchalRelatedSelected[id];
                                                            $('#halchal-related-results .halchal-related-pick[data-id="' + id + '"]').prop('checked', false);
                                                            halchalRelatedRenderSelected();
                                                        });
                                                        $('#halchal-related-accept').on('click', halchalAcceptRelated);
                                                    });

                                                    CKEDITOR.on('instanceReady', function (ev) {
                                                        var ed = ev.editor;
                                                        if (ed.name !== 'content-editor' && ed.name !== 'scontent-editor') {
                                                            return;
                                                        }
                                                        halchalFixEditorTouchSelection(ed);
                                                        ed.addCommand('image', {
                                                            exec: function (editor) {
                                                                halchalOpenImageModal(editor);
                                                            }
                                                        });
                                                        ed.addCommand('iframe', {
                                                            exec: function (editor) {
                                                                halchalOpenVideoModal(editor);
                                                            }
                                                        });
                                                    });

                                                    CKEDITOR.on('dialogDefinition', function (ev) {
                                                        if (ev.data.name === 'image') {
                                                            ev.data.definition.onShow = function () {
                                                                this.hide();
                                                                halchalOpenImageModal(ev.editor);
                                                                return false;
                                                            };
                                                        }
                                                        if (ev.data.name === 'iframe') {
                                                            ev.data.definition.onShow = function () {
                                                                this.hide();
                                                                halchalOpenVideoModal(ev.editor);
                                                                return false;
                                                            };
                                                        }
                                                    });

                                                    function stripHtml(html) {
                                                        if (!html) return '';
                                                        var div = document.createElement('div');
                                                        div.innerHTML = html;
                                                        return (div.textContent || div.innerText || '').replace(/\s+/g, ' ').trim();
                                                    }
                                                    function suggestSeo() {
                                                        var title = ($('#newsTitle').val() || '').trim();
                                                        var short = '';
                                                        var content = '';
                                                        if (typeof CKEDITOR !== 'undefined') {
                                                            if (CKEDITOR.instances['content-editor']) short = stripHtml(CKEDITOR.instances['content-editor'].getData());
                                                            if (CKEDITOR.instances['scontent-editor']) content = stripHtml(CKEDITOR.instances['scontent-editor'].getData());
                                                        }
                                                        if (!short) short = ($('#content-editor').val() || '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
                                                        if (!content) content = ($('#scontent-editor').val() || '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
                                                        var text = short || content;
                                                        var maxDesc = 155;
                                                        var metaDesc = title;
                                                        if (text) {
                                                            metaDesc = title + ' — ' + text;
                                                            if (metaDesc.length > maxDesc) metaDesc = metaDesc.substring(0, maxDesc - 1) + '…';
                                                        }
                                                        $('#meta_description').val(metaDesc);
                                                        updateMetaDescCount();
                                                    }
                                                    function updateMetaDescCount() {
                                                        var len = $('#meta_description').val().length;
                                                        $('#meta_desc_count').text(len + ' / 155');
                                                    }
                                                    $('#meta_description').on('input', updateMetaDescCount);
                                                    $(document).ready(function() { updateMetaDescCount(); });
                                                    $('#suggest-seo').on('click', suggestSeo);

                                                    function getKeywordTokens() {
                                                        var $field = $('#newsKeywords');
                                                        var tokens = [];
                                                        if ($field.data('tokenfield')) {
                                                            try {
                                                                var raw = $field.tokenfield('getTokens');
                                                                tokens = (raw && raw.length) ? raw.map(function(t) { return (typeof t === 'string' ? t : (t.value || t.label || t)); }) : [];
                                                            } catch (err) { tokens = ($field.val() || '').split(/\s*,\s*/).filter(Boolean); }
                                                        } else {
                                                            tokens = ($field.val() || '').split(/\s*,\s*/).map(function(s) { return s.trim(); }).filter(Boolean);
                                                        }
                                                        return tokens;
                                                    }
                                                    function setKeywordTokens(tokens) {
                                                        var $field = $('#newsKeywords');
                                                        var val = (tokens && tokens.length) ? tokens.join(', ') : '';
                                                        if ($field.data('tokenfield')) {
                                                            try { $field.tokenfield('setTokens', tokens); } catch (err) { }
                                                        }
                                                        $field.val(val);
                                                        var named = document.querySelector('input[name="keyword"]');
                                                        if (named && named !== $field[0]) named.value = val;
                                                        else if (named) named.value = val;
                                                        $('.news-quick-tag-btn').each(function() {
                                                            var t = $(this).attr('data-tag') || $(this).data('tag');
                                                            $(this).toggleClass('btn-primary tag-included', t && tokens.indexOf(t) !== -1).toggleClass('btn-default', !t || tokens.indexOf(t) === -1);
                                                        });
                                                    }
                                                    $(document).on('click', '.news-quick-tag-btn', function(e) {
                                                        e.preventDefault();
                                                        var tag = $(this).attr('data-tag') || $(this).data('tag');
                                                        if (!tag) return;
                                                        var tokens = getKeywordTokens();
                                                        if (tokens.indexOf(tag) === -1) tokens.push(tag);
                                                        setKeywordTokens(tokens);
                                                    });
                                                    $(document).on('tokenfield:createdtoken tokenfield:removedtoken', '#newsKeywords', function() {
                                                        var tokens = getKeywordTokens();
                                                        $('.news-quick-tag-btn').each(function() {
                                                            var t = $(this).attr('data-tag') || $(this).data('tag');
                                                            $(this).toggleClass('btn-primary tag-included', t && tokens.indexOf(t) !== -1).toggleClass('btn-default', !t || tokens.indexOf(t) === -1);
                                                        });
                                                    });
                                                    $(function() {
                                                        var tokens = getKeywordTokens();
                                                        $('.news-quick-tag-btn').each(function() {
                                                            var t = $(this).attr('data-tag') || $(this).data('tag');
                                                            $(this).toggleClass('btn-primary tag-included', t && tokens.indexOf(t) !== -1).toggleClass('btn-default', !t || tokens.indexOf(t) === -1);
                                                        });
                                                    });
                                                    function halchalSyncEditorsBeforeSubmit() {
                                                        if (typeof CKEDITOR === 'undefined') {
                                                            return;
                                                        }
                                                        ['content-editor', 'scontent-editor'].forEach(function (name) {
                                                            var ed = CKEDITOR.instances[name];
                                                            if (ed) {
                                                                ed.updateElement();
                                                            }
                                                        });
                                                    }

                                                    function halchalPrepareNewsFormSubmit() {
                                                        halchalSyncEditorsBeforeSubmit();
                                                        var tokens = getKeywordTokens();
                                                        var val = (tokens && tokens.length) ? tokens.join(', ') : '';
                                                        var inp = document.querySelector('#form-data input[name="keyword"]');
                                                        if (inp) inp.value = val;
                                                    }

                                                    $('#form-data').on('submit', function() {
                                                        halchalPrepareNewsFormSubmit();
                                                    });
                                                    $('#form-data button[type="submit"]').on('click', function() {
                                                        halchalPrepareNewsFormSubmit();
                                                    });
                                                    $('#suggest-tags').on('click', function() {
                                                        var title = ($('#newsTitle').val() || '').trim();
                                                        var short = '';
                                                        var content = '';
                                                        if (typeof CKEDITOR !== 'undefined') {
                                                            if (CKEDITOR.instances['content-editor']) short = (CKEDITOR.instances['content-editor'].getData() || '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
                                                            if (CKEDITOR.instances['scontent-editor']) content = (CKEDITOR.instances['scontent-editor'].getData() || '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
                                                        }
                                                        var existing = ($('#newsKeywords').val() || '').trim();
                                                        var $btn = $(this).prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Suggesting…');
                                                        $.ajax({
                                                            type: 'POST',
                                                            url: 'ajax/suggest-tags.php',
                                                            data: { title: title, shortdesc: short, content: content, keyword: existing },
                                                            dataType: 'json',
                                                            success: function(data) {
                                                                if (data.suggested !== undefined && data.suggested !== '') {
                                                                    var tokens = (data.suggested + '').split(/\s*,\s*/).filter(Boolean);
                                                                    if ($('#newsKeywords').data('tokenfield')) {
                                                                        $('#newsKeywords').tokenfield('setTokens', tokens);
                                                                    } else {
                                                                        $('#newsKeywords').val(data.suggested);
                                                                    }
                                                                }
                                                            },
                                                            complete: function() {
                                                                $btn.prop('disabled', false).html('<i class="fa fa-tags"></i> Suggest tags from content');
                                                            }
                                                        });
                                                    });
                                                </script>

<script src="ajax/pagination.js"></script> 
