@props(['team','annualFee'=>null,'followState'=>null,'canFollow'=>false,'followGuest'=>false,'discovery'=>false,'memberCount'=>null,'publicFacts'=>null,'membershipLink'=>false,'memberLimit'=>null,'publicOwner'=>null,'publicCaptain'=>null])
@if ($discovery)
    <x-modern.public.discovery-card class="ui-public-team-card" :title="$team->name" :image="$team->displayCoverUrl()" :href="route('teams.public.show',$team->username)">
        <x-slot:overlay><x-modern.public.membership-status :mode="$team->membership_mode" /></x-slot:overlay>
        <x-slot:identity>
            <div class="ui-discovery-card-identity">
                <x-modern.public.team-identity :team="$team" :href="route('teams.public.show',$team->username)" />
                @if ($followState !== null)<x-modern.public.team-follow :team="$team" :state="$followState" :can-follow="$canFollow" :guest="$followGuest" size="sm" idle-variant="quiet" presentation="heart" />@endif
            </div>
        </x-slot:identity>
        <div class="ui-discovery-card-meta">
            @if ($team->region)<span><x-modern.ui.icon name="map-pin" /><bdi>{{ $team->region }}</bdi></span>@endif
            @if ($memberCount !== null)<span><x-modern.ui.icon name="users" /><bdi>{{ number_format($memberCount) }}</bdi> عضو</span>@endif
            @if ($memberLimit !== null)<span>سقف اعضا در بازی: <bdi>{{ number_format($memberLimit) }}</bdi></span>@endif
        </div>
        @if ($publicOwner || $publicCaptain)
            <div class="ui-discovery-card-meta">
                @if ($publicOwner)<span>مالک: <bdi>{{ $publicOwner }}</bdi></span>@endif
                @if ($publicCaptain)<span>کاپیتان اول: <bdi>{{ $publicCaptain }}</bdi></span>@endif
            </div>
        @endif
        @if ($publicFacts !== null)
            <div class="ui-discovery-card-meta" data-public-sporting-facts>
                <span>مسابقات عمومی: <bdi>{{ number_format($publicFacts['competitions']) }}</bdi></span>
                <span>مدال عمومی: <bdi>{{ number_format($publicFacts['honors']) }}</bdi></span>
            </div>
        @endif
        @if ($team->tagline)<p dir="auto" class="ui-discovery-card-tagline">{{ $team->tagline }}</p>@endif
        <x-slot:footer>
            @if ($annualFee !== null)<x-modern.public.membership-price :amount="$annualFee" />@endif
            <a class="ui-discovery-card-link" href="{{ route('teams.public.show',$team->username) }}" aria-label="مشاهده تیم {{ $team->name }}">مشاهده تیم <x-modern.ui.icon name="chevron-left" /></a>
            @if ($membershipLink)
                <a class="ui-discovery-card-link ui-team-membership-link" data-team-membership-link href="{{ route('teams.public.show',['publicId'=>$team->username,'tab'=>'membership-terms']) }}" aria-label="شرایط عضویت تیم {{ $team->name }}">شرایط عضویت{{ $team->membership_mode === 'invite' ? ' (فقط دعوت)' : '' }}</a>
            @endif
        </x-slot:footer>
    </x-modern.public.discovery-card>
@else
<x-modern.ui.entity-card :title="$team->name" :image="$team->displayCoverUrl()" cover-ratio="profile" :class="$discovery ? 'ui-public-team-card ui-discovery-card' : 'ui-public-team-card'">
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

@endif
