@props(['title', 'theme'=>'light', 'activePath'=>''])
<section data-async-fragment data-title="{{ ($title === 'آتوریت' || str_starts_with($title, 'آتوریت - ')) ? $title : 'آتوریت - '.$title }}" data-theme="{{ $theme }}" data-active-path="{{ $activePath }}" tabindex="-1">
    {{ $slot }}
</section>
