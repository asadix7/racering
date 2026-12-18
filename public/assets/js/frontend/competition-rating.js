$(function () {
    if (window.__competitionRatingChecked) return;
    window.__competitionRatingChecked = true;
    // match popups come first; this one waits until there is none left on screen
    window.__matchPopupDone = window.__matchPopupDone || $.Deferred();

    $.get(atoritGlobalConfig.routes['api.competition-rating.pending'], function (res) {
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
                <img src="${atoritGlobalAssetAttr('assets/img/icons/rating-star-empty.svg')}" width="32" height="32" alt="">
                <img class="rating-modal__star-fill" src="${atoritGlobalAssetAttr('assets/img/icons/rating-star-filled.svg')}" width="32" height="32" alt="">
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
                url: atoritGlobalConfig.routes['api.competition-rating.store'],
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
