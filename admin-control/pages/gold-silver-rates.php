<?php
if (!($previlage == 'All' || in_array(1, $arr_prev))) {
    $obj->redirect('?page=404');
}
$obj->ensureMetalRatesTable();

if ($obj->isGoldSilverAutoSyncEnabled()) {
    $obj->maybeRunGoldSilverAutoSyncOnAdmin();
}

$latest = $obj->getLatestMetalRates();
$lastSync = $obj->getSiteSetting('gold_silver_last_sync_at', '');
$lastStatus = $obj->getSiteSetting('gold_silver_last_sync_status', '');
$lastMsg = $obj->getSiteSetting('gold_silver_last_sync_message', '');
$autoEnabled = $obj->isGoldSilverAutoSyncEnabled();
$frontendEnabled = $obj->isGoldSilverFrontendEnabled();
$sourceUrl = $obj->getGoldSilverSourceUrl();
$lastAuto = $obj->getSiteSetting('gold_silver_last_auto_run', '');
$lastManual = $obj->getSiteSetting('gold_silver_last_manual_run', '');
$cronUrl = $obj->getGoldSilverSyncCronUrl();
$cronPhpPath = str_replace('\\', '/', dirname(dirname(__DIR__)) . '/cron/gold-silver-sync-cron.php');
$publicUrl = rtrim(SITE_URL, '/') . '/gold-silver.php';
$metalImageTypes = array(
    'fine' => array('label' => 'Fine Gold (9999)', 'label_ne' => 'सुन (शुद्ध)'),
    'tejabi' => array('label' => 'Tejabi Gold', 'label_ne' => 'तेजाबी सुन'),
    'silver' => array('label' => 'Silver', 'label_ne' => 'चाँदी'),
);
$metalImageUrls = $obj->getMetalRateImagesForPublic();
?>
<article class="module">
    <header>
        <h2><i class="fa fa-diamond"></i> Gold / Silver rates (FENEGOSIDA)</h2>
    </header>
    <section>
        <p class="help-block">
            Rates are fetched automatically from the
            <a href="https://fenegosida.org/" target="_blank" rel="noopener">Federation of Nepal Gold and Silver Dealers Association (FENEGOSIDA)</a>.
            Invalid or unreadable data is <strong>never</strong> saved — your visitors only see verified numbers.
            Tejabi Gold often shows as unavailable (—) when the official site lists <code>0</code>.
        </p>

        <?php if ($lastSync !== ''): ?>
            <p class="help-block">
                <strong>Last sync:</strong> <?php echo htmlspecialchars($lastSync, ENT_QUOTES, 'UTF-8'); ?>
                <?php if ($lastStatus !== ''): ?> — <span class="text-<?php echo $lastStatus === 'ok' ? 'success' : 'danger'; ?>"><?php echo htmlspecialchars(strtoupper($lastStatus), ENT_QUOTES, 'UTF-8'); ?></span><?php endif; ?>
                <?php if ($lastMsg !== ''): ?><br><?php echo htmlspecialchars($lastMsg, ENT_QUOTES, 'UTF-8'); ?><?php endif; ?>
            </p>
        <?php endif; ?>
        <?php if ($lastAuto !== '' || $lastManual !== ''): ?>
            <p class="help-block">
                <?php if ($lastAuto !== ''): ?><strong>Last automatic:</strong> <?php echo htmlspecialchars($lastAuto, ENT_QUOTES, 'UTF-8'); ?><?php endif; ?>
                <?php if ($lastManual !== ''): ?> &nbsp;|&nbsp; <strong>Last manual:</strong> <?php echo htmlspecialchars($lastManual, ENT_QUOTES, 'UTF-8'); ?><?php endif; ?>
            </p>
        <?php endif; ?>

        <?php if ($latest): ?>
            <table class="table table-bordered table-condensed" style="max-width:640px;">
                <thead>
                    <tr><th>Metal</th><th>Per 1 Tola (NPR)</th><th>Per 10 Gram (NPR)</th></tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Fine Gold (9999)</td>
                        <td><?php echo htmlspecialchars($obj->formatMetalRateAmount($latest['fine_gold_tola']), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($obj->formatMetalRateAmount($latest['fine_gold_10g']), ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <tr>
                        <td>Tejabi Gold</td>
                        <td><?php echo htmlspecialchars($obj->formatMetalRateAmount($latest['tejabi_gold_tola'], true), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($obj->formatMetalRateAmount($latest['tejabi_gold_10g'], true), ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                    <tr>
                        <td>Silver</td>
                        <td><?php echo htmlspecialchars($obj->formatMetalRateAmount($latest['silver_tola']), ENT_QUOTES, 'UTF-8'); ?></td>
                        <td><?php echo htmlspecialchars($obj->formatMetalRateAmount($latest['silver_10g']), ENT_QUOTES, 'UTF-8'); ?></td>
                    </tr>
                </tbody>
            </table>
            <p class="help-block">Stored for date: <strong><?php echo htmlspecialchars($latest['rate_date'], ENT_QUOTES, 'UTF-8'); ?></strong></p>
        <?php else: ?>
            <div class="alert alert-warning">No rates in database yet. Run sync below after importing SQL on this server.</div>
        <?php endif; ?>

        <hr>
        <h4><i class="fa fa-picture-o"></i> Card images (public page)</h4>
        <p class="help-block">Upload one image per metal. Shown on <a href="<?php echo htmlspecialchars($publicUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">gold-silver.php</a>. Recommended: square or portrait, at least 200×200px (PNG/JPG/WebP).</p>
        <form method="post" action="?fol=actpages&amp;page=act_gold_silver_sync" enctype="multipart/form-data" class="halchal-metal-images-form">
            <div class="row">
                <?php foreach ($metalImageTypes as $mKey => $mInfo):
                    $imgUrl = isset($metalImageUrls[$mKey]) ? $metalImageUrls[$mKey] : '';
                ?>
                <div class="col-sm-4" style="margin-bottom:16px;">
                    <div class="panel panel-default">
                        <div class="panel-heading"><strong><?php echo htmlspecialchars($mInfo['label'], ENT_QUOTES, 'UTF-8'); ?></strong><br>
                            <small><?php echo htmlspecialchars($mInfo['label_ne'], ENT_QUOTES, 'UTF-8'); ?></small></div>
                        <div class="panel-body text-center">
                            <?php if ($imgUrl !== ''): ?>
                                <img src="<?php echo htmlspecialchars($imgUrl, ENT_QUOTES, 'UTF-8'); ?>?t=<?php echo time(); ?>" alt="" class="halchal-metal-admin-preview img-thumbnail" style="max-height:120px;max-width:100%;">
                            <?php else: ?>
                                <p class="text-muted" style="min-height:80px;line-height:80px;margin:0;">No image</p>
                            <?php endif; ?>
                            <div class="form-group" style="margin-top:10px;margin-bottom:8px;">
                                <input type="file" name="metal_image_<?php echo htmlspecialchars($mKey, ENT_QUOTES, 'UTF-8'); ?>" accept="image/png,image/jpeg,image/gif,image/webp,image/svg+xml" class="form-control input-sm">
                            </div>
                            <?php if ($imgUrl !== ''): ?>
                            <label class="checkbox-inline" style="font-size:12px;">
                                <input type="checkbox" name="metal_remove_<?php echo htmlspecialchars($mKey, ENT_QUOTES, 'UTF-8'); ?>" value="1"> Remove image
                            </label>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <button type="submit" name="btn_save_gold_silver_images" class="btn btn-primary btn-sm"><i class="fa fa-upload"></i> Save card images</button>
        </form>

        <hr>
        <h4>Sync settings</h4>
        <form method="post" action="?fol=actpages&amp;page=act_gold_silver_sync" enctype="multipart/form-data" class="form-horizontal" style="margin-top:8px;">
            <div class="form-group">
                <label>Source URL</label>
                <input type="url" class="form-control" name="gold_silver_source_url" value="<?php echo htmlspecialchars($sourceUrl, ENT_QUOTES, 'UTF-8'); ?>" style="max-width:480px;">
            </div>
            <div class="checkbox">
                <label>
                    <input type="checkbox" name="gold_silver_auto_enabled" value="1" <?php echo $autoEnabled ? 'checked' : ''; ?>>
                    Enable automatic sync (every 30 minutes, 09:00–18:00 Nepal time)
                </label>
            </div>
            <div class="checkbox">
                <label>
                    <input type="checkbox" name="gold_silver_frontend_enabled" value="1" <?php echo $frontendEnabled ? 'checked' : ''; ?>>
                    Show public page &amp; menu link
                </label>
            </div>
            <button type="submit" name="btn_save_gold_silver_sync" class="btn btn-default btn-sm">Save settings</button>
        </form>

        <form method="post" action="?fol=actpages&amp;page=act_gold_silver_sync" style="margin-top:12px;" onsubmit="return confirm('Fetch latest rates from FENEGOSIDA now?');">
            <button type="submit" name="btn_sync_gold_silver_now" class="btn btn-success"><i class="fa fa-refresh"></i> Sync rates now</button>
        </form>

        <hr>
        <h4>Cron / scheduled task</h4>
        <p class="help-block">Set server cron to call this URL every hour (or every 30 minutes) during business hours:</p>
        <p><input type="text" class="form-control" readonly onclick="this.select();" value="<?php echo htmlspecialchars($cronUrl, ENT_QUOTES, 'UTF-8'); ?>"></p>
        <p class="help-block">CLI: <code>php <?php echo htmlspecialchars($cronPhpPath, ENT_QUOTES, 'UTF-8'); ?></code></p>
        <p class="help-block">Public page: <a href="<?php echo htmlspecialchars($publicUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener"><?php echo htmlspecialchars($publicUrl, ENT_QUOTES, 'UTF-8'); ?></a></p>
    </section>
</article>
