@inject('requestData', 'Illuminate\Http\Request')
@extends('frontend.dashboard.layouts.master')
@section('title','جوایز من')
@section('body-class','dl-layout dl-wide')
@section('content')
    @php
        $rank = (int) $requestData->get('rank', 0);
        $rankNames = [0 => 'افتخارات من', 1 => 'مقام اول', 2 => 'مقام دوم', 3 => 'مقام سوم'];
        $selectedYear = (int) $requestData->get('year', 0);
        $selectedGame = (int) $requestData->get('game', 0);
    @endphp
    <div class="dl-page dl-awards">
        <div class="dl-surface">
            <div class="dl-title">
                <h4 class="dl-title__text">
                    @if($rank > 0)
                        <a class="dl-title__back" href="{{ route('dashboard.awards') }}" aria-label="بازگشت به همه مقام‌ها">
                            <span class="dl-ico" style="--s:24px;--ico:url('{{ asset('assets/img/icons/dl-arrow-right.svg') }}')"></span>
                        </a>
                    @endif
                    {{ $rankNames[$rank] ?? $rankNames[0] }}
                </h4>
                <div class="dl-title__tools" style="gap:8px">
                    <div class="dl-field">
                        <select id="dlAwardRank" aria-label="مقام">
                            @foreach($rankNames as $value => $name)
                                <option value="{{ $value }}" {{ $rank === $value ? 'selected' : '' }}>{{ $value === 0 ? 'همه مقام ها' : $name }}</option>
                            @endforeach
                        </select>
                        <span class="dl-field__arrow dl-ico" style="--s:24px;--ico:url('{{ asset('assets/img/icons/dl-arrow-down.svg') }}')"></span>
                    </div>
                    <div class="dl-field">
                        <select id="dlAwardYear" aria-label="سال">
                            <option value="0">همه سال ها</option>
                            @foreach($years as $year)
                                <option value="{{ $year }}" {{ $selectedYear === $year ? 'selected' : '' }}>سال {{ $year }}</option>
                            @endforeach
                        </select>
                        <span class="dl-field__arrow dl-ico" style="--s:24px;--ico:url('{{ asset('assets/img/icons/dl-arrow-down.svg') }}')"></span>
                    </div>
                    <div class="dl-field">
                        <select id="dlAwardGame" aria-label="بازی">
                            <option value="0">همه بازی ها</option>
                            @foreach($games as $game)
                                <option value="{{ $game['id'] }}" {{ $selectedGame === $game['id'] ? 'selected' : '' }}>{{ $game['name'] }}</option>
                            @endforeach
                        </select>
                        <span class="dl-field__arrow dl-ico" style="--s:24px;--ico:url('{{ asset('assets/img/icons/dl-arrow-down.svg') }}')"></span>
                    </div>
                    <div class="dl-search">
                        <button type="button" class="dl-icon-btn" aria-label="جستجو" id="dlAwardSearchBtn">
                            <span class="dl-ico" style="--ico:url('{{ asset('assets/img/icons/dl-search-normal.svg') }}')"></span>
                        </button>
                        <input type="search" class="dl-search__input" id="dlAwardSearch" placeholder="نام مسابقه" aria-label="جستجو در مسابقات">
                    </div>
                </div>
            </div>
            <p class="dl-subtitle">افتخارات و مقام‌های کسب شده در مسابقات</p>

            <div class="dl-champion-grid" id="dlAwardGrid"></div>
            <div class="dl-pager" id="dlAwardPager"></div>
        </div>
    </div>
@endsection
@section('script')
    @include('frontend.dashboard.partials.dl-pager-script')
    <script>
        var awardData = {page: 1, type: {{ $rank }}, game: {{ $selectedGame }}, year: {{ $selectedYear }}, q: ''};
        var RANK_NAMES = {1: 'مقام اول', 2: 'مقام دوم', 3: 'مقام سوم'};
        var IMG = '{{ asset('assets/img/icons') }}/';
        var DEFAULT_AVATAR = '{{ asset('assets/img/default.jpg') }}';

        function esc(v) { return $('<div>').text(v == null ? '' : v).html(); }
        function ico(name, size) { return '<span class="dl-ico" style="--s:' + size + 'px;--ico:url(\'' + IMG + name + '\')"></span>'; }
        function layer(cls, file) { return '<span class="l ' + cls + '"><img src="' + IMG + file + '" alt=""></span>'; }

        function badgeHtml() {
            return '<span class="dl-champion__badge" aria-hidden="true">' +
                '<img class="l-bg" src="' + IMG + 'dl-rank-badge-bg.svg" alt="">' +
                layer('l-ribbon', 'dl-rank-badge-ribbon.svg') +
                layer('l-shade', 'dl-rank-badge-shade.svg') +
                layer('l-star', 'dl-rank-badge-star.svg') +
                layer('l-mask', 'dl-rank-badge-mask.svg') +
                layer('l-dot', 'dl-rank-badge-dot.svg') +
                layer('l-line', 'dl-rank-badge-line.svg') +
                '</span>';
        }

        function cardHtml(a) {
            var c = a.competition, place = a.placement;
            var faDigits = {1: '۱', 2: '۲', 3: '۳'};
            return '<article class="dl-champion dl-champion--' + place + '">' +
                '<div class="dl-champion__cover"><img src="' + esc(c.thumbnail) + '" alt="" loading="lazy" onerror="this.style.display=\'none\'"></div>' +
                '<div class="dl-champion__hex"><div class="dl-champion__hex-frame"><img src="' + esc(a.user.avatar) + '" alt="' + esc(a.user.displayName) + '" onerror="this.src=\'' + DEFAULT_AVATAR + '\'"></div>' +
                '<img class="dl-champion__hex-reflect" src="' + IMG + 'dl-rank-reflect.svg" alt=""></div>' +
                '<div class="dl-champion__body">' +
                '<div class="dl-champion__head">' + badgeHtml() + '<h5 class="dl-champion__title">' + esc(RANK_NAMES[place] || 'مقام ' + place) + '</h5></div>' +
                '<p class="dl-champion__game">' + esc(c.game) + '</p>' +
                '<div class="dl-champion__divider"></div>' +
                '<a class="dl-champion__name" href="' + esc(c.url) + '">' + esc(c.title) + '</a>' +
                '</div>' +
                '<div class="dl-champion__rank"><span>رتبه</span><strong>' + (faDigits[place] || place) + '</strong><span>از ' + Number(c.participants).toLocaleString('en-US') + ' شرکت کننده</span></div>' +
                '<div class="dl-champion__actions">' +
                '<a class="dl-champion__results" href="' + esc(c.url) + '">مشاهده نتایج</a>' +
                '<a class="dl-champion__share" href="' + esc(c.url) + '" aria-label="صفحه مسابقه">' + ico('dl-home.svg', 16) + '</a>' +
                '</div></article>';
        }

        function loadAwards() {
            $('.dl-awards .dl-surface').addClass('loading');
            $.ajax({
                url: `{{ route('dashboard.awards.ajax') }}`,
                type: 'GET',
                data: awardData,
                success: function (response) {
                    var result = typeof response === 'string' ? $.parseJSON(response) : response;
                    var list = Object.values(result.awards || {});
                    if (!list.length) {
                        if (awardData.page > 1) { awardData.page = 1; return loadAwards(); }
                        $('#dlAwardGrid').html('<div class="dl-table__empty" style="grid-column:1/-1">مقامی یافت نشد</div>');
                        $('#dlAwardPager').html('');
                    } else {
                        $('#dlAwardGrid').html(list.map(cardHtml).join(''));
                        dlPagination('#dlAwardPager', result.currentPage, result.perPage, result.countAll);
                    }
                    $('.dl-awards .dl-surface').removeClass('loading');
                },
                error: function (xhr) {
                    showError(xhr.status);
                    $('.dl-awards .dl-surface').removeClass('loading');
                }
            });
        }

        $(document).ready(loadAwards);

        $(document).on('click', '#dlAwardPager li[data-page]:not(.disabled)', function () {
            awardData.page = $(this).data('page');
            loadAwards();
        });

        $('#dlAwardRank').on('change', function () {
            var rank = parseInt(this.value, 10);
            window.location.href = '{{ route('dashboard.awards') }}' + (rank ? '?rank=' + rank : '');
        });
        $('#dlAwardGame').on('change', function () { awardData.game = this.value; awardData.page = 1; loadAwards(); });
        $('#dlAwardYear').on('change', function () { awardData.year = this.value; awardData.page = 1; loadAwards(); });

        var awardSearchTimer;
        $('#dlAwardSearch').on('input', function () {
            var v = this.value;
            clearTimeout(awardSearchTimer);
            awardSearchTimer = setTimeout(function () { awardData.q = v; awardData.page = 1; loadAwards(); }, 350);
        });
        $('#dlAwardSearchBtn').on('click', function () { $('#dlAwardSearch').focus(); });
    </script>
@endsection
