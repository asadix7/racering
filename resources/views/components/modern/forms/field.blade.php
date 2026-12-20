@props(['id', 'label', 'hint' => null, 'error' => null, 'required' => false])
<div {{ $attributes->class('ui-field') }}>
    <label for="{{ $id }}" class="ui-field-label">{{ $label }} @if ($required)<span aria-hidden="true">*</span>@endif</label>
    {{ $slot }}
    @if ($hint)<span id="{{ $id }}-hint" class="ui-muted">{{ $hint }}</span>@endif
    @if ($error)<span id="{{ $id }}-error" class="ui-error">{{ $error }}</span>@endif
</div>
