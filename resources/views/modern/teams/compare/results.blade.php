<div data-team-comparison>
    @foreach (['first'=>$first,'second'=>$second] as $key=>$selection)
        <span hidden data-comparison-selection="{{ $key }}" data-value="{{ $selection?->public_id }}" data-label="{{ $selection?->name }}" data-game-id="{{ $selection?->game_id }}"></span>
    @endforeach
    @if($error)
        <x-modern.feedback.notice tone="warning">{{ $error }}</x-modern.feedback.notice>
    @elseif($comparison)
        <div class="ui-compare-identities">
            @foreach([[$first,$comparison['first']],[$second,$comparison['second']]] as [$team,$stats])
                <x-modern.ui.profile-hero variant="compact" :title="$team->name" :subtitle="'@'.$team->username" :avatar="$team->avatar_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($team->avatar_path) : null">
                    <x-slot:summary>
                    <x-modern.ui.button variant="secondary" size="sm" :href="route('teams.public.show',$team->public_id)">پروفایل تیم</x-modern.ui.button>
                    </x-slot:summary>
                </x-modern.ui.profile-hero>
            @endforeach
        </div>
        <x-modern.public.card class="tw:mt-3">
            <x-modern.ui.section-heading title="مقایسه عملکرد عمومی" />
            <x-modern.ui.table label="مقایسه عملکرد دو تیم">
                <x-slot:head><tr><th scope="col"><bdi>{{ $first->name }}</bdi></th><th scope="col">شاخص</th><th scope="col"><bdi>{{ $second->name }}</bdi></th></tr></x-slot:head>
                @foreach(['played'=>'بازی','wins'=>'برد','draws'=>'تساوی','losses'=>'باخت','points'=>'امتیاز'] as $key=>$label)
                    <tr><td>{{ $comparison['first'][$key] }}</td><th scope="row">{{ $label }}</th><td>{{ $comparison['second'][$key] }}</td></tr>
                @endforeach
            </x-modern.ui.table>
        </x-modern.public.card>
        <x-modern.public.card class="tw:mt-3">
            <x-modern.ui.section-heading title="نتایج رودررو" />
            <x-modern.ui.stat-grid :items="[['label'=>'دیدار مستقیم','value'=>$comparison['played']],['label'=>'برد '.$first->name,'value'=>$comparison['firstWins']],['label'=>'تساوی','value'=>$comparison['draws']],['label'=>'برد '.$second->name,'value'=>$comparison['secondWins']]]" />
            @if($comparison['played'] > 0)
                <div class="ui-head-to-head-bar" role="img" aria-label="{{ $first->name }}: {{ $comparison['firstWins'] }} برد، تساوی: {{ $comparison['draws'] }}، {{ $second->name }}: {{ $comparison['secondWins'] }} برد">
                    @foreach(['firstWins','draws','secondWins'] as $key)
                        @if($comparison[$key] > 0)<span data-result="{{ $key }}" style="flex-grow:{{ (int) $comparison[$key] }}"></span>@endif
                    @endforeach
                </div>
            @endif
            @forelse($comparison['matches'] as $match)
                @php
                    $home = (int) $match->host_team_id === (int) $first->id;
                @endphp
                <x-modern.ui.match-card :host="$first->name" :guest="$second->name" :host-score="$home ? $match->host_score : $match->guest_score" :guest-score="$home ? $match->guest_score : $match->host_score" :label="$match->title" />
            @empty
                <x-modern.feedback.empty-state title="هنوز دیدار عمومی مستقیمی ثبت نشده است." />
            @endforelse
            <x-modern.navigation.pagination :paginator="$comparison['matches']" />
        </x-modern.public.card>
    @else
        <x-modern.public.card><x-modern.feedback.empty-state title="دو تیم را برای مقایسه انتخاب کنید." description="پس از انتخاب دو تیم از یک بازی، آمار و نتایج رودررو نمایش داده می‌شود." /></x-modern.public.card>
    @endif
</div>
