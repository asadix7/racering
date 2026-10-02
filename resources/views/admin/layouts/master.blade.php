<!DOCTYPE html>
<html lang="en" dir="rtl">
@include('admin.layouts.head')
@php
if (array_key_exists('view',$_COOKIE)){
    $view = json_decode($_COOKIE['view'],true);
    $classes =  isset($view['classes'])?$view['classes']:'';
}
@endphp
<body class="main-body leftmenu{{isset($classes)?$classes:''}}">
@include('admin.layouts.switcher')
<!-- Loader -->
<div id="global-loader">
    <img src="{{asset('assets/admin/img/loader.svg')}}" class="loader-img" alt="Loader">
</div>
<!-- End Loader -->

<!-- Page -->
<div class="page">
@include('admin.layouts.sidemenu')
@include('admin.layouts.header')
@yield('content')
@include('admin.layouts.footer')
</div>
<!-- End Page -->
@include('admin.layouts.scripts')
@yield('script')
</body>
</html>
