<x-modern.public.layout title="تیم‌های آتوریت">
    <div class="ui-public-team-directory"
        x-data="teamDirectory"
        data-directory-url="{{ route('teams.public.index') }}"
        data-game="{{ $game }}"
        data-page="{{ $teams->currentPage() }}">
        <x-modern.layouts.page-header title="تیم‌های آتوریت" description="تیم‌های فعال بازی مورد علاقه‌تان را پیدا کنید.">
            <x-modern.ui.button variant="secondary" :href="route('teams.public.rankings')">رتبه‌بندی تیم‌ها</x-modern.ui.button>
            @auth
                @if (config('teams.dashboard_enabled'))
                    @can('accessDashboard', \App\Models\Team::class)
                        <x-modern.ui.button :href="route('dashboard.teams.index')">تیم‌های من</x-modern.ui.button>
                    @endcan
                @endif
            @endauth
        </x-modern.layouts.page-header>
        <x-modern.public.card class="ui-public-team-filter" data-glass="dense">
            <x-modern.ui.section-heading title="پیدا کردن تیم" description="جستجو براساس نام، نام کاربری یا بازی" />
            <x-modern.public.filters :action="route('teams.public.index')" label="جستجوی تیم‌ها" role="search" x-on:submit.prevent="applyFilters()">
                <x-modern.forms.input name="q" label="نام یا نام کاربری تیم" :value="$search" maxlength="100" type="search" dir="auto" placeholder="نام یا نام کاربری تیم را وارد کنید" x-model="query" x-on:input="scheduleSearch($event.target.value)" />
                <x-modern.forms.select name="game" label="بازی" x-model="game" x-on:change="game = $event.target.value; applyFilters()">
                    <option value="">همه بازی‌ها</option>
                    @foreach ($games as $item)
                        <option value="{{ $item->id }}" @selected($game === (string) $item->id)>{{ $item->faName ?: $item->name }}</option>
                    @endforeach
                </x-modern.forms.select>
                <div class="ui-public-filter-actions">
                    <x-modern.ui.button type="submit" x-bind:disabled="loading">جستجو</x-modern.ui.button>
                    @if ($search === '' && $game === '')
                        <x-modern.ui.button variant="secondary" :href="route('teams.public.index')" x-show="query.trim() !== '' || game !== ''" x-cloak x-on:click.prevent="clearFilters()">پاک‌کردن فیلترها</x-modern.ui.button>
                    @else
                        <x-modern.ui.button variant="secondary" :href="route('teams.public.index')" x-show="query.trim() !== '' || game !== ''" x-on:click.prevent="clearFilters()">پاک‌کردن فیلترها</x-modern.ui.button>
                    @endif
                </div>
            </x-modern.public.filters>
        </x-modern.public.card>
        <div class="ui-public-directory-feedback" aria-live="polite">
            <span class="ui-sr-only" x-text="announcement"></span>
            <x-modern.feedback.alert tone="info" x-show="loading" x-cloak>در حال به‌روزرسانی نتایج…</x-modern.feedback.alert>
            <x-modern.feedback.alert tone="error" x-show="error" x-cloak>
                <div class="tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-2">
                    <span x-text="error"></span>
                    <x-modern.ui.button variant="secondary" type="button" x-on:click="retry()">تلاش دوباره</x-modern.ui.button>
                </div>
            </x-modern.feedback.alert>
        </div>
        <div data-directory-results x-ref="results" x-on:click="handleResultsClick($event)" x-bind:aria-busy="loading ? 'true' : 'false'" tabindex="-1">
            @include('modern.teams.public.partials.results')
        </div>
    </div>
</x-modern.public.layout>
