@props(['title', 'theme'=>'light', 'activePath'=>''])
<section data-async-fragment data-title="{{ $title }}" data-theme="{{ $theme }}" data-active-path="{{ $activePath }}" tabindex="-1">
    {{ $slot }}
</section>
