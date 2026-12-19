<!DOCTYPE html>
<html lang="fa" id="top" dir="rtl">
@include('frontend.layouts.helmet')
<body>
<script>(function(){try{if(localStorage.getItem('site_theme')==='light')document.body.classList.add('light-mode');}catch(e){/* Theme persistence is optional. */}}());</script>
<div class="wrapper">
    <style>
        /* Auth pages: only logo + theme toggle visible */
        .nav-left a,
        .nav-right > a,
        .nav-right form,
        .nav-left .user-profile-dropdown,
        .nav-left .btn-notif,
        .mhb-user-group,
        .mhb-auth-user-group,
        .glass-cta-bottom {
            display: none !important;
        }
    </style>
    @include('frontend.layouts.header2')
    @include('auth.layouts._design_styles')

    @yield('content')
{{--    @include('frontend.layouts.footer')--}}

</div>
<script src="{{mix('assets/js/app.js')}}"></script>
<script>
    $(function () {
        $(document).on('click', '[data-auth-modal-close]', function () {
            $(this).closest('[data-auth-modal]').removeClass('is-open');
        });
    });
</script>
@yield('script','')
@stack('page-scripts')
</body>
</html>
