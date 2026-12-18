{{-- Public and dashboard behavior: only request-specific JSON is rendered here. --}}
@php
    $frontendFlashes = [];
    if ($errors->any()) {
        $frontendFlashes[] = ['type' => 'error', 'message' => (string) $errors->first()];
    }
    foreach (['success' => 'success', 'error' => 'error', 'status' => 'info', 'message' => 'success'] as $key => $type) {
        if (session()->has($key)) {
            $frontendFlashes[] = ['type' => $type, 'message' => (string) session()->get($key)];
        }
    }
    $globalFrontendConfig = [
        'flashes' => $frontendFlashes,
        'routes' => [
            'api.rate' => route('api.rate'),
            'api.vote' => route('api.vote'),
            'api.save' => route('api.save'),
            'web.report.comment' => route('web.report.comment'),
            'api.toggleLike' => route('api.toggleLike'),
            'api.toggleDislike' => route('api.toggleDislike'),
            'api.toggleFollow' => route('api.toggleFollow'),
            'api.unfollow' => route('api.unfollow'),
        ],
    ];
    if (auth()->check()) {
        $globalFrontendConfig['routes'] += [
            'api.competition-rating.pending' => route('api.competition-rating.pending'),
            'api.competition-rating.store' => route('api.competition-rating.store'),
            'dashboard.matches.pendingTimeOffer' => route('dashboard.matches.pendingTimeOffer'),
            'dashboard.matches.respond' => route('dashboard.matches.respond'),
        ];
        $globalFrontendConfig['assets'] = [
            'assets/img/icons/rating-star-empty.svg' => asset('assets/img/icons/rating-star-empty.svg'),
            'assets/img/icons/rating-star-filled.svg' => asset('assets/img/icons/rating-star-filled.svg'),
        ];
    }
@endphp
<script type="application/json" id="atorit-global-config">@json($globalFrontendConfig)</script>
@include('frontend.layouts.script-asset', ['scriptAsset' => 'global-behavior'])
@auth
@include('frontend.layouts.script-asset', ['scriptAsset' => 'competition-rating'])
@include('frontend.layouts.script-asset', ['scriptAsset' => 'match-reminders'])
<script>
window.__WEBPUSH = {
    key: @json(config('services.webpush.public_key')),
    csrf: @json(csrf_token()),
    subscribeUrl: @json(route('dashboard.push.subscribe')),
    unsubscribeUrl: @json(route('dashboard.push.unsubscribe'))
};
</script>
<script src="{{ asset('assets/js/web-push.js') }}" defer></script>
@endauth
