// faq
$('.single-blog__faq-list').on('click', function () {
    $(this).addClass('active').siblings().removeClass('active')
});
if ($('.single-blog__faq-list')) {
    $('.single-blog__faq-list').first().addClass('active').slideDown();
    $('.single-blog__faq-list').first().find('.single-blog__faq-slide-items').slideDown();
}
// end-faq
// socials-footer
$('.socials ul li').hover(function () {
    $(this).find('a').addClass('active');
    $(this).siblings().find('a').removeClass('active');
});
if (screen.width <= 992) {
    $('.socials ul li').find('a').removeClass('active');
    $('.socials ul li').hover(function () {
        $(this).find('a').removeClass('active');
    });

}
// copy-to-clipboard
const Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true,
    onOpen: (toast) => {
        toast.addEventListener('mouseenter', Swal.stopTimer);
        toast.addEventListener('mouseleave', Swal.resumeTimer);
    },
});
$('.single-blog__rate-copy i').on('click', function () {
    let text = $(this).siblings('.single-blog__rate-copy-texts').find('em').text();
    Toast.fire({
        icon: 'success',
        title: 'لینک با موفقیت کپی شد',
        footer: text,

    });
});
$('.single-blog__rate-copy i').on('click', function () {
    copyToClipboard('.single-blog__rate-copy-texts em')
});

function copyToClipboard(element) {
    var $temp = $("<input>");
    $("body").append($temp);
    $temp.val($(element).text()).select();
    document.execCommand("copy");
    $temp.remove();
}

// single-blog__suggest-swiper
new Swiper('.single-blog__suggest-posts .swiper-container', {
    slidesPerView: 1,
    spaceBetween: 30,
    pagination: {
        el: '.single-blog__suggest-pagination .swiper-pagination',
        type: 'bullets',
        clickable: true,
    },
    breakpoints: {
        992: {
            slidesPerView: 3,
        }

    }

});
// share-single-blog
$('.single-blog__side-share').on('click', function (e) {
    e.preventDefault();

    $(this).toggleClass('active', 3000);
});
$('.socials--share .close').on('click', function () {
    $(this).parent('.socials--share').siblings('.single-blog__side-share').removeClass('active');
});

// end-share-single-blog
$('a').click(function (event) {

    let scrollOffset = 0;

    if ($(this).is('a[href^="#"]') && $(this).attr('href').length >= 2) {
        $('html, body').animate({
            scrollTop: $($.attr(this, 'href')).offset().top + scrollOffset
        }, 1000);
        return false;
    }
});
