@props(['name','id'=>null,'label','hint'=>null,'error'=>null,'required'=>false,'accept'=>null,'multiple'=>false,'preview'=>null,'ratio'=>null])
@php
    $id ??= 'upload-'.str_replace(['[',']','.'], ['-','','-'], $name);
    $describedBy = trim(($hint ? $id.'-hint ' : '').($error ? $id.'-error ' : ''));
@endphp
<x-modern.forms.field :id="$id" :label="$label" :hint="$hint" :error="$error" :required="$required">
    <div class="ui-kit-upload" x-data="mediaUpload" data-preview-url="{{ $preview }}" data-preview-ratio="{{ $ratio }}">
        <input type="file" id="{{ $id }}" name="{{ $name }}" @required($required) @if ($multiple) multiple @endif @if ($accept) accept="{{ $accept }}" @endif @if ($error) aria-invalid="true" @endif @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif {{ $attributes->class('ui-control') }} x-ref="file" @change="selectFile($event.target)">
        <span class="ui-muted" aria-live="polite" x-text="names" dir="auto"></span>
        @if (in_array($ratio, ['1:1','3:1'], true) && !$multiple)
            <div class="tw:mt-2">
                <img x-show="source" x-cloak :src="source || null" alt="پیش‌نمایش تصویر" class="{{ $ratio === '1:1' ? 'tw:w-24 tw:aspect-square' : 'tw:w-full tw:aspect-[3/1]' }} tw:object-cover tw:rounded-xl">
                <x-modern.ui.button type="button" variant="secondary" x-cloak x-show="canCrop" x-bind:disabled="cropping" x-on:click="crop()">برش مرکزی تصویر</x-modern.ui.button>
                <p x-cloak x-show="error" x-text="error" role="status" class="ui-muted"></p>
            </div>
        @endif
    </div>
</x-modern.forms.field>
