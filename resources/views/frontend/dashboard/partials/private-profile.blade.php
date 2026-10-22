<div class="up-private-box">
    <div class="up-private-lock">
        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M6 10V8C6 4.686 7.343 2 12 2C16.657 2 18 4.686 18 8V10" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M12 14.5V16.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M17 22H7C3 22 2 21 2 17V15C2 11 3 10 7 10H17C21 10 22 11 22 15V17C22 21 21 22 17 22Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </div>
    <div class="up-private-title">این پروفایل خصوصی است</div>
    <p class="up-private-desc">
        برای مشاهده فعالیت‌ها، رویدادها و محتوای این کاربر ابتدا او را دنبال کنید
        یا منتظر تأیید دسترسی باشید.
    </p>
    @auth
        <button class="up-btn-follow up-private-follow" data-user="{{ $user->id }}">
            {{ !empty($hasRequested) ? 'درخواست ارسال شد' : 'دنبال کردن' }}
        </button>
    @else
        <a href="{{ route('login') }}" class="up-btn-follow">ورود و دنبال کردن</a>
    @endauth
</div>
