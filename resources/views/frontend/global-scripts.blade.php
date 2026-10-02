{{-- Global Script's (Works in Frontend & Dashboard) --}}
<script>
if (typeof showDashToast === 'undefined') {
    function showDashToast(type, msg) {
        const colors = { success:'#22c55e', error:'#ef4444', info:'#3b82f6' };
        const icons  = { success:'✓', error:'✕', info:'ℹ' };
        const $t = $(`<div class="dash-toast dash-toast--${type}">
            <span class="dash-toast__icon" style="background:${colors[type] || colors.info}">${icons[type] || icons.info}</span>
            <span class="dash-toast__msg"></span>
        </div>`).appendTo('body');
        $t.find('.dash-toast__msg').text(msg);
        setTimeout(() => $t.addClass('show'), 10);
        setTimeout(() => { $t.removeClass('show'); setTimeout(() => $t.remove(), 300); }, 3000);
    }
}
if (typeof showDashPrompt === 'undefined') {
    function showDashPrompt(opts) {
        return new Promise(function(resolve) {
            const o = Object.assign({ title:'', placeholder:'', confirmText:'ثبت', cancelText:'انصراف', danger:false }, opts);
            const $overlay = $(`<div class="dash-modal-overlay">
              <div class="dash-modal" role="dialog" aria-modal="true">
                <h4 class="dash-modal__title"></h4>
                <textarea class="dash-modal__input" rows="3" dir="rtl"></textarea>
                <div class="dash-modal__actions">
                  <button type="button" class="dash-modal__btn dash-modal__btn--ghost"></button>
                  <button type="button" class="dash-modal__btn ${o.danger ? 'dash-modal__btn--danger' : 'dash-modal__btn--primary'}"></button>
                </div>
              </div></div>`).appendTo('body');
            $overlay.find('.dash-modal__title').text(o.title);
            $overlay.find('.dash-modal__input').attr('placeholder', o.placeholder);
            const $cancel  = $overlay.find('.dash-modal__btn--ghost').text(o.cancelText);
            const $confirm = $overlay.find('.dash-modal__btn').not($cancel).text(o.confirmText);
            function close(v) { $overlay.removeClass('show'); $(document).off('keydown.dashModal'); setTimeout(() => $overlay.remove(), 200); resolve(v); }
            $confirm.on('click', () => close($overlay.find('.dash-modal__input').val().trim()));
            $cancel.on('click', () => close(null));
            $overlay.on('click', e => { if (e.target === $overlay[0]) close(null); });
            $(document).on('keydown.dashModal', e => { if (e.key === 'Escape') close(null); });
            setTimeout(() => { $overlay.addClass('show'); $overlay.find('.dash-modal__input').focus(); }, 10);
        });
    }
}
if (typeof showDashConfirm === 'undefined') {
    function showDashConfirm(opts) {
        return new Promise(function(resolve) {
            const o = Object.assign({ title:'', confirmText:'تایید', cancelText:'انصراف', danger:true }, opts);
            const $overlay = $(`<div class="dash-modal-overlay">
              <div class="dash-modal" role="dialog" aria-modal="true">
                <h4 class="dash-modal__title"></h4>
                <div class="dash-modal__actions">
                  <button type="button" class="dash-modal__btn dash-modal__btn--ghost"></button>
                  <button type="button" class="dash-modal__btn ${o.danger ? 'dash-modal__btn--danger' : 'dash-modal__btn--primary'}"></button>
                </div>
              </div></div>`).appendTo('body');
            $overlay.find('.dash-modal__title').text(o.title);
            const $cancel  = $overlay.find('.dash-modal__btn--ghost').text(o.cancelText);
            const $confirm = $overlay.find('.dash-modal__btn').not($cancel).text(o.confirmText);
            function close(v) { $overlay.removeClass('show'); setTimeout(() => $overlay.remove(), 200); resolve(v); }
            $confirm.on('click', () => close(true));
            $cancel.on('click', () => close(null));
            $overlay.on('click', e => { if (e.target === $overlay[0]) close(null); });
            setTimeout(() => $overlay.addClass('show'), 10);
        });
    }
}

    // Toast & Session Messages
        @if($errors->any())
        showDashToast('error', `{{$errors->first()}}`);
        @endif
        @if(session()->has('success'))
        showDashToast('success', `{{session()->get('success')}}`);
        @endif
        @if(session()->has('error'))
        showDashToast('error', `{{session()->get('error')}}`);
        @endif
        @if(session()->has('status'))
        showDashToast('info', `{{session()->get('status')}}`);
        @endif
        @if(session()->has('message'))
        showDashToast('success', `{{session()->get('message')}}`);
        @endif

        // Toast compatibility bridge for older scripts
        if (typeof window.showToast === 'undefined') {
            window.showToast = function(msg, type = 'success') {
                showDashToast(type, msg);
            };
        }
        if (typeof window.Toast === 'undefined') {
            window.Toast = {
                fire: function(opts) {
                    let type = (opts && (opts.icon || opts.type)) || 'success';
                    let title = (opts && (opts.title || opts.text)) || '';
                    showDashToast(type, title);
                    return Promise.resolve();
                }
            };
        }

        function showError(status){
            switch(status) {
                case 401:
                    showDashToast('error', 'لطفا ابتدا وارد حساب کاربری خود شوید');
                    break;
                default:
                    showDashToast('error', 'مشکلی رخ داد');
            }
        }


        var urlParams = new URLSearchParams(window.location.search);


    //Likeables Script
        $(document).on('click','.rateEvent',function(){
            let element = $(this);
            let data = element.data();
            $.ajax({
                url: `{{route('api.rate')}}`,
                type: "POST",
                data: data,
                success: function(response){
                    showDashToast(response.ok?'success':'error', response.msg);
                    if(response.ok){
                        element.parent().find('.rateEvent').removeClass('active');
                        element.addClass('active');
                    }
                },
                error: function (xhr){
                    showError(xhr.status);
                },
                beforeSend: function (){
                    showLoader();
                },
                complete: function (){
                    closeLoader();
                }
            });
        });
        $(document).on('click','.voteEvent',function(){
            let element = $(this);
            let data = element.data();
            $.ajax({
                url: `{{route('api.vote')}}`,
                type: "POST",
                data: data,
                success: function(response){
                    showDashToast(response.ok?'success':'error', response.msg);
                    if(response.ok && $(data.disable).length){
                        $(data.disable).addClass('disabled');
                    }
                },
                error: function (xhr){
                    showError(xhr.status);
                },
                beforeSend: function (){
                    showLoader();
                },
                complete: function (){
                    closeLoader();
                }
            });
        });
        $(document).on('click','.saveEvent',function(){
            let element = $(this);
            let data = element.data();
            $.ajax({
                url: `{{route('api.save')}}`,
                type: "POST",
                data: data,
                success: function(response){
                    showDashToast(response.ok?'success':'error', response.msg);
                    if(response.ok){
                        $(element).toggleClass('active');
                    }
                },
                error: function (xhr){
                    showError(xhr.status);
                },
                beforeSend: function (){
                    showLoader();
                },
                complete: function (){
                    closeLoader();
                }
            });
        });

        $(document).on('click','.report_comment',async function (){
            let element = $(this);
            let data = element.data();
            let reportText = await showDashPrompt({
                title: 'دلیل گزارش را بنویسید',
                placeholder: 'توضیح تخلف...',
                confirmText: 'ثبت گزارش',
                danger: true
            });
            if (reportText === null) return;
            if (!reportText) { showDashToast('error', 'لطفاً دلیل گزارش را بنویسید'); return; }
            data.message = reportText;
            $.ajax({
                url: `{{route('web.report.comment')}}`,
                type: "POST",
                data: data,
                success: function(response){
                    showDashToast(response.ok?'success':'error', response.msg);
                    if(response.ok){
                        $(element).hide();
                    }

                },
                error: function (xhr){
                    showError(xhr.status);
                },
                beforeSend: function (){
                    showLoader();
                },
                complete: function (){
                    closeLoader();
                }
            });
        });


        $(document).on('click','.toggleLikeEvent',function (){
            let element = $(this);
            /* Pages inside [data-vote-local] bind their own vote handler; running
               this one too would fire a second request and toggle the vote back. */
            if (element.closest('[data-vote-local]').length) return;
            let data = element.data();
            $.ajax({
                url: `{{route('api.toggleLike')}}`,
                type: "POST",
                data: data,
                success: function(response){
                    showDashToast(response.ok?'success':'error', response.msg);
                    if(response.ok){
                        $(element).toggleClass('active');
                    }
                    if(element.find('.counter').length > 0) {
                        element.find('.counter').text(response.count);
                    }
                    const oppositeEvent = element.parent().find('.toggleDislikeEvent.active');
                    if (oppositeEvent.length > 0){
                        if (oppositeEvent.find('.counter').length > 0){
                            oppositeEvent.find('.counter').text(parseInt(oppositeEvent.find('.counter').text()) - 1);
                        }
                        oppositeEvent.removeClass('active');
                    }
                },
                error: function (xhr){
                    showError(xhr.status);
                },
                beforeSend: function (){
                    showLoader();
                },
                complete: function (){
                    closeLoader();
                }
            });
        });


        $(document).on('click','.toggleDislikeEvent',function (){
            let element = $(this);
            /* See the like handler above — [data-vote-local] pages handle their own. */
            if (element.closest('[data-vote-local]').length) return;
            let data = element.data();
            $.ajax({
                url: `{{route('api.toggleDislike')}}`,
                type: "POST",
                data: data,
                success: function(response){
                    showDashToast(response.ok?'success':'error', response.msg);
                    if(response.ok){
                        $(element).toggleClass('active');
                    }
                    if(element.find('.counter').length > 0) {
                        element.find('.counter').text(response.count);
                    }

                    const oppositeEvent = element.parent().find('.toggleLikeEvent.active');
                    if (oppositeEvent.length > 0){
                        if (oppositeEvent.find('.counter').length > 0){
                            oppositeEvent.find('.counter').text(parseInt(oppositeEvent.find('.counter').text()) - 1);
                        }
                        oppositeEvent.removeClass('active');
                    }
                },
                error: function (xhr){
                    showError(xhr.status);
                },
                beforeSend: function (){
                    showLoader();
                },
                complete: function (){
                    closeLoader();
                }
            });
        });
        $(document).on('click','.toggleFollowEvent',function(e){
            if ($(this).hasClass('follow-btn')) return;
            let element = $(this);
            let data = element.data();
            const isAlreadyLiked = element.hasClass('is-liked') || element.hasClass('active');
            if (data.type !="User" && !isAlreadyLiked) {
                showDashConfirm({
                    title: 'آیا از این درخواست مطمئن هستید؟',
                    confirmText: 'تایید',
                    cancelText: 'لغو',
                    danger: false,
                }).then((confirmed) => {
                    if (confirmed) {
                        actiontoggleFollow(element);
                    }
                });
            } else {
                actiontoggleFollow(element);
            }




        });

       function  actiontoggleFollow(element){
            $('.favorite-matches-body').addClass('loading');
            let data = element.data();
            $.ajax({
                url: `{{route('api.toggleFollow')}}`,
                type: "POST",
                data: data,
                success: function(response){
                    showDashToast(response.ok ? 'success' : 'error', response.msg);
                    if(response.ok){
                        const isFollowed = response.status === "followed";
                        const targetType = String(data.type);
                        const targetId = String(data.id);
                        const relatedButtons = $('.toggleFollowEvent').filter(function () {
                            return String($(this).data('type')) === targetType
                                && String($(this).data('id')) === targetId;
                        });

                        relatedButtons
                            .toggleClass('is-liked', isFollowed)
                            .toggleClass('active', isFollowed)
                            .attr('aria-pressed', isFollowed ? 'true' : 'false');

                        relatedButtons.find('i')
                            .toggleClass('icon-heart', isFollowed)
                            .toggleClass('icon-heart1', !isFollowed);

                        relatedButtons.find('.tournament-awards-figma__action-icon')
                            .toggleClass('is-active', isFollowed)
                            .attr('fill', isFollowed ? 'currentColor' : 'none');

                        relatedButtons.filter('.tournament-awards-figma__action, .tournament-follow-btn')
                            .find('span')
                            .text(isFollowed ? 'دنبال شده' : 'دنبال کردن');
                    }
                },
                error: function (xhr){
                    showError(xhr.status);
                },
                beforeSend: function (){
                    showLoader();
                },
                complete: function (){
                    closeLoader();
                    $('.favorite-matches-body').removeClass('loading');
                    if(data.type =="User"){
                        $("#follow_text").text("دنبال شده");
                    }
                }
            });
        }



        $(document).on('click','.unfollowEvent',function(){
            let element = $(this);
            let data = element.data();
            showDashConfirm({
                title: 'آیا از حذف این مورد مطمئن هستید؟',
                confirmText: 'تایید',
                cancelText: 'لغو',
                danger: true,
            }).then((confirmed) => {
                if (confirmed) {
                    $('.favorite-matches-body').addClass('loading');
                    $.ajax({
                        url: `{{route('api.unfollow')}}`,
                        type: "POST",
                        data: data,
                        success: function(response){
                            showDashToast(response.ok?'success':'error', response.msg);
                        },
                        error: function (xhr){
                            showError(xhr.status);
                        },
                        beforeSend: function (){
                            showLoader();
                        },
                        complete: function (){
                            closeLoader();
                            location.reload();
                        }
                    });
                }
            });


        });

        //Request Loader Screen
        function showLoader(){
            $('.request-loader').fadeIn(300);
        }
        function closeLoader(){
            $('.request-loader').fadeOut(300);
        }
        function reloadWithQueryStringVars(params) {
          // گرفتن URL فعلی
          let url = new URL(window.location.href);

          // افزودن پارامترها به query string
          Object.keys(params).forEach(key => {
              url.searchParams.set(key, params[key]);
          });

          // ریلود صفحه با پارامترهای جدید
          window.location.href = url.toString();
      }

         function scrollToComment(commentId, maxAttempts) {
        var $comment = $(commentId);
        if ($comment.length > 0) {
            return false

            // اگر کامنت وجود دارد، به آن منتقل شوید
            $("html, body").animate({
                scrollTop: $comment.offset().top
            }, 1000);
            return false
        }
        else if (maxAttempts > 0 && !reachedEndOfPage()) {
            // اگر کامنت وجود ندارد و تعداد تلاش‌ها باقی مانده است و به آخر صفحه نرسیده‌ایم، صفحه را اسکرول کنید و تابع را دوباره فراخوانی کنید
            $("html, body").animate({
                scrollTop: $(document).height()
            }, 1000, function() {
                scrollToComment(commentId, maxAttempts - 1);
            });
        } else {
            // اگر کامنت هنوز وجود نداشته باشد و تعداد تلاش‌ها به پایان رسیده باشد یا به آخر صفحه رسیده باشیم، می‌توانید عملی دلخواه دیگر انجام دهید یا پیغام خطا نمایش دهید.
            if (reachedEndOfPage()) {
                console.log("به آخر صفحه رسیده‌ایم.");
            } else {
                console.log("کامنت مورد نظر یافت نشد.");
            }
        }
    }


</script>
