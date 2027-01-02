@auth
    @if (config('teams.dashboard_enabled') && \Illuminate\Support\Facades\Gate::allows('accessDashboard', \App\Models\Team::class))
        <x-modern.navigation.tabs :items="\App\Support\TeamNavigation::primary(request()->query('theme') === 'light' ? 'light' : 'dark')" variant="segmented" label="ناوبری پنل تیم‌ها" class="ui-team-primary-nav ui-team-public-nav" />
    @endif
@endauth
