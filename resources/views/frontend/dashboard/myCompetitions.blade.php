@inject('requestData', 'Illuminate\Http\Request')
@extends('frontend.dashboard.layouts.master')
@section('title','مسابقات ایجاد شده')
@section('content')
    <div class="mycomp matches-body">
        <div class="mycomp__card">

            <div class="mycomp__title">
                <div class="mycomp__title-right">
                    <button type="button" class="mycomp__icon-btn mycomp__filter-toggle" aria-label="فیلترها" aria-expanded="false">
                        <span class="mycomp__icon mycomp__icon--menu"></span>
                    </button>
                    <h4 class="mycomp__title-text">تورنمنت ها</h4>
                </div>

                <button type="button" class="mycomp__icon-btn mycomp__search-toggle" aria-label="جستجو" aria-expanded="false">
                    <span class="mycomp__icon mycomp__icon--search"></span>
                </button>
            </div>

            <form class="mycomp__search{{ $requestData->get('s') ? ' is-open' : '' }}" action="">
                <input type="hidden" name="status" value="{{ $requestData->get('status') ?? 0 }}">
                <input class="mycomp__search-input" value="{{ $requestData->get('s') ?? '' }}" name="s" type="search" placeholder="جستجو">
            </form>

            <div class="mycomp__switch">
                <a class="mycomp__toggle {{ $requestData->get('status') == 0 ? 'is-active' : '' }}"
                   href="{{ route('dashboard.competitions', ['status' => 0]) }}">همه</a>
                @foreach(config('app.competitionStatuses') as $type)
                    @if($type['status_id'])
                        <a class="mycomp__toggle {{ $requestData->get('status') == $type['status_id'] ? 'is-active' : '' }}"
                           href="{{ route('dashboard.competitions', ['status' => $type['status_id']]) }}">{{ @$type['name'] }}</a>
                    @endif
                @endforeach
            </div>

            <div class="matches-body__table"></div>
            <div class="matches-body__pagination mycomp__pagination"></div>
        </div>
    </div>
@endsection
@section('script')
    <script>
        let competitionsData = {'page': 1}

        $(document).ready(function(){
            const urlParams = new URLSearchParams(window.location.search);
            if(urlParams.has('s')){
                competitionsData.s = urlParams.get('s');
                $('.mycomp__search-input').val(urlParams.get('s'));
            }
            ajaxCompetitions();
        });

        //Toggle the search field
        $(document).on('click','.mycomp__search-toggle',function(){
            const form = $('.mycomp__search').toggleClass('is-open');
            $(this).attr('aria-expanded', form.hasClass('is-open'));
            if (form.hasClass('is-open')) form.find('.mycomp__search-input').trigger('focus');
        });

        //Toggle the status filters on mobile
        $(document).on('click','.mycomp__filter-toggle',function(){
            const isOpen = $('.mycomp__switch').toggleClass('is-open').hasClass('is-open');
            $(this).attr('aria-expanded', isOpen);
        });

        $(document).on('click','.matches-body__pagination li[data-page]',function(){
            //Paginate Competitions
            $('.matches-body').addClass('loading');
            competitionsData.page = $(this).data('page');
            ajaxCompetitions();
        });

        function competitionBadgeModifier(statusId){
            switch (statusId) {
                case 1: return 'mycomp__badge--blue';
                case 2: return 'mycomp__badge--pink';
                case 3: return 'mycomp__badge--green';
                case 4: return 'mycomp__badge--grey';
                case 5: return 'mycomp__badge--red';
                case 6: return 'mycomp__badge--amber';
                default: return 'mycomp__badge--grey';
            }
        }

        function ajaxCompetitions(){
            ajaxLoadingTab('.matches-body__table');
            competitionsData.status = {{$requestData->get('status') ?? 0 }} ;

            $.ajax({
                url: `{{route('dashboard.competitions.ajax')}}`,
                type: "GET",
                data: competitionsData,
                success: function (response){
                    let html = '';
                    if (response.competitions.length > 0){
                        html += `<ul class="mycomp__table-list">
                                    <li class="mycomp__head">
                                        <span class="mycomp__cell mycomp__cell--name">نام مسابقه</span>
                                        <span class="mycomp__cell mycomp__cell--game">بازی</span>
                                        <span class="mycomp__cell mycomp__cell--type">نوع بازی</span>
                                        <span class="mycomp__cell mycomp__cell--prize">جایزه</span>
                                        <span class="mycomp__cell mycomp__cell--date">تاریخ</span>
                                        <span class="mycomp__cell mycomp__cell--members">شرکت کننده</span>
                                        <span class="mycomp__cell mycomp__cell--status">وضعیت</span>
                                        <span class="mycomp__cell mycomp__cell--action">عملیات</span>
                                    </li>`;
                        response.competitions.forEach(function(competition, index){
                            const badge = competitionBadgeModifier(competition.status.status_id);

                            if (index > 0) html += `<li class="mycomp__divider"></li>`;

                            html += `<li class="mycomp__row">
                                        <span class="mycomp__cell mycomp__cell--name"><a href="${competition.url}">${competition.title}</a></span>
                                        <span class="mycomp__cell mycomp__cell--game"><a href="${competition.game.url}">${competition.game.name}</a></span>
                                        <span class="mycomp__cell mycomp__cell--type">${competition.type}</span>
                                        <span class="mycomp__cell mycomp__cell--prize">${competition.allPrizes}</span>
                                        <span class="mycomp__cell mycomp__cell--date">${competition.createdAt}</span>
                                        <span class="mycomp__cell mycomp__cell--members">
                                            <span class="mycomp__participants">
                                                <span>${competition.filled}</span>
                                                <span class="mycomp__participants-sep">/</span>
                                                <span>${competition.capacity}</span>
                                            </span>
                                        </span>
                                        <span class="mycomp__cell mycomp__cell--status">
                                            <span class="mycomp__badge ${badge}">${competition.status.name}</span>
                                        </span>
                                        <span class="mycomp__cell mycomp__cell--action">
                                            <a class="mycomp__action-btn" href="${competition.editUrl}">مدیریت</a>
                                        </span>
                                    </li>`;
                        });
                        html += `</ul>`;
                        generatePagination('.matches-body__pagination',response.currentPage,response.perPage,response.countAll);
                        $(`.matches-body__table`).html(html);
                    }else {
                        $(`.matches-body__table`).html($('.empty-container-notif').html());
                        $(`.matches-body__pagination`).html('');
                    }
                    $('.matches-body').removeClass('loading');
                },
                error: function (xhr){
                    showError(xhr.status);
                    $('.matches-body').removeClass('loading');
                }
            });
        }
    </script>
@endsection
