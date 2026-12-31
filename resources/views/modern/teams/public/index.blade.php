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
            @php
                $selectedGames = $filters['games'] !== [] ? $filters['games'] : ($game !== '' ? [$game] : []);
                $filterOptions = [
                    'fee' => ['حق عضویت', ['free'=>'رایگان','paid'=>'پولی']],
                    'admission' => ['نوع پذیرش', ['open'=>'آزاد','approval'=>'نیازمند تأیید','invite'=>'فقط دعوت']],
                    'capacity' => ['ظرفیت', ['available'=>'دارای ظرفیت','full'=>'تکمیل ظرفیت']],
                    'competition' => ['مسابقات', ['active'=>'مسابقه فعال','none'=>'بدون مسابقه فعال']],
                    'sort' => ['مرتب‌سازی', ['name'=>'نام تیم','popularity'=>'محبوبیت','members'=>'تعداد اعضا','honors'=>'افتخارات']],
                ];
            @endphp
            <form method="GET" action="{{ route('teams.public.index') }}" class="ui-directory-glass-form" x-ref="filters" x-on:submit.prevent="applyFilters()" x-on:change="if ($event.target.matches('select')) applyFilters()" role="search" aria-label="جستجوی تیم‌ها">
                <x-modern.ui.glass-filter-bar>
                    <x-slot:search>
                        <x-modern.ui.glass-filter-search name="q" :value="$search" label="نام، نام کاربری یا شناسه عمومی تیم" placeholder="جستجوی تیم..." maxlength="100" x-on:input="readFilters(); scheduleSearch($event.target.value, { push: true })" />
                    </x-slot:search>
                    <x-modern.ui.glass-filter-select name="games[]" label="بازی‌ها" :enhanced="true" multiple data-max-items="30" placeholder="همه بازی‌ها">
                        @foreach ($games as $item)
                            <option value="{{ $item->id }}" @selected(in_array((string) $item->id, $selectedGames, true))>{{ $item->faName ?: $item->name }}</option>
                        @endforeach
                    </x-modern.ui.glass-filter-select>
                    @foreach ($filterOptions as $key => [$label, $options])
                        <x-modern.ui.glass-filter-select :name="$key" :label="$label" :enhanced="true" :searchable="false">
                            <option value="">{{ $label }}</option>
                            @foreach ($options as $value => $title)
                                <option value="{{ $value }}" @selected($filters[$key] === $value)>{{ $title }}</option>
                            @endforeach
                        </x-modern.ui.glass-filter-select>
                    @endforeach
                </x-modern.ui.glass-filter-bar>
                <div class="ui-directory-glass-actions">
                    <x-modern.ui.button variant="secondary" size="sm" type="submit" x-show="false">اعمال فیلترها</x-modern.ui.button>
                </div>
            </form>
        </x-modern.public.discovery-header>
        <div x-show="!loading && !$refs.filters.querySelector('input[name=q]').value.trim() && !Array.from($refs.filters.querySelectorAll('select')).some(el => Array.from(el.selectedOptions).some(option => option.value !== ''))">
            <x-modern.ui.team-recommendations :items="$recommendations" :theme="request()->query('theme') === 'dark' ? 'dark' : 'light'" />
        </div>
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
