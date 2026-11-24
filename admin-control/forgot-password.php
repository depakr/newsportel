<?php
require_once '../system/application_top.php';

if ($usr->is_loggedin()) {
    $usr->redirect('index.php');
}

$flash = null;
if ($obj->getREQUEST('reset_btn')) {
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $flash = $usr->requestAdminPasswordReset($email);
}

$site_logo = $obj->getSiteSetting('site_logo', 'logo.png');
$site_title = $obj->getSiteSetting('site_title', '');
$logo_fs = (defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__)) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . $site_logo;
$logo_v = (is_string($logo_fs) && is_file($logo_fs)) ? filemtime($logo_fs) : time();
$logo_base = defined('IMAGE_URL') ? IMAGE_URL : (defined('SITE_URL') ? SITE_URL . 'assets/images/' : '');
$logo_url = $logo_base . rawurlencode($site_logo) . '?v=' . $logo_v;
$primary = $obj->getSiteSetting('primary_color', '#0d6efd');
$header_bg = $obj->getSiteSetting('header_bg', '#3d4c54');
$link_color = $obj->getSiteSetting('link_color', '#337ab7');
$primary_esc = htmlspecialchars($primary, ENT_QUOTES, 'UTF-8');
$header_bg_esc = htmlspecialchars($header_bg, ENT_QUOTES, 'UTF-8');
$link_color_esc = htmlspecialchars($link_color, ENT_QUOTES, 'UTF-8');
$page_title = 'Forgot password' . ($site_title ? ' – ' . $site_title : '');
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?php echo htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8'); ?></title>
        <link href="https://fonts.googleapis.com/css2?family=Roboto+Condensed:wght@300;400;700&display=swap" rel="stylesheet">
        <link href="assets/css/login-style.css" rel="stylesheet">
        <style>
            body.login-page {
                --login-bg-start: <?php echo $primary_esc; ?>;
                --login-bg-end: <?php echo $header_bg_esc; ?>;
                --login-btn: <?php echo $primary_esc; ?>;
                --login-btn-hover: <?php echo $link_color_esc; ?>;
                --login-focus: <?php echo $primary_esc; ?>;
                --login-glow: <?php echo $primary_esc; ?>66;
            }
        </style>
    </head>
    <body class="login-page">
        <div class="login-wrapper">
            <section class="login-card" id="content">
                <div class="login-logo-wrap">
                    <a href="login.php" class="login-logo-link" title="Back to login">
                        <img src="<?php echo htmlspecialchars($logo_url, ENT_QUOTES, 'UTF-8'); ?>" alt="Logo" class="login-logo-img">
                    </a>
                </div>
                <h1 class="login-heading">Forgot password</h1>
                <p class="login-subtext">Enter the email linked to your admin account. We will send you a reset link.</p>

                <?php if ($flash): ?>
                    <div class="login-alert <?php echo $flash['success'] ? 'login-alert-success' : 'login-alert-danger'; ?>">
                        <?php echo htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endif; ?>

                <form method="post" class="login-form">
                    <div class="login-field">
                        <label for="email">Email address</label>
                        <input type="email" name="email" id="email" placeholder="you@example.com" required autofocus>
                    </div>
                    <button type="submit" name="reset_btn" value="1" class="login-submit">Send reset link</button>
                    <p class="login-forgot">
                        <a href="login.php">&larr; Back to login</a>
                    </p>
                </form>
            </section>
        </div>
    </body>
</html>
