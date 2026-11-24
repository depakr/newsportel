<?php
$thePage = 'search';
include 'inc/headerSec.php';
$q = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$results = ($q !== '' && isset($obj)) ? $obj->searchNewsBasic($q, 40, 0) : array();
?>
	<body>
		<?php include 'inc/header.php'; ?>
		<main id="main-content" class="site-section">
			<div class="container">
				<div class="bg-white padding margin-top margin-bottom">
					<article class="module">
						<header>
							<h1>खोज / Search</h1>
						</header>
						<section>
							<form class="halchal-search-page-form margin-bottom" method="get" action="<?php echo htmlspecialchars(SITE_URL . 'search', ENT_QUOTES, 'UTF-8'); ?>">
								<div class="form-inline" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
									<input type="search" name="q" class="form-control" style="min-width:220px;flex:1;" placeholder="शब्द टाइप गर्नुहोस्…" value="<?php echo htmlspecialchars($q, ENT_QUOTES, 'UTF-8'); ?>" autocomplete="off" id="halchal-search-q">
									<button type="button" class="btn btn-secondary halchal-voice-search-page" title="आवाजमा खोज / Voice search" aria-label="Voice search"><i class="fa fa-microphone"></i></button>
									<button type="submit" class="btn btn-primary">खोज्नुहोस्</button>
								</div>
							</form>
							<?php if ($q === ''): ?>
							<p class="text-muted">माथि खोज शब्द लेख्नुहोस् वा माइक्रोफोन प्रयोग गर्नुहोस्।</p>
							<?php elseif (empty($results)): ?>
							<p>कुनै नतिजा भेटिएन। अर्को शब्द प्रयोग गर्नुहोस्।</p>
							<?php else: ?>
							<p class="text-muted small"><?php echo count($results); ?> नतिजा</p>
							<ul class="list-unstyled halchal-search-results">
								<?php foreach ($results as $row):
									$url = SITE_URL . 'news-details/' . $row['uin'] . '/' . $row['posted_on'];
								?>
								<li class="margin-bottom" style="padding-bottom:12px;border-bottom:1px solid #eee;">
									<a href="<?php echo htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); ?>"><strong><?php echo htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8'); ?></strong></a>
									<p class="small text-muted margin-top-sm" style="margin:6px 0 0;"><?php echo htmlspecialchars($row['snippet'], ENT_QUOTES, 'UTF-8'); ?></p>
								</li>
								<?php endforeach; ?>
							</ul>
							<?php endif; ?>
						</section>
					</article>
				</div>
			</div>
		</main>
		<?php include 'inc/footer.php'; ?>
		<script>
		(function() {
			var btn = document.querySelector('.halchal-voice-search-page');
			var input = document.getElementById('halchal-search-q');
			if (!btn || !input || !('webkitSpeechRecognition' in window || 'SpeechRecognition' in window)) {
				if (btn) btn.style.display = 'none';
				return;
			}
			var SR = window.SpeechRecognition || window.webkitSpeechRecognition;
			var rec = new SR();
			rec.lang = 'ne-NP';
			rec.interimResults = false;
			rec.maxAlternatives = 1;
			btn.addEventListener('click', function() {
				try {
					rec.start();
				} catch (e) {}
			});
			rec.onresult = function(e) {
				var t = e.results[0][0].transcript;
				input.value = t;
			};
			rec.onerror = function() {};
		})();
		</script>
	</body>
</html>
