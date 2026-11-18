@inject('requestData', 'Illuminate\Http\Request')
@extends('frontend.dashboard.layouts.master')
@section('title','مسابقات ایجاد شده')
@section('body-class','dl-layout dl-wide')
@section('content')
    <div class="mycomp mycomp--created matches-body">
        <div class="mycomp__card">

            <div class="mycomp__title">
                <div class="mycomp__title-right">
                    <button type="button" class="mycomp__icon-btn mycomp__filter-toggle" aria-label="فیلترها" aria-expanded="false">
                        <span class="mycomp__icon mycomp__icon--menu"></span>
                    </button>
                    <h4 class="mycomp__title-text">مسابقات ایجاد شده من</h4>
                    <span class="mycomp__title-count"><span class="js-total-count">0</span> مسابقه</span>
                </div>

                <button type="button" class="mycomp__icon-btn mycomp__search-toggle" aria-label="جستجو" aria-expanded="false">
                    <span class="mycomp__icon mycomp__icon--search"></span>
                </button>
            </div>

            <form class="mycomp__search{{ $requestData->get('s') ? ' is-open' : '' }}" action="">
                <input type="hidden" name="status" value="{{ $requestData->get('status') ?? 0 }}">
                @if(!is_null($requestData->get('approval')))
                    <input type="hidden" name="approval" value="{{ $requestData->get('approval') }}">
                @endif
                <input class="mycomp__search-input" value="{{ $requestData->get('s') ?? '' }}" name="s" type="search" placeholder="جستجو">
            </form>

            <div class="mycomp__top">
                <div class="mycomp__switch">
                    <a class="mycomp__toggle {{ $requestData->get('status') == 0 && is_null($requestData->get('approval')) ? 'is-active' : '' }}"
                       href="{{ route('dashboard.competitions', ['status' => 0]) }}">همه</a>
                    @foreach(\App\Models\Enums\CompetitionApprovalStatus::all() as $approvalId => $approvalName)
                        <a class="mycomp__toggle {{ $requestData->get('approval') === (string) $approvalId ? 'is-active' : '' }}"
                           href="{{ route('dashboard.competitions', ['approval' => $approvalId]) }}">{{ $approvalName }}</a>
                    @endforeach
                    @foreach(config('app.competitionStatuses') as $type)
                        @if($type['status_id'])
                            <a class="mycomp__toggle {{ $requestData->get('status') == $type['status_id'] ? 'is-active' : '' }}"
                               href="{{ route('dashboard.competitions', ['status' => $type['status_id']]) }}">{{ trim(@$type['name']) }}</a>
                        @endif
                    @endforeach
                </div>

                <div class="mycomp__stats">
                    <div class="mycomp__stat">
                        <span class="mycomp__stat-badge mycomp__stat-badge--plain"><img src="{{ asset('assets/img/icons/mc-stat-active.svg') }}" alt=""></span>
                        <span class="mycomp__stat-text"><span class="mycomp__stat-value js-stat-active">0</span><span class="mycomp__stat-label">مسابقه فعال</span></span>
                    </div>
                    <div class="mycomp__stat">
                        <span class="mycomp__stat-badge"><img src="{{ asset('assets/img/icons/mc-stat-waiting.svg') }}" alt=""></span>
                        <span class="mycomp__stat-text"><span class="mycomp__stat-value js-stat-waiting">0</span><span class="mycomp__stat-label">در انتظار</span></span>
                    </div>
                    <div class="mycomp__stat">
                        <span class="mycomp__stat-badge"><img src="{{ asset('assets/img/icons/mc-stat-finished.svg') }}" alt=""></span>
                        <span class="mycomp__stat-text"><span class="mycomp__stat-value js-stat-finished">0</span><span class="mycomp__stat-label">پایان یافته</span></span>
                    </div>
                    <div class="mycomp__stat">
                        <span class="mycomp__stat-badge"><img src="{{ asset('assets/img/icons/mc-stat-canceled.svg') }}" alt=""></span>
                        <span class="mycomp__stat-text"><span class="mycomp__stat-value js-stat-canceled">0</span><span class="mycomp__stat-label">لغو شده</span></span>
                    </div>
                </div>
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
            const isOpen = $('.mycomp__top').toggleClass('is-open').hasClass('is-open');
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

        const iconBase = `{{ asset('assets/img/icons') }}/`;

        function escapeHtml(text){
            return $('<div>').text(text == null ? '' : String(text)).html();
        }

        // admin review state: green approved / red rejected / amber pending
        function approvalBadges(approval){
            if (!approval) return '';
            const modifier = approval.id === 1 ? 'mycomp__badge--green' : (approval.id === 2 ? 'mycomp__badge--red' : 'mycomp__badge--amber');
            let html = `<span class="mycomp__badge ${modifier}">${escapeHtml(approval.name)}</span>`;
            if (approval.pendingEdit) {
                html += `<span class="mycomp__badge mycomp__badge--amber" title="ویرایش در انتظار بررسی مدیریت">ویرایش در انتظار</span>`;
            }
            if (approval.note) {
                html += `<span class="mycomp__approval-note" title="${escapeHtml(approval.note)}">دلیل رد: ${escapeHtml(approval.note)}</span>`;
            }
            return html;
        }

        function renderStats(stats){
            if (!stats) return;
            $('.js-total-count').text(stats.total);
            $('.js-stat-active').text(stats.active);
            $('.js-stat-waiting').text(stats.waiting);
            $('.js-stat-finished').text(stats.finished);
            $('.js-stat-canceled').text(stats.canceled);
        }

        function competitionFillPercent(filled, capacity){
            filled = Number(filled) || 0;
            capacity = Number(capacity) || 0;
            if (capacity <= 0) return 0;
            return Math.min(100, Math.max(0, (filled / capacity) * 100)).toFixed(2);
        }

        function competitionPrize(allPrizes){
            const amount = Number(String(allPrizes).replace(/,/g, ''));
            if (!isNaN(amount) && amount > 0) {
                return {value: amount.toLocaleString('en-US'), unit: 'تومان'};
            }
            return {value: allPrizes, unit: ''};
        }

        function ajaxCompetitions(){
            ajaxLoadingTab('.matches-body__table');
            competitionsData.status = {{ (int) ($requestData->get('status') ?? 0) }} ;
            @if(in_array((string) $requestData->get('approval'), ['0', '1', '2'], true))
            competitionsData.approval = {{ (int) $requestData->get('approval') }};
            @endif

            $.ajax({
                url: `{{route('dashboard.competitions.ajax')}}`,
                type: "GET",
                data: competitionsData,
                success: function (response){
                    let html = '';
                    renderStats(response.stats);
                    if (response.competitions.length > 0){
                        html += `<ul class="mycomp__table-list">
                                    <li class="mycomp__head">
                                        <span class="mycomp__cell mycomp__cell--name">مسابقه</span>
                                        <span class="mycomp__cell mycomp__cell--status">وضعیت</span>
                                        <span class="mycomp__cell mycomp__cell--members">ظرفیت</span>
                                        <span class="mycomp__cell mycomp__cell--date">زمان</span>
                                        <span class="mycomp__cell mycomp__cell--prize">جایزه</span>
                                        <span class="mycomp__cell mycomp__cell--action">عملیات</span>
                                    </li>`;
                        let cards = '';
                        response.competitions.forEach(function(competition){
                            const badge = competitionBadgeModifier(competition.status.status_id);
                            const percent = competitionFillPercent(competition.filled, competition.capacity);
                            const prize = competitionPrize(competition.allPrizes);
                            const icon = (name) => `--ico:url('${iconBase}${name}.svg')`;

                            html += `<li class="mycomp__row">
                                        <span class="mycomp__cell mycomp__cell--name">
                                            <a class="mycomp__cover" href="${competition.game.url}">
                                                ${competition.game.image ? `<img src="${competition.game.image}" alt="${competition.game.name}">` : ''}
                                            </a>
                                            <span class="mycomp__name-text">
                                                <a class="mycomp__name-title" href="${competition.url}" title="${competition.title}">${competition.title}</a>
                                                <a class="mycomp__name-game" href="${competition.game.url}">${competition.game.name}</a>
                                                <span class="mycomp__name-type">${competition.type}</span>
                                            </span>
                                        </span>
                                        <span class="mycomp__cell mycomp__cell--status">
                                            <span class="mycomp__status-stack">
                                                <span class="mycomp__badge ${badge}">${competition.status.name}</span>
                                                ${approvalBadges(competition.approval)}
                                                ${competition.isAdmin ? `<span class="mycomp__badge mycomp__badge--purple" title="شما ادمین این مسابقه هستید">ادمین</span>` : ''}
                                            </span>
                                        </span>
                                        <span class="mycomp__cell mycomp__cell--members">
                                            <span class="mycomp__count">
                                                <span dir="ltr">${competition.filled}/${competition.capacity}</span>
                                                <span class="mycomp__ico" style="${icon('mc-profile-2user')}"></span>
                                            </span>
                                            <span class="mycomp__progress"><span class="mycomp__progress-track"><span class="mycomp__progress-fill" style="width:${percent}%"></span></span></span>
                                        </span>
                                        <span class="mycomp__cell mycomp__cell--date">
                                            <span class="mycomp__stack"><span dir="ltr">${competition.date}</span><span dir="ltr">${competition.time}</span></span>
                                            <span class="mycomp__ico" style="${icon('mc-calendar-2')}"></span>
                                        </span>
                                        <span class="mycomp__cell mycomp__cell--prize">
                                            <span class="mycomp__stack"><span class="mycomp__prize-value">${prize.value}</span>${prize.unit ? `<span class="mycomp__prize-unit">${prize.unit}</span>` : ''}</span>
                                            <span class="mycomp__ico" style="${icon('mc-trophy')}"></span>
                                        </span>
                                        <span class="mycomp__cell mycomp__cell--action">
                                            <a class="mycomp__manage" href="${competition.editUrl}">
                                                <img src="${iconBase}mc-arrow-square-right.svg" alt="">
                                                <span>مدیریت</span>
                                            </a>
                                        </span>
                                    </li>`;

                            cards += `<li class="mycomp__gcard">
                                        <div class="mycomp__gcard__cover">
                                            ${competition.game.image ? `<img src="${competition.game.image}" alt="${competition.game.name}">` : ''}
                                            <span class="mycomp__gcard__tag">${competition.isOnline ? `<img src="${iconBase}mc-wifi.svg" alt="">آنلاین` : 'حضوری'}</span>
                                        </div>
                                        <div class="mycomp__gcard__head">
                                            <a class="mycomp__gcard__title" href="${competition.url}">${competition.title}</a>
                                            <span class="mycomp__gcard__badge"><span class="mycomp__badge ${badge}">${competition.status.name}</span>${competition.isAdmin ? `<span class="mycomp__badge mycomp__badge--purple">ادمین</span>` : ''}</span>
                                        </div>
                                        ${competition.approval ? `<div class="mycomp__status-stack mycomp__status-stack--card">${approvalBadges(competition.approval)}</div>` : ''}
                                        <div class="mycomp__gcard__progress"><span class="mycomp__progress-track"><span class="mycomp__progress-fill" style="width:${percent}%"></span></span></div>
                                        <div class="mycomp__gcard__info">
                                            <span class="mycomp__gcard__meta">
                                                <span class="mycomp__gcard__game-ico" style="${icon('mc-game')}"></span>
                                                <a href="${competition.game.url}">${competition.game.name}</a>
                                            </span>
                                            <span class="mycomp__gcard__meta mycomp__gcard__meta--people">
                                                <span dir="ltr">${competition.filled}/${competition.capacity}</span>
                                                <span class="mycomp__gcard__ico" style="${icon('mc-people')}"></span>
                                            </span>
                                        </div>
                                        <div class="mycomp__gcard__foot">
                                            <div class="mycomp__gcard__row">
                                                <span class="mycomp__gcard__type">${competition.type}</span>
                                                <span class="mycomp__gcard__date" dir="ltr">${competition.time} - ${competition.date}</span>
                                            </div>
                                            <a class="mycomp__gcard__manage" href="${competition.editUrl}">
                                                <img src="${iconBase}mc-arrow-square-right-lg.svg" alt="">
                                                <span>مدیریت</span>
                                            </a>
                                        </div>
                                    </li>`;
                        });
                        html += `</ul><ul class="mycomp__cards">${cards}</ul>`;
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
