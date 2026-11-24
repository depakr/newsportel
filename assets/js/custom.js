	var docHeight = $('.page-loader').height();
	docHeight = docHeight/2;
	var loadingPosition = docHeight - 140;
	$('.loader-wrap').css('top', loadingPosition);
	$(document).ready(function() {
		$(".page-loader").fadeOut('slow');
	});
/*Lazy Load*/
	$(function() {
		$("img.lazy").lazyload({
			effect : "fadeIn"
		});
	});
	$(document).ready(function(){
		/*===Detail Page Image===*/
		var detailContainerWidth = $(".module-detail").width();
		$('.module-detail section').children('img').map(function(){
			if($(this).width() < detailContainerWidth){
				$(this).addClass('small-image');
			}
		}).get();
		
		
		/*=====Tool Tips (Bootstrap 5)====*/
		if (typeof bootstrap !== 'undefined') {
			document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
				new bootstrap.Tooltip(el);
			});
		}
		
		/*====Scroll Top====*/
		$('.top-anchor').click(function(){
			$('html, body').animate({scrollTop:0}, 'slower');
			return false;
		});
					
		// Make "Back to top" reliable even with custom scroll (niceScroll/PWA).
		function updateToTopVisibility() {
			var st = 0;
			var $top = $(".to-top");
			try {
				st = window.pageYOffset || document.documentElement.scrollTop || document.body.scrollTop || 0;
			} catch (e) {
				st = 0;
			}
			if (st > 50) {
				$top.css("display", "flex")[0].removeAttribute("hidden");
				$top.stop(true, true).fadeIn(300);
			} else {
				$top.stop(true, true).fadeOut(300, function () {
					$top.css("display", "none").attr("hidden", "hidden");
				});
			}
		}
		$(window).on('scroll', updateToTopVisibility);
		$(document).on('scroll', updateToTopVisibility);
		// Run once on load.
		updateToTopVisibility();
		if (typeof bootstrap !== 'undefined') {
			document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
				new bootstrap.Tooltip(el);
			});
		}
	});
	