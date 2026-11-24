(function () {
    var root = document.querySelector('[data-rss-root]');
    var list = document.getElementById('rss-feed-list');
    if (!list) return;

    var total = parseInt(list.getAttribute('data-total') || '0', 10);
    var sourceId = parseInt(list.getAttribute('data-source') || '0', 10);
    var loadMoreBtn = document.getElementById('rss-load-more');
    var showLessBtn = document.getElementById('rss-show-less');
    var showAllBtn = document.getElementById('rss-show-all');
    var countSpan = document.querySelector('.halchal-rss-count');
    var searchInput = document.getElementById('halchal-rss-search');
    var searchEmpty = document.getElementById('halchal-rss-search-empty');
    var baseUrl = window.HALCHAL_RSS_LOAD_URL || 'rss-load.php';
    var initialShown = 10;

    function visibleCards() {
        return Array.prototype.filter.call(list.querySelectorAll('.halchal-rss-card'), function (card) {
            return card.style.display !== 'none';
        });
    }

    function updateCount() {
        var shown = list.querySelectorAll('.halchal-rss-card').length;
        if (countSpan) {
            countSpan.textContent = shown + ' / ' + total + ' लेख';
        }
        if (loadMoreBtn) {
            loadMoreBtn.style.display = shown < total ? 'inline-block' : 'none';
            loadMoreBtn.disabled = false;
            loadMoreBtn.textContent = 'थप लोड (८)';
        }
        if (showLessBtn) {
            showLessBtn.style.display = shown > initialShown ? 'inline-block' : 'none';
        }
        if (showAllBtn) {
            showAllBtn.style.display = shown < total ? 'inline-block' : 'none';
            showAllBtn.disabled = false;
            showAllBtn.textContent = 'सबै देखाउनुहोस्';
        }
    }

    function loadItems(offset, limit, done) {
        var url = baseUrl + '?offset=' + offset + '&limit=' + limit;
        if (sourceId > 0) url += '&feed_id=' + sourceId;
        var req = new XMLHttpRequest();
        req.open('GET', url, true);
        req.onreadystatechange = function () {
            if (req.readyState !== 4) return;
            if (req.status === 200 && req.responseText) {
                var wrap = document.createElement('div');
                wrap.innerHTML = req.responseText.trim();
                var nodes = wrap.querySelectorAll('li');
                for (var i = 0; i < nodes.length; i++) {
                    list.appendChild(nodes[i]);
                }
                if (done) done();
                filterSearch();
                updateCount();
            }
            if (loadMoreBtn) loadMoreBtn.disabled = false;
            if (showAllBtn) showAllBtn.disabled = false;
        };
        if (loadMoreBtn) loadMoreBtn.disabled = true;
        if (showAllBtn) showAllBtn.disabled = true;
        req.send();
    }

    function filterSearch() {
        if (!searchInput) return;
        var q = (searchInput.value || '').toLowerCase().trim();
        var any = false;
        list.querySelectorAll('.halchal-rss-card').forEach(function (card) {
            var hay = (card.getAttribute('data-rss-search') || '').toLowerCase();
            var show = q === '' || hay.indexOf(q) !== -1;
            card.style.display = show ? '' : 'none';
            if (show) any = true;
        });
        if (searchEmpty) searchEmpty.hidden = any || q === '';
    }

    if (loadMoreBtn) {
        loadMoreBtn.addEventListener('click', function () {
            var shown = list.querySelectorAll('.halchal-rss-card').length;
            loadMoreBtn.textContent = 'लोड हुँदैछ…';
            loadItems(shown, 8, function () {
                loadMoreBtn.textContent = 'थप लोड (८)';
            });
        });
    }

    if (showLessBtn) {
        showLessBtn.addEventListener('click', function () {
            var items = list.querySelectorAll('.halchal-rss-card');
            for (var i = initialShown; i < items.length; i++) {
                items[i].parentNode.removeChild(items[i]);
            }
            filterSearch();
            updateCount();
        });
    }

    if (showAllBtn) {
        showAllBtn.addEventListener('click', function () {
            var shown = list.querySelectorAll('.halchal-rss-card').length;
            if (shown >= total) return;
            showAllBtn.textContent = 'लोड हुँदैछ…';
            loadItems(shown, total - shown, function () {
                showAllBtn.textContent = 'सबै देखाउनुहोस्';
            });
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', filterSearch);
    }

    document.querySelectorAll('.halchal-rss-subscribe__copy').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var url = btn.getAttribute('data-copy-url') || '';
            if (!url) return;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(function () {
                    btn.classList.add('is-copied');
                    btn.textContent = 'कपि भयो';
                    setTimeout(function () {
                        btn.classList.remove('is-copied');
                        btn.textContent = 'लिंक कपि';
                    }, 2000);
                });
            }
        });
    });

    updateCount();
})();
