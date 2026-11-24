(function() {
    var root = document.querySelector('[data-weather-root]');
    if (!root) return;

    var geoUrl = root.getAttribute('data-geo-url') || '';
    var askLocation = root.getAttribute('data-ask-location') === '1';
    var geoMode = root.getAttribute('data-geo-mode') === '1';
    var showHourly = root.getAttribute('data-show-hourly') === '1';
    var showDetails = root.getAttribute('data-show-details') === '1';
    var pageUrl = root.getAttribute('data-page-url') || '';
    var shareUrl = root.getAttribute('data-share-url') || '';

    var promptEl = document.getElementById('halchal-wx-loc-prompt');
    var loadingEl = document.getElementById('halchal-wx-loc-loading');
    var geoView = document.getElementById('halchal-wx-geo-view');
    var cityView = document.getElementById('halchal-wx-city-view');
    var locBtn = document.getElementById('halchal-wx-loc-btn');
    var locTab = document.getElementById('halchal-wx-loc-tab');

    var STORAGE_KEY = 'halchal_wx_coords';
    var STORAGE_TIME = 'halchal_wx_coords_at';
    var CACHE_MAX_AGE = 20 * 60 * 1000;

    function esc(s) {
        var d = document.createElement('div');
        d.textContent = s == null ? '' : String(s);
        return d.innerHTML;
    }

    function fmtTemp(v) {
        if (v == null || isNaN(v)) return '—';
        return Number(v).toFixed(1) + '°C';
    }

    function fmtWind(v) {
        if (v == null || isNaN(v)) return '—';
        return Number(v).toFixed(1) + ' km/h';
    }

    function fmtDayParts(dateStr) {
        var map = ['आइत', 'सोम', 'मङ्गल', 'बुध', 'बिही', 'शुक्र', 'शनि'];
        try {
            var d = new Date(dateStr + 'T12:00:00');
            var today = new Date();
            var isToday = d.toDateString() === today.toDateString();
            return {
                week: isToday ? 'आज' : map[d.getDay()],
                date: d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }),
                is_today: isToday
            };
        } catch (e) {
            return { week: '', date: dateStr, is_today: false };
        }
    }

    function dailyRange(days) {
        var min = null, max = null;
        days.forEach(function(day) {
            if (day.temp_min != null) min = min === null ? day.temp_min : Math.min(min, day.temp_min);
            if (day.temp_max != null) max = max === null ? day.temp_max : Math.max(max, day.temp_max);
        });
        if (min === null || max === null || max <= min) return { min: 0, max: 30 };
        return { min: min, max: max };
    }

    function tempBar(low, high, rangeMin, rangeMax) {
        var span = rangeMax - rangeMin;
        if (span <= 0 || low == null || high == null) return { left: 0, width: 50 };
        return {
            left: Math.max(0, Math.min(100, ((low - rangeMin) / span) * 100)),
            width: Math.max(8, Math.min(100, ((high - low) / span) * 100))
        };
    }

    function isHourNow(timeStr) {
        try {
            var d = new Date(timeStr);
            var n = new Date();
            return d.getFullYear() === n.getFullYear() && d.getMonth() === n.getMonth() &&
                d.getDate() === n.getDate() && d.getHours() === n.getHours();
        } catch (e) { return false; }
    }

    function renderHourly(hours) {
        var html = '<section class="halchal-wx-panel halchal-wx-panel--hourly" aria-label="२४ घण्टाको पूर्वानुमान">';
        html += '<div class="halchal-wx-panel__head"><h3 class="halchal-wx-panel__title">२४ घण्टा</h3>';
        html += '<p class="halchal-wx-panel__sub">अर्को २४ घण्टाको प्रति घण्टा पूर्वानुमान · ← स्क्रोल गर्नुहोस्</p></div>';
        html += '<div class="halchal-wx-hourly-wrap"><div class="halchal-wx-hourly">';
        hours.forEach(function(h) {
            var now = isHourNow(h.time);
            var timeLabel = now ? 'अहिले' : (h.time_label || '');
            var precip = h.precip_prob != null ? parseInt(h.precip_prob, 10) : null;
            html += '<div class="halchal-wx-hour' + (now ? ' halchal-wx-hour--now' : '') + '">';
            html += '<span class="halchal-wx-hour__time">' + esc(timeLabel) + '</span>';
            html += '<span class="halchal-wx-hour__icon" aria-hidden="true">' + (h.icon || '') + '</span>';
            html += '<strong class="halchal-wx-hour__temp">' + (h.temp != null ? esc(Math.round(h.temp) + '°') : '—') + '</strong>';
            if (precip != null && precip > 0) {
                html += '<span class="halchal-wx-hour__rain">💧 ' + esc(precip) + '%</span>';
            } else {
                html += '<span class="halchal-wx-hour__rain halchal-wx-hour__rain--dry">—</span>';
            }
            html += '</div>';
        });
        html += '</div></div></section>';
        return html;
    }

    function renderDaily(days) {
        var range = dailyRange(days);
        var html = '<section class="halchal-wx-panel halchal-wx-panel--daily" aria-label="दैनिक पूर्वानुमान">';
        html += '<div class="halchal-wx-panel__head"><h3 class="halchal-wx-panel__title">' + days.length + ' दिन पूर्वानुमान</h3>';
        html += '<p class="halchal-wx-panel__sub">उच्च / न्यून तापक्रम र वर्षाको सम्भावना</p></div>';
        html += '<div class="halchal-wx-daily">';
        days.forEach(function(day) {
            var head = fmtDayParts(day.date);
            var bar = tempBar(day.temp_min, day.temp_max, range.min, range.max);
            var precip = day.precip_prob != null ? parseInt(day.precip_prob, 10) : null;
            html += '<article class="halchal-wx-day' + (head.is_today ? ' halchal-wx-day--today' : '') + '">';
            html += '<p class="halchal-wx-day__week">' + esc(head.week) + '</p>';
            html += '<p class="halchal-wx-day__date">' + esc(head.date) + '</p>';
            html += '<div class="halchal-wx-day__icon-wrap"><span class="halchal-wx-day__icon" aria-hidden="true">' + (day.icon || '') + '</span></div>';
            html += '<p class="halchal-wx-day__label">' + esc(day.label_np || '') + '</p>';
            html += '<div class="halchal-wx-day__bar-track" aria-hidden="true"><span class="halchal-wx-day__bar-fill" style="left:' + bar.left + '%;width:' + bar.width + '%"></span></div>';
            html += '<div class="halchal-wx-day__temps">';
            html += '<span class="halchal-wx-day__max">' + (day.temp_max != null ? esc(Math.round(day.temp_max) + '°') : '—') + '</span>';
            html += '<span class="halchal-wx-day__min">' + (day.temp_min != null ? esc(Math.round(day.temp_min) + '°') : '—') + '</span>';
            html += '</div>';
            if (precip != null && precip > 0) {
                html += '<span class="halchal-wx-day__rain">💧 ' + esc(precip) + '%</span>';
            } else {
                html += '<span class="halchal-wx-day__rain halchal-wx-day__rain--dry">सुख्खा</span>';
            }
            html += '</article>';
        });
        html += '</div></section>';
        return html;
    }

    function fmtDay(dateStr) {
        try {
            var d = new Date(dateStr + 'T12:00:00');
            return d.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' });
        } catch (e) {
            return dateStr;
        }
    }

    function setVisible(el, on) {
        if (!el) return;
        el.hidden = !on;
        el.classList.toggle('is-visible', on);
    }

    function setLoading(on) {
        setVisible(loadingEl, on);
        if (on && promptEl) promptEl.hidden = true;
    }

    function setActiveLocTab(active) {
        if (locTab) {
            locTab.classList.toggle('is-active', active);
        }
        root.querySelectorAll('.halchal-wx-cities__btn:not(.halchal-wx-cities__btn--loc)').forEach(function(a) {
            a.classList.remove('is-active');
        });
        var sel = document.getElementById('halchal-wx-city');
        if (sel && active) sel.value = '';
    }

    function setActiveCityTab() {
        if (locTab) locTab.classList.remove('is-active');
    }

    function readStoredCoords() {
        try {
            var raw = sessionStorage.getItem(STORAGE_KEY);
            var at = parseInt(sessionStorage.getItem(STORAGE_TIME) || '0', 10);
            if (!raw || !at || (Date.now() - at) > CACHE_MAX_AGE) return null;
            var p = JSON.parse(raw);
            if (p && typeof p.lat === 'number' && typeof p.lon === 'number') return p;
        } catch (e) {}
        return null;
    }

    function storeCoords(lat, lon) {
        try {
            sessionStorage.setItem(STORAGE_KEY, JSON.stringify({ lat: lat, lon: lon }));
            sessionStorage.setItem(STORAGE_TIME, String(Date.now()));
        } catch (e) {}
    }

    function renderWeather(data) {
        if (!geoView || !data || !data.weather) return;
        var w = data.weather;
        var c = w.current || {};
        var html = '';

        html += '<section class="halchal-wx-hero halchal-wx-hero--geo" aria-label="हालको मौसम">';
        html += '<div class="halchal-wx-hero__main">';
        html += '<p class="halchal-wx-hero__city">' + esc(w.name_np) + '</p>';
        if (w.place_label) {
            html += '<p class="halchal-wx-hero__place">' + esc(w.place_label) + '</p>';
        }
        html += '<p class="halchal-wx-hero__coords">📍 ' + Number(w.lat).toFixed(4) + ', ' + Number(w.lon).toFixed(4) + '</p>';
        html += '<p class="halchal-wx-hero__condition">' + esc(c.label_np || '') + '</p>';
        html += '<p class="halchal-wx-hero__temp">' + esc(fmtTemp(c.temp)) + '</p>';
        html += '</div>';
        html += '<div class="halchal-wx-hero__icon" aria-hidden="true">' + (c.icon || '🌡️') + '</div>';
        html += '</section>';

        if (data.show_details && showDetails) {
            html += '<div class="halchal-wx-details">';
            html += '<div class="halchal-wx-detail"><span class="halchal-wx-detail__icon" aria-hidden="true">🌡️</span><span class="halchal-wx-detail__label">अनुभूति</span><strong>' + esc(fmtTemp(c.feels)) + '</strong></div>';
            html += '<div class="halchal-wx-detail"><span class="halchal-wx-detail__icon" aria-hidden="true">💧</span><span class="halchal-wx-detail__label">आर्द्रता</span><strong>' + (c.humidity != null ? esc(c.humidity + '%') : '—') + '</strong></div>';
            html += '<div class="halchal-wx-detail"><span class="halchal-wx-detail__icon" aria-hidden="true">💨</span><span class="halchal-wx-detail__label">हावा</span><strong>' + esc(fmtWind(c.wind)) + '</strong></div>';
            html += '</div>';
        }

        if (data.show_hourly && showHourly && w.hourly && w.hourly.length) {
            html += renderHourly(w.hourly);
        }

        if (w.daily && w.daily.length) {
            html += renderDaily(w.daily);
        }

        if (data.synced_at) {
            html += '<p class="halchal-wx-geo-updated"><strong>लाइभ अद्यावधिक:</strong> ' + esc(data.synced_at) + '</p>';
        }

        geoView.innerHTML = html;
        setVisible(geoView, true);
        setVisible(cityView, false);
        setActiveLocTab(true);

        if (window.history && window.history.replaceState) {
            var shareCity = (data.nearest_city && data.nearest_city.key) ? data.nearest_city.key : 'kathmandu';
            window.history.replaceState({}, '', pageUrl.split('?')[0] + '?loc=1');
            geoView.setAttribute('data-share-city', shareCity);
        }

        if (w.lat != null && w.lon != null) {
            refreshGeoShare(w.lat, w.lon);
        }
    }

    function refreshGeoShare(lat, lon) {
        if (!shareUrl || typeof window.halchalWxUpdateShare !== 'function') return;
        fetch(shareUrl + '?lat=' + encodeURIComponent(lat) + '&lon=' + encodeURIComponent(lon), { credentials: 'same-origin' })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data && data.ok && data.share) {
                    window.halchalWxUpdateShare(data.share);
                }
            })
            .catch(function() {});
    }

    function fetchWeather(lat, lon) {
        if (!geoUrl) return Promise.reject(new Error('No API'));
        setLoading(true);
        return fetch(geoUrl + '?lat=' + encodeURIComponent(lat) + '&lon=' + encodeURIComponent(lon), { credentials: 'same-origin' })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                setLoading(false);
                if (!data || !data.ok) {
                    throw new Error((data && data.message) ? data.message : 'Fetch failed');
                }
                storeCoords(lat, lon);
                renderWeather(data);
                return data;
            })
            .catch(function(err) {
                setLoading(false);
                if (promptEl) {
                    promptEl.hidden = false;
                    var errEl = document.getElementById('halchal-wx-loc-error');
                    if (errEl) errEl.textContent = err.message || 'मौसम लोड हुन सकेन।';
                }
                throw err;
            });
    }

    function requestLocation(fromUser) {
        if (!navigator.geolocation) {
            if (promptEl) promptEl.hidden = false;
            return;
        }
        if (promptEl) promptEl.hidden = true;
        setLoading(true);

        navigator.geolocation.getCurrentPosition(
            function(pos) {
                fetchWeather(pos.coords.latitude, pos.coords.longitude);
            },
            function(err) {
                setLoading(false);
                if (promptEl) {
                    promptEl.hidden = false;
                    var errEl = document.getElementById('halchal-wx-loc-error');
                    var msg = 'स्थान अनुमति दिइएन।';
                    if (err.code === 1) msg = 'स्थान अनुमति अस्वीकार गरियो। तलको बटनबाट फेरि प्रयास गर्नुहोस्।';
                    else if (err.code === 2) msg = 'स्थान पत्ता लगाउन सकिएन।';
                    else if (err.code === 3) msg = 'समय समाप्त। फेरि प्रयास गर्नुहोस्।';
                    if (errEl) errEl.textContent = msg;
                }
                if (!fromUser && cityView) {
                    setVisible(cityView, true);
                    setVisible(geoView, false);
                }
            },
            { enableHighAccuracy: true, timeout: 15000, maximumAge: CACHE_MAX_AGE }
        );
    }

    function showGeoView() {
        setActiveLocTab(true);
        var stored = readStoredCoords();
        if (stored) {
            fetchWeather(stored.lat, stored.lon).catch(function() {
                requestLocation(true);
            });
            return;
        }
        requestLocation(true);
    }

    if (locBtn) {
        locBtn.addEventListener('click', function(e) {
            e.preventDefault();
            showGeoView();
        });
    }

    if (locTab) {
        locTab.addEventListener('click', function(e) {
            e.preventDefault();
            showGeoView();
        });
    }

    root.querySelectorAll('.halchal-wx-cities__btn:not(.halchal-wx-cities__btn--loc)').forEach(function(a) {
        a.addEventListener('click', function() {
            setActiveCityTab();
        });
    });

    if (!askLocation || !geoMode) {
        return;
    }

    var stored = readStoredCoords();
    if (stored) {
        fetchWeather(stored.lat, stored.lon).catch(function() {
            requestLocation(false);
        });
    } else {
        if (promptEl) promptEl.hidden = false;
        requestLocation(false);
    }
})();
