(function () {
	'use strict';
	var list = window.HALCHAL_SHORTS;
	if (!list || !list.length) return;

	var viewer = document.getElementById('halchal-shorts-viewer');
	var iframe = document.getElementById('halchal-shorts-iframe');
	var frameWrap = document.getElementById('halchal-shorts-viewer-frame');
	var titleEl = document.getElementById('halchal-shorts-viewer-title');
	var btnPrev = document.getElementById('halchal-shorts-prev');
	var btnNext = document.getElementById('halchal-shorts-next');
	if (!viewer || !iframe) return;

	var index = typeof window.HALCHAL_SHORTS_INDEX === 'number' ? window.HALCHAL_SHORTS_INDEX : 0;
	var baseUrl = viewer.getAttribute('data-base-url') || '';
	var touchStartY = 0;
	var touchStartX = 0;

	function clampIndex(i) {
		if (i < 0) return 0;
		if (i >= list.length) return list.length - 1;
		return i;
	}

	function embedUrl(item) {
		if (item.embed_url) {
			return item.embed_url;
		}
		var p = (item.platform || 'youtube').toLowerCase();
		var ref = item.video_ref || item.youtube_id || '';
		if (p === 'tiktok') {
			return 'https://www.tiktok.com/embed/v2/' + encodeURIComponent(ref) + '?lang=en';
		}
		if (p === 'facebook') {
			return 'https://www.facebook.com/plugins/video.php?href=' + encodeURIComponent(ref)
				+ '&show_text=false&width=400&height=711&autoplay=true';
		}
		return 'https://www.youtube.com/embed/' + encodeURIComponent(ref)
			+ '?autoplay=1&playsinline=1&rel=0&modestbranding=1&controls=1';
	}

	function setFramePlatform(platform) {
		if (!frameWrap) return;
		frameWrap.classList.remove('is-youtube', 'is-tiktok', 'is-facebook');
		var p = (platform || 'youtube').toLowerCase();
		frameWrap.classList.add('is-' + p);
	}

	function showAt(i) {
		index = clampIndex(i);
		var item = list[index];
		if (!item) return;
		setFramePlatform(item.platform);
		iframe.src = embedUrl(item);
		if (titleEl) {
			var label = item.title || '';
			if (item.platform && item.platform !== 'youtube') {
				var plat = item.platform.charAt(0).toUpperCase() + item.platform.slice(1);
				label = label ? label + ' · ' + plat : plat;
			}
			titleEl.textContent = label;
		}
		viewer.setAttribute('data-index', String(index));
		if (baseUrl && window.history && window.history.replaceState) {
			window.history.replaceState({ shortsIndex: index }, '', baseUrl + index);
		}
		if (btnPrev) btnPrev.disabled = index <= 0;
		if (btnNext) btnNext.disabled = index >= list.length - 1;
	}

	function goNext() {
		if (index < list.length - 1) showAt(index + 1);
	}

	function goPrev() {
		if (index > 0) showAt(index - 1);
	}

	if (btnNext) btnNext.addEventListener('click', goNext);
	if (btnPrev) btnPrev.addEventListener('click', goPrev);

	document.addEventListener('keydown', function (e) {
		if (e.key === 'ArrowDown' || e.key === 'PageDown') {
			e.preventDefault();
			goNext();
		} else if (e.key === 'ArrowUp' || e.key === 'PageUp') {
			e.preventDefault();
			goPrev();
		}
	});

	var stage = viewer.querySelector('.halchal-shorts-viewer-stage');
	if (stage) {
		stage.addEventListener('touchstart', function (e) {
			if (!e.changedTouches || !e.changedTouches[0]) return;
			touchStartY = e.changedTouches[0].clientY;
			touchStartX = e.changedTouches[0].clientX;
		}, { passive: true });

		stage.addEventListener('touchend', function (e) {
			if (!e.changedTouches || !e.changedTouches[0]) return;
			var dy = e.changedTouches[0].clientY - touchStartY;
			var dx = e.changedTouches[0].clientX - touchStartX;
			if (Math.abs(dy) < 50 || Math.abs(dy) < Math.abs(dx)) return;
			if (dy < 0) goNext();
			else goPrev();
		}, { passive: true });

		stage.addEventListener('wheel', function (e) {
			if (Math.abs(e.deltaY) < 20) return;
			e.preventDefault();
			if (e.deltaY > 0) goNext();
			else goPrev();
		}, { passive: false });
	}

	window.addEventListener('popstate', function (e) {
		if (e.state && typeof e.state.shortsIndex === 'number') {
			showAt(e.state.shortsIndex);
		}
	});

	showAt(index);
})();
