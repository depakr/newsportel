/**
 * Desktop: after the large header logo scrolls away, keep nav + compact
 * centered logo fixed at the top (Baahrakhari-style).
 */
(function () {
	'use strict';

	var mq = window.matchMedia('(min-width: 992px)');
	var mid = document.querySelector('#site-header .header-mid');
	var chrome = document.querySelector('.halchal-sticky-chrome');
	var stickyLink = document.querySelector('.halchal-sticky-logo-link');
	var spacer = null;
	var ticking = false;

	function ensureSpacer() {
		if (!chrome) {
			return null;
		}
		if (!spacer) {
			spacer = document.createElement('div');
			spacer.className = 'halchal-sticky-spacer';
			spacer.setAttribute('aria-hidden', 'true');
			chrome.parentNode.insertBefore(spacer, chrome);
		}
		return spacer;
	}

	function syncSpacer(on) {
		var sp = ensureSpacer();
		if (!sp || !chrome) {
			return;
		}
		if (!on || !mq.matches) {
			sp.style.height = '0px';
			return;
		}
		sp.style.height = chrome.offsetHeight + 'px';
	}

	function setCompact(on) {
		document.body.classList.toggle('halchal-nav-compact', !!on);
		var bar = document.querySelector('.halchal-sticky-logo-bar');
		if (bar) {
			bar.setAttribute('aria-hidden', on ? 'false' : 'true');
		}
		if (stickyLink) {
			if (on) {
				stickyLink.removeAttribute('tabindex');
			} else {
				stickyLink.setAttribute('tabindex', '-1');
			}
		}
		window.requestAnimationFrame(function () {
			syncSpacer(on);
		});
	}

	function update() {
		ticking = false;
		if (!mq.matches || !mid) {
			setCompact(false);
			return;
		}
		var rect = mid.getBoundingClientRect();
		setCompact(rect.bottom <= 0);
	}

	function onScrollOrResize() {
		if (!ticking) {
			ticking = true;
			window.requestAnimationFrame(update);
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', update);
	} else {
		update();
	}

	window.addEventListener('scroll', onScrollOrResize, { passive: true });
	window.addEventListener('resize', onScrollOrResize, { passive: true });
	if (typeof mq.addEventListener === 'function') {
		mq.addEventListener('change', update);
	} else if (typeof mq.addListener === 'function') {
		mq.addListener(update);
	}
})();
