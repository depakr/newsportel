<?php
if (!isset($_SESSION['authid']) || $previlage != 'All') {
    $obj->redirect(ADMIN_URL);
    exit;
}
if (!isset($_POST['btn_exam_results_settings']) && !isset($_POST['btn_exam_results_sync_now'])) {
    $obj->redirect('?page=exam-results-settings');
    exit;
}
$obj->saveSiteSettings(array(
    'exam_results_frontend_enabled' => isset($_POST['exam_results_frontend_enabled']) ? '1' : '0',
    'exam_results_auto_enabled' => isset($_POST['exam_results_auto_enabled']) ? '1' : '0',
));
if (isset($_POST['btn_exam_results_sync_now'])) {
    $summary = $obj->runScheduledExamResultsSync(true);
    Page_finder::set_message(!empty($summary['message']) ? 'Exam: ' . $summary['message'] : 'Exam synced.', !empty($summary['ok']) ? 'success' : 'error');
} else {
    Page_finder::set_message('Exam results settings saved.', 'success');
}
$obj->redirect('?page=exam-results-settings');
