@extends('frontend.layouts.master')
@section('title','قوانین')
@section('content')
    <div class="faq-list-menu-container">
        <div class="container container--1500">
            <div class="row">
                <div class="col-24">
                    <div class="faq-list-menu">
                        <div class="faq-list-menu__right">
                            <span style="margin-bottom: 34px;margin-top: 14px;">شرایط و قوانین استفاده از سرویس‌ها و خدمات آتوریت</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="faq-list">
        <div class="container container--1500">
            <div class="row p30">
                <div class="col-xl-6 col-lg-7 col-md-8 col-24">
                    <div class="faq-list-right">
                        <div class="faq-list-right__content">
                            <form onsubmit="searchRule(this)">
                                <input name="query" type="search" maxlength="255" placeholder="جستجو مطلب خاصی ...">
                                <button><i class="icon-search"></i></button>
                            </form>
                            <ul>
                                @foreach($allRules as $rule)
                                    <li><a href="{{$rule->url()}}">{{$rule->title}}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="col-xl-18 col-lg-17 col-md-16 col-24">
                    <div class="faq-list-left">
                        <div class="faq-list-left__breadcrumb"></div>
                        <div class="faq-list-left__items">
                            @isset($search)
                                <div class="faq-list-left-items">
                                    <div><p>{{count($list) > 0?"نتیجه های یافت شده برای \"{$search}\" : ":"نتیجه ای برای \"{$search}\" یافت نشد"}}</p></div>
                                </div>
                            @endisset
                            @if(count($rules) > 0)
                                @foreach($rules as $rule)
                                    <div class="faq-list-left-items">
                                        <a href="{{$rule->url()}}"><h2>{{$rule->title}}</h2></a>
                                        <div>
                                            <p>{{$rule->excerpt()}}</p>
                                            <a href="{{$rule->url()}}">مشاهده مطلب</a>
                                        </div>
                                    </div>
                                @endforeach
                            @elseif(!isset($search))
                                <div class="faq-list-left__show-items">
                                    <div>
                                        <span>مطلبی یافت نشد</span>
                                    </div>
                                </div>
                            @endif
                            @if($countAll > ($page * $limit))
                                <div class="faq-list-left__show-items">
                                    <a {{isset($search)?"data-search=".urlencode($search):""}} onclick="showMore(this)">مشاهده بیشتر</a>
                                    <div>
                                        <span class="countRemain">{{$countAll - ($page * $limit)}}</span>
                                        <span>مطلب دیگر</span>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@section('script')
    <script>
        let page = {{$page+1}};
        let limit = {{$limit}};
        function showMore(element){
            $(element).addClass('active');
            let data = {
                _token: $('meta[name="csrf-token"]').attr('content'),
                page: page
            };
            if($(element).data('search')){
                data.search = decodeURIComponent($(element).data('search'));
            }
            if($(element).data('category')){
                data.category_id = $(element).data('category');
            }

            $.ajax({
                url: `{{route('rules.ajax')}}`,
                type: "POST",
                data: data,
                success: function(response){
                    let html = ``;
                    response.items.map(function(item){
                        html += `<div class="faq-list-left-items">
                                    <a href="${item.url}"><h2>${item.title}</h2></a>
                                    <div>
                                        <p>${item.excerpt}</p>
                                        <a href="${item.url}">مشاهده مطلب</a>
                                    </div>
                                </div>`;
                    });
                    $(html).insertBefore($(element).parent());
                    const countRemain = response.countAll - (limit * page);
                    if(countRemain > 0){
                        $('.countRemain').text(countRemain);
                    }else {
                        $(element).parent().remove();
                    }
                    $(element).removeClass('active');
                    page++;
                },
                error: function(){
                    Toast.fire({
                        'title': 'مشکلی در دریافت اطلاعات پیش آمد',
                        'icon': 'error'
                    });
                }
            });
        }
        function searchRule(form){
            event.preventDefault();
            page = 1;
            let data = {
                _token: $('meta[name="csrf-token"]').attr('content'),
                page: page,
                search: $(form).children('[name=query]').val()
            };
            $.ajax({
                url: `{{route('rules.ajax')}}`,
                type: "POST",
                data: data,
                success: function(response){
                    let html = ``;
                    html += `<div class="faq-list-left-items">
                                <div><p>${response.items.length === 0?`نتیجه ای برای "${$(form).children('[name=query]').val()}" یافت نشد`:`نتیجه های یافت شده برای "${$(form).children('[name=query]').val()}" :`}</p></div>
                            </div>`;
                    response.items.map(function(item){
                        html += `<div class="faq-list-left-items">
                                    <a href="${item.url}"><h2>${item.title}</h2></a>
                                    <div>
                                        <p>${item.excerpt}</p>
                                        <a href="${item.url}">مشاهده مطلب</a>
                                    </div>
                                </div>`;
                    });
                    const countRemain = response.countAll - (limit * page);
                    if(countRemain > 0){
                        html += `<div class="faq-list-left__show-items">
                                    <a data-search="${encodeURIComponent($(form).children('[name=query]').val())}" onclick="showMore(this)">مشاهده بیشتر</a>
                                    <div>
                                        <span class="countRemain">${countRemain}</span>
                                        <span>مطلب دیگر</span>
                                    </div>
                                </div>`;
                    }
                    $('.faq-list-left__items').html(html);
                    page++;
                },
                error: function(){
                    Toast.fire({
                        'title': 'مشکلی در دریافت اطلاعات پیش آمد',
                        'icon': 'error'
                    });
                }
            });
        }
    </script>
@endsection
