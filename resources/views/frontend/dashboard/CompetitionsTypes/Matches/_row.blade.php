{{-- One match row (Figma "Table/row", e.g. 5480:221666). Keeps the .match-item / .set-time / .set-result /
     .match-time / .match-status hooks the edit page scripts rely on.
     Params: $match, $competition, $timeMode ('default' | 'conversation' | 'none'), $currentUser (conversation mode) --}}
@php
    /** @var \App\Models\Traits\MatchModelTrait $match */
    $timeMode = $timeMode ?? 'default';
    $code     = (int) $match->status;
    $statusGroup = match (true) {
        $code === \App\Enums\MatchStatus::SCHEDULE_PENDING->value => 'schedule_pending',
        $code === \App\Enums\MatchStatus::RESULT_PENDING->value => 'result_pending',
        $match->isEnd() || in_array($code, [\App\Enums\MatchStatus::FINISHED->value, \App\Enums\MatchStatus::CANCELED->value]) => 'ended',
        default => 'running',
    };
    $label  = \App\Enums\MatchStatus::tryFrom($code)?->label() ?? 'وضعیت نامعتبر';
    $winner = \App\Enums\MatchStatus::isWinnerStatus($code) ? $match->winner() : null;
    $side   = function ($p) {
        if (!$p) return null;
        $user = $p->isRegistered() ? $p->participant : null;
        return [
            'name'   => $p->displayName(false),
            'url'    => $user ? $user->url() : null,
            'avatar' => $user ? $user->avatar('xs') : asset('assets/img/default.jpg'),
        ];
    };
    $host  = $side($match->has_host() ? $match->host()->first() : null);
    $guest = $side($match->has_guest() ? $match->guest()->first() : null);
@endphp
<div class="match-item mgt-match{{ $match->isEnd() ? ' ended' : '' }}" data-id="{{ $match->id }}"
     data-start="{{ $match->timestamp() }}" data-has-time="{{ $match->start_at ? 1 : 0 }}" data-result="{{ json_encode($match->result()) }}" data-status="{{ $statusGroup }}">
    @foreach([$host, $guest] as $p)
        <div class="mgt-match__cell mgt-match__player">
            @if($p)
                <img src="{{ $p['avatar'] }}" alt="" onerror="this.src='/assets/img/default.jpg'">
                @if($p['url'])
                    <a href="{{ $p['url'] }}">{{ \Illuminate\Support\Str::limit($p['name'], 22) }}</a>
                @else
                    <span>{{ \Illuminate\Support\Str::limit($p['name'], 22) }}</span>
                @endif
            @else
                <span class="mgt-match__bye">استراحت</span>
            @endif
        </div>
    @endforeach
    <div class="mgt-match__cell mgt-match__time match-time">
        @if($match->start_at)
            <span class="dl-ico" style="--s:16px;--ico:url('{{ asset('assets/img/icons/mgt-calendar-16.svg') }}')"></span>
            <span class="mgt-match__date">
                <span>{{ verta($match->start_at)->format('Y/n/j') }}</span>
                <span>{{ verta($match->start_at)->format('H:i') }}</span>
            </span>
        @else
            <span class="mgt-match__date">-</span>
        @endif
    </div>
    <div class="mgt-match__cell mgt-match__status match-status">
        @if($winner === 'tie')
            <span class="mgt-chip">مساوی</span>
        @elseif($winner)
            <span class="mgt-match__winner">
                <span class="mgt-match__crown"><img src="{{ asset('assets/img/icons/mgt-crown.svg') }}" alt=""></span>
                {{ \Illuminate\Support\Str::limit($winner->displayName(false), 18) }}
            </span>
        @else
            <span class="mgt-chip{{ in_array($statusGroup, ['schedule_pending', 'result_pending']) ? ' mgt-chip--pending' : '' }}">{{ $label }}</span>
        @endif
    </div>
    <div class="mgt-match__cell mgt-match__actions match-action-result">
        @if($disputeComplaint = $match->disputeComplaint())
            <a class="mgt-row-dispute" href="{{ route('dashboard.complaints.show', $disputeComplaint->id) }}">دارای اعتراض</a>
        @endif
        @php $resultLocked = !$match->isEnd() && (!$match->canSetResult() || (is_null($match->start_at) && !$match->isPastDeadline())); @endphp
        {{-- Not-yet-playable matches show the button locked; it unlocks by itself when the match time arrives (mgtScheduleMatchTimers) --}}
        @if(($match->canSetResult() || $match->isEnd() || $match->isEditable()) && $competition->canManage('set_result'))
            <button class="mgt-row-btn set-result{{ $resultLocked ? ' disabled' : '' }}" type="button"
                    @if($resultLocked) title="{{ is_null($match->start_at) ? 'ابتدا زمان مسابقه را تعیین کنید' : 'ثبت نتیجه بعد از رسیدن زمان مسابقه فعال می‌شود' }}" @endif>{{ $match->isEnd() ? 'تغییر نتیجه' : 'تعیین نتیجه' }}</button>
        @endif
        {{-- an organizer who does not play this match sets the time directly, whatever the players proposed --}}
        @if($timeMode === 'conversation' && isset($currentUser) && $match->host
            && (!$competition->canManage('set_time') || $match->isPlayerOfMatch($currentUser->id)))
            <x-match-time-conversation-b-t-n :competition="$competition" :match="$match" :currentUser="$match->host->user"
                                             :conversationState="$match->getMatchTimeConversationActionState($currentUser->id)"/>
        @elseif($timeMode !== 'none' && $competition->canManage('set_time'))
            <button class="mgt-row-btn set-time{{ (!$match->canSetTime() || $match->isEnd()) ? ' disabled' : '' }}" type="button">{{ is_null($match->start_at) ? 'تعیین زمان' : 'تغییر زمان' }}</button>
        @endif
    </div>
</div>
