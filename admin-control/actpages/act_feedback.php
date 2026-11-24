<?php
if (!isset($_SESSION['authid']) || $previlage != 'All') {
    $obj->redirect(ADMIN_URL);
    exit;
}
$action = isset($_GET['action']) ? trim($_GET['action']) : '';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($action === 'remove' && $id > 0) {
    $obj->setFeedbackStatus($id, -1);
    Page_finder::set_message('Feedback removed. It is now hidden on the site.', 'success');
}
$obj->redirect('?page=feedback-list' . (isset($_GET['status']) ? '&status=' . urlencode($_GET['status']) : ''));
