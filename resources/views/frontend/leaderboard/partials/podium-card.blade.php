{{-- resources/views/leaderboard/partials/podium-card.blade.php --}}
@php
    $medalIcons = [1 => '🏆', 2 => '🥈', 3 => '🥉'];
    $player = $player ?? ['name' => '—', 'avatar' => 'https://i.pravatar.cc/150?img=1', 'score' => '۰', 'wins' => '۰'];
    $rank = $rank ?? 1;
    $glowClass = $glowClass ?? 'rank-1-glow';
    $blockHeight = $blockHeight ?? '240px';
    $medalColor = $medalColor ?? '#FFD700';
@endphp

<div class="platform-box">
    <div class="avatar-wrapper">
        <img class="avatar-circle {{ $glowClass }}" src="{{ $player['avatar'] }}" alt="{{ $player['name'] }}">
    </div>
    <div class="player-name">{{ $player['name'] }}</div>
    <div class="podium-block">
        <div class="podium-block-front" style="height:{{ $blockHeight }};display:flex;flex-direction:column;justify-content:center;align-items:center;gap:15px;">
            <div class="medal-badge" style="background:{{ $medalColor }};font-size:18px;">
                {{ $medalIcons[$rank] ?? $rank }}
            </div>
            <div class="score">{{ $player['score'] }}</div>
            <div style="color:var(--text-muted);font-size:14px;">
                <i class="bi bi-trophy" style="color:{{ $medalColor }};"></i>
                {{ $player['wins'] }} {{ __('messages.wins', ['default' => 'پیروزی']) }}
            </div>
        </div>
    </div>
</div>
