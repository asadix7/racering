<x-modern.team-panel.layout :title="$competition->title">
    <x-modern.layouts.page size="wide" class="ui-team-polish-page ui-team-operations" data-team-competition-operations>
        @php($theme = request()->query('theme') === 'dark' ? 'dark' : 'light')
        <x-modern.layouts.page-header :title="$competition->title" description="برنامه بازی‌ها، نتایج و وضعیت مسابقه تیمی">
            <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.competitions.index',array_filter(['team'=>$selectedTeam?->public_id,'theme'=>$theme]))">مسابقات تیمی</x-modern.ui.button>
            @if ($selectedTeam)
                <x-modern.ui.button variant="quiet" :href="route('dashboard.teams.index',['team'=>$selectedTeam->public_id,'theme'=>$theme])">بازگشت به تیم</x-modern.ui.button>
            @endif
        </x-modern.layouts.page-header>
        <x-modern.feedback.form-notices :notice="session('team_notice')" :messages="$errors->all()" />
        <div class="ui-team-operational-grid">
        @foreach($mine as $participant)
            <x-modern.ui.card class="ui-team-operation-card">
                <x-modern.ui.section-heading :title="$participant->displayName()" />
                <p>وضعیت: {{ \App\Enums\ParticipantStatus::getStatusName((int) $participant->getRawOriginal('status')) }}</p>
                @if($participant->placement)<p>رتبه: {{ $participant->placement }}</p>@endif
                @can('hasCaptainCapability',[$myTeams->get($participant->participant_id),\App\Enums\TeamCaptainPermission::RegisterCompetition])
                    <x-modern.ui.button :href="route('dashboard.teams.competitions.registration',['competitionId'=>$competition->id,'team'=>$myTeams->get($participant->participant_id)->public_id,'theme'=>$theme])">ترکیب و ثبت‌نام</x-modern.ui.button>
                @endcan
            </x-modern.ui.card>
        @endforeach
        </div>
        @include('modern.teams.competitions.partials.roster-exception')
        <x-modern.ui.section-heading title="برنامه بازی‌ها و نتایج" />
        @foreach($matchPages as $kind=>$page)
            @if($page->total())
                <x-modern.ui.section-heading :title="['elimination'=>'حذفی','group'=>'گروهی','league'=>'لیگ'][$kind]" />
            @endif
            <div class="ui-team-operational-grid">
            @foreach($matches->where('kind',$kind) as $row)
            @php($match = $row['match'])
            <x-modern.ui.match-card :host="$match->host?->displayName() ?? 'تعیین نشده'" :guest="$match->guest?->displayName() ?? 'تعیین نشده'" :host-score="$match->end_at ? $match->host_score : null" :guest-score="$match->end_at ? $match->guest_score : null" :label="\App\Enums\MatchStatus::tryFrom((int) $match->getRawOriginal('status'))?->label()">
                <p>{{ $match->start_at ? verta($match->start_at)->format('Y/n/j H:i') : 'زمان بازی تعیین نشده است' }}</p>
                @if($row['operate'])
                    <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.match-operations.show',['kind'=>$row['kind'],'id'=>$match->id,'theme'=>$theme])">عملیات بازی</x-modern.ui.button>
                @endif
            </x-modern.ui.match-card>
            @endforeach
            </div>
            <x-modern.navigation.pagination :paginator="$page" />
        @endforeach
        @if(!$hasMatches || collect($matchPages)->sum(fn ($page)=>$page->total()) === 0)
            <x-modern.feedback.empty-state title="هنوز بازی‌ای برای نمایش وجود ندارد." />
        @endif
        @include('modern.teams.competitions.partials.operations-actions')
    </x-modern.layouts.page>
</x-modern.team-panel.layout>
