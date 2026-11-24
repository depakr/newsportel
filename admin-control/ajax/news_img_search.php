<?php
include '../../system/application_top.php';
$i = 1;
$searchid = $obj->StringInputCleaner(isset($_POST['search']) ? $_POST['search'] : '');
if ($searchid === '') {
    echo '<strong>Enter a search term</strong>';
    exit;
}
$like = $searchid . '%';
$stmt = $obj->db->prepare(
    'SELECT DISTINCT n01image, posted_on FROM ' . NEWS
    . ' WHERE n01image != "" AND n01image LIKE ? ORDER BY uin DESC LIMIT 40'
);
$stmt->execute(array($like));
?>
<ul class="row" id="search-list">
    <?php
    if ($stmt->rowCount() > 0) {
        while ($row_img_news = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $title = substr($row_img_news['n01image'], 0, -4);
            $final_title = preg_replace('/[0-9]+/', '', $title);
            $img = htmlspecialchars($row_img_news['n01image'], ENT_QUOTES, 'UTF-8');
            $thumbUrl = NEWS_IMAGE . 'thumb350/' . rawurlencode($row_img_news['n01image']);
            echo '<li class="col-md-3 mediaItem">
            <label>
                <input type="radio" name="mediaSelect" value="' . $img . '" />
        <img src="' . htmlspecialchars($thumbUrl, ENT_QUOTES, 'UTF-8') . '" id="img1" onclick="getName(\'' . $img . '\')">
<p>' . htmlspecialchars($final_title . '_' . $row_img_news['posted_on'], ENT_QUOTES, 'UTF-8') . '</p>
            </label>
        </li>';
            if ($i % 4 == 0) {
                echo '<li class="clearfix"></li>';
            }
            $i++;
        }
    } else {
        echo '<strong>Not Found!</strong>';
    } ?>
</ul>
