<div data-team-comparison>
    @if($error)
        <x-modern.feedback.notice tone="warning">{{ $error }}</x-modern.feedback.notice>
    @elseif($comparison)
        <div class="ui-sporting-grid">
            @foreach([[$first,$comparison['first']],[$second,$comparison['second']]] as [$team,$stats])
                <x-modern.ui.entity-card :title="$team->name" :avatar="$team->avatar_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($team->avatar_path) : null">
                    <x-modern.ui.stat-grid :items="[['label'=>'بازی','value'=>$stats['played']],['label'=>'برد','value'=>$stats['wins']],['label'=>'تساوی','value'=>$stats['draws']],['label'=>'باخت','value'=>$stats['losses']],['label'=>'امتیاز','value'=>$stats['points']]]" />
                    <x-modern.ui.button variant="secondary" :href="route('teams.public.show',$team->public_id)">پروفایل تیم</x-modern.ui.button>
                </x-modern.ui.entity-card>
            @endforeach
        </div>
        <x-modern.public.card class="tw:mt-3">
            <x-modern.ui.section-heading title="نتایج رودررو" />
            <x-modern.ui.stat-grid :items="[['label'=>'دیدار مستقیم','value'=>$comparison['played']],['label'=>'برد '.$first->name,'value'=>$comparison['firstWins']],['label'=>'تساوی','value'=>$comparison['draws']],['label'=>'برد '.$second->name,'value'=>$comparison['secondWins']]]" />
            @forelse($comparison['matches'] as $match)
                @php($home = (int) $match->host_team_id === (int) $first->id)
                <x-modern.ui.match-card :host="$first->name" :guest="$second->name" :host-score="$home ? $match->host_score : $match->guest_score" :guest-score="$home ? $match->guest_score : $match->host_score" :label="$match->title" />
            @empty
                <x-modern.feedback.empty-state title="هنوز دیدار عمومی مستقیمی ثبت نشده است." />
            @endforelse
            <x-modern.navigation.pagination :paginator="$comparison['matches']" />
        </x-modern.public.card>
    @else
        <x-modern.feedback.empty-state title="دو تیم را برای مقایسه انتخاب کنید." />
    @endif
</div>
