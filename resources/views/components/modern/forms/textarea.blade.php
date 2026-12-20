@props(['name', 'id' => null, 'label', 'value' => null, 'hint' => null, 'error' => null, 'required' => false])
@php
    $id ??= 'field-'.str_replace(['[', ']', '.'], ['-', '', '-'], $name);
    $describedBy = trim(($hint ? $id.'-hint ' : '').($error ? $id.'-error' : ''));
@endphp
<x-modern.forms.field :id="$id" :label="$label" :hint="$hint" :error="$error" :required="$required">
    <textarea name="{{ $name }}" id="{{ $id }}" @required($required)
        @if ($error) aria-invalid="true" @endif @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->class('ui-control') }}>{{ is_scalar($value) ? $value : '' }}</textarea>
</x-modern.forms.field>
