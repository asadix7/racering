@inject('requestData', 'Illuminate\Http\Request')
@extends('frontend.dashboard.layouts.master')
@section('title','محرومیت ها')
@section('body-class','dl-layout dl-wide')
@section('content')
    @php($banType = (int) $requestData->get('type', 0))
    <div class="dl-page dl-bans">
        <div class="dl-surface">
            <div class="dl-title">
                <h4 class="dl-title__text">لیست محرومان</h4>
                <form action="" method="GET" class="dl-title__tools dl-search">
                    <input type="hidden" name="type" value="{{ $banType }}">
                    <button type="button" class="dl-icon-btn" aria-label="جستجو" id="dlBanSearchBtn">
                        <span class="dl-ico" style="--ico:url('{{ asset('assets/img/icons/dl-search-normal.svg') }}')"></span>
                    </button>
                    <input type="search" name="s" class="dl-search__input" id="dlBanSearch" value="{{ $requestData->get('s') }}" placeholder="جستجو" aria-label="جستجو در لیست محرومان">
                </form>
            </div>

            <div class="dl-switch" role="tablist">
                <a class="dl-switch__item {{ $banType === 0 ? 'active' : '' }}" role="tab" href="{{ route('dashboard.banUsers', ['type' => 0]) }}">محروم کردید</a>
                <a class="dl-switch__item {{ $banType === 1 ? 'active' : '' }}" role="tab" href="{{ route('dashboard.banUsers', ['type' => 1]) }}">محروم شدید توسط</a>
            </div>

            <div class="dl-table">
                <div class="dl-table__head">
                    <div class="dl-table__cell dl-table__cell--grow">نام کاربر</div>
                    <div class="dl-table__cell dl-table__cell--date">تاریخ پایان محرومیت</div>
                    @if($banType === 0)
                        <div class="dl-table__cell">عملیات</div>
                    @endif
                </div>
                <div class="dl-table__body" id="dlBanRows"></div>
            </div>

            <div class="dl-pager" id="dlBanPager"></div>
        </div>
    </div>

    @include('frontend.dashboard.partials.dl-confirm-modal')
@endsection
@section('script')
    @include('frontend.dashboard.partials.dl-pager-script')
    <script>
        var banData = {page: 1, type: {{ $banType }}, s: @json((string) $requestData->get('s', ''))};
        var banHasActions = {{ $banType === 0 ? 'true' : 'false' }};

        function dlEsc(v) {
            return $('<div>').text(v == null ? '' : v).html();
        }

        function loadBans() {
            $('.dl-bans .dl-surface').addClass('loading');
            $.ajax({
                url: `{{ route('dashboard.banUsers.ajax') }}`,
                type: 'GET',
                data: banData,
                success: function (response) {
                    var html = '';
                    (response.users || []).forEach(function (user, i) {
                        if (i) html += '<div class="dl-table__line"></div>';
                        html += '<div class="dl-table__row">' +
                            '<div class="dl-table__cell dl-table__cell--grow">' +
                            '<a class="dl-table__user dl-table__user--fixed" href="' + dlEsc(user.url) + '">' +
                            '<img src="' + dlEsc(user.avatar) + '" alt="' + dlEsc(user.displayName) + '" onerror="this.src=\'/assets/img/default.jpg\'">' +
                            '<span>' + dlEsc(user.displayName) + '</span></a>' +
                            (user.reason ? '<span class="dl-table__reason" title="' + dlEsc(user.reason) + '">دلیل محرومیت: ' + dlEsc(user.reason) + '</span>' : '') +
                            '</div>' +
                            '<div class="dl-table__cell dl-table__cell--date">' + dlEsc(user.date) + '</div>' +
                            (banHasActions ?
                                '<div class="dl-table__cell">' + (user.removeLink ?
                                    '<button type="button" class="dl-btn dl-btn--primary dl-unban" data-href="' + dlEsc(user.removeLink) + '" data-name="' + dlEsc(user.displayName) + '">حذف از لیست</button>' : '') +
                                '</div>' : '') +
                            '</div>';
                    });

                    if (!html) {
                        if (banData.page > 1) { banData.page = 1; return loadBans(); }
                        html = '<div class="dl-table__empty">موردی یافت نشد</div>';
                        $('#dlBanPager').html('');
                    } else {
                        dlPagination('#dlBanPager', response.currentPage, response.perPage, response.countAll);
                    }
                    $('#dlBanRows').html(html);
                    $('.dl-bans .dl-surface').removeClass('loading');
                },
                error: function (xhr) {
                    showError(xhr.status);
                    $('.dl-bans .dl-surface').removeClass('loading');
                }
            });
        }

        $(document).ready(loadBans);

        $(document).on('click', '#dlBanPager li[data-page]:not(.disabled)', function () {
            banData.page = $(this).data('page');
            loadBans();
        });

        $(document).on('click', '.dl-unban', function () {
            var href = $(this).data('href');
            window.dlConfirm({
                text: 'آیا از خارج کردن ' + $(this).data('name') + ' از لیست محروم‌ها مطمئنید؟',
                onConfirm: function () { window.location.href = href; }
            });
        });

        $('#dlBanSearchBtn').on('click', function () {
            var $i = $('#dlBanSearch');
            if ($i.is(':focus') || !$i.val()) { $i.focus(); } else { $i.closest('form').trigger('submit'); }
        });
    </script>
@endsection
