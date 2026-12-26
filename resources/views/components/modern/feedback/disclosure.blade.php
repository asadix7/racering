@props(['title','open'=>false])
<details @if ($open) open @endif {{ $attributes->class('ui-kit-disclosure') }}>
    <summary><span>{{ $title }}</span><x-modern.ui.icon name="chevron-down" /></summary>
    <div class="ui-kit-disclosure-body">{{ $slot }}</div>
</details>
