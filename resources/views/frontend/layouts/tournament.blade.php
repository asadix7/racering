<style>
    .select2-container .select2-selection--single .select2-selection__rendered {
        color: black; /* تغییر رنگ متن به سیاه */
    }
    #tabs { scrollbar-width: thin; scrollbar-color: #888 #e6e6e6; }
    #tabs::-webkit-scrollbar { height: 10px; }
    #tabs::-webkit-scrollbar-track { background: #e6e6e6; border-radius: 999px; }
    #tabs::-webkit-scrollbar-thumb { background: #888; border-radius: 999px; }
    #tabs::-webkit-scrollbar-thumb:hover { background: #666; }
</style>
<div class="tournament__tab-slide">
    <div data-tabindex="popular">

        <div class="tab-title">
            <div id="tabs" class="tab-title-right">
                @if($competition->is_fake)
                    <div data-tab="apps-b" data-parent="popular" class="tab-title-berakrt ">براکت ها</div>

                    <div data-tab="apps-b2" data-parent="popular" class="tab-title-berakrt">نتایج</div>
                    <div data-tab="apps-b5" data-parent="popular" class="tab-title-berakrt">قوانین</div>
                    <div data-tab="apps-b8" data-parent="popular" class="tab-title-berakrt">توضیحات</div>
                @else
                    @if(!empty($bracketTabView))
                        <div data-tab="apps-b" data-parent="popular" class="tab-title-berakrt ">براکت ها</div>
                    @endif

                    <div data-tab="apps-b1" data-parent="popular" class="tab-title-berakrt active">جوایز</div>

                    @if(!empty($resultTabView))
                        <div data-tab="apps-b2" data-parent="popular" class="tab-title-berakrt">نتایج</div>
                        <div data-tab="rankingTab" data-parent="popular" class="tab-title-berakrt"> جدول رده بندی و شرکت کنندگان </div>
                    @endif

                    <div data-tab="apps-b3" data-parent="popular" class="tab-title-berakrt">اطلاعیه ها</div>
                    <div data-tab="apps-b4" data-parent="popular" class="tab-title-berakrt">گزارشات</div>
                    <div data-tab="apps-b5" data-parent="popular" class="tab-title-berakrt">قوانین</div>
                    <div data-tab="apps-b8" data-parent="popular" class="tab-title-berakrt">توضیحات</div>
                    <div data-tab="apps-b7" data-parent="popular" class="tab-title-berakrt"
                         data-action="comments" onclick="actions(this)">نظرات</div>
                    <div data-tab="apps-b6" data-parent="popular" class="tab-title-berakrt">گالری تصاویر و فیلم</div>
                @endif
            </div>
            <div class="tab-title-left mt-4" style="justify-content: start;">
                @if($edit_route)

                    <a href="{{$edit_route}}"  target="_blank">
                        <strong>
                            ویرایش و مدیریت تورنومنت
                        </strong>

                        <i class="icon-pen "></i>
                    </a>

                @endif
                <i class="icon-camera"  onclick="takeScreenshot()"></i>
                <i class="icon-andis popup-button" data-show="#embed"></i>
                {!! $matches->count() > 0?'<i class="icon-chap" onclick="printBracket()"></i>':'' !!}
                <i class="icon-screen-shot" onclick="openFullscreen()"></i>
                @if(in_array($competition->status,[3]))
                    <div class="tab-title-live-report">
                        <span>گزارش زنده</span>
                        <em></em>
                    </div>
                @endif
            </div>

        </div>
        <div class="tab-content">


            {!! $bracketTabView !!}

            <x-tournament-award-tab :competition="$competition" />

            {!! $resultTabView !!}

            {!! $rankingTabView !!}


            <div data-tabc="apps-b3" data-parent="popular">
                @if(count($announcements) == 0)
                    <div class="alert-top-beraket">
                        <span><i class="icon-alert-tiangle"></i>هنوز اطلاعیه ای ثبت نشده</span>
                    </div>
                @else
                    <div class="news-tournoment">
                        <ul class="news-tournoment__items">
                            @foreach($announcements as $announcement)
                                <li data-id="{{$announcement->id}}">
                                    <h2 class="news-tournoment__item-title">{{$announcement->title}}</h2>
                                    <p style="font-size: 13px; line-height: 31px; color: #6a7279;">{!! $announcement->description !!}</p>
                                    <span class="news-tournoment__item-date">{{Pdate($announcement->created_at)}}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="news-tournoment__footer-number">

                    </div>
                @endif
            </div>
            <div data-tabc="apps-b4" data-parent="popular">
                @if(empty($logs['data']))
                    <div class="alert-top-beraket">
                        <span><i class="icon-alert-tiangle"></i>هنوز گزارشی ثبت نشده</span>
                    </div>
                @else
                    <div class="reports-tournoment">
                        <div class="logs-container">
                            @foreach($logs['data'] as $log)
                                <div class="reports-tournoment__player-report">
                                    @if(!is_null(@$log['photo']))
                                        <figure class="reports-tournoment__player-report-pic">
                                            <img src="{{ @$log['photo'] }}" alt="{{ @$log['title'] }}">
                                        </figure>
                                    @endif
                                    <div class="reports-tournoment__content-section">
                                        <div class="reports-tournoment__content-section-right">
                                            <em>{{ @$log['title'] }}</em>
                                            <div class="reports-tournoment__content-section-right-bottom">
                                                <span>{!! @$log['content'] !!}</span>
                                            </div>
                                        </div>
                                        <div class="reports-tournoment__content-section-left">
                                            <span>{{ @$log['time'] }}</span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="reports-tournoment__footer-number">
                            @php
                                $perPage = $logs['pagination']['perPage'];
                                $countAll = $logs['pagination']['countAll'];
                                $totalPages = ceil($countAll / $perPage);
                                $currentPage = 1; // Default to 1; adjust if you can get this from request or logs
                                $range = 2; // Show 2 pages before and after the current page
                            @endphp

                            @for($page = 1; $page <= $totalPages; $page++)

                                @if($page == 1 || $page == 2 || $page == $totalPages || ($page >= $currentPage - $range && $page <= $currentPage + $range))
                                    <span
                                            data-page="{{$page}}"
                                            data-action="logs"
                                            onclick="actions(this)"
                {!! $page == $currentPage ? 'class="active"' : '' !!}
            >
                {{$page}}
            </span>
                                @elseif($page == $currentPage - $range - 1 && $currentPage - $range > 2)
                                    <span class="ellipsis">...</span>
                                @elseif($page == $currentPage + $range + 1 && $currentPage + $range < $totalPages - 1)
                                    <span class="ellipsis">...</span>

                                @endif
                            @endfor
                        </div>
                    </div>
                @endif
            </div>
            <div data-tabc="apps-b5" data-parent="popular">
                @if(!is_null($rules))
                    <div class="tournoment-rules-game">
                        <div class="tournoment-rules-game__header">
                            <span>قوانین بازی</span>
                            <em>{{$competition->title}}</em>
                        </div>
                        <div class="tournoment-rules-game__text col-24">{!! $rules !!}</div>
                    </div>
                @else
                    <div class="alert-top-beraket">
                        <span><i class="icon-alert-tiangle"></i>هنوز قانونی برای بازی قرار نگرفته</span>
                    </div>
                @endif
            </div>
            <div data-tabc="apps-b8" data-parent="popular">
                <?php
                $competition_content = empty($competition->content) ? $game->content : $competition->content;
                ?>

                @if(!is_null($competition_content))
                    <div class="tournoment-rules-game">
                        <div class="tournoment-rules-game__header">
                            <span>توضیحات بازی</span>
                        </div>

                        <div class="tournoment-rules-game__text">{!! $competition_content !!}</div>
                    </div>
                @else
                    <div class="alert-top-beraket">
                        <span><i class="icon-alert-tiangle"></i>هنوز توضیحات برای بازی قرار نگرفته</span>
                    </div>
                @endif
            </div>

            <div data-tabc="apps-b6" data-parent="popular">
                @if(empty($gallery['data']))
                    <div class="alert-top-beraket">
                        <span><i class="icon-alert-tiangle"></i>هنوز محتوایی قرار نگرفته</span>
                    </div>
                @else
                    <div class="tournoment-image-and-video">
                        <div class="tournoment-image-and-video__headr">
                            <span>چندرسانه‌ای</span>
                            <em>{{$competition->title}}</em>
                        </div>
                        <div class="tournoment-image-and-video__gallery row" style="overflow: hidden">
                            @foreach((array)@$gallery['data'] as $media)
                                <div class="tournoment-image-and-video__inner-gallery col-7 ml-3" style="border-radius: 15px;">
                                    <a href="{{@$media['original']}}" class="glightbox">
                                        <figure>
                                            {!! @$media['htmlTag'] !!}
                                        </figure>
                                        {!! @$media['typeIcon'] !!}
                                        <div class="tournoment-image-and-video__gallery-zoom">
                                            <i class="icon-screen-shot"></i>
                                            <em>تمام صفحه</em>
                                        </div>
                                    </a>
                                </div>
                            @endforeach
                        </div>
                        @if($gallery['pagination']['countAll'] > $gallery['pagination']['perPage'])
                            <div class="tournoment-image-and-video__footer text-center">

                                @for($page = 1;$gallery['pagination']['countAll'] > ($page * $gallery['pagination']['perPage'] - $gallery['pagination']['perPage']);$page++)
                                    <span data-page="{{$page}}" data-action="gallery" onclick="actions(this)" {!! $page == 1?'class="active"':'' !!}>{{$page}}</span>
                                @endfor

                            </div>
                        @endif
                    </div>
                @endif
            </div>
            <!-- comments -->
            <div data-tabc="apps-b7" data-parent="popular" id="captureArea">
                <div class="user-comments-tournoment">
                    <div class="user-comments-tournoment__header">
                        <div class="user-comments-tournoment__header-right">
                            <span>دیدگاه کاربران</span>
                            <em>{{$competition->title}}</em>
                        </div>
                        <div class="user-comments-tournoment__header-left">
                            <span>فیلتر </span>
                            <div class="comments__select">
                                <select>
                                    <option value="latest">جدید</option>
                                    <option value="popular" selected>محبوب</option>
                                    <option value="oldest">قدیمی</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="comments__pagination"></div>

                    @if(isLogin() && $commentsActivate  == 1)
                        <div id="comment-form-container" class="user-comments-tournoment__submit">
                            <div class="user-comments-tournoment__submit-top">
                                <figure>
                                    <img src="{{auth()->user()->avatar()}}" alt="{{auth()->user()->displayName(false)}}"  onerror="this.src='/assets/img/default.jpg'">
                                </figure>
                                <em>{{auth()->user()->displayName()}} بنویس
                                    <span>بر روی مسابقه {{$competition->title}} <span></span></span>
                                </em>
                            </div>
                            {{--                            <form id="comment_form" class="user-comments-tournoment__submit-content" method="POST" action="{{route('competitions.single.action',[$competition->id,'action'=>'new-comment'])}}">--}}
                            <form id="comment_form" class="user-comments-tournoment__submit-content" onsubmit="sendTournamentComment($(this).find('input[name=title]').val(),$(this).find('textarea[name=content]').val(),this)">
                                @CSRF
                                <div class="user-comments-tournoment__submit-content-right">
                                    <button type="submit"><i class="icon-arr-up"></i>
                                        <span style="font-size: 15px;color: white;font-weight: bold;margin-right: 10px;">
ارسال دیدگاه
  </span>

                                    </button>

                                </div>
                                <div class="user-comments-tournoment__submit-content-left">
                                    <input name="title" type="text" placeholder="عنوان خود را اینجا وارد نمایید  ..." value="{{old('title')}}">
                                    @include('frontend.hashtag.suggest', ['txtName'=>'content', 'txtId'=>'content'])
                                    {{--                                    <textarea name="content" placeholder="متن دیدگاه خود را اینجا وارد نمایید ....">{{old('content')}}</textarea>--}}
                                </div>
                            </form>
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>
</div>
<div id="embed" class="overlay">
    <div class="popup">
        <div class="content box-div">
            <div class="box-div__header">
                <h2>کد اشتراک گذاری براکت مسابقه</h2>
                <i class="icon-close"></i>
            </div>
            <div class="box-div__form">
                <label>
                    کد iframe
                    <textarea class="embed-code" onclick="this.focus();this.select()" readonly><iframe width="998" height="720" title="{{$competition->title}}" src="{{$competition->IframeUrl()}}"></iframe></textarea>
                </label>
            </div>
        </div>
    </div>
</div>
<div id="fake" class="overlay">
    <div class="popup">
        <div class="content box-div">
            <p>

                این مسابقه غیررسمی است و امکان ثبت‌نام ندارد. شرکت‌کنندگان فقط توسط برگزارکننده تعیین می‌شوند. کاربران می‌توانند تنها براکت و نتایج را مشاهده کنند.
            </p>

        </div>
    </div>
</div>

<div id="register" class="overlay">
    <div class="popup">
        <div class="content box-div">
            <form onsubmit="ajaxForm(this)" data-action="ticket" method="POST" action="{{route('competitions.single.action',$competition->id)}}">
                <div class="box-div__header">
                    <h2>خرید بلیط و شرکت در مسابقه</h2>
                    <i class="icon-close"></i>
                </div>
                @if(!is_null($chances = $competition->retryChances()) && $chances = json_decode($chances->value,true))
                    <div class="box-div__alert-text">
                        <em>
                            <i class="icon-alert"></i>
                            این مسابقه قابلیت خرید چند سهم دارد ، در صورت نیاز سهم مورد نظرتان را انتخاب نمایید
                        </em>
                    </div>
                    <div class="box-div__number select-chance">
                        <button class="btn-input" type="button"><i class="icon-plus"></i></button>
                        <span>
                            <input  type="text" name="retries" data-chances="{{json_encode($chances)}}" data-price="{{$competition->price()}}" readonly>
                            سهم
                        </span>
                        <button class="btn-input-non" type="button"><i class="icon-minus"></i></button>
                    </div>
                    <div class="box-div__footer">
                        <div class="box-div__computing">
                            <em>هزینه ها</em>
                            <ul>
                                @foreach($chances as $retries => $price)
                                    <li><b>{{ $retries +1 }}</b> <span>سهم اضافه</span>
                                        <ins>{{number_format($price)}}</ins>
                                        <em>تومان</em></li>
                                @endforeach
                            </ul>
                        </div>
                        <div class="box-div__final-amount ">
                            <span class="final-amountnumber">
                                مبلغ نهایی
                                <ins>{{number_format($competition->price())}}</ins>
                                <em>تومان</em>
                            </span>
                            @if($canPayedWithWallet)
                                <label class="wallet">
                                    <input type="checkbox" name="wallet" value="1" checked>
                                    پرداخت از <b>کیف پول</b>
                                    <em>«{{number_format($userWallet)}}»</em>
                                    <b>+ کیف پول هدیه</b>
                                    <em>«{{number_format($giftWallet)}}»</em>

                                </label>
                            @endif
                            @if(!isset(auth()->user()->displayName))
                                <input class="off-coupon" style="border: 1px solid;"
                                       name="displayName" placeholder="نام نمایشی">
                            @endif
                            @auth
                                @if(auth()->user()->dontHaveGameAccount($competition))

                                    <input class="off-coupon" style="border: 1px solid;"
                                           name="platformId" placeholder="آیدی شما در این بازی">
                                @endif
                            @endauth
                            <input class="off-coupon" style="border: 1px solid;"
                                   name="coupon" placeholder="کد تخفیف ">

                            <button type="submit">پرداخت<i class="icon-arr-left-bold"></i></button>
                        </div>
                    </div>
                @else
                    <div class="box-div__alert-text">
                        <em>
                            <i class="icon-alert"></i>
                            بعد از تکمیل خرید بلافاصله به شرکت کنندگان اضافه خواهید شد
                        </em>
                    </div>
                    <div class="box-div__footer single-condition">
                        <div class="box-div__final-amount">
                            <span class="final-amountnumber">
                                مبلغ نهایی
                                <ins>{{number_format($competition->price())}}</ins>
                                <em>تومان</em>
                            </span>
                            @if($canPayedWithWallet)
                                <label class="wallet">
                                    <input type="checkbox" name="wallet" value="1"
                                            {{$userWallet > $competition->price() ? 'checked' : ''}}
                                    >
                                    پرداخت از <b>کیف پول</b>
                                    <em>«{{number_format($userWallet)}}»</em>
                                    <b>+ کیف پول هدیه</b>
                                    <em>«{{number_format($giftWallet)}}»</em>

                                </label>
                            @endif
                            @auth
                                @if(!isset(auth()->user()->displayName) or auth()->user()->displayName=='کاربرمهمان')
                                    <input class="off-coupon" style="border: 1px solid;"
                                           name="displayName" placeholder="نام نمایشی" required>
                                @endif
                                @if(auth()->user()->dontHaveGameAccount($competition))

                                    <input class="off-coupon" style="border: 1px solid;"
                                           name="platformId" placeholder="آیدی شما در این بازی" required>
                                @endif
                            @endauth
                            <input class="off-coupon" style="border: 1px solid;"
                                   name="coupon" placeholder="کد تخفیف ">

                            <button type="submit">


                                @if($competition->price()==0)
                                    ثبت نام رایگان
                                @else
                                    @if($userWallet > $competition->price())
                                        شرکت در مسابقه
                                    @else
                                        پرداخت ورودی
                                    @endif
                                @endif


                                <i class="icon-arr-left-bold"></i></button>
                        </div>
                    </div>
                @endif
            </form>
        </div>
    </div>
</div>
@section('script')
    <script type="text/javascript" src="https://cdn.map.ir/web-sdk/1.4.2/js/mapp.env.js"></script>
    <script type="text/javascript" src="https://cdn.map.ir/web-sdk/1.4.2/js/mapp.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script>
        $(document).on('click', '.comments__dropdown-toggle', function () {
            $(this).next('.comments__dropdown-menu').toggleClass('active');
        });
        $(document).ready(function () {
            // Handle click event for Show Replies button
            $(document).on('click', '.comments__show-replies', function () {

                var $parent = $(this).closest('.parent');
                var $replies = $parent.nextUntil('.parent', '.isReply'); // Select all .isReply until next .parent

                // Toggle visibility of replies
                $replies.toggleClass('show');

                // Update button text and icon based on state
                var isVisible = $replies.hasClass('show');
                $(this).find('span').text(isVisible ? 'مخفی کردن پاسخ‌ها' : 'نمایش پاسخ‌ها');
                $(this).find('i').toggleClass('icon-eye icon-eye-off');
            });
        });
        const token = $('meta[name=csrf-token]').attr('content');

        $(document).ready(function(){

            if (window.location.hash === "#comment") {

                setTimeout(function () { $('[data-tab="apps-b7"]').trigger("click");}, 500);
            }


            if($('#map').length){
                const latitude = $('#map').attr('data-latitude');
                const longitude = $('#map').attr('data-longitude');
                var map = new Mapp({
                    element: '#map',
                    presets: {
                        latlng: {
                            lat: latitude,
                            lng: longitude,
                        },
                        zoom: 16
                    },
                    apiKey: '{{config('app.map_api_key')}}',
                    gestureHandling: true,
                    gestureHandlingOptions: {
                        duration: 1200,
                        text: {
                            touch: "نقشه را با دو انگشت حرکت دهید",
                            scroll: "برای بزرگنمایی نقشه از ctrl + scroll  استفاده کنید",
                            scrollMac: "برای بزرگنمایی نقشه از \u2318  + scroll  استفاده کنید"
                        }
                    }
                });
                map.addVectorLayers();
                map.addMarker({
                    name: 'advanced-marker',
                    latlng: {
                        lat: latitude,
                        lng: longitude
                    },
                    icon: map.icons.red,
                    popup: false
                });
            }

            // لیست کدهای رنگ
            var colors = ['#FF5733', '#33FF57', '#5733FF', '#FFFF33', '#33FFFF', '#FF33FF'];

            // اندازه لیست کدهای رنگ
            var colorCount = colors.length;

            // انتخاب تمام المان‌های متناظر با کدهای رنگ
            var $matches = $('.match');
            var $matchItems = $('.matchItem:nth-child(2n) > div:after, .matchItem:nth-child(2n-1) > div:after');
            let $color = colors[Math.floor(Math.random() * colors.length)];
            // تعیین پس‌زمینه المان‌ها با استفاده از کدهای رنگ
            console.log($color);
            var redAfter = jQuery('<style>.container:after{border:1px solid #F00; }</style>');
            var blueAfter = jQuery('<style>.container:after{border:1px solid #00f; }</style>');


            $matches.each(function (index) {
                $(this).append(redAfter)
                //$(this).css('background-color', $color);
            });

            $matchItems.each(function (index) {
                $(this).append(blueAfter)

            });



        });

        const lightbox = GLightbox();
        $(document).on('click','.news-tournoment__item-btn-view',function (){
            $(this).parents('li').find('.news-tournoment__item-text').hide(100);
            $(this).parents('li').find('.news-tournoment__item-content').show(100);
            $(this).hide();
        });

        //Social media share
        $('.share-button').on('click',function(){
            const url = $(this).data('url');
            navigator.clipboard.writeText(url);
            Toast.fire({
                title: "لینک مسابقه کپی شد",
                icon: "success"
            });
        });

        //actions to need confirm
        const confirmables = {
            "delete-comment": {
                icon : 'info',
                title:'  آیا از حذف مطمئن هستید؟ '
            }
        };


        //Ajax Callback's
        const callbacks = {
            gallery: (elem,data,response) => {
                if (response.ok) {
                    $(`.tournoment-image-and-video__footer span.active`).removeClass('active');
                    $(elem).addClass('active');
                    let htmlRender = ``;
                    response.data.forEach(function(media){
                        htmlRender += `<div class="tournoment-image-and-video__inner-gallery"><a href="${media.original}" class="glightbox">
                                                <figure>
                                                    ${media.htmlTag}
                                                </figure>
                                                ${media.typeIcon}
                                                <div class="tournoment-image-and-video__gallery-zoom">
                                                    <i class="icon-screen-shot"></i>
                                                    <em>تمام صفحه</em>
                                                </div>
                                            </a></div>`;

                    });
                    $(`.tournoment-image-and-video__gallery`).html(htmlRender);
                    lightbox.reload();
                }
            },
            logs: (elem, data, response) => {
                if (response.ok) {
                    // Update logs content
                    let htmlRender = '';
                    response.data.forEach(function(log) {
                        htmlRender += `<div class="reports-tournoment__player-report">
                ${log.photo ? `<figure class="reports-tournoment__player-report-pic"><img src="${log.photo}" alt="${log.title}"></figure>` : ''}
                <div class="reports-tournoment__content-section">
                    <div class="reports-tournoment__content-section-right">
                        <em>${log.title}</em>
                        <div class="reports-tournoment__content-section-right-bottom">
                            <span>${log.content}</span>
                        </div>
                    </div>
                    <div class="reports-tournoment__content-section-left">
                        <span>${log.time}</span>
                    </div>
                </div>
            </div>`;
                    });
                    $(`.logs-container`).html(htmlRender);
                    console.log(response)
                    // Update pagination
                    const perPage = response.perPage;
                    const countAll = response.countAll;
                    console.log(countAll)
                    const totalPages = Math.ceil(countAll / perPage);
                    console.log(totalPages)
                    const currentPage = parseInt(data.page) || 1; // Get current page from the clicked element
                    const range = 2; // Same range as in Blade

                    let paginationRender = '';
                    for (let page = 1; page <= totalPages; page++) {
                        console.log(page)
                        console.log(currentPage)
                        if (page === 1 || page === 2 || page === totalPages || (page >= currentPage - range && page <= currentPage + range)) {
                            paginationRender += `<span data-page="${page}" data-action="logs" onclick="actions(this)" ${page === currentPage ? 'class="active"' : ''}>${page}</span>`;
                        } else if (page === currentPage - range - 1 && currentPage - range > 2) {
                            paginationRender += `<span class="ellipsis">...</span>`;
                        } else if (page === currentPage + range + 1 && currentPage + range < totalPages - 1) {
                            paginationRender += `<span class="ellipsis">...</span>`;
                        }
                    }
                    $(`.reports-tournoment__footer-number`).html(paginationRender);
                }
            },
            announcements: (elem,data,response) => {
                if (response.ok){
                    $(`.news-tournoment__footer-number span.active`).removeClass('active');
                    $(elem).addClass('active');
                    let htmlRender = ``;
                    response.data.forEach(function(item){
                        htmlRender += `<li data-id="${item.id}">
                                            <h2 class="news-tournoment__item-title">${item.title}</h2>
                                            <p class="news-tournoment__item-text">${item.excerpt}</p>
                                            ${item.excerpt !== item.content?`<p class="news-tournoment__item-content">${item.content}</p>
                                            <button class="news-tournoment__item-btn-view">مشاهده کامل</button>`:''}
                                            <span class="news-tournoment__item-date">${item.created_at}</span>
                                        </li>`;
                    });
                    $(`ul.news-tournoment__items`).html(htmlRender);
                }
            },
            comments: (elem,data,response) => {

                var hasComment = urlParams.get('did');
                let Path = window.location.pathname;
                if(hasComment){
                    Path = window.location.pathname +"?did="+hasComment;
                }
                window.location.href = window.location.origin+ Path  + '#comment';
                $('.user-comments-tournoment__content').remove();
                $('.user-comments-tournoment .alert-top-beraket').remove();

                let htmlRender = ``;
                if (response.data.length > 0){
                    response.data.forEach((comment) => {
                        htmlRender += pushComment(comment);
                    });
                }
                else {
                    htmlRender = `<div class="alert-top-beraket">
                        <span><i class="icon-alert-tiangle"></i>دیدگاهی یافت نشد</span>
                    </div>`;
                }
                $(htmlRender).insertBefore('.comments__pagination');

                if (response.countAll > response.perPage){
                    let paginationRender = '<div class="news-tournoment__footer-number">';
                    const SortType = $(`.comments__select select`).val();
                    for(let page = 1;response.countAll > (page * response.perPage - response.perPage);page++){
                        paginationRender += `<span data-page="${page}" data-sort="${SortType}" data-action="comments" onclick="actions(this)" ${page === response.page?'class="active"':''}>${page}</span>`;
                    }
                    paginationRender += '</div>';
                    $('.comments__pagination').html(paginationRender);
                }
            },
            ticket: (form,data,response) => {
                if (response.ok){
                    setTimeout(function(){
                        if (typeof response.result === 'undefined'){
                            //Payed with Wallet
                            window.location.reload();
                        }else {
                            //Redirect to Gateway
                            window.location.replace(response.result.action);
                        }
                    },1000);
                }
            },
            "delete-comment":(elem,data,response)=>{
                if(response.ok){
                    location.reload();
                }
            }
        }

        function pushComment(comment,location = 'bottom',currentDepth = 1,maxDepth = 50){

            let htmlRender = "";
            let ParentClass = currentDepth === 1 ? "parent" : "isReply" ;

            let title = comment.title==null ?  "" : comment.title  ;
            htmlRender += `<div data-id="${comment.id}" data-name="${comment.user.name}" class="user-comments-tournoment__content ${ParentClass}" style="flex-wrap:wrap">
                                    <div class="user-comments-tournoment__date-avatar">
                                        <figure class="user-comments-tournoment__content-profil">
                                            <img src="${comment.user.avatar}" alt="${comment.user.name}">
                                        </figure>
                                        <em>${comment.date.day}</em>
                                        <span>${comment.date.month}</span>
                                        <span>${comment.date.year}</span>
                                    </div>
                                    <div class="user-comments-tournoment__content-left" style="width: unset">
                                        <div class="user-comments-tournoment__content-left-top">
                                            <em class="user-comments-tournoment__content-posted-by"><a href="${comment.user.url}" title="${comment.user.name}">${comment.user.blueTick} ${comment.user.name}</a> نوشته</em>
                                            <span class="user-comments-tournoment__content-title">${title}</span>
                                        </div>
                                        <p class="user-comments-tournoment__content-text">${comment.content}</p>`;

            if(comment.user_tags != null) {
                comment.user_tags.forEach(function (item) {
                    htmlRender += `<a href="/u/${item}" style="color:orangered"><b>@${item}</b></a><br></div>`;
                });
            }

            commentReplyHtml = ` <div class="d-none d-lg-flex">

                                    <div class="comments__like ml-3 "
                                          onclick="attachedComment(this)" data-id="${comment.id}">
                                        <i class="icon-link"></i>
                                        <span>پیوند ثابت</span>
                                    </div>`;

            if(comment.canDelete){
                commentReplyHtml += `
                        <div title="حذف" class="comments__like ml-0 ml-lg-2 " onclick="actions(this)"
                                 data-action="delete-comment" data-id="${comment.id}">
                                <i class="icon-close-circle-border"></i>
                                <span>حذف</span>
                                </div>`;


            }
            commentReplyHtml += `</div>
    <div class="comments__dropdown-toggle d-block d-lg-none">
        <i class="icon-arr-l-no-d"></i>
    </div>    <div class="comments__dropdown-menu d-none">`;
            if(comment.canDelete) {
                commentReplyHtml += `
                        <div title="حذف" class="comments__like comments__dropdown-item ml-0 ml-lg-2 " onclick="actions(this)"
                                 data-action="delete-comment" data-id="${comment.id}">
                                <i class="icon-close-circle-border"></i>
                                <span>حذف</span>
                                </div>`;
            }
            commentReplyHtml += `


            <div class="comments__like comments__dropdown-item ml-3 "
            onclick="attachedComment(this)" data-id="${comment.id}">
                <i class="icon-link"></i>
            <span>پیوند ثابت</span>
            </div></div>`;





            htmlRender += `</div><div style="flex: 0 100%;" class="comments__footer mt-5 row position-relative justify-content-lg-start">
                                            <div class="comments__like ml-3 toggleLikeEvent${comment.liked?' active':''}" data-type="Comment" data-id="${comment.id}">
                                                <i class="icon-like"></i>
                                                <!--<span style="margin-left: 10px;">می پسندم</span>-->
                                                <em class="counter">${comment.likes}</em>
                                            </div>
                                            <div  class="comments__like mr-2  ml-3 toggleDislikeEvent ${comment.disliked?'active':''}" data-type="Comment" data-id="${comment.id}">
                                                <i class="icon-dislike"></i>
                                                <!--<span style="margin-left: 10px;">نمیپسندم</span>-->
                                                <em class="counter">${comment.dislikes}</em>
                                            </div>`;
            if(comment.replies.length>0 && ParentClass === 'parent'){
                htmlRender += `<div class="comments__show-replies comments__like ml-0 ml-lg-2">
                    <i class="icon-eye"></i>
                    <span style="align-self: center;margin-left: 15px;">نمایش پاسخ‌ها</span>
                </div>`;
            }
            htmlRender += ` <div onclick="replyComment(this)" style="margin-left: auto;" class="comments__reply comments__like ml-0 ml-lg-2">
                <i class="icon-arr-right-down-curve" style="margin-left: 7px;"></i>
                <span>
پاسخ
</span>

            </div>${commentReplyHtml}</div>`;




            htmlRender += `</div>`;

            // htmlRender += `</div>`;
            if(comment.replies.length > 0){
                //  htmlRender += `<ul style="margin-top:44px;margin-right:35px;">`;
                comment.replies.forEach(function(reply){
                    htmlRender += pushComment(reply,location,currentDepth+1);
                });
                // htmlRender += `</ul>`;
            }


            return htmlRender
        }


        function attachedComment(element){
            const parentDive = $(element).parents('div.user-comments-tournoment__content');
            let commentID = parentDive.prevAll("div.parent").attr('data-id');
            if(parentDive.hasClass("parent")){
                commentID = parentDive.attr('data-id');
            }

            if(commentID==undefined){

                commentID = element.attr('data-id');
            }
            reloadWithQueryStringVars({"did": commentID});
        }



        //Action buttons
        function actions(elem){
            let action = $(elem).attr('data-action');
            if (action in confirmables) {
                Swal.fire({
                    ...confirmables[action],
                    showCancelButton: true,
                    confirmButtonText: `تایید`,
                    cancelButtonText: `لغو`,
                }).then((result) => {
                    if (result.isConfirmed) {
                        actionRequest(elem);
                    }
                });
            } else {
                actionRequest(elem);
            }
        }
        function actionRequest(elem) {
            let data = {
                ...getDataAttributes(elem),
                _token: token,
                did :  urlParams.get('did'),
                cmId :  $(elem).attr("data-id"),

            };
            $.ajax({
                url: `{{route('competitions.single.action',$competition->id)}}`,
                type: "POST",
                data: data,
                beforeSend: function () {
                    showLoader();
                },
                success: function (response) {
                    if (data.action in callbacks) {
                        callbacks[data.action](elem, data, response);
                    }
                },
                error: function (xhr) {
                    showError(xhr.status);
                },
                complete: function () {
                    closeLoader();
                }
            });
        }
        // Action Forms
        function ajaxForm(form){
            event.preventDefault();
            let action = $(form).attr('data-action');
            if (action in confirmables) {
                Swal.fire({
                    ...confirmables[action],
                    showCancelButton: true,
                    confirmButtonText: `تایید`,
                    cancelButtonText: `لغو`,
                }).then((result) => {
                    if (result.isConfirmed) {
                        formRequest(form, action);
                    }
                });
            } else {
                formRequest(form, action);
            }
        }
        function formRequest(form, action) {
            let fd = new FormData(form);
            fd.append('_token', token);
            fd.append('action', action);
            $.ajax({
                url: $(form).attr('action'),
                type: $(form).attr('method'),
                processData: false,
                contentType: false,
                data: fd,
                beforeSend: function () {
                    showLoader();
                },
                success: function (response) {
                    $('#add-participant').removeClass('active');
                    Swal.fire({
                        icon: response.ok ? 'success' : 'error',
                        title: response.msg,
                    }).then((result) => {
                        if (!response.ok && response.msg.includes('تنظیمات')) { // Check if the "OK" button was clicked
                            window.location.href = '/dashboard/settings'; // Redirect after clicking OK
                        }
                        if (!response.ok && response.msg.includes('ثبت‌نام')) { // Check if the "OK" button was clicked
                            const currentUrl = encodeURIComponent(window.location.href);
                            window.location.href = `/login?redirect=${currentUrl}`;                        }
                    });
                    if (action in callbacks) {
                        callbacks[action](form, fd, response);
                    }
                },
                error: function (xhr) {
                    showError(xhr.status);
                },
                complete: function () {
                    closeLoader();
                }
            });
        }
        function getDataAttributes(elem, dataAttributes = ['action','page','sort']) {
            let results = {};
            dataAttributes.forEach(function (attribute) {
                let dataValue = $(elem).attr(`data-${attribute}`);
                if (typeof dataValue !== 'undefined')
                    results[attribute] = $(elem).attr(`data-${attribute}`);
            });
            return results;
        }
        //Comments
        function sortComments(){
            $('.tab-title-berakrt[data-tab=apps-b7]').attr('data-sort',$('.comments__select select').val());
        }
        sortComments();
        function replyComment(element){
            const parent = $(element).parents('[data-id]:eq(0)');
            let commentForm = $(`#comment_form`);
            let parentElement = commentForm.find('input[name=parent_id]');
            if (parentElement.length > 0){
                parentElement.val(parent.attr('data-id'));
            }else {
                commentForm.append(`<input type="hidden" name="parent_id" value="${parent.attr('data-id')}">`);
            }
            $(`.user-comments-tournoment__submit-top em span span`).html(`«در پاسخ به ${parent.attr('data-name')}» <i class="icon-close-circle-border" onclick="cancelCommentReply()"></i>`);
            $([document.documentElement, document.body]).animate({
                scrollTop: $('#comment-form-container').offset().top
            }, 500);
        }
        function cancelCommentReply(){
            $(`#comment_form input[name=parent_id]`).remove();
            $(`.user-comments-tournoment__submit-top em span span`).html('');
        }
        $(document).on('change','.comments__select select',function(){
            sortComments();
            $('.tab-title-berakrt[data-tab=apps-b7]').click();
        });
        function openFullscreen() {
            if (document.fullscreenEnabled){
                document.exitFullscreen();
            }
            if (document.documentElement.requestFullscreen) {
                document.documentElement.requestFullscreen();
            } else if (document.documentElement.webkitRequestFullscreen) { /* Safari */
                document.documentElement.webkitRequestFullscreen();
            } else if (document.documentElement.msRequestFullscreen) { /* IE11 */
                document.documentElement.msRequestFullscreen();
            }
        }
        function printBracket(){
            showLoader();
            const size = [400,600];
            let bracketWindow = window.open('', 'PRINT', `width=${size[0]},height=${size[1]},resizable=0`);
            bracketWindow.document.write(`<html>
                                            <head>
                                                ${document.querySelector('head').innerHTML}
                                                <style type="text/css" media="print">
                                                    @media print {
                                                        body {
                                                            print-color-adjust: exact;
                                                            -webkit-print-color-adjust: exact;
                                                        }
                                                    }
                                                    @page {
    size: 3000px auto;
    margin-left: 0px;
                                                        margin-right: 0px;
                                                        margin-top: 0px;
                                                        margin-bottom: 0px;
                                                        margin: 0;
                                                        print-color-adjust: exact;
                                                        -webkit-print-color-adjust: exact;
                                                    }
                                                </style>
                                            </head>
                                            <body class="print-bracket">
                                                <div class="tournament">
                                                    <div class="container">
                                                        <div class="head">
                                                            <div id="qrcode"></div>
                                                            <div class="competition-title"><a href="{{$competition->url()}}" title="{{$competition->title}}">{{$competition->title}}</a></div>
                                                        </div>
                                                        ${document.querySelector('.brackets').outerHTML}
                                                    </div>
                                                </div>
                                            </body>
                                        </html>`);
            bracketWindow.focus(); // necessary for IE >= 10*/
            const domListener = setInterval(function(){
                if (document.getElementsByClassName("print-bracket")){
                    try{
                        new QRCode(bracketWindow.document.getElementById('qrcode'), {
                            text: `{{$competition->url()}}`,
                            width: 128,
                            height: 128,
                            colorDark : "#000000",
                            colorLight : "#ffffff",
                            correctLevel : QRCode.CorrectLevel.H
                        });
                        closeLoader();
                        bracketWindow.print();
                        bracketWindow.document.close(); // necessary for IE >= 10
                        bracketWindow.close();
                    }catch (e){
                        //err
                    }
                    clearTimeout(domListener);
                }
            },300);
        }

        function sendTournamentComment(title,content, resetFormElement = null){
            event.preventDefault();
            var userTags = null;
            if($(resetFormElement).find('input[name="user_tags[]"]')){
                var userTags = [];
                $('input[name="user_tags[]"]').each(function() {
                    userTags.push($(this).val());
                });
            }

            let data = {
                _token: $('meta[name="csrf-token"]').attr('content'),
                content:content,
                parent_id:$(resetFormElement).find('input[name="parent_id"]').val(),
                userTags: userTags
            };
            if(title){
                data.title = title;
            }
            $.ajax({
                url: `{{route('competitions.single.action',[$competition->id,'action'=>'new-comment'])}}`,
                type: "POST",
                data: data,
                success: function(response){
                    Toast.fire({
                        'icon': response.ok?'success':'error',
                        'title': response.msg
                    });

                    if(response.ok){

                        $('.hatshtag_section').html('');
                        $(resetFormElement)[0].reset();
                        setTimeout(function () {
                            location = "#comment";
                            location.reload(true);
                        }, 1000);
                    }

                },
                error: function (xhr){
                    showError(xhr.status);
                }
            });
        }


    </script>
    <script>
        $(function () {
            var $tabs = $("#tabs");
            var animated = false;

            function isInViewport($el) {
                var elementTop = $el.offset().top;
                var elementBottom = elementTop + $el.outerHeight();

                var viewportTop = $(window).scrollTop();
                var viewportBottom = viewportTop + $(window).height();

                return elementBottom > viewportTop + 200 && elementTop < viewportBottom;
            }

            function animateScroll() {
                if (animated) return;
                animated = true;

                var maxScroll = $tabs[0].scrollWidth - $tabs.innerWidth();
                var delta = Math.max(120, maxScroll) * -1;

                // حرکت به سمت راست
                $tabs.animate({ scrollLeft: delta }, 1000, function () {

                    // برگرداندن به ابتدا
                    setTimeout(function () {

                        $tabs.animate({ scrollLeft: 0 }, 1100);
                    }, 300);
                });
            }

            $(window).on("scroll", function () {
                if (isInViewport($tabs)) {
                    animateScroll();
                }
            });

            // اگر کاربر اول بار همین‌جا بود
            if (isInViewport($tabs)) {
                animateScroll();
            }
        });
    </script>
    <script src="https://unpkg.com/dom-to-image-more/dist/dom-to-image-more.min.js"></script>
    <script>

        function takeScreenshot() {
            showLoader();
            const div1 = document.getElementById('tournament-information');


            const elements = [...document.querySelectorAll('[data-tabc^="apps-"]')]
                .filter(el => getComputedStyle(el).display !== 'none');
            const div2 = elements[0];


// temp container
            const temp = document.createElement('div');
            temp.classList.add('tournament')
            temp.style.background = '#fff';
            temp.style.padding = '30px';      // ✅ offset
            // temp.style.display = 'inline-block';
            // temp.style.direction = 'rtl';
            // temp.style.fontFamily = 'Vazirmatn, Tahoma, sans-serif';

// Clone divs
            const clone1 = div1.cloneNode(true)
            const el = clone1.querySelector('#map');
            el?.remove();
            const clone2 = div2.cloneNode(true);

// ✅ Add margin BETWEEN divs
            clone1.style.marginBottom = '20px';          // vertical spacing
// OR: clone1.style.marginLeft = '20px';     // horizontal spacing

            temp.appendChild(clone1);
            temp.appendChild(clone2);

// must be in DOM
            document.body.appendChild(temp);

            domtoimage.toPng(temp,{  copyStyle: true}).then(dataUrl => {
                const link = document.createElement('a');
                link.download = 'screenshot.png';
                link.href = dataUrl;
                link.click();

                document.body.removeChild(temp); // cleanup
                closeLoader();
            });

        }
    </script>
@endsection
