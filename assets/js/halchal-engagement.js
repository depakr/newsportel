/**
 * Personalized feed: remember category interests (cookie), optional hooks.
 */
(function () {
	var KEY = 'halchal_interests';
	var MAX = 14;

	function readIds() {
		var m = document.cookie.match(new RegExp('(?:^|; )' + KEY + '=([^;]*)'));
		if (!m) return [];
		var raw = m[1];
		try {
			var arr = JSON.parse(decodeURIComponent(raw));
			return Array.isArray(arr) ? arr.map(function (x) { return parseInt(x, 10); }).filter(function (x) { return x > 0; }) : [];
		} catch (e) {
			return [];
		}
	}

	function writeIds(ids) {
		var uniq = [];
		ids.forEach(function (id) {
			if (id > 0 && uniq.indexOf(id) === -1) uniq.push(id);
		});
		uniq = uniq.slice(0, MAX);
		var val = encodeURIComponent(JSON.stringify(uniq));
		document.cookie = KEY + '=' + val + ';path=/;max-age=31536000;SameSite=Lax';
	}

	window.halchalInterest = {
		add: function (catId) {
			catId = parseInt(catId, 10);
			if (isNaN(catId) || catId <= 0) return;
			var ids = readIds();
			ids = ids.filter(function (x) { return x !== catId; });
			ids.unshift(catId);
			writeIds(ids);
		},
		clear: function () {
			document.cookie = KEY + '=;path=/;max-age=0';
		}
	};

	document.addEventListener('DOMContentLoaded', function () {
		var body = document.body;
		if (!body || !body.getAttribute) return;
		var cid = body.getAttribute('data-hc-cat-id');
		if (cid) {
			window.halchalInterest.add(parseInt(cid, 10));
		}

		if (window.halchalListen) {
			var listenBtn = document.getElementById('halchal-listen-news');
			if (listenBtn) window.halchalListen.bind(listenBtn);
		}

		/* Header search overlay + autosuggest + voice */
		var searchToggle = document.querySelector('.halchal-search-toggle');
		var searchOverlay = document.getElementById('halchal-search-overlay');
		var searchClose = searchOverlay ? searchOverlay.querySelector('.halchal-search-close') : null;
		var searchBackdrop = searchOverlay ? searchOverlay.querySelector('.halchal-search-overlay-backdrop') : null;
		var searchForm = searchOverlay ? searchOverlay.querySelector('form') : null;
		var vbtn = searchOverlay ? searchOverlay.querySelector('.halchal-voice-search') : null;
		var vinput = searchOverlay ? searchOverlay.querySelector('input[name="q"]') : null;
		var vstatus = searchOverlay ? searchOverlay.querySelector('.halchal-voice-status') : null;
		var suggestList = searchOverlay ? searchOverlay.querySelector('.halchal-search-suggest') : null;
		var SR = window.SpeechRecognition || window.webkitSpeechRecognition;
		var listening = false;
		var suggestTimer = null;
		var lastSuggestTerm = '';

		function escapeHtml(str) {
			return String(str || '')
				.replace(/&/g, '&amp;')
				.replace(/</g, '&lt;')
				.replace(/>/g, '&gt;')
				.replace(/"/g, '&quot;')
				.replace(/'/g, '&#39;');
		}

		function setSearchOverlay(open) {
			if (!searchOverlay || !searchToggle) return;
			searchOverlay.classList[open ? 'add' : 'remove']('is-open');
			searchOverlay.setAttribute('aria-hidden', open ? 'false' : 'true');
			searchToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			if (open && vinput) {
				setTimeout(function () { vinput.focus(); }, 30);
			}
			if (!open && suggestList) {
				suggestList.innerHTML = '';
			}
		}

		if (searchToggle && searchOverlay) {
			searchToggle.addEventListener('click', function () {
				setSearchOverlay(true);
			});
			if (searchClose) {
				searchClose.addEventListener('click', function () {
					setSearchOverlay(false);
				});
			}
			if (searchBackdrop) {
				searchBackdrop.addEventListener('click', function () {
					setSearchOverlay(false);
				});
			}
			document.addEventListener('keydown', function (e) {
				if (e.key === 'Escape' && searchOverlay.classList.contains('is-open')) {
					setSearchOverlay(false);
				}
			});
		}

		function renderSuggestions(items) {
			if (!suggestList) return;
			if (!items || !items.length) {
				suggestList.innerHTML = '';
				return;
			}
			var html = '';
			for (var i = 0; i < items.length; i++) {
				html += '<li><a href="' + escapeHtml(items[i].url || '#') + '">' + escapeHtml(items[i].title || '') + '</a></li>';
			}
			suggestList.innerHTML = html;
		}

		function requestSuggestions(term) {
			if (!searchForm || !suggestList) return;
			var baseUrl = searchForm.getAttribute('data-suggest-url');
			if (!baseUrl || term.length < 2) {
				renderSuggestions([]);
				return;
			}
			if (term === lastSuggestTerm) return;
			lastSuggestTerm = term;
			var url = baseUrl + '?q=' + encodeURIComponent(term);

			function handleJson(json) {
				if (!json || !json.ok || !json.items) {
					renderSuggestions([]);
					return;
				}
				renderSuggestions(json.items);
			}

			if (window.fetch) {
				fetch(url, { credentials: 'same-origin' })
					.then(function (res) { return res.text(); })
					.then(function (text) {
						var json = null;
						try {
							json = JSON.parse(text);
						} catch (e) {
							json = null;
						}
						handleJson(json);
					})
					.catch(function () { renderSuggestions([]); });
				return;
			}

			var xhr = new XMLHttpRequest();
			xhr.open('GET', url, true);
			xhr.onreadystatechange = function () {
				if (xhr.readyState !== 4) return;
				if (xhr.status < 200 || xhr.status >= 300) {
					renderSuggestions([]);
					return;
				}
				var json = null;
				try {
					json = JSON.parse(xhr.responseText);
				} catch (e) {
					json = null;
				}
				handleJson(json);
			};
			xhr.send();
		}

		if (vinput) {
			vinput.addEventListener('input', function () {
				var term = (vinput.value || '').trim();
				if (suggestTimer) clearTimeout(suggestTimer);
				suggestTimer = setTimeout(function () {
					requestSuggestions(term);
				}, 220);
			});
		}

		function setVoiceStatus(msg, isError) {
			if (!vstatus) return;
			vstatus.textContent = msg || '';
			vstatus.style.color = isError ? '#c0392b' : '#666';
		}

		if (vbtn && vinput && SR) {
			var rec = new SR();
			rec.lang = 'ne-NP';
			rec.interimResults = true;
			rec.continuous = false;
			rec.maxAlternatives = 1;

			vbtn.addEventListener('click', function () {
				if (listening) {
					try { rec.stop(); } catch (e) {}
					return;
				}
				setVoiceStatus('Listening... Please speak now.', false);
				try { rec.start(); } catch (e) {
					setVoiceStatus('Could not start voice search. Please try again.', true);
				}
			});

			rec.onstart = function () {
				listening = true;
				vbtn.classList.add('is-listening');
				vbtn.setAttribute('title', 'Stop voice search');
			};

			rec.onresult = function (e) {
				var finalText = '';
				for (var i = e.resultIndex; i < e.results.length; i++) {
					finalText += e.results[i][0].transcript || '';
				}
				finalText = (finalText || '').trim();
				if (finalText) {
					vinput.value = finalText;
					setVoiceStatus('Voice detected: "' + finalText + '"', false);
				}
			};

			rec.onend = function () {
				listening = false;
				vbtn.classList.remove('is-listening');
				vbtn.setAttribute('title', 'आवाजमा खोज');
				if (vinput.value && vinput.form) {
					setTimeout(function () { vinput.form.submit(); }, 200);
				} else {
					setVoiceStatus('No speech detected. Please try again.', true);
				}
			};

			rec.onerror = function (e) {
				listening = false;
				vbtn.classList.remove('is-listening');
				var err = (e && e.error) ? e.error : 'unknown';
				if (err === 'not-allowed' || err === 'service-not-allowed') {
					setVoiceStatus('Microphone permission denied. Allow mic access in browser.', true);
				} else if (err === 'no-speech') {
					setVoiceStatus('No speech detected. Please speak clearly.', true);
				} else {
					setVoiceStatus('Voice search error: ' + err, true);
				}
			};
		} else if (vbtn) {
			// UX rule: show mic only on supported browsers.
			vbtn.style.display = 'none';
			if (vstatus) {
				vstatus.style.display = 'none';
				vstatus.textContent = '';
			}
		}
	});

	if ('serviceWorker' in navigator && typeof window.HALCHAL_SW_URL === 'string' && window.HALCHAL_SW_URL.length > 3) {
		window.addEventListener('load', function () {
			navigator.serviceWorker.register(window.HALCHAL_SW_URL, { scope: '/' }).catch(function (err) {
				if (typeof console !== 'undefined' && console.warn) {
					console.warn('PWA service worker registration failed:', err);
				}
			});
		});
	}

	/* PWA install tracking (admin: PWA Settings → Install stats) */
	function halchalReportPwaInstall(platform) {
		var cfg = window.HALCHAL_PWA;
		if (!cfg || !cfg.trackInstall || !cfg.trackUrl) return;
		var reportedKey = 'halchal_pwa_install_reported';
		try {
			if (localStorage.getItem(reportedKey) === '1') return;
		} catch (err) {}
		var body = 'platform=' + encodeURIComponent(platform || 'unknown');
		fetch(cfg.trackUrl, {
			method: 'POST',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: body,
			credentials: 'same-origin'
		}).then(function (res) {
			return res.json();
		}).then(function (data) {
			if (data && data.success) {
				try { localStorage.setItem(reportedKey, '1'); } catch (e) {}
			}
		}).catch(function () {});
	}

	function halchalIsStandalonePwa() {
		return window.matchMedia('(display-mode: standalone)').matches
			|| window.matchMedia('(display-mode: fullscreen)').matches
			|| window.navigator.standalone === true;
	}

	var pwaTrackCfg = window.HALCHAL_PWA;
	if (pwaTrackCfg && pwaTrackCfg.trackInstall) {
		window.addEventListener('appinstalled', function () {
			halchalReportPwaInstall('appinstalled');
		});
		window.addEventListener('load', function () {
			if (halchalIsStandalonePwa()) {
				halchalReportPwaInstall('standalone');
			}
		});
	}

	/* PWA install banner (admin: PWA Settings → Install prompt) */
	var pwaCfg = window.HALCHAL_PWA;
	if (pwaCfg && pwaCfg.install) {
		var deferredPrompt = null;
		var dismissAtKey = 'halchal_pwa_install_dismiss_at';
		var dismissCountKey = 'halchal_pwa_install_dismiss_count';
		var repeatTimer = null;

		function lsGet(key) {
			try { return localStorage.getItem(key); } catch (err) { return null; }
		}
		function lsSet(key, val) {
			try { localStorage.setItem(key, val); } catch (err) {}
		}
		function lsRemove(key) {
			try { localStorage.removeItem(key); } catch (err) {}
		}

		function isPwaInstalled() {
			return window.matchMedia('(display-mode: standalone)').matches
				|| window.matchMedia('(display-mode: fullscreen)').matches
				|| window.navigator.standalone === true;
		}

		function getRepeatDelayMs() {
			var sec = parseInt(pwaCfg.repeatDelay, 10);
			if (isNaN(sec) || sec < 15) sec = 90;
			return sec * 1000;
		}

		function getDismissCount() {
			var n = parseInt(lsGet(dismissCountKey), 10);
			return isNaN(n) || n < 0 ? 0 : n;
		}

		function isSnoozed() {
			if (isPwaInstalled()) return true;
			var maxDismiss = parseInt(pwaCfg.repeatMax, 10);
			if (!isNaN(maxDismiss) && maxDismiss > 0 && getDismissCount() >= maxDismiss) {
				return true;
			}
			var at = parseInt(lsGet(dismissAtKey), 10);
			if (!at) return false;
			return (Date.now() - at) < getRepeatDelayMs();
		}

		function clearDismissState() {
			lsRemove(dismissAtKey);
			lsRemove(dismissCountKey);
			lsRemove('halchal_pwa_install_dismiss');
		}

		function scheduleInstallBanner() {
			if (repeatTimer) {
				clearTimeout(repeatTimer);
				repeatTimer = null;
			}
			if (isSnoozed() || !deferredPrompt) return;
			var wait = getRepeatDelayMs();
			var at = parseInt(lsGet(dismissAtKey), 10);
			if (at) {
				var remaining = wait - (Date.now() - at);
				if (remaining > 0) wait = remaining;
			}
			repeatTimer = setTimeout(showInstallBanner, wait);
		}

		window.addEventListener('beforeinstallprompt', function (e) {
			e.preventDefault();
			deferredPrompt = e;
			scheduleInstallBanner();
		});

		window.addEventListener('appinstalled', function () {
			clearDismissState();
			if (repeatTimer) clearTimeout(repeatTimer);
			var existing = document.getElementById('halchal-pwa-install');
			if (existing && existing.parentNode) existing.parentNode.removeChild(existing);
		});

		function showInstallBanner() {
			if (!deferredPrompt || isSnoozed()) return;
			if (document.getElementById('halchal-pwa-install')) return;
			var bar = document.createElement('div');
			bar.id = 'halchal-pwa-install';
			bar.className = 'halchal-pwa-install';
			bar.setAttribute('role', 'dialog');
			bar.innerHTML =
				'<div class="halchal-pwa-install-inner">' +
				'<strong class="halchal-pwa-install-title"></strong>' +
				'<p class="halchal-pwa-install-msg"></p>' +
				'<div class="halchal-pwa-install-actions">' +
				'<button type="button" class="halchal-pwa-install-btn halchal-pwa-install-yes">Install</button>' +
				'<button type="button" class="halchal-pwa-install-btn halchal-pwa-install-no">Not now</button>' +
				'</div></div>';
			var titleEl = bar.querySelector('.halchal-pwa-install-title');
			var msgEl = bar.querySelector('.halchal-pwa-install-msg');
			if (titleEl) titleEl.textContent = pwaCfg.title || 'Install app';
			if (msgEl) msgEl.textContent = pwaCfg.message || '';
			bar.querySelector('.halchal-pwa-install-yes').addEventListener('click', function () {
				deferredPrompt.prompt();
				deferredPrompt.userChoice.finally(function (choice) {
					if (choice && choice.outcome === 'accepted') {
						clearDismissState();
					}
					if (bar.parentNode) bar.parentNode.removeChild(bar);
				});
			});
			bar.querySelector('.halchal-pwa-install-no').addEventListener('click', function () {
				lsSet(dismissAtKey, String(Date.now()));
				lsSet(dismissCountKey, String(getDismissCount() + 1));
				lsRemove('halchal_pwa_install_dismiss');
				if (bar.parentNode) bar.parentNode.removeChild(bar);
				scheduleInstallBanner();
			});
			document.body.appendChild(bar);
		}

		var delaySec = parseInt(pwaCfg.delay, 10);
		if (isNaN(delaySec) || delaySec < 0) delaySec = 8;
		lsRemove('halchal_pwa_install_dismiss');
		window.addEventListener('load', function () {
			if (isPwaInstalled()) {
				clearDismissState();
				return;
			}
			setTimeout(function () {
				if (!isSnoozed()) {
					showInstallBanner();
				} else {
					scheduleInstallBanner();
				}
			}, delaySec * 1000);
		});
	}
})();
