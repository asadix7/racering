@props(['revenue'])
<x-modern.ui.card id="membership-revenue" class="tw:my-4" data-glass="dense">
    <x-modern.ui.section-heading title="درآمد حق عضویت" description="مجموع تمام دوره‌های پرداخت‌شده و بازپرداخت‌ها؛ مستقل از سایر گردش‌های کیف پول." />
    <div class="tw:grid tw:gap-3 tw:sm:grid-cols-3">
        <x-modern.ui.stat-card label="دریافت حق عضویت" :value="number_format($revenue['gross'])" icon="wallet" hint="تومان" />
        <x-modern.ui.stat-card label="بازپرداخت عضویت" :value="number_format($revenue['refunded'])" icon="credit-card" hint="تومان" />
        <x-modern.ui.stat-card label="خالص دریافتی عضویت" :value="number_format($revenue['net'])" icon="wallet" hint="تومان؛ نه موجودی قابل برداشت" />
    </div>
    <x-modern.team-panel.membership-payment-table :periods="$revenue['periods']" :show-member="true" />
</x-modern.ui.card>
