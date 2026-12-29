@auth
    @php($account = app(\App\Services\PublicAccountSummary::class)->forAuthenticatedUser())
    @if($account !== null)
        <aside class="ui-public-sidebar" aria-label="پنل حساب کاربری" data-public-account-sidebar>
            <x-modern.public.account-summary :account="$account" />
            <div class="ui-sidebar-navigation-card">
                <x-modern.public.account-navigation :account="$account" />
                <x-modern.public.pro-upgrade-card :active="$account['pro']" />
            </div>
        </aside>
        <div class="ui-public-sidebar-mobile">
            <x-modern.ui.button variant="secondary" size="sm" data-ui-kit-open="public-account-drawer" aria-controls="public-account-drawer" aria-haspopup="dialog"><x-modern.ui.icon name="menu" /> پنل کاربری</x-modern.ui.button>
            <noscript><a href="{{ route('dashboard') }}">پیشخوان</a></noscript>
            <x-modern.feedback.dialog id="public-account-drawer" title="پنل کاربری" presentation="drawer">
                <x-modern.public.account-summary :account="$account" />
                <x-modern.public.account-navigation :account="$account" />
                <x-modern.public.pro-upgrade-card :active="$account['pro']" />
            </x-modern.feedback.dialog>
        </div>
    @endif
@endauth
