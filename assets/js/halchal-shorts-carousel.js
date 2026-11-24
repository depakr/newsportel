(function () {
	'use strict';

	function shortsScrollOffset() {
		var nav = document.querySelector('.halchal-sticky-chrome') || document.querySelector('.halchal-header-sticky, .header-bottom');
		var h = nav ? nav.offsetHeight : 0;
		return h > 0 ? h + 12 : 88;
	}

	function scrollToShortsSection(smooth) {
		var el = document.getElementById('halchal-shorts');
		if (!el) {
			return false;
		}
		var top = el.getBoundingClientRect().top + window.pageYOffset - shortsScrollOffset();
		window.scrollTo({ top: Math.max(0, top), behavior: smooth ? 'smooth' : 'auto' });
		return true;
	}

	function handleShortsHash(smooth) {
		if (window.location.hash !== '#halchal-shorts') {
			return;
		}
		if (scrollToShortsSection(smooth)) {
			return;
		}
		var tries = 0;
		var timer = window.setInterval(function () {
			tries += 1;
			if (scrollToShortsSection(smooth) || tries > 30) {
				window.clearInterval(timer);
			}
		}, 100);
	}

	document.querySelectorAll('.halchal-shorts-carousel-wrap').forEach(function (wrap) {
		var track = wrap.querySelector('.halchal-shorts-carousel-track');
		var viewport = wrap.querySelector('.halchal-shorts-carousel-viewport');
		var prev = wrap.querySelector('.halchal-shorts-carousel-prev');
		var next = wrap.querySelector('.halchal-shorts-carousel-next');
		if (!track) return;

		function scrollBySlide(dir) {
			var slide = track.querySelector('.halchal-shorts-slide');
			var step = slide ? slide.offsetWidth : (viewport ? viewport.clientWidth : track.clientWidth);
			track.scrollBy({ left: dir * step, behavior: 'smooth' });
		}

		if (prev) prev.addEventListener('click', function () { scrollBySlide(-1); });
		if (next) next.addEventListener('click', function () { scrollBySlide(1); });
	});

	document.addEventListener('click', function (e) {
		var link = e.target.closest('a.halchal-nav-shorts, a[href*="#halchal-shorts"]');
		if (!link) {
			return;
		}
		var raw = link.getAttribute('href') || '';
		if (raw.indexOf('#halchal-shorts') === -1) {
			return;
		}
		var path = window.location.pathname.replace(/\/+$/, '') || '/';
		var onHome = path === '' || path === '/' || path.endsWith('/index.php') || path.endsWith('/index');
		if (!onHome) {
			return;
		}
		if (!document.getElementById('halchal-shorts')) {
			return;
		}
		e.preventDefault();
		if (window.history && window.history.pushState) {
			window.history.pushState(null, '', '#halchal-shorts');
		} else {
			window.location.hash = 'halchal-shorts';
		}
		scrollToShortsSection(true);
	});

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () {
			handleShortsHash(true);
		});
	} else {
		handleShortsHash(window.location.hash === '#halchal-shorts');
	}

	window.addEventListener('hashchange', function () {
		handleShortsHash(true);
	});
})();
