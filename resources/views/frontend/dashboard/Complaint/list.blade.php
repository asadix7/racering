@extends('frontend.dashboard.layouts.master')
@section('title','اعتراض ها')
@section('body-class','dl-layout dl-wide')
@section('content')
    @php
        // tab labels follow the Figma copy; values are App\Enums\ComplaintStatus
        $tabs = [
            0 => 'در حال بررسی',
            1 => 'تایید شده',
            2 => 'رد شده',
            3 => 'درخواست بررسی توسط ادمین',
            4 => 'رد شده توسط ادمین',
            5 => 'تایید شده توسط ادمین',
        ];
    @endphp
    <div class="cmp-card" id="cmp-card" data-ajax-url="{{ route('dashboard.complaints.ajax') }}">
        <div class="cmp-card__head">
            <div class="cmp-card__title-wrap">
                <button type="button" class="cmp-card__menu" aria-label="فیلتر وضعیت" aria-expanded="false">
                    <span class="cmp-card__menu-icon"></span>
                </button>
                <h1 class="cmp-card__title">اعتراضات</h1>
            </div>
            <form class="support-search" id="cmp-search-form" action="{{ route('dashboard.complaints') }}" method="GET">
                <input type="text" name="s" class="support-search__input" id="cmp-search-input" placeholder="جستجو" autocomplete="off" value="{{ request('s') }}">
                <button type="submit" class="support-search__btn" aria-label="جستجو"></button>
            </form>
        </div>

        <div class="cmp-switch" role="tablist">
            <button type="button" class="cmp-switch__item is-active" role="tab" data-status="">همه</button>
            @foreach($tabs as $value => $label)
                <button type="button" class="cmp-switch__item" role="tab" data-status="{{ $value }}">{{ $label }}</button>
            @endforeach
        </div>

        <div class="support-table cmp-table">
            <div class="support-table__header">
                <div class="support-table__cell cmp-table__cell--competition">مسابقه</div>
                <div class="support-table__cell cmp-table__cell--requester">درخواست کننده</div>
                <div class="support-table__cell cmp-table__cell--players">بازیکنان و نتیجه بازی</div>
                <div class="support-table__cell cmp-table__cell--date">بروزرسانی</div>
                <div class="support-table__cell cmp-table__cell--status">وضعیت</div>
                <div class="support-table__cell cmp-table__cell--actions">عملیات</div>
            </div>
            <div class="support-table__body" id="cmp-table-body"></div>
        </div>
        <div class="support-pagination" id="cmp-pagination"></div>
    </div>

    {{-- Mobile: row details open in a bottom sheet --}}
    <div class="cmp-sheet" id="cmp-sheet" aria-hidden="true">
        <div class="cmp-sheet__panel" role="dialog" aria-modal="true" aria-labelledby="cmp-sheet-title">
            <span class="cmp-sheet__handle" aria-hidden="true"></span>
            <h2 class="cmp-sheet__title" id="cmp-sheet-title">جزئیات</h2>
            <div class="cmp-sheet__table">
                <div class="cmp-sheet__labels">
                    <span>نام مسابقه</span>
                    <span>بازی</span>
                    <span>درخواست کننده</span>
                    <span>نتیجه بازی</span>
                    <span>بروزرسانی</span>
                    <span>وضعیت</span>
                    <span>عملیات</span>
                </div>
                <div class="cmp-sheet__values" id="cmp-sheet-values"></div>
            </div>
        </div>
    </div>
@endsection
