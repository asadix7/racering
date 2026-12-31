@props(['team','state'=>null,'kind'=>null,'consent'=>null,'amount'=>0,'requiresTransfer'=>false,'paymentQuote'=>null,'walletBalance'=>null])
<div class="ui-public-profile-membership" data-membership-action="{{ $state ?? 'guest' }}">
    @if ($state === 'member')
        <x-modern.ui.button :href="route('dashboard.teams.index', ['team'=>$team->public_id])">ورود به پنل تیم</x-modern.ui.button>
    @elseif (in_array($state, ['pending','invited','transfer_ready'], true))
        <x-modern.feedback.alert tone="info">
            {{ ['pending'=>'درخواست عضویت شما در انتظار بررسی است.','invited'=>'دعوت عضویت برای شما وجود دارد.','transfer_ready'=>'برای تکمیل انتقال، تأیید پیامکی لازم است.'][$state] }}
        </x-modern.feedback.alert>
        <x-modern.ui.button :href="$state === 'transfer_ready' ? route('dashboard.teams.transfer.index',['consent'=>$consent]) : route('dashboard.teams.membership.index').($kind === 'invite' ? '#invitations' : '#my-requests')">{{ $state === 'transfer_ready' ? 'ادامه انتقال عضویت' : ($state === 'invited' ? 'مشاهده دعوت‌نامه' : 'مشاهده وضعیت درخواست') }}</x-modern.ui.button>
    @elseif ($state === 'eligible' && in_array($team->membership_mode, ['open','approval'], true))
        @if ($amount > 0 && $team->membership_mode === 'open')
            @if ($paymentQuote !== null)
                <x-modern.public.payment-confirmation :id="'paid-join-'.$team->public_id" :team-public-id="$team->public_id" :team-name="$team->name" :quote="$paymentQuote" :balance="$walletBalance" operation="join" presentation="responsive" />
            @else
                <x-modern.feedback.alert tone="info">برای عضویت پولی در این تیم ابتدا باید وضعیت عضویت فعلی در همین بازی تعیین تکلیف شود. هیچ وجهی برداشت نشده است.</x-modern.feedback.alert>
                <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.transfer.index',['target'=>$team->public_id])">بررسی انتقال پولی</x-modern.ui.button>
            @endif
        @else
            <x-modern.public.join-confirmation :team="$team" :amount="$amount" :requires-transfer="$requiresTransfer" />
        @endif
    @elseif ($state === 'eligible' || (auth()->guest() && $team->membership_mode === 'invite'))
        <x-modern.feedback.alert tone="info">عضویت در این تیم فقط با دعوت مدیر تیم امکان‌پذیر است.</x-modern.feedback.alert>
    @elseif (auth()->guest() && config('teams.dashboard_enabled') && in_array($team->membership_mode, ['open','approval'], true))
        <x-modern.ui.button :href="route('login', ['redirect'=>route('teams.public.show',$team->username)])">ورود برای عضویت</x-modern.ui.button>
    @elseif (auth()->check())
        <p class="ui-muted">عملیات عضویت در حال حاضر برای حساب شما در دسترس نیست.</p>
    @endif
</div>
