@props(['id','label'=>'عملیات بیشتر','variant'=>'secondary'])
<details {{ $attributes->class('ui-kit-action-menu') }} data-ui-action-menu>
    <summary class="ui-button" data-variant="{{ $variant }}" aria-controls="{{ $id }}">
        <span>{{ $label }}</span><x-modern.ui.icon name="chevron-down" />
    </summary>
    <div id="{{ $id }}" class="ui-kit-action-menu-panel" role="group" aria-label="{{ $label }}">
        {{ $slot }}
    </div>
</details>
