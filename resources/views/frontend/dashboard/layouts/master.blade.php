<!DOCTYPE html>
<html lang="fa" id="top" dir="rtl">
@include('frontend.layouts.helmet')
<body>
<div class="wrapper">
    @include('frontend.dashboard.layouts.header')
    <div class="container container--1500">
        <div class="panel-main">
            {{-- Panel Sidebar --}}
            @include('frontend.dashboard.layouts.sidebar')
            <div class="panel-body">
                @yield('content')
                {{-- Empty Message --}}
                <div class="empty-container" style="display:none;">
                    <div class="empty-body">
                        <div class="empty-body__main">
                            <span class="empty-body__main-icon icon-trash"></span>
                            <span class="empty-body__main-text">متاسفانه هنوز چیزی ثبت نشده است</span>
                        </div>
                    </div>
                </div>

                {{-- Request Loader Screen --}}
                <div class="request-loader">
                    <div class="loader-screen">
                        <div class="loader-animation">
{{--                            <img src="{{asset('assets/img/loader.gif')}}" alt="لطفا منتظر بمانید ...">--}}
                            <div class="loader-circle"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @include('frontend.layouts.footer')
</div>

{{--
<script src="https://cdn.tiny.cloud/1/b1p1ms89evvmkb1tv0dw837gvc3kk3jtdzcakm929zfpqvee/tinymce/7/tinymce.min.js" referrerpolicy="origin"></script>
--}}



<script src="{{asset('assets/js/tinymce/tinymce.min.js')}}" referrerpolicy="origin"></script>

<script src="{{asset('assets/js/app.js')}}"></script>
@include('frontend.global-scripts')
{{-- Dashboard Custom Scripts --}}
<script>
    let statusElem = $('.profile-bottom__bio p');
    let statusBtn = $('.profile-bottom__edit');
    statusElem.keypress(function(e){
        if(e.which === 13){
            statusBtn.find('em:eq(0)').text('ویرایش');
            statusBtn.toggleClass('active');
            updateStatus();
            return false;
        }else {
            return true;
        }
    });
    statusBtn.on('click',function(){
        if($(this).hasClass('active')){
            $(this).find('em:eq(0)').text('ویرایش');
            updateStatus();
        }else {
            statusElem.attr('contenteditable','true');
            statusElem.focus();
            $(this).find('em:eq(0)').text('ذخیره');
        }
        $(this).toggleClass('active');
    });
    function updateStatus(){
        statusElem.attr('contenteditable','false');
        statusElem.blur();
        let data = {
            _token: $('meta[name="csrf-token"]').attr('content'),
            user_status: statusElem.text(),
        };
        $.ajax({
            url: `{{route('dashboard.status.update')}}`,
            type: "PATCH",
            data: data,
            success: function(response){
                if(response.ok){
                    Toast.fire({
                        icon: 'success',
                        title: 'استاتوس با موفقیت تغییر یافت'
                    });
                }else {
                    Toast.fire({
                        icon: 'error',
                        title: response.err
                    });
                }
            }
        });
    }

    //Ajax Loading Component
    function ajaxLoadingTab(elem){
        $(elem).html(`<span ${$(elem).height() > 0?`style="height:${$(elem).height()}px;display:block;"`:``} class="tickets-body__header-title">در حال بارگذاری ...</span>`);
    }

    //Ajax Pagination Component
    function generatePagination(paginationContainerElem,currentPage,perPage,countAll){
        const countPages = Math.ceil(countAll / perPage);

        //dont Show Pagination If Has One Page
        if (countPages <= 1){
            $(paginationContainerElem).html('');
            return false;
        }

        let html = `<ul>`;

        //prev Page
        html += `<li data-page="${(currentPage - 1) > 0 ?(currentPage - 1):1}"><span class="icon-arr-r-no-r"></span></li>`;

        //Page Numbers
        let page = (currentPage - 4) > 0?currentPage - 4:1;
        for (page;(page <= (currentPage + 7) && page <= countPages);page++){
            html += `<li data-page="${page}" ${page === currentPage?'class="active"':''}><span>${page}</span></li>`;
        }

        //next Page
        html += `<li data-page="${(page) < countPages?page:page - 1}"><span class="icon-arr-l-no-l"></span></li>`;

        html += `</ul>`;
        $(paginationContainerElem).html(html);
    }
    $(".price-input").on("blur", null, function () {
        var $input = $(this),
            value = $input.val();
        if (value < 100000){
            $("#price-span").text("مبلغ درخواستی باید بیش از ۱۰۰ هزارتومان باشد");
            $input.val(0);
        }

    });
</script>
@yield('script','')
</body>
</html>
