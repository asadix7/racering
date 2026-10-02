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


                    <div class="row align-items-center flex-wrap" style="gap:10px;">
                        <h2 class="main-content-title tx-24 mg-b-5">نظرات</h2>

                        <ul class="nav nav-pills mt-3">
                            <li class="nav-item">
                                <a class="nav-link {{ $requestData->get('type')==-1 ? "active":"" }}"
                                   href="{{route('admin.comments',['type'=>'-1'])}}">همه</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ $requestData->get('type')==0 ? "active":"" }}"
                                   href="{{route('admin.comments',['type'=>'0'])}}">درانتظاربررسی</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ $requestData->get('type')==1 ? "active":"" }}"
                                   href="{{route('admin.comments',['type'=>'1'])}}"> تایید شده</a>
                            </li>
                        </ul>

                        <form method="GET">
                            <div class="d-flex mt-4 mt-lg-0">
                                <div class="filter-group">
                                    <label>کلمات کلیدی</label>
                                    <div class="col-lg">
                                        <input class="form-control"  name="key"
                                               value="{{$requestData->get('key') ?? "" }}"
                                               placeholder="کلمات کلیدی" type="text">
                                    </div>
                                </div>

                                <div class="filter-group">
                                    <label>نام کاربر </label>
                                    <select name="user_id" class="form-control">
                                        <option value="0">همه</option>
                                        @foreach($uniqueUserNames as $username)
                                            <option
                                                    {{ $requestData->get('user_id')== $username['id'] ? ' selected' : ''}}
                                                    value="{{$username['id']}}">{{$username['name']}}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label>نام یا نام نمایشی </label>
                                    <div class="col-lg">
                                        <input class="form-control" name="sname"
                                               value="{{$requestData->get('sname') ?? "" }}"
                                               placeholder="نام یا نام نمایشی " type="text">
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label>شماره موبایل  </label>
                                    <div class="col-lg">
                                        <input class="form-control" name="phone"
                                               value="{{$requestData->get('phone') ?? "" }}"
                                               placeholder="شماره موبایل" type="text">
                                    </div>
                                </div>


                                <div class="filter-group mr-3">
                                    <label>از تاریخ </label>
                                    <input class="form-control fc-datepicker hasDatepicker2"
                                           value="{{$requestData->get('from')}}" placeholder="ماه / روز / سال"
                                           name="from" type="text" id="dp1695380339021">
                                </div>
                                <div class="filter-group mr-3">
                                    <label>تا تاریخ </label>
                                    <input class="form-control fc-datepicker hasDatepicker2" placeholder="ماه / روز / سال"
                                           name="to"  value="{{$requestData->get('to') }}"
                                           type="text" id="dp1695380339021">
                                </div>
                                <input type="hidden" value="{{ $requestData->get('type') ?? -1 }}" name="type">

                                <div class="filter-group mr-3">
                                    <button type="submit" class="btn mt-4 btn-primary my-2 btn-icon-text">
                                        اعمال
                                    </button>

                                </div>


                            </div>

                        </form>

                    </div>


                    <ol class="breadcrumb">
                        <li class="breadcrumb-item active"><a href="{{route('admin.home')}}">داشبورد</a></li>
                        <li class="breadcrumb-item" aria-current="page">نظرات</li>
                    </ol>
                </div>
                <div class="row row-sm">
                    <div class="col-sm-12 col-md-12 col-lg-12 col-xl-12 grid-margin">
                        <div class="card">
                            <div class="card-body">
                                <div class="tab-content mt-3" id="nav-tabContent">
                                    <div role="tabpanel">
                                        <div class="row row-sm">
                                            @if($comments->count() > 0)
                                                <ul class="comments">
                                                    @foreach($comments as $comment)
                                                        <li data-id="{{$comment->id}}" class="{{$comment->publish?'aproved':''}}">
                                                            <div class="head">
                                                                <span class="title">{{@$comment->title()}}</span>
                                                                @if(!is_null($comment->commentable))
                                                                    <a href="{{$comment->commentable->url()}}" class="type">{{$comment->commentable->title()}}</a>
                                                                @endif
                                                                <span class="time">{{verta($comment->created_at)->format('Y-n-j H:i')}}</span>
                                                                <div class="actions">
                                                                    <form method="POST" action="{{route('admin.comments.action')}}">
                                                                        <input type="hidden" name="comment_id" value="{{$comment->id}}">
                                                                        <label>
                                                                            <select class="form-control" name="status">
                                                                                <option value="1"{{(bool)$comment->publish?' selected':''}}>انتشار</option>
                                                                                <option value="0"{{(bool)$comment->publish?'':' selected'}}>در حال بررسی</option>
                                                                                <option value="-1">حذف</option>
                                                                            </select>
                                                                        </label>
                                                                        <button type="submit" class="btn btn-success">ذخیره</button>
                                                                    </form>
                                                                </div>
                                                            </div>
                                                            <div class="content">{{$comment->content}}</div>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            @else
                                                <p class="text-muted">نتیجه ای یافت نشد !</p>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                {{$comments->links('admin.layouts.pagination')}}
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
                {{--<img src="{{asset('assets/img/loader.gif')}}" alt="لطفا منتظر بمانید ...">--}}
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
