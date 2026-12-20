@props(['name', 'id' => null, 'label', 'value' => null, 'hint' => null, 'error' => null, 'required' => false, 'type' => 'text'])
@php
    $id ??= 'field-'.str_replace(['[', ']', '.'], ['-', '', '-'], $name);
    $describedBy = trim(($hint ? $id.'-hint ' : '').($error ? $id.'-error' : ''));
@endphp
<x-modern.forms.field :id="$id" :label="$label" :hint="$hint" :error="$error" :required="$required">
    <input name="{{ $name }}" id="{{ $id }}" type="{{ $type }}" value="{{ is_scalar($value) ? $value : '' }}" @required($required)
        @if ($error) aria-invalid="true" @endif @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->class('ui-control') }}>
</x-modern.forms.field>
