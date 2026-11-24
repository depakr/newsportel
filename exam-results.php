<?php
require_once __DIR__ . '/system/application_top.php';
if (!$obj->isExamResultsFrontendEnabled()) {
    header('Location: ' . rtrim(SITE_URL, '/') . '/index.php', true, 302);
    exit;
}

$thePage = 'exam-results';
require_once __DIR__ . '/inc/exam/exam_helpers.php';

$obj->deferFeatureAutoSync('exam_results');

$examData = $obj->getExamResultsForDisplay();
$hasData = is_array($examData) && !empty($examData['exams']);
$examPageUrl = rtrim(SITE_URL, '/') . '/exam-results.php';
$examSettings = $obj->getSiteSettings();
$examActiveKey = isset($_GET['exam']) ? strtolower(trim((string) $_GET['exam'])) : 'all';
$examOgMeta = null;
if ($hasData) {
    $examOgMeta = exam_build_og_meta($examData, $examPageUrl, $examSettings, $examActiveKey === 'all' ? '' : $examActiveKey);
}

include __DIR__ . '/inc/headerSec.php';
?>
<body>
<?php include __DIR__ . '/inc/header.php'; ?>
<link rel="stylesheet" href="<?php echo SITE_URL; ?>assets/css/halchal-exam.css?v=1">
<main id="main-content" class="site-section halchal-exam-page">
    <div class="container margin-top margin-bottom">
        <article class="module">
            <header>
                <h1>परीक्षा नतिजा <span class="halchal-exam-title-en">Exam / Results</span></h1>
            </header>
            <section>
                <?php if ($hasData):
                    include __DIR__ . '/inc/exam/exam_display.php';
                else: ?>
                    <div class="alert alert-warning" role="alert">
                        <p><strong>परीक्षा नतिजा डाटा अहिले उपलब्ध छैन।</strong></p>
                        <p>Admin → Exam Results → Sync now चलाउनुहोस्।</p>
                    </div>
                <?php endif; ?>
            </section>
        </article>
    </div>
</main>
<?php include __DIR__ . '/inc/footer.php'; ?>
</body>
</html>
