<head>
    <meta charset="utf-8">
    <meta name="author" content="atorit">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{config('app.name')}} - @yield('title',config('app.excerpt'))</title>
    <meta name="description" content="{{config('app.description')}}" />
    <link rel="manifest" href="/manifest.json" />
    <link rel="shortcut icon" href="{{config('app.favicon')}}" type="image/x-icon" />
    <meta property="og:site_name" content="{{config('app.name')}}" />
    <meta property="og:title" content="{{config('app.name')}}" />
    <meta property="og:image" content="{{config('app.logo')}}" />
    <meta property="og:url" content="{{config('app.url')}}" />
    <meta property="article:author" content="https://atorit.com" />
    <!-- Main Style -->
    <link href="{{asset('assets/css/styles.css')}}" rel="stylesheet">
    @yield('head','')
    <script src="{{mix('assets/js/header.js')}}"></script>
</head>
