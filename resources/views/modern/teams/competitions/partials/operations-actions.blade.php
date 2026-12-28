@php
    $status = (int) $competition->status;
    $action = route('dashboard.teams.competitions.operations.update',$competition->id);
    $options = [
        'draw'=>['قرعه‌کشی اولیه',$status === 1 && $competition->registration_deadline && now()->gte($competition->registration_deadline) && $competition->start_at && now()->lt($competition->start_at) && $matches->isEmpty()],
        'advance'=>['پیشبرد مرحله یا پایان ورزشی',in_array($status,[2,3],true)],
        'cancel'=>['لغو مسابقه و استرداد',$status === 1 && $competition->start_at && now()->lt($competition->start_at)],
        'fund'=>['تأمین جایزه از کیف پول برگزارکننده',in_array($status,[1,6],true) && !$fund && count($competition->normalizedPrizes()) > 0],
        'return'=>['تسویه با بازگشت وجه به منبع اصلی',$status === 4 && !$settlement && (int) $competition->entry_price > 0],
        'revenue'=>['تسویه درآمد طبق سیاست مصوب',$status === 4 && !$settlement && (int) $competition->entry_price > 0],
    ];
@endphp
@if($financial)
    <x-modern.ui.card>
        <x-modern.ui.section-heading title="وضعیت مالی مسابقه" />
        <p>تأمین جایزه: {{ $fund ? number_format($fund->amount).' تومان — '.(['held'=>'رزرو شده','distributed'=>'توزیع شده','refunded'=>'مسترد شده'][$fund->status] ?? 'نامشخص') : 'ثبت نشده' }}</p>
        <p>تسویه: {{ $settlement && $settlement->completed_at ? number_format($settlement->amount).' تومان — تکمیل شده' : 'تکمیل نشده' }}</p>
    </x-modern.ui.card>
@endif
@foreach($options as $operation=>[$label,$ready])
    @if($ready && ($permissions[$operation] ?? false))
        <form method="post" action="{{ $action }}" class="ui-card tw:grid tw:gap-3" data-async-form>
            @csrf
            <input type="hidden" name="operation" value="{{ $operation }}">
            <input type="hidden" name="theme" value="{{ $theme }}">
            <x-modern.ui.section-heading :title="$label" />
            @if(in_array($operation,['cancel','return','revenue'],true))
                <x-modern.forms.textarea name="reason" label="دلیل عملیات" required maxlength="2000" />
            @endif
            @if($operation === 'fund')<p>مبلغ جایزه: {{ number_format(array_sum(array_column($competition->normalizedPrizes(),'amount'))) }} تومان</p>@endif
            <x-modern.forms.checkbox name="consent" required label="این عملیات و آثار آن را تأیید می‌کنم." />
            <x-modern.ui.button type="submit" :variant="in_array($operation,['cancel','return','revenue','fund'],true) ? 'danger' : 'primary'">{{ $label }}</x-modern.ui.button>
        </form>
    @endif
@endforeach
@if($awards)
    <form method="post" action="{{ $action }}" class="ui-card tw:grid tw:gap-3" data-async-form>
        @csrf
        <input type="hidden" name="operation" value="award">
        <input type="hidden" name="theme" value="{{ $theme }}">
        <x-modern.ui.section-heading title="تخصیص جوایز" />
        @foreach($awards as $award)
            <fieldset>
                <legend>رتبه {{ $award['rank'] }} — {{ $award['team'] }} — {{ number_format($award['amount']) }} تومان</legend>
                <x-modern.forms.select :name="'allocation['.$award['rank'].'][mode]'" label="روش تخصیص" required>
                    <option value="">انتخاب کنید</option>
                    <option value="team">کیف پول تیم</option>
                    @if($award['players']->isNotEmpty())<option value="players">تقسیم بین بازیکنان حاضر</option>@endif
                </x-modern.forms.select>
                @foreach($award['players'] as $player)
                    <x-modern.forms.input :name="'allocation['.$award['rank'].'][shares]['.$player->id.']'" :label="'سهم '.$player->username.' (تومان)'" type="number" min="0" :max="$award['amount']" />
                @endforeach
                <p class="ui-muted">برای تخصیص شخصی، مجموع سهم‌ها باید دقیقاً برابر جایزه باشد.</p>
            </fieldset>
        @endforeach
        <x-modern.forms.checkbox name="consent" required label="تخصیص نهایی و پرداخت جوایز را تأیید می‌کنم." />
        <x-modern.ui.button type="submit" variant="danger">پرداخت جوایز</x-modern.ui.button>
    </form>
@endif
