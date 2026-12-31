<x-modern.public.layout title="تیم‌های آتوریت" :glass="true" backdrop="arena">
    <div class="ui-public-team-directory"
        x-data="teamDirectory"
        data-directory-url="{{ route('teams.public.index') }}"
        data-game="{{ $game }}"
        data-page="{{ $teams->currentPage() }}">
        <x-modern.public.discovery-header title="تیم‌های آتوریت" description="تیم‌های بازی مورد علاقه‌تان را پیدا کنید، شرایط عضویت را ببینید و وارد جامعه رقابتی آتوریت شوید.">
            <x-slot:actions>
                <span class="ui-discovery-current" aria-current="page">همه تیم‌ها</span>
                <x-modern.ui.button variant="quiet" size="sm" :href="route('teams.public.rankings')">رتبه‌بندی</x-modern.ui.button>
                <x-modern.ui.button variant="quiet" size="sm" :href="route('teams.public.compare')">مقایسه</x-modern.ui.button>
                @auth
                    @if (config('teams.dashboard_enabled'))
                        @can('accessDashboard', \App\Models\Team::class)
                            <x-modern.ui.button variant="quiet" size="sm" :href="route('dashboard.teams.index')">تیم‌های من</x-modern.ui.button>
                            @can('create', \App\Models\Team::class)
                                <x-modern.ui.button size="sm" :href="route('dashboard.teams.create')">ایجاد تیم</x-modern.ui.button>
                            @endcan
                        @endcan
                    @endif
                @endauth
            </x-slot:actions>
            <x-modern.public.discovery-filters :action="route('teams.public.index')" label="جستجوی تیم‌ها" role="search" x-on:submit.prevent="applyFilters()">
                <div class="ui-discovery-search">
                    <x-modern.forms.input name="q" label="نام، نام کاربری یا شناسه عمومی تیم" :value="$search" maxlength="100" type="search" dir="auto" placeholder="نام یا شناسه تیم…" x-model="query" x-on:input="scheduleSearch($event.target.value)" />
                    <x-modern.ui.icon name="search" />
                </div>
                <x-modern.forms.select name="game" label="بازی" x-model="game" x-on:change="game = $event.target.value; applyFilters()">
                    <option value="">همه بازی‌ها</option>
                    @foreach ($games as $item)
                        <option value="{{ $item->id }}" @selected($game === (string) $item->id)>{{ $item->faName ?: $item->name }}</option>
                    @endforeach
                </x-modern.forms.select>
                <div class="ui-discovery-filter-actions">
                    <x-modern.ui.button variant="secondary" size="md" type="submit" x-bind:disabled="loading">جستجو</x-modern.ui.button>
                    @if ($search === '' && $game === '')
                        <x-modern.ui.button variant="quiet" size="sm" :href="route('teams.public.index')" x-show="query.trim() !== '' || game !== ''" x-cloak x-on:click.prevent="clearFilters()">پاک‌کردن</x-modern.ui.button>
                    @else
                        <x-modern.ui.button variant="quiet" size="sm" :href="route('teams.public.index')" x-show="query.trim() !== '' || game !== ''" x-on:click.prevent="clearFilters()">پاک‌کردن</x-modern.ui.button>
                    @endif
                </div>
            </x-modern.public.discovery-filters>
        </x-modern.public.discovery-header>
        <div class="ui-public-directory-feedback" aria-live="polite">
            <span class="ui-sr-only" x-text="announcement"></span>
            <x-modern.ui.loading-indicator x-show="loading" x-cloak label="در حال به‌روزرسانی نتایج…" />
            <x-modern.feedback.alert tone="error" x-show="error" x-cloak>
                <div class="tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-2">
                    <span x-text="error"></span>
                    <x-modern.ui.button variant="secondary" size="sm" type="button" x-on:click="retry()">تلاش دوباره</x-modern.ui.button>
                </div>
            </x-modern.feedback.alert>
        </div>
        <div data-public-async-region data-directory-results class="ui-public-directory-results" x-ref="results" x-on:click="handleResultsClick($event)" x-bind:aria-busy="loading ? 'true' : 'false'" tabindex="-1">
            @include('modern.teams.public.partials.results')
        </div>
    </div>
</x-modern.public.layout>
