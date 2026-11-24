<?php if (!isset($obj)) {
    return;
}
$hp = isset($GLOBALS['halchal_homepage_section']) ? $GLOBALS['halchal_homepage_section'] : array();
$cfg = isset($hp['config']) && is_array($hp['config']) ? $hp['config'] : array();
$large = isset($cfg['large_row']) ? (int) $cfg['large_row'] : 0;
$smallBoxes = isset($cfg['small_boxes']) && is_array($cfg['small_boxes']) ? $cfg['small_boxes'] : array(0, 0);
?>
				<div class="bg-light-gray padding margin-top margin-bottom no-padding-top">
					<?php if ($large > 0): ?>
					<div class="row">
						 <?php $obj->getDivNewsForCategoryIds(array($large), '1', '4', 'col-sm-6', 'large-news margin-top', 'col-md-12', 'module margin-top', '70'); ?>
					</div>
					<?php endif; ?>

					<div class="row">
					    <?php $obj->getSmallDivNewsForCategoryIds(
					        array(isset($smallBoxes[0]) ? (int) $smallBoxes[0] : 0, isset($smallBoxes[1]) ? (int) $smallBoxes[1] : 0),
					        '1',
					        '1',
					        'box-news margin-top',
					        '',
					        'col-md-6',
					        'module margin-top',
					        '70'
					    ); ?>
					</div>

					<?php if ($obj->hasActiveAdvertisement('2', array(3, 1))): ?>
					<div class="row">
						<div class="col-md-12">
							<?php $obj->renderHomepageBannerBlock('2', array(3, 1)); ?>
						</div>
					</div>
					<?php endif; ?>

				</div>
