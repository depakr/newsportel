(function () {
    'use strict';

    var root = document.querySelector('[data-ipo-page]');
    if (!root) return;

    var searchInput = root.querySelector('[data-ipo-search]');
    var sortSelect = root.querySelector('[data-ipo-sort]');
    var filterEmpty = root.querySelector('[data-ipo-filter-empty]');
    var statBtns = root.querySelectorAll('[data-ipo-stat-filter]');
    var activeFilter = 'all';

    function getItems() {
        return root.querySelectorAll('[data-ipo-item]');
    }

    function getCardsContainer(section) {
        return section ? section.querySelector('[data-ipo-cards]') : null;
    }

    function updateVisibleCounts() {
        root.querySelectorAll('[data-ipo-section]').forEach(function (section) {
            var items = section.querySelectorAll('[data-ipo-item]:not(.is-hidden)');
            var countEl = section.querySelector('[data-ipo-visible-count]');
            if (countEl) countEl.textContent = String(items.length);
        });
    }

    function applyFilters() {
        var q = searchInput ? (searchInput.value || '').trim().toLowerCase() : '';
        var anyVisible = false;
        getItems().forEach(function (el) {
            var status = el.getAttribute('data-status') || '';
            var blob = el.getAttribute('data-search') || '';
            var statusOk = activeFilter === 'all' || status === activeFilter;
            var searchOk = q === '' || blob.indexOf(q) !== -1;
            var show = statusOk && searchOk;
            el.classList.toggle('is-hidden', !show);
            if (show) anyVisible = true;
        });
        if (filterEmpty) filterEmpty.classList.toggle('is-visible', !anyVisible);
        updateVisibleCounts();
    }

    if (searchInput) {
        searchInput.addEventListener('input', applyFilters);
    }

    statBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            activeFilter = btn.getAttribute('data-filter') || 'all';
            statBtns.forEach(function (b) { b.classList.toggle('is-active', b === btn); });
            applyFilters();
        });
    });

    if (sortSelect) {
        sortSelect.addEventListener('change', function () {
            var key = sortSelect.value;
            root.querySelectorAll('[data-ipo-section]').forEach(function (section) {
                var container = getCardsContainer(section);
                if (!container) return;
                var cards = Array.prototype.slice.call(container.querySelectorAll('[data-ipo-item]'));
                var statusRank = { Open: 0, Upcoming: 1, Closed: 2, Allotted: 3 };
                cards.sort(function (a, b) {
                    if (key === 'status') {
                        var ra = statusRank[a.getAttribute('data-status')] !== undefined ? statusRank[a.getAttribute('data-status')] : 9;
                        var rb = statusRank[b.getAttribute('data-status')] !== undefined ? statusRank[b.getAttribute('data-status')] : 9;
                        if (ra !== rb) return ra - rb;
                        return (parseInt(a.getAttribute('data-close-ts'), 10) || 0) -
                            (parseInt(b.getAttribute('data-close-ts'), 10) || 0);
                    }
                    if (key === 'close') {
                        return (parseInt(a.getAttribute('data-close-ts'), 10) || 0) -
                            (parseInt(b.getAttribute('data-close-ts'), 10) || 0);
                    }
                    if (key === 'company') {
                        return (a.getAttribute('data-search') || '').localeCompare(b.getAttribute('data-search') || '');
                    }
                    return 0;
                });
                cards.forEach(function (c) { container.appendChild(c); });
            });
        });
    }

    function tickCountdowns() {
        root.querySelectorAll('.ipo-countdown').forEach(function (node) {
            var end = parseInt(node.getAttribute('data-end') || '0', 10);
            var now = Math.floor(Date.now() / 1000);
            var diff = end - now;
            if (diff <= 0) {
                node.textContent = 'बन्द';
                return;
            }
            var d = Math.floor(diff / 86400);
            var h = Math.floor((diff % 86400) / 3600);
            var m = Math.floor((diff % 3600) / 60);
            if (d > 0) {
                node.textContent = d + ' दिन ' + h + ' घण्टा बाँकी';
            } else {
                node.textContent = h + ' घण्टा ' + m + ' मिनेट बाँकी';
            }
        });
    }
    tickCountdowns();
    setInterval(tickCountdowns, 1000);

    root.querySelectorAll('.ipo-calc-run').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var wrap = btn.closest('[data-price]');
            if (!wrap) return;
            var price = parseFloat(wrap.getAttribute('data-price') || '0');
            var unitsInput = wrap.querySelector('.ipo-calc-units');
            var out = wrap.querySelector('.ipo-calc-result');
            var units = parseInt(unitsInput && unitsInput.value ? unitsInput.value : '0', 10);
            if (!out || units < 1 || price <= 0) return;
            var total = units * price;
            out.textContent = 'रु. ' + total.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        });
    });

    var cBtn = document.getElementById('calc-btn');
    var cOut = document.getElementById('calc-out');
    if (cBtn && cOut) {
        cBtn.addEventListener('click', function () {
            var units = parseInt(document.getElementById('calc-units').value || '0', 10);
            var price = parseFloat(document.getElementById('calc-price').value || '0');
            var fees = parseFloat(document.getElementById('calc-fees').value || '0');
            var total = (units * price) + fees;
            cOut.className = 'ipo-calc-out is-visible';
            cOut.innerHTML = '<strong>Total payable:</strong> Rs. ' + total.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        });
    }

    applyFilters();

    root.querySelectorAll('[data-ipo-share-copy]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var text = btn.getAttribute('data-ipo-copy-message') || btn.getAttribute('data-ipo-copy-url') || '';
            if (!text) return;
            var label = btn.querySelector('.ipo-card-share__copy-text');
            function done() {
                btn.classList.add('is-copied');
                if (label) label.textContent = 'कपि भयो!';
                setTimeout(function () {
                    btn.classList.remove('is-copied');
                    if (label) label.textContent = 'विवरण कपि';
                }, 2000);
            }
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(done).catch(function () {
                    window.prompt('कपि गर्नुहोस्:', text);
                });
            } else {
                window.prompt('कपि गर्नुहोस्:', text);
            }
        });
    });

    if (window.location.hash && window.location.hash.indexOf('ipo-') === 1) {
        var target = document.getElementById(window.location.hash.slice(1));
        if (target) {
            setTimeout(function () {
                target.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }, 150);
        }
    }
})();
