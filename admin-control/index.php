<?php
require_once('inc/headSec.php');
if (isset($_GET['page']) || isset($_GET['fol'])) {
    $pagename = Page_finder::pagefinder(isset($_GET['page']) ? $_GET['page'] : 'dashboard', isset($_GET['fol']) ? $_GET['fol'] : 'pages');
} else {
    $pagename = 'pages/dashboard.php';
}
?>
<body class="halchal-admin">
    <div id="halchal-admin-process" class="halchal-admin-process" aria-hidden="true" role="status" aria-live="polite">
        <div class="halchal-admin-process-card">
            <div class="halchal-admin-process-spinner" aria-hidden="true"></div>
            <p class="halchal-admin-process-text">Processing…</p>
            <p class="halchal-admin-process-sub">Please wait</p>
        </div>
    </div>
    <?php require_once('inc/header.php'); ?>
    <div class="content-wrapper">
        <?php
        echo Page_finder::get_message();
        $pagePath = __DIR__ . '/' . $pagename;
        if (is_file($pagePath)) {
            include $pagePath;
        } else {
            include $pagename;
        }
        require_once('inc/footer.php');
        ?>
    </div>
</body>
</html>