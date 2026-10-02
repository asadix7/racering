<head>
    <meta charset="utf-8">
    <meta name="author" content="atorit">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{config('app.name')}} - @yield('title',config('app.excerpt'))</title>
    <meta name="description" content="{{config('app.description')}}" />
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
    <link href="{{asset('assets/css/styles.css')}}" rel="stylesheet">
    <!-- HTML5 Shim and Respond.js IE8 support of HTML5 elements and media queries -->
    <!-- WARNING: Respond.js doesn't work if you view the page via file:// -->
    <!--[if lt IE 9]>
    <script src="https://oss.maxcdn.com/libs/html5shiv/3.7.0/html5shiv.js"></script>
    <script src="https://oss.maxcdn.com/libs/respond.js/1.4.2/respond.min.js"></script>
    <![endif]-->
    @yield('head','')
    <script src="{{asset('assets/js/header.js')}}"></script>
</head>
