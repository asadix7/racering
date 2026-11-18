{{-- Settings tab for a competition admin without full access: only the field groups their permissions cover
     (توضیحات → title/description/rules, تعویق → start time, ورودی و جوایز → prizes). Same markup as _settings. --}}
@php
    $calendar  = $ico('ct-calendar-2.svg');
    $asText    = fn ($html) => trim(html_entity_decode(strip_tags(preg_replace(['~<br\s*/?>~i', '~</p>\s*~i'], ["\n", "\n\n"], (string) $html)), ENT_QUOTES, 'UTF-8'));
    $canDesc   = $competition->canManage('description');
    $canDelay  = $competition->canManage('postpone') && !$competition->is_fake && $competition->canUpdateStartAt();
    $canPrizes = $competition->canManage('entry_prizes') && !$competition->is_fake;
    $awards    = $competition->prizes() ? collect(json_decode($competition->prizes()->value))->values() : collect();
@endphp

<form id="mgt-settings" class="mgt-form mgt-settings" method="POST" novalidate
      action="{{ route('dashboard.competitions.action', [$competition->id, 'action' => 'update-settings-limited']) }}"
      @if($canDesc) data-mgt-html-fields="#mgt-description,#mgt-rules" @endif>
    @csrf

    @if($canDesc)
        <section class="ct-body">
            <h2 class="ct-heading">اطلاعات مسابقه</h2>
            <label class="ct-field">
                <input class="ct-input" name="title" type="text" value="{{ old('title', $competition->title) }}" placeholder="نام مسابقه" aria-label="نام مسابقه" required>
            </label>
            <textarea class="ct-textarea" id="mgt-description" name="description" placeholder="توضیحات مسابقه" aria-label="توضیحات مسابقه">{{ old('description', $asText($competition->content)) }}</textarea>
            <div class="ct-field">
                <textarea class="ct-textarea" id="mgt-rules" name="rules" placeholder="قوانین مسابقه" aria-label="قوانین مسابقه">{{ old('rules', $asText($competition->rules())) }}</textarea>
                <p class="ct-warn">(در صورت خالی گذاشتن، از قوانین پیش فرض سایت استفاده می‌شود.)</p>
            </div>
        </section>
        <div class="ct-divider"></div>
    @endif

    @if($canDelay)
        <section class="ct-body">
            <h2 class="ct-heading">زمان شروع</h2>
            <label class="ct-field ct-field--287">
                <span class="ct-select">
                    <input type="text" id="mgt-start" readonly placeholder="زمان شروع را انتخاب کنید" autocomplete="off" data-alt="start_at">
                    <span class="dl-ico" style="--s:24px;--ico:url('{{ $calendar }}')"></span>
                </span>
                <input type="hidden" name="start_at" value="{{ old('start_at', $competition->timestamp()) }}">
            </label>
        </section>
        <div class="ct-divider"></div>
    @endif

    @if($canPrizes)
        <section class="ct-body">
            <div class="ct-group ct-group--8">
                <h2 class="ct-heading">تعیین جوایز</h2>
                <p class="ct-sub">مبالغ جایزه از موجودی حساب برگزار کننده کم میشود.</p>
                <p class="ct-warn">در صورت خالی گذاشتن فیلد جایزه ای برای فرد درنظر گرفته نمیشود</p>
            </div>
            @if($competition->canChangeAwards())
                <div class="mgt-awards awards" data-mgt-awards data-max="{{ $maxAwards }}" data-maxtotal="{{ $MaxTotalAwards }}">
                    @forelse($awards as $index => $award)
                        <input class="ct-input ct-field--432 awards-input" name="awards[{{ $index }}]" value="{{ $award->amount ?? '' }}" type="number" step="1000" min="1000"
                               placeholder="جایزه نفر {{ number2string($index + 1) }}" aria-label="جایزه نفر {{ number2string($index + 1) }}">
                    @empty
                        <input class="ct-input ct-field--432 awards-input" name="awards[0]" type="number" step="1000" min="1000" placeholder="جایزه نفر اول" aria-label="جایزه نفر اول">
                    @endforelse
                </div>
                <button type="button" class="ct-add" data-mgt-add-award>
                    افزودن
                    <img src="{{ $ico('mgt-plus.svg') }}" alt="">
                </button>
            @else
                <div class="ct-notice">
                    <img src="{{ $ico('mgt-info-square.svg') }}" alt="">
                    پس از ثبت نام شرکت کنندگان، جوایز قابل تغییر نیست
                </div>
            @endif
        </section>
        <div class="ct-divider"></div>
    @endif

    @if($canDesc || $canDelay || ($canPrizes && $competition->canChangeAwards()))
        <div class="mgt-form__footer">
            <button class="mgt-btn mgt-btn--primary mgt-form__submit" type="submit">
                ذخیره تنظیمات
                <span class="dl-ico" style="--s:20px;--ico:url('{{ $ico('mgt-save-disk.svg') }}')"></span>
            </button>
        </div>
    @else
        <p class="mgt-empty">در حال حاضر تنظیمی برای ویرایش وجود ندارد</p>
    @endif
</form>
