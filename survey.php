<?php
require_once __DIR__ . '/system/application_top.php';
if (!$obj->isMoodSurveyFrontendEnabled()) {
    header('Location: ' . rtrim(SITE_URL, '/') . '/index.php', true, 302);
    exit;
}

$thePage = 'survey';
require_once __DIR__ . '/inc/survey/survey_helpers.php';

$surveyData = $obj->getMoodSurveyResults();
$surveyVoted = $obj->hasMoodSurveyVotedToday();
$surveyChoice = $obj->getMoodSurveyUserChoice();
$surveyPageUrl = survey_page_url();
$surveySettings = $obj->getSiteSettings();
$surveyOgMeta = survey_build_og_meta($surveyData, $surveyPageUrl, $surveySettings);
$surveyCompact = false;

include __DIR__ . '/inc/headerSec.php';
?>
<body>
<?php include __DIR__ . '/inc/header.php'; ?>
<link rel="stylesheet" href="<?php echo SITE_URL; ?>assets/css/halchal-survey.css?v=6">
<main id="main-content" class="site-section halchal-survey-page">
    <div class="container margin-top margin-bottom">
        <article class="module">
            <header>
                <h1>ताली र गाली <span class="halchal-survey-title-en">Public Poll</span></h1>
            </header>
            <section>
                <?php include __DIR__ . '/inc/survey/survey_display.php'; ?>
            </section>
        </article>
    </div>
</main>
<?php include __DIR__ . '/inc/footer.php'; ?>
</body>
</html>
