$(document).ready(function(){
	$(".menu-toggle > a").on("click", function (e) {
		e.preventDefault();
		var $li = $(this).closest(".menu-toggle");
		$li.toggleClass("toggled");
		$li.children(".sub-menu").toggleClass("show");
	});
	$(document).on("click", ".sidebar-toggle", function (e) {
		e.preventDefault();
		$(".left-sidebar").toggleClass("minified");
		$(".content-wrapper").toggleClass("expanded");
		var collapsed = $(".left-sidebar").hasClass("minified");
		$(".halchal-sidebar-collapse .fa")
			.toggleClass("fa-angle-double-left", !collapsed)
			.toggleClass("fa-angle-double-right", collapsed);
	});
	$('#check-all').click(function(e){
		var table= $(e.target).closest('table');
		$('tbody tr th input:checkbox',table).prop('checked',this.checked);
	});

	/* Global admin “Processing…” overlay — shows that a click/save is working */
	(function () {
		var $el = $('#halchal-admin-process');
		if (!$el.length) return;
		var $text = $el.find('.halchal-admin-process-text');
		var ajaxDepth = 0;
		var hideTimer = null;

		function show(msg) {
			if (hideTimer) { clearTimeout(hideTimer); hideTimer = null; }
			$text.text(msg || 'Processing…');
			$el.addClass('is-on').attr('aria-hidden', 'false');
		}
		function hide() {
			if (ajaxDepth > 0) return;
			$el.removeClass('is-on').attr('aria-hidden', 'true');
		}
		function hideSoon() {
			if (hideTimer) clearTimeout(hideTimer);
			hideTimer = setTimeout(hide, 120);
		}

		window.halchalAdminProcess = { show: show, hide: hide };

		function skipLink(a) {
			if (!a || a.tagName !== 'A') return true;
			var href = (a.getAttribute('href') || '').trim();
			if (!href || href === '#' || href.indexOf('javascript:') === 0) return true;
			if (a.getAttribute('target') === '_blank') return true;
			if (a.hasAttribute('download')) return true;
			if (a.closest && a.closest('.dropdown, [data-toggle="dropdown"], [data-toggle="tab"], [data-toggle="collapse"], .fancybox, .iframe-btn, .sidebar-toggle, .halchal-sidebar-collapse')) return true;
			var li = a.parentElement;
			if (li && li.classList && li.classList.contains('menu-toggle') && li.querySelector('a') === a) return true;
			if (href.charAt(0) === '#' && href.indexOf('?') === -1) return true;
			return false;
		}

		function messageFor(a) {
			var label = ((a.textContent || '') + '').replace(/\s+/g, ' ').trim().toLowerCase();
			var href = (a.getAttribute('href') || '').toLowerCase();
			if (label.indexOf('delete') !== -1 || a.classList.contains('btn-danger') || href.indexOf('delete') !== -1) return 'Deleting…';
			if (label.indexOf('edit') !== -1 || href.indexOf('edit') !== -1 || href.indexOf('add-news') !== -1) return 'Opening editor…';
			if (label.indexOf('add') !== -1 || label.indexOf('new') !== -1) return 'Opening…';
			if (href.indexOf('actpages') !== -1) return 'Processing…';
			return 'Loading…';
		}

		document.addEventListener('click', function (e) {
			if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button === 1) return;
			var a = e.target && e.target.closest ? e.target.closest('a') : null;
			if (!a || skipLink(a)) return;

			var onClick = a.getAttribute('onclick') || '';
			if (onClick.indexOf('confirm') !== -1) {
				e.preventDefault();
				e.stopImmediatePropagation();
				var msg = 'Are you sure?';
				var m = onClick.match(/confirm\s*\(\s*(['\"])([\s\S]*?)\1\s*\)/);
				if (m && m[2]) msg = m[2].replace(/\\'/g, "'").replace(/\\"/g, '"');
				if (!window.confirm(msg)) return;
				show(messageFor(a));
				window.location.href = a.href;
				return;
			}

			show(messageFor(a));
		}, true);

		$(document).on('submit', 'form', function () {
			var $f = $(this);
			if ($f.attr('data-no-process') === '1') return;
			var msg = 'Saving…';
			var action = ($f.attr('action') || '') + ' ' + ($f.find('[name=action]').val() || '');
			if (/delete/i.test(action)) msg = 'Deleting…';
			show(msg);
		});

		$(document).ajaxStart(function () {
			ajaxDepth++;
			show('Processing…');
		});
		$(document).ajaxStop(function () {
			ajaxDepth = Math.max(0, ajaxDepth - 1);
			hideSoon();
		});
		$(document).ajaxError(function () {
			ajaxDepth = Math.max(0, ajaxDepth - 1);
			hideSoon();
		});

		$(window).on('pageshow', function () { ajaxDepth = 0; hide(); });
	})();
});
