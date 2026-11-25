@inject('requestData', 'Illuminate\Http\Request')
@extends('frontend.dashboard.layouts.master')
@section('title','لیست تورنومنت ها')
@section('content')
    <div class="mycomp mycomp--plays">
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
                   href="{{ route('dashboard.competitions.plays', ['status' => 0]) }}">همه</a>
                @foreach(config('app.competitionStatuses') as $type)
                    @if($type['status_id'] && $type['status_id'] < 6)
                        <a class="mycomp__toggle {{ $requestData->get('status') == $type['status_id'] ? 'is-active' : '' }}"
                           href="{{ route('dashboard.competitions.plays', ['status' => $type['status_id']]) }}">{{ @$type['name'] }}</a>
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
        let playsData = {'page': 1}

        $(document).ready(function(){
            const urlParams = new URLSearchParams(window.location.search);
            if(urlParams.has('s')){
                playsData.s = urlParams.get('s');
                $('.mycomp__search-input').val(urlParams.get('s'));
            }
            ajaxPlays();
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
            //Paginate Play History
            $('.mycomp').addClass('loading');
            playsData.page = $(this).data('page');
            ajaxPlays();
        });

        //Withdraw from a tournament
        $(document).on('click','.cansel_route',function(e){
            e.preventDefault();
            let link = $(this).attr('href');
            const quota = parseInt($(this).data('quota'), 10) || 1;

            // With several سهم in one competition, ask how many to withdraw first
            const pickCount = quota > 1 ? askWithdrawQuota(quota) : Promise.resolve(0);

            pickCount.then((count) => {
                if (count === null) return;
                if (count > 0 && count < quota) {
                    link += (link.indexOf('?') === -1 ? '?' : '&') + 'count=' + count;
                }
                confirmWithdraw(link);
            });
        });

        function askWithdrawQuota(quota){
            return new Promise((resolve) => {
                let options = '';
                for (let i = 1; i < quota; i++) options += `<option value="${i}">${i}</option>`;

                const $overlay = $(`<div class="dash-modal-overlay dash-modal-overlay--card">
                  <div class="dash-modal dash-modal--card withdraw-quota" role="dialog" aria-modal="true">
                    <div class="dash-modal__header">
                      <button type="button" class="dash-modal__close" aria-label="بستن"></button>
                    </div>
                    <div class="dash-modal__body">
                      <span class="dash-modal__icon" aria-hidden="true"></span>
                      <div class="dash-modal__texts">
                        <h4 class="dash-modal__title">شما با ${quota} سهم در این مسابقه ثبت‌نام کرده‌اید</h4>
                        <div class="dash-modal__desc"><p class="dash-modal__text">می‌خواهید از همه سهم‌ها انصراف دهید یا از تعداد مشخصی از آن‌ها؟</p></div>
                      </div>
                      <div class="withdraw-quota__options">
                        <label class="withdraw-quota__opt">
                          <input type="radio" name="withdraw_mode" value="all" checked>
                          <span class="withdraw-quota__radio" aria-hidden="true"></span>
                          <span class="withdraw-quota__label">انصراف از همه سهم‌ها (${quota})</span>
                        </label>
                        <label class="withdraw-quota__opt">
                          <input type="radio" name="withdraw_mode" value="some">
                          <span class="withdraw-quota__radio" aria-hidden="true"></span>
                          <span class="withdraw-quota__label">انصراف از تعداد مشخص:</span>
                          <span class="withdraw-quota__select-wrap"><select class="withdraw-quota__select" disabled>${options}</select></span>
                        </label>
                      </div>
                      <div class="dash-modal__actions">
                        <button type="button" class="dash-modal__btn dash-modal__btn--ghost">لغو</button>
                        <button type="button" class="dash-modal__btn dash-modal__btn--danger">ادامه</button>
                      </div>
                    </div>
                  </div></div>`).appendTo('body');

                const $select = $overlay.find('.withdraw-quota__select');
                $overlay.on('change', 'input[name=withdraw_mode]', function(){
                    $select.prop('disabled', $(this).val() !== 'some');
                });
                function close(v){ $overlay.removeClass('show'); setTimeout(() => $overlay.remove(), 200); resolve(v); }
                $overlay.find('.dash-modal__btn--danger').on('click', () => {
                    close($overlay.find('input[name=withdraw_mode]:checked').val() === 'some' ? parseInt($select.val(), 10) : 0);
                });
                $overlay.find('.dash-modal__btn--ghost, .dash-modal__close').on('click', () => close(null));
                $overlay.on('click', e => { if (e.target === $overlay[0]) close(null); });
                setTimeout(() => $overlay.addClass('show'), 10);
            });
        }

        function confirmWithdraw(link){
            showDashConfirm({
                variant: 'card',
                title: 'آیا از انصراف بازی مطمئن هستید؟',
                description: 'اگر تورنمنت شروع شده باشه همه مسابقات رو ۳- ۰ بازنده خواهید شد و هزینه ثبت نام برگشت داده نمیشود.',
                note: 'در صورتی که 48 ساعت قبل از شروع مسابقه درخواست انصراف بدهید هزینه ثبت نام برگشت داده میشود',
                confirmText: 'تایید',
                cancelText: 'لغو',
                danger: true,
            }).then((confirmed) => {
                if (confirmed) {
                    window.location.href = link;
                }
            });
        }

        function playBadgeModifier(statusId){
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

        function playRank(placement){
            if (!placement) return '-';
            const low = placement >= 10 ? ' mycomp__rank--low' : '';
            return `<span class="mycomp__rank${low}">${placement}</span>`;
        }

        function ajaxPlays(){
            ajaxLoadingTab('.matches-body__table');
            playsData.status = {{ (int) ($requestData->get('status') ?? 0) }};

            $.ajax({
                url: `{{route('dashboard.competitions.plays.ajax')}}`,
                type: "GET",
                data: playsData,
                success: function (response){
                    let html = '';
                    const competitions = response.competitions.filter(competition => competition && competition.status);
                    if (competitions.length > 0){
                        html += `<ul class="mycomp__table-list">
                                    <li class="mycomp__head">
                                        <span class="mycomp__cell mycomp__cell--name">مسابقه</span>
                                        <span class="mycomp__cell mycomp__cell--creator">گردآورنده</span>
                                        <span class="mycomp__cell mycomp__cell--date">تاریخ</span>
                                        <span class="mycomp__cell mycomp__cell--rank">رتبه من</span>
                                        <span class="mycomp__cell mycomp__cell--status">وضعیت</span>
                                        <span class="mycomp__cell mycomp__cell--action">عملیات</span>
                                    </li>`;
                        competitions.forEach(function(competition, index){
                            const badge = playBadgeModifier(competition.status.status_id);
                            const cancel = competition.game.cansel_route
                                ? `<a class="mycomp__action-btn cansel_route" data-quota="${competition.game.active_quota || 1}" href="${competition.game.cansel_route}">انصراف</a>`
                                : '';

                            if (index > 0) html += `<li class="mycomp__divider"></li>`;

                            html += `<li class="mycomp__row">
                                        <span class="mycomp__cell mycomp__cell--name">
                                            <a class="mycomp__cover" href="${competition.game.url}">
                                                <img src="${competition.game.image}" alt="${competition.game.name}">
                                            </a>
                                            <span class="mycomp__name-text">
                                                <a class="mycomp__name-title" href="${competition.url}" title="${competition.title}">${competition.title}</a>
                                                <a class="mycomp__name-game" href="${competition.game.url}">${competition.game.name}</a>
                                                <span class="mycomp__name-type">${competition.type}</span>
                                            </span>
                                        </span>
                                        <span class="mycomp__cell mycomp__cell--creator">
                                            <a class="mycomp__avatar" href="${competition.creator.url}" title="${competition.creator.displayName}">
                                                <img src="${competition.creator.avatar}" alt="${competition.creator.displayName}">
                                            </a>
                                        </span>
                                        <span class="mycomp__cell mycomp__cell--date"><span dir="ltr">${competition.createdAt}</span></span>
                                        <span class="mycomp__cell mycomp__cell--rank">${playRank(competition.game.placement)}</span>
                                        <span class="mycomp__cell mycomp__cell--status">
                                            <span class="mycomp__badge ${badge}">${competition.status.name}</span>
                                        </span>
                                        <span class="mycomp__cell mycomp__cell--action">${cancel}</span>
                                    </li>`;
                        });
                        html += `</ul>`;
                        generatePagination('.matches-body__pagination',response.currentPage,response.perPage,response.countAll);
                        $(`.matches-body__table`).html(html);
                    }else {
                        $(`.matches-body__table`).html($('.empty-container-notif').html());
                        $(`.matches-body__pagination`).html('');
                    }
                    $('.mycomp').removeClass('loading');
                },
                error: function (xhr){
                    showError(xhr.status);
                    $('.mycomp').removeClass('loading');
                }
            });
        }
    </script>
@endsection
