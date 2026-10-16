@inject('requestData', 'Illuminate\Http\Request')
@extends('frontend.dashboard.layouts.master')
@section('title','پست های ذخیره شده')
@section('body-class','dl-layout')
@section('content')
    @include('frontend.dashboard.partials.feed-card-styles')
    @php($savedType = (int) $requestData->get('type', 0))
    <div class="dl-page dl-saved">
        <div class="dl-title">
            <h4 class="dl-title__text dl-title__text--lg">
                <span class="dl-ico" style="--s:24px;--ico:url('{{ asset('assets/img/icons/dl-save-2.svg') }}')"></span>
                پست های ذخیره شده
            </h4>
            <form action="" method="GET" class="dl-title__tools dl-search">
                <input type="hidden" name="type" value="{{ $savedType }}">
                <button type="button" class="dl-icon-btn" aria-label="جستجو" id="dlSavedSearchBtn">
                    <span class="dl-ico" style="--ico:url('{{ asset('assets/img/icons/dl-search-normal.svg') }}')"></span>
                </button>
                <input type="search" name="s" class="dl-search__input" id="dlSavedSearch" value="{{ $requestData->get('s') }}" placeholder="جستجو" aria-label="جستجو در پست‌های ذخیره شده">
            </form>
        </div>

        <div class="dl-switch" role="tablist">
            <a class="dl-switch__item {{ $savedType === 0 ? 'active' : '' }}" role="tab" href="{{ route('dashboard.blogs.followings', ['type' => 0]) }}">پستهای ذخیره شده بلاگ</a>
            <a class="dl-switch__item {{ $savedType === 1 ? 'active' : '' }}" role="tab" href="{{ route('dashboard.blogs.followings', ['type' => 1]) }}">پست های ذخیره شده کاربران</a>
        </div>

        @if($savedType === 1)
            <div class="dl-feed dash-center-col" id="dlSavedGrid"></div>
        @else
            <div class="dl-grid dl-grid--articles" id="dlSavedGrid"></div>
        @endif
        <div class="dl-pager" id="dlSavedPager"></div>
    </div>

    @include('frontend.dashboard.partials.dl-confirm-modal')
@endsection
@section('script')
    @include('frontend.dashboard.partials.dl-pager-script')
    @if($savedType === 1)
        @include('frontend.dashboard.partials.post-interactions-script')
        @include('frontend.dashboard.partials.audio-player-script')
    @endif
    <script>
        var savedData = {page: 1, type: {{ $savedType }}, s: @json((string) $requestData->get('s', ''))};
        var savedType = '{{ morphName(\App\Models\BlogPost::class) }}';
        var ICON = {
            glass: `{{ asset('assets/img/icons/dl-glass.svg') }}`,
            eye: `{{ asset('assets/img/icons/dl-eye.svg') }}`,
            bookmark: `{{ asset('assets/img/icons/dl-bookmark.svg') }}`
        };

        function esc(v) { return $('<div>').text(v == null ? '' : v).html(); }
        function ico(url, size) { return '<span class="dl-ico" style="--s:' + size + 'px;--ico:url(\'' + url + '\')"></span>'; }

        function cardHtml(b) {
            return '<article class="dl-article">' +
                '<a class="dl-article__thumb" href="' + esc(b.url) + '"><img src="' + esc(b.thumbnail) + '" alt="' + esc(b.title) + '" loading="lazy"></a>' +
                (savedData.type === 0 ? '<button type="button" class="dl-article__save dl-saved-remove" aria-label="حذف از ذخیره شده‌ها" data-id="' + b.id + '" data-title="' + esc(b.title) + '">' + ico(ICON.bookmark, 24) + '</button>' : '') +
                '<div class="dl-article__body"><div class="dl-article__content">' +
                '<div class="dl-article__label">' +
                '<span class="dl-article__cat">' + esc(b.category || 'بدون دسته‌بندی') + '</span>' +
                '<span class="dl-article__read">' + ico(ICON.glass, 16) + '<span>' + esc(b.readingTime) + ' دقیقه</span></span>' +
                '</div>' +
                '<h5 class="dl-article__title"><a href="' + esc(b.url) + '">' + esc(b.title) + '</a></h5>' +
                '</div>' +
                '<div class="dl-article__meta">' +
                '<span class="dl-article__stat">' + esc(b.ago) + '</span>' +
                '<span class="dl-article__stat"><span>' + Number(b.views || 0).toLocaleString('en-US') + '</span>' + ico(ICON.eye, 16) + '</span>' +
                '</div></div></article>';
        }

        function loadSaved() {
            $('.dl-saved').addClass('loading');
            $.ajax({
                url: savedData.type === 1 ? `{{ route('dashboard.posts.saved.ajax') }}` : `{{ route('dashboard.blogs.followings.ajax') }}`,
                type: 'GET',
                data: savedData,
                success: function (response) {
                    if (savedData.type === 1) {
                        if (!response.html) {
                            if (savedData.page > 1) { savedData.page = 1; return loadSaved(); }
                            $('#dlSavedGrid').html('<div class="dl-table__empty">پستی یافت نشد</div>');
                            $('#dlSavedPager').html('');
                        } else {
                            $('#dlSavedGrid').html(response.html);
                            if (window.initAudioPlayers) { window.initAudioPlayers(); }
                            dlPagination('#dlSavedPager', response.currentPage, response.perPage, response.countAll);
                        }
                        $('.dl-saved').removeClass('loading');
                        return;
                    }
                    var list = response.blogs ? Object.values(response.blogs) : [];
                    if (!list.length) {
                        if (savedData.page > 1) { savedData.page = 1; return loadSaved(); }
                        $('#dlSavedGrid').html('<div class="dl-table__empty" style="grid-column:1/-1">پستی یافت نشد</div>');
                        $('#dlSavedPager').html('');
                    } else {
                        $('#dlSavedGrid').html(list.map(cardHtml).join(''));
                        dlPagination('#dlSavedPager', response.currentPage, response.perPage, response.countAll);
                    }
                    $('.dl-saved').removeClass('loading');
                },
                error: function (xhr) {
                    showError(xhr.status);
                    $('.dl-saved').removeClass('loading');
                }
            });
        }

        $(document).ready(loadSaved);

        $(document).on('click', '#dlSavedPager li[data-page]:not(.disabled)', function () {
            savedData.page = $(this).data('page');
            loadSaved();
        });

        $(document).on('click', '.dl-saved-remove', function () {
            var id = $(this).data('id');
            window.dlConfirm({
                text: 'آیا از حذف «' + $(this).data('title') + '» از پست‌های ذخیره شده مطمئنید؟',
                icon: `{{ asset('assets/img/icons/dl-delete.svg') }}`,
                onConfirm: function () {
                    $('.dl-saved').addClass('loading');
                    $.ajax({
                        url: `{{ route('api.unfollow') }}`,
                        type: 'POST',
                        data: {type: savedType, id: id},
                        success: function (response) { showDashToast(response.ok ? 'success' : 'error', response.msg); },
                        error: function (xhr) { showError(xhr.status); },
                        complete: loadSaved
                    });
                }
            });
        });

        // unsaving a post from the feed drops it from this list
        $(document).ajaxSuccess(function (e, xhr, opts) {
            if (savedData.type === 1 && opts.url === `{{ route('api.save') }}` && xhr.responseJSON && xhr.responseJSON.ok) {
                setTimeout(loadSaved, 400);
            }
        });

        $('#dlSavedSearchBtn').on('click', function () {
            var $i = $('#dlSavedSearch');
            if ($i.is(':focus') || !$i.val()) { $i.focus(); } else { $i.closest('form').trigger('submit'); }
        });
    </script>
@endsection
