<?php
require_once '../system/application_top.php';
require_once '../system/halchal_security.php';

if ($usr->is_loggedin()) {
    if (function_exists('halchal_license_is_verified') && !halchal_license_is_verified()) {
        $usr->redirect('domain-verify.php');
    }
    $usr->redirect('index.php');
}

if ($obj->getREQUEST('login_btn')) {
    $username = $obj->StringInputCleaner(isset($_POST['username']) ? $_POST['username'] : '');
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    if (Halchal_Security::isRecaptchaEnabledFor($obj, 'admin_login')) {
        $rc = Halchal_Security::verifyRecaptchaV3(
            $obj,
            isset($_POST['g-recaptcha-response']) ? $_POST['g-recaptcha-response'] : '',
            'admin_login'
        );
        if (!$rc['ok']) {
            $msg = false;
            $login_recaptcha_error = $rc['message'];
        }
    }
    if (!isset($login_recaptcha_error)) {
        $msg = $usr->checkLogin($username, $password);
    }
}
$useRecaptchaLogin = Halchal_Security::isRecaptchaEnabledFor($obj, 'admin_login');
if (isset($obj) && method_exists($obj, 'ensurePublicDemoUser')) {
    $obj->ensurePublicDemoUser();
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
$page_title = 'Login' . ($site_title ? ' – ' . $site_title : '');
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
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
                    <a href="<?php echo defined('SITE_URL') ? SITE_URL : '/'; ?>" class="login-logo-link" title="Home">
                        <img src="<?php echo htmlspecialchars($logo_url, ENT_QUOTES, 'UTF-8'); ?>" alt="Logo" class="login-logo-img">
                    </a>
                </div>

                <?php if (isset($login_recaptcha_error)): ?>
                    <div class="login-alert login-alert-danger"><?php echo htmlspecialchars($login_recaptcha_error, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php elseif (isset($msg) && $msg === 'locked'): ?>
                    <div class="login-alert login-alert-danger">Account locked. Contact your administrator.</div>
                <?php elseif (isset($msg) && $msg == false): ?>
                    <div class="login-alert login-alert-danger">Incorrect username or password.</div>
                <?php endif; ?>

                <form method="post" class="login-form" autocomplete="on">
                    <div class="login-field">
                        <label for="username">Username</label>
                        <input type="text" name="username" id="username" placeholder="Enter username" required autofocus>
                    </div>
                    <div class="login-field">
                        <label for="password">Password</label>
                        <input type="password" name="password" id="password" placeholder="Enter password" required>
                    </div>
                    <?php echo $usr->check_attempt(); ?>
                    <button type="submit" name="login_btn" value="1" class="login-submit">Log in</button>
                    <p class="login-forgot">
                        <a href="forgot-password.php">Forgot password?</a>
                    </p>
                    <div class="login-demo-box">
                        <strong>Public demo (view only)</strong>
                        <p>Username: <code>demo</code><br>Password: <code>Demo@ViewOnly</code></p>
                        <p class="login-demo-note">Explore the full admin panel. Changes are disabled.</p>
                    </div>
                </form>
            </section>
        </div>
        <?php if (!empty($useRecaptchaLogin)): ?>
        <?php
        $rcSiteKey = Halchal_Security::recaptchaSiteKey($obj);
        if ($rcSiteKey !== ''):
        ?>
        <script src="https://www.google.com/recaptcha/api.js?render=<?php echo htmlspecialchars($rcSiteKey, ENT_QUOTES, 'UTF-8'); ?>" async defer></script>
        <script>
        window.halchalRecaptcha = { siteKey: <?php echo json_encode($rcSiteKey); ?>, onContact: false, onFeedback: false, onAdminLogin: true };
        </script>
        <script src="<?php echo htmlspecialchars(JS_URL . 'halchal-recaptcha-v3.js?v=2', ENT_QUOTES, 'UTF-8'); ?>"></script>
        <?php endif; ?>
        <?php endif; ?>
    </body>
</html>
