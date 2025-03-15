@extends('frontend.dashboard.layouts.master')
@section('title','سوابق مالی')
@section('content')
    <style>
        ul.green-row li.content-item , li.green-row  {
            color: #3DAA4F !important;
        }
        ul.red-row li.content-item , li.red-row  {
            color: #DD293F !important;
        }
        ul li.content-item > a {
            color: #DD293F !important;
        }

    </style>
    <div class="financial-records-body">
        <div data-tabindex="financial-records">

            <div class="financial-records-body__header">
                <div class="financial-records-body__header-title">سوابق مالی</div>
                <div class="financial-records-body__header-tabs">
                    <div class="tab-title">
                        <div class="tab-title__item active"
                             data-tab="all"
                             data-parent="financial-records">همه
                        </div>
                        <div class="tab-title__item"
                             data-tab="successful-operation"
                             data-parent="financial-records"
                             data-status="2">عملیات موفق
                        </div>
                        <div class="tab-title__item"
                             data-tab="failed-operation"
                             data-parent="financial-records"
                             data-status="0">عملیات ناموفق
                        </div>
                    </div>

                </div>
                <div class="financial-records-body__header-left">
                    <a href="{{route('dashboard.checkouts')}}"> لیست تسویه ها </a>

                    <span class="separator"></span>

                    <a href="{{route('dashboard.wallet')}}">  درخواست تسویه جدید</a>

                    <span class="separator"></span>
                    <a href="{{route('dashboard.WalletTransactions')}}">گزارشات کیف پول</a>
                    <span class="separator"></span>
                    <a href="{{route('dashboard.wallet')}}">افزایش کیف پول<span class="icon-plus"></span></a>


                </div>
            </div>
            <div class="tab-content">
                <div data-tabc="all" data-parent="financial-records"></div>
                <div data-tabc="successful-operation" data-parent="financial-records"></div>
                <div data-tabc="failed-operation" data-parent="financial-records"></div>
            </div>
        </div>
        <div class="financial-records-body__pagination"></div>
    </div>

@endsection
@section('script')
    <script>
        let paymentsData = {'page': 1}
        $(document).ready(function(){
            ajaxPayments();
        });

        $(document).on('click','.financial-records-body__pagination li[data-page]',function(){
            //Paginate Tickets
            $('.financial-records-body').addClass('loading');
            paymentsData.page = $(this).data('page');
            ajaxPayments($('.tab-title__item.active').data('tab'));
        }).on('click','.financial-records-body .tab-title__item',function(){
            $('.financial-records-body').addClass('loading');
            //Filter Tickets
            let status = $(this).data('status');
            paymentsData.page = 1;
            if(status !== null){
                paymentsData.status = status;
            }else {
                delete paymentsData['status'];
            }
            ajaxPayments($(this).data('tab'));
        });

        function ajaxPayments(tab = 'all'){
            ajaxLoadingTab(`div[data-tabc=${tab}]`);
            $.ajax({
                url: `{{route('dashboard.payments.ajax')}}`,
                type: "GET",
                data: paymentsData,
                success: function (response){
                    let html = '';
                    if (response.payments.length > 0){
                        html += `<ul class="financial-records-body__title">
                                    <li class="item__row item">ردیف</li>
                                    <li class="item__code item">شماره</li>
                                    <li class="item__title item">عنوان و بابت</li>
                                    <li class="item__type item">نوع</li>
                                    <li class="item__type item" >کد رهگیری</li>

                                    <li class="item__create-date ">تاریخ ایجاد</li>
                                    <li class="item__pay-date ">تاریخ پرداخت</li>
                                    <li class="item__price item">مبلغ <span>تومان</span></li>
                                    <li class="item__price item">کد تخفیف</li>
                                </ul>`;
                        let rowCounter = (response.currentPage * response.perPage) + 1 - response.perPage;
                        response.payments.forEach(function(payment){
                            if(payment.hasOwnProperty("id")){
                                let DiscountData = payment.discount[0];
                                let titleLink = (payment.hasOwnProperty("titleLink") && payment.titleLink != null )  ?  payment.titleLink : "" ;
                                let colorClass = payment.color =="green" ? "green-row" : "red-row" ;
                                html += `<ul class="content-list ">
                                        <li data-value="ردیف" class="item__row content-item overflow-auto">${rowCounter}</li>
                                        <li data-value="شماره" class="item__code content-item overflow-auto">${payment.id}</li>
                                        <li data-value="عنوان و بابت" class="item__title content-item overflow-auto">
                                                ${payment.title} - ${titleLink}
                                        </li>
                                        <li data-value="نوع" class="item__type content-item overflow-auto">${payment.type}</li>
                                        <li data-value="کد رهگیری" class="item__type content-item overflow-auto">${payment.payment_id ?? payment.competition_id}</li>

                                        <li data-value="تاریخ ایجاد" class="item__create-date  ${colorClass}  content-item overflow-auto">${payment.createdAt}</li>
                                        <li data-value="تاریخ پرداخت" class="item__create-date content-item overflow-auto  mr-xl-3">${payment.payedAt?payment.payedAt:'پرداخت نشده'}</li>
                                        <li data-value="مبلغ" class="item__price content-item ${colorClass} overflow-auto">${payment.amount}</li>
                                        <li data-value="کد تخفیف" class="item__price content-item overflow-auto">${DiscountData}</li>

                                    </ul>`;
                                rowCounter++;
                            }

                        });
                        generatePagination('.financial-records-body__pagination',response.currentPage,response.perPage,response.countAll);
                        $(`div[data-tabc=${tab}]`).html(html);
                    }else {
                        $(`div[data-tabc=${tab}]`).html($('.empty-container').html());
                        $(`.financial-records-body__pagination`).html('');
                    }
                    $('.financial-records-body').removeClass('loading');
                },
                error: function (xhr){
                    showError(xhr.status);
                    $('.financial-records-body').removeClass('loading');
                }
            });
        }
        $(document).on('click','.completeOrder',function(){
            $.ajax({
                url: $(this).data('url'),
                type: "POST",
                beforeSend: function(){
                    Swal.fire({
                        title: 'انتقال به درگاه پرداخت ...',
                        allowEscapeKey: false,
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading()
                        }
                    });
                },
                success: function(response){
                    if(response.ok){
                        Swal.fire({
                            title: 'در حال انتقال ...',
                            icon: 'success',
                        });
                        window.location.href = response.result.action;
                    }else {
                        Swal.fire({
                            title: 'خطا',
                            text: response.error,
                            icon: 'error',
                        });
                    }
                },
                error: function(){
                    Swal.fire({
                        title: 'مشکلی در انتقال به درگاه رخ داد',
                        icon: 'error',
                    });
                }
            });
        });
    </script>
@endsection
