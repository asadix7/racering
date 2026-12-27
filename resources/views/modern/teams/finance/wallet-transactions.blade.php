<x-modern.layouts.async-page title="تراکنش‌های کیف پول تیم" :theme="$theme" :paths="[
    route('dashboard.teams.finance.wallet.dashboard',$team->public_id),
    route('dashboard.teams.finance.wallet.transactions',$team->public_id),
    route('dashboard.teams.finance.wallet.withdrawals',$team->public_id),
]">
        @php
            $walletUrl = route('dashboard.teams.finance.wallet.dashboard', ['publicId'=>$team->public_id,'theme'=>$theme]);
            $transactionsUrl = route('dashboard.teams.finance.wallet.transactions', $team->public_id);
        @endphp
        <x-modern.navigation.breadcrumb :items="[
            ['label'=>'تیم‌های من','href'=>route('dashboard.teams.index')],
            ['label'=>'کیف پول تیم','href'=>$walletUrl],
            ['label'=>'تراکنش‌ها'],
        ]" />
        <x-modern.layouts.page-header title="تراکنش‌های کیف پول" :description="$team->name">
            <x-modern.ui.button variant="secondary" :href="$walletUrl">بازگشت به کیف پول</x-modern.ui.button>
            <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.finance.wallet.transactions', ['publicId'=>$team->public_id,'theme'=>$theme === 'dark' ? 'light' : 'dark','kind'=>$kind,'q'=>$q])">{{ $theme === 'dark' ? 'حالت روشن' : 'حالت تاریک' }}</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <x-modern.navigation.tabs :async="true" variant="segmented" label="بخش‌های کیف پول" :items="[
            ['label'=>'نمای کلی','href'=>$walletUrl,'icon'=>'wallet'],
            ['label'=>'تراکنش‌ها','href'=>route('dashboard.teams.finance.wallet.transactions', ['publicId'=>$team->public_id,'theme'=>$theme]),'active'=>true,'icon'=>'credit-card'],
                ['label'=>'برداشت وجه','href'=>route('dashboard.teams.finance.wallet.withdrawals', ['publicId'=>$team->public_id,'theme'=>$theme]),'icon'=>'wallet'],
        ]" />
        <x-modern.ui.card data-glass="dense" class="tw:my-4">
            <x-modern.ui.section-heading title="جستجو و فیلتر تراکنش‌ها">
                <x-modern.ui.badge>{{ number_format($entries->total()) }} نتیجه</x-modern.ui.badge>
            </x-modern.ui.section-heading>
            <x-modern.forms.filter-bar :action="$transactionsUrl" :query="$q" id="wallet-transaction-search" label="شناسه عددی تراکنش" :reset-href="route('dashboard.teams.finance.wallet.transactions', ['publicId'=>$team->public_id,'theme'=>$theme])">
                <input type="hidden" name="theme" value="{{ $theme }}">
                <x-modern.forms.select name="kind" label="نوع عملیات">
                    <option value="">همه عملیات</option>
                    @foreach ($labels as $key=>$label)
                        <option value="{{ $key }}" @selected($kind === $key)>{{ $label }}</option>
                    @endforeach
                </x-modern.forms.select>
            </x-modern.forms.filter-bar>
        </x-modern.ui.card>
        <x-modern.ui.card data-glass="dense">
            <x-modern.ui.section-heading title="دفتر گردش مالی" />
            @if ($entries->isEmpty())
                <x-modern.feedback.empty-state title="تراکنشی برای نمایش وجود ندارد." description="در صورت استفاده از فیلترها، آن‌ها را پاک کنید و دوباره جستجو کنید." />
            @else
                <x-modern.ui.data-table label="تراکنش‌های کیف پول" :paginator="$entries">
                    <x-slot:head><tr><th scope="col">شناسه</th><th scope="col">نوع عملیات</th><th scope="col">مبلغ (تومان)</th><th scope="col">مانده آزاد</th><th scope="col">تاریخ</th><th scope="col">جزئیات</th></tr></x-slot:head>
                    @foreach ($entries as $entry)
                        <tr>
                            <th scope="row"><bdi>{{ $entry->id }}</bdi></th>
                            <td><x-modern.ui.status :value="$entry->kind" :labels="$labels" :tones="$tones" /></td>
                            <td><bdi>{{ number_format((int) $entry->amount) }}</bdi></td>
                            <td><bdi>{{ number_format((int) $entry->available_after) }}</bdi></td>
                            <td><x-modern.ui.date-time :value="$entry->created_at" /></td>
                            <td><x-modern.ui.button variant="secondary" :data-ui-kit-open="'wallet-entry-'.$entry->id" :aria-controls="'wallet-entry-'.$entry->id" aria-haspopup="dialog">مشاهده</x-modern.ui.button></td>
                        </tr>
                    @endforeach
                </x-modern.ui.data-table>
                @foreach ($entries as $entry)
                    <x-modern.feedback.dialog :id="'wallet-entry-'.$entry->id" title="جزئیات گردش مالی" size="md">
                        <x-modern.ui.status :value="$entry->kind" :labels="$labels" :tones="$tones" />
                        <dl class="ui-list tw:mt-3">
                            <div><dt>شناسه تراکنش</dt><dd><bdi>{{ $entry->id }}</bdi></dd></div>
                            <div><dt>زمان ثبت</dt><dd><x-modern.ui.date-time :value="$entry->created_at" /></dd></div>
                            @foreach (['amount'=>'مبلغ عملیات','available_delta'=>'تغییر موجودی آزاد','reserved_delta'=>'تغییر موجودی رزرو','available_after'=>'مانده آزاد پس از عملیات','reserved_after'=>'مانده رزرو پس از عملیات'] as $field=>$label)
                                <div><dt>{{ $label }}</dt><dd><bdi>{{ number_format((int) $entry->{$field}) }}</bdi> تومان</dd></div>
                            @endforeach
                        </dl>
                        <x-slot:actions><x-modern.ui.button data-ui-kit-close>بستن</x-modern.ui.button></x-slot:actions>
                    </x-modern.feedback.dialog>
                @endforeach
            @endif
        </x-modern.ui.card>
</x-modern.layouts.async-page>
