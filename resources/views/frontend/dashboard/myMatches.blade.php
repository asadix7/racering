@inject('requestData', 'Illuminate\Http\Request')
@extends('frontend.dashboard.layouts.master')
@section('title','برنامه بازی های من')
@section('body-class','dl-layout dl-wide')
@section('content')
    <div class="cmp-card mt-card" id="mt-card"
         data-ajax-url="{{ route('dashboard.matches.ajax') }}"
         data-time-url="{{ route('dashboard.matches.action', ['competition_id' => '__ID__']) }}"
         data-result-url="{{ route('dashboard.competitions.action', '__ID__') }}"
         data-respond-url="{{ route('dashboard.matches.respond') }}"
         data-match-id="{{ $requestData->get('matchId', 0) }}"
         data-user-id="{{ $user->id }}"
         data-status="{{ (int) $requestData->get('status', 0) }}">
        <div class="cmp-card__head">
            <div class="cmp-card__title-wrap">
                <button type="button" class="cmp-card__menu" aria-label="نوع مسابقه" aria-expanded="true">
                    <span class="cmp-card__menu-icon"></span>
                </button>
                <h1 class="cmp-card__title">برنامه بازی‌های من</h1>
            </div>
            <form class="support-search" id="mt-search-form" action="{{ route('dashboard.matches') }}" method="GET">
                <input type="text" name="s" class="support-search__input" id="mt-search-input" placeholder="جستجو" autocomplete="off" value="{{ $requestData->get('s') }}">
                <button type="submit" class="support-search__btn" aria-label="جستجو"></button>
            </form>
        </div>

        <div class="cmp-switch is-open" role="tablist">
            <button type="button" class="cmp-switch__item {{ (int) $requestData->get('type', 0) === 0 ? 'is-active' : '' }}" role="tab" data-type="0">همه</button>
            @foreach(config('app.competitionTypesSlug') as $type)
                <button type="button" class="cmp-switch__item {{ (int) $requestData->get('type', 0) === $type['type_id'] ? 'is-active' : '' }}" role="tab" data-type="{{ $type['type_id'] }}">{{ trim($type['name']) }}</button>
            @endforeach
        </div>

        <div class="cmp-switch mt-status" role="tablist" aria-label="وضعیت بازی">
            @foreach([0 => 'همه بازی‌ها', \App\Enums\MatchStatus::SCHEDULE_PENDING->value => 'در انتظار زمانبندی', \App\Enums\MatchStatus::RESULT_PENDING->value => 'در انتظار ثبت نتیجه', \App\Enums\MatchStatus::FINISHED->value => 'پایان یافته'] as $statusId => $statusName)
                <button type="button" class="cmp-switch__item {{ (int) $requestData->get('status', 0) === $statusId ? 'is-active' : '' }}" role="tab" data-status="{{ $statusId }}">{{ $statusName }}</button>
            @endforeach
        </div>

        <div class="support-table cmp-table mt-table">
            <div class="support-table__header">
                <div class="support-table__cell mt-table__cell--competition"><span class="mt-desktop">مسابقه</span><span class="mt-mobile">نام مسابقه</span></div>
                <div class="support-table__cell mt-table__cell--players">بازیکنان و نتیجه</div>
                <div class="support-table__cell mt-table__cell--deadline">آخرین زمان اعلام نتیجه</div>
                <div class="support-table__cell mt-table__cell--time">زمان بازی</div>
                <div class="support-table__cell mt-table__cell--result">ثبت نتیجه</div>
                <div class="support-table__cell mt-table__cell--complaint">اعتراض</div>
                <div class="support-table__cell mt-table__cell--more">عملیات</div>
            </div>
            <div class="support-table__body" id="mt-table-body"></div>
        </div>
        <div class="support-pagination" id="mt-pagination"></div>
    </div>

    {{-- Mobile: row details open in a bottom sheet --}}
    <div class="cmp-sheet mt-sheet" id="mt-sheet" aria-hidden="true">
        <div class="cmp-sheet__panel" role="dialog" aria-modal="true" aria-labelledby="mt-sheet-title">
            <span class="cmp-sheet__handle" aria-hidden="true"></span>
            <h2 class="cmp-sheet__title" id="mt-sheet-title">جزییات</h2>
            <div class="cmp-sheet__table">
                <div class="cmp-sheet__labels">
                    <span>نام مسابقه</span>
                    <span>بازی</span>
                    <span>نتیجه</span>
                    <span>آخرین زمان اعلام نتیجه</span>
                    <span>وضعیت</span>
                    <span>زمان بازی</span>
                    <span>ثبت نتیجه</span>
                    <span>اعتراض</span>
                </div>
                <div class="cmp-sheet__values" id="mt-sheet-values"></div>
            </div>
        </div>
    </div>

    {{-- Set time / set result: content is rendered per match by matches.js --}}
    <div class="support-modal-overlay mt-overlay" id="mt-modal" aria-hidden="true">
        <div class="support-modal mt-modal" role="dialog" aria-modal="true" aria-labelledby="mt-modal-title">
            <div class="support-modal__header">
                <h2 class="support-modal__title" id="mt-modal-title"></h2>
                <button type="button" class="support-modal__close" data-mt-close aria-label="بستن"></button>
            </div>
            <div class="support-modal__body mt-modal__body" id="mt-modal-body"></div>
        </div>
    </div>

    {{-- Picked time is after this step's deadline --}}
    <div class="support-modal-overlay mt-overlay mt-overlay--alert" id="mt-alert" aria-hidden="true">
        <div class="support-modal mt-modal mt-modal--alert" role="alertdialog" aria-modal="true" aria-labelledby="mt-alert-text">
            <div class="support-modal__header">
                <span class="support-modal__title"></span>
                <button type="button" class="support-modal__close" data-mt-close aria-label="بستن"></button>
            </div>
            <div class="support-modal__body mt-alert__body">
                <span class="mt-alert__icon" aria-hidden="true"></span>
                <p class="mt-alert__text" id="mt-alert-text"></p>
                <button type="button" class="mt-btn mt-btn--glass" data-mt-close>باشه</button>
            </div>
        </div>
    </div>
@endsection
