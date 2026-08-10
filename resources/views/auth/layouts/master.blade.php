<!DOCTYPE html>
<html lang="fa" id="top" dir="rtl">
@include('frontend.layouts.helmet')
<body>
<div class="wrapper">
    @include('frontend.layouts.header2')

    @yield('content')
{{--    @include('frontend.layouts.footer')--}}

</div>
<script src="{{asset('assets/js/app.js')}}"></script>
@yield('script','')
</body>
</html>
