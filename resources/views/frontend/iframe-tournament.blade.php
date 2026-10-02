<!DOCTYPE html>
<html lang="fa" id="top" dir="rtl">
@section('title',$competition->title)
@include('frontend.layouts.helmet')
<body>
<div class="wrapper">
    <div class="iframe-tournament">
        <div class="tournament">
            @include('frontend.layouts.tournament')
        </div>
    </div>
    {{-- Request Loader Screen --}}
    <div class="request-loader">
        <div class="loader-screen">
            <div class="loader-animation">
                {{--<img src="{{asset('assets/img/loader.gif')}}" alt="لطفا منتظر بمانید ...">--}}
                <div class="loader-circle"></div>

            </div>
        </div>
    </div>
</div>
</body>
<script src="{{asset('assets/js/app.js')}}"></script>
@include('frontend.global-scripts')
@yield('script','')
</html>
