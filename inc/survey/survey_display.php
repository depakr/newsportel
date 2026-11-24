<?php
if (!isset($obj) || !isset($surveyData) || !is_array($surveyData)) {
    return;
}
require_once __DIR__ . '/survey_helpers.php';

$surveyPageUrl = isset($surveyPageUrl) ? $surveyPageUrl : survey_page_url();
$surveySettings = isset($surveySettings) && is_array($surveySettings) ? $surveySettings : $obj->getSiteSettings();
$surveyVoted = isset($surveyVoted) ? (bool) $surveyVoted : $obj->hasMoodSurveyVotedToday();
$surveyChoice = isset($surveyChoice) ? (string) $surveyChoice : $obj->getMoodSurveyUserChoice();
$compact = !empty($surveyCompact);
$ajaxUrl = rtrim(SITE_URL, '/') . '/ajax/mood-survey-vote.php';

$taliLabel = htmlspecialchars($surveyData['tali_label'], ENT_QUOTES, 'UTF-8');
$galiLabel = htmlspecialchars($surveyData['gali_label'], ENT_QUOTES, 'UTF-8');
$question = nl2br(htmlspecialchars($surveyData['question'], ENT_QUOTES, 'UTF-8'));
$title = !empty($surveyData['title']) ? htmlspecialchars($surveyData['title'], ENT_QUOTES, 'UTF-8') : '';
$votingOpen = !empty($surveyData['voting_open']) && (!isset($surveyData['status']) || $surveyData['status'] === 'active');
$showResults = $surveyVoted || !empty($surveyData['show_results_before_vote']);
$canVote = $votingOpen && !$surveyVoted;
$uid = 'sv' . (int) (isset($surveyData['id']) ? $surveyData['id'] : 0) . ($compact ? 'c' : 'f');
$totalVotes = (int) $surveyData['total'];

$surveyShare = survey_get_social_share_data($surveyData, $surveyPageUrl, $surveySettings);
?>
<div class="halchal-survey<?php echo $compact ? ' halchal-survey--compact' : ''; ?><?php echo $surveyVoted ? ' is-voted' : ''; ?><?php echo !$votingOpen ? ' is-closed' : ''; ?>"
     id="halchal-mood-survey-<?php echo htmlspecialchars($uid, ENT_QUOTES, 'UTF-8'); ?>"
     data-ajax="<?php echo htmlspecialchars($ajaxUrl, ENT_QUOTES, 'UTF-8'); ?>"
     data-voted="<?php echo $surveyVoted ? '1' : '0'; ?>"
     data-choice="<?php echo htmlspecialchars($surveyChoice, ENT_QUOTES, 'UTF-8'); ?>">

    <div class="halchal-survey-shell">
        <div class="halchal-survey-topbar">
            <div class="halchal-survey-topbar__left">
                <span class="halchal-survey-pill">ताली · गाली</span>
                <?php if ($votingOpen): ?>
                    <span class="halchal-survey-pill halchal-survey-pill--live"><i></i>लाइभ</span>
                <?php else: ?>
                    <span class="halchal-survey-pill halchal-survey-pill--muted">बन्द</span>
                <?php endif; ?>
            </div>
            <div class="halchal-survey-topbar__right">
                <span class="halchal-survey-count"><strong data-field="total"><?php echo $totalVotes; ?></strong> मत</span>
            </div>
        </div>

        <div class="halchal-survey-question">
            <?php if ($title !== '' && !$compact): ?>
                <p class="halchal-survey-question__kicker"><?php echo $title; ?></p>
            <?php endif; ?>
            <h2 class="halchal-survey-question__text"><?php echo $question; ?></h2>
            <p class="halchal-survey-question__note">
                <?php if ($canVote): ?>
                    तलबाट एउटा विकल्प छान्नुहोस् — मत एक पटक मात्र।
                <?php elseif ($surveyVoted): ?>
                    तपाईंले मत दिनुभइसक्यो। लाइभ नतिजा तल छ।
                <?php else: ?>
                    मतदान बन्द — अन्तिम नतिजा तल छ।
                <?php endif; ?>
            </p>
        </div>

        <?php if ($canVote): ?>
        <div class="halchal-survey-actions" role="group" aria-label="मत विकल्प">
            <button type="button" class="halchal-survey-btn halchal-survey-btn--tali" data-choice="tali">
                <span class="halchal-survey-btn__emoji" aria-hidden="true">👏</span>
                <span class="halchal-survey-btn__copy">
                    <span class="halchal-survey-btn__label"><?php echo $taliLabel; ?></span>
                    <span class="halchal-survey-btn__hint">सहमत / समर्थन</span>
                </span>
            </button>
            <button type="button" class="halchal-survey-btn halchal-survey-btn--gali" data-choice="gali">
                <span class="halchal-survey-btn__emoji" aria-hidden="true">👎</span>
                <span class="halchal-survey-btn__copy">
                    <span class="halchal-survey-btn__label"><?php echo $galiLabel; ?></span>
                    <span class="halchal-survey-btn__hint">असहमत / आलोचना</span>
                </span>
            </button>
        </div>
        <?php elseif ($surveyVoted): ?>
        <div class="halchal-survey-voted-chip" data-role="voted-chip">
            तपाईंको मत:
            <strong>
                <?php echo $surveyChoice === 'gali' ? '👎 ' . $galiLabel : '👏 ' . $taliLabel; ?>
            </strong>
        </div>
        <?php endif; ?>

        <p class="halchal-survey-status" data-role="status" role="status" hidden></p>

        <div class="halchal-survey-results" data-role="results"<?php echo $showResults ? '' : ' hidden'; ?>>
            <div class="halchal-survey-results__head">
                <span>लाइभ नतिजा</span>
            </div>
            <div class="halchal-survey-meter" aria-hidden="true">
                <div class="halchal-survey-meter__tali" data-field="tali_bar" style="width: <?php echo max(0, (int) $surveyData['tali_pct']); ?>%;"></div>
                <div class="halchal-survey-meter__gali" data-field="gali_bar" style="width: <?php echo max(0, (int) $surveyData['gali_pct']); ?>%;"></div>
            </div>
            <div class="halchal-survey-stats">
                <div class="halchal-survey-stat halchal-survey-stat--tali<?php echo (!empty($surveyData['winner']) && $surveyData['winner'] === 'tali') ? ' is-lead' : ''; ?>">
                    <div class="halchal-survey-stat__row">
                        <span class="halchal-survey-stat__label">👏 <?php echo $taliLabel; ?></span>
                        <strong class="halchal-survey-stat__pct" data-field="tali_pct"><?php echo (int) $surveyData['tali_pct']; ?>%</strong>
                    </div>
                    <div class="halchal-survey-stat__track"><i style="width:<?php echo (int) $surveyData['tali_pct']; ?>%" data-field="tali_track"></i></div>
                    <span class="halchal-survey-stat__count"><span data-field="tali"><?php echo (int) $surveyData['tali']; ?></span> मत</span>
                </div>
                <div class="halchal-survey-stat halchal-survey-stat--gali<?php echo (!empty($surveyData['winner']) && $surveyData['winner'] === 'gali') ? ' is-lead' : ''; ?>">
                    <div class="halchal-survey-stat__row">
                        <span class="halchal-survey-stat__label">👎 <?php echo $galiLabel; ?></span>
                        <strong class="halchal-survey-stat__pct" data-field="gali_pct"><?php echo (int) $surveyData['gali_pct']; ?>%</strong>
                    </div>
                    <div class="halchal-survey-stat__track"><i style="width:<?php echo (int) $surveyData['gali_pct']; ?>%" data-field="gali_track"></i></div>
                    <span class="halchal-survey-stat__count"><span data-field="gali"><?php echo (int) $surveyData['gali']; ?></span> मत</span>
                </div>
            </div>
            <p class="halchal-survey-footnote">
                जम्मा <strong data-field="total2"><?php echo $totalVotes; ?></strong> मत
                <span data-field="lead">
                    <?php
                    if (!empty($surveyData['winner']) && $surveyData['winner'] === 'tali') {
                        echo ' · अग्रता 👏 ' . $taliLabel;
                    } elseif (!empty($surveyData['winner']) && $surveyData['winner'] === 'gali') {
                        echo ' · अग्रता 👎 ' . $galiLabel;
                    } elseif ($totalVotes > 0) {
                        echo ' · बराबर';
                    }
                    ?>
                </span>
            </p>
        </div>

        <?php if (!$compact): ?>
            <div class="halchal-survey-share-wrap">
                <?php survey_render_share_bar($surveyShare, $uid); ?>
            </div>
        <?php else: ?>
            <p class="halchal-survey-more"><a href="<?php echo htmlspecialchars($surveyPageUrl, ENT_QUOTES, 'UTF-8'); ?>">पूर्ण पृष्ठ र शेयर →</a></p>
        <?php endif; ?>
    </div>
</div>

<script>
(function () {
    var root = document.getElementById(<?php echo json_encode('halchal-mood-survey-' . $uid); ?>);
    if (!root || root.getAttribute('data-bound') === '1') return;
    root.setAttribute('data-bound', '1');

    var ajaxUrl = root.getAttribute('data-ajax') || '';
    var statusEl = root.querySelector('[data-role="status"]');
    var resultsEl = root.querySelector('[data-role="results"]');
    var buttons = root.querySelectorAll('.halchal-survey-btn');
    var taliLabel = <?php echo json_encode($surveyData['tali_label']); ?>;
    var galiLabel = <?php echo json_encode($surveyData['gali_label']); ?>;

    function setResults(r) {
        if (!r) return;
        root.querySelectorAll('[data-field="tali"]').forEach(function (el) { el.textContent = r.tali; });
        root.querySelectorAll('[data-field="gali"]').forEach(function (el) { el.textContent = r.gali; });
        root.querySelectorAll('[data-field="total"], [data-field="total2"]').forEach(function (el) { el.textContent = r.total; });
        root.querySelectorAll('[data-field="tali_pct"]').forEach(function (el) { el.textContent = (r.tali_pct || 0) + '%'; });
        root.querySelectorAll('[data-field="gali_pct"]').forEach(function (el) { el.textContent = (r.gali_pct || 0) + '%'; });
        var taliBar = root.querySelector('[data-field="tali_bar"]');
        var galiBar = root.querySelector('[data-field="gali_bar"]');
        if (taliBar) taliBar.style.width = (r.tali_pct || 0) + '%';
        if (galiBar) galiBar.style.width = (r.gali_pct || 0) + '%';
        var taliTrack = root.querySelector('[data-field="tali_track"]');
        var galiTrack = root.querySelector('[data-field="gali_track"]');
        if (taliTrack) taliTrack.style.width = (r.tali_pct || 0) + '%';
        if (galiTrack) galiTrack.style.width = (r.gali_pct || 0) + '%';
        var lead = root.querySelector('[data-field="lead"]');
        if (lead) {
            if (r.winner === 'tali') lead.textContent = ' · अग्रता 👏 ' + taliLabel;
            else if (r.winner === 'gali') lead.textContent = ' · अग्रता 👎 ' + galiLabel;
            else if ((r.total || 0) > 0) lead.textContent = ' · बराबर';
            else lead.textContent = '';
        }
        root.querySelectorAll('.halchal-survey-stat--tali').forEach(function (el) {
            el.classList.toggle('is-lead', r.winner === 'tali');
        });
        root.querySelectorAll('.halchal-survey-stat--gali').forEach(function (el) {
            el.classList.toggle('is-lead', r.winner === 'gali');
        });
        if (resultsEl) resultsEl.hidden = false;
    }

    function afterVote(choice, message) {
        root.setAttribute('data-voted', '1');
        root.setAttribute('data-choice', choice || '');
        root.classList.add('is-voted');
        var actions = root.querySelector('.halchal-survey-actions');
        if (actions) actions.remove();
        var note = root.querySelector('.halchal-survey-question__note');
        if (note) note.textContent = 'तपाईंले मत दिनुभइसक्यो। लाइभ नतिजा तल छ।';
        var chip = document.createElement('div');
        chip.className = 'halchal-survey-voted-chip';
        chip.innerHTML = 'तपाईंको मत: <strong>' + (choice === 'gali' ? ('👎 ' + galiLabel) : ('👏 ' + taliLabel)) + '</strong>';
        var results = root.querySelector('.halchal-survey-results');
        if (results && results.parentNode) {
            results.parentNode.insertBefore(chip, results);
        }
        if (statusEl) {
            statusEl.hidden = false;
            statusEl.textContent = message || 'धन्यवाद! तपाईंको मत दर्ता भयो।';
        }
    }

    buttons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (root.getAttribute('data-voted') === '1') return;
            var choice = btn.getAttribute('data-choice');
            if (!choice || !ajaxUrl) return;
            buttons.forEach(function (b) { b.disabled = true; });
            btn.classList.add('is-loading');
            var body = new FormData();
            body.append('choice', choice);
            fetch(ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    if (data && data.results) setResults(data.results);
                    if (data && data.ok) {
                        afterVote(data.choice || choice, data.message);
                    } else {
                        buttons.forEach(function (b) { b.disabled = false; b.classList.remove('is-loading'); });
                        if (statusEl) {
                            statusEl.hidden = false;
                            statusEl.textContent = (data && data.message) ? data.message : 'मत दर्ता हुन सकेन।';
                        }
                    }
                })
                .catch(function () {
                    buttons.forEach(function (b) { b.disabled = false; b.classList.remove('is-loading'); });
                    if (statusEl) {
                        statusEl.hidden = false;
                        statusEl.textContent = 'नेटवर्क त्रुटि। फेरि प्रयास गर्नुहोस्।';
                    }
                });
        });
    });
})();
</script>
