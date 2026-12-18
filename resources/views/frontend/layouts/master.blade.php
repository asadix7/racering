<!DOCTYPE html>
<html lang="fa" id="top" dir="rtl">
@include('frontend.layouts.helmet')
<body class="">
<script>(function(){var t=localStorage.getItem('site_theme');if(t==='light')document.body.classList.add('light-mode');}());</script>
@include('frontend.layouts.header2')
<div class="wrapper ">

    @yield('content')
    @include('frontend.layouts.footer')
    {{-- Request Loader Screen --}}
    <div class="request-loader">
        <div class="loader-screen">
            <div class="loader-animation">
                {{--<img src="{{asset('assets/img/loader.gif')}}" alt="لطفا منتظر بمانید ...">--}}
                <div class="loader-circle"></div>

            </div>
        </div>
    </div>

    <script src="{{asset('assets/js/tinymce/tinymce.min.js')}}"></script>


{{--
    <script src="https://cdn.tiny.cloud/1/b1p1ms89evvmkb1tv0dw837gvc3kk3jtdzcakm929zfpqvee/tinymce/7/tinymce.min.js" referrerpolicy="origin"></script>
--}}


    <script src="{{mix('assets/js/app.js')}}"></script>
    @include('frontend.global-scripts')
    <script>
        $('input#search1').on('keyup', function(){
            $('.loding-cat-tournament').css({'opacity':'1'});
            clearTimeout(typingTimer);
            typingTimer = setTimeout(function(){
                filters['s'] = $('input#search').val();
                doFilterAction();
            }, doneTypingInterval);
        }).on('keydown', function (){
            clearTimeout(typingTimer);
        });
    </script>

    @yield('script','')
    @stack('page-scripts')
</div>
</body>
</html>
