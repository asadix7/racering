@extends('frontend.dashboard.layouts.master')
@section('title','ایجاد مسابقه جدید')
@section('body-class','dl-layout ct-layout')
@section('content')
    @php
        // Figma order (RTL): تک حذفی، لیگ، گروهی
        $ctMeta = [
            'elimination' => ['icon' => 'ct-document.svg', 'title' => 'تک حذفی', 'desc' => 'جدول حذفی رو‌در‌رو؛ بازندهٔ هر بازی حذف می‌شود.'],
            'league'      => ['icon' => 'ct-cup-24.svg',   'title' => 'لیگ',     'desc' => 'همه با هم بازی می‌کنند و بر پایهٔ امتیاز رتبه می‌گیرند.'],
            'group'       => ['icon' => 'ct-people.svg',   'title' => 'گروهی',   'desc' => 'تقسیم به گروه‌ها، سپس صعود به مرحلهٔ حذفی.'],
        ];
        $ctTypes = collect($types)->filter(fn ($t) => isset($ctMeta[$t->name]))
            ->sortBy(fn ($t) => array_search($t->name, array_keys($ctMeta)))->values();
    @endphp

    <div class="ct" data-ct-type-page>
        @include('frontend.dashboard.create-tournament._head', ['current' => 1, 'fake' => false])

        @if(session('proLockCount'))
            @include('frontend.dashboard.partials.pro-lock', [
                'text' => 'ویژه کاربران پرو',
                'note' => 'کاربران پرو می‌توانند در هر ماه مسابقات بیشتری برگزار کنند.',
            ])
        @endif

        <div class="ct-intro">
            <div class="ct-intro__text">
                <h2 class="ct-heading">چه نوع مسابقه‌ای می‌سازید؟</h2>
                <p class="ct-sub">ساختار رقابت را انتخاب کنید. این انتخاب فیلدهای مراحل بعد را تعیین می‌کند.</p>
            </div>

            <div class="ct-types" role="radiogroup" aria-label="نوع مسابقه">
                @foreach($ctTypes as $i => $type)
                    <label class="ct-option {{ $i === 0 ? 'is-active' : '' }}">
                        <input type="radio" name="ct_type" value="{{ $type->name }}"
                               data-url="{{ route($type->routeName, ['type' => $type->name]) }}" {{ $i === 0 ? 'checked' : '' }}>
                        <span class="ct-option__icon">
                            <span class="dl-ico" style="--s:24px;--ico:url('{{ asset('assets/img/icons/' . $ctMeta[$type->name]['icon']) }}')"></span>
                        </span>
                        <span class="ct-option__text">
                            <span class="ct-option__title">{{ $ctMeta[$type->name]['title'] }}</span>
                            <span class="ct-option__desc">{{ $ctMeta[$type->name]['desc'] }}</span>
                        </span>
                    </label>
                @endforeach
            </div>

            <div class="ct-format" data-ct-format>
                <div class="ct-option__text">
                    <span class="ct-option__title">نحوهٔ برگزاری تک‌حذفی</span>
                    <span class="ct-option__desc">این انتخاب فقط برای مسابقات تک‌حذفی در دسترس است.</span>
                </div>
                <div class="ct-format__options" role="radiogroup" aria-label="نحوهٔ برگزاری">
                    <label class="ct-option ct-option--sm is-active">
                        <input type="radio" name="ct_format" value="official" checked>
                        <span class="ct-option__text">
                            <span class="ct-option__title">رسمی</span>
                            <span class="ct-option__desc">ثبت‌نام عمومی، مدیریت قوانین، مراحل و نتایج.</span>
                        </span>
                    </label>
                    <label class="ct-option ct-option--sm">
                        <input type="radio" name="ct_format" value="fake">
                        <span class="ct-option__text">
                            <span class="ct-option__title">غیررسمی</span>
                            <span class="ct-option__desc">ثبت‌نام عمومی غیرفعال؛ فقط مدیر شرکت‌کننده اضافه می‌کند.</span>
                        </span>
                    </label>
                </div>
            </div>
        </div>

        <div class="ct-divider"></div>

        <div class="ct-actions">
            <a href="{{ route('dashboard.competitions') }}" class="ct-btn ct-btn--cancel">انصراف</a>
            <button type="button" class="ct-btn ct-btn--primary" data-ct-continue>
                ادامه
                <img src="{{ asset('assets/img/icons/ct-arrow-left.svg') }}" alt="">
            </button>
        </div>
    </div>
@endsection

@section('script')
    <script>
        $(function () {
            const $page = $('[data-ct-type-page]');
            const $format = $page.find('[data-ct-format]');

            function syncOptions() {
                $page.find('.ct-option').each(function () {
                    $(this).toggleClass('is-active', $(this).find('input').is(':checked'));
                });
                $format.prop('hidden', $page.find('input[name=ct_type]:checked').val() !== 'elimination');
            }

            $page.on('change', 'input[name=ct_type], input[name=ct_format]', syncOptions);
            syncOptions();

            $page.on('click', '[data-ct-continue]', function () {
                const $type = $page.find('input[name=ct_type]:checked');
                if (!$type.length) return;
                let url = $type.data('url');
                if ($type.val() === 'elimination' && $page.find('input[name=ct_format]:checked').val() === 'fake') {
                    url += '?fake=yes';
                }
                window.location.href = url;
            });
        });
    </script>
@endsection
