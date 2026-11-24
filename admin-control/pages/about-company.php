<?php
if (isset($_GET['id']) && (int) $_GET['id'] > 0) {
    $action = 'edit';
    $id = (int) $_GET['id'];
    $obj->ensureContactPageColumns();
    $row = $obj->getDataByField('p01pages', 'cat01id', $id);
} else {
    $action = 'edit';
    $id = 2;
    $obj->ensureContactPageColumns();
    $row = $obj->getDataByField('p01pages', 'cat01id', $id);
}
$isContactFooter = (isset($id) && (int) $id === 2);
?>

<form method="post" action="?fol=actpages&amp;page=act_adedpage" enctype="multipart/form-data">
    <div class="row">
        <div class="col-sm-8 col-md-8  col-lg-9">
            <article class="module">
                <header>
                    <h2><?php echo isset($row['cat01category']) ? htmlspecialchars($row['cat01category'], ENT_QUOTES, 'UTF-8') : 'Page'; ?></h2>
                    <?php if ($isContactFooter): ?>
                    <p class="text-muted small" style="margin:8px 0 0;">यी विवरण साइटको फुटर (३ कलम लेआउट) मा देखिन्छन्।</p>
                    <?php endif; ?>
                </header>
                <section>
                    <?php if (!$isContactFooter) { ?>

                        <div class="form-group">
                            <label>Description</label>
                            <textarea id="scontent-editor" name="desc" class="form-control"><?php if (isset($row)) echo stripslashes($row['p01desc']); ?></textarea>
                        </div>
                    <?php } else { ?>

                        <h4 class="text-primary">फुटर — संस्था र दर्ता</h4>
                        <div class="form-group">
                            <label for="footer_org_name">संस्थाको नाम (Footer)</label>
                            <input type="text" name="footer_org_name" id="footer_org_name" class="form-control" value="<?php if (isset($row['footer_org_name'])) echo htmlspecialchars(stripslashes($row['footer_org_name']), ENT_QUOTES, 'UTF-8'); ?>" placeholder="जस्तै: हालचाल मिडिया प्रा.लि.">
                        </div>
                        <div class="form-group">
                            <label for="footer_chairperson">अध्यक्ष</label>
                            <input type="text" name="footer_chairperson" id="footer_chairperson" class="form-control" value="<?php if (isset($row['footer_chairperson'])) echo htmlspecialchars(stripslashes($row['footer_chairperson']), ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="form-group">
                            <label for="footer_editor">सम्पादक</label>
                            <input type="text" name="footer_editor" id="footer_editor" class="form-control" value="<?php if (isset($row['footer_editor'])) echo htmlspecialchars(stripslashes($row['footer_editor']), ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="form-group">
                            <label for="Owner">प्रबन्ध निर्देशक</label>
                            <input type="text" name="owner" id="Owner" class="form-control" value="<?php if (isset($row['owner'])) echo htmlspecialchars(stripslashes($row['owner']), ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="form-group">
                            <label for="footer_company_reg">कम्पनी दर्ता नं.</label>
                            <input type="text" name="footer_company_reg" id="footer_company_reg" class="form-control" value="<?php if (isset($row['footer_company_reg'])) echo htmlspecialchars(stripslashes($row['footer_company_reg']), ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="form-group">
                            <label for="register_number">आमसंचार / सूचना विभाग दर्ता नं.</label>
                            <input type="text" name="register_number" id="register_number" class="form-control" value="<?php if (isset($row['register_number'])) echo htmlspecialchars(stripslashes($row['register_number']), ENT_QUOTES, 'UTF-8'); ?>">
                        </div>

                        <h4 class="text-primary" style="margin-top:20px;">सम्पर्क</h4>
                        <div class="form-group">
                            <label for="companyAddress">ठेगाना</label>
                            <input type="text" name="address" id="companyAddress" class="form-control" value="<?php if (isset($row['p01address'])) echo htmlspecialchars(stripslashes($row['p01address']), ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="form-group">
                            <label for="companyContact">सम्पर्क (फोन — धेरै भए कमाले छुट्याउनुहोस्)</label>
                            <input type="text" name="contact" id="companyContact" class="form-control" value="<?php if (isset($row['p01contact'])) echo htmlspecialchars(stripslashes($row['p01contact']), ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="form-group">
                            <label for="companyEmail">इमेल</label>
                            <input type="text" name="email" id="companyEmail" class="form-control" value="<?php if (isset($row['p01email'])) echo htmlspecialchars(stripslashes($row['p01email']), ENT_QUOTES, 'UTF-8'); ?>" placeholder="info@example.com, ads@example.com">
                        </div>

                        <h4 class="text-primary" style="margin-top:20px;">विज्ञापनका लागि सम्पर्क</h4>
                        <div class="form-group">
                            <label for="footer_ad_email">विज्ञापन इमेल</label>
                            <input type="text" name="footer_ad_email" id="footer_ad_email" class="form-control" value="<?php if (isset($row['footer_ad_email'])) echo htmlspecialchars(stripslashes($row['footer_ad_email']), ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="form-group">
                            <label for="footer_ad_contact">विज्ञापन फोन</label>
                            <input type="text" name="footer_ad_contact" id="footer_ad_contact" class="form-control" value="<?php if (isset($row['footer_ad_contact'])) echo htmlspecialchars(stripslashes($row['footer_ad_contact']), ENT_QUOTES, 'UTF-8'); ?>">
                        </div>

                        <h4 class="text-primary" style="margin-top:20px;">सामाजिक संजाल</h4>
                        <div class="form-group">
                            <label for="facebookProfileURL">Facebook Page (username वा पूरा URL)</label>
                            <div class="input-group">
                                <div class="input-group-addon">facebook.com/</div>
                                <input type="text" name="fb" id="facebookProfileURL" class="form-control" value="<?php if (isset($row['p01fb'])) echo htmlspecialchars(stripslashes($row['p01fb']), ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                            <p class="help-block">फुटरमा Facebook Page प्लगइन देखिन्छ।</p>
                        </div>
                        <div class="form-group">
                            <label for="twitterProfileURL">Twitter / X</label>
                            <div class="input-group">
                                <div class="input-group-addon">twitter.com/</div>
                                <input type="text" name="twitter" id="twitterProfileURL" class="form-control" value="<?php if (isset($row['p01twitter'])) echo htmlspecialchars(stripslashes($row['p01twitter']), ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="youTubeChanel">YouTube</label>
                            <div class="input-group">
                                <div class="input-group-addon">youtube.com/</div>
                                <input type="text" name="yt" id="youTubeChanel" class="form-control" value="<?php if (isset($row['p01yt'])) echo htmlspecialchars(stripslashes($row['p01yt']), ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="tiktokProfileURL">TikTok</label>
                            <div class="input-group">
                                <div class="input-group-addon">tiktok.com/@</div>
                                <input type="text" name="tiktok" id="tiktokProfileURL" class="form-control" value="<?php if (isset($row['p01tiktok'])) echo htmlspecialchars(stripslashes($row['p01tiktok']), ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="googlePlusProfileURL">Google Plus (वैकल्पिक)</label>
                            <div class="input-group">
                                <div class="input-group-addon">plus.google.com/</div>
                                <input type="text" name="google" id="googlePlusProfileURL" class="form-control" value="<?php if (isset($row['p01google'])) echo htmlspecialchars(stripslashes($row['p01google']), ENT_QUOTES, 'UTF-8'); ?>">
                            </div>
                        </div>
                    <?php } ?>

                </section>
            </article>
        </div>

    <div class="col-sm-4 col-md-4 col-lg-3">
        <article class="module margin-top">
                <header>
                    <h2>Logo</h2>
                </header>
                <section>
                    <div class="bs-upload-image" id="thumbnail">
                        <?php
                        if (isset($row) && !empty($row['p01image'])) {
                            $logoPreview = UPLOADS . 'pages/' . $row['p01image'];
                            $thumbPath = (defined('APP_ROOT') ? APP_ROOT : dirname(dirname(__DIR__))) . '/uploads/pages/thumbs/' . $row['p01image'];
                            if (is_file($thumbPath)) {
                                $logoPreview = UPLOADS . 'pages/thumbs/' . $row['p01image'];
                            }
                            echo '<img src="' . htmlspecialchars($logoPreview, ENT_QUOTES, 'UTF-8') . '?t=' . time() . '" alt="Footer logo">';
                        }
                        ?>
                    </div>
                    <div class="form-group">
                        <label for="image">Footer logo (PNG/JPG)</label>
                        <input type="file" name="image" accept="image/png,image/jpeg,image/gif,image/webp" onchange="readURL(this);" class="form-control" id="image">
                        <p class="help-block">देखिने ठाउँ: साइटको फुटर (बायाँ कलम)। Publish थिचेपछि होमपेज रिफ्रेस गर्नुहोस्।</p>
                    </div>

                </section>
            </article>


            <input type="hidden" name="id" value="<?php echo isset($id) ? (int) $id : 0; ?>" />
                <button type="submit" name="btn_submit" class="btn margin-top btn-primary btn-lg btn-block">Publish</button>
             </div>

    </div>
</form>
<?php if (!$isContactFooter): ?>
<script src="<?php echo EDITIOR ?>ckeditor.js"></script>
<script>
    CKEDITOR.replace('scontent-editor', {
        toolbar: 'MyToolbar',
        filebrowserBrowseUrl: '<?php echo FILEMANAGER ?>dialog.php?type=2&editor=ckeditor&fldr=files',
        filebrowserUploadUrl: '<?php echo FILEMANAGER ?>dialog.php?type=2&editor=ckeditor&fldr=files',
        filebrowserImageBrowseUrl: '<?php echo FILEMANAGER ?>dialog.php?type=1&editor=ckeditor&fldr=files'
    });
</script>
<?php endif; ?>
