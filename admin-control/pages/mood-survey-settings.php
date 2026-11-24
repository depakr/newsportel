<?php
if ($previlage != 'All') {
    echo '<p class="alert alert-warning">Access denied.</p>';
    return;
}
$settings = $obj->getSiteSettings();
$show = isset($settings['mood_survey_frontend_enabled']) ? $settings['mood_survey_frontend_enabled'] : '1';
$home = isset($settings['mood_survey_homepage_enabled']) ? $settings['mood_survey_homepage_enabled'] : '0';
$active = $obj->getMoodSurveyResults();
$history = $obj->getMoodSurveyHistory(25);
$pageUrl = rtrim(SITE_URL, '/') . '/survey.php';
require_once dirname(__DIR__, 2) . '/inc/survey/survey_helpers.php';
$share = survey_get_social_share_data($active, $pageUrl, $settings);
$titleVal = isset($active['title']) ? $active['title'] : '';
$questionVal = isset($active['question']) ? $active['question'] : '';
$taliVal = isset($active['tali_label']) ? $active['tali_label'] : 'ताली';
$galiVal = isset($active['gali_label']) ? $active['gali_label'] : 'गाली';
$votingOpen = !empty($active['voting_open']);
$showBefore = !isset($active['show_results_before_vote']) || !empty($active['show_results_before_vote']);
?>
<style>
.ms-admin { font-size: 14px; }
.ms-admin h2 { margin-top: 0; }
.ms-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin: 12px 0 18px; }
.ms-stat {
    background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 14px 12px; text-align: center;
    box-shadow: 0 1px 2px rgba(0,0,0,.04);
}
.ms-stat strong { display: block; font-size: 26px; line-height: 1.1; margin: 4px 0; }
.ms-stat span { color: #64748b; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .03em; }
.ms-stat--tali strong { color: #15803d; }
.ms-stat--gali strong { color: #b91c1c; }
.ms-stat--total strong { color: #0f172a; }
.ms-stat--lead strong { color: #c2410c; font-size: 16px; margin-top: 10px; }
.ms-bar { display:flex; height:12px; border-radius:999px; overflow:hidden; background:#eef2f7; margin: 8px 0 16px; }
.ms-bar__tali { background:#16a34a; }
.ms-bar__gali { background:#dc2626; }
.ms-panels { display:grid; grid-template-columns: 1.2fr .8fr; gap: 16px; }
.ms-card {
    background:#fff; border:1px solid #e5e7eb; border-radius:12px; padding:16px 18px; margin-bottom:16px;
    box-shadow: 0 1px 2px rgba(0,0,0,.04);
}
.ms-card h3 { margin: 0 0 12px; font-size: 16px; }
.ms-card .help-block { margin-top: 0; }
.ms-actions { display:flex; flex-wrap:wrap; gap:8px; margin-top:12px; }
.ms-badge { display:inline-block; padding:3px 8px; border-radius:999px; font-size:11px; font-weight:700; }
.ms-badge--live { background:#ecfdf5; color:#15803d; }
.ms-badge--closed { background:#f1f5f9; color:#475569; }
.ms-history-q { max-width: 320px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.ms-share-box { width:100%; min-height:140px; font-family: inherit; }
@media (max-width: 991px) {
    .ms-grid { grid-template-columns: 1fr 1fr; }
    .ms-panels { grid-template-columns: 1fr; }
}
</style>

<div class="ms-admin">
<article class="module">
    <header>
        <h2>ताली र गाली <small style="font-weight:600;color:#64748b;">Topic Survey</small></h2>
    </header>
    <section>
        <p class="help-block">
            सार्वजनिक पृष्ठ:
            <a href="<?php echo htmlspecialchars($pageUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener"><strong>survey.php</strong></a>
            &nbsp;·&nbsp;
            <?php if ($votingOpen): ?>
                <span class="ms-badge ms-badge--live">LIVE मतदान खुला</span>
            <?php else: ?>
                <span class="ms-badge ms-badge--closed">मतदान बन्द</span>
            <?php endif; ?>
        </p>

        <div class="ms-grid">
            <div class="ms-stat ms-stat--tali">
                <span>👏 <?php echo htmlspecialchars($taliVal, ENT_QUOTES, 'UTF-8'); ?></span>
                <strong><?php echo (int) $active['tali_pct']; ?>%</strong>
                <small><?php echo (int) $active['tali']; ?> मत</small>
            </div>
            <div class="ms-stat ms-stat--gali">
                <span>👎 <?php echo htmlspecialchars($galiVal, ENT_QUOTES, 'UTF-8'); ?></span>
                <strong><?php echo (int) $active['gali_pct']; ?>%</strong>
                <small><?php echo (int) $active['gali']; ?> मत</small>
            </div>
            <div class="ms-stat ms-stat--total">
                <span>जम्मा</span>
                <strong><?php echo (int) $active['total']; ?></strong>
                <small>कुल मत</small>
            </div>
            <div class="ms-stat ms-stat--lead">
                <span>अग्रता</span>
                <strong>
                    <?php
                    if (!empty($active['winner']) && $active['winner'] === 'tali') {
                        echo '👏 ' . htmlspecialchars($taliVal, ENT_QUOTES, 'UTF-8');
                    } elseif (!empty($active['winner']) && $active['winner'] === 'gali') {
                        echo '👎 ' . htmlspecialchars($galiVal, ENT_QUOTES, 'UTF-8');
                    } elseif ((int) $active['total'] > 0) {
                        echo 'बराबर';
                    } else {
                        echo '—';
                    }
                    ?>
                </strong>
            </div>
        </div>
        <div class="ms-bar" aria-hidden="true">
            <div class="ms-bar__tali" style="width:<?php echo (int) $active['tali_pct']; ?>%"></div>
            <div class="ms-bar__gali" style="width:<?php echo (int) $active['gali_pct']; ?>%"></div>
        </div>

        <div class="ms-panels">
            <div>
                <div class="ms-card">
                    <h3>सक्रिय सर्वेक्षण सम्पादन</h3>
                    <form method="post" action="?fol=actpages&amp;page=act_mood_survey_settings">
                        <div class="form-group">
                            <label>छोटो शीर्षक (optional)</label>
                            <input type="text" class="form-control" name="mood_survey_title" value="<?php echo htmlspecialchars($titleVal, ENT_QUOTES, 'UTF-8'); ?>" maxlength="180" placeholder="उदा: बस्नेतको भविष्यवाणी">
                        </div>
                        <div class="form-group">
                            <label>प्रश्न / विषय <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="mood_survey_question" rows="5" required maxlength="2000" placeholder="लामो समाचार/प्रश्न यहाँ लेख्नुहोस्…"><?php echo htmlspecialchars($questionVal, ENT_QUOTES, 'UTF-8'); ?></textarea>
                            <p class="help-block">लामो प्रश्न OK — सार्वजनिक पृष्ठमा पूर्ण देखिन्छ।</p>
                        </div>
                        <div class="row">
                            <div class="col-sm-6 form-group">
                                <label>ताली label</label>
                                <input type="text" class="form-control" name="mood_survey_tali_label" value="<?php echo htmlspecialchars($taliVal, ENT_QUOTES, 'UTF-8'); ?>" maxlength="40">
                            </div>
                            <div class="col-sm-6 form-group">
                                <label>गाली label</label>
                                <input type="text" class="form-control" name="mood_survey_gali_label" value="<?php echo htmlspecialchars($galiVal, ENT_QUOTES, 'UTF-8'); ?>" maxlength="40">
                            </div>
                        </div>
                        <div class="form-group">
                            <label><input type="checkbox" name="mood_survey_voting_open" value="1" <?php echo $votingOpen ? 'checked' : ''; ?>> Voting open</label>
                        </div>
                        <div class="form-group">
                            <label><input type="checkbox" name="mood_survey_show_results_before_vote" value="1" <?php echo $showBefore ? 'checked' : ''; ?>> Show live results before user votes</label>
                        </div>
                        <div class="ms-actions">
                            <button type="submit" name="btn_mood_survey_update" value="1" class="btn btn-primary">Update active</button>
                            <button type="submit" name="btn_mood_survey_publish" value="1" class="btn btn-warning" onclick="return confirm('नयाँ सर्वेक्षण सुरु गर्ने? अहिलेको नतिजा इतिहासमा सुरक्षित हुन्छ र मत शून्यबाट सुरु हुन्छ।');">Publish as NEW topic</button>
                        </div>
                    </form>
                    <form method="post" action="?fol=actpages&amp;page=act_mood_survey_settings" style="margin-top:10px;">
                        <div class="ms-actions">
                            <?php if ($votingOpen): ?>
                                <button type="submit" name="btn_mood_survey_close" value="1" class="btn btn-default">Close voting</button>
                            <?php else: ?>
                                <button type="submit" name="btn_mood_survey_open" value="1" class="btn btn-success">Re-open voting</button>
                            <?php endif; ?>
                            <button type="submit" name="btn_mood_survey_reset" value="1" class="btn btn-danger" onclick="return confirm('सक्रिय सर्वेक्षणका सबै मत मेट्ने? यो उल्ट्याउन सकिँदैन।');">Reset votes</button>
                        </div>
                    </form>
                </div>

                <div class="ms-card">
                    <h3>साइट दृश्यता</h3>
                    <form method="post" action="?fol=actpages&amp;page=act_mood_survey_settings">
                        <div class="form-group">
                            <label><input type="checkbox" name="mood_survey_frontend_enabled" value="1" <?php echo ($show === '1') ? 'checked' : ''; ?>> Show page &amp; menu (ताली र गाली)</label>
                        </div>
                        <div class="form-group">
                            <label><input type="checkbox" name="mood_survey_homepage_enabled" value="1" <?php echo ($home === '1') ? 'checked' : ''; ?>> Allow homepage block (also enable in Homepage layout)</label>
                        </div>
                        <button type="submit" name="btn_mood_survey_settings" value="1" class="btn btn-primary">Save visibility</button>
                    </form>
                </div>
            </div>

            <div>
                <div class="ms-card">
                    <h3>नतिजा शेयर</h3>
                    <p class="help-block">Facebook / X / WhatsApp / copy — अन्य feature जस्तै।</p>
                    <?php survey_render_share_bar($share, 'admin'); ?>
                    <textarea class="form-control ms-share-box" readonly onclick="this.select();"><?php echo htmlspecialchars(survey_build_share_message($active, $pageUrl, $settings), ENT_QUOTES, 'UTF-8'); ?></textarea>
                </div>
            </div>
        </div>

        <?php if (!empty($history)): ?>
        <div class="ms-card">
            <h3>सर्वेक्षण इतिहास</h3>
            <div class="table-responsive">
                <table class="table table-striped table-condensed">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>स्थिति</th>
                            <th>प्रश्न</th>
                            <th>ताली</th>
                            <th>गाली</th>
                            <th>जम्मा</th>
                            <th>शेयर</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($history as $row):
                            $rowShare = survey_get_social_share_data($row, $pageUrl, $settings);
                            $qShort = survey_excerpt(isset($row['question']) ? $row['question'] : '', 70);
                            ?>
                        <tr>
                            <td>#<?php echo (int) $row['id']; ?></td>
                            <td>
                                <?php if ($row['status'] === 'active'): ?>
                                    <span class="ms-badge ms-badge--live">active</span>
                                <?php else: ?>
                                    <span class="ms-badge ms-badge--closed">closed</span>
                                <?php endif; ?>
                            </td>
                            <td class="ms-history-q" title="<?php echo htmlspecialchars(isset($row['question']) ? $row['question'] : '', ENT_QUOTES, 'UTF-8'); ?>">
                                <?php echo htmlspecialchars($qShort, ENT_QUOTES, 'UTF-8'); ?>
                            </td>
                            <td><?php echo (int) $row['tali_pct']; ?>% (<?php echo (int) $row['tali']; ?>)</td>
                            <td><?php echo (int) $row['gali_pct']; ?>% (<?php echo (int) $row['gali']; ?>)</td>
                            <td><?php echo (int) $row['total']; ?></td>
                            <td>
                                <button type="button" class="btn btn-xs btn-default ms-copy-hist"
                                    data-msg="<?php echo htmlspecialchars(survey_build_share_message($row, $pageUrl, $settings), ENT_QUOTES, 'UTF-8'); ?>">Copy</button>
                                <a class="btn btn-xs btn-default" target="_blank" rel="noopener" href="<?php echo htmlspecialchars($rowShare['facebook'], ENT_QUOTES, 'UTF-8'); ?>">FB</a>
                                <a class="btn btn-xs btn-default" target="_blank" rel="noopener" href="<?php echo htmlspecialchars($rowShare['whatsapp'], ENT_QUOTES, 'UTF-8'); ?>">WA</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <script>
        (function () {
            document.querySelectorAll('.ms-copy-hist').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var text = btn.getAttribute('data-msg') || '';
                    if (!text) return;
                    var done = function () {
                        var old = btn.textContent;
                        btn.textContent = 'Copied!';
                        setTimeout(function () { btn.textContent = old; }, 1500);
                    };
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(text).then(done).catch(function () { window.prompt('Copy:', text); });
                    } else {
                        window.prompt('Copy:', text);
                    }
                });
            });
        })();
        </script>
        <?php endif; ?>
    </section>
</article>
</div>
