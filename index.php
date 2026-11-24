<?php include'inc/headerSec.php';?>
	<body>

		<?php include 'inc/header.php';?>
		<!--Section Starts-->
		<main id="main-content" class="site-section">
			<?php
			if (isset($obj) && $obj->countPublishedNews() === 0): ?>
			<div class="container margin-top">
				<div class="alert alert-info" role="status">
					<strong>गृहपृष्ठ खाली छ।</strong> Admin → समाचार मा गई कम्तीमा एउटा समाचार प्रकाशित गर्नुहोस्। Highlight चिन्ह लगाउनुभयो भने स्लाइडरमा देखिन्छ।
				</div>
			</div>
			<?php endif;
			if (isset($thePage) && $thePage === 'home' && isset($obj)):
				$hp_site_name = $obj->getSiteSetting('site_title', '');
				$hp_site_url = rtrim(SITE_URL, '/') . '/';
				$hp_desc = $obj->getSiteSetting('meta_description', '');
			?>
			<script type="application/ld+json"><?php echo json_encode(array(
				'@context' => 'https://schema.org',
				'@type' => 'WebSite',
				'name' => $hp_site_name,
				'url' => $hp_site_url,
				'description' => $hp_desc,
				'inLanguage' => 'ne-NP',
				'potentialAction' => array(
					'@type' => 'SearchAction',
					'target' => rtrim(SITE_URL, '/') . '/search?q={search_term_string}',
					'query-input' => 'required name=search_term_string',
				),
			), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>
			<?php endif;
			if (isset($obj)) {
				$hpLayout = $obj->getHomepageLayout();
				$fullWidthIds = $obj->getHomepageLayoutFullWidthIds();
				$fullWidthSet = array_flip($fullWidthIds);
				$containerOpen = false;
				foreach ($hpLayout as $sec) {
					if (empty($sec['visible']) || !isset($sec['id'])) {
						continue;
					}
					$sid = $sec['id'];
					if ($sid === 'headline_ticker') {
						continue;
					}
					if (!preg_match('/^[a-z0-9_]+$/', $sid)) {
						continue;
					}
					$partial = __DIR__ . '/inc/homepage/' . $sid . '.php';
					if (!is_file($partial)) {
						continue;
					}
					$isFull = isset($fullWidthSet[$sid]);
					if ($isFull) {
						if ($containerOpen) {
							echo '</div>';
							$containerOpen = false;
						}
						$GLOBALS['halchal_homepage_section'] = $sec;
						include $partial;
						unset($GLOBALS['halchal_homepage_section']);
						continue;
					}
					if (!$containerOpen) {
						echo '<div class="container">';
						$containerOpen = true;
					}
					$GLOBALS['halchal_homepage_section'] = $sec;
					include $partial;
					unset($GLOBALS['halchal_homepage_section']);
				}
				if ($containerOpen) {
					echo '</div>';
				}
			}
			?>
		</main>

		<!--Section Ends-->
		<?php include 'inc/footer.php'; ?>
	</body>
</html>
