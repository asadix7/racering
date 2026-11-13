{{-- Start / postpone notices (Figma 4182:183169). Desktop: inside the card on manage, matches and gallery; mobile: above the card on every tab. --}}
<div class="mgt__alerts">
    @if($competition->isPendingApproval())
        <div class="mgt-alert">
            <img class="mgt-alert__icon" src="{{ $ico('mgt-info-square.svg') }}" alt="" width="24" height="24">
            <p>مسابقه شما در انتظار بررسی مدیریت سایت است و پس از تایید در سایت منتشر می‌شود.</p>
        </div>
    @elseif($competition->isRejected())
        <div class="mgt-alert">
            <img class="mgt-alert__icon" src="{{ $ico('mgt-info-square.svg') }}" alt="" width="24" height="24">
            <p>مسابقه شما توسط مدیریت سایت رد شد{{ $competition->approval_note ? ': ' . $competition->approval_note : '.' }} پس از اصلاح و ذخیره تنظیمات، مسابقه دوباره برای بررسی ارسال می‌شود.</p>
        </div>
    @endif
    @if(!empty($pendingRevision))
        <div class="mgt-alert">
            <img class="mgt-alert__icon" src="{{ $ico('mgt-info-square.svg') }}" alt="" width="24" height="24">
            <p>ویرایش شما در انتظار بررسی مدیریت سایت است. تا زمان تایید، اطلاعات قبلی مسابقه در سایت نمایش داده می‌شود.</p>
        </div>
    @endif
    <div class="mgt-alert">
        <img class="mgt-alert__icon" src="{{ $ico('mgt-info-square.svg') }}" alt="" width="24" height="24">
        <p>برای شروع مسابقه باید گروه بندی یا قرعه کشی ها مشخص شده باشد. در صورت پایان زمان شروع مشخص شده و نداشتن گروه بندی باید زمان شروع را بروزرسانی کنید</p>
    </div>
    <div class="mgt-alert">
        <img class="mgt-alert__icon" src="{{ $ico('mgt-info-square.svg') }}" alt="" width="24" height="24">
        <p>در صورت نیاز به تعویق مسابقه، از دکمه «تعویق مسابقه» بالای صفحه زمان جدید شروع را ثبت کنید.</p>
    </div>
</div>
