@extends('frontend.layouts.master')
@section('title','صفحه اصلی')
@section('content')
    @include('frontend.home.partials._styles')
    @include('frontend.home.partials._rankings_slider')
    @if(!is_null($popularGames = config('app.theme.home.popularGames')) && count($popularGames) > 0)
        @include('frontend.home.partials._popular_games')
    @endif
    @include('frontend.home.partials._best_players')
    @include('frontend.home.partials._top_hosts')
    @include('frontend.home.partials._why_atorit')
    @include('frontend.home.partials._community_hero')
    @include('frontend.home.partials._blog_posts')
    @include('frontend.home.partials._cta')
@endsection
@section('script')
    <script type="application/json" id="atorit-home-config" data-popular-games="{{ count($popularGames ?? []) }}">null</script>
    @include('frontend.layouts.script-asset', ['scriptAsset' => 'home-behavior'])
    @include('frontend.layouts.script-asset', ['scriptAsset' => 'home-sliders'])
@endsection
