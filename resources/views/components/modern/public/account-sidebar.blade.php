@props(['dashboardGroups'=>null, 'drawerId'=>'public-account-drawer'])
@auth
    @php($account = app(\App\Services\PublicAccountSummary::class)->forAuthenticatedUser())
    @if($account !== null)
        <aside class="ui-public-sidebar{{ $dashboardGroups !== null ? ' ui-team-global-menu' : '' }}" aria-label="پنل حساب کاربری" data-public-account-sidebar>
            <x-modern.public.account-summary :account="$account" />
            <div class="ui-sidebar-navigation-card">
                @if($dashboardGroups !== null)
                    <x-modern.navigation.grouped-sidebar :groups="$dashboardGroups" account-style data-async-dashboard-nav class="ui-sidebar-nav" />
                @else
                    <x-modern.public.account-navigation :account="$account" />
                @endif
                <x-modern.public.pro-upgrade-card :active="$account['pro']" />
            </div>
        </aside>
        <div class="ui-public-sidebar-mobile{{ $dashboardGroups !== null ? ' ui-team-global-mobile' : '' }}">
            <x-modern.ui.button variant="secondary" size="sm" :data-ui-kit-open="$drawerId" :aria-controls="$drawerId" aria-haspopup="dialog"><x-modern.ui.icon name="menu" /> پنل کاربری</x-modern.ui.button>
            <noscript><a href="{{ route('dashboard') }}">پیشخوان</a></noscript>
            <x-modern.feedback.dialog :id="$drawerId" title="پنل کاربری" presentation="drawer">
                <x-modern.public.account-summary :account="$account" />
                @if($dashboardGroups !== null)
                    <x-modern.navigation.grouped-sidebar :groups="$dashboardGroups" account-style data-async-dashboard-nav class="ui-sidebar-nav" />
                @else
                    <x-modern.public.account-navigation :account="$account" />
                @endif
                <x-modern.public.pro-upgrade-card :active="$account['pro']" />
            </x-modern.feedback.dialog>
        </div>
    @endif
@endauth
