{{-- Keep classic script execution order; serve readable source if the build is absent. --}}
@php
    $sourceScript = 'assets/js/frontend/' . $scriptAsset . '.js';
    $builtScript = 'assets/js/frontend/' . $scriptAsset . '.min.js';
    $scriptManifestPath = public_path('mix-manifest.json');
    $scriptManifest = is_file($scriptManifestPath)
        ? json_decode(file_get_contents($scriptManifestPath), true)
        : [];
    $scriptHref = isset($scriptManifest['/' . $builtScript]) && is_file(public_path($builtScript))
        ? mix($builtScript)
        : asset($sourceScript) . '?id=' . md5_file(public_path($sourceScript));
@endphp
<script src="{{ $scriptHref }}" data-atorit-script="{{ $scriptAsset }}"></script>
