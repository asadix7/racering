@inject('requestData', 'Illuminate\Http\Request')
@extends('admin.layouts.master')
@section('title','نظرات')
@section('content')
    <style>
        .comment-filter .active {
            background-color: #fff;
            color: black;
        }
    </style>
    <div class="main-content side-content pt-0 mt-3">
        <div class="container-fluid ">
            <div class="inner-body">
                <div class="page-header comment-filter">
                    <h2 class="main-content-title tx-24 mg-b-5">گزارش خطا </h2>


                    <ol class="breadcrumb">
                        <li class="breadcrumb-item active"><a href="{{route('admin.home')}}">داشبورد</a></li>
                        <li class="breadcrumb-item" aria-current="page">گزارشات </li>
                    </ol>
                </div>
                <div class="row row-sm">
                    <div class="col-sm-12 col-md-12 col-lg-12 col-xl-12 grid-margin">
                        <div class="card">
                            <div class="card-body">
                                <div class="tab-content mt-3" id="nav-tabContent">
                                    <div role="tabpanel">
                                        <div class="row row-sm">
                                            @if($reports->count() > 0)
                                                <ul class="comments">
                                                    @foreach($reports as $report)
                                                        <?php
                                                                $reportable = $report->reportable;
                                                                $reportableType = class_basename($report->reportable_type);

                                                                // Check if reportable item exists
                                                                if (!$reportable || empty($reportable)) {
                                                                    continue;
                                                                    $commentLink = '#';
                                                                    $title = 'آیتم حذف شده';
                                                                    $content = 'این آیتم از سیستم حذف شده است';
                                                                } else if ($reportableType === 'Comment') {
                                                                    // Check if comment and its commentable exist
                                                                    if ($reportable->commentable) {
                                                                        $commentLink = $reportable->commentable->url()."?did={$reportable->id}";
                                                                    } else {
                                                                        $commentLink = '#';
                                                                    }
                                                                    $title = $reportable->title();
                                                                    $content = $reportable->content;
                                                                } else if ($reportableType === 'Tweet') {
                                                                    // Check if tweet and its user exist
                                                                    $commentLink = $reportable->url()."?did={$reportable->id}";

                                                                    $title = $reportable->title ?? 'Tweet';
                                                                    $content = $reportable->content['text'] ?? '';
                                                                } else {
                                                                    $commentLink = '#';
                                                                    $title = 'Unknown';
                                                                    $content = '';
                                                                }
                                                        ?>
                                                        <li data-id="{{$report->id}}" class="">
                                                            <div class="head">
                                                                <span class="title">
                                                                    <a href="{{$commentLink}}">
                                                                        {{$title}} ({{$reportableType}})
                                                                    </a></span>
                                                                <span class="title"> کاربر منتشر کننده :  {{$reportable->user->UserRealName()}} </span>
                                                                <span class="title"> تاریخ انتشار  :  {{ Pdate($reportable->created_at) }} </span>
                                                                <span class="title">کاربر گزارش دهنده :  {{$report->user->fname}} </span>
                                                                <a href="{{$commentLink}}" class="type">{{$title}}</a>

                                                                <span class="time">{{verta($reportable->created_at)->format('Y-n-j H:i')}}</span>
                                                           {{--     <div class="actions">
                                                                    <form method="POST" action="{{route('admin.comments.action')}}">
                                                                        <input type="hidden" name="comment_id" value="{{$report->id}}">
                                                                        <label>
                                                                            <select class="form-control" name="status">
                                                                                <option value="-1">حذف</option>
                                                                            </select>
                                                                        </label>
                                                                        <button type="submit" class="btn btn-success">ذخیره</button>
                                                                    </form>
                                                                </div>--}}
                                                            </div>
                                                            <div class="content">{{$content}}</div>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            @else
                                                <p class="text-muted">نتیجه ای یافت نشد !</p>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                {{$reports->links('admin.layouts.pagination')}}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="request-loader">
        <div class="loader-screen">
            <div class="loader-animation">
{{--                <img src="{{asset('assets/img/loader.gif')}}" alt="لطفا منتظر بمانید ...">--}}
                <div class="loader-circle"></div>

            </div>
        </div>
    </div>
@endsection
@section('script')
    <script>
        const token = $('[name=csrf-token]').attr('content');

        //Request Loader Screen
        function showLoader(){
            $('.request-loader').fadeIn(300);
        }
        function closeLoader(){
            $('.request-loader').fadeOut(300);
        }

        $(document).on('submit','.comments .actions form',function (){
            const form = this;
            event.preventDefault();
            let fd = new FormData(form);
            fd.append('_token', token);
            $.ajax({
                url: $(form).attr('action'),
                type: $(form).attr('method'),
                processData: false,
                contentType: false,
                data: fd,
                beforeSend: function () {
                    showLoader();
                },
                success: function (response) {
                    if (response.ok){
                        Swal.fire({
                            position: 'top-start',
                            icon: 'success',
                            title: response.msg,
                            showConfirmButton: false,
                            timer: 1500
                        });
                        if (fd.get('status') === '-1'){
                            $(form).parents('li').hide(200);
                        }
                    }
                },
                complete: function () {
                    closeLoader();
                }
            });
        });

        $('#types').select2({}).on('select2:select', function (e){
            $(e.params.data.element).parents('form').submit();
        });

        $(document).on('change','input[name=read_at]',function (){
            window.location.href = $(this).attr('data-url');
        });
    </script>
@endsection
