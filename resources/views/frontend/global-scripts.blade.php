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
        setTimeout(() => { $t.removeClass('show'); setTimeout(() => $t.remove(), 300); }, type === 'error' ? 8000 : 3000);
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
    // variant: 'card' renders the Figma confirm card (info icon, title, description, optional note)
    function showDashConfirmCard(o) {
        return new Promise(function(resolve) {
            const $overlay = $(`<div class="dash-modal-overlay dash-modal-overlay--card">
              <div class="dash-modal dash-modal--card ${o.className || ''}" role="dialog" aria-modal="true">
                <div class="dash-modal__header">
                  <button type="button" class="dash-modal__close" aria-label="بستن"></button>
                </div>
                <div class="dash-modal__body">
                  <span class="dash-modal__icon" aria-hidden="true"></span>
                  <div class="dash-modal__texts">
                    <h4 class="dash-modal__title"></h4>
                    <div class="dash-modal__desc"></div>
                  </div>
                  <div class="dash-modal__actions">
                    <button type="button" class="dash-modal__btn dash-modal__btn--ghost"></button>
                    <button type="button" class="dash-modal__btn ${o.danger ? 'dash-modal__btn--danger' : 'dash-modal__btn--primary'}"></button>
                  </div>
                </div>
              </div></div>`).appendTo('body');
            $overlay.find('.dash-modal__title').text(o.title);
            const $desc = $overlay.find('.dash-modal__desc');
            if (o.description) $('<p class="dash-modal__text"></p>').text(o.description).appendTo($desc);
            if (o.note) $('<p class="dash-modal__text dash-modal__text--note"></p>').text(o.note).appendTo($desc);
            if (!$desc.children().length) $desc.remove();
            const $cancel  = $overlay.find('.dash-modal__btn--ghost').text(o.cancelText);
            const $confirm = $overlay.find('.dash-modal__btn').not($cancel).text(o.confirmText);
            function close(v) { $overlay.removeClass('show'); $(document).off('keydown.dashModal'); setTimeout(() => $overlay.remove(), 200); resolve(v); }
            $confirm.on('click', () => close(true));
            $cancel.on('click', () => close(null));
            $overlay.find('.dash-modal__close').on('click', () => close(null));
            $overlay.on('click', e => { if (e.target === $overlay[0]) close(null); });
            $(document).on('keydown.dashModal', e => { if (e.key === 'Escape') close(null); });
            setTimeout(() => { $overlay.addClass('show'); $confirm.trigger('focus'); }, 10);
        });
    }
    function showDashConfirm(opts) {
        if (opts && opts.variant === 'card') {
            return showDashConfirmCard(Object.assign({ title:'', confirmText:'تایید', cancelText:'لغو', danger:true }, opts));
        }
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

                        relatedButtons.filter('.trn-card__heart').each(function () {
                            const count = $(this).find('[data-followers-count]');
                            if (count.length) {
                                const current = parseInt(count.attr('data-followers-count'), 10) || 0;
                                const next = Math.max(0, current + (isFollowed ? 1 : -1));
                                count.attr('data-followers-count', next)
                                    .text(new Intl.NumberFormat('fa-IR').format(next));
                            }
                        });

                        $('[data-competition-followers-count]').filter(function () {
                            return String($(this).data('type')) === targetType
                                && String($(this).data('id')) === targetId;
                        }).each(function () {
                            const count = $(this);
                            const current = parseInt(count.attr('data-competition-followers-count'), 10) || 0;
                            const next = Math.max(0, current + (isFollowed ? 1 : -1));
                            count.attr('data-competition-followers-count', next)
                                .text(new Intl.NumberFormat('fa-IR').format(next) + ' دنبال‌کننده');
                        });

                        relatedButtons.filter('.tournament-follow-btn').find('i')
                            .toggleClass('fas text-danger', isFollowed)
                            .toggleClass('far', !isFollowed);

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

@auth
{{-- Competition rating popup: shown on every page until the participant rates the finished competition --}}
<script>
$(function () {
    if (window.__competitionRatingChecked) return;
    window.__competitionRatingChecked = true;
    // match popups come first; this one waits until there is none left on screen
    window.__matchPopupDone = window.__matchPopupDone || $.Deferred();

    $.get(`{{ route('api.competition-rating.pending') }}`, function (res) {
        if (!res.ok || !res.competition) return;
        window.__matchPopupDone.done(() => showRating(res));
    });

    function showRating(res) {
        const c = res.competition;
        let value = 0;

        const $overlay = $(`<div class="dash-modal-overlay">
            <div class="dash-modal rating-modal" role="dialog" aria-modal="true">
                <img class="rating-modal__thumb" alt="">
                <h4 class="dash-modal__title rating-modal__title"></h4>
                <a class="rating-modal__competition" target="_blank" rel="noopener"></a>
                <p class="rating-modal__host"></p>
                <div class="rating-modal__stars"></div>
                <div class="dash-modal__actions rating-modal__actions">
                    <button type="button" class="dash-modal__btn dash-modal__btn--ghost">بعداً</button>
                    <button type="button" class="dash-modal__btn dash-modal__btn--primary" disabled>ثبت امتیاز</button>
                </div>
            </div></div>`).appendTo('body');

        $overlay.find('.rating-modal__thumb').attr('src', c.thumbnail);
        $overlay.find('.rating-modal__title').text('امتیاز شما به نحوه برگزاری و برگزار کننده این تورنمنت چیست؟');
        $overlay.find('.rating-modal__competition').attr('href', c.url).text(c.title);
        if (c.host) {
            $overlay.find('.rating-modal__host').append('برگزارکننده: ')
                .append($('<a target="_blank" rel="noopener"></a>').attr('href', c.host_url).text(c.host));
        }

        const $stars = $overlay.find('.rating-modal__stars');
        for (let i = 1; i <= 5; i++) {
            $stars.append(`<button type="button" class="rating-modal__star is-empty" data-value="${i}" aria-label="${i} از ۵">
                <img src="{{ asset('assets/img/icons/rating-star-empty.svg') }}" width="32" height="32" alt="">
                <img class="rating-modal__star-fill" src="{{ asset('assets/img/icons/rating-star-filled.svg') }}" width="32" height="32" alt="">
            </button>`);
        }
        // Ratings go in 0.5 steps: the left half of a star is x.5, the right half is x
        function valueAt($star, e) {
            const rect = $star[0].getBoundingClientRect();
            const base = parseInt($star.data('value'));
            return (e.clientX - rect.left) < rect.width / 2 ? base - 0.5 : base;
        }
        function paint(upTo) {
            $stars.find('.rating-modal__star').each(function (i) {
                const n = i + 1;
                $(this).removeClass('is-empty is-half is-full')
                       .addClass(upTo >= n ? 'is-full' : (upTo >= n - 0.5 ? 'is-half' : 'is-empty'));
            });
        }
        $stars.on('mousemove', '.rating-modal__star', function (e) { paint(valueAt($(this), e)); })
              .on('mouseleave', function () { paint(value); })
              .on('click', '.rating-modal__star', function (e) {
                  value = valueAt($(this), e);
                  paint(value);
                  $overlay.find('.dash-modal__btn--primary').prop('disabled', false);
              });

        // "بعداً" only hides it for this page view; it comes back on the next load until a rating is saved
        function close() { $overlay.removeClass('show'); setTimeout(() => $overlay.remove(), 200); }
        $overlay.find('.dash-modal__btn--ghost').on('click', close);
        $overlay.on('click', e => { if (e.target === $overlay[0]) close(); });

        $overlay.find('.dash-modal__btn--primary').on('click', function () {
            const $btn = $(this).prop('disabled', true);
            $.ajax({
                url: `{{ route('api.competition-rating.store') }}`,
                type: 'POST',
                data: { _token: $('meta[name="csrf-token"]').attr('content'), competition_id: c.id, value: value },
                success: function (r) {
                    showDashToast(r.ok ? 'success' : 'error', r.msg);
                    if (r.ok) close(); else $btn.prop('disabled', false);
                },
                error: function () {
                    showDashToast('error', 'مشکلی پیش آمد');
                    $btn.prop('disabled', false);
                }
            });
        });

        setTimeout(() => $overlay.addClass('show'), 10);
    }
});
</script>

{{-- Match popups shown on every page until handled. Only one per page load, in this priority:
     results first (confirm, organizer record, submit), then times (answer offer, organizer set, propose).
     shown again on every page load --}}
<script>
$(function () {
    if (window.__matchActionChecked) return;
    window.__matchActionChecked = true;
    window.__matchPopupDone = window.__matchPopupDone || $.Deferred();
    const done = () => window.__matchPopupDone.resolve();
    // the matches page opens its own popup when it was asked to
    if (['time', 'result'].includes(new URLSearchParams(location.search).get('open'))) return;

    const csrf = $('meta[name="csrf-token"]').attr('content');
    const esc = v => $('<div>').text(v == null ? '' : v).html();
    const toast = (ok, msg) => { if (typeof showDashToast === 'function' && msg) showDashToast(ok ? 'success' : 'error', msg); };
    

    $.get(`{{ route('dashboard.matches.pendingTimeOffer') }}`, function (res) {
        if (!res || !res.ok) return done();
        let kind = null, o = null;
        const order = [['resultOffer', 'result-offer'], ['organizerResultTask', 'organizer-result-task'], ['resultTask', 'result-task'], ['offer', 'time-offer'], ['organizerTask', 'organizer-time-task'], ['timeTask', 'time-task']];
        for (const [field, name] of order) {
            const item = res[field];
            if (!item) continue;
            // the matches page already has the result button on every row
            if (name === 'result-task' && location.pathname.indexOf('/dashboard/matches') === 0) continue;
            kind = name; o = item;
            break;
        }
        if (!o) return done();

        const opp = o.opponent || {};
        const players = o.host ? `<div class="mt-box"><div class="mt-offer"><span class="mt-offer__label">بازیکنان</span><span class="mt-offer__when"><strong>${esc(o.host)} - ${esc(o.guest)}</strong></span></div></div>` : '';
        const oppInner = `<img class="mt-avatar" src="${esc(opp.avatar)}" alt="" onerror="this.src='/assets/img/default.jpg'"><strong>${esc(opp.name)}</strong>`;
        const opponent = !opp.name ? '' : `<div class="mt-opponent">
                <span class="mt-opponent__role"><i class="mt-opponent__icon" aria-hidden="true"></i>${esc(opp.role)}</span>
                ${opp.url ? `<a class="mt-opponent__player" href="${esc(opp.url)}">${oppInner}</a>` : `<span class="mt-opponent__player">${oppInner}</span>`}
            </div>`;
        const comp = `<a href="${esc(o.competition.url)}">${esc(o.competition.title)}</a>`;
        const more = o.count > 1 ? `<p class="mt-lead">${esc(o.count - 1)} بازی دیگر هم منتظر شما است.</p>` : '';

        let title, body;
        if (kind === 'time-offer') {
            title = 'پیشنهاد زمان بازی';
            body = `<p class="mt-lead">حریف شما زمان زیر را برای شروع بازی ${comp} پیشنهاد داده است.</p>${opponent}
                <div class="mt-box">
                    <div class="mt-offer"><span class="mt-offer__label"><i class="mt-offer__icon" aria-hidden="true"></i>پیشنهاد حریف</span>
                        <span class="mt-offer__when"><strong>${esc(o.proposal.long)}</strong><span class="mt-pill mt-pill--lg">${esc(o.proposal.time)}</span></span></div>
                    <a class="mt-btn mt-btn--glass mt-btn--edit" href="${esc(o.matchesUrl)}">${o.canPropose ? 'پیشنهاد زمان دیگر' : 'درخواست تعیین زمان توسط برگزارکننده'}</a>
                </div>
                <button type="button" class="mt-btn mt-btn--success mt-btn--tick" data-respond="time" data-decision="accept">تایید زمان پیشنهادی</button>`;
        } else if (kind === 'result-offer') {
            title = 'تایید نتیجه بازی';
            body = `<p class="mt-lead">حریف شما نتیجه بازی ${comp} را ثبت کرده است. اگر درست است تایید کنید، در غیر این صورت اعتراض ثبت کنید.</p>${opponent}
                <div class="mt-box"><div class="mt-offer"><span class="mt-offer__label">نتیجه ثبت‌شده</span>
                    <span class="mt-offer__when"><strong>${esc(o.hostScore)} - ${esc(o.guestScore)}</strong></span></div></div>
                <button type="button" class="mt-btn mt-btn--success mt-btn--tick" data-respond="result" data-decision="accept">تایید نتیجه</button>
                <button type="button" class="mt-btn mt-btn--danger" data-respond="result" data-decision="reject">رد نتیجه و ثبت اعتراض</button>`;
        } else if (kind === 'organizer-time-task' || kind === 'organizer-result-task') {
            const side = p => {
                const inner = `<img class="mt-avatar" src="${esc(p.avatar)}" alt="" onerror="this.src='/assets/img/default.jpg'"><strong>${esc(p.name)}</strong>`;
                return p.url ? `<a class="mt-opponent__player" href="${esc(p.url)}">${inner}</a>` : `<span class="mt-opponent__player">${inner}</span>`;
            };
            const roles = ['میزبان', 'میهمان'];
            const playerRows = (o.players || []).map((p, i) => `<div class="mt-opponent">
                <span class="mt-opponent__role"><i class="mt-opponent__icon" aria-hidden="true"></i>${roles[i]}</span>${side(p)}</div>`).join('');
            const isResult = kind === 'organizer-result-task';
            title = isResult ? 'ثبت نتیجه بازی توسط شما' : 'تعیین زمان بازی توسط شما';
            const leads = {
                referred: `بازیکنان بازی ${comp} در تعیین زمان به توافق نرسیدند و تعیین زمان به شما ارجاع شده است.`,
                disagreed: `مهلت این مرحله رو به پایان است و بازیکنان بازی ${comp} روی زمان پیشنهادی توافق نکرده‌اند.`,
                none: `مهلت این مرحله رو به پایان است و هیچ‌یک از بازیکنان بازی ${comp} زمانی پیشنهاد نداده‌اند.`,
                unconfirmed: `مهلت این مرحله رو به پایان است و زمان بازی ${comp} هنوز نهایی نشده است.`
            };
            const lead = isResult
                ? `مهلت این مرحله تمام شده و هیچ‌یک از بازیکنان نتیجه بازی ${comp} را ثبت نکرده‌اند. نتیجه بازی را ثبت کنید.`
                : `${leads[o.reason] || leads.unconfirmed} زمان بازی را تعیین کنید.`;
            body = `<p class="mt-lead">${lead}</p>${playerRows || players}${more}
                <a class="mt-btn mt-btn--success mt-btn--tick" href="${esc(o.matchesUrl)}">${isResult ? 'ثبت نتیجه' : 'تعیین زمان'}</a>`;
        } else if (kind === 'time-task') {
            title = 'تعیین زمان بازی';
            body = `<p class="mt-lead">زمان شروع بازی ${comp} هنوز مشخص نشده است. زمان مناسب خود را پیشنهاد دهید.</p>${opponent}${more}
                <a class="mt-btn mt-btn--success mt-btn--tick" href="${esc(o.matchesUrl)}">تعیین زمان</a>`;
        } else {
            title = 'ثبت نتیجه بازی';
            body = `<p class="mt-lead">زمان بازی ${comp} گذشته و هنوز نتیجه‌ای ثبت نشده است. نتیجه را ثبت کنید.</p>${opponent}${more}
                <a class="mt-btn mt-btn--success mt-btn--tick" href="${esc(o.matchesUrl)}">ثبت نتیجه</a>`;
        }

        const $overlay = $(`<div class="support-modal-overlay mt-overlay" aria-hidden="false">
            <div class="support-modal mt-modal" role="dialog" aria-modal="true" aria-labelledby="mt-offer-title">
                <div class="support-modal__header">
                    <h2 class="support-modal__title" id="mt-offer-title">${title}</h2>
                    <button type="button" class="support-modal__close" data-offer-close aria-label="بستن"></button>
                </div>
                <div class="support-modal__body mt-modal__body">${body}</div>
            </div></div>`).appendTo('body');

        function close() {
            $overlay.removeClass('show');
            setTimeout(() => { $overlay.remove(); if (!$('.support-modal-overlay.show').length) $('body').removeClass('support-modal-open'); done(); }, 200);
        }
        $overlay.on('click', '[data-offer-close]', () => close());
        // following the link must not leave the popup waiting on the next page
                $overlay.on('mousedown', e => { if (e.target === $overlay[0]) close(); });

        $overlay.on('click', '[data-respond]', function () {
            const $btn = $(this);
            $overlay.find('[data-respond]').prop('disabled', true);
            $.post(`{{ route('dashboard.matches.respond') }}`, {
                _token: csrf, kind: $btn.data('respond'), decision: $btn.data('decision'), match_id: o.matchId, type: o.type
            }).done(function (r) {
                toast(r.ok, r.msg);
                if (!r.ok) { $overlay.find('[data-respond]').prop('disabled', false); return; }
                if (r.redirect) { location.href = r.redirect; return; }
                close();
            }).fail(function () {
                toast(false, 'مشکلی پیش آمد');
                $overlay.find('[data-respond]').prop('disabled', false);
            });
        });

        $overlay.addClass('is-visible');
        $('body').addClass('support-modal-open');
        requestAnimationFrame(() => $overlay.addClass('show'));
    }).fail(done);
});
</script>
@endauth

@auth
<script>
window.__WEBPUSH = {
    key: @json(config('services.webpush.public_key')),
    csrf: @json(csrf_token()),
    subscribeUrl: @json(route('dashboard.push.subscribe')),
    unsubscribeUrl: @json(route('dashboard.push.unsubscribe'))
};
</script>
<script src="{{ asset('assets/js/web-push.js') }}" defer></script>
@endauth
