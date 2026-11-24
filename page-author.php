<?php
/**
 * Author profile page (legacy author-details URL).
 */
require_once __DIR__ . '/system/application_top.php';

$authorId = (int) (isset($_GET['_Id']) ? $_GET['_Id'] : 0);
if ($authorId < 1) {
    header('Location: ' . SITE_URL);
    exit;
}

$author = $obj->getDataByField('u01user', 'uin', $authorId);
if (!$author) {
    header('HTTP/1.0 404 Not Found');
    include __DIR__ . '/index.php';
    exit;
}

$thePage = 'news';
$authorName = Functions::fixNepaliMojibake(isset($author['u01fullname']) ? $author['u01fullname'] : '');
include __DIR__ . '/inc/headerSec.php';
?>
<body>
<?php include __DIR__ . '/inc/header.php'; ?>
<main id="main-content" class="site-section">
    <div class="container margin-top margin-bottom">
        <h1><?php echo htmlspecialchars($authorName, ENT_QUOTES, 'UTF-8'); ?></h1>
        <div class="row">
            <?php
            $res = $obj->select(NEWS, 'uin,n01title,posted_on,n01image', array('author' => $authorId, 'n01draft' => 0, 'scheduled' => 0), array('mytime' => 'desc'), array(0, 20));
            if ($res && $res->rowCount() > 0) {
                while ($row = $res->fetch(PDO::FETCH_ASSOC)) {
                    $thumb = $obj->getNewsThumbnailHtml($row);
                    echo '<div class="col-md-6 margin-bottom"><div class="box-news">';
                    if ($thumb !== '') {
                        echo '<figure>' . $thumb . '</figure>';
                    }
                    echo '<h3><a href="' . SITE_URL . 'news-details/' . (int) $row['uin'] . '/' . $row['posted_on'] . '">'
                        . htmlspecialchars(Functions::fixNepaliMojibake(stripslashes($row['n01title'])), ENT_QUOTES, 'UTF-8')
                        . '</a></h3></div></div>';
                }
            } else {
                echo '<p>कुनै समाचार फेला परेन।</p>';
            }
            ?>
        </div>
    </div>
</main>
<?php include __DIR__ . '/inc/footer.php'; ?>
</body>
</html>
