$(document).ready(() => {

    $('.header-search button').on('click', function (e) {
        $(this).addClass('serach-cat-tournament');
        $('.header-search input').css({"visibility": "visible", "opacity": "1"});
        // $('.cat-tournament__header-bottom-left ul').css({"filter": "blur(4px)", "transform": "scale(.7)"});
        // $('.cat-tournament__header-bottom-left ul li').css("pointer-events", "none");
        e.stopPropagation();
    });
    $('.header-search input').on('click', function (e) {
        e.stopPropagation();
    });
    $('body').on('click', function (e) {
        $('.header-search input').css({"visibility": "hidden", "opacity": "0"});

        $('.header-search button').removeClass('serach-cat-tournament');
    });
    $(document).on('click', function (e) {
        if ($('.header-panel__menu-login-panel').hasClass("open")) {
            if (!$(e.target).closest('.header-panel__menu-login-panel').length &&
                !$(e.target).closest('.header-panel__name-login-panel').length &&
                !$(e.target).closest('.header-panel__pic-login-panel').length) {
                $('.header-panel__menu-login-panel').removeClass("open").slideUp();
            }
        }
    });
    $("div.right-sidebar__nav-list-item-link-unread>span").each(function () {
        if (!$(this).html()) {
            $(this).hide()
        }
    });
    tinymce.init({
        selector: 'textarea#create-match-tinymce',
        content_css: '/assets/css/panel-tinymce-styles.css',
        plugins: ' preview   importcss  searchreplace autolink autosave save directionality visualblocks visualchars fullscreen image link media   codesample table charmap  pagebreak nonbreaking anchor insertdatetime advlist lists  wordcount     help    charmap  quickbars   ',
        mobile: {
            plugins: ' preview  importcss searchreplace autolink autosave save directionality visualblocks visualchars fullscreen image link media   codesample table charmap  pagebreak nonbreaking anchor  insertdatetime advlist lists  wordcount   help   charmap quickbars   '
        },
        tinycomments_author: 'author',
        tinycomments_author_name: 'Name of the commenter',
        tinycomments_mode: 'embedded',
        menu: {
            tc: {
                title: 'Comments',
                items: 'addcomment showcomments deleteallconversations'
            }
        },
        menubar: false,
        statusbar: false,
        toolbar: 'undo redo | bold italic underline strikethrough | fontselect fontsizeselect formatselect | alignleft aligncenter alignright alignjustify | outdent indent |  numlist bullist checklist | forecolor backcolor   formatpainter removeformat | pagebreak | charmap  | fullscreen  preview save  | insertfile image media   link anchor codesample | a11ycheck ltr rtl | showcomments addcomment',
        image_advtab: true,
        height: 320,
        image_caption: true,
        toolbar_mode: 'sliding',
        license_key: 'fu1jco532xtsrslo9agchlhjw5fci029exhjsew73o91bk9k'

    });
    tinymce.init({
        selector: 'textarea#create-rules-tinymce',
        content_css: '/assets/css/panel-tinymce-styles.css',
        plugins: ' preview   importcss searchreplace autolink autosave save directionality visualblocks visualchars fullscreen image link media   codesample table charmap pagebreak nonbreaking anchor insertdatetime advlist lists wordcount    help   charmap quickbars  ',
        mobile: {
            plugins: ' preview   importcss searchreplace autolink autosave save directionality visualblocks visualchars fullscreen image link media   codesample table charmap  pagebreak nonbreaking anchor  insertdatetime advlist lists wordcount    help  charmap quickbars  '
        },
        tinycomments_author: 'author',
        tinycomments_author_name: 'Name of the commenter',
        tinycomments_mode: 'embedded',
        menu: {
            tc: {
                title: 'Comments',
                items: 'addcomment showcomments deleteallconversations'
            }
        },
        menubar: false,
        statusbar: false,
        toolbar: 'undo redo | bold italic underline strikethrough | fontselect fontsizeselect formatselect | alignleft aligncenter alignright alignjustify | outdent indent |  numlist bullist checklist | forecolor backcolor   formatpainter removeformat | pagebreak | charmap  | fullscreen  preview save  | insertfile image media   link anchor codesample | a11ycheck ltr rtl | showcomments addcomment',
        image_advtab: true,
        height: 320,
        image_caption: true,
        toolbar_mode: 'sliding',
        license_key: 'fu1jco532xtsrslo9agchlhjw5fci029exhjsew73o91bk9k'

    });
    if($("textarea#create-match__textarea").length >0){

        //create match tinymce in panel
        tinymce.init({
            selector: 'textarea#create-match__textarea',
            license_key: 'fu1jco532xtsrslo9agchlhjw5fci029exhjsew73o91bk9k',
            menubar: false,
            content_css: '/assets/css/panel-tinymce-styles.css',
            directionality: 'rtl',
            plugins: [
                'advlist autolink link image lists charmap print preview hr anchor pagebreak',
                'searchreplace wordcount visualblocks code fullscreen insertdatetime media nonbreaking',
                'table emoticons template paste help'
            ],
            toolbar: 'undo redo | styleselect | bold italic | alignleft aligncenter alignright alignjustify | ' +
                'bullist numlist outdent indent | link image | print preview media fullscreen | ' +
                'forecolor backcolor emoticons | help',
        });

    }

    //show rank left
    let rateLeftElement = $('span.rate-left');
    if (rateLeftElement) {
        rateLeftElement.removeClass('icon-rank-back2')
        rateLeftElement.addClass('icon-rank-back')
    }

    //accordion in messages section
    let messageItem = $('.content-list__item')
    messageItem.on('click', function () {
        $(this).addClass('active').siblings().removeClass('active')
    });

    //use selectize in city and province input in account section
    $("#input-province:not(.acs-select__native)").selectize({
        sortField: "text",
    });
    $("#input-city:not(.acs-select__native)").selectize({
        sortField: "text",
    });
    $("#input-bank-name").selectize({
        sortField: "text",
    });

    $('.image-profile-section__left').click(() => {
        $("#filechooser").click();
    });

    $("#filechooser").change((e) => {
        let filePath = e.target.value
        const [file] = e.target.files
        let reg = /\.png|.jpg|.jpeg/.test(filePath)
        if (reg) {
            $("#prev-img").attr("src", URL.createObjectURL(file))
            //    todo: upload file
        } else {
            //     todo: log alert
        }
    })

    $(".form-container>.increment").on('click', function () {
        $(".increment").addClass("scale");
        setTimeout(() => {
            $(".increment,.decrement").removeClass("scale");
        }, 200);

        let prevValue = $(".input-wallet").val();
        if (prevValue == "") {
            $(".input-wallet").val(1000);
        } else {
            $(".input-wallet").val(parseInt(prevValue) + 1000);
        }
        $(".submit__text").find('span em').text($(".input-wallet").val());
    });

    $(".form-container>.decrement").click(() => {
        $(".decrement").addClass("scale");
        setTimeout(() => {
            $(".increment,.decrement").removeClass("scale");
        }, 200);

        let prevValue = $(".input-wallet").val()

        if (prevValue == "" || prevValue <= 0) {
            $(".input-wallet").val(0)
        } else {
            $(".input-wallet").val(parseInt(prevValue) - 1000)
        }
        $(".submit__text").find('span em').text($(".input-wallet").val());
    })

    $(".values__item").on('click', function () {
        const span = $(this).find('span')
        let val = span.text()
        $('.input-wallet').val((val));

        let offCodeValue = 0 ;
        if($("#offCodeValue").length > 0){
            offCodeValue =  $("#offCodeValue").val();
        }
        let inputPrice =  val.replace(",", "");
        let total_price = inputPrice - parseInt( offCodeValue);

        $(".submit__text").find('span em').text(total_price);
        $(this).addClass('active').siblings().removeClass('active')
    })

    $("input.input-wallet").on('keyup', function (e) {
        console.log(e.target);
        let offCodeValue = 0 ;
        if($("#offCodeValue").length > 0){
            offCodeValue =  $("#offCodeValue").val();
        }
        let inputPrice =  $(this).val().replace(",", "");
        let total_price = inputPrice - parseInt( offCodeValue);

        $('.submit__text').find('em').text(total_price)
    })

    $('.btn-show-reply-form').on('click', function () {
        $('.reply-form').toggle("fast");
    })

    // $('.attach-card__btn').click(function (e) {
    //     e.preventDefault();
    //     let input = $(this).siblings('input');
    //     input.click();
    // })

    $(document).on('click', '.attach-card__btn', function () {
        let input = $(this).siblings('input');
        input.click();
    })

    $(document).on('change', '.input-file-attach', function () {
        let span = $(this).siblings('span');
        span.text(this.value);
    })

    // $('.input-file-attach').change(function () {
    //     let span = $(this).siblings('span');
    //     span.text(this.value);
    // })

    $('.attach-plus-btn').click(function (e) {
        e.preventDefault();
        let card = $('.attach-card:eq(0)')
        let length = $('.attach-card').length
        if (length <= 10) {
            let attachHtml = '<div class="attach-card">\n' +
                '                                <button class="attach-card__btn" type="button"><span class="icon-folder"></span> انتخاب\n' +
                '                                    فایل\n' +
                '                                </button>\n' +
                '                                <input type="file"\n' +
                '                                       class="input-file-attach" name="attachments[]">\n' +
                '                                <span class="attach-card__filename">یک فایل انتخاب کنید</span>\n' +
                '                            </div>'
            $(attachHtml).insertBefore('.attach-desc');

        } else {
            showDashToast('error', 'بیش از 10 مورد نمیتوانید اضافه کنید')
        }
    });


    //rating for ticket
    atoritRating('rating', 'span')

    function atoritRating(containerClass, elementsTag) {
        let className = '.' + containerClass;
        let ratingElm = $(className);
        let ratePost = ratingElm.data('value');
        let starElm = ratingElm.find(elementsTag);
        ratingElm.ready(function (e){
            let starLevel = 0;
            if (!ratePost) {
                starElm.each(function (index, item) {
                    $(item).click(function (e) {
                        console.log('click')
                        starLevel = $(item).data('value');
                        $(item).addClass('active');
                        $(item).prevAll().addClass('active')
                        $(item).nextAll().removeClass('active')
                        ratingElm.attr('data-value', starLevel);
                    })
                    $(item).mouseenter(function (e) {
                        starLevel = $(item).data('value');
                        $(item).addClass('hover');
                        $(item).prevAll().addClass('hover')
                        $(item).nextAll().removeClass('hover')
                    })
                    $(item).mouseleave(function (e) {
                        starLevel = $(item).data('value');
                        $(item).removeClass('hover');
                        $(item).prevAll().removeClass('hover')
                        $(item).nextAll().removeClass('hover')
                    })
                })
            } else {
                console.log('rate')
                starElm.each(function (index, item) {
                    if ($(item).data('value') <= ratePost) {
                        $(item).addClass('active');
                    }
                })
            }
        })
    }

    tinymce.init({
        selector: 'textarea#new-ticket-tinymce',
        content_css: '/assets/css/panel-tinymce-styles.css',
        plugins: ' preview   importcss searchreplace autolink autosave save directionality visualblocks visualchars fullscreen image link media   codesample table charmap pagebreak nonbreaking anchor insertdatetime advlist lists wordcount    help   charmap quickbars  ',
        mobile: {
            plugins: ' preview   importcss searchreplace autolink autosave save directionality visualblocks visualchars fullscreen image link media   codesample table charmap  pagebreak nonbreaking anchor  insertdatetime advlist lists wordcount    help  charmap quickbars  '
        },
        toolbar: 'undo redo | bold italic underline strikethrough | fontselect fontsizeselect formatselect | alignleft aligncenter alignright alignjustify | outdent indent |  numlist bullist checklist | forecolor backcolor casechange permanentpen formatpainter removeformat | pagebreak | charmap emoticons | fullscreen  preview save print | insertfile image media pageembed template link anchor codesample | a11ycheck ltr rtl | showcomments addcomment',
        image_advtab: true,
        menubar: false,
        statusbar: false,
        height: 320,
        image_caption: true,
        toolbar_mode: 'sliding',
        license_key: 'fu1jco532xtsrslo9agchlhjw5fci029exhjsew73o91bk9k'

    });


    tinymce.init({
        selector: 'textarea#edit-description',
        content_css: '/assets/css/panel-tinymce-styles.css',
        plugins: 'print preview powerpaste casechange importcss tinydrive searchreplace autolink autosave save directionality advcode visualblocks visualchars fullscreen image link media mediaembed template codesample table charmap hr pagebreak nonbreaking anchor toc insertdatetime advlist lists checklist wordcount tinymcespellchecker a11ychecker imagetools  help formatpainter permanentpen pageembed charmap tinycomments mentions quickbars linkchecker emoticons advtable export',
        mobile: {
            plugins: 'print preview powerpaste casechange importcss tinydrive searchreplace autolink autosave save directionality advcode visualblocks visualchars fullscreen image link media mediaembed template codesample table charmap hr pagebreak nonbreaking anchor toc insertdatetime advlist lists checklist wordcount tinymcespellchecker a11ychecker  help formatpainter pageembed charmap mentions quickbars linkchecker emoticons advtable'
        },
        menu: {
            tc: {
                title: 'Comments',
                items: 'addcomment showcomments deleteallconversations'
            }
        },
        menubar: false,
        statusbar: false,
        toolbar: 'undo redo | bold italic underline strikethrough | fontselect fontsizeselect formatselect | alignleft aligncenter alignright alignjustify | outdent indent |  numlist bullist checklist | forecolor backcolor casechange permanentpen formatpainter removeformat | pagebreak | charmap emoticons | fullscreen  preview save print | insertfile image media pageembed template link anchor codesample | a11ycheck ltr rtl | showcomments addcomment',
        image_advtab: true,
        height: 320,
        image_caption: true,
        toolbar_mode: 'sliding',
        license_key: 'fu1jco532xtsrslo9agchlhjw5fci029exhjsew73o91bk9k'

    });


    tinymce.init({
        selector: 'textarea#edit-rules',
        content_css: '/assets/css/panel-tinymce-styles.css',
        plugins: ' preview   importcss searchreplace autolink autosave save directionality visualblocks visualchars fullscreen image link media   codesample table charmap pagebreak nonbreaking anchor insertdatetime advlist lists wordcount    help   charmap quickbars  ',

        mobile: {
            plugins: ' preview   importcss searchreplace autolink autosave save directionality visualblocks visualchars fullscreen image link media   codesample table charmap  pagebreak nonbreaking anchor  insertdatetime advlist lists wordcount    help  charmap quickbars  '
        },
        menu: {
            tc: {
                title: 'Comments',
                items: 'addcomment showcomments deleteallconversations'
            }
        },
        menubar: false,
        statusbar: false,
        toolbar: 'undo redo | bold italic underline strikethrough | fontselect fontsizeselect formatselect | alignleft aligncenter alignright alignjustify | outdent indent |  numlist bullist checklist | forecolor backcolor casechange permanentpen formatpainter removeformat | pagebreak | charmap emoticons | fullscreen  preview save print | insertfile image media pageembed template link anchor codesample | a11ycheck ltr rtl | showcomments addcomment',
        image_advtab: true,
        height: 320,
        image_caption: true,
        toolbar_mode: 'sliding',
        license_key: 'fu1jco532xtsrslo9agchlhjw5fci029exhjsew73o91bk9k'

    });
    tinymce.init({
        selector: 'textarea.reply-ticket-tinymce',
        content_css: '/assets/css/panel-tinymce-styles.css',
        plugins: ' preview   importcss searchreplace autolink autosave save directionality visualblocks visualchars fullscreen image link media   codesample table charmap pagebreak nonbreaking anchor insertdatetime advlist lists wordcount    help   charmap quickbars  ',
        mobile: {
            plugins: ' preview   importcss searchreplace autolink autosave save directionality visualblocks visualchars fullscreen image link media   codesample table charmap  pagebreak nonbreaking anchor  insertdatetime advlist lists wordcount    help  charmap quickbars  '
        },
        menu: {
            tc: {
                title: 'Comments',
                items: 'addcomment showcomments deleteallconversations'
            }
        },
        menubar: false,
        statusbar: false,
        toolbar: 'undo redo | bold italic underline strikethrough | fontselect fontsizeselect formatselect | alignleft aligncenter alignright alignjustify | outdent indent |  numlist bullist checklist | forecolor backcolor casechange permanentpen formatpainter removeformat | pagebreak | charmap emoticons | fullscreen  preview save print | insertfile image media pageembed template link anchor codesample | a11ycheck ltr rtl | showcomments addcomment',
        image_advtab: true,
        height: 320,
        image_caption: true,
        toolbar_mode: 'sliding',
        license_key: 'fu1jco532xtsrslo9agchlhjw5fci029exhjsew73o91bk9k'

    });



    $('.card-plan').click(function () {
        $(this).addClass('active').siblings().removeClass('active');
    })
    $('.profile-bottom__edit').click(function () {
        let pTag = $('.profile-bottom__bio').find('p');
        let statusEditable = pTag.contentEditable;
        console.log(statusEditable);
    })
})
//swiper : suggestion game in dashboard
$(function () {
    let swiperSuggestion = new Swiper('.swiper-suggestion-game', {
        loop: false,
        spaceBetween: 30,
        slidesPerView: 1,
        // If we need pagination
        paginationClickable: true,
        pagination: {
            el: '.swiper-pagination-suggestion-game',
            clickable: true,
        },
        breakpoints: {
            1400: {
                slidesPerView: 1,
                spaceBetween: 30,
            },
            1200: {
                slidesPerView: 1,
                spaceBetween: 30,
            },


        }
    });
    let swiperLastMatch = new Swiper(".swiper-last-match", {
        spaceBetween: 12,
        slidesPerView: 2,
        navigation: {
            nextEl: ".swiper-button-next",
            prevEl: ".swiper-button-prev",
        },
        breakpoints:{
            768:{
                slidesPerView: 3,

            },
            1500:{
                slidesPerView: 4,

            }
        }
    });
    let awardsSponsorSwiper = new Swiper(".awards-sponsor-swiper", {
        spaceBetween: 12,
        slidesPerView: 1,
        direction: "vertical",
        loop: true,
        centeredSlides: true,
        lazy: true,
        autoplay: {
            delay: 2000,
            disableOnInteraction: false,
        },
    });

    // Multi-Step functionality

    updateProgressBar();
    $('.next-step').click(function () {
        if (currentStep < totalSteps) {
            // Basic validation for the current step
            let valid = validateStep(currentStep);
            if (valid) {
                showStep(currentStep + 1);
            }
        }

    });

    $('.prev-step').click(function () {
        if (currentStep > 1) {
            showStep(currentStep - 1);
        }
    });

});

$('.header-panel__name-login-panel').on('click', function (e) {
    e.stopPropagation();
    if($('.header-panel__menu-login-panel').hasClass("open") == false)
        $('.header-panel__menu-login-panel').addClass("open").slideDown();
    else
        $('.header-panel__menu-login-panel').removeClass("open").slideUp();
});

$(document).on('click', '#udpWalletToggle', function (e) {
    e.stopPropagation();
    $(this).closest('.udp-wallet-wrap').toggleClass('open');
    $('#udpWalletDropdown').slideToggle(180);
});
$('input[name="otp[3]"]').on('keyup', function (e) {
    $(".form-login").submit();
});

let currentStep = 1;
const totalSteps = 4;

function validateStep(step) {
    let valid = true;
    $(`.step[data-step="${step}"] input:required, .step[data-step="${step}"] select:required, .step[data-step="${step}"] textarea:required`).each(function () {
        const fieldName = $(this).attr('name');

        if (fieldName === 'description') {
            value = tinymce.get('create-match-tinymce').getContent();
            valid = value !== '';
            console.log(valid)
            console.log(`TinyMCE description raw: ${value}, plain: ${fieldName}`);
        }
        else if (!$(this).val() || $(this).val().trim() === '') {
            console.log($(this));
            console.log($(this).val());
            valid = false;

        }
    });
    if(!valid){
        showDashToast('error', 'لطفاً تمام فیلدهای الزامی را پر کنید.');
    }
    return valid;
}
function updateProgressBar() {
    const progress = (currentStep / totalSteps) * 100;
    $('.progress').css('width', `${progress}%`);
}

// Multi-Step functionality

function showStep(step) {
    $('.step').removeClass('active');
    $(`.step[data-step="${step}"]`).addClass('active');
    currentStep = step;
    updateProgressBar();
    $('.prev-step').prop('disabled', currentStep === 1);
    $('.next-step').prop('disabled', currentStep === totalSteps);
    window.scrollTo({
        top: 0,
        behavior: 'smooth' // Smooth scrolling for better UX
    });
    if(currentStep === 4 ) {
        window.dispatchEvent(new Event('resize'));
    }
}