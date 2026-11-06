{{-- Announcements tab. Figma 4182:186362 (desktop 4185:187359, footer 4186:188336). --}}
<form class="mgt-form" method="post" action="{{ route('dashboard.competitions.announcement') }}" data-mgt-html-fields="#mgt-ann-desc">
    @csrf
    <input type="hidden" value="{{ $competition->id }}" name="competition_id">
    <div class="ct-body">
        <h2 class="ct-heading">اطلاع رسانی</h2>
        <input class="ct-input" name="title" type="text" value="{{ old('title') }}" placeholder="عنوان" aria-label="عنوان" required>
        <textarea class="ct-textarea" id="mgt-ann-desc" name="description" placeholder="توضیحات" aria-label="توضیحات">{{ old('description') }}</textarea>
    </div>
    <div class="mgt-form__footer">
        <button class="mgt-btn mgt-btn--primary mgt-form__submit" type="submit">
            انتشار
            <span class="dl-ico" style="--s:20px;--ico:url('{{ $ico('mgt-send.svg') }}')"></span>
        </button>
    </div>
</form>
