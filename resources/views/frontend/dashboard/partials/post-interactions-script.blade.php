{{--
    Shared post-interaction JavaScript.
    Include in any page that renders the posts-feed partial.
    Requires: jQuery, showDashToast, showDashConfirm, showDashPrompt (from dashboard layout).
    Sets: window.initAudioPlayers (defined in audio-player-script partial).
--}}
<script>
(function () {

var token = $('meta[name=csrf-token]').attr('content');

/* ── Error helper ── */
function ajaxErrorMessage(xhr) {
    var body = xhr.responseJSON;
    if (body && (body.msg || body.message)) return body.msg || body.message;
    if (xhr.status === 419) return 'نشست شما منقضی شده است؛ صفحه را تازه کنید';
    if (xhr.status === 413) return 'حجم فایل ارسالی بیش از حد مجاز سرور است';
    if (xhr.status === 401 || xhr.status === 403) return 'برای این کار باید وارد حساب کاربری شوید';
    return 'خطا در ارتباط با سرور (کد ' + xhr.status + ')';
}

/* ── Open post: whole card is clickable, except interactive bits ── */
var CARD_INTERACTIVE = 'a, button, input, textarea, video, audio, .post-audio-player, ' +
                       '.post-more-options, .stat-item, .action-btn';

$(document).on('click', '.feed-post-card[data-url]', function (e) {
    if ($(e.target).closest(CARD_INTERACTIVE).length) return;
    if (window.getSelection().toString()) return;
    var url = $(this).data('url');
    if (e.ctrlKey || e.metaKey || e.button === 1) window.open(url, '_blank');
    else window.location.href = url;
});

/* ── Share ── */
window.sharePost = function (url, title) {
    if (navigator.share) {
        navigator.share({ title: title, url: url }).catch(function () {});
    } else {
        navigator.clipboard.writeText(url)
            .then(function () { showDashToast('success', 'لینک کپی شد'); })
            .catch(function () { showDashToast('info', url); });
    }
};

/* ── Three-dot menu ── */
$(document).on('click', '.post-menu-toggle', function (e) {
    e.stopPropagation();
    var id = $(this).data('post-id');
    var $menu = $('#postMenu' + id);
    $('.post-dropdown-menu').not($menu).hide();
    $menu.toggle();
});
$(document).on('click', function () { $('.post-dropdown-menu').hide(); });

/* ── Report post ── */
window.reportPost = async function (postId, authorUsername) {
    $('.post-dropdown-menu').hide();
    var reportText = await showDashPrompt({
        title: 'دلیل گزارش را بنویسید',
        placeholder: 'توضیح تخلف...',
        confirmText: 'ثبت گزارش',
        danger: true
    });
    if (reportText === null) return;
    if (!reportText) { showDashToast('error', 'لطفاً دلیل گزارش را بنویسید'); return; }
    $.ajax({
        url: '{{ route('web.report.comment') }}',
        type: 'POST',
        data: { _token: token, id: postId, type: 'Tweet', message: reportText },
        success: function (res) {
            showDashToast(res.ok ? 'success' : 'error', res.msg ?? (res.ok ? 'گزارش با موفقیت ثبت شد' : 'خطا'));
        },
        error: function (xhr) { showDashToast('error', ajaxErrorMessage(xhr)); }
    });
};

/* ── Delete post ── */
window.deletePost = async function (postId, ownerUsername) {
    $('.post-dropdown-menu').hide();
    if (!await showDashConfirm({ title: 'آیا می‌خواهید این پست را حذف کنید؟', confirmText: 'حذف پست' })) return;
    $.post('/u/' + ownerUsername + '/action', { _token: token, action: 'delete-tweet', id: postId }, function (res) {
        if (res.ok) {
            $('#postsFeedWrapper article[data-id="' + postId + '"]').fadeOut(300, function () { $(this).remove(); });
            showDashToast('success', 'پست حذف شد');
        } else {
            showDashToast('error', res.msg ?? 'خطا در حذف');
        }
    }).fail(function (xhr) { showDashToast('error', ajaxErrorMessage(xhr)); });
};

/* ── Save ── */
$(document).on('click', '.savePostBtn', function () {
    var $btn = $(this);
    // inside the saved-posts list, removing needs a confirmation
    if ($btn.hasClass('active') && $btn.closest('.dl-feed').length && typeof window.dlConfirm === 'function') {
        window.dlConfirm({
            text: 'آیا از حذف این پست از پست‌های ذخیره شده مطمئنید؟',
            icon: '{{ asset('assets/img/icons/dl-delete.svg') }}',
            onConfirm: function () { toggleSave($btn); }
        });
        return;
    }
    toggleSave($btn);
});

function toggleSave($btn) {
    $.ajax({
        url: '{{ route('api.save') }}',
        type: 'POST',
        data: { _token: token, type: $btn.data('type'), id: $btn.data('id') },
        success: function (res) {
            if (res.ok) {
                $btn.toggleClass('active');
                showDashToast('success', $btn.hasClass('active') ? 'ذخیره شد' : 'از ذخیره‌شده‌ها حذف شد');
            } else {
                showDashToast('error', res.msg ?? 'خطا');
            }
        }
    });
}

/* ── Like / Dislike ──
   Counts come from the server — never local arithmetic. A pending flag
   blocks overlapping requests so the count cannot inflate. */
var VOTE_URLS = {
    like:    '{{ route('api.toggleLike') }}',
    dislike: '{{ route('api.toggleDislike') }}'
};

function votePair(type, id) {
    var sel = '[data-type="' + type + '"][data-id="' + id + '"]';
    return {
        $like:    $('.toggleLikeEvent' + sel),
        $dislike: $('.toggleDislikeEvent' + sel)
    };
}

function applyVoteState($pair, res) {
    if (typeof res.likes    !== 'undefined') $pair.$like.find('.like-count').text(res.likes);
    if (typeof res.dislikes !== 'undefined') $pair.$dislike.find('.dislike-count').text(res.dislikes);
    $pair.$like.toggleClass('active', !!res.liked);
    $pair.$dislike.toggleClass('active', !!res.disliked);
}

function sendVote($el, kind) {
    var type  = $el.data('type');
    var id    = $el.data('id');
    var $pair = votePair(type, id);
    var $all  = $pair.$like.add($pair.$dislike);

    if ($all.data('voting')) return;
    $all.data('voting', true).addClass('is-voting');

    $.ajax({
        url: VOTE_URLS[kind], type: 'POST',
        data: { _token: token, type: type, id: id },
        success: function (res) {
            if (res.ok) applyVoteState($pair, res);
            else showDashToast('error', res.msg ?? 'خطا');
        },
        error: function (xhr) { showDashToast('error', ajaxErrorMessage(xhr)); },
        complete: function () { $all.data('voting', false).removeClass('is-voting'); }
    });
}

$(document).on('click', '.toggleLikeEvent',    function () { sendVote($(this), 'like'); });
$(document).on('click', '.toggleDislikeEvent', function () { sendVote($(this), 'dislike'); });

/* ── Repost ── */
$(document).on('click', '.repost-btn-trigger', function (e) {
    e.stopPropagation();
    var postId = $(this).data('post-id');
    var $btn   = $(this);

    showDashPrompt({
        title: 'بازنشر پست',
        placeholder: 'کپشن اختیاری...',
        confirmText: 'بازنشر',
        cancelText: 'انصراف'
    }).then(function (text) {
        if (text === null) return;
        $.ajax({
            url: '{{ route('api.repost') }}',
            type: 'POST',
            data: { _token: token, id: postId, text: text || '' },
            success: function (res) {
                if (res.ok) {
                    $btn.find('.repost-count').text(res.count);
                    $btn.addClass('active');
                    showDashToast('success', 'بازنشر با موفقیت انجام شد');
                } else {
                    showDashToast('error', res.msg ?? 'خطا');
                }
            },
            error: function (xhr) { showDashToast('error', ajaxErrorMessage(xhr)); }
        });
    });
});

})();
</script>
