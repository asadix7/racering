@extends('frontend.dashboard.layouts.master', ['user' => auth()->user()])
@section('title', 'Head to Head')
@section('body-class', 'head-to-head-page dl-layout dl-wide')

@section('content')
<section class="h2h dl-page" dir="rtl" aria-labelledby="h2h-title" data-art="{{ asset('assets/img/head-to-head') }}/">
    <header class="h2h-heading">
        <a href="{{ route('dashboard.user.profile', auth()->user()->username) }}" aria-label="بازگشت به پروفایل"><img src="{{ asset('assets/img/head-to-head/back.svg') }}" alt=""></a>
        <h1 id="h2h-title" lang="en">Head to Head</h1>
    </header>
    <div class="h2h-lineup"></div>
    <div class="h2h-content" aria-live="polite"></div>
    <dialog aria-labelledby="h2h-picker-title" class="h2h-picker">
        <form method="get" action="{{ route('dashboard.head-to-head') }}">
            <header><button type="button" data-close aria-label="بستن"><img src="{{ asset('assets/img/head-to-head/modal-close.svg') }}" alt=""></button><h2 id="h2h-picker-title">انتخاب بازیکنان</h2></header>
            <div class="h2h-picker-body">
                <p>بازیکنان را برای مقایسه انتخاب کنید.</p>
                <div class="h2h-fields"></div>
                <button class="h2h-primary" type="submit">ثبت</button>
            </div>
        </form>
    </dialog>
    {{-- Award art cloned by the script (same medals as the "my awards" page) --}}
    <template id="h2hTplBadgeFirst">@include('frontend.dashboard.partials.award-badge-champion', ['p' => 'cardfirst'])</template>
    <template id="h2hTplBadgeThird">@include('frontend.dashboard.partials.award-badge-third', ['p' => 'cardthird'])</template>
    <template id="h2hTplMedalThird">@include('frontend.dashboard.partials.award-badge-third', ['p' => 'medal'])</template>
    <template id="h2hTplCrown">@include('frontend.dashboard.partials.award-crown')</template>
</section>
@include('frontend.dashboard.head-to-head.script')
@endsection
