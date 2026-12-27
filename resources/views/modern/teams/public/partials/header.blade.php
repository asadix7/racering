<x-modern.public.card data-profile-name="{{ $team->name }}" data-profile-membership-mode="{{ $team->membership_mode }}" class="ui-public-profile-card">
    @if ($team->coverUrl())
        <img src="{{ $team->coverUrl() }}" alt="" class="tw:w-full tw:aspect-[3/1] tw:object-cover tw:rounded-xl" width="1200" height="400">
    @endif
    <div class="ui-public-profile-heading">
        <x-modern.public.team-identity :team="$team" size="lg" />
        <div class="ui-public-profile-status">
            <x-modern.public.membership-status :mode="$team->membership_mode" />
            <x-modern.ui.badge>{{ $members->total() }} عضو قابل نمایش</x-modern.ui.badge>
        </div>
    </div>
    <div class="ui-public-profile-details">
        @if ($team->tagline)<p dir="auto" class="tw:font-semibold">{{ $team->tagline }}</p>@endif
        @if ($team->region)<p dir="auto" class="ui-muted">منطقه تیم: {{ $team->region }}</p>@endif
        @if ($owner)<p>مالک: <bdi>{{ $owner }}</bdi></p>@endif
        @if ($team->description)<p dir="auto" class="tw:whitespace-pre-wrap tw:break-words">{{ $team->description }}</p>@endif
    </div>
    <div class="ui-public-profile-membership">
        @if ($membershipState === 'member')
            <x-modern.ui.button :href="route('dashboard.teams.index', ['team' => $team->public_id])">ورود به پنل تیم</x-modern.ui.button>
        @elseif (in_array($membershipState, ['pending','invited','transfer_ready'], true))
            <x-modern.feedback.alert tone="info">
                {{ ['pending'=>'درخواست عضویت شما در انتظار بررسی است.','invited'=>'دعوت عضویت برای شما وجود دارد.','transfer_ready'=>'برای تکمیل انتقال، تأیید پیامکی لازم است.'][$membershipState] }}
            </x-modern.feedback.alert>
            <x-modern.ui.button :href="route('dashboard.teams.membership.index').($membershipKind === 'invite' ? '#invitations' : '#my-requests')">مشاهده وضعیت درخواست</x-modern.ui.button>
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
</x-modern.public.card>
