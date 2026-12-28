<x-modern.team-panel.layout title="عملیات بازی تیمی">
    <x-modern.layouts.page size="wide" class="ui-team-polish-page ui-team-operations">
        <x-modern.layouts.page-header :title="$competition->title" description="ثبت نتیجه و ترکیب حاضر در بازی">
            <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.competitions.operations',['competitionId'=>$competition->id,'theme'=>request()->query('theme')])">برنامه بازی‌ها</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <x-modern.feedback.form-notices :notice="session('team_notice')" />
        <x-modern.feedback.form-notices :messages="$errors->all()" />
        <x-modern.ui.card data-glass="dense" class="tw:grid tw:gap-3">
            <x-modern.ui.match-card :host="$match->host->displayName()" :guest="$match->guest->displayName()" :host-score="$match->end_at ? $match->host_score : null" :guest-score="$match->end_at ? $match->guest_score : null" label="بازی تیمی" />
            @if($match->end_at)
                <p>نتیجه نهایی: {{ $match->host_score }} — {{ $match->guest_score }}</p>
            @endif
            @if($proposal)
                <p>پیشنهاد نتیجه: {{ $payload['host_score'] }} — {{ $payload['guest_score'] }}</p>
                <p>وضعیت: {{ ['pending'=>'در انتظار تایید', 'accepted'=>'تایید شده', 'disputed'=>'مورد اعتراض', 'resolved'=>'رسیدگی شده'][$proposal->status] ?? 'نامشخص' }}</p>
                @foreach([$match->host, $match->guest] as $index => $side)
                    <p>{{ $side->displayName() }}: {{ $rosters[$side->id]->whereIn('id', $payload[$index === 0 ? 'host_players' : 'guest_players'])->pluck('username')->implode('، ') }}</p>
                @endforeach
                @if($proposal->reason)<p>دلیل اعتراض: {{ $proposal->reason }}</p>@endif
            @endif
        </x-modern.ui.card>
        @php
            $open = !$match->end_at && $match->start_at && \Illuminate\Support\Carbon::parse($match->start_at)->lte(now()) && (int) $competition->status === \App\Enums\CompetitionStatus::IN_PROGRESS && (int) $match->getRawOriginal('status') !== \App\Enums\MatchStatus::CANCELED->value;
        @endphp
        @if(!$open && !$match->end_at)<x-modern.feedback.notice>ثبت نتیجه در زمان مجاز بازی فعال می‌شود.</x-modern.feedback.notice>@endif
        @if($open && $canAnswer)
            <form method="POST" action="{{ route('dashboard.teams.match-operations.update', compact('kind', 'id')) }}" class="ui-card tw:grid tw:gap-3" data-async-form>
                @csrf
                <input type="hidden" name="theme" value="{{ request()->query('theme') === 'dark' ? 'dark' : 'light' }}">
                <input type="hidden" name="proposal_id" value="{{ $proposal->id }}">
                <x-modern.ui.button type="submit" name="operation" value="accept" variant="primary">تایید نتیجه</x-modern.ui.button>
                <x-modern.forms.textarea name="reason" label="دلیل اعتراض" maxlength="2000" :value="old('reason')" :error="$errors->first('reason')" />
                <x-modern.ui.button type="submit" name="operation" value="reject" variant="secondary">اعتراض به نتیجه</x-modern.ui.button>
            </form>
        @endif
        @if($open && ($manager || (!$proposal && $sides->count() === 1)))
            <form method="POST" action="{{ route('dashboard.teams.match-operations.update', compact('kind', 'id')) }}" class="ui-card tw:grid tw:gap-4" data-async-form>
                @csrf
                <input type="hidden" name="theme" value="{{ request()->query('theme') === 'dark' ? 'dark' : 'light' }}">
                @foreach([$match->host, $match->guest] as $index => $side)
                    @php $prefix = $index === 0 ? 'host' : 'guest'; @endphp
                    <fieldset class="ui-team-roster-fieldset tw:grid tw:gap-2">
                        <legend class="tw:font-bold">{{ $side->displayName() }}</legend>
                        <x-modern.forms.input :name="$prefix.'_score'" label="امتیاز" type="number" required min="0" max="255" :value="old($prefix.'_score', $payload[$prefix.'_score'] ?? '')" />
                        <p>بازیکنان حاضر ({{ $competition->team_starter_count }} نفر)</p>
                        @foreach($rosters[$side->id] as $player)
                            <x-modern.forms.checkbox :name="$prefix.'_players[]'" :value="$player->id" :label="$player->username" :checked="in_array($player->id, (array) old($prefix.'_players', $payload[$prefix.'_players'] ?? []))" />
                        @endforeach
                    </fieldset>
                @endforeach
                @if(!$proposal && $sides->count() === 1)
                    <x-modern.ui.button type="submit" name="operation" value="propose" variant="primary">ارسال پیشنهاد نتیجه</x-modern.ui.button>
                @endif
                @if($manager)
                    <x-modern.ui.button type="submit" name="operation" value="settle" variant="secondary">ثبت نتیجه نهایی توسط برگزارکننده</x-modern.ui.button>
                @endif
            </form>
        @endif
    </x-modern.layouts.page>
</x-modern.team-panel.layout>
