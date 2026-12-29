@props(['name','id'=>null,'label','hint'=>null,'error'=>null,'required'=>false,'accept'=>null,'multiple'=>false,'preview'=>null,'ratio'=>null,'enhanced'=>false,'maxBytes'=>null,'minWidth'=>null,'minHeight'=>null,'maxWidth'=>null,'maxHeight'=>null])
@php
    $id ??= 'upload-'.str_replace(['[',']','.'], ['-','','-'], $name);
    $enhanced = $enhanced && !$multiple && in_array($ratio, ['1:1','3:1'], true);
    $describedBy = trim(($hint ? $id.'-hint ' : '').($error ? $id.'-error ' : ''));
@endphp
<x-modern.forms.field :id="$id" :label="$label" :hint="$hint" :error="$error" :required="$required">
    <div class="ui-kit-upload" x-data="mediaUpload" data-preview-url="{{ $preview }}" data-preview-ratio="{{ $ratio }}" @if($enhanced) data-image-editor data-max-bytes="{{ $maxBytes }}" data-min-width="{{ $minWidth }}" data-min-height="{{ $minHeight }}" data-max-width="{{ $maxWidth }}" data-max-height="{{ $maxHeight }}" @endif>
        @if($enhanced)
            <div class="ui-image-drop" x-cloak x-bind:data-dragging="dragging" x-on:dragover.prevent="dragging=true" x-on:dragleave.prevent="dragging=false" x-on:drop.prevent="dropFile($event)">
                <button type="button" class="ui-image-choose" x-on:click="$refs.file.click()" x-bind:disabled="checking || cropping">
                    <x-modern.ui.icon name="image-plus" />
                    <strong x-text="source ? 'تغییر تصویر' : 'انتخاب تصویر'"></strong>
                    <small>یا فایل را اینجا رها کنید</small>
                </button>
            </div>
        @endif
        <input type="file" id="{{ $id }}" name="{{ $name }}" @required($required) @if ($multiple) multiple @endif @if ($accept) accept="{{ $accept }}" @endif @if ($error) aria-invalid="true" @endif @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif {{ $attributes->class('ui-control') }} x-ref="file" @if($enhanced) x-bind:class="{'ui-image-native-ready': ready}" x-bind:aria-busy="checking || cropping ? 'true' : 'false'" @endif @change="selectFile($event.target)">
        <span class="ui-muted" aria-live="polite" x-text="names" dir="auto"></span>
        @if ($enhanced)
            <div class="ui-image-preview" x-cloak x-show="source">
                <img :src="source || null" alt="پیش‌نمایش تصویر" :style="{objectPosition: cropX+'% '+cropY+'%'}" data-ratio="{{ $ratio }}">
                <div class="ui-image-actions">
                    <x-modern.ui.button type="button" variant="secondary" size="sm" x-show="canCrop" x-on:click="editing=!editing" x-bind:disabled="checking || cropping">تنظیم برش</x-modern.ui.button>
                    <x-modern.ui.button type="button" variant="quiet" size="sm" x-show="objectUrl" x-on:click="clearFile()" x-bind:disabled="cropping">لغو انتخاب</x-modern.ui.button>
                </div>
                <div class="ui-image-crop" x-show="editing && canCrop">
                    <label for="{{ $id }}-crop-x">موقعیت افقی</label>
                    <input id="{{ $id }}-crop-x" type="range" min="0" max="100" x-model.number="cropX" dir="ltr">
                    <label for="{{ $id }}-crop-y">موقعیت عمودی</label>
                    <input id="{{ $id }}-crop-y" type="range" min="0" max="100" x-model.number="cropY" dir="ltr">
                    <x-modern.ui.button type="button" variant="secondary" size="sm" x-bind:disabled="cropping" x-on:click="crop()">اعمال برش</x-modern.ui.button>
                </div>
            </div>
            <x-modern.ui.loading-indicator mode="inline" x-cloak x-show="checking || cropping" label="در حال پردازش تصویر…" />
            <p x-cloak x-show="error" x-text="error" role="alert" class="ui-error"></p>
        @elseif (in_array($ratio, ['1:1','3:1'], true) && !$multiple)
            <div class="tw:mt-2">
                <img x-show="source" x-cloak :src="source || null" alt="پیش‌نمایش تصویر" class="{{ $ratio === '1:1' ? 'tw:w-24 tw:aspect-square' : 'tw:w-full tw:aspect-[3/1]' }} tw:object-cover tw:rounded-xl">
                <x-modern.ui.button type="button" variant="secondary" x-cloak x-show="canCrop" x-bind:disabled="cropping" x-on:click="crop()">برش مرکزی تصویر</x-modern.ui.button>
                <p x-cloak x-show="error" x-text="error" role="status" class="ui-muted"></p>
            </div>
        @endif
    </div>
</x-modern.forms.field>
