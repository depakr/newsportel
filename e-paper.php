<?php
$thePage = 'e-paper';
include 'inc/headerSec.php';
$cat_id = isset($_GET['cat']) ? (int) $_GET['cat'] : 0;
$categories = $obj->getEpaperCategories(true);
if ($cat_id > 0) {
    $epapers = $obj->getEpapersByCategory($cat_id, true);
    $cat_row = $obj->getDataByField(E_PAPER_CAT, 'id', $cat_id);
    $page_heading = $cat_row ? $cat_row['name'] : 'E-Paper';
} else {
    $epapers = array();
    foreach ($categories as $c) {
        $list = $obj->getEpapersByCategory($c['id'], true);
        foreach ($list as $e) {
            $e['_category_name'] = $c['name'];
            $epapers[] = $e;
        }
    }
    usort($epapers, function ($a, $b) { return strcmp($b['created_at'], $a['created_at']); });
    $page_heading = 'E-Paper';
}
$base_url = SITE_URL . UPLOADS_EPAPER;
?>
	<body>
		<?php include 'inc/header.php';?>
		<main id="main-content" class="site-section">
			<div class="container">
				<div class="bg-white padding margin-top margin-bottom no-padding-top">
					<div class="row">
						<div class="col-md-12">
							<article class="module margin-top">
								<header>
									<h2><?php echo htmlspecialchars($page_heading, ENT_QUOTES, 'UTF-8'); ?></h2>
								</header>
								<section>
									<?php if (!empty($categories)): ?>
									<ul class="nav nav-tabs margin-bottom" role="tablist">
										<li role="presentation" class="<?php echo $cat_id === 0 ? 'active' : ''; ?>"><a href="<?php echo SITE_URL; ?>e-paper">All</a></li>
										<?php foreach ($categories as $c): ?>
										<li role="presentation" class="<?php echo $cat_id == $c['id'] ? 'active' : ''; ?>"><a href="<?php echo SITE_URL; ?>e-paper?cat=<?php echo (int) $c['id']; ?>"><?php echo htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8'); ?></a></li>
										<?php endforeach; ?>
									</ul>
									<?php endif; ?>
									<?php if (empty($epapers)): ?>
									<p>No E-Papers available.</p>
									<?php else: ?>
									<div class="row">
										<?php foreach ($epapers as $ep): 
											$img_src = !empty($ep['image']) ? $base_url . $ep['image'] : (IMAGE_URL . 'no-image.png');
											$pdf_url = !empty($ep['pdf_path']) ? $base_url . $ep['pdf_path'] : '';
											$view_url = $pdf_url ? (SITE_URL . 'e-paper-view?id=' . $ep['id']) : '#';
										?>
										<div class="col-sm-6 col-md-4 col-lg-3 margin-bottom">
											<div class="thumbnail">
												<a href="<?php echo $view_url; ?>"><img src="<?php echo htmlspecialchars($img_src, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($ep['name'], ENT_QUOTES, 'UTF-8'); ?>" style="width:100%; height:180px; object-fit:cover;"></a>
												<div class="caption">
													<h4 class="text-overflow"><?php echo htmlspecialchars($ep['name'], ENT_QUOTES, 'UTF-8'); ?></h4>
													<?php if (!empty($ep['_category_name'])): ?><p class="text-muted small"><?php echo htmlspecialchars($ep['_category_name'], ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
													<p>
														<?php if ($pdf_url): ?>
														<a href="<?php echo SITE_URL; ?>e-paper-view?id=<?php echo (int) $ep['id']; ?>" class="btn btn-default btn-sm" target="_blank"><i class="fa fa-eye"></i> View</a>
														<a href="<?php echo htmlspecialchars($pdf_url, ENT_QUOTES, 'UTF-8'); ?>" download class="btn btn-default btn-sm"><i class="fa fa-download"></i> Download</a>
														<?php endif; ?>
														<span class="small text-muted"><i class="fa fa-share"></i> <?php echo (int) $ep['share_count']; ?></span>
													</p>
												</div>
											</div>
										</div>
										<?php endforeach; ?>
									</div>
									<?php endif; ?>
								</section>
							</article>
						</div>
					</div>
				</div>
			</div>
		</main>
		<?php include 'inc/footer.php'; ?>
	</body>
</html>
