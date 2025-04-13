@extends('frontend.dashboard.layouts.master')
@section('title','کدتخفیف ها')
@section('content')
                <div class="tickets-body">
                    <div data-tabindex="tickets">
                        <div class="tickets-body__header">
                            <div class="tickets-body__header-title">کد تخفیف برای شرکت کنندگان</div>
                            <div class="tickets-body__header-tabs">
                                <div class="tab-title ">
                                    <div class="tab-title__item active"
                                         data-tab="all"
                                         data-parent="tickets">همه
                                    </div>

                                    @foreach($statues as $value => $name)

                                        <div class="tab-title__item tab{{ $value}}"
                                             data-tab="tab{{ $value}}"

                                             data-parent="tickets"
                                             data-status="{{ $value  }}">{{ $name  }}
                                        </div>

                                    @endforeach

                                </div>
                            </div>
                            <a href="{{route("dashboard.competitionCoupon.add")}}" class="popup-button">
                                ایجاد کد جدید
                            </a>

                        </div>
                        <div class="tab-content">
                            <div data-tabc="all" data-parent="tickets"></div>
                            @foreach($statues as $value => $name)
                                <div data-tabc="tab{{ $value  }}" data-parent="tickets"></div>
                            @endforeach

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

            if(urlParams.has('type')){
                let type = urlParams.get('type');
                $(`.tab${type}`).trigger("click");
            }

            ajaxList();
        });

        $(document).on('click','.tickets-body__pagination li[data-page]',function(){
            //Paginate Tickets
            $('.tickets-body').addClass('loading');
            ticketsData.page = $(this).data('page');
            ajaxList($('.tab-title__item.active').data('tab'));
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
            ajaxList($(this).data('tab'));
        });

        function ajaxList(tab = 'all'){

            ajaxLoadingTab(`div[data-tabc=${tab}]`);

            $.ajax({
                url: `{{route('dashboard.competitionCoupon.ajax')}}`,
                type: "GET",
                data:ticketsData,
                success: function (response){
                    let html = '';
                    if (response.rows.length > 0){
                        html += `<ul class="tickets-body__title">
                                    <li class="item__code item">شماره</li>
                                    <li class="item__title item">نام مسابقه</li>
                                    <li class="item__title item">کد تخفیف</li>
                                    <li class="item__title item">مبلغ</li>
                                    <li class="item__update-date item">آخرین بروزرسانی</li>
                                    <li class="item__status item">وضعیت</li>
                                    <li class="item__action item justify-content-center">عملیات</li>
                                </ul>`;
                        response.rows.forEach(function(row){
                            let DeleteUlr = row.url == "-" ? "-" :
                                `<a style="border-radius: 5px;" class="bg-danger text-white py-1 px-2" href="${row.url}"><span>حذف</span>
                                            </a>` ;
                            html += `<ul class="content-list">
                                        <li data-value="شماره" class="item__code content-item text-center justify-content-center">${row.id}</li>
                                        <li data-value="نام مسابقه" class="item__title content-item text-center justify-content-center"><a href="${row.competition}">${row.competition}</a></li>
                                        <li data-value="کد تخفیف" class="item__title content-item text-center justify-content-center" style="word-break: break-all;">${row.code}</li>
                                        <li data-value="مبلغ" class="item__title content-item text-center justify-content-center">${row.amount}</li>


                                        <li data-value="آخرین بروزرسانی" class="item__update-date content-item justify-content-center text-center">${row.created_at}</li>

                                        <li data-value="وضعیت" class="item__status content-item justify-content-center text-center">${row.status}</li>

                                        <li data-value="عملیات" class="item__action content-item justify-content-center text-center">
                                           ${DeleteUlr}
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
                    // بررسی وجود `responseJSON`
                    if (xhr.responseJSON) {
                        // گرفتن پیام خطا از `msg`
                        var errorMessage = xhr.responseJSON.msg;
                        // نمایش پیام خطا (یا هر عملیات دیگر)
                        Toast.fire({
                            'icon': 'error',
                            'title': errorMessage
                        });
                    }else{
                        showError(xhr.status);

                    }
                    $('.tickets-body').removeClass('loading');
                }
            });
        }
    </script>
@endsection
