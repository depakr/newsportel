/**
 * Halchal reCAPTCHA v3 — attach tokens to forms before submit.
 */
(function () {
	var cfg = window.halchalRecaptcha;
	if (!cfg || !cfg.siteKey) {
		return;
	}

	var loadFailMsg = 'Security verification failed. Please refresh and try again.';

	function waitForGrecaptcha(maxMs, stepMs) {
		return new Promise(function (resolve, reject) {
			var waited = 0;
			function tick() {
				if (typeof grecaptcha !== 'undefined' && typeof grecaptcha.execute === 'function') {
					resolve();
					return;
				}
				waited += stepMs;
				if (waited >= maxMs) {
					reject(new Error('recaptcha_load_timeout'));
					return;
				}
				setTimeout(tick, stepMs);
			}
			tick();
		});
	}

	function ready(fn) {
		if (typeof grecaptcha !== 'undefined' && typeof grecaptcha.ready === 'function') {
			grecaptcha.ready(fn);
		} else {
			fn();
		}
	}

	function ensureHidden(form) {
		var el = form.querySelector('input[name="g-recaptcha-response"]');
		if (!el) {
			el = document.createElement('input');
			el.type = 'hidden';
			el.name = 'g-recaptcha-response';
			form.appendChild(el);
		}
		return el;
	}

	function tokenFor(action) {
		return new Promise(function (resolve, reject) {
			ready(function () {
				grecaptcha.execute(cfg.siteKey, { action: action })
					.then(resolve)
					.catch(reject);
			});
		});
	}

	function bindBlockedSubmit(form) {
		if (!form || form.getAttribute('data-recaptcha-blocked') === '1') {
			return;
		}
		form.setAttribute('data-recaptcha-blocked', '1');
		form.addEventListener('submit', function (e) {
			e.preventDefault();
			e.stopPropagation();
			alert(loadFailMsg);
		}, true);
	}

	function bindForm(form, action) {
		if (!form || form.getAttribute('data-recaptcha-bound') === '1') {
			return;
		}
		form.setAttribute('data-recaptcha-bound', '1');
		form.addEventListener('submit', function (e) {
			if (form.getAttribute('data-recaptcha-pending') === '1') {
				return;
			}
			e.preventDefault();
			e.stopPropagation();
			form.setAttribute('data-recaptcha-pending', '1');
			var hidden = ensureHidden(form);
			tokenFor(action)
				.then(function (token) {
					hidden.value = token;
					form.removeAttribute('data-recaptcha-pending');
					form.submit();
				})
				.catch(function () {
					form.removeAttribute('data-recaptcha-pending');
					alert(loadFailMsg);
				});
		}, true);
	}

	function initForms() {
		if (cfg.onContact) {
			var contactBtn = document.querySelector('form[method="post"] button[name="btn_submit"]');
			if (contactBtn && contactBtn.form) {
				bindForm(contactBtn.form, 'contact');
			}
		}
		if (cfg.onAdminLogin) {
			var loginForm = document.querySelector('form.login-form');
			if (loginForm) {
				bindForm(loginForm, 'admin_login');
			}
		}
	}

	function initBlockedForms() {
		if (cfg.onContact) {
			var contactBtn = document.querySelector('form[method="post"] button[name="btn_submit"]');
			if (contactBtn && contactBtn.form) {
				bindBlockedSubmit(contactBtn.form);
			}
		}
		if (cfg.onAdminLogin) {
			var loginForm = document.querySelector('form.login-form');
			if (loginForm) {
				bindBlockedSubmit(loginForm);
			}
		}
	}

	waitForGrecaptcha(12000, 100)
		.then(function () {
			ready(initForms);
		})
		.catch(function () {
			initBlockedForms();
		});

	window.halchalRecaptchaGetToken = function (action) {
		return waitForGrecaptcha(12000, 100).then(function () {
			return tokenFor(action || 'submit');
		});
	};

	window.halchalRecaptchaBindFeedback = function (form, submitFn) {
		if (!cfg.onFeedback || !form) {
			return false;
		}
		if (form.getAttribute('data-halchal-feedback-rc') === '1') {
			return true;
		}
		form.setAttribute('data-halchal-feedback-rc', '1');
		form.addEventListener('submit', function (e) {
			e.preventDefault();
			e.stopPropagation();
			waitForGrecaptcha(12000, 100)
				.then(function () {
					return tokenFor('feedback');
				})
				.then(function (token) {
					if (typeof submitFn === 'function') {
						submitFn(token);
					}
				})
				.catch(function () {
					alert(loadFailMsg);
				});
		});
		return true;
	};
})();
