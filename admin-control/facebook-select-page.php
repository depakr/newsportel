<?php
/**
 * Choose Facebook Page after OAuth (multiple Pages on account).
 */
require_once __DIR__ . '/../system/application_top.php';

$auth = isset($_SESSION['authid']) ? $_SESSION['authid'] : 0;
$previlage = $usrPrev->checkPrevilage($auth);
if ($previlage === 'All' || (is_string($previlage) && strtoupper(trim($previlage)) === 'ALL')) {
    $previlage = 'All';
}

if (!$usr->is_loggedin() || $previlage != 'All') {
    $obj->redirect(ADMIN_URL . 'login.php');
    exit;
}

require_once dirname(__DIR__) . '/system/facebook_api.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['facebook_page_choice'])) {
    $choiceId = trim((string) $_POST['facebook_page_choice']);
    $page = halchal_facebook_find_oauth_page_by_id($choiceId);
    if (!$page) {
        Page_finder::set_message('Invalid page selection. Please connect again.', 'danger');
        $obj->redirect(ADMIN_URL . 'index.php?page=facebook-settings');
        exit;
    }
    $settings = $obj->getSiteSettings();
    $creds = halchal_facebook_resolve_app_credentials($settings);
    $save = halchal_facebook_save_page_connection(
        $obj,
        $page['id'],
        $page['access_token'],
        $page['name'],
        $creds['app_id'],
        $creds['app_secret']
    );
    halchal_facebook_clear_oauth_pages_session();
    if ($save['ok']) {
        Page_finder::set_message('Connected to: ' . $save['name'] . '. Auto-post is now enabled.', 'success');
    } else {
        Page_finder::set_message($save['error'], 'danger');
    }
    $obj->redirect(ADMIN_URL . 'index.php?page=facebook-settings');
    exit;
}

$pages = halchal_facebook_get_oauth_pages_session();
if (count($pages) === 0) {
    Page_finder::set_message('Session expired. Click Connect with Facebook again.', 'warning');
    $obj->redirect(ADMIN_URL . 'index.php?page=facebook-settings');
    exit;
}

$settings = $obj->getSiteSettings();
$recommended = halchal_facebook_pick_best_page($pages, $settings);
$recId = $recommended && isset($recommended['id']) ? $recommended['id'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Select Facebook Page</title>
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/admin-ui.css?v=1" rel="stylesheet">
    <style>
        body.halchal-admin { padding: 24px; background: #f4f6f9; }
        .fb-page-pick { max-width: 520px; margin: 40px auto; background: #fff; border: 1px solid #e0e4ea; border-radius: 8px; padding: 24px; box-shadow: 0 2px 8px rgba(0,0,0,.06); }
        .fb-page-option { display: block; padding: 12px 14px; border: 1px solid #ddd; border-radius: 6px; margin-bottom: 10px; cursor: pointer; }
        .fb-page-option:hover { border-color: #e85d04; background: #fff8f3; }
        .fb-page-option input { margin-right: 10px; }
        .fb-page-option.recommended { border-color: #e85d04; background: #fff8f3; }
        .fb-badge-rec { font-size: 11px; background: #e85d04; color: #fff; padding: 2px 8px; border-radius: 10px; margin-left: 6px; }
    </style>
</head>
<body class="halchal-admin">
<div class="fb-page-pick">
    <h3><i class="glyphicon glyphicon-facebook"></i> Select Facebook Page</h3>
    <p class="text-muted">Your account manages <?php echo count($pages); ?> Page(s). Pick one for auto-posting news.</p>
    <form method="post" action="">
        <?php foreach ($pages as $p): ?>
        <label class="fb-page-option<?php echo ($recId !== '' && $p['id'] === $recId) ? ' recommended' : ''; ?>">
            <input type="radio" name="facebook_page_choice" value="<?php echo htmlspecialchars($p['id'], ENT_QUOTES, 'UTF-8'); ?>"<?php echo ($recId !== '' && $p['id'] === $recId) ? ' checked' : ''; ?> required>
            <strong><?php echo htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8'); ?></strong>
            <?php if ($recId !== '' && $p['id'] === $recId): ?><span class="fb-badge-rec">Recommended</span><?php endif; ?>
            <br><small class="text-muted">ID: <?php echo htmlspecialchars($p['id'], ENT_QUOTES, 'UTF-8'); ?></small>
        </label>
        <?php endforeach; ?>
        <button type="submit" class="btn btn-primary btn-block">Connect selected Page</button>
        <a href="index.php?page=facebook-settings" class="btn btn-default btn-block">Cancel</a>
    </form>
</div>
</body>
</html>
