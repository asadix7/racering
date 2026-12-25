<x-modern.public.layout :title="$team->name" :canonical="route('teams.public.show', $team->username)">
    <div class="ui-public-team-profile">
        <x-modern.layouts.page-header :title="$team->name" description="پروفایل عمومی تیم">
            <x-modern.ui.button variant="secondary" :href="route('teams.public.index')">همه تیم‌ها</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <x-modern.feedback.form-notices :notice="session('team_notice')" :messages="$errors->all()" />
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
                <form method="POST" action="{{ route('dashboard.teams.membership.join') }}" class="tw:mt-3">
                    @csrf
                    <input type="hidden" name="team" value="{{ $team->public_id }}">
                    <input type="hidden" name="from_public" value="1">
                    <p class="ui-muted">{{ $team->membership_mode === 'open' ? 'عضویت پس از بررسی شرایط ثبت می‌شود.' : 'درخواست شما برای بررسی به مدیر تیم ارسال می‌شود.' }}</p>
                    <x-modern.ui.button type="submit">{{ $team->membership_mode === 'open' ? 'عضویت در تیم' : 'ارسال درخواست عضویت' }}</x-modern.ui.button>
                </form>
            @elseif ($membershipState === 'eligible')
                <x-modern.feedback.alert tone="info">عضویت در این تیم فقط با دعوت مدیر تیم امکان‌پذیر است.</x-modern.feedback.alert>
            @elseif (auth()->guest() && config('teams.dashboard_enabled') && in_array($team->membership_mode, ['open','approval'], true))
                <x-modern.ui.button :href="route('login', ['redirect' => route('teams.public.show', $team->username)])">ورود برای عضویت</x-modern.ui.button>
            @endif
        </x-modern.public.card>
        <x-modern.navigation.section-links :items="[['id'=>'posts','label'=>'محتوای تیم'],['id'=>'members','label'=>'اعضای تیم']]" />
        <div class="ui-public-profile-grid">
            <x-modern.public.card id="posts">
                <x-modern.ui.section-heading title="محتوای تیم" />
                @forelse ($posts as $post)
                    <article class="ui-feed-item">
                        <x-modern.ui.date-time :value="$post->created_at" />
                        <p dir="auto" class="tw:whitespace-pre-wrap tw:break-words">{{ $post->body }}</p>
                    </article>
                @empty
                    <x-modern.feedback.empty-state title="هنوز محتوایی منتشر نشده است." />
                @endforelse
                <x-modern.navigation.pagination :paginator="$posts" label="صفحه‌بندی محتوا" />
            </x-modern.public.card>
            <x-modern.public.card id="members">
                <x-modern.ui.section-heading title="اعضای فعلی" />
                <ul class="ui-list">
                    @forelse ($members as $member)
                        <li class="tw:flex-wrap">
                            <x-modern.ui.identity :name="$member->username" size="sm" />
                            <x-modern.ui.badge>{{ (int) $member->user_id === (int) $team->owner_id ? 'مالک' : ($member->captain_priority ? 'کاپیتان '.$member->captain_priority : 'عضو') }}</x-modern.ui.badge>
                        </li>
                    @empty
                        <li>عضوی برای نمایش وجود ندارد.</li>
                    @endforelse
                </ul>
                <x-modern.navigation.pagination :paginator="$members" label="صفحه‌بندی اعضا" />
            </x-modern.public.card>
        </div>
    </div>
</x-modern.public.layout>
