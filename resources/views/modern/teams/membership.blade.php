<x-modern.team-panel.layout :title="$team || $membershipSection === 'management' ? 'مدیریت عضویت تیم' : 'عضویت و دعوت‌نامه‌ها'">
    <x-modern.layouts.page size="wide" class="ui-team-polish-page ui-team-operations" data-async-live-page>
        @php
            $theme = request()->query('theme') === 'dark' ? 'dark' : 'light';
        @endphp
        <x-modern.navigation.breadcrumb :items="[['label'=>'تیم‌های من','href'=>route('dashboard.teams.index',array_filter(['team'=>$team?->public_id,'theme'=>$theme]))],['label'=>'عضویت و دعوت‌ها']]" />
        <x-modern.layouts.page-header :title="$team || $membershipSection === 'management' ? 'مدیریت عضویت تیم' : 'عضویت و دعوت‌نامه‌ها'" :description="$team?->name ?? ($membershipSection === 'management' ? 'بررسی درخواست‌های تیم‌های تحت مدیریت' : 'یافتن تیم و پیگیری درخواست‌های شخصی')">
            <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.index', array_filter(['team'=>$team?->public_id,'theme'=>$theme]))">بازگشت به تیم‌های من</x-modern.ui.button>
        </x-modern.layouts.page-header>
        @php
            $inviteRetry = $team && $canManage && old('team') === $team->public_id && $errors->has('username');
            $pageErrors = $inviteRetry ? collect($errors->getMessages())->except('username')->flatten()->all() : $errors->all();
        @endphp
        <x-modern.feedback.form-notices :messages="$pageErrors" />
        <x-modern.feedback.form-notices :notice="session('team_notice')" />
        @php
            $membershipTabs = [
                ['label'=>'عضویت و دعوت‌نامه‌های من','icon'=>'users','href'=>route('dashboard.teams.membership.index',['theme'=>$theme]),'active'=>!$team && $membershipSection === 'personal'],
            ];
            if ($manageableTeams->isNotEmpty()) $membershipTabs[] = ['label'=>'متقاضیان عضویت','icon'=>'check','count'=>$incomingCount,'href'=>route('dashboard.teams.membership.index',['section'=>'management','theme'=>$theme]),'active'=>$membershipSection === 'management' && !$team];
            if ($team) $membershipTabs[] = ['label'=>'مدیریت تیم','icon'=>'shield','href'=>route('dashboard.teams.membership.index',['team'=>$team->public_id,'theme'=>$theme]),'active'=>true];
        @endphp
        <x-modern.navigation.tabs :items="$membershipTabs" variant="segmented" label="ناوبری عضویت" class="tw:mb-4" />
        @if ($team || $membershipSection === 'management')

            @if ($manageableTeams->isNotEmpty())
                @if ($team)
                    <x-modern.feedback.disclosure :title="'متقاضیان عضویت ('.$requests->total().')'" :open="$membershipSection === 'management' || request()->has('requests_page') || $errors->any()" class="tw:mb-4">
                        @include('modern.teams.membership.incoming-requests')
                    </x-modern.feedback.disclosure>
                @else
                    @include('modern.teams.membership.incoming-requests')
                @endif
            @endif
            @if ($team)
                @include('modern.teams.membership.manage')
            @endif
        @else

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
            <div class="ui-team-operational-grid ui-team-operational-grid--three tw:mb-4">
                <x-modern.ui.stat-card data-async-key="outgoing-count" label="درخواست‌های من" :value="$outgoing->total()" icon="clock" />
                <x-modern.ui.stat-card data-async-key="invitation-count" label="دعوت‌نامه‌ها" :value="$invitations->total()" icon="users" />
                <x-modern.ui.stat-card data-async-key="offer-count" label="پیشنهادهای ایجاد تیم" :value="$creationOffers->total()" icon="trophy" />
            </div>
            <x-modern.navigation.tabs variant="pill" label="بخش‌های عضویت" class="tw:mb-4" :items="[['label'=>'یافتن تیم','href'=>'#join','icon'=>'search'],['label'=>'درخواست‌های من','href'=>'#my-requests','icon'=>'clock'],['label'=>'دعوت‌نامه‌ها','href'=>'#invitations','icon'=>'users'],['label'=>'پیشنهادهای ایجاد تیم','href'=>'#offers','icon'=>'trophy'],['label'=>'سوابق عضویت','href'=>'#membership-history','icon'=>'clock']]" />
            <div class="ui-team-operational-grid ui-team-operational-grid--single ui-team-membership-grid">
            @include('modern.teams.membership.join')
            @include('modern.teams.membership.my-requests')
            @include('modern.teams.membership.invitations')
            @include('modern.teams.membership.offers')
            </div>
            @if ($history !== null)
                <x-modern.team-panel.membership-history :history="$history" />
            @endif
        @endif
    </x-modern.layouts.page>
</x-modern.team-panel.layout>
