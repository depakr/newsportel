(function () {
    function placeholderSrc(img) {
        if (img.getAttribute('data-placeholder')) {
            return img.getAttribute('data-placeholder');
        }
        if (window.halchalNewsThumbPlaceholder) {
            return window.halchalNewsThumbPlaceholder;
        }
        return '';
    }

    function applyPlaceholder(img) {
        var next = placeholderSrc(img);
        if (!next || img.getAttribute('data-fallback-applied') === '1') {
            img.classList.add('is-broken');
            return;
        }
        img.setAttribute('data-fallback-applied', '1');
        img.classList.add('is-placeholder');
        img.src = next;
    }

    function bind(img) {
        if (!img || img.getAttribute('data-halchal-thumb-bound') === '1') {
            return;
        }
        img.setAttribute('data-halchal-thumb-bound', '1');
        img.addEventListener('error', function onErr() {
            img.removeEventListener('error', onErr);
            applyPlaceholder(img);
        });
        if (img.complete && img.naturalWidth === 0 && img.src) {
            applyPlaceholder(img);
        }
    }

    function scan(root) {
        var scope = root || document;
        scope.querySelectorAll('.halchal-news-thumb, .news-list-thumb-img, .news-detail-image img').forEach(bind);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { scan(); });
    } else {
        scan();
    }

    if (typeof MutationObserver !== 'undefined') {
        var obs = new MutationObserver(function (mutations) {
            mutations.forEach(function (m) {
                m.addedNodes.forEach(function (node) {
                    if (node.nodeType !== 1) return;
                    if (node.matches && node.matches('.halchal-news-thumb, .news-list-thumb-img, .news-detail-image img')) {
                        bind(node);
                    }
                    scan(node);
                });
            });
        });
        obs.observe(document.documentElement, { childList: true, subtree: true });
    }
})();
