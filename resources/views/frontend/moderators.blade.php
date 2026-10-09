@extends('frontend.layouts.master')
@section('title',"مجریان مسابقات")
@section('content')
    <div class="mods-page">
        <div class="mods-container">
            <nav class="mods-breadcrumb" aria-label="breadcrumb">
                <a href="{{route('home')}}" class="mods-breadcrumb__crumb mods-breadcrumb__crumb--home" title="{{config('app.name')}}"><i class="mods-breadcrumb__ico mods-breadcrumb__ico--home"></i></a>
                <i class="mods-breadcrumb__ico mods-breadcrumb__ico--chevron"></i>
                <span class="mods-breadcrumb__crumb mods-breadcrumb__crumb--current">مجریان مسابقات</span>
            </nav>

            <div class="mods-head">
                <h1 class="mods-head__title">مجریان مسابقات</h1>
                <p class="mods-head__count"><span id="modsCount">{{ $countAll }}</span> مجری یافت شد</p>
            </div>

            <div class="mods-filters">
                <label class="mods-search">
                    <input id="search" name="s" type="text" placeholder="جستجو ..." autocomplete="off">
                    <img src="{{ asset('assets/img/icons/filter-search.svg') }}" width="20" height="20" alt="">
                </label>
                <button type="button" class="mods-filter-toggle" aria-label="فیلترها" aria-expanded="false">
                    <i class="icon-filter"></i>
                </button>
                <div class="mods-selects">
                    <div class="mods-select">
                        <select name="game_id">
                            <option value="-1">همه بازی‌ها</option>
                            @foreach($games as $game)
                                <option value="{{$game->id}}">{{$game->name()}}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mods-select">
                        <select name="province_id">
                            <option value="-1">همه استان‌ها</option>
                            @foreach($provinces as $province)
                                <option value="{{$province->id}}">{{$province->name}}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mods-select">
                        <select name="city_id">
                            <option value="-1" selected>همه شهرها</option>
                        </select>
                    </div>
                    <div class="mods-select">
                        <select name="gender">
                            <option value="-1">همه جنسیت‌ها</option>
                            <option value="1">مرد</option>
                            <option value="2">زن</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="mods-grid" id="modsGrid">
                @include('frontend.partials.moderator-cards', ['players' => $players, 'suggestedCompetitions' => $suggestedCompetitions])
            </div>

            <div id="modsPagination">
                <x-pagination :paginator="$paginator" />
            </div>

            @php $adBanner = getBanner('games.second'); @endphp
            <div class="mods-ad">
                @if(!empty(trim(strip_tags($adBanner))))
                    {!! $adBanner !!}
                @else
                    <div class="mods-ad__inner">
                        <img src="{{ asset('assets/img/icons/ad-placeholder.svg') }}" width="40" height="40" alt="">
                        <span>تبلیغات</span>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
@section('script')
    <script>
        const csrfToken = $('meta[name="csrf-token"]').attr('content');

        // Init selectize on filter dropdowns
        $('.mods-selects select').each(function(){
            $(this).selectize({ placeholder: $(this).find('option:first').text() });
        });

        let filters = {
            page: 1,
            _token: csrfToken
        };

        function bindSelectFilter(name, after){
            $('select[name=' + name + ']').on('change', function(){
                if($(this).val() >= 0){
                    filters[name] = $(this).val();
                }else {
                    delete filters[name];
                }
                loadPage(1);
                if(after) after();
            });
        }

        bindSelectFilter('game_id');
        bindSelectFilter('province_id', getCities);
        bindSelectFilter('city_id');
        bindSelectFilter('gender');

        let provinceElement = $('select[name=province_id]');
        let cityElement = $('select[name=city_id]');

        function getCities(){
            $.ajax({
                url: `{{route('api.cities')}}`,
                type: "GET",
                data: {
                    'province_id': provinceElement.val()
                },
                success: function(response){
                    cityElement[0].selectize.clearOptions();
                    cityElement[0].selectize.addOption({value:"-1",text:"همه شهرها"});
                    if(response.ok) {
                        response.cities.forEach(function(city){
                            cityElement[0].selectize.addOption({value:city.id,text:city.name});
                        });
                    }
                },
                error: function (xhr){
                    showError(xhr.status);
                }
            });
        }

        let typingTimer;
        $('input#search').on('keyup', function(){
            clearTimeout(typingTimer);
            typingTimer = setTimeout(function(){
                filters['s'] = $('input#search').val();
                if (!filters['s']) delete filters['s'];
                loadPage(1);
            }, 500);
        }).on('keydown', function (){
            clearTimeout(typingTimer);
        });

        // Mobile: the filter button toggles the dropdown row
        $('.mods-filter-toggle').on('click', function(){
            const open = $('.mods-filters').toggleClass('is-open').hasClass('is-open');
            $(this).attr('aria-expanded', open);
        });

        function loadPage(page){
            filters['page'] = page;
            $.ajax({
                url: `{{route('moderators.ajax')}}`,
                type: "POST",
                data: filters,
                beforeSend: function () {
                    showLoader();
                },
                success: function(response){
                    if(!response.ok){
                        showDashToast('error', response.msg || 'مشکلی در دریافت اطلاعات پیش آمد');
                        return;
                    }
                    $('#modsGrid').html(response.html);
                    $('#modsCount').text(response.countAll);
                    initSuggested();
                    $('#modsPagination').html(response.pagination);
                    if(page > 1 || $(window).scrollTop() > $('.mods-head').offset().top){
                        $('html, body').animate({scrollTop: $('.mods-head').offset().top - 100}, 250);
                    }
                },
                error: function(){
                    showDashToast('error', 'مشکلی در دریافت اطلاعات پیش آمد');
                },
                complete: function (){
                    closeLoader();
                }
            });
        }

        // Pagination links come from the pagination component; swap the page over ajax
        $('#modsPagination').on('click', 'a.app-page-link', function(e){
            e.preventDefault();
            const page = parseInt(new URL(this.href).searchParams.get('page'));
            if(page) loadPage(page);
        });

        // Suggested competitions slider
        function initSuggested(){
            document.querySelectorAll('.mods-suggested__slider').forEach(function(el){
                new Swiper(el, { slidesPerView: 'auto', spaceBetween: 16, freeMode: true });
            });
        }
        initSuggested();

        // Follow / unfollow
        $(document).on('click', '.su-card__follow-btn', function () {
            const $btn = $(this);
            $btn.addClass('is-loading');
            $.ajax({
                url: '{{ route('api.toggleFollow') }}',
                type: 'POST',
                data: {
                    _token: csrfToken,
                    type: 'User',
                    id: $btn.data('user-id'),
                },
                success: function (res) {
                    if (!res.ok) {
                        showDashToast('error', res.msg || 'خطایی رخ داد');
                        return;
                    }
                    const nowFollowing = res.status === 'followed';
                    $btn.data('following', nowFollowing ? 1 : 0);
                    $btn.text(nowFollowing ? 'دنبال می‌کنید' : 'دنبال کردن');
                    $btn.toggleClass('is-following', nowFollowing);
                    showDashToast('success', res.msg || (nowFollowing ? 'دنبال شد' : 'از دنبال شده‌ها حذف شد'));
                },
                error: function () {
                    showDashToast('error', 'مشکلی پیش آمد');
                },
                complete: function () {
                    $btn.removeClass('is-loading');
                }
            });
        });
    </script>
@endsection
