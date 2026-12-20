@props(['size' => 'default'])
<main {{ $attributes->class('ui-page') }} data-size="{{ in_array($size, ['compact', 'wide'], true) ? $size : 'default' }}">
    {{ $slot }}
</main>
