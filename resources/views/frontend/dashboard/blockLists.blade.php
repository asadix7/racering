@extends('frontend.dashboard.layouts.master')
@section('title','بلاک لیست')
@section('body-class','dl-layout dl-wide')
@section('content')
    <div class="dl-page">
        <div class="dl-surface">
            <div class="dl-title">
                <h4 class="dl-title__text">بلاک لیست من</h4>
                <div class="dl-title__tools">
                    <button type="button" class="dl-icon-btn" aria-label="جستجو" id="dlBlockSearchBtn">
                        <span class="dl-ico" style="--ico:url('{{ asset('assets/img/icons/dl-search-normal.svg') }}')"></span>
                    </button>
                    <input type="search" class="dl-search__input" id="dlBlockSearch" placeholder="جستجو" aria-label="جستجو در بلاک لیست">
                </div>
            </div>

            <div class="dl-table">
                <div class="dl-table__head">
                    <div class="dl-table__cell dl-table__cell--grow">نام کاربر</div>
                    <div class="dl-table__cell dl-table__cell--date">تاریخ بلاک</div>
                    <div class="dl-table__cell">عملیات</div>
                </div>

                @forelse($lists as $blockUser)
                    @if(!$loop->first)<div class="dl-table__line"></div>@endif
                    <div class="dl-table__row" data-name="{{ $blockUser->displayName }} {{ $blockUser->username }}">
                        <div class="dl-table__cell dl-table__cell--grow">
                            <a class="dl-table__user" href="{{ route('users.profile', $blockUser->username) }}">
                                <img src="{{ $blockUser->avatar() }}" alt="{{ $blockUser->displayName }}" onerror="this.src='/assets/img/default.jpg'">
                                <span>{{ $blockUser->displayName }}</span>
                            </a>
                        </div>
                        <div class="dl-table__cell dl-table__cell--date">{{ Pdate($blockUser->pivot->created_at) }}</div>
                        <div class="dl-table__cell">
                            <button type="button" class="dl-btn dl-btn--primary dl-unblock"
                                    data-href="{{ route('unblock.user', $blockUser->id) }}"
                                    data-name="{{ $blockUser->displayName }}">حذف از لیست</button>
                        </div>
                    </div>
                @empty
                    <div class="dl-table__empty">کاربری در بلاک لیست شما نیست</div>
                @endforelse
            </div>

            <div class="dl-pager">
                <x-pagination :paginator="$lists" compact />
            </div>
        </div>
    </div>

    @include('frontend.dashboard.partials.dl-confirm-modal')
@endsection
@section('script')
    <script>
        $(document).on('click', '.dl-unblock', function () {
            var href = $(this).data('href');
            window.dlConfirm({
                text: 'آیا از خارج کردن ' + $(this).data('name') + ' از بلاک لیست مطمئنید؟',
                onConfirm: function () { window.location.href = href; }
            });
        });

        // client-side filter of the rows on the current page
        $('#dlBlockSearchBtn').on('click', function () { $('#dlBlockSearch').focus(); });
        $('#dlBlockSearch').on('input', function () {
            var q = this.value.trim().toLowerCase();
            $('.dl-table__row').each(function () {
                var hit = !q || String($(this).data('name')).toLowerCase().indexOf(q) !== -1;
                $(this).toggle(hit).prev('.dl-table__line').toggle(hit);
            });
        });
    </script>
@endsection
