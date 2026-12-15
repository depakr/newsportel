<?php
include '../system/application_top.php';
if(!$usr->is_loggedin())
{
 $obj->redirect('login.php');
}
$auth = $_SESSION['authid'];
$previlage = $usrPrev->checkPrevilage($auth);
if ($previlage === 'All' || (is_string($previlage) && strtoupper(trim($previlage)) === 'ALL')) {
    $previlage = 'All';
    $arr_prev = array(1, 2, 3, 4, 5, 6, 7);
} else {
    $arr_prev = is_string($previlage) ? array_map('intval', array_filter(explode(',', $previlage))) : array();
}

// Keep demo flag in sync if session was created before this feature
if (!isset($_SESSION['is_demo_user']) && class_exists('Halchal_Security')) {
    $demoRow = $obj->getDataByField('u01user', 'uin', (int) $auth);
    Halchal_Security::markDemoSession(is_array($demoRow) ? $demoRow : array());
}
$isDemoUser = class_exists('Halchal_Security') ? Halchal_Security::isDemoUser() : !empty($_SESSION['is_demo_user']);
if (class_exists('Halchal_Security')) {
    Halchal_Security::enforceDemoReadOnly($obj);
}

// Domain not licensed yet → only domain-verify (and logout) allowed
if (function_exists('halchal_license_is_verified') && !halchal_license_is_verified()) {
    $licScript = isset($_SERVER['SCRIPT_NAME']) ? basename((string) $_SERVER['SCRIPT_NAME']) : '';
    if ($licScript !== 'domain-verify.php' && $licScript !== 'logout.php') {
        $obj->redirect('domain-verify.php');
    }
}

// Run action pages before any output so redirect works properly
if (isset($_GET['fol']) && $_GET['fol'] === 'actpages' && isset($_GET['page']) && $_GET['page'] !== '') {
    $actFile = dirname(__DIR__) . '/actpages/' . basename($_GET['page']) . '.php';
    if (is_file($actFile)) {
        include $actFile;
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <!-- The above 3 meta tags *must* come first in the head; any other head content must come *after* these tags -->
        <title>Administrator</title>
        <!-- HTML5 shim and Respond.js for IE8 support of HTML5 elements and media queries -->
        <!-- WARNING: Respond.js doesn't work if you view the page via file:// -->
        <!--[if lt IE 9]>
          <script src="https://oss.maxcdn.com/html5shiv/3.7.3/html5shiv.min.js"></script>
          <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
        <![endif]-->
        <link href="https://fonts.googleapis.com/css?family=Roboto+Condensed:300,400,700" rel="stylesheet">

        <link href="assets/css/tokenfield-typeahead.min.css" rel="stylesheet">
        <link href="assets/css/bootstrap-tokenfield.min.css" rel="stylesheet">
        <link href="assets/css/custom.css" rel="stylesheet">
        <link href="assets/css/dropzone.css" rel="stylesheet">
        <link href="assets/css/style.css" rel="stylesheet">
		<link href="assets/css/admin-ui.css?v=11" rel="stylesheet">
        <?php
        $hcPalette = isset($obj) ? $obj->resolveThemePalette() : array();
        $hcPrimary = isset($hcPalette['admin_accent']) ? $hcPalette['admin_accent'] : '#0d6efd';
        $hcHeader = isset($hcPalette['admin_sidebar']) ? $hcPalette['admin_sidebar'] : '#0f1b2d';
        $hcAccentHover = isset($hcPalette['admin_accent_hover']) ? $hcPalette['admin_accent_hover'] : '#0b5ed7';
        $hcAccentSoft = isset($hcPalette['admin_accent_soft']) ? $hcPalette['admin_accent_soft'] : 'rgba(13,110,253,0.12)';
        $hcSidebarActive = isset($hcPalette['admin_sidebar_active']) ? $hcPalette['admin_sidebar_active'] : 'rgba(13,110,253,0.28)';
        ?>
        <style>
            body.halchal-admin {
                --hc-admin-accent: <?php echo htmlspecialchars($hcPrimary, ENT_QUOTES, 'UTF-8'); ?>;
                --hc-admin-accent-hover: <?php echo htmlspecialchars($hcAccentHover, ENT_QUOTES, 'UTF-8'); ?>;
                --hc-admin-accent-soft: <?php echo htmlspecialchars($hcAccentSoft, ENT_QUOTES, 'UTF-8'); ?>;
                --hc-admin-sidebar: <?php echo htmlspecialchars($hcHeader, ENT_QUOTES, 'UTF-8'); ?>;
                --hc-admin-sidebar-active: <?php echo htmlspecialchars($hcSidebarActive, ENT_QUOTES, 'UTF-8'); ?>;
            }
        </style>
        <link href="<?php echo rtrim(SITE_URL, '/'); ?>/assets/css/halchal-scrollbar.css?v=1" rel="stylesheet">
        <script src="assets/js/jquery.min.js"></script>
		<script src="assets/js/global.js?v=3"></script>
        <script src="assets/js/bootstrap.min.js"></script>
       <script src="<?php echo ADMIN_URL ?>assets/fancybox/source/jquery.fancybox.js"></script>
        <script src="<?php echo ADMIN_URL ?>assets/fancybox/source/jquery.fancybox.pack.js"></script> 
        <script>
               $('.iframe-btn').fancybox({	
	'width'		: 900,
	'height'	: 900,
	'type'		: 'iframe',
        'autoScale'    	: true
    });
        </script>
    </head>