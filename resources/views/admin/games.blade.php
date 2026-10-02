@inject('requestData', 'Illuminate\Http\Request')
@extends('admin.layouts.master')
@section('title','بازی ها')
@section('content')
    <div class="main-content side-content pt-0">
        <div class="container-fluid">
            <div class="inner-body">

                <!-- Page Header -->
                <div class="page-header">
                    <div>
                        <h2 class="main-content-title tx-24 mg-b-5">بازی ها</h2>
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item active"><a href="{{route('admin.home')}}">داشبورد</a></li>
                            <li class="breadcrumb-item" aria-current="page">بازی ها</li>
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
                                    <label class="main-content-label mb-0 pt-1">بازی ها</label>
                                </div>

                                <form method="GET">
                                    <div class="d-flex mt-4 mt-lg-0">

                                        <div class="filter-group">
                                            <label>عنوان</label>
                                            <div class="col-lg">
                                                <input class="form-control"  name="key"
                                                       value="{{$requestData->get('key') ?? "" }}"
                                                       placeholder="جستجو" type="text">
                                            </div>
                                        </div>

                                        <div class="filter-group">
                                            <label>دسته  </label>
                                            <select name="cat_id" class="form-control">
                                                <option value="0">همه</option>
                                                @foreach($allCategories as $allCategory)
                                                    <option
                                                            {{ $requestData->get('cat_id')== $allCategory->id ? ' selected' : ''}}
                                                            value="{{$allCategory->id}}">{{$allCategory->name}}</option>
                                                @endforeach

                                            </select>
                                        </div>

                                        <div class="filter-group mr-3">
                                            <button type="submit" class="btn mt-4 btn-primary my-2 btn-icon-text">
                                                اعمال
                                            </button>

                                        </div>

                                    </div>
                                </form>

                                <p class="tx-12 tx-gray-500 mt-1 mb-2">بعد از انتخاب بازی مورد نظر میتوان آن را مشاهده ، ویرایش و یا حذف نمود</p>
                            </div>
                            <div class="card-body">
                                <div class="row row-sm">
                                    @if(count($games) > 0)
                                        @foreach($games as $game)
                                    <div class="col-md-4">
                                        <div class="card list-items items-overlay custom-card" style="background: url('{{getImage($game['gamePictures'],0,$type = 'thumb')}}') no-repeat;background-size:cover;">
                                            <div class="card-body  text-white z-index2">
                                                <h3 class="main-content-label text-white text-center">{{\Illuminate\Support\Str::limit($game['name'],25)}}</h3>
                                                <p class="tx-white-7 tx-13 mb-0">{{$game['excerpt']}}</p>
                                            </div>
                                            <a href="{{route('admin.games.edit',$game['id'])}}" class="card-footer text-white z-index2 text-center">ویرایش</a>
                                            @if ($game['publish'] == 1)
                                                <a href="{{route('games.single',$game['slug'])}}" class="z-index-10 status st-success"><span class="tx-12">منتشر شده</span></a>
                                            @elseif($game['publish'] == 0)
                                                <div class="status st-info"><span class="tx-12">پیش نویس</span></div>
                                            @endif
                                        </div>
                                    </div>
                                        @endforeach
                                    @else
                                        <p class="text-muted">نتیجه ای یافت نشد !</p>
                                    @endif
                                </div>
                                {{$games->links('admin.layouts.pagination')}}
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
