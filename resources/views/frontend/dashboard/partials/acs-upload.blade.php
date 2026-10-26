{{-- Account settings image drop zone: label, name, [accept, hint, document, locked] --}}
@php
    $locked = $locked ?? false;
    $document = $document ?? null;
    // uploads store a path relative to public/uploads; legacy rows hold an absolute "/uploads/..." path
    $thumb = $document ? $document->mediaUrl('thumb') : null;
    $thumbUrl = $thumb ? asset(str_starts_with($thumb, '/') ? ltrim($thumb, '/') : 'uploads/' . $thumb) : null;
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
        <span class="acs-upload__size">(حداکثر ۲ مگابایت)</span>
        <input class="acs-upload__input" type="file" name="{{ $name }}" accept="{{ $accept ?? '.jpg,.jpeg,.png' }}" @if($locked) disabled @endif>
    </span>
</label>
