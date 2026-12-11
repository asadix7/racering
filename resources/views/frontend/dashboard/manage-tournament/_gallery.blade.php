{{-- Gallery tab. Figma 4182:183180 (empty / uploaded / hover). Dropzone renders previews into #mgtGalleryList. --}}
<div class="mgt-gallery">
    <input type="hidden" id="gallery-data" value="{{ json_encode($gallery) }}">
    <h2 class="mgt-gallery__label">گالری رسانه ها</h2>
    <div id="dropzone" class="mgt-drop">
        <div class="dz-message mgt-drop__msg">
            <span class="mgt-drop__row">
                <span>فایل خود را اینجا رها کنید و یا برای انتخاب کلیک کنید</span>
                <span class="dl-ico" style="--s:24px;--ico:url('{{ $ico('mgt-cloud-upload.svg') }}')"></span>
            </span>
            <span class="mgt-drop__formats">( فرمت های مجاز: {{ implode(', ', array_unique(array_map('strtolower', config('app.media.competitions.validMimes')))) }})</span>
            @php
                $imageMaxMb = (int) config('app.media.competitions.maxFileSize') / 1024;
                $videoMaxMb = \App\Competition\Commands\UploadMediaCompetitionCommand::maxVideoSize(auth()->user()) / 1024;
            @endphp
            <span class="mgt-drop__size">{{ $videoMaxMb > $imageMaxMb ? "حداکثر حجم ویدئو {$videoMaxMb} مگابایت و تصویر {$imageMaxMb} مگابایت" : "حداکثر {$imageMaxMb} مگابایت" }}</span>
        </div>
    </div>
    <h2 class="mgt-gallery__label" data-mgt-uploaded-label hidden>رسانه‌های آپلود شده</h2>
    <div class="mgt-media" id="mgtGalleryList"></div>
</div>

<template id="mgtMediaTpl">
    <div class="dz-preview mgt-media__item">
        <div class="mgt-media__thumb"><img data-dz-thumbnail alt=""></div>
        <button type="button" class="mgt-media__play" aria-label="پخش ویدئو"><img src="{{ $ico('mgt-play.svg') }}" alt="" width="26" height="26"></button>
        <button type="button" class="mgt-media__remove" data-dz-remove aria-label="حذف فایل"><img src="{{ $ico('mgt-close-square.svg') }}" alt="" width="26" height="26"></button>
        <div class="mgt-media__progress"><span data-dz-uploadprogress></span></div>
        <div class="mgt-media__error"><span data-dz-errormessage></span></div>
    </div>
</template>
