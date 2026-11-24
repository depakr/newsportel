<?php
/**
 * After admin login: request domain license verification (email to developer).
 */
require_once __DIR__ . '/../system/application_top.php';

if (!$usr->is_loggedin()) {
    $obj->redirect('login.php');
}

if (halchal_license_is_verified()) {
    $obj->redirect('index.php');
}

$flash = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_verify'])) {
    $domain = halchal_license_base_host(halchal_license_current_host());
    $site = halchal_license_base_host(halchal_license_site_host());
    if ($domain === '' || $site === '' || $domain !== $site) {
        $flash = array(
            'ok' => false,
            'message' => 'SITE_URL host must match this domain. Update system/config.php SITE_URL, then try again.',
        );
    } else {
        $flash = halchal_license_send_request_email($domain);
    }
}

$domain = htmlspecialchars(halchal_license_current_host(), ENT_QUOTES, 'UTF-8');
$siteUrl = htmlspecialchars(defined('SITE_URL') ? SITE_URL : '', ENT_QUOTES, 'UTF-8');
$lock = halchal_license_read_lock();
$pending = !empty($lock['status']) && $lock['status'] === 'pending';

$site_logo = $obj->getSiteSetting('site_logo', 'logo.png');
$logo_fs = (defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__)) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . $site_logo;
$logo_v = (is_string($logo_fs) && is_file($logo_fs)) ? filemtime($logo_fs) : time();
$logo_url = (defined('IMAGE_URL') ? IMAGE_URL : '') . rawurlencode($site_logo) . '?v=' . $logo_v;
$primary = htmlspecialchars($obj->getSiteSetting('primary_color', '#0d6efd'), ENT_QUOTES, 'UTF-8');
$header_bg = htmlspecialchars($obj->getSiteSetting('header_bg', '#3d4c54'), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verify domain</title>
    <link href="assets/css/login-style.css" rel="stylesheet">
    <style>
        body.login-page {
            --login-bg-start: <?php echo $primary; ?>;
            --login-bg-end: <?php echo $header_bg; ?>;
            --login-btn: <?php echo $primary; ?>;
            --login-btn-hover: <?php echo $primary; ?>;
            --login-focus: <?php echo $primary; ?>;
            --login-glow: <?php echo $primary; ?>66;
        }
        .verify-meta { font-size: 0.9rem; color: #555; margin: 0 0 1rem; word-break: break-all; }
        .verify-note { font-size: 0.85rem; color: #666; margin-top: 1rem; }
    </style>
</head>
<body class="login-page">
<div class="login-wrapper">
    <section class="login-card" id="content">
        <div class="login-logo-wrap">
            <img src="<?php echo htmlspecialchars($logo_url, ENT_QUOTES, 'UTF-8'); ?>" alt="Logo" class="login-logo-img">
        </div>
        <h1 class="login-heading" style="font-size:1.35rem;margin-bottom:0.5rem">Verify domain</h1>
        <p class="verify-meta">This installation must be approved by the developer before the site can run.</p>
        <p class="verify-meta"><strong>Domain:</strong> <?php echo $domain; ?><br>
            <strong>SITE_URL:</strong> <?php echo $siteUrl; ?></p>

        <?php if ($flash !== null): ?>
            <div class="login-alert <?php echo !empty($flash['ok']) ? 'login-alert-success' : 'login-alert-danger'; ?>">
                <?php echo htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <?php if (!empty($flash['approve_url'])): ?>
                <p class="verify-meta" style="margin-top:0.75rem">
                    <a class="login-submit" style="display:inline-block;text-align:center;text-decoration:none;box-sizing:border-box"
                       href="<?php echo htmlspecialchars($flash['approve_url'], ENT_QUOTES, 'UTF-8'); ?>">
                        Approve this domain (dev)
                    </a>
                </p>
                <p class="verify-note" style="word-break:break-all">
                    <?php echo htmlspecialchars($flash['approve_url'], ENT_QUOTES, 'UTF-8'); ?>
                </p>
            <?php endif; ?>
        <?php elseif ($pending): ?>
            <div class="login-alert login-alert-success">
                A verification request was already sent. Waiting for developer approval. You can send again after a few minutes if needed.
            </div>
        <?php endif; ?>

        <form method="post" class="login-form">
            <button type="submit" name="request_verify" value="1" class="login-submit">Send verification request</button>
        </form>
        <p class="verify-note">
            This sends an approval email to the developer only. The developer email is fixed in the system and cannot be changed from admin.
        </p>
        <p class="login-forgot"><a href="logout.php">Log out</a></p>
    </section>
</div>
</body>
</html>
