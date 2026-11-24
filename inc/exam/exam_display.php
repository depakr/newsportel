<?php
if (!isset($examData) || !is_array($examData) || empty($examData['exams'])) {
    return;
}
$exams = $examData['exams'];
$websites = isset($examData['websites']) && is_array($examData['websites']) ? $examData['websites'] : array();
$smsList = isset($examData['sms']) && is_array($examData['sms']) ? $examData['sms'] : array();
$ivrList = isset($examData['ivr']) && is_array($examData['ivr']) ? $examData['ivr'] : array();
$notices = isset($examData['notices']) && is_array($examData['notices']) ? $examData['notices'] : array();
$tips = isset($examData['tips_np']) && is_array($examData['tips_np']) ? $examData['tips_np'] : array();
$syncedAt = isset($examData['synced_at']) ? $examData['synced_at'] : '';
$pageUrl = rtrim(SITE_URL, '/') . '/exam-results.php';
$examSettings = isset($examSettings) && is_array($examSettings) ? $examSettings : (isset($obj) ? $obj->getSiteSettings() : array());
$activeExam = isset($examActiveKey) ? (string) $examActiveKey : 'all';
if ($activeExam === '') {
    $activeExam = 'all';
}
$examShare = exam_get_social_share_data($examData, $pageUrl, $examSettings, $activeExam === 'all' ? '' : $activeExam);
$filteredWebsites = exam_filter_by_exam($websites, $activeExam);
$filteredSms = exam_filter_by_exam($smsList, $activeExam);
$filteredIvr = exam_filter_by_exam($ivrList, $activeExam);
$filteredNotices = exam_filter_by_exam($notices, $activeExam);
?>
<div class="halchal-exam" data-exam-root>
    <div class="halchal-exam-hero">
        <div class="halchal-exam-hero__main">
            <span class="halchal-exam-hero__eyebrow">राष्ट्रिय परीक्षा बोर्ड (NEB)</span>
            <h2 class="halchal-exam-hero__title">परीक्षा नतिजा र सूचना</h2>
            <p class="halchal-exam-hero__desc">SEE, कक्षा ११/१२ र अन्य परीक्षाको नतिजा कसरी हेर्ने — आधिकारिक वेबसाइट, SMS र IVR सेवा एकै ठाउँमा।</p>
        </div>
        <div class="halchal-exam-hero__meta">
            <span class="halchal-exam-hero__stat"><strong><?php echo count($exams); ?></strong> परीक्षा</span>
            <span class="halchal-exam-hero__stat"><strong><?php echo count($notices); ?></strong> सूचना</span>
            <?php if ($syncedAt !== ''): ?>
            <span class="halchal-exam-hero__sync">सिंक: <?php echo htmlspecialchars($syncedAt, ENT_QUOTES, 'UTF-8'); ?></span>
            <?php endif; ?>
        </div>
    </div>

    <nav class="halchal-exam-tabs" aria-label="परीक्षा छान्नुहोस्">
        <a class="halchal-exam-tabs__btn<?php echo $activeExam === 'all' ? ' is-active' : ''; ?>"
           href="<?php echo htmlspecialchars($pageUrl, ENT_QUOTES, 'UTF-8'); ?>">सबै</a>
        <?php foreach ($exams as $exam): ?>
        <a class="halchal-exam-tabs__btn<?php echo $activeExam === $exam['key'] ? ' is-active' : ''; ?>"
           href="<?php echo htmlspecialchars(exam_page_url($pageUrl, $exam['key']), ENT_QUOTES, 'UTF-8'); ?>">
            <?php echo htmlspecialchars($exam['name_np'], ENT_QUOTES, 'UTF-8'); ?>
        </a>
        <?php endforeach; ?>
    </nav>

    <div class="halchal-exam-tabs-mobile">
        <label class="visually-hidden" for="halchal-exam-select">परीक्षा</label>
        <select id="halchal-exam-select" class="halchal-exam-tabs-mobile__select" onchange="if(this.value){window.location.href=this.value;}">
            <option value="<?php echo htmlspecialchars($pageUrl, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $activeExam === 'all' ? ' selected' : ''; ?>>सबै परीक्षा</option>
            <?php foreach ($exams as $exam): ?>
            <option value="<?php echo htmlspecialchars(exam_page_url($pageUrl, $exam['key']), ENT_QUOTES, 'UTF-8'); ?>"<?php echo $activeExam === $exam['key'] ? ' selected' : ''; ?>>
                <?php echo htmlspecialchars($exam['name_np'], ENT_QUOTES, 'UTF-8'); ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>

    <?php exam_render_share_bar($examShare); ?>

    <?php if (!empty($filteredNotices)): ?>
    <section class="halchal-exam-section" aria-label="ताजा सूचना">
        <header class="halchal-exam-section__head">
            <h3 class="halchal-exam-section__title">📢 ताजा सूचना</h3>
        </header>
        <ul class="halchal-exam-notices">
            <?php foreach ($filteredNotices as $notice): ?>
            <li class="halchal-exam-notice">
                <?php if (!empty($notice['url'])): ?>
                <a class="halchal-exam-notice__link" href="<?php echo htmlspecialchars($notice['url'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">
                    <strong class="halchal-exam-notice__title"><?php echo htmlspecialchars($notice['title_np'], ENT_QUOTES, 'UTF-8'); ?></strong>
                </a>
                <?php else: ?>
                <strong class="halchal-exam-notice__title"><?php echo htmlspecialchars($notice['title_np'], ENT_QUOTES, 'UTF-8'); ?></strong>
                <?php endif; ?>
                <span class="halchal-exam-notice__meta">
                    <?php if (!empty($notice['date'])): ?>
                    <?php echo htmlspecialchars(exam_format_date_display($notice['date']), ENT_QUOTES, 'UTF-8'); ?>
                    <?php endif; ?>
                    <?php if (!empty($notice['source_np'])): ?>
                    · <?php echo htmlspecialchars($notice['source_np'], ENT_QUOTES, 'UTF-8'); ?>
                    <?php endif; ?>
                </span>
            </li>
            <?php endforeach; ?>
        </ul>
    </section>
    <?php endif; ?>

    <div class="halchal-exam-grid">
        <?php if (!empty($filteredWebsites)): ?>
        <section class="halchal-exam-panel">
            <header class="halchal-exam-panel__head">
                <h3 class="halchal-exam-panel__title">🌐 वेबसाइटबाट हेर्नुहोस्</h3>
            </header>
            <ul class="halchal-exam-channels">
                <?php foreach ($filteredWebsites as $row): ?>
                <li class="halchal-exam-channel">
                    <a class="halchal-exam-channel__link" href="<?php echo htmlspecialchars($row['url'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">
                        <span class="halchal-exam-channel__name"><?php echo htmlspecialchars($row['name_np'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php if (!empty($row['official'])): ?>
                        <span class="halchal-exam-channel__badge">आधिकारिक</span>
                        <?php endif; ?>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
        </section>
        <?php endif; ?>

        <?php if (!empty($filteredSms) || !empty($filteredIvr)): ?>
        <section class="halchal-exam-panel">
            <header class="halchal-exam-panel__head">
                <h3 class="halchal-exam-panel__title">📱 SMS / IVR</h3>
            </header>
            <?php if (!empty($filteredSms)): ?>
            <ul class="halchal-exam-smslist">
                <?php foreach ($filteredSms as $row): ?>
                <li class="halchal-exam-sms">
                    <div class="halchal-exam-sms__top">
                        <strong class="halchal-exam-sms__provider"><?php echo htmlspecialchars($row['provider_np'], ENT_QUOTES, 'UTF-8'); ?></strong>
                        <span class="halchal-exam-sms__number"><?php echo htmlspecialchars($row['number'], ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                    <p class="halchal-exam-sms__format"><?php echo htmlspecialchars($row['format_np'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php if (!empty($row['note_np'])): ?>
                    <p class="halchal-exam-sms__note"><?php echo htmlspecialchars($row['note_np'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php endif; ?>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
            <?php if (!empty($filteredIvr)): ?>
            <ul class="halchal-exam-ivrlist">
                <?php foreach ($filteredIvr as $row): ?>
                <li class="halchal-exam-ivr">
                    <strong><?php echo htmlspecialchars($row['provider_np'], ENT_QUOTES, 'UTF-8'); ?></strong>
                    <span class="halchal-exam-ivr__num"><?php echo htmlspecialchars($row['number'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php if (!empty($row['note_np'])): ?>
                    <span class="halchal-exam-ivr__note"><?php echo htmlspecialchars($row['note_np'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php endif; ?>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </section>
        <?php endif; ?>
    </div>

    <section class="halchal-exam-section" aria-label="परीक्षा सूची">
        <header class="halchal-exam-section__head">
            <h3 class="halchal-exam-section__title">📚 परीक्षा प्रकार</h3>
        </header>
        <div class="halchal-exam-cards">
            <?php foreach ($exams as $exam):
                if ($activeExam !== 'all' && $activeExam !== $exam['key']) {
                    continue;
                }
            ?>
            <article class="halchal-exam-card">
                <h4 class="halchal-exam-card__title"><?php echo htmlspecialchars($exam['name_np'], ENT_QUOTES, 'UTF-8'); ?></h4>
                <p class="halchal-exam-card__board"><?php echo htmlspecialchars($exam['board_np'], ENT_QUOTES, 'UTF-8'); ?></p>
                <?php if (!empty($exam['check_hint_np'])): ?>
                <p class="halchal-exam-card__hint">💡 <?php echo htmlspecialchars($exam['check_hint_np'], ENT_QUOTES, 'UTF-8'); ?></p>
                <?php endif; ?>
                <a class="halchal-exam-card__link" href="<?php echo htmlspecialchars(exam_page_url($pageUrl, $exam['key']), ENT_QUOTES, 'UTF-8'); ?>">विवरण हेर्नुहोस् →</a>
            </article>
            <?php endforeach; ?>
        </div>
    </section>

    <?php if (!empty($tips)): ?>
    <aside class="halchal-exam-tips">
        <strong>महत्वपूर्ण सुझाव</strong>
        <ul>
            <?php foreach ($tips as $tip): ?>
            <li><?php echo htmlspecialchars($tip, ENT_QUOTES, 'UTF-8'); ?></li>
            <?php endforeach; ?>
        </ul>
    </aside>
    <?php endif; ?>

    <footer class="halchal-exam-source">
        <span>स्रोत: <a href="https://www.neb.gov.np/" target="_blank" rel="noopener">राष्ट्रिय परीक्षा बोर्ड (NEB)</a></span>
        <?php if ($syncedAt !== ''): ?>
        <span>अद्यावधिक: <?php echo htmlspecialchars($syncedAt, ENT_QUOTES, 'UTF-8'); ?> (नेपाल समय)</span>
        <?php endif; ?>
    </footer>
</div>
