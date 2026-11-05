@inject('requestData', 'Illuminate\Http\Request')
@extends('frontend.dashboard.layouts.master')
@section('title','دوستان من')
@section('body-class','dl-layout dl-wide')
@section('content')
    @php $type = (int) $requestData->get('type', 0); @endphp
    <div class="dl-page dl-friends">
        <div class="dl-title">
            <h4 class="dl-title__text dl-friends__title">
                <span class="dl-ico" style="--s:24px;--ico:url('{{ asset('assets/img/icons/dl-profile-2user.svg') }}')"></span>
                دوستان من
            </h4>
            <form class="dl-search" id="dlFriendSearchForm">
                <input type="search" class="dl-search__input" id="dlFriendSearch" name="s" value="{{ $requestData->get('s', '') }}" placeholder="جستجو" aria-label="جستجو در دوستان">
                <button type="submit" class="dl-icon-btn" aria-label="جستجو" id="dlFriendSearchBtn">
                    <span class="dl-ico" style="--ico:url('{{ asset('assets/img/icons/dl-search-normal.svg') }}')"></span>
                </button>
            </form>
        </div>

        <div class="dl-switch" role="tablist">
            <a class="dl-switch__item {{ $type === 0 ? 'active' : '' }}" href="{{ route('dashboard.followings', ['type' => 0]) }}" role="tab" aria-selected="{{ $type === 0 ? 'true' : 'false' }}">دنبال شوندگان <span class="dl-switch__count" data-count="0">({{ number_format($counts[0]) }})</span></a>
            <a class="dl-switch__item {{ $type === 1 ? 'active' : '' }}" href="{{ route('dashboard.followings', ['type' => 1]) }}" role="tab" aria-selected="{{ $type === 1 ? 'true' : 'false' }}">دنبال کنندگان <span class="dl-switch__count" data-count="1">({{ number_format($counts[1]) }})</span></a>
        </div>

        <div class="dl-friends__body" id="dlFriendBody">
            <div class="dl-friends__loader" id="dlFriendLoader" hidden><span class="dl-friends__spinner"></span></div>
            <div class="dl-friends__grid" id="dlFriendGrid"></div>
            <div class="dl-table__empty" id="dlFriendEmpty" hidden>{{ $type === 1 ? 'کسی شما را دنبال نمی کند' : 'کسی را دنبال نکرده اید' }}</div>
            <div class="dl-pager" id="dlFriendPager"></div>
        </div>
    </div>

    @include('frontend.dashboard.partials.dl-confirm-modal')
@endsection
@section('script')
    @include('frontend.dashboard.partials.dl-pager-script')
    <script>
        var friendData = {page: 1, type: {{ $type }}, s: @json($requestData->get('s', ''))};

        var emptyTexts = {
            0: 'کسی را دنبال نکرده اید',
            1: 'کسی شما را دنبال نمی کند',
            search: 'کاربری که جستجو کردید یافت نشد'
        };

        function loadFriends() {
            var $body = $('#dlFriendBody').addClass('loading');
            $('#dlFriendLoader').prop('hidden', false);
            $('#dlFriendEmpty').prop('hidden', true);
            $.ajax({
                url: `{{ route('dashboard.followings.ajax') }}`,
                type: 'GET',
                data: friendData,
                success: function (response) {
                    // the last card of a page was removed: step back a page
                    if (!response.html && friendData.page > 1) {
                        friendData.page--;
                        return loadFriends();
                    }
                    $('#dlFriendGrid').html(response.html);
                    $('#dlFriendEmpty').text(friendData.s ? emptyTexts.search : emptyTexts[friendData.type]).prop('hidden', !!response.html);
                    if (response.counts) {
                        $.each(response.counts, function (key, count) {
                            $('.dl-switch__count[data-count=' + key + ']').text('(' + Number(count).toLocaleString('en-US') + ')');
                        });
                    }
                    window.dlPagination('#dlFriendPager', response.currentPage, response.perPage, response.countAll);
                },
                error: function (xhr) { showError(xhr.status); },
                complete: function () {
                    $body.removeClass('loading');
                    $('#dlFriendLoader').prop('hidden', true);
                }
            });
        }

        function friendAction(url, data) {
            data._token = $('meta[name=csrf-token]').attr('content');
            $.post(url, data, function (response) {
                showDashToast(response.ok ? 'success' : 'error', response.msg);
                if (response.ok) loadFriends();
            }).fail(function (xhr) { showError(xhr.status); });
        }

        $(function () { loadFriends(); });

        $(document).on('click', '#dlFriendPager li[data-page]:not(.disabled)', function () {
            friendData.page = $(this).data('page');
            loadFriends();
        }).on('click', '.dl-friend-unfollow', function () {
            var data = {type: $(this).data('type'), id: $(this).data('id')};
            window.dlConfirm({
                text: 'آیا از لغو دنبال کردن ' + $(this).data('name') + ' مطمئنید؟',
                onConfirm: function () { friendAction(`{{ route('api.unfollow') }}`, data); }
            });
        }).on('click', '.dl-friend-remove', function () {
            var data = {id: $(this).data('id')};
            window.dlConfirm({
                text: 'آیا از حذف ' + $(this).data('name') + ' از دنبال شونده ها مطمئنید؟',
                onConfirm: function () { friendAction(`{{ route('dashboard.followers.remove') }}`, data); }
            });
        });

        // first click opens the search field, the next one (or Enter) searches
        $('#dlFriendSearchForm').on('submit', function (e) {
            e.preventDefault();
            var $input = $('#dlFriendSearch');
            if (!$(this).hasClass('is-open') && !$input.val()) {
                $(this).addClass('is-open');
                return $input.trigger('focus');
            }
            friendData.s = $input.val().trim();
            friendData.page = 1;
            loadFriends();
        });
    </script>
@endsection
