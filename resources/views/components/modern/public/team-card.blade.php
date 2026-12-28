@props(['team','annualFee'=>null,'followState'=>null,'canFollow'=>false,'followGuest'=>false,'discovery'=>false])
<x-modern.ui.entity-card :title="$team->name" :image="$team->coverUrl()" cover-ratio="profile" :class="$discovery ? 'ui-public-team-card ui-discovery-card' : 'ui-public-team-card'">
    <x-slot:identity>
        <x-modern.public.team-identity :team="$team" />
    </x-slot:identity>
    @if ($team->tagline)<p dir="auto" class="ui-muted ui-team-card-tagline">{{ $team->tagline }}</p>@endif
    @if ($team->region)<p dir="auto" class="ui-muted ui-team-card-region">منطقه: {{ $team->region }}</p>@endif
    @if ($annualFee !== null)<x-modern.public.membership-price :amount="$annualFee" />@endif
    <x-slot:actions>
        <div class="ui-public-team-actions">
            <x-modern.public.membership-status :mode="$team->membership_mode" />
            <x-modern.ui.button variant="secondary" :size="$discovery ? 'sm' : null" :href="route('teams.public.show', $team->username)" :aria-label="'مشاهده تیم '.$team->name">مشاهده تیم</x-modern.ui.button>
        </div>
        @if ($followState !== null)
            <x-modern.public.team-follow :team="$team" :state="$followState" :can-follow="$canFollow" :guest="$followGuest" :size="$discovery ? 'sm' : null" :idle-variant="$discovery ? 'quiet' : 'primary'" />
        @endif
    </x-slot:actions>
</x-modern.ui.entity-card>
