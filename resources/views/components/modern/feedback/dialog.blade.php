@props(['id','title','description'=>null,'presentation'=>'modal','closeLabel'=>'بستن','size'=>null,'scrollBody'=>false])
@php($presentation = in_array($presentation, ['modal','sheet','drawer','responsive'], true) ? $presentation : 'modal')
@php($size = in_array($size, ['sm','md','lg','full'], true) ? $size : null)
<dialog @if ($size) data-size="{{ $size }}" @endif id="{{ $id }}" aria-labelledby="{{ $id }}-title" @if ($description) aria-describedby="{{ $id }}-description" @endif data-ui-kit-dialog @if ($scrollBody) data-scroll-body="true" @endif data-presentation="{{ $presentation }}" {{ $attributes->class('ui-kit-dialog') }}>
    <div class="ui-kit-dialog-head">
        <h2 id="{{ $id }}-title">{{ $title }}</h2>
        <x-modern.ui.button variant="ghost" data-ui-kit-close :aria-label="$closeLabel"><x-modern.ui.icon name="x" /><span>{{ $closeLabel }}</span></x-modern.ui.button>
    </div>
    @if ($description)<p id="{{ $id }}-description" class="ui-muted">{{ $description }}</p>@endif
    <p class="ui-kit-dialog-close-status ui-muted" data-ui-kit-close-status role="status" aria-live="polite" hidden></p>
    <div class="ui-kit-dialog-body">{{ $slot }}</div>
    @isset($actions)<div class="ui-kit-actions ui-kit-dialog-actions">{{ $actions }}</div>@endisset
</dialog>
