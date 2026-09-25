
<div class="profile__profile-fav"
     data-type="{{$user->getMorphClass()}}" data-id="{{$user->id}}">
    <a href="#" class="report-user-btn" data-username="{{$user->username}}">
        <i class="icon-alert d-block"></i>
        <span>ریپورت</span>
    </a>
</div>

<script>
$(document).on('click', '.report-user-btn', async function (e) {
    e.preventDefault();
    var username = $(this).data('username');
    var reportText = await showDashPrompt({
        title: 'دلیل گزارش را بنویسید',
        placeholder: 'توضیح تخلف...',
        confirmText: 'ثبت گزارش',
        danger: true
    });
    if (reportText === null) return;
    if (!reportText) { showDashToast('error', 'لطفاً دلیل گزارش را بنویسید'); return; }
    $.ajax({
        url: '/u/' + username + '/action',
        type: 'POST',
        data: { _token: $('meta[name="csrf-token"]').attr('content') || token, action: 'add-report', reportText: reportText },
        success: function (res) {
            showDashToast(res.ok ? 'success' : 'error', res.msg ?? (res.ok ? 'گزارش با موفقیت ثبت شد' : 'خطا'));
        },
        error: function (xhr) { showDashToast('error', 'مشکلی رخ داد'); }
    });
});
</script>
