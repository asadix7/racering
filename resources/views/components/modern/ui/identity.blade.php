@props(['name', 'description' => null, 'size' => 'md'])
<div {{ $attributes->class('ui-identity') }}>
    <x-modern.ui.avatar :name="$name" :size="$size" />
    <div class="tw:min-w-0">
        <strong dir="auto" class="tw:block tw:break-words">{{ $name }}</strong>
        @if ($description)<span class="ui-muted" dir="auto">{{ $description }}</span>@endif
    </div>
</div>
