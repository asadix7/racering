<x-modern.team-panel.layout title="تیم‌های دنبال‌شده">
    <x-modern.layouts.page size="wide" data-followed-teams class="ui-team-polish-page">
        @php($theme = request()->query('theme') === 'dark' ? 'dark' : 'light')
        <x-modern.navigation.breadcrumb :items="[['label'=>'تیم‌های من','href'=>route('dashboard.teams.index',['theme'=>$theme])],['label'=>'تیم‌های دنبال‌شده']]" />
        <x-modern.layouts.page-header title="تیم‌های دنبال‌شده" description="تیم‌هایی که دنبال می‌کنید، مستقل از عضویت شما در آن‌ها.">
            <x-modern.ui.button :href="route('teams.public.index')">یافتن تیم</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <x-modern.forms.filter-bar class="ui-team-filter" :action="route('dashboard.teams.followed')" :query="$search" label="نام یا نام کاربری تیم" :reset-href="route('dashboard.teams.followed',['theme'=>$theme])" id="followed-search">
            <input type="hidden" name="theme" value="{{ $theme }}">
            <x-modern.forms.select name="game" label="بازی">
                <option value="">همه بازی‌ها</option>
                @foreach ($games as $item)
                    <option value="{{ $item->id }}" @selected($game === (string) $item->id)>{{ $item->faName ?: $item->name }}</option>
                @endforeach
            </x-modern.forms.select>
        </x-modern.forms.filter-bar>
        <div class="ui-team-results"><span>{{ number_format($teams->total()) }} تیم</span></div>
        @if ($teams->isEmpty())
            <x-modern.ui.card>
                <x-modern.feedback.empty-state :title="$search !== '' || $game !== '' ? 'تیمی مطابق فیلترها یافت نشد.' : 'هنوز تیمی را دنبال نکرده‌اید.'" description="از فهرست عمومی تیم‌ها، تیم مورد علاقه خود را پیدا کنید.">
                    @if ($search !== '' || $game !== '')<x-modern.ui.button variant="secondary" :href="route('dashboard.teams.followed', ['theme'=>$theme])">پاک کردن فیلترها</x-modern.ui.button>@else<x-modern.ui.button :href="route('teams.public.index')">مشاهده تیم‌ها</x-modern.ui.button>@endif
                </x-modern.feedback.empty-state>
            </x-modern.ui.card>
        @else
            <div class="ui-followed-team-grid">
                @foreach ($teams as $team)
                    <x-modern.public.team-card :team="$team" :annual-fee="$annualFees[$team->id]" :follow-state="$followStates[$team->id]" :can-follow="true" :discovery="true" />
                @endforeach
            </div>
            <x-modern.navigation.pagination :paginator="$teams" label="صفحه‌بندی تیم‌های دنبال‌شده" />
        @endif
    </x-modern.layouts.page>
</x-modern.team-panel.layout>
