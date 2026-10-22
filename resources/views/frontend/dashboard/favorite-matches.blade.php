@inject('requestData', 'Illuminate\Http\Request')
@extends('frontend.dashboard.layouts.master')
@section('title','مسابقات دنبال شده')
@section('body-class','dl-layout')
@section('content')
    <div class="dl-page dl-follow">
        <div class="dl-surface">
            <div class="dl-title">
                <h4 class="dl-title__text dl-title__text--lg">
                    <span class="dl-ico" style="--s:24px;--ico:url('{{ asset('assets/img/icons/dl-heart-tick.svg') }}')"></span>
                    مسابقات دنبال شده
                </h4>
                <div class="dl-title__tools">
                    <button type="button" class="dl-text-btn" id="dlFollowRemoveAll" hidden>
                        <span class="dl-ico" style="color:var(--dl-primary);--s:16px;--ico:url('{{ asset('assets/img/icons/dl-delete.svg') }}')"></span>
                        حذف همه
                    </button>
                    <form action="" method="GET" class="dl-search">
                        <button type="button" class="dl-icon-btn" aria-label="جستجو" id="dlFollowSearchBtn">
                            <span class="dl-ico" style="--ico:url('{{ asset('assets/img/icons/dl-search-normal.svg') }}')"></span>
                        </button>
                        <input type="search" name="s" class="dl-search__input" id="dlFollowSearch" value="{{ $requestData->get('s') }}" placeholder="جستجو" aria-label="جستجو در مسابقات دنبال شده">
                    </form>
                </div>
            </div>

            <div class="dl-grid" id="dlFollowGrid"></div>
            <div class="dl-pager" id="dlFollowPager"></div>
        </div>
    </div>

    @include('frontend.dashboard.partials.dl-confirm-modal')
@endsection
@section('script')
    @include('frontend.dashboard.partials.dl-pager-script')
    <script>
        var followData = {page: 1, status: {{ (int) $requestData->get('status', 0) }}, s: @json((string) $requestData->get('s', ''))};
        var followType = '{{ morphName(\App\Models\Competition\Competition::class) }}';
        var ICON = {
            wifi: `{{ asset('assets/img/icons/dl-wifi.svg') }}`,
            people: `{{ asset('assets/img/icons/dl-people.svg') }}`,
            game: `{{ asset('assets/img/icons/dl-game.svg') }}`,
            del: `{{ asset('assets/img/icons/dl-delete.svg') }}`
        };

        function esc(v) { return $('<div>').text(v == null ? '' : v).html(); }
        function ico(url, size) { return '<span class="dl-ico" style="--s:' + size + 'px;--ico:url(\'' + url + '\')"></span>'; }

        function cardHtml(c) {
            var price = c.price > 0 ? Number(c.price).toLocaleString('en-US') : 'رایگان';
            return '<article class="dl-game">' +
                '<a class="dl-game__cover" href="' + esc(c.url) + '">' +
                '<img src="' + esc(c.thumbnail) + '" alt="' + esc(c.title) + '" loading="lazy" onerror="this.style.display=\'none\'">' +
                '<span class="dl-game__tag">' + (c.isOnline ? ico(ICON.wifi, 12) : '') + (c.isOnline ? 'آنلاین' : 'حضوری') + '</span>' +
                '</a>' +
                '<a class="dl-game__title" href="' + esc(c.url) + '">' + esc(c.title) + '</a>' +
                '<div class="dl-game__info">' +
                '<span class="dl-game__meta dl-game__meta--game">' + ico(ICON.game, 16) + '<span>' + esc(c.game.name) + '</span></span>' +
                '<span class="dl-game__meta dl-game__meta--people"><span>' + c.filledCapacity + '/' + c.capacity + '</span>' + ico(ICON.people, 16) + '</span>' +
                '</div>' +
                '<div class="dl-game__foot">' +
                '<div class="dl-game__row">' +
                '<span class="dl-game__price"><span>' + price + '</span>' + (c.price > 0 ? '<small>تومان</small>' : '') + '</span>' +
                '<span class="dl-game__date">' + esc(c.startAt) + '</span>' +
                '</div>' +
                '<div class="dl-game__divider"></div>' +
                '<div class="dl-game__actions">' +
                '<a class="dl-game__more" href="' + esc(c.url) + '">مشاهده جزئیات</a>' +
                '<button type="button" class="dl-text-btn dl-text-btn--danger dl-follow-remove" data-id="' + c.id + '" data-title="' + esc(c.title) + '">' + ico(ICON.del, 16) + 'حذف</button>' +
                '</div></div></article>';
        }

        function loadFollowings() {
            $('.dl-follow .dl-surface').addClass('loading');
            $.ajax({
                url: `{{ route('dashboard.competitions.followings.ajax') }}`,
                type: 'GET',
                data: followData,
                success: function (response) {
                    var list = response.competitions || [];
                    if (!list.length) {
                        if (followData.page > 1) { followData.page = 1; return loadFollowings(); }
                        $('#dlFollowGrid').html('<div class="dl-table__empty" style="grid-column:1/-1">مسابقه‌ای دنبال نشده است</div>');
                        $('#dlFollowPager').html('');
                        $('#dlFollowRemoveAll').prop('hidden', true);
                    } else {
                        $('#dlFollowGrid').html(list.map(cardHtml).join(''));
                        dlPagination('#dlFollowPager', response.currentPage, response.perPage, response.countAll);
                        $('#dlFollowRemoveAll').prop('hidden', false);
                    }
                    $('.dl-follow .dl-surface').removeClass('loading');
                },
                error: function (xhr) {
                    showError(xhr.status);
                    $('.dl-follow .dl-surface').removeClass('loading');
                }
            });
        }

        function unfollow(payload) {
            $('.dl-follow .dl-surface').addClass('loading');
            $.ajax({
                url: `{{ route('api.unfollow') }}`,
                type: 'POST',
                data: payload,
                success: function (response) { showDashToast(response.ok ? 'success' : 'error', response.msg); },
                error: function (xhr) { showError(xhr.status); },
                complete: loadFollowings
            });
        }

        $(document).ready(loadFollowings);

        $(document).on('click', '#dlFollowPager li[data-page]:not(.disabled)', function () {
            followData.page = $(this).data('page');
            loadFollowings();
        });

        $(document).on('click', '.dl-follow-remove', function () {
            var id = $(this).data('id');
            window.dlConfirm({
                text: 'آیا از حذف «' + $(this).data('title') + '» از لیست مسابقات دنبال شده مطمئنید؟',
                icon: `{{ asset('assets/img/icons/dl-delete.svg') }}`,
                onConfirm: function () { unfollow({type: followType, id: id}); }
            });
        });

        $('#dlFollowRemoveAll').on('click', function () {
            window.dlConfirm({
                text: 'آیا از حذف همه مسابقات از لیست مسابقات دنبال شده مطمئنید؟',
                icon: `{{ asset('assets/img/icons/dl-delete.svg') }}`,
                onConfirm: function () { unfollow({type: followType}); }
            });
        });

        $('#dlFollowSearchBtn').on('click', function () {
            var $i = $('#dlFollowSearch');
            if ($i.is(':focus') || !$i.val()) { $i.focus(); } else { $i.closest('form').trigger('submit'); }
        });
    </script>
@endsection
