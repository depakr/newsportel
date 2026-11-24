<?php
$thePage = 'about-us';
include('inc/headerSec.php');
if (isset($_GET['_Id']) && $_GET['_Id'] != "") {
    $pid = (int) $_GET['_Id'];
    $pages = $obj->getPage($pid);
} else {
    $pages = $obj->getPage('1');
}
if (!$pages || !is_array($pages)) {
    header('HTTP/1.0 404 Not Found');
    $pages = array('p01desc' => '<p>पृष्ठ फेला परेन।</p>');
}
$title = isset($pages['cat01category']) ? stripslashes($pages['cat01category']) : 'हाम्रो बारेमा';
?>
    <body>
		<?php include 'inc/header.php';?>
		<!--Section Starts-->
		<main id="main-content" class="site-section">
			<div class="container">
				<div class="bg-white padding margin-top margin-bottom no-padding-top">
					<div class="row">
						<div class="col-md-8">
							<article class="module module-detail margin-top">
								<header>
									<h2>हाम्रो बारेमा</h2>
								</header>
								<section>
									
									
									      <p><?php echo stripslashes($pages['p01desc']) ?></p>
									
								</section>
							</article>
							
						</div>
						<div class="col-md-4">
							<?php include'inc/popularNews.php';?>
							<article class="module module-facebook margin-top">
								<?php include'inc/fb.php';?>
							</article>
						</div>
					</div>
				</div>
			</div>
		</main>
		<!--Section Ends-->
		<?php include 'inc/footer.php'; ?>
	</body>
</html>