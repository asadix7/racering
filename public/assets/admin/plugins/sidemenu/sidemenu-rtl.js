$(function() {
	$('.main-sidebar .with-sub').on('click', function(e) {
		e.preventDefault();
		$(this).parent().toggleClass('show');
		$(this).parent().siblings().removeClass('show');
	})
	$(document).on('click touchstart', function(e) {
		e.stopPropagation();
		// closing of sidebar menu when clicking outside of it
		if (!$(e.target).closest('.main-header-menu-icon').length) {
			var sidebarTarg = $(e.target).closest('.main-sidebar').length;
			if (!sidebarTarg) {
				$('body').removeClass('main-sidebar-show');
			}
		}
	});

	$(document).on('click', '#mainSidebarToggle' ,function(event) {
		event.preventDefault();
		if (window.matchMedia('(min-width: 768px)').matches) {
			$('body').toggleClass('main-sidebar-hide');
		} else {
			$('body').toggleClass('main-sidebar-show');
		}
		changeView(['classes',bodyClasses()]);
	});
	$(".side-menu").hover(function() {
		if ($('body').hasClass('main-sidebar-hide')) {
			$('body').addClass('main-sidebar-open');
		}
	}, function() {
		if ($('body').hasClass('main-sidebar-hide')) {
			$('body').removeClass('main-sidebar-open');
		}
	});


	// ______________main-sidebar Active Class
	function addActiveClass(element) {
        if (element.attr('href').endsWith(current)) {
            element.parents('.main-sidebar .nav-item').last().addClass('active');
            if (element.parents('.main-sidebar .nav-sub').length) {
              element.closest('.main-sidebar .nav-item.active').addClass('show');
               element.parents('.main-sidebar .nav-sub-item').last().addClass('active');
            }
        }
	}
	const current = location.pathname;
	$('.main-sidebar .nav li a').each(function(){
        const $this = $(this);
        addActiveClass($this);
	});


	/*---Scroling ---*/
	//P-scroll
	new PerfectScrollbar('.side-menu', {
		suppressScrollX: true
	});

});
