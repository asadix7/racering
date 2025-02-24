@extends('admin.layouts.master')

@section('title','اعلانات')
@section('content')
    <div class="main-content side-content pt-0 mt-3">
        <div class="container-fluid">
            <div class="inner-body">
            <div class="page-header">
                    <h2 class="main-content-title tx-24 mg-b-5">اعلانات</h2>
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item active"><a href="{{route('admin.home')}}">داشبورد</a></li>
                        <li class="breadcrumb-item" aria-current="page">اعلانات</li>
                    </ol>
                </div>
                <div class="row row-sm">
                    <div class="col-sm-12 col-md-12 col-lg-12 col-xl-12 grid-margin">
                        <div class="card">
                            <div class="card-body">
                                <div class="row align-items-center" style="gap:10px;">
                                    <ul class="nav nav-pills">
                                        <li class="nav-item">
                                            <a class="nav-link" href="{{ route('admin.notification.add') }}">ارسال برای همه کاربران</a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link {{ !request()->filled('is_read') ? "active":"" }}" href="{{ route('admin.notifications.all',request()->only(['type'])) }}">همه</a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->filled('is_read') &&  request()->get('is_read')==1 ? "active":"" }}" href="{{ route('admin.notifications.all',array_merge(['is_read'=>1],request()->only(['type']))) }}">خوانده شده</a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->filled('is_read') &&  request()->get('is_read')==0 ? "active":"" }}" href="{{ route('admin.notifications.all',array_merge(['is_read'=>0],request()->only(['type']))) }}">خوانده نشده</a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link {{ request()->filled('is_read') && request()->get('is_read')==2 ? "active":"" }}" href="{{ route('admin.notifications.all',array_merge(['is_read'=>2],request()->only(['type']))) }}">ارسال شده</a>
                                        </li>
                                    </ul>
                                    <form method="GET">
                                        @foreach(request()->only(['is_read']) as $key => $value)
                                            <input type="hidden" name="{{$key}}" value="{{$value}}">
                                        @endforeach
                                        <select name="type" id="types" type="text" class="form-control">
                                            <option value="all">همه</option>
                                            @foreach($types as $type_id => $type)
                                                <option value="{{$type_id}}" {{request()->get('type') == $type_id?'selected':''}}>{{$type['title'] ?? $type_id}}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                    <div class="action-item">
                                        <a class="btn btn-sm btn-info" href="{{route('admin.notifications.read.all')}}">خواندن همه</a>
                                    </div>
                                </div>
                                <div class="tab-content mt-3" id="nav-tabContent">
                                        <div role="tabpanel">
                                            <div class="row row-sm">
                                                @if($is_read==2)
                                                    @if($notifications->count() > 0)
                                                        <ul class="notifications">

                                                            @foreach($notifications as $notification)
                                                                <li data-id="{{$notification->id}}" class="{{is_null($notification->read_at)?'':'read'}}">
                                                                    <div class="head">
                                                                        <span class="title">{{@$notification->title}}</span>
                                                                        <span class="time">{{verta($notification->created_at)->format('Y-n-j H:i')}}</span>
                                                                    </div>
                                                                    <div class="content">{!! @$notification->text !!}</div>
                                                                </li>
                                                            @endforeach
                                                        </ul>
                                                    @endif

                                                @else
                                                    @if($notifications->count() > 0)
                                                        <ul class="notifications">
                                                            @foreach($notifications as $notification)
                                                                @if(!is_null($config = collect(config('app.admin.notifications'))->firstWhere('class','=',$notification->type)))
                                                                    @include(@$config['view'],['notification' => $notification])
                                                                @else
                                                                    @include('admin.layouts.notifications.notice',['notification' => $notification])
                                                                @endif
                                                            @endforeach
                                                        </ul>

                                                    @else
                                                        <p class="text-muted">نتیجه ای یافت نشد !</p>
                                                    @endif
                                                @endif




                                            </div>
                                        </div>
                                    </div>
                                {{$notifications->links('admin.layouts.pagination')}}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@section('script')
    <script>
        $(document).on('click','ul.notifications li:not(.read)',function(){
            $(this).toggleClass('read');
            $.ajax({
                url:`{{route('admin.notifications.read')}}`,
                type:"POST",
                data:{
                    _token: $('[name=csrf-token]').attr('content'),
                    id: $(this).attr('data-id')
                },
                success:function(response){
                    //Read Action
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
