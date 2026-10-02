@extends('frontend.dashboard.layouts.master')
@section('title','تیکت ها')
@section('content')
                <div class="tickets-body">
                    <div data-tabindex="tickets">
                        <div class="tickets-body__header">
                            <div class="tickets-body__header-title">تیکت های پشتیبانی</div>
                            <div class="tickets-body__header-tabs">
                                <div class="tab-title ">
                                    <div class="tab-title__item active"
                                         data-tab="all"
                                         data-parent="tickets">همه
                                    </div>
                                    <div class="tab-title__item"
                                         data-tab="waiting"
                                         data-parent="tickets"
                                        data-status="1">درانتظار پاسخ
                                    </div>
                                    <div class="tab-title__item"
                                         data-tab="answered"
                                         data-parent="tickets"
                                         data-status="2">پاسخ داده شده
                                    </div>
                                    <div class="tab-title__item"
                                         data-tab="closed"
                                         data-parent="tickets"
                                         data-status="4">بسته شده
                                    </div>
                                </div>
                            </div>
                            <div class="tickets-body__header-left">
                                <a href="{{route('dashboard.tickets.create')}}">ایجاد تیکت <span class="icon-plus"></span></a>
                                <span class="separator"></span>
                                <form method="GET" action="{{route('dashboard.tickets')}}">
                                    <input type="text" name="s" id="search-tickets" placeholder="جستجو">
                                    <button type="submit"><i class="icon-search"></i></button>
                                </form>
                            </div>
                        </div>
                        <div class="tab-content">
                            <div data-tabc="all" data-parent="tickets"></div>
                            <div data-tabc="waiting" data-parent="tickets"></div>
                            <div data-tabc="answered" data-parent="tickets"></div>
                            <div data-tabc="closed" data-parent="tickets"></div>
                        </div>
                    </div>
                    <div class="tickets-body__pagination"></div>
                </div>
@endsection
@section('script')
    <script>
        let ticketsData = {'page': 1}
        $(document).ready(function(){
            const urlParams = new URLSearchParams(window.location.search);
            if(urlParams.has('s')){
                ticketsData.s = urlParams.get('s');
                $('input#search-tickets').val(urlParams.get('s'));
            }
            ajaxTickets();
        });

        $(document).on('click','.tickets-body__pagination li[data-page]',function(){
            //Paginate Tickets
            $('.tickets-body').addClass('loading');
            ticketsData.page = $(this).data('page');
            ajaxTickets($('.tab-title__item.active').data('tab'));
        }).on('click','.tab-title__item',function (){
            $('.tickets-body').addClass('loading');
            ticketsData.page = 1;
            //Filter Tickets
            let status = $(this).data('status');
            if(status !== null){
                ticketsData.status = status;
            }else {
                delete ticketsData['status'];
            }
            ajaxTickets($(this).data('tab'));
        });

        function ajaxTickets(tab = 'all'){
            ajaxLoadingTab(`div[data-tabc=${tab}]`);
            $.ajax({
                url: `{{route('dashboard.tickets.ajax')}}`,
                type: "GET",
                data:ticketsData,
                success: function (response){
                    let html = '';
                    if (response.tickets.length > 0){
                        html += `<ul class="tickets-body__title">
                                    <li class="item__code item">شماره</li>
                                    <li class="item__title item">عنوان</li>
                                    <li class="item__update-date item">آخرین بروزرسانی</li>
                                    <li class="item__expert item">آخرین پیام توسط</li>
                                    <li class="item__status item">وضعیت</li>
                                    <li class="item__action item">عملیات</li>
                                </ul>`;
                        response.tickets.forEach(function(ticket){
                            html += `<ul class="content-list">
                                        <li class="item__code content-item">${ticket.id}</li>
                                        <li class="item__title content-item"><a href="${ticket.url}">${ticket.subject}</a></li>
                                        <li class="item__update-date content-item">${ticket.lastUpdate}</li>
                                        <li class="item__expert content-item">
                                            ${typeof ticket.updateBy !== 'undefined'?`<img src="${ticket.updateBy.avatar}" alt="${ticket.updateBy.displayName}"><span>${ticket.updateBy.displayName}</span>`:``}
                                        </li>
                                        <li class="item__status content-item">${ticket.status}</li>
                                        <li class="item__action content-item">
                                            <a href="${ticket.url}"><span>مشاهده</span>
                                            <span class="action-icon icon-message"></span>
                                            </a>
                                        </li>
                                    </ul>`;
                        });
                        generatePagination('.tickets-body__pagination',response.currentPage,response.perPage,response.countAll);
                        $(`div[data-tabc=${tab}]`).html(html);
                    }else {
                        $(`div[data-tabc=${tab}]`).html($('.empty-container').html());
                        $(`.tickets-body__pagination`).html('');
                    }
                    $('.tickets-body').removeClass('loading');
                },
                error: function (xhr){
                    showError(xhr.status);
                    $('.tickets-body').removeClass('loading');
                }
            });
        }
    </script>
@endsection
