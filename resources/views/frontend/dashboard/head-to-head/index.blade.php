@extends('frontend.dashboard.layouts.master', ['user' => auth()->user()])
@section('title', 'Head to Head')
@section('body-class', 'head-to-head-page')

@section('content')
@include('frontend.dashboard.head-to-head.styles')
<section class="h2h" dir="rtl" aria-labelledby="h2h-title" data-art="{{ asset('assets/img/head-to-head') }}/">
    <header class="h2h-heading">
        <a href="{{ route('dashboard.user.profile', auth()->user()->username) }}" aria-label="بازگشت به پروفایل"><img src="{{ asset('assets/img/head-to-head/back.svg') }}" alt=""></a>
        <h1 id="h2h-title" lang="en">Head to Head</h1>
    </header>
    <div class="h2h-lineup"></div>
    <div class="h2h-content" aria-live="polite"></div>
    <dialog aria-labelledby="h2h-picker-title" class="h2h-picker">
        <form method="get" action="{{ route('dashboard.head-to-head') }}">
            <header><button type="button" data-close aria-label="بستن">×</button><h2 id="h2h-picker-title">انتخاب بازیکنان</h2></header>
            <p>بازیکنان را برای مقایسه انتخاب کنید.</p>
            <label>جستجوی بازیکن
                <input type="search" maxlength="100" placeholder="نام یا نام کاربری" autocomplete="off">
            </label>
            <small role="status" data-search-status></small>
            <div class="h2h-fields"></div>
            <button class="h2h-primary" type="submit">ثبت</button>
        </form>
    </dialog>
</section>
@include('frontend.dashboard.head-to-head.script')
@endsection
