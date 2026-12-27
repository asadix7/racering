@props(['team','renewal'])
<x-modern.ui.card id="membership-validity" class="tw:my-3" data-glass="dense">
    <x-modern.ui.section-heading title="اعتبار عضویت من" />
    <x-modern.ui.status :value="$renewal['state']" :labels="['free'=>'بدون دوره پولی فعال','active'=>'دارای اعتبار','scheduled'=>'دوره بعدی رزرو شده','grace'=>'مهلت تمدید','expired'=>'مهلت تمدید پایان یافته']" :tones="['free'=>'success','active'=>'success','scheduled'=>'info','grace'=>'warning','expired'=>'error']" />
    @if (in_array($renewal['state'], ['active','scheduled','grace','expired'], true))
        <div class="tw:grid tw:gap-2 tw:sm:grid-cols-2">
            @if ($renewal['starts_at'])<div>شروع آخرین دوره: <x-modern.ui.date-time :value="$renewal['starts_at']" /></div>@endif
            @if ($renewal['ends_at'])<div>پایان اعتبار: <x-modern.ui.date-time :value="$renewal['ends_at']" /></div>@endif
        </div>
    @endif
    @if ($renewal['state'] === 'grace')
        <x-modern.feedback.alert tone="warning">اعتبار پرداخت‌شده پایان یافته است. برای بازیابی اعتبار تا قبل از <x-modern.ui.date-time :value="$renewal['deadline']" /> تمدید کنید.</x-modern.feedback.alert>
    @elseif ($renewal['state'] === 'expired')
        <x-modern.feedback.alert tone="warning">مهلت تمدید پایان یافته است. عضویت مالک یا آخرین عضو ممکن است برای تعیین تکلیف باقی بماند؛ این وضعیت به معنی اعتبار فعال نیست.</x-modern.feedback.alert>
    @elseif ($renewal['state'] === 'scheduled')
        <p class="ui-muted">یک دوره آتی قبلاً خریداری شده است. تا شروع آن، خرید دوره دیگری امکان‌پذیر نیست.</p>
    @elseif ($renewal['state'] === 'free')
        <p class="ui-muted">عضویت فعلی بدون دوره پولی فعال معتبر است. تغییر تعرفه به‌تنهایی باعث برداشت وجه نمی‌شود.</p>
    @endif
    <p>تعرفه فعلی: <x-modern.public.membership-price :amount="$renewal['quote']['amount']" /></p>
    @if ($renewal['can_renew'])
        <x-modern.public.payment-confirmation :id="'renew-membership-'.$team->public_id" :team-public-id="$team->public_id" :team-name="$team->name" :quote="$renewal['quote']" :balance="$renewal['balance']" operation="renew" :previous="$renewal['previous']" :next-start="$renewal['next_start']" :next-end="$renewal['next_end']" />
    @elseif (!$renewal['enabled'])
        <p class="ui-muted">پرداخت برای این تیم در حال حاضر در دسترس نیست.</p>
    @elseif ($renewal['quote']['amount'] === 0)
        <p class="ui-muted">تعرفه جاری رایگان است و نیازی به پرداخت تمدید نیست.</p>
    @endif
</x-modern.ui.card>
