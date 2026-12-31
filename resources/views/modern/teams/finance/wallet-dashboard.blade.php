<x-modern.layouts.async-page title="کیف پول تیم" :theme="$theme" :team-panel="true" :paths="[
    route('dashboard.teams.finance.wallet.dashboard',$team->public_id),
    route('dashboard.teams.finance.wallet.transactions',$team->public_id),
    route('dashboard.teams.finance.wallet.withdrawals',$team->public_id),
]">
    <div class="ui-team-operations ui-team-finance-polish">
        <x-modern.navigation.breadcrumb :items="[
            ['label'=>'داشبورد','href'=>route('dashboard')],
            ['label'=>'تیم‌های من','href'=>route('dashboard.teams.index',['theme'=>$theme])],
            ['label'=>'کیف پول تیم'],
        ]" />
        <x-modern.layouts.page-header title="مدیریت کیف پول">
            <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.index', ['team'=>$team->public_id,'theme'=>$theme])">بازگشت به تیم</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <x-modern.ui.profile-hero variant="compact" :title="$team->name" subtitle="کیف پول اختصاصی تیم" :avatar="$team->avatar_path ? $team->avatar() : null">
            <x-modern.ui.status :value="$team->lifecycle_status" :labels="['active'=>'فعال','suspended'=>'معلق','dissolved'=>'منحل‌شده']" :tones="['active'=>'success','suspended'=>'warning','dissolved'=>'error']" />
        </x-modern.ui.profile-hero>
        <x-modern.team-panel.wallet-nav :team="$team" :theme="$theme" active="overview" />
        @unless ($team->isActive())
            <x-modern.feedback.notice tone="warning">تیم فعال نیست؛ این صفحه فقط سوابق مالی را نمایش می‌دهد.</x-modern.feedback.notice>
        @endunless
        <section id="wallet-overview" class="tw:grid tw:gap-4">
            <div class="ui-team-wallet-summary" data-team-wallet-summary>
                <x-modern.ui.stat-card data-glass="medium" label="موجودی قابل استفاده" :value="number_format($available)" icon="wallet" hint="تومان" />
                <x-modern.ui.stat-card data-glass="medium" label="موجودی رزروشده" :value="number_format($reserved)" icon="shield" hint="تومان" />
                <x-modern.ui.stat-card data-glass="medium" label="کل موجودی" :value="number_format($available + $reserved)" icon="credit-card" hint="تومان؛ مجموع آزاد و رزرو" />
            </div>
            <div class="ui-team-wallet-operation">
                <x-modern.ui.card data-glass="dense">
                    <x-modern.ui.section-heading title="عملیات کیف پول" />
                    <div class="ui-team-wallet-actions">
                        @can('hasCaptainCapability', [$team, \App\Enums\TeamCaptainPermission::RequestWithdrawal])
                            <x-modern.ui.button :href="route('dashboard.teams.finance.wallet.withdrawals',['publicId'=>$team->public_id,'theme'=>$theme])">درخواست برداشت</x-modern.ui.button>
                        @endcan
                        <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.finance.wallet.transactions',['publicId'=>$team->public_id,'theme'=>$theme])">تراکنش‌های کیف پول</x-modern.ui.button>
                        <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.finance.wallet.withdrawals',['publicId'=>$team->public_id,'theme'=>$theme])">سوابق تسویه</x-modern.ui.button>
                        <x-modern.ui.button variant="ghost" data-ui-kit-open="wallet-balance-help" aria-haspopup="dialog" aria-controls="wallet-balance-help">راهنمای موجودی</x-modern.ui.button>
                    </div>
                </x-modern.ui.card>
                <x-wallet.brand-card :name="$team->name" :balance="number_format($available)" subtitle="Team Wallet" data-team-wallet-brand />
            </div>
            <x-modern.ui.series-chart title="روند موجودی قابل استفاده" unit="تومان" :points="$points" data-glass="dense" />
        </section>
        <x-modern.team-panel.membership-revenue :revenue="$revenue" />
        <x-modern.ui.card id="wallet-entries" data-glass="dense" class="tw:mt-4">
            <x-modern.ui.section-heading title="آخرین گردش‌های کیف پول">
                <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.finance.wallet.transactions', ['publicId'=>$team->public_id,'theme'=>$theme])">همه تراکنش‌ها</x-modern.ui.button>
            </x-modern.ui.section-heading>
            @if ($entries->isEmpty())
                <x-modern.feedback.empty-state title="هنوز گردش مالی ثبت نشده است." description="پس از ثبت عملیات مالی تیم، سوابق در این بخش نمایش داده می‌شوند." />
            @else
                <x-modern.ui.data-table label="آخرین گردش‌های کیف پول">
                    <x-slot:head><tr><th scope="col">نوع عملیات</th><th scope="col">مبلغ (تومان)</th><th scope="col">مانده آزاد</th><th scope="col">تاریخ</th></tr></x-slot:head>
                    @foreach ($entries as $entry)
                        <tr>
                            <th scope="row"><x-modern.ui.status :value="$entry->kind" :labels="['credit'=>'افزایش موجودی','debit'=>'کاهش موجودی','reserve'=>'رزرو وجه','release'=>'آزادسازی رزرو','capture'=>'مصرف وجه رزروشده']" :tones="['credit'=>'success','debit'=>'error','reserve'=>'warning','release'=>'success','capture'=>'neutral']" /></th>
                            <td><bdi>{{ number_format((int) $entry->amount) }}</bdi></td>
                            <td><bdi>{{ number_format((int) $entry->available_after) }}</bdi></td>
                            <td><x-modern.ui.date-time :value="$entry->created_at" /></td>
                        </tr>
                    @endforeach
                </x-modern.ui.data-table>
            @endif
        </x-modern.ui.card>
        <x-modern.ui.card id="wallet-help" class="tw:mt-4">
            <x-modern.ui.section-heading title="راهنمای کیف پول" />
            <x-modern.feedback.disclosure title="موجودی رزروشده چیست؟">وجهی که برای یک تعهد مالی کنار گذاشته شده و تا آزادسازی یا مصرف نهایی قابل استفاده نیست.</x-modern.feedback.disclosure>
            <x-modern.feedback.notice tone="info">برای ثبت و پیگیری درخواست برداشت، از بخش برداشت وجه استفاده کنید. انتقال بانکی پس از بررسی و تسویه توسط مدیریت انجام می‌شود.</x-modern.feedback.notice>
        </x-modern.ui.card>
        <x-modern.feedback.dialog id="wallet-balance-help" title="موجودی کیف پول" size="sm">
            <p>موجودی آزاد، مبلغ قابل استفاده تیم است. موجودی رزروشده بخشی از کل موجودی است و نباید دوباره به مبلغ قابل استفاده اضافه شود.</p>
            <x-slot:actions><x-modern.ui.button data-ui-kit-close>متوجه شدم</x-modern.ui.button></x-slot:actions>
        </x-modern.feedback.dialog>
    </div>
</x-modern.layouts.async-page>
