@inject('requestData', 'Illuminate\Http\Request')
@extends('frontend.layouts.master')
@section('title','مسابقات')
@section('content')
    <div class="mods-page trn-page">
        <div class="trn-hero" aria-hidden="true"><i class="trn-hero__img"></i><i class="trn-hero__fade"></i></div>
        <div class="mods-container trn-container">
            <div class="trn-head">
                <h1 class="trn-head__title">مسابقات آتوریت</h1>
                <div class="trn-switch" role="radiogroup" aria-label="وضعیت مسابقه">
                    <button type="button" class="trn-switch__item is-active" role="radio" aria-checked="true" data-status="-1">همه</button>
                    <button type="button" class="trn-switch__item" role="radio" aria-checked="false" data-status="1">در حال عضوگیری</button>
                    <button type="button" class="trn-switch__item" role="radio" aria-checked="false" data-status="2">زنگ تفریح</button>
                    <button type="button" class="trn-switch__item" role="radio" aria-checked="false" data-status="3">در حال برگزاری</button>
                    <button type="button" class="trn-switch__item" role="radio" aria-checked="false" data-status="4">تمام شده</button>
                </div>
            </div>

            <div class="mods-filters trn-filters">
                <label class="mods-search trn-search">
                    <input id="search" name="s" type="text" value="{{ $requestData->get('s', '') }}" placeholder="جستجوی مسابقه..." autocomplete="off">
                    <img src="{{ asset('assets/img/icons/filter-search.svg') }}" width="20" height="20" alt="">
                </label>
                <button type="button" class="mods-filter-toggle" aria-label="فیلترها" aria-expanded="false">
                    <i class="icon-filter"></i>
                </button>
                <div class="mods-selects">
                    <div class="mods-select trn-select trn-select--status">
                        <select name="status">
                            <option value="-1">وضعیت</option>
                            <option value="1">در حال عضوگیری</option>
                            <option value="2">زنگ تفریح</option>
                            <option value="3">در حال برگزاری</option>
                            <option value="4">تمام شده</option>
                        </select>
                    </div>
                    <div class="mods-select trn-select">
                        <select name="is_team" aria-label="شیوه شرکت">
                            <option value="-1">همه شیوه‌های شرکت</option>
                            <option value="0" @selected((string) $requestData->input('is_team', '-1') === '0')>انفرادی</option>
                            <option value="1" @selected((string) $requestData->input('is_team', '-1') === '1')>تیمی</option>
                        </select>
                    </div>
                    <div class="mods-select trn-select">
                        <select name="game_id">
                            <option value="-1">همه بازی ها</option>
                            @foreach($games as $game)
                                <option value="{{ $game->id }}">{{ $game->name() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mods-select trn-select">
                        <select name="type">
                            <option value="-1">نوع بازی</option>
                            @foreach(config('app.competitionTypes') as $type)
                                <option value="{{ $type['type_id'] }}">{{ $type['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mods-select trn-select">
                        <select name="category_id">
                            <option value="-1">ژانر</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="trn-price">
                        <button type="button" class="trn-price__toggle" aria-expanded="false">
                            <span class="trn-price__label">هزینه بازی</span>
                        </button>
                        <div class="trn-price__panel">
                            <div class="trn-price__values">
                                <span><ins id="priceMin"></ins> تومان</span>
                                <span><ins id="priceMax"></ins> تومان</span>
                            </div>
                            <div id="range_slider" data-min="{{ (int) $priceRange->get('min') }}" data-max="{{ (int) $priceRange->get('max') }}"></div>
                        </div>
                    </div>
                    <div class="mods-select trn-select">
                        <select name="console_id">
                            <option value="-1">پلتفرم</option>
                            @foreach($consoles as $console)
                                <option value="{{ $console->id }}">{{ $console->name() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <button type="button" class="trn-apply">اعمال فیلتر</button>
            </div>

            <p class="trn-count">نمایش <span id="trnCount">{{ $countAll }}</span> مسابقه</p>

            <div class="trn-grid" id="trnGrid">
                @include('frontend.partials.tournament-cards', ['competitions' => $competitions])
            </div>

            <div id="trnPagination">
                <x-pagination :paginator="$paginator" compact />
            </div>
        </div>
    </div>
@endsection
@section('script')
    <script>
        const csrfToken = $('meta[name="csrf-token"]').attr('content');

        $('.trn-select select').each(function () {
            $(this).selectize({
                // a single select is "full" once a value is chosen and selectize then cancels every keydown,
                // so the field could not be typed in with a hardware keyboard
                onInitialize: function () {
                    this.isFull = function () { return false; };
                    // selectize also blurs the field when a search has no match: keep it focused while typing
                    const close = this.close;
                    this.close = function () {
                        if (this.$control_input.val() && !this.isBlurring) {
                            const wasOpen = this.isOpen;
                            this.isOpen = false;
                            this.$dropdown.hide();
                            this.setActiveOption(null);
                            this.refreshState();
                            if (wasOpen) { this.trigger('dropdown_close', this.$dropdown); }
                            return;
                        }
                        return close.apply(this, arguments);
                    };
                },
                placeholder: $(this).find('option:first').text(),
                onItemAdd: function () {
                    // an option was picked: drop the search text and close normally
                    this.setTextboxValue('');
                    this.$control.removeClass('is-typing');
                    this.close();
                },
                onType: function (str) { this.$control.toggleClass('is-typing', !!str); },
                onDropdownClose: function () { this.$control.removeClass('is-typing'); }
            });
        });

        let filters = { page: 1, _token: csrfToken };
        if ($('input#search').val()) { filters.s = $('input#search').val(); }

        function setFilter(name, value) {
            if (value !== null && value !== '' && Number(value) >= 0) {
                filters[name] = value;
            } else {
                delete filters[name];
            }
        }

        setFilter('is_team', $('select[name=is_team]').val());
        ['is_team', 'game_id', 'type', 'category_id', 'console_id'].forEach(function (name) {
            $('select[name=' + name + ']').on('change', function () {
                setFilter(name, $(this).val());
                loadPage(1);
            });
        });

        // Status: desktop switch and mobile dropdown drive the same filter
        function applyStatus(value, source) {
            setFilter('status', value);
            $('.trn-switch__item').each(function () {
                const on = String($(this).data('status')) === String(value);
                $(this).toggleClass('is-active', on).attr('aria-checked', on);
            });
            if (source !== 'select') {
                $('select[name=status]')[0].selectize.setValue(String(value), true);
            }
            loadPage(1);
        }
        $('.trn-switch__item').on('click', function () { applyStatus($(this).data('status'), 'switch'); });
        $('select[name=status]').on('change', function () { applyStatus($(this).val(), 'select'); });

        // Price range popover
        const slider = document.getElementById('range_slider');
        const priceMin = parseInt(slider.dataset.min) || 0;
        const priceMax = parseInt(slider.dataset.max) || 0;
        if (priceMax > priceMin) {
            noUiSlider.create(slider, {
                start: [priceMin, priceMax],
                step: 1000,
                behaviour: 'drag-tap',
                connect: true,
                direction: 'rtl',
                range: { min: priceMin, max: priceMax }
            });
            slider.noUiSlider.on('update', function (values) {
                $('#priceMin').text(Math.round(values[0]).toLocaleString('en-US'));
                $('#priceMax').text(Math.round(values[1]).toLocaleString('en-US'));
            });
            slider.noUiSlider.on('change', function () {
                const range = slider.noUiSlider.get(true).map(Math.round);
                const full = range[0] <= priceMin && range[1] >= priceMax;
                if (full) { delete filters.priceRange; } else { filters.priceRange = range; }
                $('.trn-price').toggleClass('is-set', !full);
                loadPage(1);
            });
        } else {
            $('.trn-price').addClass('is-disabled');
        }
        $('.trn-price__toggle').on('click', function (e) {
            e.stopPropagation();
            const open = $('.trn-price').toggleClass('is-open').hasClass('is-open');
            $(this).attr('aria-expanded', open);
        });
        $('.trn-price__panel').on('click', function (e) { e.stopPropagation(); });
        $(document).on('click', function () {
            $('.trn-price').removeClass('is-open').find('.trn-price__toggle').attr('aria-expanded', false);
        });

        let typingTimer;
        $('input#search').on('keyup', function () {
            clearTimeout(typingTimer);
            typingTimer = setTimeout(function () {
                const q = $('input#search').val();
                if (q) { filters.s = q; } else { delete filters.s; }
                loadPage(1);
            }, 500);
        }).on('keydown', function () {
            clearTimeout(typingTimer);
        });

        // Mobile: the funnel button toggles the filter panel, "اعمال فیلتر" closes it
        $('.mods-filter-toggle').on('click', function () {
            const open = $('.trn-filters').toggleClass('is-open').hasClass('is-open');
            $(this).attr('aria-expanded', open);
        });
        $('.trn-apply').on('click', function () {
            $('.trn-filters').removeClass('is-open');
            $('.mods-filter-toggle').attr('aria-expanded', false);
        });

        function loadPage(page) {
            filters.page = page;
            $.ajax({
                url: `{{ route('competitions.ajax') }}`,
                type: 'POST',
                data: filters,
                beforeSend: function () { showLoader(); },
                success: function (response) {
                    if (!response.ok) {
                        showDashToast('error', response.err || 'مشکلی در دریافت اطلاعات پیش آمد');
                        return;
                    }
                    $('#trnGrid').html(response.html);
                    $('#trnCount').text(response.countAll);
                    $('#trnPagination').html(response.pagination);
                    if (page > 1 || $(window).scrollTop() > $('.trn-head').offset().top) {
                        $('html, body').animate({ scrollTop: $('.trn-head').offset().top - 100 }, 250);
                    }
                },
                error: function () {
                    showDashToast('error', 'مشکلی در دریافت اطلاعات پیش آمد');
                },
                complete: function () { closeLoader(); }
            });
        }

        $('#trnPagination').on('click', 'a.app-page-link', function (e) {
            e.preventDefault();
            const page = parseInt(new URL(this.href).searchParams.get('page'));
            if (page) { loadPage(page); }
        });
    </script>
@endsection
