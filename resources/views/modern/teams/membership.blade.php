<x-modern.team-panel.layout :title="$team || $membershipSection === 'management' ? 'مدیریت عضویت تیم' : 'عضویت و دعوت‌نامه‌ها'">
    <x-modern.layouts.page size="default">
        <x-modern.layouts.page-header :title="$team || $membershipSection === 'management' ? 'مدیریت عضویت تیم' : 'عضویت و دعوت‌نامه‌ها'" :description="$team?->name ?? ($membershipSection === 'management' ? 'بررسی درخواست‌های تیم‌های تحت مدیریت' : 'یافتن تیم و پیگیری درخواست‌های شخصی')">
            <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.index', $team ? ['team' => $team->public_id] : [])">بازگشت به تیم‌های من</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <x-modern.feedback.form-notices :messages="$errors->all()" />
        <x-modern.feedback.form-notices :notice="session('team_notice')" />
        @if ($team || $membershipSection === 'management')
            <nav class="ui-action-bar" aria-label="ناوبری عضویت">
                <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.membership.index')">عضویت و دعوت‌نامه‌های من</x-modern.ui.button>
                @if ($manageableTeams->isNotEmpty())
                    <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.membership.index', ['section' => 'management'])">همه متقاضیان عضویت ({{ $incomingCount }})</x-modern.ui.button>
                @endif
            </nav>
            @if ($manageableTeams->isNotEmpty())
                @include('modern.teams.membership.incoming-requests')
            @endif
            @if ($team)
                @include('modern.teams.membership.manage')
            @endif
        @else
            <nav class="ui-action-bar" aria-label="ناوبری عضویت">
                @if ($manageableTeams->isNotEmpty())
                    <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.membership.index', ['section' => 'management'])">متقاضیان عضویت ({{ $incomingCount }})</x-modern.ui.button>
                @endif
            </nav>
            @if ($incomingCount > 0)
                <x-modern.ui.card class="tw:mb-4">
                    <x-modern.ui.section-heading title="متقاضیان عضویت">
                        <x-modern.ui.badge>{{ $incomingCount }} در انتظار بررسی</x-modern.ui.badge>
                    </x-modern.ui.section-heading>
                    <ul class="ui-list">
                        @foreach ($requests->take(5) as $item)
                            <li><bdi>{{ $item->username }}</bdi><span dir="auto">{{ $item->team_name }}</span></li>
                        @endforeach
                    </ul>
                    <x-modern.ui.button :href="route('dashboard.teams.membership.index', ['section' => 'management'])">بررسی درخواست‌ها</x-modern.ui.button>
                </x-modern.ui.card>
            @endif
            <x-modern.navigation.section-links :items="[['id'=>'join','label'=>'یافتن تیم'], ['id'=>'my-requests','label'=>'درخواست‌های من'], ['id'=>'invitations','label'=>'دعوت‌نامه‌ها'], ['id'=>'offers','label'=>'پیشنهادهای ایجاد تیم']]" />
            @include('modern.teams.membership.join')
            @include('modern.teams.membership.my-requests')
            @include('modern.teams.membership.invitations')
            @include('modern.teams.membership.offers')
        @endif
    </x-modern.layouts.page>
</x-modern.team-panel.layout>
