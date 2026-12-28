@php
    $action = route('dashboard.teams.competitions.registration.submit',$competition->id);
    $amount = (int) $competition->entry_price;
    $payment = $details['payment'];
    $intent = $details['intent'];
    $edit = $details['canEdit'];
    $revision = $details['revision'];
@endphp
@if ($registration)
    <x-modern.feedback.notice :tone="(int) $registration->getRawOriginal('status') === 4 ? 'warning' : 'success'">
        وضعیت ثبت‌نام: {{ \App\Enums\ParticipantStatus::getStatusName((int) $registration->getRawOriginal('status')) }}
    </x-modern.feedback.notice>
    @if ($payment)
        <x-modern.ui.stat-grid :items="[
            ['label'=>'مبلغ پرداخت‌شده','value'=>number_format($payment->amount).' تومان'],
            ['label'=>'منبع پرداخت','value'=>$payment->source_kind === 'team' ? 'کیف پول تیم' : 'کیف پول شخصی'],
            ['label'=>'استرداد ثبت‌شده','value'=>number_format($payment->refunded_amount).' تومان'],
        ]" />
    @endif
    @if ($revision)
        <p>نسخه رسمی ترکیب: {{ $revision->revision }} · {{ count($details['starters']) }} اصلی · {{ count($details['reserves']) }} ذخیره</p>
        <p class="ui-muted">بازیکنان اصلی: {{ $team->members()->whereIn('users.id',$details['starters'])->pluck('users.username')->implode('، ') ?: '—' }}</p>
        <p class="ui-muted">بازیکنان ذخیره: {{ $team->members()->whereIn('users.id',$details['reserves'])->pluck('users.username')->implode('، ') ?: '—' }}</p>
    @endif
    @if ($edit)
        <form method="post" action="{{ $action }}" data-async-form>
            @csrf
            <input type="hidden" name="team" value="{{ $team->public_id }}">
            <input type="hidden" name="theme" value="{{ $theme }}">
            <input type="hidden" name="operation" value="withdraw">
            <x-modern.feedback.notice tone="warning">در صورت انصراف، {{ number_format($details['refund']) }} تومان به منبع اصلی پرداخت بازمی‌گردد. ثبت‌نام مجدد این تیم در همین مسابقه مجاز نیست.</x-modern.feedback.notice>
            <x-modern.forms.checkbox name="consent" required label="شرایط انصراف و استرداد را تأیید می‌کنم." />
            <x-modern.ui.button type="submit" variant="danger">انصراف از مسابقه</x-modern.ui.button>
        </form>
    @endif
@endif
@if (!$registration && $intent)
    <x-modern.ui.card>
        <x-modern.ui.section-heading title="پرداخت بانکی ثبت‌نام" />
        <p>کسری موجودی: {{ number_format($intent->shortfall) }} تومان (کارمزد احتمالی درگاه جداگانه محاسبه می‌شود).</p>
        <form method="post" action="{{ $action }}" data-async-native>
            @csrf
            <input type="hidden" name="team" value="{{ $team->public_id }}">
            <input type="hidden" name="theme" value="{{ $theme }}">
            <input type="hidden" name="intent" value="{{ $intent->id }}">
            <input type="hidden" name="operation" value="{{ $intent->status === 'quoted' ? 'pay' : 'complete' }}">
            <x-modern.forms.checkbox name="consent" required label="مبلغ و ترکیب ثبت‌شده در درخواست پرداخت را تأیید می‌کنم." />
            <x-modern.ui.button type="submit" :disabled="$intent->status === 'quoted' && $reason !== null">{{ $intent->status === 'quoted' ? 'انتقال به درگاه بانکی' : 'بررسی پرداخت و تکمیل ثبت‌نام' }}</x-modern.ui.button>
        </form>
        <p class="ui-muted">پرداخت بانکی فقط کیف پول شخصی را شارژ می‌کند. پس از تأیید بانک، ثبت‌نام باید تکمیل شود. اگر شرایط تغییر کند، مبلغ در کیف پول باقی می‌ماند.</p>
    </x-modern.ui.card>
@endif
@if ((!$registration && !$reason) || ($edit && $revision))
    <form method="post" action="{{ $action }}" @if($registration) data-async-form @else data-async-native @endif>
        @csrf
        <input type="hidden" name="team" value="{{ $team->public_id }}">
        <input type="hidden" name="theme" value="{{ $theme }}">
        <input type="hidden" name="operation" value="{{ $registration ? 'roster' : 'register' }}">
        @if ($registration)<input type="hidden" name="revision" value="{{ $revision->revision }}">@endif
        <x-modern.ui.section-heading :title="$registration ? 'ویرایش ترکیب رسمی' : 'انتخاب ترکیب'" />
        <p class="ui-muted">دقیقاً {{ $competition->team_starter_count }} بازیکن اصلی و حداکثر {{ $competition->team_reserve_count }} ذخیره انتخاب کنید. بازیکن تکراری مجاز نیست.</p>
        @if ($details['members']->count() < (int) $competition->team_starter_count)
            <x-modern.feedback.notice tone="warning">تعداد اعضای واجد شرایط برای ترکیب اصلی کافی نیست.</x-modern.feedback.notice>
        @else
            <fieldset>
                <legend>بازیکنان اصلی</legend>
                @foreach ($details['members'] as $member)
                    <x-modern.forms.checkbox name="starters[]" :value="$member->id" :checked="in_array((int) $member->id,(array) old('starters',$details['starters']))" :label="$member->username" />
                @endforeach
            </fieldset>
            @if ((int) $competition->team_reserve_count > 0)
                <fieldset>
                    <legend>بازیکنان ذخیره</legend>
                    @foreach ($details['members'] as $member)
                        <x-modern.forms.checkbox name="reserves[]" :value="$member->id" :checked="in_array((int) $member->id,(array) old('reserves',$details['reserves']))" :label="$member->username" />
                    @endforeach
                </fieldset>
            @endif
            @unless ($registration)
                <input type="hidden" name="amount" value="{{ $amount }}">
                <input type="hidden" name="percentage" value="{{ $competition->team_refund_percentage }}">
                <x-modern.ui.section-heading title="هزینه و روش پرداخت" />
                @if ($amount === 0)
                    <input type="hidden" name="source" value="free">
                    <p>ثبت‌نام رایگان است.</p>
                @else
                    <p>هزینه: {{ number_format($amount) }} تومان · درصد استرداد: {{ $competition->team_refund_percentage }}٪</p>
                    <x-modern.forms.select name="source" label="منبع پرداخت" required>
                        <option value="">انتخاب کنید</option>
                        @if ($details['personal'] >= $amount)<option value="personal">کیف پول شخصی ({{ number_format($details['personal']) }} تومان)</option>@endif
                        @if ($details['canSpend'] && $details['teamBalance'] >= $amount)<option value="team">کیف پول تیم ({{ number_format($details['teamBalance']) }} تومان)</option>@endif
                        @if ($details['personal'] < $amount)<option value="gateway">شارژ کسری کیف پول شخصی از درگاه</option>@endif
                    </x-modern.forms.select>
                @endif
            @endunless
            <x-modern.forms.checkbox name="consent" required label="ترکیب و شرایط این عملیات را تأیید می‌کنم." />
            <x-modern.ui.button type="submit">{{ $registration ? 'ذخیره ترکیب' : 'تأیید و ادامه ثبت‌نام' }}</x-modern.ui.button>
        @endif
    </form>
@endif
