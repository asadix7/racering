{{-- The public CSS source is a working fallback for a checkout without a Node build. --}}
@php
    $sourceStylesheet = 'assets/css/frontend/' . $stylesheet . '.css';
    $builtStylesheet = 'assets/css/frontend/' . $stylesheet . '.min.css';
    $stylesheetManifestPath = public_path('mix-manifest.json');
    $stylesheetManifest = is_file($stylesheetManifestPath)
        ? json_decode(file_get_contents($stylesheetManifestPath), true)
        : [];
    $stylesheetHref = isset($stylesheetManifest['/' . $builtStylesheet]) && is_file(public_path($builtStylesheet))
        ? mix($builtStylesheet)
        : asset($sourceStylesheet) . '?id=' . md5_file(public_path($sourceStylesheet));
@endphp
<link rel="stylesheet" href="{{ $stylesheetHref }}" data-atorit-style="{{ $stylesheet }}">
