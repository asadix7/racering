@props(['name','balance','identifier'=>null,'identifierLabel'=>'User ID','subtitle'=>'Credit Card'])
<div {{ $attributes->class('wlt-card') }}>
    <span class="wlt-card__rings" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
    <span class="wlt-card__texture" aria-hidden="true"></span>
    <span class="wlt-card__brand">Atorit<small>{{ $subtitle }}</small></span>
    <span class="wlt-card__logo" aria-hidden="true"></span>
    <span class="wlt-card__name"><bdi>{{ $name }}</bdi></span>
    @if ($identifier !== null)
        <span class="wlt-card__id"><small>{{ $identifierLabel }}</small>{{ $identifier }}</span>
    @endif
    <span class="wlt-card__balance"><strong>{{ $balance }}</strong><small>تومان</small></span>
</div>
