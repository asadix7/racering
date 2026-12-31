@props(['title' => 'آتوریت', 'realtime' => false, 'theme' => 'light', 'canonical' => null, 'appearance' => 'default'])
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ ($title === 'آتوریت' || str_starts_with($title, 'آتوریت - ')) ? $title : 'آتوریت - '.$title }}</title>
    <link rel="shortcut icon" href="{{ asset('assets/admin/img/brand/favicon.ico') }}" type="image/x-icon" />
    @if ($canonical)
        <link rel="canonical" href="{{ $canonical }}">
    @endif
    <link rel="stylesheet" href="{{ asset('assets/vendor/vazirmatn/Vazirmatn-font-face.css') }}">
    @if (in_array($appearance,['public','public-glass','team-public-glass'],true))
        <link rel="preload" href="{{ asset('assets/fonts/yekanbakh/Yekan Bakh FaNum 04 Regular.ttf') }}?v=3" as="font" type="font/ttf" crossorigin>
    @endif
    @php
        // Do not mutate the shared Laravel Vite instance or read legacy public/hot.
        $modernVite = clone app(\Illuminate\Foundation\Vite::class);
        $modernVite->useHotFile(storage_path('framework/modern-vite.hot'));
        $modernVite->useManifestFilename('manifest.json');
    @endphp
    @if ($realtime)
        @include('frontend.layouts.realtime')
    @endif
    {{ $modernVite(['src/app.js'], 'build-modern') }}
</head>
<body class="modern-shell tw:m-0 tw:min-h-screen{{ in_array($appearance,['public','public-glass','team-public-glass'],true) ? ' modern-public' : '' }}{{ in_array($appearance,['glass','public-glass','team-public-glass'],true) ? ' modern-glass' : '' }}" data-theme="{{ $theme === 'dark' ? 'dark' : 'light' }}">
    @if (in_array($appearance,['public','public-glass'],true))
        <script>(function(){try{document.body.dataset.theme=localStorage.getItem('site_theme')==='light'?'light':'dark';}catch(e){/* Retain server theme. */}}());</script>
    @endif
    {{ $slot }}
</body>
</html>
