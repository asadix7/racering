@inject('requestData', 'Illuminate\Http\Request')
@extends('frontend.dashboard.layouts.master')
@section('title','جوایز من')
@section('body-class','dl-layout dl-wide')
@section('content')
    @php
        $rank = (int) $requestData->get('rank', 0);
        $rankNames = [0 => 'جوایز من', 1 => 'قهرمانی', 2 => 'مقام دوم', 3 => 'مقام سوم'];
        $selectedYear = (int) $requestData->get('year', 0);
        $selectedGame = (int) $requestData->get('game', 0);
    @endphp
    <div class="dl-page dl-awards">
        <div class="dl-surface">
            <div class="dl-awards__head">
                <h4 class="dl-title__text dl-awards__title">
                    @if($rank > 0)
                        <a class="dl-title__back" href="{{ route('dashboard.awards') }}" aria-label="بازگشت به همه مقام‌ها">
                            <span class="dl-ico" style="--s:24px;--ico:url('{{ asset('assets/img/icons/dl-arrow-right.svg') }}')"></span>
                        </a>
                    @else
                        <span class="dl-awards__trophy" aria-hidden="true"><img src="{{ asset('assets/img/icons/dl-trophy.svg') }}" alt=""></span>
                    @endif
                    {{ $rankNames[$rank] ?? $rankNames[0] }}
                </h4>
                <div class="dl-awards__filters">
                    <div class="dl-field">
                        <select id="dlAwardYear" aria-label="سال">
                            <option value="0">همه سال ها</option>
                            @foreach($years as $year)
                                <option value="{{ $year }}" {{ $selectedYear === $year ? 'selected' : '' }}>سال {{ $year }}</option>
                            @endforeach
                        </select>
                        <span class="dl-field__arrow dl-ico" style="--s:24px;--ico:url('{{ asset('assets/img/icons/dl-arrow-down.svg') }}')"></span>
                    </div>
                    @if($rank === 0)
                        <div class="dl-field">
                            <select id="dlAwardRank" aria-label="مقام">
                                <option value="0">همه افتخارات</option>
                                @foreach([1, 2, 3] as $value)
                                    <option value="{{ $value }}">{{ $rankNames[$value] }}</option>
                                @endforeach
                            </select>
                            <span class="dl-field__arrow dl-ico" style="--s:24px;--ico:url('{{ asset('assets/img/icons/dl-arrow-down.svg') }}')"></span>
                        </div>
                    @endif
                    <div class="dl-field">
                        <select id="dlAwardGame" aria-label="بازی">
                            <option value="0">همه بازی ها</option>
                            @foreach($games as $game)
                                <option value="{{ $game['id'] }}" {{ $selectedGame === $game['id'] ? 'selected' : '' }}>{{ $game['name'] }}</option>
                            @endforeach
                        </select>
                        <span class="dl-field__arrow dl-ico" style="--s:24px;--ico:url('{{ asset('assets/img/icons/dl-arrow-down.svg') }}')"></span>
                    </div>
                </div>
                <div class="dl-search dl-awards__search">
                    <button type="button" class="dl-icon-btn" aria-label="جستجو" id="dlAwardSearchBtn">
                        <span class="dl-ico" style="--ico:url('{{ asset('assets/img/icons/dl-search-normal.svg') }}')"></span>
                    </button>
                    <input type="search" class="dl-search__input" id="dlAwardSearch" placeholder="نام بازی یا مسابقه" aria-label="جستجو بر اساس نام بازی یا مسابقه">
                </div>
                <p class="dl-subtitle dl-awards__sub">افتخارات و مقام‌های کسب شده در مسابقات</p>
            </div>

            <div class="dl-chips" id="dlAwardChips" hidden></div>
            @if($rank === 0)
                @php
                    $fa = fn ($v) => convert2persian($v);
                    $badgeTiles = [
                        ['key' => 'competitions', 'label' => 'کل مسابقات', 'cls' => 'total'],
                        ['key' => 'first', 'label' => 'قهرمانی', 'img' => 'badge-champion.png', 'cls' => 'first'],
                        ['key' => 'second', 'label' => 'مقام دوم', 'img' => 'badge-second.png', 'cls' => 'second'],
                        ['key' => 'third', 'label' => 'مقام سوم', 'img' => 'badge-third.png', 'cls' => 'third'],
                    ];
                    $summaryRows = [
                        'نرخ برد'       => $fa($stats['winRate']) . ' درصد',
                        'کل برد ها'     => $fa($stats['wins']),
                        'کل باخت'       => $fa($stats['losses']),
                        'میانگین رتبه'  => $stats['avgRank'] !== null ? $fa($stats['avgRank']) : '—',
                        'بیشترین بازی'  => $stats['topGame'] ?: '—',
                        'آخرین مسابقه'  => $stats['lastMatch'] ? $fa($stats['lastMatch']) : '—',
                    ];
                @endphp
                <div class="dl-awards__body dl-awards__overview" id="dlAwardOverview">
                    <div class="dl-awards__stats">
                        <div class="dl-awards__badges">
                            @foreach($badgeTiles as $tile)
                                <div class="dl-awards__badge dl-awards__badge--{{ $tile['cls'] }}">
                                    <span class="dl-awards__badge-img">
                                        @if($tile['cls'] === 'first')
                                            @include('frontend.dashboard.partials.award-badge-champion')
                                        @elseif($tile['cls'] === 'second')
                                            @include('frontend.dashboard.partials.award-badge-second')
                                        @elseif($tile['cls'] === 'third')
                                            @include('frontend.dashboard.partials.award-badge-third')
                                        @else
                                            <span class="dl-awards__total-badge">
                                                <img src="{{ asset('assets/img/icons/dl-badge-total-blob.svg') }}" alt="">
                                                <img class="shield" src="{{ asset('assets/img/awards/badge-total-shield.png') }}" alt="">
                                            </span>
                                        @endif
                                    </span>
                                    <div class="dl-awards__badge-text">
                                        <strong>{{ $fa($stats[$tile['key']]) }}</strong>
                                        <span>{{ $tile['label'] }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <aside class="dl-awards__summary">
                            <dl class="dl-awards__summary-card">
                                @foreach($summaryRows as $label => $value)
                                    <div class="dl-awards__summary-row">
                                        <dt>{{ $label }}</dt>
                                        <dd>{{ $value }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </aside>
                    </div>

                    <section class="dl-awards__sec" data-type="1" hidden>
                        <div class="dl-awards__sec-title"><h3>آخرین قهرمانی ها</h3></div>
                        <div class="dl-champion-grid"></div>
                        <a class="dl-awards__more" href="{{ route('dashboard.awards', ['rank' => 1]) }}" hidden>مشاهده همه</a>
                    </section>

                    <div class="dl-awards__banner">
                        <div class="dl-awards__banner-in">
                            <a class="dl-btn dl-btn--primary dl-awards__banner-btn" href="{{ route('competitions') }}">
                                <span class="dl-awards__banner-emoji" aria-hidden="true">🚀</span>
                                <span>مشاهده مسابقات</span>
                            </a>
                            <img class="dl-awards__banner-img" src="{{ asset('assets/img/awards/banner-kirby.png') }}" alt="" loading="lazy">
                            <div class="dl-awards__banner-text">
                                <p class="dl-awards__banner-title">مسیر افتخار شما ادامه دارد</p>
                                <p class="dl-awards__banner-sub">هر مسابقه یک قدم به قهرمانی نزدیک‌تر</p>
                            </div>
                        </div>
                    </div>

                    <section class="dl-awards__sec" data-type="2" hidden>
                        <div class="dl-awards__sec-title"><h3>مقام دوم</h3></div>
                        <div class="dl-champion-grid"></div>
                        <a class="dl-awards__more" href="{{ route('dashboard.awards', ['rank' => 2]) }}" hidden>مشاهده همه</a>
                    </section>

                    <section class="dl-awards__sec" data-type="3" hidden>
                        <div class="dl-awards__sec-title"><h3>مقام سوم</h3></div>
                        <div class="dl-champion-grid"></div>
                        <a class="dl-awards__more" href="{{ route('dashboard.awards', ['rank' => 3]) }}" hidden>مشاهده همه</a>
                    </section>
                </div>
            @endif

            {{-- Per-rank art for the champion cards (cloned by cardHtml) --}}
            <template id="dlTplBadgeFirst">@include('frontend.dashboard.partials.award-badge-champion', ['p' => 'cardfirst'])</template>
            <template id="dlTplBadgeThird">@include('frontend.dashboard.partials.award-badge-third', ['p' => 'cardthird'])</template>
            <template id="dlTplMedalThird">@include('frontend.dashboard.partials.award-badge-third', ['p' => 'medal'])</template>
            <template id="dlTplCrown">@include('frontend.dashboard.partials.award-crown')</template>

            <div class="dl-awards__body dl-awards__list" id="dlAwardList"{{ $rank === 0 ? ' hidden' : '' }}>
                <div class="dl-champion-grid" id="dlAwardGrid"></div>
                <div class="dl-pager" id="dlAwardPager"></div>
            </div>
        </div>
    </div>
@endsection
@section('script')
    @include('frontend.dashboard.partials.dl-pager-script')
    <script>
        var awardData = {page: 1, type: {{ $rank }}, game: {{ $selectedGame }}, year: {{ $selectedYear }}, q: ''};
        var RANK_NAMES = {1: 'قهرمانی', 2: 'مقام دوم', 3: 'مقام سوم'};
        var IMG = '{{ asset('assets/img/icons') }}/';
        var DEFAULT_AVATAR = '{{ asset('assets/img/default.jpg') }}';

        function esc(v) { return $('<div>').text(v == null ? '' : v).html(); }
        function ico(name, size) { return '<span class="dl-ico" style="--s:' + size + 'px;--ico:url(\'' + IMG + name + '\')"></span>'; }
        function layer(cls, file) { return '<span class="l ' + cls + '"><img src="' + IMG + file + '" alt=""></span>'; }

        function badgeHtml() {
            return '<span class="dl-champion__badge" aria-hidden="true">' +
                '<img class="l-bg th-d" src="' + IMG + 'dl-rank-badge-bg.svg" alt="">' +
                '<img class="l-bg th-l" src="' + IMG + 'dl-rank-badge-bg-light.svg" alt="">' +
                layer('l-ribbon', 'dl-rank-badge-ribbon.svg') +
                layer('l-shade', 'dl-rank-badge-shade.svg') +
                layer('l-star', 'dl-rank-badge-star.svg') +
                layer('l-mask', 'dl-rank-badge-mask.svg') +
                layer('l-dot', 'dl-rank-badge-dot.svg') +
                layer('l-line', 'dl-rank-badge-line.svg') +
                '</span>';
        }

        function tpl(id) { return document.getElementById(id).innerHTML; }

        // 1st/3rd use the scaled SVG medals, 2nd keeps the layered silver badge
        function titleBadge(place) {
            if (place === 2) { return badgeHtml(); }
            return '<span class="dl-champion__badge dl-champion__badge--scaled">' + tpl(place === 1 ? 'dlTplBadgeFirst' : 'dlTplBadgeThird') + '</span>';
        }

        function cardHtml(a) {
            var c = a.competition, place = a.placement;
            var faDigits = {1: '۱', 2: '۲', 3: '۳'};
            // 1st place ("latest champions") lists game + title above the divider; 2nd/3rd put the divider between them
            var name = '<a class="dl-champion__name" href="' + esc(c.url) + '">' + esc(c.title) + '</a>';
            var game = '<p class="dl-champion__game">' + esc(c.game) + '</p>';
            var divider = '<div class="dl-champion__divider"></div>';
            var info = place === 1 ? game + name + divider : game + divider + name;
            return '<article class="dl-champion dl-champion--' + place + '">' +
                '<div class="dl-champion__cover"><img src="' + esc(c.thumbnail) + '" alt="" loading="lazy" onerror="this.style.display=\'none\'"></div>' +
                '<div class="dl-champion__hex"><div class="dl-champion__hex-frame"><img src="' + esc(a.user.avatar) + '" alt="' + esc(a.user.displayName) + '" onerror="this.src=\'' + DEFAULT_AVATAR + '\'"></div>' +
                '<img class="dl-champion__hex-reflect" src="' + IMG + 'dl-rank-reflect.svg" alt=""></div>' +
                (place === 1 ? '<div class="dl-champion__crown">' + tpl('dlTplCrown') + '</div>' : '') +
                (place === 3 ? '<div class="dl-champion__medal">' + tpl('dlTplMedalThird') + '</div>' : '') +
                '<div class="dl-champion__body">' +
                '<div class="dl-champion__head">' + titleBadge(place) + '<h5 class="dl-champion__title">' + esc(RANK_NAMES[place] || 'مقام ' + place) + '</h5></div>' +
                info +
                '</div>' +
                '<div class="dl-champion__rank"><span>رتبه</span><strong>' + (faDigits[place] || place) + '</strong><span>از ' + Number(c.participants).toLocaleString('en-US') + ' شرکت کننده</span></div>' +
                '<div class="dl-champion__actions">' +
                '<a class="dl-champion__results" href="' + esc(c.url) + '#results">مشاهده نتایج</a>' +
                '<button type="button" class="dl-champion__share" data-url="' + esc(c.url) + '" aria-label="کپی لینک مسابقه" title="کپی لینک">' + ico('dl-share.svg', 16) + '</button>' +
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

        var overviewMode = {{ $rank === 0 ? 'true' : 'false' }};

        function isFiltered() {
            return parseInt(awardData.type, 10) > 0 || parseInt(awardData.game, 10) > 0 ||
                parseInt(awardData.year, 10) > 0 || awardData.q !== '';
        }

        function loadOverview() {
            var perSection = window.matchMedia('(max-width: 767.98px)').matches ? 3 : 6;
            $('#dlAwardOverview .dl-awards__sec').each(function () {
                var $sec = $(this), type = $sec.data('type'), per = type === 1 ? 3 : perSection;
                $.ajax({
                    url: `{{ route('dashboard.awards.ajax') }}`,
                    type: 'GET',
                    data: {page: 1, type: type, game: 0, year: 0, q: '', per_page: per},
                    success: function (response) {
                        var result = typeof response === 'string' ? $.parseJSON(response) : response;
                        var list = Object.values(result.awards || {});
                        $sec.find('.dl-champion-grid').html(list.map(cardHtml).join(''));
                        $sec.find('.dl-awards__more').prop('hidden', result.countAll <= per);
                        $sec.prop('hidden', !list.length);
                    },
                    error: function (xhr) { showError(xhr.status); }
                });
            });
        }

        // Unfiltered all-awards page is the overview; any filter switches to the flat list
        function refresh() {
            var overview = overviewMode && !isFiltered();
            $('#dlAwardOverview').prop('hidden', !overview);
            $('#dlAwardList').prop('hidden', overview);
            if (overview) { loadOverview(); } else { loadAwards(); }
        }

        // Share copies the competition link instead of navigating to it
        function copyText(text) {
            if (navigator.clipboard && window.isSecureContext) { return navigator.clipboard.writeText(text); }
            return new Promise(function (resolve, reject) {
                var $t = $('<textarea readonly>').css({position: 'fixed', top: 0, left: 0, opacity: 0}).val(text).appendTo('body');
                $t[0].select();
                var ok = false;
                try { ok = document.execCommand('copy'); } catch (e) {}
                $t.remove();
                ok ? resolve() : reject();
            });
        }

        $(document).on('click', '.dl-champion__share', function () {
            var url = $(this).data('url');
            copyText(url)
                .then(function () { showDashToast('success', 'لینک کپی شد'); })
                .catch(function () { showDashToast('info', url); });
        });

        $(document).ready(function () { initGlassSelects(); renderChips(); refresh(); });

        $(document).on('click', '#dlAwardPager li[data-page]:not(.disabled)', function () {
            awardData.page = $(this).data('page');
            loadAwards();
        });

        var chipFilters = [
            {key: 'year', select: '#dlAwardYear', label: function (t) { return t; }},
            {key: 'type', select: '#dlAwardRank', label: function (t) { return t; }},
            {key: 'game', select: '#dlAwardGame', label: function (t) { return t; }}
        ];

        // Glass dropdowns (same look as the notifications type filter); the native <select> stays the value store
        function initGlassSelects() {
            $('.dl-awards__filters .dl-field').each(function () {
                var $field = $(this).addClass('dl-gsel'), $select = $field.find('select');
                var $btn = $('<button type="button" class="dl-gsel__btn" aria-haspopup="listbox" aria-expanded="false"></button>');
                var $menu = $('<ul class="dl-gsel__menu" role="listbox"></ul>');
                $select.find('option').each(function () {
                    $menu.append($('<li class="dl-gsel__option" role="option">').attr('data-value', this.value).text($(this).text()));
                });
                $field.append($btn, $menu);

                function sync() {
                    $btn.text($select.find('option:selected').text());
                    $menu.children().each(function () { $(this).toggleClass('is-active', $(this).attr('data-value') === String($select.val())); });
                }
                function toggle(open) { $field.toggleClass('is-open', open); $btn.attr('aria-expanded', open); }

                $btn.on('click', function () { var open = !$field.hasClass('is-open'); $('.dl-gsel').removeClass('is-open'); toggle(open); });
                $menu.on('click', '.dl-gsel__option', function () { $select.val($(this).attr('data-value')).trigger('change'); toggle(false); });
                $select.on('change dl:sync', sync);
                sync();
            });
            $(document).on('click', function (e) { if (!$(e.target).closest('.dl-gsel').length) $('.dl-gsel').removeClass('is-open'); })
                .on('keydown', function (e) { if (e.key === 'Escape') $('.dl-gsel').removeClass('is-open'); });
        }

        function renderChips() {
            var html = '';
            chipFilters.forEach(function (f) {
                var $sel = $(f.select);
                if (!$sel.length || !parseInt(awardData[f.key], 10)) return;
                html += '<button type="button" class="dl-chip" data-key="' + f.key + '">' +
                    ico('dl-chip-close.svg', 24) + '<span>' + esc($sel.find('option:selected').text()) + '</span></button>';
            });
            $('#dlAwardChips').html(html).prop('hidden', !html);
            $('.dl-gsel select').trigger('dl:sync');
        }

        function setFilter(key, value) {
            awardData[key] = value;
            awardData.page = 1;
            renderChips();
            refresh();
        }

        $('#dlAwardRank').on('change', function () { setFilter('type', parseInt(this.value, 10)); });
        $('#dlAwardGame').on('change', function () { setFilter('game', this.value); });
        $('#dlAwardYear').on('change', function () { setFilter('year', this.value); });
        $(document).on('click', '#dlAwardChips .dl-chip', function () {
            var f = chipFilters.filter(function (x) { return x.key === $(this).data('key'); }.bind(this))[0];
            $(f.select).val(0);
            setFilter(f.key, 0);
        });

        var awardSearchTimer;
        $('#dlAwardSearch').on('input', function () {
            var v = this.value;
            clearTimeout(awardSearchTimer);
            awardSearchTimer = setTimeout(function () { awardData.q = v; awardData.page = 1; refresh(); }, 350);
        });
        $('#dlAwardSearchBtn').on('click', function () { $('#dlAwardSearch').focus(); });
    </script>
@endsection
