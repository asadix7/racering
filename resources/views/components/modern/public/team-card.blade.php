@props(['team','annualFee'=>null])
<x-modern.ui.entity-card :title="$team->name" :image="$team->coverUrl()" cover-ratio="profile" class="ui-public-team-card">
    <x-slot:identity>
        <x-modern.public.team-identity :team="$team" />
    </x-slot:identity>
    @if ($team->tagline)<p dir="auto" class="ui-muted ui-team-card-tagline">{{ $team->tagline }}</p>@endif
    @if ($team->region)<p dir="auto" class="ui-muted ui-team-card-region">منطقه: {{ $team->region }}</p>@endif
    @if ($annualFee !== null)<x-modern.public.membership-price :amount="$annualFee" />@endif
    <x-slot:actions>
        <div class="ui-public-team-actions">
            <x-modern.public.membership-status :mode="$team->membership_mode" />
            <x-modern.ui.button variant="secondary" :href="route('teams.public.show', $team->username)" :aria-label="'مشاهده تیم '.$team->name">مشاهده تیم</x-modern.ui.button>
        </div>
    </x-slot:actions>
</x-modern.ui.entity-card>
