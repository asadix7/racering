<x-modern.ui.profile-hero variant="immersive" summary-placement="overlay" :title="$team->name" :subtitle="$team->game?->faName ?: $team->game?->name" :image="$team->coverUrl() ?: (filled(data_get($team->game?->gamePictures, '0.original')) ? getImage($team->game->gamePictures, 0) : null)" :avatar="$team->avatar_path ? $team->avatar() : null" cover-ratio="profile" :heading-level="1" data-profile-name="{{ $team->name }}" data-profile-membership-mode="{{ $team->membership_mode }}" class="ui-public-profile-hero ui-team-cinematic-hero">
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
        <x-modern.ui.stat-grid class="ui-profile-scoreboard" label="اطلاعات عمومی تیم" :items="[['label'=>'اعضای قابل نمایش','value'=>$memberCount,'icon'=>'users'],['label'=>'بازی عمومی','value'=>$sporting['played'],'icon'=>'gamepad-2'],['label'=>'برد','value'=>$sporting['wins'],'icon'=>'trophy'],['label'=>'تساوی','value'=>$sporting['draws']],['label'=>'باخت','value'=>$sporting['losses']],['label'=>'امتیاز عمومی','value'=>$sporting['points'],'icon'=>'medal']]" />
    </x-slot:summary>
</x-modern.ui.profile-hero>
