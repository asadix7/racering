@inject('requestData', 'Illuminate\Http\Request')
@extends('frontend.layouts.master')
@section('title','مسابقات')
@section('content')

    <div class="cat-tournament rankings">
        <div class="cat-tournament__head">
            <div class="container">
                <div class="cat-tournament__header">
                    <div class="cat-tournament__header-top">
                        <div class="cat-tournament__header-right">
                            <!--		breadcrumb-->
                            <div class="breadcrumb breadcrumb_cat-tournament">
                                <i class="icon-home2"></i>
                                <ul>
                                    <li>
                                        <a href="{{route('home')}}" title="{{config('app.name')}}">{{config('app.name')}}</a>
                                    </li>
                                    <li class="breadcrumb__last">
                                        مسابقات
                                    </li>
                                </ul>
                            </div>
                            <!--		end-breadcrumb-->
                            <h2>مسابقات</h2>
                        </div>
                        <div class="cat-tournament__header-left">
                            <span>
                                <ins>{{$countAll}}</ins>
                                مسابقه پیدا شد
                            </span>
                            <a href="{{route('dashboard.competitions.create')}}" title="ایجاد مسابقه">
                                <i class="icon-cup"></i>
                                ایجاد مسابقه
                            </a>
                        </div>
                    </div>
                    <div class="cat-tournament__header-bottom">
                        <div class="cat-tournament__header-bottom-right">
                            <div class="select select--select-cat-tournament">
                                <select name="game_id">
                                    <option disabled selected hidden value="">بازی</option>
                                    <option value="0">همه </option>
                                    @foreach($games as $game)
                                        <option value="{{$game->id}}">{{$game->name()}}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="select select--select-cat-tournament">
                                <select name="type">
                                    <option  disabled selected hidden value="">نوع بازی</option>
                                    <option value="0">همه </option>

                                    @foreach(config('app.competitionTypes') as $type)
                                        <option value="{{$type['type_id']}}">{{$type['name']}}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="select select--select-cat-tournament">
                                <select name="category_id">
                                    <option  selected value="">ژانر</option>
                                    <option value="0">همه </option>

                                    @foreach($categories as $category)
                                        <option value="{{$category->id}}">{{$category->name}}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="price-range-tournament">
                            <span>
                                هزینه بازی
                                <i class="icon-arr-l-no-d"></i>
                            </span>
                                <div class="renge-title">
                                    <em>هزینه بازی</em>
                                    <div class="max_range"><ins style="padding-left: 5px"></ins></div>
                                    <div id="range_slider" data-min="{{$priceRange->get('min')}}" data-max="{{$priceRange->get('max')}}"></div>
                                    <div class="min_range"><ins></ins><b>تومان</b></div>
                                </div>
                            </div>
                            <div class="select select--select-cat-tournament">
                                <select name="console_id">
                                    <option  disabled selected hidden value="">پلتفرم</option>
                                    <option value="0">همه </option>
                                    @foreach($consoles as $console)
                                        <option value="{{$console->id}}">{{$console->name()}}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="cat-tournament__header-bottom-left" style="flex-wrap: wrap">
                            <ul class="align-items-center">
                                <li>
                                    <input name="status" value="-1" type="radio" checked id="status-all">
                                    <label class="ssss" for="status-all">همه</label>
                                </li>
                                <li>
                                    <input name="status" value="1" type="radio" id="status-pending">
                                    <label for="status-pending">در حال عضوگیری</label>
                                </li>
                                <li>
                                    <input name="status" value="2" type="radio" id="status-ongoing">
                                    <label for="status-ongoing">زنگ تفریح</label>
                                </li>
                                <li>
                                    <input name="status" value="3" type="radio" id="status-doing">
                                    <label for="status-doing">در حال برگزاری</label>
                                </li>
                                <li>
                                    <input name="status" value="4" type="radio" id="status-finished">
                                    <label for="status-finished">تمام شده</label>
                                </li>
                            </ul>
                            <div class="cat-tournament__header-bottom-search tournament-search">
                                <input id="search" name="s" type="text" value="{{ $requestData->get("s","")}}" placeholder="جستجو">
                                <button type="button"><i class="icon-search"></i></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="cat-tournament__content">
            @if(count($competitions) > 0)
                <div class="container">
                    <div class="row p28">
                        @foreach($competitions as $competition)
                            @php
                                /**
                                *@var \App\Models\Competition\Competition $competition
                                */
                            @endphp
                            <div class="col-xl-6 col-lg-8 col-md-12 col-24">
                                <x-competition-card :competition="$competition" />
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="loding-cat-tournament">
                    <div class="circle circle-1"></div>
                    <div class="circle circle-2"></div>
                    <div class="circle circle-3"></div>
                </div>
                @if($hasMore)
                    <span onclick="showMore();" class="cat-tournament__content-see-more">مشاهده بیشتر</span>
                @endif
            @else
                <div class="post-not-found">
                    <span>مسابقه ای یافت نشد</span>
                </div>
            @endif
        </div>
    </div>
@endsection
@section('script')
    <script>
        const csrfToken = $('meta[name="csrf-token"]').attr('content');

        let filters = {
            page: 1,
            _token: csrfToken
        };
        $('select[name=game_id]').on('change',function(){
            if($(this).val() >= 0){
                filters['game_id'] = $(this).val();
            }else {
                delete filters['game_id'];
            }
            doFilterAction();
        });

        $('select[name=type]').on('change',function(){
            if($(this).val() >= 0){
                filters['type'] = $(this).val();
            }else {
                delete filters['type'];
            }
            doFilterAction();
        });

        $('select[name=category_id]').on('change',function(){
            if($(this).val() >= 0){
                filters['category_id'] = $(this).val();
            }else {
                delete filters['category_id'];
            }
            doFilterAction();
        });

        //Price Range Filter
        priceRangeEvent();
        function priceRangeEvent(){
            if(typeof document.getElementById('range_slider').noUiSlider !== 'undefined'){
                document.getElementById('range_slider').noUiSlider.on('change', function(){
                    let priceRange = this.get(true);
                    if(priceRange.length === 2){
                        filters['priceRange'] = priceRange;
                    }else {
                        delete filters['priceRange'];
                    }
                    doFilterAction();
                });
            }else {
                setTimeout(priceRangeEvent, 1000);
            }
        }

        $('select[name=console_id]').on('change',function(){
            if($(this).val() >= 0){
                filters['console_id'] = $(this).val();
            }else {
                delete filters['console_id'];
            }
            doFilterAction();
        });

        $('input[name=status]').on('change',function(){
            if ($(this).val() >= 0){
                filters['status'] = $(this).val();
            }else {
                delete filters['status'];
            }
            doFilterAction();
        });

        let typingTimer;
        let doneTypingInterval = 500;
        $('input#search').on('keyup', function(){
            $('.loding-cat-tournament').css({'opacity':'1'});
            clearTimeout(typingTimer);
            typingTimer = setTimeout(function(){
                filters['s'] = $('input#search').val();
                doFilterAction();
            }, doneTypingInterval);
        }).on('keydown', function (){
            clearTimeout(typingTimer);
        });

        function doFilterAction(){
            $('.loding-cat-tournament').css({'opacity':'1'});
            filters['page'] = 1;
            updatePageURL(filters);

            $.ajax({
                url: `{{route('competitions.ajax')}}`,
                type: "POST",
                data: filters,
                beforeSend: function () {
                    showLoader();
                },
                success: function(response){
                    addPosts(response,true);
                    $('.loding-cat-tournament').css({'opacity':'0'});
                },
                error: function(){
                    showDashToast('error', 'مشکلی در دریافت اطلاعات پیش آمد');
                    $('.loding-cat-tournament').css({'opacity':'0'});
                },
                complete: function (){
                    closeLoader();
                }
            });
        }
        function showMore(){
            $('.loding-cat-tournament').css({'opacity':'1'});
            filters.page += 1;
            $.ajax({
                url: `{{route('competitions.ajax',request()->except('page'))}}`,
                type: "POST",
                data: filters,
                success: function(response){
                    addPosts(response);
                    $('.loding-cat-tournament').css({'opacity':'0'});
                },
                error: function(){
                    showDashToast('error', 'مشکلی در دریافت اطلاعات پیش آمد');
                    $('.loding-cat-tournament').css({'opacity':'0'});
                }
            });
        }
        function updatePageURL(filters) {
            let url = new URL(window.location.href);

            // Remove existing query parameters
            url.search = "";

            // Append filters as query parameters
            Object.keys(filters).forEach(key => {
                if (filters[key] !== "" && filters[key] !== null && key !== "_token") {
                    url.searchParams.append(key, filters[key]);
                }
            });

            // Update browser URL without reloading the page
            history.pushState(null, "", url.toString());
        }

        function addPosts(response,clear = false){
            let html = ``;
            if(response.items.length > 0) {
                response.items.forEach(function (item) {
                    const badgeHtml = item.is_online
                        ? `<span>آنلاین</span><i class="icon-wifi"></i>`
                        : `<span>${item.province || ''}</span><i class="icon-map-mark"></i>`;

                    let footerBtn = '';
                    if (item.statusCode === 0) {
                        footerBtn = `<div class="competition-card__status status--cancelled"><span>لغو شده</span><i class="icon-close-circle"></i></div>`;
                    } else if (item.canRegister) {
                        footerBtn = `<a href="${item.url}" class="competition-card__btn">ثبت نام</a>`;
                    } else {
                        footerBtn = `<a href="${item.url}" class="competition-card__btn competition-card__btn--outline">${item.status}</a>`;
                    }

                    const priceHtml = item.entry_price === 0
                        ? `<span class="free">رایگان</span>`
                        : `<span class="amount">${item.entry_price}</span><span class="currency">تومان</span>`;

                    html += `<div class="col-xl-6 col-lg-8 col-md-12 col-24">
                        <div class="competition-card">
                            <div class="competition-card__media">
                                <a href="${item.url}"><img src="${item.thumbnail}" alt="${item.title}"></a>
                                <div class="competition-card__badge">${badgeHtml}</div>
                            </div>
                            <div class="competition-card__body">
                                <div class="competition-card__title-row">
                                    <h3 class="competition-card__title"><a href="${item.url}">${item.title}</a></h3>
                                    <button class="toggleFollowEvent ${item.follow ? 'is-liked' : ''}" data-type="${response.type}" data-id="${item.id}" aria-label="favorite">
                                        <i class="${item.follow ? 'icon-heart' : 'icon-heart1'}"></i>
                                    </button>
                                </div>
                                <div class="competition-card__meta">
                                    <div class="competition-card__game">
                                        <svg class="card-meta-icon" width="14" height="14" viewBox="0 0 13.7307 13.7287" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                            <path d="M4.8591 7.06424V9.44771" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                                            <path d="M6.07547 8.25572H3.64363" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                                            <path d="M9.00748 7.13667H8.93938" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                                            <path d="M10.1613 9.41143H10.0932" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                                            <path d="M4.36529 0.5C4.36974 0.976057 4.75988 1.35792 5.23594 1.35347H5.90802C6.64311 1.34774 7.24454 1.93708 7.25472 2.67217V3.34361" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                                            <path fill-rule="evenodd" clip-rule="evenodd" d="M13.2307 8.28614C13.2307 4.57951 11.6396 3.34355 6.86567 3.34355C2.0911 3.34355 0.5 4.57951 0.5 8.28614C0.5 11.9934 2.0911 13.2287 6.86567 13.2287C11.6396 13.2287 13.2307 11.9934 13.2307 8.28614Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                        <span>${item.game.name}</span>
                                    </div>
                                    <div class="competition-card__capacity">
                                        <span style="direction:ltr">${item.remainingCapacity}/${item.capacity}</span>
                                        <svg class="card-meta-icon" width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                            <path d="M12 4.77334C11.96 4.76667 11.9133 4.76667 11.8733 4.77334C10.9533 4.74 10.22 3.98667 10.22 3.05333C10.22 2.1 10.9867 1.33333 11.94 1.33333C12.8933 1.33333 13.66 2.10667 13.66 3.05333C13.6533 3.98667 12.92 4.74 12 4.77334Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                                            <path d="M11.3133 9.62667C12.2267 9.78001 13.2333 9.62001 13.94 9.14667C14.88 8.52001 14.88 7.49334 13.94 6.86667C13.2267 6.39334 12.2067 6.23334 11.2933 6.39334" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                                            <path d="M3.98 4.77334C4.02 4.76667 4.06667 4.76667 4.10667 4.77334C5.02667 4.74 5.76 3.98667 5.76 3.05333C5.76 2.1 4.99333 1.33333 4.04 1.33333C3.08667 1.33333 2.32 2.10667 2.32 3.05333C2.32667 3.98667 3.06 4.74 3.98 4.77334Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                                            <path d="M4.66667 9.62667C3.75333 9.78001 2.74667 9.62001 2.04 9.14667C1.1 8.52001 1.1 7.49334 2.04 6.86667C2.75334 6.39334 3.77333 6.23334 4.68667 6.39334" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                                            <path d="M8 9.75334C7.96 9.74667 7.91333 9.74667 7.87333 9.75334C6.95333 9.72 6.22 8.96667 6.22 8.03334C6.22 7.08 6.98667 6.31333 7.94 6.31333C8.89333 6.31333 9.66 7.08667 9.66 8.03334C9.65333 8.96667 8.92 9.72667 8 9.75334Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                                            <path d="M6.06 11.8533C5.12 12.48 5.12 13.5067 6.06 14.1333C7.12667 14.8467 8.87333 14.8467 9.94 14.1333C10.88 13.5067 10.88 12.48 9.94 11.8533C8.88 11.1467 7.12667 11.1467 6.06 11.8533Z" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </div>
                                </div>
                                <div class="competition-card__info-row">
                                    <div class="competition-card__price">${priceHtml}</div>
                                    <div class="competition-card__date">${item.startAt}</div>
                                </div>
                                <div class="competition-card__footer">${footerBtn}</div>
                            </div>
                        </div>
                    </div>`;
                });
                if(!response.hasMore){
                    $('.cat-tournament__content-see-more').hide(200);
                }else {
                    $('.cat-tournament__content-see-more').show(200);
                }
            }else {
                html += `<div class="post-not-found"><span>مسابقه ای یافت نشد</span></div>`;
            }
            if(clear){
                $('.cat-tournament__content .container .row').html(html);
            }else {
                $('.cat-tournament__content .container .row').append(html);
            }
        }

    </script>

@endsection
