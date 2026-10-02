@inject('requestData', 'Illuminate\Http\Request')
@extends('admin.layouts.master')
@section('title','پست های بلاگ')
@section('content')
    <div class="main-content side-content pt-0">
        <div class="container-fluid">
            <div class="inner-body">
                <!-- Page Header -->
                <div class="page-header">
                    <div>
                        <h2 class="main-content-title tx-24 mg-b-5">بلاگ</h2>
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item active"><a href="{{route('admin.home')}}">داشبورد</a></li>
                            <li class="breadcrumb-item active">بلاگ</li>
                            <li class="breadcrumb-item" aria-current="page">پست ها</li>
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
                                    <label class="main-content-label mb-0 pt-1">پست ها</label>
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

                                        <div class="filter-group mr-2">
                                            <label> برای اسلایدر   </label>
                                            <select name="activeSlider" class="form-control">
                                                @php $activeSlider = $requestData->get('activeSlider') ?? -1 ;  @endphp

                                                <option   {{ $activeSlider == -1 ? ' selected' : ''}} value="-1">همه</option>
                                                <option   {{ $activeSlider == 1 ? ' selected' : ''}} value="1"> هست</option>
                                                <option   {{ $activeSlider == 0 ? ' selected' : ''}} value="0">نیست</option>
                                            </select>
                                        </div>

                                               <div class="filter-group mr-3">
                                                    <button type="submit" class="btn mt-4 btn-primary my-2 btn-icon-text">
                                                        اعمال
                                                    </button>

                                                </div>

                                        </div>
                                </form>

                                <div class="row align-items-center" style="gap:10px;">



                                </div>

                                <p class="tx-12 tx-gray-500 mt-1 mb-2">بعد از انتخاب پست مورد نظر میتوان آن را مشاهده ، ویرایش و یا حذف نمود</p>
                            </div>
                            <div class="card-body">
                                <div class="row row-sm">
                                    @if(count($posts) > 0)
                                        @foreach($posts as $post)
                                    <div class="col-md-4">
                                        <div class="card list-items items-overlay custom-card" style="background: url('{{getImage($post['postPictures'],0,$type = 'thumb')}}') no-repeat;background-size:cover;">
                                            <div class="card-body  text-white z-index2">
                                                <h3 class="main-content-label text-white text-center">{{\Illuminate\Support\Str::limit($post['name'],25)}}</h3>
                                                <p class="tx-white-7 tx-13 mb-0">{{$post['title']}}</p>
                                            </div>
                                            <a href="{{route('admin.blog.post.edit',$post['id'])}}" class="card-footer text-white z-index2 text-center">ویرایش</a>
                                            @if ($post['publish'] == 1)
                                                <a href="{{route('blog.single',$post['slug'])}}" class="z-index-10 status st-success">
                                                    <span class="tx-12">منتشر شده</span>
                                                </a>
                                            @elseif($post['publish'] == 0)
                                                <div class="status st-info"><span class="tx-12">پیش نویس</span></div>
                                            @endif

                                            @if($post["active_slider"])
                                                <div class=" st-info" style=" position: absolute;top: -13px;right: 29px; height: auto; width: auto;  color: red;padding: 6px 13px;background: #eaedf7;border-radius: 20px;transition: 0.2s ease all;">
                                                    <span class="tx-12">انتخاب شده برای اسلایدر</span></div>
                                            @endif

                                        </div>
                                    </div>
                                        @endforeach
                                    @else
                                        <p class="text-muted">نتیجه ای یافت نشد !</p>
                                    @endif
                                </div>
                                {{$posts->links('admin.layouts.pagination')}}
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
