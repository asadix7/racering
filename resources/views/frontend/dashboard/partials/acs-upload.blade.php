{{-- Account settings image drop zone: label, name, [accept, hint, document, locked] --}}
@php
    $locked = $locked ?? false;
    $document = $document ?? null;
    $thumbUrl = $document?->protectedMediaUrl('thumb');
@endphp
<label class="acs-upload {{ $locked ? 'is-locked' : '' }}">
    <span class="acs-field__label">{{ $label }}</span>
    <span class="acs-upload__box">
        @if($thumbUrl)
            <img class="acs-upload__preview" src="{{ $thumbUrl }}" alt="{{ $label }}" onerror="this.remove()">
        @endif
        <span class="acs-upload__btn">انتخاب تصویر</span>
        <span class="acs-upload__hint">
            @if($document)
                <span class="acs-upload__status">{{ config("app.identifyStatuses.{$document->status}") }}</span>
            @else
                {{ $hint ?? 'فرمت‌های مجاز: jpg, png' }}
            @endif
        </span>
        <span class="acs-upload__size">(حداکثر ۵ مگابایت)</span>
        <input class="acs-upload__input" type="file" name="{{ $name }}" accept="{{ $accept ?? '.jpg,.jpeg,.png' }}" @if($locked) disabled @endif>
    </span>
</label>
