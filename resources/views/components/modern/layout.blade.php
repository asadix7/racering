@props(['title' => 'آتوریت', 'realtime' => false, 'theme' => 'light', 'canonical' => null])
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }}</title>
    @if ($canonical)
        <link rel="canonical" href="{{ $canonical }}">
    @endif
    <link rel="stylesheet" href="{{ asset('assets/vendor/vazirmatn/Vazirmatn-font-face.css') }}">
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
<body class="modern-shell tw:m-0 tw:min-h-screen" data-theme="{{ $theme === 'dark' ? 'dark' : 'light' }}">
    {{ $slot }}
</body>
</html>
