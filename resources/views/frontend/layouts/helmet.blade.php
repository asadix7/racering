<head>
    <meta charset="utf-8">
    <meta name="author" content="atorit">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{config('app.name')}} - @yield('title',config('app.excerpt'))</title>
    <meta name="description" content="{{config('app.description')}}" />
    <meta name="csrf-token" content="{{csrf_token()}}" />
    <link rel="manifest" href="./manifest.json" />
    <link rel="shortcut icon" href="{{config('app.favicon')}}" type="image/x-icon" />
    <link rel="apple-touch-icon" sizes="512x512" href="{{asset('assets/img/icon-512.png')}}" />
    <link rel="apple-touch-icon" sizes="192x192" href="{{asset('assets/img/icon-192.png')}}" />
    <link rel="apple-touch-icon-precomposed" href="{{asset('assets/img/icon-192.png')}}" />
    <link rel="icon" sizes="192x192" href="{{asset('assets/img/icon-192.png')}}" />
    <meta property="og:site_name" content="{{config('app.name')}}" />
    <meta property="og:title" content="{{config('app.name')}}" />
    <meta property="og:image" content="{{config('app.logo')}}" />
    <meta property="og:url" content="{{config('app.url')}}" />
    <meta property="article:author" content="https://atorit.com" />
    <!-- Main Style -->
{{--    <link href="{{asset('assets/admin/plugins/bootstrap/css/bootstrap.min.css')}}" rel="stylesheet"/>--}}

    <link href="{{asset('assets/css/style.css')}}" rel="stylesheet">
    {{-- Header Scripts --}}
    <script src="{{asset('assets/js/header.js')}}"></script>
{{--    <script src="{{asset('assets/admin/plugins/bootstrap/js/bootstrap.min.js')}}"></script>--}}

    <link href="{{ asset('assets/css/dropzone.css') }}" rel="stylesheet" type="text/css">
    <script src="{{ asset('assets/js/dropzone.js') }}" type="text/javascript"></script>

    <link rel="stylesheet" type="text/css"
          href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">

    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/js/toastr.min.js"></script>
    <!-- Global site tag (gtag.js) - Google Analytics -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=UA-229607839-1"></script>


    <!--  Google Search console -->
        {!! get_search_console_meta() !!}

    <!--  Google Analytics -->
    <script>
        {{ get_analytics_meta() }}
    </script>



    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());

        gtag('config', 'UA-229607839-1');
    </script>
    <style>
        .loader-circle::before {
            content: "";

            color: #fff;

            height: 70px;

            width: 70px;

            background: #0000;

            border-radius: 50%;

            border: 10px solid #f00;

            animation: loader-circle-57-spin 1s infinite;
            display:block;
        }
        @keyframes loader-circle-57-spin {
            50% {
                transform: rotatez(180deg);
                border-style: dashed;
                border-color: red maroon indianred orangered;
            }
            100% {
                transform: rotatez(360deg);
            }
        }
    </style>
    @yield('head','')
</head>
