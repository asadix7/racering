<!DOCTYPE html>
<html lang="fa" id="top" dir="rtl">
@include('frontend.layouts.helmet')
<body class="">
<script>(function(){try{if(localStorage.getItem('site_theme')==='light')document.body.classList.add('light-mode');}catch(e){/* Theme persistence is optional. */}}());</script>
@include('frontend.layouts.header2')
<div class="wrapper ">

    @yield('content')
    @include('frontend.layouts.footer')
    
    <div class="request-loader">
        <div class="loader-screen">
            <div class="loader-animation">
                
                <div class="loader-circle"></div>

            </div>
        </div>
    </div>

    <script src="{{mix('assets/js/app.js')}}"></script>
    @include('frontend.global-scripts')
    @include('frontend.layouts.script-asset', ['scriptAsset' => 'public-search'])

    @yield('script','')
    @stack('page-scripts')
</div>
</body>
</html>
