@props(['terms','amount'])
<section aria-label="تعرفه و شرایط عضویت" class="ui-public-profile-overview" id="membership-terms">
    <div class="ui-public-profile-about">
        <h2>تعرفه و شرایط عضویت</h2>
        <x-modern.public.membership-price :amount="$amount" />
        <p class="ui-muted">عضویت منوط به احراز هم‌زمان شرایط بازی و تیم، ظرفیت و بررسی نهایی سامانه است. نمایش شرایط به معنی تأیید عضویت شما نیست.</p>
        @if ($amount > 0)<p class="ui-muted">تعرفه برای یک سال است؛ مبلغ نهایی پیش از پرداخت دوباره بررسی می‌شود.</p>@endif
    </div>
    <div>
        @foreach (['game'=>'شرایط بازی','team'=>'شرایط اختصاصی تیم'] as $scope=>$label)
            <h3 class="tw:font-semibold tw:mb-1">{{ $label }}</h3>
            @if ($terms[$scope] === [])
                <p class="ui-muted tw:text-sm">شرط اضافی ثبت نشده است.</p>
            @else
                <dl class="ui-profile-facts tw:mb-3">
                    @foreach ($terms[$scope] as $term)
                        <div><dt>{{ $term['label'] }}</dt><dd dir="auto">{{ $term['value'] }}</dd></div>
                    @endforeach
                </dl>
            @endif
        @endforeach
    </div>
</section>
