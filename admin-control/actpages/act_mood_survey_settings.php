<?php
/**
 * Admin: ताली र गाली — settings, publish, share, history.
 */
if (!isset($_SESSION['authid']) || $previlage != 'All') {
    $obj->redirect(ADMIN_URL);
    exit;
}

$action = '';
if (isset($_POST['btn_mood_survey_settings'])) {
    $action = 'settings';
} elseif (isset($_POST['btn_mood_survey_update'])) {
    $action = 'update';
} elseif (isset($_POST['btn_mood_survey_publish'])) {
    $action = 'publish';
} elseif (isset($_POST['btn_mood_survey_close'])) {
    $action = 'close';
} elseif (isset($_POST['btn_mood_survey_open'])) {
    $action = 'open';
} elseif (isset($_POST['btn_mood_survey_reset'])) {
    $action = 'reset';
} else {
    $obj->redirect('?page=mood-survey-settings');
    exit;
}

if ($action === 'settings') {
    $obj->saveSiteSettings(array(
        'mood_survey_frontend_enabled' => isset($_POST['mood_survey_frontend_enabled']) ? '1' : '0',
        'mood_survey_homepage_enabled' => isset($_POST['mood_survey_homepage_enabled']) ? '1' : '0',
    ));
    Page_finder::set_message('Visibility settings saved.', 'success');
    $obj->redirect('?page=mood-survey-settings');
    exit;
}

$payload = array(
    'title' => isset($_POST['mood_survey_title']) ? trim((string) $_POST['mood_survey_title']) : '',
    'question' => isset($_POST['mood_survey_question']) ? trim((string) $_POST['mood_survey_question']) : '',
    'tali_label' => isset($_POST['mood_survey_tali_label']) ? trim((string) $_POST['mood_survey_tali_label']) : 'ताली',
    'gali_label' => isset($_POST['mood_survey_gali_label']) ? trim((string) $_POST['mood_survey_gali_label']) : 'गाली',
    'voting_open' => isset($_POST['mood_survey_voting_open']) ? 1 : 0,
    'show_results_before_vote' => isset($_POST['mood_survey_show_results_before_vote']) ? 1 : 0,
);

if ($action === 'update') {
    if ($payload['question'] === '') {
        Page_finder::set_message('Question is required.', 'danger');
    } elseif ($obj->updateActiveMoodSurveyTopic($payload)) {
        Page_finder::set_message('Active survey updated.', 'success');
    } else {
        Page_finder::set_message('Could not update survey.', 'danger');
    }
} elseif ($action === 'publish') {
    if ($payload['question'] === '') {
        Page_finder::set_message('Question is required for a new survey.', 'danger');
    } elseif ($obj->publishMoodSurveyTopic($payload)) {
        Page_finder::set_message('New survey published. Previous topic archived with its results.', 'success');
    } else {
        Page_finder::set_message('Could not publish new survey.', 'danger');
    }
} elseif ($action === 'close') {
    if ($obj->setMoodSurveyVotingOpen(false)) {
        Page_finder::set_message('Voting closed on active survey.', 'success');
    } else {
        Page_finder::set_message('No active survey to close.', 'danger');
    }
} elseif ($action === 'open') {
    if ($obj->setMoodSurveyVotingOpen(true)) {
        Page_finder::set_message('Voting re-opened.', 'success');
    } else {
        Page_finder::set_message('No active survey to open.', 'danger');
    }
} elseif ($action === 'reset') {
    if ($obj->resetActiveMoodSurveyVotes()) {
        Page_finder::set_message('Votes reset to zero for the active survey.', 'warning');
    } else {
        Page_finder::set_message('Could not reset votes.', 'danger');
    }
}

$obj->redirect('?page=mood-survey-settings');
