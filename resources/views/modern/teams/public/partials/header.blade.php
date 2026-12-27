<x-modern.ui.profile-hero :title="$team->name" :subtitle="$team->game?->faName ?: $team->game?->name" :image="$team->coverUrl()" :avatar="$team->avatar_path ? $team->avatar() : null" cover-ratio="profile" :heading-level="1" data-profile-name="{{ $team->name }}" data-profile-membership-mode="{{ $team->membership_mode }}" class="ui-public-profile-hero">
    <div class="ui-public-profile-identity-meta">
        <span class="ui-muted"><bdi dir="ltr">{{ '@'.$team->username }}</bdi></span>
        <x-modern.public.membership-status :mode="$team->membership_mode" />
        <x-modern.public.membership-price :amount="$annualFee" />
    </div>
    <x-slot:actions>
    <div class="ui-public-profile-membership">
        @if ($membershipState === 'member')
            <x-modern.ui.button :href="route('dashboard.teams.index', ['team' => $team->public_id])">ورود به پنل تیم</x-modern.ui.button>
        @elseif (in_array($membershipState, ['pending','invited','transfer_ready'], true))
            <x-modern.feedback.alert tone="info">
                {{ ['pending'=>'درخواست عضویت شما در انتظار بررسی است.','invited'=>'دعوت عضویت برای شما وجود دارد.','transfer_ready'=>'برای تکمیل انتقال، تأیید پیامکی لازم است.'][$membershipState] }}
            </x-modern.feedback.alert>
            <x-modern.ui.button :href="route('dashboard.teams.membership.index').($membershipKind === 'invite' ? '#invitations' : '#my-requests')">مشاهده وضعیت درخواست</x-modern.ui.button>
        @elseif ($membershipState === 'eligible' && $annualFee > 0 && $team->membership_mode === 'open')
            <x-modern.feedback.alert tone="info">عضویت این تیم مستلزم پرداخت تعرفه سالانه است.</x-modern.feedback.alert>
        @elseif ($membershipState === 'eligible' && in_array($team->membership_mode, ['open','approval'], true))
            <form method="POST" action="{{ route('dashboard.teams.membership.join') }}" class="ui-public-join-form" x-on:submit.prevent="join($el)" x-show="!joined">
                @csrf
                <input type="hidden" name="team" value="{{ $team->public_id }}">
                <input type="hidden" name="from_public" value="1">
                <p class="ui-muted">{{ $team->membership_mode === 'open' ? 'عضویت پس از بررسی شرایط ثبت می‌شود.' : 'درخواست شما برای بررسی به مدیر تیم ارسال می‌شود.' }}</p>
                <x-modern.ui.button type="submit" x-bind:disabled="loading">{{ $team->membership_mode === 'open' ? 'عضویت در تیم' : 'ارسال درخواست عضویت' }}</x-modern.ui.button>
            </form>
            <a x-show="joined" x-cloak class="ui-button" data-variant="secondary" :href="membershipLink" x-text="membershipLabel"></a>
        @elseif ($membershipState === 'eligible')
            <x-modern.feedback.alert tone="info">عضویت در این تیم فقط با دعوت مدیر تیم امکان‌پذیر است.</x-modern.feedback.alert>
        @elseif (auth()->guest() && config('teams.dashboard_enabled') && in_array($team->membership_mode, ['open','approval'], true))
            <x-modern.ui.button :href="route('login', ['redirect' => route('teams.public.show', $team->username)])">ورود برای عضویت</x-modern.ui.button>
        @endif
    </div>

    </x-slot:actions>
    <x-slot:summary>
        <div class="ui-public-profile-overview" id="overview">
            <section aria-label="معرفی تیم" class="ui-public-profile-about">
                <h2>معرفی تیم</h2>
                @if ($team->tagline)<p dir="auto" class="tw:font-semibold">{{ $team->tagline }}</p>@endif
                @if ($team->description)<p dir="auto" class="tw:whitespace-pre-wrap tw:break-words">{{ $team->description }}</p>@endif
                @if (!$team->tagline && !$team->description)<p class="ui-muted">هنوز معرفی تیم ثبت نشده است.</p>@endif
                <dl class="ui-profile-facts">
                    @if ($team->region)<div><dt>منطقه تیم</dt><dd dir="auto">{{ $team->region }}</dd></div>@endif
                    @if ($owner)<div><dt>مالک</dt><dd><bdi>{{ $owner }}</bdi></dd></div>@endif
                </dl>
            </section>
            <x-modern.ui.stat-grid label="اطلاعات عمومی تیم" :items="[['label'=>'اعضای قابل نمایش','value'=>$members->total(),'icon'=>'users']]" />
        </div>
        <x-modern.public.membership-terms :terms="$publicTerms" :amount="$annualFee" />
    </x-slot:summary>
</x-modern.ui.profile-hero>
