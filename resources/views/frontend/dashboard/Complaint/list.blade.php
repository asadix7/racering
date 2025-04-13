@extends('frontend.dashboard.layouts.master')
@section('title','اعتراض ها')
@section('content')
                <div class="tickets-body">
                    <div data-tabindex="tickets">
                        <div class="tickets-body__header">
                            <div class="tickets-body__header-title">درخواست های اعتراض</div>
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

        /*    if(typeof response.action_for_wall !== 'undefined' && response.action_for_wall ==1 ){
            }
*/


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
                url: `{{route('dashboard.complaints.ajax')}}`,
                type: "GET",
                data:ticketsData,
                success: function (response){
                    let html = '';
                    if (response.rows.length > 0){
                        html += `<ul class="tickets-body__title" style="align-items: center;border-bottom: 1px solid #e9ecee;">
                                    <li class="item__code item border-0">شماره</li>
                                    <li class="item__title item border-0">عنوان</li>
                                    <li class="item__title item border-0">درخواست دهنده</li>
                                    <li class="item__title item border-0">مسابقه</li>
                                    <li class="item__title item border-0">نتیجه بازی</li>
                                    <li class="item__update-date item border-0">بروزرسانی</li>
                                    <li class="item__status item text-center border-0">وضعیت</li>
                                    <li class="item__action item justify-content-center border-0">عملیات</li>
                                </ul>`;
                        response.rows.forEach(function(row){

                            let  matchData =" - ";

                            if(row.matchResult!="-"){
                                matchData = `<span>${row.matchResult.host.displayNameLink}  ( ${row.matchResult.host.score} ) <span>
                                                -
                                            <span>${row.matchResult.guest.displayNameLink} ( ${row.matchResult.guest.score}) <span>`;
                            }
                            html += `<ul class="content-list">
                                        <li  data-value="شماره" class="item__code content-item">${row.complaintID}</li>
                                        <li  data-value="عنوان" class="item__title content-item"><a href="${row.url}">${row.subject}</a></li>
                                        <li  data-value="درخواست دهنده" class="item__title content-item">${row.nameWithLink}</li>
                                        <li  data-value="مسابقه" class="item__title content-item">${row.competitionManageUrl}</li>

                                        <li class="item__title content-item"  data-value="نتیجه بازی">
                                            ${matchData}
                                        </li>
                                        <li class="item__update-date content-item"  data-value="بروزرسانی">${row.lastUpdate}</li>

                                        <li  data-value="وضعیت" class="item__status content-item text-center justify-content-start">${row.complaintStatus}</li>
                                        <li  data-value="عملیات"class="item__action content-item justify-content-center">
                                            <a href="${row.url}"><span class="icon icon-eye bg-success text-white p-2" style="border-radius:5px;"></span>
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
