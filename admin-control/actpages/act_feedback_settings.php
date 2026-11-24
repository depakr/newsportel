<?php
if (!isset($_SESSION['authid']) || $previlage != 'All') {
    $obj->redirect(ADMIN_URL);
    exit;
}
if (!isset($_POST['btn_feedback_settings'])) {
    $obj->redirect('?page=feedback-settings');
    exit;
}
$options = array(
    'feedback_enabled' => isset($_POST['feedback_enabled']) ? '1' : '0',
    'feedback_banned_words' => isset($_POST['feedback_banned_words']) ? trim($_POST['feedback_banned_words']) : '',
    'feedback_max_length' => isset($_POST['feedback_max_length']) && (int)$_POST['feedback_max_length'] > 0 ? (string)(int)$_POST['feedback_max_length'] : '500',
    'feedback_require_email' => isset($_POST['feedback_require_email']) ? '1' : '0',
    'feedback_disallow_urls' => isset($_POST['feedback_disallow_urls']) ? '1' : '0',
    'feedback_banned_chars' => isset($_POST['feedback_banned_chars']) ? trim($_POST['feedback_banned_chars']) : '',
    'feedback_min_length' => isset($_POST['feedback_min_length']) && (int)$_POST['feedback_min_length'] >= 0 ? (string)(int)$_POST['feedback_min_length'] : '0'
);
$obj->saveSiteSettings($options);
Page_finder::set_message('Feedback settings saved successfully.', 'success');
$obj->redirect('?page=feedback-settings');
