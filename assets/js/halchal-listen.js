/**
 * Article listen (browser TTS) — prefers Nepali (ne-NP), falls back to Hindi Devanagari.
 */
(function () {
	if (!window.speechSynthesis) {
		window.halchalListen = { bind: function () {}, stop: function () {}, speak: function () {} };
		return;
	}

	var activeBtn = null;
	var playerEl = null;
	var chunkIndex = 0;
	var chunks = [];
	var cachedVoice = null;
	var cachedVoiceLabel = '';
	var VOICE_PREF_KEY = 'halchal_listen_voice_uri';

	var DEV_DIGITS = ['०', '१', '२', '३', '४', '५', '६', '७', '८', '९'];

	function getVoices() {
		return speechSynthesis.getVoices() || [];
	}

	function ensureVoices(callback) {
		if (getVoices().length > 0) {
			callback();
			return;
		}
		var done = false;
		function finish() {
			if (done) return;
			done = true;
			callback();
		}
		if (typeof speechSynthesis.onvoiceschanged !== 'undefined') {
			speechSynthesis.onvoiceschanged = function () {
				cachedVoice = null;
				speechSynthesis.onvoiceschanged = null;
				finish();
			};
		}
		getVoices();
		setTimeout(finish, 500);
	}

	function isNepaliLang(lang) {
		lang = (lang || '').toLowerCase();
		return lang === 'ne-np' || lang === 'ne' || lang.indexOf('ne-') === 0;
	}

	function isHindiLang(lang) {
		lang = (lang || '').toLowerCase();
		return lang === 'hi-in' || lang.indexOf('hi') === 0;
	}

	function voiceScore(v) {
		var lang = (v.lang || '').toLowerCase();
		var name = (v.name || '').toLowerCase();
		var score = 0;

		if (lang === 'ne-np') score += 120;
		else if (lang === 'ne') score += 100;
		else if (lang.indexOf('ne-') === 0) score += 90;
		else if (lang === 'hi-in' || lang.indexOf('hi') === 0) score += 35;
		else if (lang.indexOf('en') === 0) score += 5;

		if (/nepali|nepal|नेपाल|नेपाली/.test(name)) score += 45;
		if (/hemkala|sabina|kalpana|sagar|google.*ne|microsoft.*ne/.test(name)) score += 30;
		if (v.localService) score += 12;
		if (/microsoft/.test(name) && score >= 35) score += 8;
		if (/google/.test(name) && isNepaliLang(lang)) score += 10;

		return score;
	}

	function findVoiceByUri(uri) {
		if (!uri) return null;
		var voices = getVoices();
		for (var i = 0; i < voices.length; i++) {
			if (voices[i].voiceURI === uri) return voices[i];
		}
		return null;
	}

	function pickBestVoice(minScore) {
		var voices = getVoices();
		var best = null;
		var bestScore = -1;
		for (var i = 0; i < voices.length; i++) {
			var s = voiceScore(voices[i]);
			if (s >= minScore && s > bestScore) {
				bestScore = s;
				best = voices[i];
			}
		}
		return best;
	}

	function pickVoice(forceRefresh) {
		if (!forceRefresh && cachedVoice) return cachedVoice;

		var voices = getVoices();
		if (!voices.length) return null;

		var saved = null;
		try {
			saved = localStorage.getItem(VOICE_PREF_KEY);
		} catch (e) {}
		if (saved) {
			var preferred = findVoiceByUri(saved);
			if (preferred) {
				cachedVoice = preferred;
				cachedVoiceLabel = preferred.name || preferred.lang || '';
				return cachedVoice;
			}
		}

		/* Prefer real Nepali voices first */
		var nepali = pickBestVoice(90);
		if (nepali) {
			cachedVoice = nepali;
			cachedVoiceLabel = nepali.name || nepali.lang || 'Nepali';
			return cachedVoice;
		}

		/* Hindi reads Devanagari when Nepali voice is not installed on device */
		for (var j = 0; j < voices.length; j++) {
			if (isHindiLang(voices[j].lang)) {
				cachedVoice = voices[j];
				cachedVoiceLabel = voices[j].name || 'Hindi';
				return cachedVoice;
			}
		}

		cachedVoice = voices[0];
		cachedVoiceLabel = voices[0].name || voices[0].lang || '';
		return cachedVoice;
	}

	function isNepaliVoice() {
		var v = pickVoice();
		if (!v) return false;
		var lang = (v.lang || '').toLowerCase();
		return isNepaliLang(lang) || voiceScore(v) >= 90;
	}

	function isHindiVoice() {
		var v = pickVoice();
		if (!v) return false;
		return isHindiLang(v.lang) && !isNepaliVoice();
	}

	function getListenableVoices() {
		return getVoices().filter(function (v) {
			var lang = (v.lang || '').toLowerCase();
			return isNepaliLang(lang) || isHindiLang(lang) || voiceScore(v) >= 35;
		}).sort(function (a, b) {
			return voiceScore(b) - voiceScore(a);
		});
	}

	function voiceStatusLabel() {
		if (isNepaliVoice()) return 'नेपाली आवाज';
		if (isHindiVoice()) return 'हिन्दी आवाज (नेपाली उपलब्ध छैन)';
		return cachedVoiceLabel || 'Browser speech';
	}

	function updateVoiceHints() {
		var label = voiceStatusLabel();
		document.querySelectorAll('.halchal-listen-voice-hint').forEach(function (el) {
			el.textContent = label + ' · Browser speech';
		});
	}

	function setPreferredVoice(uri) {
		try {
			if (uri) localStorage.setItem(VOICE_PREF_KEY, uri);
			else localStorage.removeItem(VOICE_PREF_KEY);
		} catch (e) {}
		cachedVoice = null;
		pickVoice(true);
		updateVoiceHints();
	}

	/** Prepare article text for clearer Nepali TTS */
	function normalizeNepaliForTts(text) {
		if (!text) return '';

		text = text.replace(/\u00a0/g, ' ');
		text = text.replace(/[\u200b-\u200d\ufeff]/g, '');

		/* English digits → Devanagari (better on Nepali/Hindi voices) */
		text = text.replace(/\d/g, function (d) {
			var n = parseInt(d, 10);
			return DEV_DIGITS[n] !== undefined ? DEV_DIGITS[n] : d;
		});

		/* Common news abbreviations */
		text = text.replace(/\bRs\.?\s*/gi, 'रुपैयाँ ');
		text = text.replace(/\bUSD\b/gi, 'यू एस डी ');
		text = text.replace(/\bNPR\b/gi, 'नेपाली रुपैयाँ ');
		text = text.replace(/(\d)\s*%/g, '$1 प्रतिशत');
		text = text.replace(/%/g, ' प्रतिशत ');

		/* Pause hints after Nepali / Latin sentence ends */
		text = text.replace(/([।!?])\s*/g, '$1, ');
		text = text.replace(/([,;:])(?!\s)/g, '$1 ');

		/* Collapse duplicate punctuation */
		text = text.replace(/,(\s*,)+/g, ', ');
		text = text.replace(/\s+/g, ' ').trim();

		return text;
	}

	function stripHtml(html) {
		var d = document.createElement('div');
		d.innerHTML = html;
		return normalizeNepaliForTts((d.textContent || d.innerText || ''));
	}

	function getTextFromBtn(btn) {
		var fromId = btn.getAttribute('data-listen-from');
		if (fromId) {
			var node = document.getElementById(fromId);
			if (node) {
				try {
					var parsed = JSON.parse(node.textContent || node.innerText || '""');
					if (typeof parsed === 'string' && parsed.trim() !== '') {
						return normalizeNepaliForTts(parsed.trim());
					}
				} catch (e) {}
			}
		}
		var raw = btn.getAttribute('data-listen-text');
		if (raw) return normalizeNepaliForTts(raw.trim());
		var sel = btn.getAttribute('data-listen-target');
		if (sel) {
			var el = document.querySelector(sel);
			if (el) return stripHtml(el.innerHTML);
		}
		return '';
	}

	function splitIntoSentences(text) {
		var sentences = [];
		var parts = text.split(/([।.!?]+)/);
		var buf = '';
		for (var i = 0; i < parts.length; i++) {
			var p = parts[i];
			if (!p) continue;
			if (/^[।.!?]+$/.test(p)) {
				buf += p;
				if (buf.trim()) {
					sentences.push(buf.trim());
					buf = '';
				}
			} else {
				buf += p;
			}
		}
		if (buf.trim()) sentences.push(buf.trim());
		return sentences.length ? sentences : [text];
	}

	function splitChunks(text) {
		var maxLen = 160;
		var sentences = splitIntoSentences(text);

		var out = [];
		var buf = '';

		function flush() {
			if (buf.trim()) {
				out.push(buf.trim());
				buf = '';
			}
		}

		for (var i = 0; i < sentences.length; i++) {
			var piece = sentences[i].trim();
			if (!piece) continue;
			if (piece.length > maxLen) {
				flush();
				var words = piece.split(/\s+/);
				var wbuf = '';
				for (var w = 0; w < words.length; w++) {
					var word = words[w];
					if ((wbuf + ' ' + word).trim().length > maxLen) {
						if (wbuf.trim()) out.push(wbuf.trim());
						wbuf = word;
					} else {
						wbuf = wbuf ? wbuf + ' ' + word : word;
					}
				}
				if (wbuf.trim()) out.push(wbuf.trim());
				continue;
			}
			if ((buf + ' ' + piece).trim().length > maxLen) {
				flush();
				buf = piece;
			} else {
				buf = buf ? buf + ' ' + piece : piece;
			}
		}
		flush();

		if (!out.length) {
			out.push(text.substring(0, maxLen));
		}
		return out;
	}

	function setPlaying(btn, on, statusMsg) {
		document.querySelectorAll('.halchal-listen-btn.is-playing').forEach(function (b) {
			if (b !== btn) b.classList.remove('is-playing');
		});
		if (btn) {
			btn.classList.toggle('is-playing', on);
			var label = btn.querySelector('.halchal-listen-btn-label');
			if (label) {
				label.textContent = on ? 'रोक्नुहोस् / Stop' : (btn.getAttribute('data-label-default') || 'सुन्नुहोस् / Listen');
			}
		}
		activeBtn = on ? btn : null;
		if (playerEl) {
			playerEl.classList.toggle('is-visible', on);
			playerEl.setAttribute('aria-hidden', on ? 'false' : 'true');
			var txt = playerEl.querySelector('.halchal-listen-player-text');
			if (txt && statusMsg) txt.textContent = statusMsg;
		}
	}

	function stopAll() {
		chunkIndex = 0;
		chunks = [];
		try {
			speechSynthesis.cancel();
		} catch (e) {}
		setPlaying(null, false);
	}

	function showPlayer() {
		if (playerEl) return;
		playerEl = document.getElementById('halchal-listen-player');
		if (!playerEl) {
			playerEl = document.createElement('div');
			playerEl.id = 'halchal-listen-player';
			playerEl.className = 'halchal-listen-player';
			playerEl.setAttribute('aria-hidden', 'true');
			playerEl.innerHTML =
				'<div class="halchal-listen-player-inner">' +
				'<span class="halchal-listen-player-pulse" aria-hidden="true"></span>' +
				'<span class="halchal-listen-player-text">सुन्दै… / Listening</span>' +
				'<button type="button" class="halchal-listen-player-stop">रोक्नुहोस् / Stop</button>' +
				'</div>';
			document.body.appendChild(playerEl);
			playerEl.querySelector('.halchal-listen-player-stop').addEventListener('click', stopAll);
		}
	}

	function makeUtterance(text) {
		var u = new SpeechSynthesisUtterance(text);
		var v = pickVoice();

		if (v) {
			u.voice = v;
			if (isNepaliVoice()) {
				u.lang = 'ne-NP';
			} else {
				u.lang = v.lang || 'hi-IN';
			}
		} else {
			u.lang = 'ne-NP';
		}

		/* Slightly slower + clear for Devanagari */
		u.rate = isNepaliVoice() ? 0.86 : 0.9;
		u.pitch = 1.02;
		u.volume = 1;
		return u;
	}

	function playNextChunk(btn) {
		if (!activeBtn || activeBtn !== btn) return;
		if (chunkIndex >= chunks.length) {
			stopAll();
			return;
		}
		var line = chunks[chunkIndex];
		chunkIndex += 1;

		var status = 'सुन्दै… (' + chunkIndex + '/' + chunks.length + ')';
		status = voiceStatusLabel() + ' · ' + status;
		setPlaying(btn, true, status);

		var u = makeUtterance(line);
		u.onend = function () {
			setTimeout(function () {
				playNextChunk(btn);
			}, 140);
		};
		u.onerror = function () {
			setTimeout(function () {
				if (chunkIndex < chunks.length) {
					playNextChunk(btn);
				} else {
					stopAll();
				}
			}, 80);
		};

		try {
			speechSynthesis.resume();
		} catch (e) {}
		speechSynthesis.speak(u);

		/* Chrome: keep queue alive */
		try {
			setTimeout(function () {
				if (activeBtn === btn) speechSynthesis.resume();
			}, 40);
		} catch (e2) {}
	}

	function startSpeaking(btn, text) {
		text = normalizeNepaliForTts(text);
		chunks = splitChunks(text);
		chunkIndex = 0;
		showPlayer();
		pickVoice();
		setPlaying(btn, true, voiceStatusLabel() + ' · सुन्दै…');
		playNextChunk(btn);
	}

	function speak(btn) {
		var text = getTextFromBtn(btn);
		if (!text) {
			alert('यो लेखको पाठ पढ्न सकिएन। / Could not load article text for audio.');
			return;
		}

		try {
			speechSynthesis.cancel();
		} catch (e) {}

		ensureVoices(function () {
			setTimeout(function () {
				startSpeaking(btn, text);
			}, 100);
		});
	}

	function bind(btn) {
		if (!btn || btn.getAttribute('data-listen-bound') === '1') return;
		btn.setAttribute('data-listen-bound', '1');
		if (!btn.getAttribute('data-label-default')) {
			var lab = btn.querySelector('.halchal-listen-btn-label');
			btn.setAttribute('data-label-default', lab ? lab.textContent : 'सुन्नुहोस् / Listen');
		}
		btn.addEventListener('click', function () {
			if (btn.classList.contains('is-playing')) {
				stopAll();
				return;
			}
			try {
				speechSynthesis.resume();
			} catch (e) {}
			speak(btn);
		});
	}

	function bindVoiceSelect(btn) {
		var wrap = btn.closest('.halchal-article-tools');
		if (!wrap || wrap.querySelector('.halchal-listen-voice-select')) return;

		var voices = getListenableVoices();
		if (voices.length < 2) return;

		var sel = document.createElement('select');
		sel.className = 'halchal-listen-voice-select';
		sel.setAttribute('aria-label', 'Choose voice');

		var auto = document.createElement('option');
		auto.value = '';
		auto.textContent = 'Auto (Nepali preferred)';
		sel.appendChild(auto);

		voices.forEach(function (v) {
			var opt = document.createElement('option');
			opt.value = v.voiceURI;
			var tag = isNepaliLang(v.lang) ? 'नेपाली' : (isHindiLang(v.lang) ? 'हिन्दी' : v.lang);
			opt.textContent = tag + ' — ' + (v.name || v.lang);
			sel.appendChild(opt);
		});

		try {
			var saved = localStorage.getItem(VOICE_PREF_KEY);
			if (saved) sel.value = saved;
		} catch (e) {}

		sel.addEventListener('change', function () {
			setPreferredVoice(sel.value || '');
		});

		wrap.appendChild(sel);
	}

	window.halchalListen = {
		bind: bind,
		stop: stopAll,
		speak: speak,
		pickVoice: pickVoice,
		isNepaliVoice: isNepaliVoice,
		isHindiVoice: isHindiVoice,
		getVoices: getListenableVoices,
		setPreferredVoice: setPreferredVoice
	};

	document.addEventListener('DOMContentLoaded', function () {
		ensureVoices(function () {
			pickVoice();
			updateVoiceHints();
			document.querySelectorAll('.halchal-listen-btn').forEach(function (btn) {
				bind(btn);
				bindVoiceSelect(btn);
			});
		});
	});

	window.addEventListener('pagehide', stopAll);
})();
