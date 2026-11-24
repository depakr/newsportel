<?php
include 'system/application_top.php';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    header('Location: ' . SITE_URL . 'e-paper');
    exit;
}
$ep = $obj->getEpaperById($id);
if (!$ep || (int) $ep['status'] !== 1) {
    header('Location: ' . SITE_URL . 'e-paper');
    exit;
}
$thePage = 'e-paper';
include 'inc/headerSec.php';
$pdf_url = !empty($ep['pdf_path']) ? (SITE_URL . UPLOADS_EPAPER . $ep['pdf_path']) : '';
?>
	<body>
		<?php include 'inc/header.php';?>
		<main id="main-content" class="site-section">
			<div class="container">
				<div class="bg-white padding margin-top margin-bottom">
					<div class="row">
						<div class="col-md-12">
							<article class="module">
								<header>
									<h2><?php echo htmlspecialchars($ep['name'], ENT_QUOTES, 'UTF-8'); ?></h2>
								</header>
								<section>
									<?php if ($pdf_url): ?>
									<p>
										<a href="<?php echo htmlspecialchars($pdf_url, ENT_QUOTES, 'UTF-8'); ?>" download class="btn btn-primary"><i class="fa fa-download"></i> Download PDF</a>
										<span class="text-muted">Share count: <?php echo (int) $ep['share_count']; ?></span>
									</p>
									<div class="share-epaper" data-id="<?php echo (int) $ep['id']; ?>">
										<button type="button" class="btn btn-secondary btn-sm share-epaper-btn" data-share="fb"><i class="fa fa-facebook"></i> Share</button>
										<button type="button" class="btn btn-secondary btn-sm share-epaper-btn" data-share="twitter"><i class="fa fa-twitter"></i> Tweet</button>
										<button type="button" class="btn btn-secondary btn-sm share-epaper-btn" data-share="wa"><i class="fa fa-whatsapp"></i> WhatsApp</button>
									</div>
									<div class="margin-top" style="min-height:80vh;">
										<iframe src="<?php echo htmlspecialchars($pdf_url . '#toolbar=0', ENT_QUOTES, 'UTF-8'); ?>" width="100%" height="800" style="border:1px solid #ddd;"></iframe>
									</div>
									<?php else: ?>
									<p>PDF not available.</p>
									<?php endif; ?>
								</section>
							</article>
						</div>
					</div>
				</div>
			</div>
		</main>
		<?php include 'inc/footer.php'; ?>
		<script>
		(function(){
			var base = '<?php echo SITE_URL; ?>e-paper-view?id=<?php echo (int) $ep['id']; ?>';
			var title = <?php echo json_encode($ep['name']); ?>;
			document.querySelectorAll('.share-epaper-btn').forEach(function(btn){
				btn.addEventListener('click', function(){
					var share = this.getAttribute('data-share');
					var url = encodeURIComponent(base);
					var text = encodeURIComponent(title);
					if (share === 'fb') window.open('https://www.facebook.com/sharer/sharer.php?u=' + url, '_blank', 'width=600,height=400');
					else if (share === 'twitter') window.open('https://twitter.com/intent/tweet?url=' + url + '&text=' + text, '_blank', 'width=600,height=400');
					else if (share === 'wa') window.location.href = 'https://wa.me/?text=' + text + ' ' + url;
					var id = document.querySelector('.share-epaper').getAttribute('data-id');
					if (id) {
						var xhr = new XMLHttpRequest();
						xhr.open('GET', '<?php echo SITE_URL; ?>ajax/epaper-share.php?id=' + id, true);
						xhr.send();
					}
				});
			});
		})();
		</script>
	</body>
</html>
