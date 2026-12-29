<x-modern.ui.profile-hero variant="immersive" summary-placement="overlay" :title="$team->name" :subtitle="$team->game?->faName ?: $team->game?->name" :image="$team->coverUrl()" :avatar="$team->avatar_path ? $team->avatar() : null" cover-ratio="profile" :heading-level="1" data-profile-name="{{ $team->name }}" data-profile-membership-mode="{{ $team->membership_mode }}" class="ui-public-profile-hero ui-team-cinematic-hero">
    <p class="ui-profile-eyebrow"><span aria-hidden="true"></span> پروفایل رسمی تیم</p>
    <div class="ui-public-profile-identity-meta">
        <span class="ui-muted"><bdi dir="ltr">{{ '@'.$team->username }}</bdi></span>
        <x-modern.public.membership-status :mode="$team->membership_mode" />
        <x-modern.public.membership-price :amount="$annualFee" />
    </div>
    <x-slot:actions>
        <x-modern.public.membership-action :team="$team" :state="$membershipState" :kind="$membershipKind" :consent="$membershipConsent" :amount="$annualFee" :requires-transfer="$requiresTransfer" :payment-quote="$paymentQuote" :wallet-balance="$walletBalance" />
        <div class="ui-profile-social-actions" role="group" aria-label="دنبال کردن و اشتراک‌گذاری تیم">
            <x-modern.ui.share-control :id="'share-team-'.$team->public_id" :url="route('teams.public.show', $team->public_id)" :share-title="$team->name" size="sm" />
            <x-modern.public.team-follow :team="$team" :state="$followState" :can-follow="$canFollow" :guest="$followGuest" size="sm" idle-variant="quiet" presentation="heart" />
        </div>
    </x-slot:actions>
    <x-slot:summary>
        <x-modern.ui.stat-grid class="ui-profile-scoreboard" label="اطلاعات عمومی تیم" :items="[['label'=>'اعضای قابل نمایش','value'=>$members->total(),'icon'=>'users'],['label'=>'بازی عمومی','value'=>$sporting['played'],'icon'=>'gamepad-2'],['label'=>'برد','value'=>$sporting['wins'],'icon'=>'trophy'],['label'=>'تساوی','value'=>$sporting['draws']],['label'=>'باخت','value'=>$sporting['losses']],['label'=>'امتیاز عمومی','value'=>$sporting['points'],'icon'=>'medal']]" />
    </x-slot:summary>
</x-modern.ui.profile-hero>
<nav class="ui-profile-section-nav ui-profile-section-nav--immersive ui-public-contained" aria-label="بخش‌های پروفایل تیم">
    @foreach (['overview'=>'معرفی','membership-terms'=>'عضویت','members'=>'اعضا','posts'=>'محتوا','honors'=>'افتخارات','history'=>'نتایج'] as $section=>$label)
        <x-modern.ui.button variant="quiet" size="sm" :href="'#'.$section">{{ $label }}</x-modern.ui.button>
    @endforeach
</nav>
<div class="ui-profile-detail-stack ui-public-contained">
    <x-modern.public.card id="overview" class="ui-profile-intro-card">
        <div class="ui-public-profile-overview">
            <section aria-label="معرفی تیم" class="ui-public-profile-about">
                <h2>معرفی تیم</h2>
                @if ($team->tagline)<p dir="auto" class="tw:font-semibold">{{ $team->tagline }}</p>@endif
                @if ($team->description)<p dir="auto" class="tw:whitespace-pre-wrap tw:break-words">{{ $team->description }}</p>@endif
                @if (!$team->tagline && !$team->description)<p class="ui-muted">هنوز معرفی تیم ثبت نشده است.</p>@endif
                <dl class="ui-profile-facts">
                    @if ($team->region)<div><dt>منطقه تیم</dt><dd dir="auto">{{ $team->region }}</dd></div>@endif
                    @if ($owner)<div><dt>مالک</dt><dd><bdi>{{ $owner }}</bdi></dd></div>@endif
                </dl>
            </section>
        </div>
    </x-modern.public.card>
    <div class="ui-profile-performance">
        <x-modern.ui.series-chart title="عملکرد عمومی در ۳۰ بازی اخیر" :points="$publicTrend" type="bar" unit="امتیاز بازی" :table-open="false" />
        <div class="ui-profile-social-actions ui-profile-performance-actions">
            <x-modern.ui.button variant="secondary" size="sm" :href="route('teams.public.rankings',['game'=>$team->game_id])">جدول رتبه‌بندی بازی</x-modern.ui.button>
            <x-modern.ui.button variant="quiet" size="sm" :href="route('teams.public.compare',['first'=>$team->public_id])">مقایسه با تیم دیگر</x-modern.ui.button>
        </div>
    </div>
    <x-modern.public.card class="ui-profile-terms-card">
        <x-modern.public.membership-terms :terms="$publicTerms" :amount="$annualFee" />
    </x-modern.public.card>
</div>
