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
                                <div class="position-relative competitions-item competitions-item--@@games-modifier">
                                    <a href="{{$competition->url()}}">
                                        <img class="competitions-item__img"
                                             src="{{$competition->thumbnail()}}"
                                             alt="{{$competition->title}}">

                                    </a>
                                    <div class="competitions-item__des ">
                                        <div class="competitions-item__shadow">
                                            <div class="competitions-item__title">
                                                <a href="{{$competition->creator()->url()}}">
                                                    <img src="{{$competition->creator()->avatar()}}"
                                                         alt="{{$competition->creator()->displayName(false)}}" onerror="this.src='/assets/img/default.jpg'">
                                                </a>
                                                <div>
                                                    <h3><a href="{{$competition->url()}}">{{$competition->title}}</a></h3>
                                                    <a href="{{$competition->creator()->url()}}" class="creator">{{$competition->creator()->displayName(true)}}</a>
                                                </div>
                                                @if(!$competition->registrationDeadlinePassed() and $competition->status == 1)
                                                <div class="countdown" data-deadline="{{ $competition->registration_deadline ?? '' }}">
                                                    <div class="time-box">
                                                        <span id="days" data-part="days">0</span>
                                                        <div class="time-label">روز</div>
                                                    </div>
                                                    <div class="time-box">
                                                        <span id="hours" data-part="hours">0</span>
                                                        <div class="time-label">ساعت</div>
                                                    </div>
                                                    <div class="time-box">
                                                        <span id="minutes" data-part="minutes">0</span>
                                                        <div class="time-label">دقیقه</div>
                                                    </div>
                                                    <div class="time-box">
                                                        <span id="seconds" data-part="seconds">0</span>
                                                        <div class="time-label">ثانیه</div>
                                                    </div>
                                                </div>
                                                    @endif
                                            </div>
                                            <ul class="competitions-item__specifications">
                                                <li>
                                                    <span>بازی</span>
                                                    <a href="{{$competition->game()->url()}}">{{$competition->game()->name()}}</a>
                                                </li>
                                                <li>
                                                    <span>سطح</span>
                                                    <span>{{$competition->level()}}</span>
                                                </li>
                                                <li>
                                                    <span>نوع بازی</span>
                                                    <span>{{$competition->type()->get('name')}}</span>
                                                </li>
                                                <li>
                                                    <span>تاریخ شروع</span>
                                                    <span>{{verta($competition->start_at)->format('Y.n.j')}}</span>
                                                </li>
                                            </ul>
                                            <div class="competitions-item__capacity">
                                                <div>
                                                    <span>ظرفیت کلی   :</span>
                                                    <span>{{$competition->capacity}} نفر</span>
                                                </div>
                                                <div>
                                                    <span>باقی مانده   :</span>
                                                    <span>{{$competition->remainingCapacity()}} نفر</span>
                                                </div>
                                            </div>
                                            @if($competition->is_online)
                                                <div class="competitions-item__address-custom">
                                                    <span class="competitions-item__address-custom__status">آنلاین</span>
                                                    <div>
                                                        <span>{{ $competition->province() != null ? $competition->province()->name : '' }} </span>
                                                        <span>{{ $competition->city() != null ? $competition->city()->name : '' }} </span>
                                                    </div>
                                                </div>
                                            @else
                                                <div class="competitions-item__address">
                                                    <div style="white-space: nowrap;  overflow: hidden;text-overflow: ellipsis;">
                                                        <span>{{ $competition->province() != null ? $competition->province()->name : '' }} </span>
                                                        <span>{{$competition->address}}</span>
                                                    </div>
                                                    <i class="icon-map-mark"></i>
                                                </div>
                                            @endif
                                        </div>
                                        <div class="competitions-item__award">
                                            <div>
                                                <span>جایزه :</span>
                                                @if(($prize = $competition->allPrizes()) > 0)
                                                    <ins>{{$prize}}</ins>
                                                    <span>تومان</span>
                                                @else
                                                    <span>ندارد</span>
                                                @endif
                                            </div>
                                            <div>
                                                <span>ورودی :</span>
                                                @if(($price = $competition->entry_price) == 0)
                                                    <span>رایگان</span>
                                                @else
                                                    <ins>{{number_format($price)}}</ins>
                                                    <span>تومان</span>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="competitions-item__notify">
                                            @if(has_like($competition,'active'))
                                                <a class="heart-active toggleFollowEvent" data-type="{{$competition->getMorphClass()}}" data-id="{{$competition->id}}">دنبال شده</a>
                                            @else
                                                <a class="heart toggleFollowEvent" data-type="{{$competition->getMorphClass()}}" data-id="{{$competition->id}}">دنبال کردن</a>

                                            @endif
                                            <a href="{{$competition->url()}}">
                                                @if($competition->status==1 and $competition->remainingCapacity() > 0 and $competition->registrationDeadlinePassed())
                                                    در انتظار شروع
                                                    @else
                                                {{$competition->status()['name']}}
                                                @endif
                                            </a>
                                        </div>
                                    </div>
                                </div>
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
                    Toast.fire({
                        'title': 'مشکلی در دریافت اطلاعات پیش آمد',
                        'icon': 'error'
                    });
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
                    Toast.fire({
                        'title': 'مشکلی در دریافت اطلاعات پیش آمد',
                        'icon': 'error'
                    });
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
                    html += `<div class="col-xl-6 col-lg-8 col-md-12 col-24">
                            <div class="competitions-item competitions-item--@@games-modifier">
                                <a href="${item.url}"><img class="competitions-item__img" src="${item.thumbnail}" alt="${item.title}"></a>
                                <div class="competitions-item__des">
                                    <div class="competitions-item__shadow">
                                        <div class="competitions-item__title">
                                            <a href="${item.creator.url}">
                                                <img src="${item.creator.avatar}" alt="${item.creator.displayName}" onerror="this.src='/assets/img/default.jpg'">
                                            </a>
                                            <div>
                                                <h3><a href="${item.url}">${item.title}</a></h3>
                                                <a href="${item.creator.url}" class="creator">
                                                ${item.creator.proIcon}
                                                ${item.creator.displayName}
                                                </a>
                                            </div>
                                        </div>
                                        <ul class="competitions-item__specifications">
                                            <li>
                                                <span>بازی</span>
                                                <a href="${item.game.url}">${item.game.name}</a>
                                            </li>
                                            <li>
                                                <span>سطح</span>
                                                <span>${item.level}</span>
                                            </li>
                                            <li>
                                                <span>نوع بازی</span>
                                                <span>${item.type}</span>
                                            </li>
                                            <li>
                                                <span>تاریخ شروع</span>
                                                <span>${item.startAt}</span>
                                            </li>
                                        </ul>
                                        <div class="competitions-item__capacity">
                                            <div>
                                                <span>ظرفیت کلی   :</span>
                                                <span>${item.capacity} نفر</span>
                                            </div>
                                            <div>
                                                <span>باقی مانده   :</span>
                                                <span>${item.remainingCapacity} نفر</span>
                                            </div>
                                        </div>`;
                    if (item.is_online) {
                        html += `<div class="competitions-item__address-custom">
                            <span class="competitions-item__address-custom__status">آنلاین</span>
                            <div><span>${item.province}</span><span>${item.city}</span></div>
                            </div>`;
                    } else {
                        html += `<div class="competitions-item__address"><div style="white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;">
                                <span>${item.province}</span>
                                            <span>${item.address}</span></div>
                                        <i class="icon-map-mark"></i>
                                   </div>`;
                    }
                    html += `</div><div class="competitions-item__award"><div><span>جایزه :</span>`;
                    if (item.prize === 0) {
                        html += `<span>ندارد</span>`;
                    } else {
                        html += `<ins>${item.prize}</ins><span>تومان</span>`;
                    }
                    html += `</div><div><span>ورودی :</span>`;
                    if (item.entry_price === 0) {
                        html += `<span>رایگان</span>`;
                    } else {
                        html += `<ins>${item.entry_price}</ins><span>تومان</span>`;
                    }
                    html += `</div></div><div class="competitions-item__notify">
                        <a class="heart toggleFollowEvent ${item.follow?'active':''}" data-type="${response.type}" data-id="${item.id}">به من اطلاع بده</a>
                        <a href="${item.url}">${item.status}</a>

                                    </div>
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
