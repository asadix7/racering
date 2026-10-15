<!DOCTYPE html>
<html lang="fa" id="top" dir="rtl">
@include('frontend.layouts.helmet')
<body class="onboarding-page">
<script>(function(){var t=localStorage.getItem('site_theme');if(t==='light')document.body.classList.add('light-mode');}());</script>
@include('frontend.layouts.header2')
<div class="wrapper">
    @yield('content')

    <script src="{{ asset('assets/js/app.js') }}"></script>
    @include('frontend.global-scripts')
    @yield('script', '')
</div>
</body>
</html>
