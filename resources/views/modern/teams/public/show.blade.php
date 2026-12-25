<x-modern.public.layout :title="$team->name" :canonical="route('teams.public.show', $team->username)">
    <div class="ui-public-team-profile" x-data="teamProfile" data-profile-url="{{ route('teams.public.show', $team->username) }}">
        <x-modern.layouts.page-header :title="$team->name" description="پروفایل عمومی تیم">
            <x-modern.ui.button variant="secondary" :href="route('teams.public.index')">همه تیم‌ها</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <x-modern.feedback.form-notices :notice="session('team_notice')" :messages="$errors->all()" />
        <p x-show="notice" x-cloak role="status" aria-live="polite" class="ui-alert" data-tone="success" x-text="notice"></p>
        <div x-show="error" x-cloak role="alert" class="ui-alert" data-tone="error"><span x-text="error"></span></div>
        <x-modern.public.card class="ui-public-profile-card tw:mb-4">
            <div class="ui-public-profile-heading">
                <x-modern.public.team-identity :team="$team" size="lg" />
                <div class="tw:flex tw:flex-wrap tw:gap-2">
                <x-modern.ui.status :value="$team->membership_mode" :labels="['open'=>'عضویت آزاد','approval'=>'با تأیید مدیر','invite'=>'فقط دعوت']" :tones="['open'=>'success','approval'=>'warning']" />
                <x-modern.ui.badge>{{ $members->total() }} عضو قابل نمایش</x-modern.ui.badge>
            </div>
            </div>
            <p class="ui-muted"><bdi dir="ltr">{{ $team->username }}</bdi></p>
            @if ($team->tagline)<p dir="auto" class="tw:font-semibold">{{ $team->tagline }}</p>@endif
            @if ($team->region)<p dir="auto" class="ui-muted">منطقه تیم: {{ $team->region }}</p>@endif
            @if ($owner)<p>مالک: <bdi>{{ $owner }}</bdi></p>@endif
            @if ($team->description)<p dir="auto" class="tw:whitespace-pre-wrap tw:break-words">{{ $team->description }}</p>@endif
            @if ($membershipState === 'member')
                <x-modern.ui.button :href="route('dashboard.teams.index', ['team' => $team->public_id])">ورود به پنل تیم</x-modern.ui.button>
            @elseif (in_array($membershipState, ['pending','invited','transfer_ready'], true))
                <x-modern.feedback.alert tone="info" class="tw:my-3">
                    {{ ['pending'=>'درخواست عضویت شما در انتظار بررسی است.','invited'=>'دعوت عضویت برای شما وجود دارد.','transfer_ready'=>'برای تکمیل انتقال، تأیید پیامکی لازم است.'][$membershipState] }}
                </x-modern.feedback.alert>
                <x-modern.ui.button :href="route('dashboard.teams.membership.index').($membershipKind === 'invite' ? '#invitations' : '#my-requests')">مشاهده وضعیت درخواست</x-modern.ui.button>
            @elseif ($membershipState === 'eligible' && in_array($team->membership_mode, ['open','approval'], true))
                <form method="POST" action="{{ route('dashboard.teams.membership.join') }}" class="tw:mt-3" x-on:submit.prevent="join($el)" x-show="!joined">
                    @csrf
                    <input type="hidden" name="team" value="{{ $team->public_id }}">
                    <input type="hidden" name="from_public" value="1">
                    <p class="ui-muted">{{ $team->membership_mode === 'open' ? 'عضویت پس از بررسی شرایط ثبت می‌شود.' : 'درخواست شما برای بررسی به مدیر تیم ارسال می‌شود.' }}</p>
                    <x-modern.ui.button type="submit" x-bind:disabled="loading">{{ $team->membership_mode === 'open' ? 'عضویت در تیم' : 'ارسال درخواست عضویت' }}</x-modern.ui.button>
                </form>
                <a x-show="joined" x-cloak class="ui-button tw:mt-3" data-variant="secondary" :href="membershipLink" x-text="membershipLabel"></a>
            @elseif ($membershipState === 'eligible')
                <x-modern.feedback.alert tone="info">عضویت در این تیم فقط با دعوت مدیر تیم امکان‌پذیر است.</x-modern.feedback.alert>
            @elseif (auth()->guest() && config('teams.dashboard_enabled') && in_array($team->membership_mode, ['open','approval'], true))
                <x-modern.ui.button :href="route('login', ['redirect' => route('teams.public.show', $team->username)])">ورود برای عضویت</x-modern.ui.button>
            @endif
        </x-modern.public.card>
        <x-modern.navigation.section-links :items="[['id'=>'posts','label'=>'محتوای تیم'],['id'=>'members','label'=>'اعضای تیم']]" />
        <div class="ui-public-profile-grid">
            <div data-team-panel="posts" x-ref="posts" x-on:click="paginate($event, 'posts')" x-bind:aria-busy="loading ? 'true' : 'false'" tabindex="-1">
                @include('modern.teams.public.partials.posts')
            </div>
            <div data-team-panel="members" x-ref="members" x-on:click="paginate($event, 'members')" x-bind:aria-busy="loading ? 'true' : 'false'" tabindex="-1">
                @include('modern.teams.public.partials.members')
            </div>
        </div>
    </div>
</x-modern.public.layout>
