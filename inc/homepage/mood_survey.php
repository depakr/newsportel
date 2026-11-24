<?php
if (!isset($obj) || !$obj->isMoodSurveyHomepageEnabled()) {
    return;
}
require_once dirname(__DIR__) . '/survey/survey_helpers.php';
$surveyData = $obj->getMoodSurveyResults();
$surveyVoted = $obj->hasMoodSurveyVotedToday($surveyData['date']);
$surveyChoice = $obj->getMoodSurveyUserChoice($surveyData['date']);
$surveyPageUrl = survey_page_url();
$surveySettings = $obj->getSiteSettings();
$surveyCompact = true;
?>
<section class="halchal-mood-survey-home margin-top margin-bottom">
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>assets/css/halchal-survey.css?v=6">
    <div class="container">
        <?php include dirname(__DIR__) . '/survey/survey_display.php'; ?>
    </div>
</section>
