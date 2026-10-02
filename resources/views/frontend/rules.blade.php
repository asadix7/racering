@extends('frontend.layouts.master')
@section('title','قوانین')

@section('content')
    @include('frontend.partials.faq-directory-styles')
    <style>
        .rules-directory { margin-top: 7rem; }
        .rules-directory summary { list-style: none; }
        .rules-directory summary::-webkit-details-marker { display: none; }
        .rules-directory details[open] .faq-directory__card-toggle { transform: rotate(-90deg); }
        .rules-directory .faq-directory__answer { overflow-wrap: anywhere; }
        .rules-directory .faq-directory__answer img { max-width: 100%; height: auto; }
        .rules-directory .faq-directory__answer a { color: #f10039; }
        .rules-directory .faq-directory__show-more button {
            background: transparent; border: 0; color: inherit; cursor: pointer;
        }
        .rules-directory .faq-directory__mobile-toggle { display: none; }
        @media (max-width: 991px) {
            .rules-directory > .container { padding: 0 16px; }
            .rules-directory .faq-directory__breadcrumb { display: none; }
            .rules-directory .faq-directory__hero { justify-content: center; margin-bottom: 20px; }
            .rules-directory .faq-directory__title { font-size: 16px; line-height: 24px; text-align: center; }
            .rules-directory .faq-directory__hero .faq-directory__ask { display: none; }
            .rules-directory .faq-directory__layout { flex-direction: column-reverse; gap: 20px; }
            .rules-directory .faq-directory__main { padding: 0; width: 100%; }
            .rules-directory .faq-directory__sidebar { flex: auto; max-width: none; width: 100%; }
            .rules-directory .faq-directory__surface { padding: 0; border: 0; background: transparent; }
            .rules-directory .faq-directory__search { margin-bottom: 20px; }
            .rules-directory .faq-directory__mobile-toggle { display: flex; }
            .rules-directory .faq-directory__sidebar-list { display: none; margin-top: 12px; }
            .rules-directory .faq-directory__sidebar-list.is-open { display: flex; }
        }
    </style>
    <section class="faq-directory rules-directory">
        <div class="container container--1500">
            <nav class="breadcrumb faq-directory__breadcrumb" aria-label="مسیر صفحه">
                <i class="icon-home2" aria-hidden="true"></i>
                <ul>
                    <li><a href="{{route('home')}}">آتوریت</a></li>
                    <li class="breadcrumb__last" aria-current="page">قوانین و مقررات</li>
                </ul>
            </nav>
            <div class="faq-directory__hero">
                <h1 class="faq-directory__title">شرایط و قوانین استفاده از خدمات آتوریت</h1>
                <div class="faq-directory__ask">
                    <span>درباره قوانین پرسش دارید؟</span>
                    <a class="faq-directory__ask-link" href="{{route('faq.create')}}">پرسیدن سوال <i class="icon-question-mark-border"></i></a>
                </div>
            </div>
            <div class="faq-directory__layout">
                <main class="faq-directory__main">
                    <div class="faq-directory__items" id="rules-items" aria-live="polite">
                        @forelse($rules as $rule)
                            <details class="faq-directory__card" name="rules">
                                <summary class="faq-directory__card-head">
                                    <span class="faq-directory__card-toggle" aria-hidden="true"><img src="{{asset('assets/img/faq-arrow-left-circle.svg')}}" alt=""></span>
                                    <h2 class="faq-directory__card-title">{{$rule->title}}</h2>
                                    <span class="faq-directory__tag">قوانین</span>
                                </summary>
                                <div class="faq-directory__card-body-inner">
                                    <div class="faq-directory__divider"></div>
                                    <div class="faq-directory__answer">{!! $rule->content !!}</div>
                                    <a class="faq-directory__action" href="{{$rule->url()}}">مشاهده مطلب</a>
                                </div>
                            </details>
                        @empty
                            <p class="faq-directory__status">مطلبی یافت نشد</p>
                        @endforelse
                    </div>
                    <div class="faq-directory__show-more" id="rules-more" @if($countAll <= $page * $limit) hidden @endif>
                        <button type="button" onclick="loadRules(false)">مشاهده بیشتر</button>
                        <div><span id="rules-remaining">{{max(0, $countAll - $page * $limit)}}</span><span>مطلب دیگر</span></div>
                    </div>
                </main>
                <aside class="faq-directory__sidebar" aria-label="دسترسی سریع به قوانین">
                    <div class="faq-directory__surface">
                        <form class="faq-directory__search" onsubmit="event.preventDefault(); loadRules(true)">
                            <button type="submit" aria-label="جستجو"><i class="icon-search"></i></button>
                            <input name="query" type="search" maxlength="255" placeholder="جستجو در قوانین" value="{{request('s')}}" aria-label="جستجو در قوانین">
                        </form>
                        <button type="button" class="faq-directory__mobile-toggle" aria-expanded="false" aria-controls="rules-links">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m6 9 6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span>همه قوانین</span>
                        </button>
                        <div class="faq-directory__sidebar-list" id="rules-links">
                            <a class="faq-directory__sidebar-link--active" href="{{route('rules')}}"><span>همه قوانین</span></a>
                            @foreach($allRules as $rule)
                                <a href="{{$rule->url()}}"><span>{{$rule->title}}</span></a>
                            @endforeach
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </section>
@endsection

@section('script')
    <script>
        let rulesPage = {{$page}};
        let rulesSearch = @json(request('s', ''));
        let rulesLoading = false;
        const rulesLimit = {{$limit}};
        const rulesArrow = @json(asset('assets/img/faq-arrow-left-circle.svg'));

        $('.rules-directory .faq-directory__mobile-toggle').on('click', function () {
            const open = $(this).attr('aria-expanded') !== 'true';
            $(this).attr('aria-expanded', String(open)).toggleClass('is-open', open);
            $('#rules-links').toggleClass('is-open', open);
        });

        function escapeRule(value) {
            return $('<div>').text(value || '').html();
        }

        function renderRule(item) {
            const $card = $('<details class="faq-directory__card" name="rules">');
            $card.html(`<summary class="faq-directory__card-head">
                <span class="faq-directory__card-toggle" aria-hidden="true"><img src="${rulesArrow}" alt=""></span>
                <h2 class="faq-directory__card-title">${escapeRule(item.title)}</h2>
                <span class="faq-directory__tag">قوانین</span>
                </summary><div class="faq-directory__card-body-inner">
                <div class="faq-directory__divider"></div>
                <div class="faq-directory__answer"></div>
                <a class="faq-directory__action">مشاهده مطلب</a></div>`);
            $card.find('.faq-directory__answer').html(item.content);
            $card.find('.faq-directory__action').attr('href', item.url);
            return $card;
        }

        function loadRules(reset) {
            if (rulesLoading) return;
            const nextPage = reset ? 1 : rulesPage + 1;
            const search = reset ? $('.rules-directory input[name=query]').val() : rulesSearch;
            rulesLoading = true;
            $('.rules-directory button[type=submit], #rules-more button').prop('disabled', true);
            $.ajax({
                url: @json(route('rules.ajax')),
                type: 'POST',
                data: {_token: $('meta[name="csrf-token"]').attr('content'), page: nextPage, search: search},
                success: function (response) {
                    const $items = $('#rules-items');
                    if (reset) {
                        $items.empty();
                        if (search || !response.items.length) $('<p class="faq-directory__status">').text(response.items.length
                            ? `نتیجه های یافت شده برای "${search}" :`
                            : `نتیجه ای برای "${search}" یافت نشد`).appendTo($items);
                    }
                    response.items.forEach(function (item) { $items.append(renderRule(item)); });
                    rulesPage = nextPage;
                    rulesSearch = search;
                    const remaining = Math.max(0, response.countAll - rulesLimit * rulesPage);
                    $('#rules-remaining').text(remaining);
                    $('#rules-more').prop('hidden', remaining === 0);
                },
                error: function () {
                    showDashToast('error', 'مشکلی در دریافت اطلاعات پیش آمد');
                },
                complete: function () {
                    rulesLoading = false;
                    $('.rules-directory button[type=submit], #rules-more button').prop('disabled', false);
                }
            });
        }
    </script>
@endsection
