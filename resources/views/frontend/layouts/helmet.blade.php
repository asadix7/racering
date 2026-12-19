    <head>
        <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
        @include('frontend.layouts.stylesheet', ['stylesheet' => 'helmet-base'])

        <meta charset="utf-8">
        <meta name="author" content="atorit">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
        <title>{{config('app.name')}} - @yield('title',config('app.excerpt'))</title>
        <meta name="description" content="{{config('app.description')}}" />
        <meta name="csrf-token" content="{{csrf_token()}}" />
        <link rel="manifest" href="/manifest.json" />
        <link rel="shortcut icon" href="{{config('app.favicon')}}" type="image/x-icon" />
        <meta property="og:site_name" content="{{config('app.name')}}" />
        <link href="{{asset('assets/admin/plugins/web-fonts/icons.css')}}" rel="stylesheet"/>

        <meta property="og:title" content="{{config('app.name')}}" />
        <meta property="og:image" content="{{config('app.logo')}}" />
        <meta property="og:url" content="{{config('app.url')}}" />
        <meta property="article:author" content="https://atorit.com" />
        <!-- Preload the primary Persian font used for first paint. -->
        <link rel="preload" href="{{ asset('assets/fonts/yekanbakh/Yekan Bakh FaNum 04 Regular.ttf') }}?v=3" as="font" type="font/ttf" crossorigin>
        <!-- Main Style -->
        <script src="{{mix('assets/js/header.js')}}"></script>
        <script src="{{ asset('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>

        <link href="{{ asset('assets/css/dropzone.css') }}" rel="stylesheet" type="text/css">
        <script src="{{ asset('assets/js/dropzone.js') }}" type="text/javascript"></script>

        <link rel="stylesheet" type="text/css"
        href="{{ asset('assets/vendor/toastr/toastr.min.css') }}">

        <script src="{{ asset('assets/vendor/toastr/toastr.min.js') }}"></script>
        <!-- Global site tag (gtag.js) - Google Analytics -->
        <script async src="https://www.googletagmanager.com/gtag/js?id=UA-229607839-1"></script>

        <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap/css/bootstrap.rtl.min.css') }}">
        <link href="{{ asset('assets/vendor/vazirmatn/Vazirmatn-font-face.css') }}" rel="stylesheet">
        <link rel="stylesheet" href="{{ asset('assets/vendor/fontawesome/css/all.min.css') }}">
        <link href="{{mix('assets/css/style.css')}}" rel="stylesheet">
        <!--  Google Search console -->
            {!! get_search_console_meta() !!}

        <!--  Google Analytics -->
        <script>
            {{ get_analytics_meta() }}
        </script>

        @include('frontend.layouts.stylesheet', ['stylesheet' => 'helmet-components'])











































































































































































        @include('frontend.layouts.stylesheet', ['stylesheet' => 'helmet-overrides'])
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());

            gtag('config', 'UA-229607839-1');
        </script>

        
        @yield('head','')
        @stack('page-styles')
        @include('frontend.layouts.realtime')
    </head>
