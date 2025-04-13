// menu-responsive

$('body').on('click', function () {
    $('.mega-menu-site-responsive').removeClass('active');
    $(this).removeClass('overflow-none');
});

$('.mega-menu-responsive').on('click', function (e) {
    e.stopPropagation();
    $('.mega-menu-site-responsive').toggleClass('active');
    $('.mask-shadow').toggleClass('active');
    $('body').toggleClass('overflow-none');
});

$('.mega-menu-site-responsive').on('click', function (e) {
    e.preventDefault();
    e.stopPropagation();
    $(this).parent().toggleClass('active');
    $(this).siblings('ul').slideToggle(500);
});

$('.mega-menu-site-responsive__header').on('click', function (e) {
    e.stopPropagation();
});

$('#res-menu-body').on('click', function (e) {
    e.stopPropagation();
});

$('.mega-menu-site-responsive__header .close').on('click', function () {
    $('.mega-menu-site-responsive').toggleClass('active');
    $('.mask-shadow').toggleClass('active');
    $('body').toggleClass('overflow-none');
});

$('.mask-shadow').on('click', function () {
    $('.mega-menu-site-responsive').toggleClass('active');
    $(this).toggleClass('active');
});
$('.mega-menu-site-responsive__body .has-children').on('click', function (e) {
    e.preventDefault();
    $(this).toggleClass('active').find('ul').slideToggle();
});

//end-menu-responsive


//chat

$('.btn-menu').on('click', function (e) {
    e.stopPropagation();
    $('.sidebar').addClass('active');
});
$(document).on('click', '.user-all li, .user-archive li', function() {
    $('.sidebar').removeClass('active');
});