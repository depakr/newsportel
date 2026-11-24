<?php $activePage = basename($_SERVER['PHP_SELF'], ".php");?> 


<li class="nav-item<?= ($activePage == 'index') ? ' active':''; ?>"><a class="nav-link" href="<?php echo SITE_URL;?>index.php">गृहपृष्‍ठ <span class="visually-hidden">(current)</span></a></li>
<?php $obj->getMenu($thePage);?>
<?php
if (isset($obj) && $obj->isShortsSectionVisible()):
    $shorts_nav_url = $obj->getShortsSectionUrl();
?>
<li class="nav-item">
    <a href="<?php echo htmlspecialchars($shorts_nav_url, ENT_QUOTES, 'UTF-8'); ?>" class="nav-link halchal-nav-shorts" data-bs-dismiss="offcanvas">शर्टस्</a>
</li>
<?php endif; ?>
<?php
$epaper_cats = isset($obj) ? $obj->getEpaperCategories(true) : array();
$epaper_active = (isset($activePage) && $activePage === 'page-epaper') ? ' active' : '';
if (!empty($epaper_cats)): ?>
<li class="nav-item dropdown<?php echo $epaper_active; ?>">
    <a href="<?php echo SITE_URL; ?>e-paper" class="nav-link dropdown-toggle" data-bs-toggle="dropdown" data-bs-display="static" role="button" aria-expanded="false">E-Paper</a>
    <ul class="dropdown-menu">
        <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>e-paper">All</a></li>
        <?php foreach ($epaper_cats as $ec): ?>
        <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>e-paper?cat=<?php echo (int) $ec['id']; ?>"><?php echo htmlspecialchars($ec['name'], ENT_QUOTES, 'UTF-8'); ?></a></li>
        <?php endforeach; ?>
    </ul>
</li>
<?php else: ?>
<li class="nav-item<?php echo $epaper_active; ?>"><a href="<?php echo SITE_URL; ?>e-paper" class="nav-link">E-Paper</a></li>
<?php endif; ?>
<!--<li class="dropdown  <?php if ($activePage=='photo'): echo "active";elseif($activePage=='video'): echo "active"; endif; ?>">-->
<!--    <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">ग्यालरी <span class="caret"></span></a>-->
   <!-- <ul class="dropdown-menu">-->
		 <!--<li class="<?= ($activePage == 'photo') ? 'active':''; ?>"><a href="<?php echo SITE_URL;?>photo.php">फोटो </a></li>-->
		 <!-- <li class="<?= ($activePage == 'video') ? 'active':''; ?>"><a href="<?php echo SITE_URL;?>video.php">भिडियो</a></li>-->
   <!-- </ul>-->
<!--</li>-->

