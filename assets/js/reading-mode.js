/**
 * Reading mode: full-page theme, squircle moon/sun toggle, font scale on entire modal.
 */
(function () {
	var modal = document.getElementById('reading-mode-modal');
	if (!modal) return;

	var openBtn = document.getElementById('reading-mode-open');
	var closeBtn = document.getElementById('reading-mode-close');
	var backdrop = modal.querySelector('.reading-mode-backdrop');
	var textEl = document.getElementById('reading-mode-text');
	var themeBtn = document.getElementById('reading-mode-theme-toggle');
	var fontDown = document.getElementById('reading-mode-font-down');
	var fontUp = document.getElementById('reading-mode-font-up');
	var alignBtns = modal.querySelectorAll('[data-reading-align]');

	var FONT_KEY = 'readingModeFontScale';
	var THEME_KEY = 'readingModeTheme';
	var ALIGN_KEY = 'readingModeAlign';

	var minScale = 0.85;
	var maxScale = 1.55;
	var step = 0.1;

	function getScale() {
		var v = parseFloat(sessionStorage.getItem(FONT_KEY) || '1');
		if (isNaN(v)) v = 1;
		return Math.min(maxScale, Math.max(minScale, v));
	}

	function setScale(s) {
		sessionStorage.setItem(FONT_KEY, String(s));
		/* Custom property on modal root so title, meta, body, and #reading-mode-text all inherit */
		modal.style.setProperty('--reading-font-scale', String(s));
	}

	function updateThemeIcon(isLight) {
		if (!themeBtn) return;
		var i = themeBtn.querySelector('i');
		if (!i) return;
		/* Dark reading UI → moon on dark squircle (matches reference). Light UI → sun on light squircle. */
		if (isLight) {
			i.className = 'fa fa-sun-o';
		} else {
			i.className = 'fa fa-moon-o';
		}
	}

	function applyTheme(isLight) {
		modal.classList.toggle('reading-mode--light', isLight);
		modal.classList.toggle('reading-mode--dark', !isLight);
		sessionStorage.setItem(THEME_KEY, isLight ? 'light' : 'dark');
		updateThemeIcon(isLight);
		if (themeBtn) {
			themeBtn.setAttribute(
				'aria-label',
				isLight ? 'Switch to dark mode' : 'Switch to light mode'
			);
			themeBtn.setAttribute('title', isLight ? 'Dark mode' : 'Light mode');
		}
	}

	function applyAlign(align) {
		var valid = { left: 1, center: 1, right: 1, justify: 1 };
		var a = valid[align] ? align : 'left';
		sessionStorage.setItem(ALIGN_KEY, a);
		if (textEl) {
			textEl.style.setProperty('--reading-align', a);
		}
		alignBtns.forEach(function (b) {
			b.classList.toggle('is-active', b.getAttribute('data-reading-align') === a);
		});
	}

	function openModal() {
		modal.classList.add('is-open');
		modal.setAttribute('aria-hidden', 'false');
		document.body.style.overflow = 'hidden';
		var storedTheme = sessionStorage.getItem(THEME_KEY);
		var isLight = storedTheme === 'light';
		applyTheme(isLight);
		setScale(getScale());
		applyAlign(sessionStorage.getItem(ALIGN_KEY) || 'left');
		if (closeBtn) closeBtn.focus();
	}

	function closeModal() {
		if (window.halchalListen) window.halchalListen.stop();
		modal.classList.remove('is-open');
		modal.setAttribute('aria-hidden', 'true');
		document.body.style.overflow = '';
		if (openBtn) openBtn.focus();
	}

	var listenRm = document.getElementById('reading-mode-listen');
	if (listenRm && window.halchalListen) {
		window.halchalListen.bind(listenRm);
	}

	if (openBtn) {
		openBtn.addEventListener('click', function () {
			if (window.halchalListen) window.halchalListen.stop();
			openModal();
		});
	}
	if (closeBtn) closeBtn.addEventListener('click', closeModal);
	if (backdrop) backdrop.addEventListener('click', closeModal);

	document.addEventListener('keydown', function (e) {
		if (!modal.classList.contains('is-open')) return;
		if (e.key === 'Escape') {
			e.preventDefault();
			closeModal();
		}
	});

	if (themeBtn) {
		themeBtn.addEventListener('click', function () {
			applyTheme(!modal.classList.contains('reading-mode--light'));
		});
	}

	if (fontDown) {
		fontDown.addEventListener('click', function () {
			setScale(Math.round((getScale() - step) * 100) / 100);
		});
	}
	if (fontUp) {
		fontUp.addEventListener('click', function () {
			setScale(Math.round((getScale() + step) * 100) / 100);
		});
	}

	alignBtns.forEach(function (btn) {
		btn.addEventListener('click', function () {
			applyAlign(btn.getAttribute('data-reading-align'));
		});
	});

	/* Initial icon state when script loads (modal closed) */
	updateThemeIcon(modal.classList.contains('reading-mode--light'));
})();
