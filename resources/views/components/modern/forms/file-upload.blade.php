@props(['name','id'=>null,'label','hint'=>null,'error'=>null,'required'=>false,'accept'=>null,'multiple'=>false])
@php
    $id ??= 'upload-'.str_replace(['[',']','.'], ['-','','-'], $name);
    $describedBy = trim(($hint ? $id.'-hint ' : '').($error ? $id.'-error ' : ''));
@endphp
<x-modern.forms.field :id="$id" :label="$label" :hint="$hint" :error="$error" :required="$required">
    <div class="ui-kit-upload" x-data="{ names: '' }">
        <input type="file" id="{{ $id }}" name="{{ $name }}" @required($required) @if ($multiple) multiple @endif @if ($accept) accept="{{ $accept }}" @endif @if ($error) aria-invalid="true" @endif @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif {{ $attributes->class('ui-control') }} @change="names = Array.from($event.target.files, file => file.name).join('، ')">
        <span class="ui-muted" aria-live="polite" x-text="names" dir="auto"></span>
    </div>
</x-modern.forms.field>
