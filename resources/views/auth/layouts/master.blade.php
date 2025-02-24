<!DOCTYPE html>
<html lang="fa" id="top" dir="rtl">
@include('frontend.layouts.helmet')
<body>
<div class="wrapper">
    @yield('content')
</div>
<script src="{{asset('assets/js/app.js')}}"></script>
@yield('script','')
</body>
</html>
