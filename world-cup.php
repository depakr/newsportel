<?php
require_once __DIR__ . '/system/application_top.php';
if (!$obj->isWorldCupFrontendEnabled()) {
    header('Location: ' . rtrim(SITE_URL, '/') . '/index.php', true, 302);
    exit;
}

require_once __DIR__ . '/inc/worldcup/worldcup_helpers.php';

$thePage = 'world-cup';
$tab = isset($_GET['tab']) ? trim((string) $_GET['tab']) : 'live';
$validTabs = array('live', 'groups', 'fixtures', 'knockout');
if (!in_array($tab, $validTabs, true)) {
    $tab = 'live';
}

$wc_ttl = max(30, min(300, (int) $obj->getSiteSetting('world_cup_cache_ttl', '60')));
$wc_pin = $obj->getSiteSetting('world_cup_pin_match_id', '');
$wc_data = wc_load_dataset($wc_ttl);
$wc_games = $wc_data['games'];
$wc_live = wc_filter_live_games($wc_games);
$wc_today = wc_filter_today_games($wc_games);
$wc_groups = wc_build_groups_tables($wc_data['groups_raw'], $wc_data['teams_index']);
$wc_knockout = wc_filter_knockout_games($wc_games);
$wc_ajax = rtrim(SITE_URL, '/') . '/ajax/world-cup.php';
$wc_refresh = max(0, (int) $obj->getSiteSetting('world_cup_auto_refresh', '60'));
$baseUrl = rtrim(SITE_URL, '/') . '/world-cup.php';

include __DIR__ . '/inc/headerSec.php';
?>
<body>
<?php include __DIR__ . '/inc/header.php'; ?>
<link rel="stylesheet" href="<?php echo SITE_URL; ?>assets/css/halchal-world-cup.css?v=9">
<main id="main-content" class="site-section halchal-wc-page" data-wc-page="1" data-wc-url="<?php echo htmlspecialchars($wc_ajax, ENT_QUOTES, 'UTF-8'); ?>" data-wc-refresh="<?php echo (int) $wc_refresh; ?>">
    <div class="container margin-top margin-bottom">
        <article class="module">
            <div class="halchal-wc-hero">
                <h1>फिफा विश्वकप २०२६</h1>
                <p>४८ देश · १२ समूह · १०४ खेल · जुन ११ – जुलाई १९, २०२६</p>
                <p class="halchal-wc-disclaimer"><i class="fa fa-info-circle"></i> यो पृष्ठ जानकारीका लागि मात्र हो। स्कोर र तालिका बाह्य स्रोतबाट स्वतः अपडेट हुन्छ।</p>
            </div>

            <nav class="halchal-wc-tabs" aria-label="विश्वकप खण्ड">
                <a class="halchal-wc-tab<?php echo $tab === 'live' ? ' is-active' : ''; ?>" href="<?php echo htmlspecialchars($baseUrl . '?tab=live', ENT_QUOTES, 'UTF-8'); ?>">लाइभ / आज</a>
                <a class="halchal-wc-tab<?php echo $tab === 'groups' ? ' is-active' : ''; ?>" href="<?php echo htmlspecialchars($baseUrl . '?tab=groups', ENT_QUOTES, 'UTF-8'); ?>">समूह तालिका</a>
                <a class="halchal-wc-tab<?php echo $tab === 'fixtures' ? ' is-active' : ''; ?>" href="<?php echo htmlspecialchars($baseUrl . '?tab=fixtures', ENT_QUOTES, 'UTF-8'); ?>">सबै खेल</a>
                <a class="halchal-wc-tab<?php echo $tab === 'knockout' ? ' is-active' : ''; ?>" href="<?php echo htmlspecialchars($baseUrl . '?tab=knockout', ENT_QUOTES, 'UTF-8'); ?>">नकआउट</a>
            </nav>
            <p class="halchal-wc-tab-hint">
                <?php
                if ($tab === 'live') {
                    echo 'अहिले चलिरहेका र आज हुने खेलहरू यहाँ हेर्नुहोस्।';
                } elseif ($tab === 'groups') {
                    echo 'प्रत्येक समूहमा कुन टोली कति अंकमा छ — सजिलो तालिका।';
                } elseif ($tab === 'fixtures') {
                    echo 'विश्वकपका सबै खेलको मिति र समय।';
                } else {
                    echo 'शीर्ष ३२, १६, क्वार्टर, सेमी र फाइनल खेल।';
                }
                ?>
            </p>

            <div class="halchal-wc-toolbar">
                <button type="button" class="halchal-wc-refresh-btn" id="halchal-wc-page-refresh">ताजा अपडेट</button>
                <span class="halchal-wc-updated" id="halchal-wc-page-updated" aria-live="polite"></span>
            </div>

            <?php if ($tab === 'live'): ?>
                <section id="halchal-wc-panel-live">
                    <h2 class="halchal-wc-section-title">लाइभ खेल</h2>
                    <?php if (!empty($wc_live)): ?>
                        <div class="halchal-wc-grid halchal-wc-grid--2">
                            <?php foreach ($wc_live as $m): echo wc_render_match_card($m); endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="halchal-wc-empty">अहिले कुनै लाइभ खेल छैन। केही बेरपछि फेरि हेर्नुहोस्।</p>
                    <?php endif; ?>

                    <h2 class="halchal-wc-section-title" style="margin-top:1.25rem;">आजका खेल</h2>
                    <?php if (!empty($wc_today)): ?>
                        <div class="halchal-wc-grid halchal-wc-grid--2">
                            <?php foreach ($wc_today as $m): echo wc_render_match_card($m); endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="halchal-wc-empty">आज कुनै खेल तोकिएको छैन।</p>
                    <?php endif; ?>
                </section>

            <?php elseif ($tab === 'groups'): ?>
                <section id="halchal-wc-panel-groups">
                    <h2 class="halchal-wc-section-title">समूह चरण तालिका (A–L)</h2>
                    <?php if (!empty($wc_groups)): ?>
                        <div class="halchal-wc-groups">
                            <?php foreach ($wc_groups as $groupKey => $standings): ?>
                                <div class="halchal-wc-group-card">
                                    <h3>समूह <?php echo htmlspecialchars($groupKey, ENT_QUOTES, 'UTF-8'); ?></h3>
                                    <table class="halchal-wc-table">
                                        <thead>
                                            <tr>
                                                <th class="team-cell">टोली</th>
                                                <th>खेले</th>
                                                <th>जित</th>
                                                <th>बराबर</th>
                                                <th>हार</th>
                                                <th>अंक</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($standings as $row): ?>
                                            <tr>
                                                <td class="team-cell">
                                                    <?php if ($row['flag'] !== ''): ?><img src="<?php echo htmlspecialchars($row['flag'], ENT_QUOTES, 'UTF-8'); ?>" alt="" width="20" height="15" loading="lazy"><?php endif; ?>
                                                    <?php echo htmlspecialchars($row['team_np'], ENT_QUOTES, 'UTF-8'); ?>
                                                </td>
                                                <td><?php echo (int) $row['played']; ?></td>
                                                <td><?php echo (int) $row['won']; ?></td>
                                                <td><?php echo (int) $row['draw']; ?></td>
                                                <td><?php echo (int) $row['lost']; ?></td>
                                                <td><strong><?php echo (int) $row['points']; ?></strong></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="halchal-wc-empty">समूह तालिका अहिले उपलब्ध छैन।</p>
                    <?php endif; ?>
                </section>

            <?php elseif ($tab === 'fixtures'): ?>
                <section id="halchal-wc-panel-fixtures">
                    <h2 class="halchal-wc-section-title">सबै खेल तालिका</h2>
                    <?php if (!empty($wc_games)): ?>
                        <div class="halchal-wc-grid halchal-wc-grid--2">
                            <?php foreach ($wc_games as $m): echo wc_render_match_card($m); endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="halchal-wc-empty">खेल तालिका लोड हुन सकेन। केही बेरपछि पुनः प्रयास गर्नुहोस्।</p>
                    <?php endif; ?>
                </section>

            <?php else: ?>
                <section id="halchal-wc-panel-knockout">
                    <h2 class="halchal-wc-section-title">नकआउट चरण</h2>
                    <p style="color:#64748b;font-size:0.9rem;margin:-0.35rem 0 0.85rem;">३२ को शीर्ष ३२ · शीर्ष १६ · क्वार्टर · सेमी · फाइनल</p>
                    <?php if (!empty($wc_knockout)): ?>
                        <div class="halchal-wc-knockout-list">
                            <?php foreach ($wc_knockout as $m): echo wc_render_match_card($m); endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="halchal-wc-empty">नकआउट चरणका खेल अझै सुरु भएका छैनन्।</p>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        </article>
    </div>
</main>
<?php include __DIR__ . '/inc/footer.php'; ?>
