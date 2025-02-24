@extends('admin.layouts.master')

@section('title','ایونت ها')
@section('content')
    <div class="main-content side-content pt-0">
        <div class="container-fluid">
            <div class="inner-body">

                <!-- Page Header -->
                <div class="page-header">
                    <div>
                        <h2 class="main-content-title tx-24 mg-b-5">ایونت ها</h2>
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item active"><a href="{{route('admin.home')}}">داشبورد</a></li>
                            <li class="breadcrumb-item" aria-current="page">ایونت ها</li>
                        </ol>
                    </div>
                </div>
                <!-- End Page Header -->

                <!--Row-->
                <div class="row row-sm">
                    <div class="col-sm-12 col-md-12 col-lg-12 col-xl-12 grid-margin">
                        <div class="card custom-card">
                            <div class="card-header border-bottom-0 pb-0">
                                <div class="d-flex justify-content-between">
                                    <label class="main-content-label mb-0 pt-1">ایونت ها</label>
                                </div>
                                <p class="tx-12 tx-gray-500 mt-1 mb-2">بعد از انتخاب ایونت مورد نظر میتوان آن را مشاهده ، ویرایش و یا حذف نمود</p>
                            </div>
                            <div class="card-body">
                                <div class="row row-sm">
                                    @if(count($events) > 0)
                                        @foreach($events as $event)
                                            <div class="col-md-4">
                                                <div class="card list-items items-overlay custom-card" style="background: url('{{getImage($event['eventPicture'],0,$type = 'thumb')}}') no-repeat;background-size:cover;">
                                                    <div class="card-header border-bottom-0">
                                                        <a href="{{route('events.single',$event['slug'])}}" class="main-content-label text-white mb-0">{{\Illuminate\Support\Str::limit($event['title'],25)}}</a>
                                                    </div>
                                                    <div class="card-body  text-white z-index2">
                                                        <p class="tx-white-7 tx-13">{{$event['excerpt']}}</p>
                                                        <a class="tx-white" href="{{route('events.edit',$event['slug'])}}">ویرایش</a>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    @else
                                        <p class="text-muted">نتیجه ای یافت نشد !</p>
                                    @endif
                                </div>
                                {{$events->links('admin.layouts.pagination')}}
                            </div>
                        </div>
                    </div><!-- COL END -->
                </div>
                <!-- row closed  -->
            </div>
        </div>
    </div>
    <!-- End Main Content-->

    <!-- Custom Web Page Scripts -->

    @if ($statusMessage = Session::get('statusMessage'))
        <script>
            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 2000,
                timerProgressBar: false,
                background: '#f3f4f8',
                didOpen: (toast) => {
                    toast.addEventListener('mouseenter', Swal.stopTimer)
                    toast.addEventListener('mouseleave', Swal.resumeTimer)
                }
            });
            Toast.fire({
                icon: '{{Session::get('statusType')}}',
                title: '{{$statusMessage}}'
            })
        </script>
    @endif
@endsection
