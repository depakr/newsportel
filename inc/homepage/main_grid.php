<?php if (!isset($obj)) {
    return;
}
$hp = isset($GLOBALS['halchal_homepage_section']) ? $GLOBALS['halchal_homepage_section'] : array();
$cfg = isset($hp['config']) && is_array($hp['config']) ? $hp['config'] : array();
$rows = isset($cfg['rows']) && is_array($cfg['rows']) ? $cfg['rows'] : array(0, 0, 0);
$hasSideAd = $obj->hasHomepageSidebarAd(1);
$mainColClass = $hasSideAd ? 'col-md-9' : 'col-md-12';
?>
				    <div class="row halchal-main-grid-row">

				        <div class="<?php echo $mainColClass; ?> halchal-main-grid-main">

				<div class="bg-light-gray padding margin-top margin-bottom no-padding-top">
					<div class="row halchal-main-grid-top">
						<div class="col-md-7 halchal-main-grid-slider">
							<?php include __DIR__ . '/../slider.php'; ?>
						</div>
						<div class="col-md-5 halchal-home-sidebar">
							<?php include __DIR__ . '/../popularNews.php'; ?>
						</div>
					</div>
					<?php foreach ($rows as $rid) :
					    $rid = (int) $rid;
					    if ($rid <= 0) {
					        continue;
					    }
					?>
					<div class="row">
						<?php $obj->getDivNewsForCategoryIds(array($rid), '1', '4', 'col-sm-6', 'large-news margin-top', 'col-md-12', 'module margin-top', '70'); ?>
					</div>
					<?php endforeach; ?>

				</div>

				</div>

						<?php if ($hasSideAd): ?>
						<div class="col-md-3 halchal-main-grid-ad-col">
							<div class="halchal-main-grid-ad-inner margin-top">
								<?php $obj->renderHomepageSidebarAd(1, 'halchal-sidebar-ad-block'); ?>
							</div>
						</div>
						<?php endif; ?>
				    </div>
