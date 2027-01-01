<x-modern.layouts.async-page title="برداشت وجه تیم" :theme="$theme" :team-panel="true" :paths="[
    route('dashboard.teams.finance.wallet.dashboard',$team->public_id),
    route('dashboard.teams.finance.wallet.transactions',$team->public_id),
    route('dashboard.teams.finance.wallet.withdrawals',$team->public_id),
]">
    <div class="ui-team-operations ui-team-finance-polish">
        @php
            $walletUrl = route('dashboard.teams.finance.wallet.dashboard', ['publicId'=>$team->public_id,'theme'=>$theme]);
            $labels = ['pending'=>'در انتظار بررسی','approved'=>'تأیید شده؛ در انتظار تسویه','rejected'=>'رد شده','settled'=>'تسویه شده'];
            $tones = ['pending'=>'warning','approved'=>'warning','rejected'=>'error','settled'=>'success'];
        @endphp
        <x-modern.navigation.breadcrumb :items="[['label'=>'تیم‌های من','href'=>route('dashboard.teams.index',['theme'=>$theme])],['label'=>'کیف پول','href'=>$walletUrl],['label'=>'برداشت وجه']]" />
        <x-modern.layouts.page-header title="برداشت وجه" :description="$team->name">
            <x-modern.ui.button variant="secondary" :href="$walletUrl">بازگشت به کیف پول</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <x-modern.team-panel.wallet-nav :team="$team" :theme="$theme" active="withdrawals" />
        <div class="tw:my-4">
            <x-modern.feedback.form-notices :notice="session('team_withdrawal_notice')" :messages="$errors->all()" />
        </div>
        <div class="ui-team-wallet-operation">
            <x-wallet.brand-card :name="$team->name" :balance="number_format($available)" subtitle="Team Wallet" data-team-wallet-brand />
            <x-modern.ui.card data-glass="dense">
                <x-modern.ui.section-heading title="درخواست برداشت جدید" />
                <p class="ui-muted">موجودی رزروشده: <bdi>{{ number_format($reserved) }}</bdi> تومان</p>
                @if (!$canRequest)
                    <x-modern.feedback.alert tone="info">مجوز ثبت برداشت برای شما فعال نیست؛ سوابق در پایین قابل مشاهده است.</x-modern.feedback.alert>
                @elseif (!$configured)
                    <x-modern.feedback.alert tone="warning">سیاست مبلغ و تعداد برداشت هنوز تنظیم نشده است.</x-modern.feedback.alert>
                @elseif ($cards === [])
                    <x-modern.feedback.alert tone="warning">احراز هویت مالک و ثبت شبای تأییدشده برای برداشت ضروری است.</x-modern.feedback.alert>
                @elseif ($available < $min)
                    <x-modern.feedback.alert tone="warning">موجودی آزاد کمتر از حداقل برداشت است.</x-modern.feedback.alert>
                @else
                    <p class="ui-muted">حداقل {{ number_format($min) }}، حداکثر {{ number_format($max) }} تومان؛ سقف روزانه {{ $daily }} درخواست.</p>
                    <x-modern.feedback.alert tone="info">پس از ثبت، وجه رزرو می‌شود. تأیید مدیریت به معنای انتقال بانکی نیست.</x-modern.feedback.alert>
                    <x-modern.ui.button data-ui-kit-open="withdrawal-request" aria-haspopup="dialog" aria-controls="withdrawal-request" class="tw:mt-3">ثبت درخواست برداشت</x-modern.ui.button>
                    <x-modern.feedback.dialog id="withdrawal-request" title="ثبت و تأیید برداشت" size="md">
                        <form method="POST" action="{{ route('dashboard.teams.finance.wallet.withdrawals.store',$team->public_id) }}" class="tw:grid tw:gap-3" x-data="{ sending:false, amount: '' }" x-bind:aria-busy="sending ? 'true' : 'false'" x-on:submit="if (sending) { $event.preventDefault(); } else { sending=true; }">
                            @csrf
                            <input type="hidden" name="theme" value="{{ $theme }}">
                            <input type="hidden" name="key" value="{{ $key }}">
                            <x-modern.forms.select name="card_id" label="مقصد بانکی تأییدشده مالک" required>
                                <option value="">انتخاب مقصد</option>
                                @foreach ($cards as $card)
                                    <option value="{{ $card['id'] }}" @selected(old('card_id') === $card['id'])>{{ $card['label'] }}</option>
                                @endforeach
                            </x-modern.forms.select>
                            @php
                                $ceiling = min($max,$available);
                                $presets = array_filter([100000,200000,500000],fn ($amount) => $amount >= $min && $amount <= $ceiling);
                            @endphp
                            <div class="ui-team-wallet-filter-tabs" role="group" aria-label="انتخاب سریع مبلغ برداشت" x-cloak>
                                @foreach ($presets as $preset)
                                    <x-modern.ui.button variant="secondary" size="sm" type="button" data-wallet-amount="{{ $preset }}" x-on:click="amount = $el.dataset.walletAmount" x-bind:aria-pressed="String(amount) === $el.dataset.walletAmount">{{ number_format($preset) }} تومان</x-modern.ui.button>
                                @endforeach
                                <x-modern.ui.button variant="secondary" size="sm" type="button" data-wallet-amount="{{ $ceiling }}" x-on:click="amount = $el.dataset.walletAmount" x-bind:aria-pressed="String(amount) === $el.dataset.walletAmount">حداکثر مجاز ({{ number_format($ceiling) }})</x-modern.ui.button>
                            </div>
                            <x-modern.forms.input name="amount" label="مبلغ برداشت (تومان)" type="number" :min="$min" :max="$ceiling" step="1" :value="old('amount')" x-model="amount" x-init="amount = $el.value" inputmode="numeric" required />
                            <x-modern.feedback.alert tone="warning">مبلغ واردشده از موجودی قابل استفاده به موجودی رزرو منتقل می‌شود و فقط پس از تعیین تکلیف آزاد یا تسویه خواهد شد.</x-modern.feedback.alert>
                            <x-modern.forms.checkbox name="confirmed" label="مبلغ و مقصد برداشت را تأیید می‌کنم." value="1" required />
                            <x-modern.ui.button type="submit" x-bind:disabled="sending"><span x-show="!sending">تأیید و ثبت درخواست</span><span x-cloak x-show="sending" role="status">در حال ثبت درخواست…</span></x-modern.ui.button>
                        </form>
                    </x-modern.feedback.dialog>
                @endif
            </x-modern.ui.card>
        </div>
        <x-modern.ui.card data-glass="dense" class="tw:mt-4">
            <x-modern.ui.section-heading title="تاریخچه درخواست‌های برداشت" />
            @if ($history->isEmpty())
                <x-modern.feedback.empty-state title="درخواست برداشتی برای نمایش وجود ندارد." />
            @else
                <x-modern.ui.data-table label="درخواست‌های برداشت" :paginator="$history">
                    <x-slot:head><tr><th scope="col">شناسه</th><th scope="col">مبلغ (تومان)</th><th scope="col">وضعیت</th><th scope="col">زمان ثبت</th><th scope="col">جزئیات</th></tr></x-slot:head>
                    @foreach ($history as $item)
                        <tr>
                            <th scope="row"><bdi>{{ $item->id }}</bdi></th>
                            <td><bdi>{{ number_format((int) $item->amount) }}</bdi></td>
                            <td><x-modern.ui.status :value="$item->status" :labels="$labels" :tones="$tones" /></td>
                            <td><x-modern.ui.date-time :value="$item->created_at" /></td>
                            <td><x-modern.ui.button variant="secondary" :data-ui-kit-open="'withdrawal-'.$item->id" :aria-controls="'withdrawal-'.$item->id" aria-haspopup="dialog">پیگیری</x-modern.ui.button></td>
                        </tr>
                    @endforeach
                </x-modern.ui.data-table>
                @foreach ($history as $item)
                    <x-modern.feedback.dialog :id="'withdrawal-'.$item->id" title="پیگیری درخواست برداشت" size="md">
                        <x-modern.ui.status :value="$item->status" :labels="$labels" :tones="$tones" />
                        <p>مبلغ: <bdi>{{ number_format((int) $item->amount) }}</bdi> تومان</p>
                        <x-modern.ui.timeline :items="$item->timeline" label="مراحل درخواست" />
                        <x-slot:actions><x-modern.ui.button data-ui-kit-close>بستن</x-modern.ui.button></x-slot:actions>
                    </x-modern.feedback.dialog>
                @endforeach
            @endif
        </x-modern.ui.card>
    </div>
</x-modern.layouts.async-page>
