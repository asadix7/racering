<x-modern.public.layout title="رتبه‌بندی تیم‌ها">
    <x-modern.layouts.page size="wide" x-data="teamDirectory" data-directory-url="{{ route('teams.public.rankings') }}" data-game="{{ $game }}" data-page="{{ $rows?->currentPage() ?? 1 }}">
        <x-modern.layouts.page-header title="رتبه‌بندی تیم‌ها" description="جدول امتیاز مسابقات عمومی، به تفکیک بازی">
            <x-modern.ui.button variant="secondary" :href="route('teams.public.index')">همه تیم‌ها</x-modern.ui.button>
            <x-modern.ui.button variant="secondary" :href="route('teams.public.compare')">مقایسه تیم‌ها</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <x-modern.public.card>
            <form method="get" action="{{ route('teams.public.rankings') }}" class="tw:flex tw:flex-wrap tw:gap-3" x-on:submit.prevent="applyFilters()">
                <x-modern.forms.select name="game" label="بازی" x-model="game" x-on:change="applyFilters()">
                    @foreach($games as $item)<option value="{{ $item->id }}" @selected($game === (string) $item->id)>{{ $item->faName ?: $item->name }}</option>@endforeach
                </x-modern.forms.select>
                <x-modern.ui.button type="submit" x-bind:disabled="loading">نمایش رتبه‌بندی</x-modern.ui.button>
            </form>
        </x-modern.public.card>
        <div aria-live="polite">
            <x-modern.feedback.alert tone="info" x-cloak x-show="loading">در حال دریافت رتبه‌بندی…</x-modern.feedback.alert>
            <x-modern.feedback.alert tone="error" x-cloak x-show="error">
                <span x-text="error"></span>
                <x-modern.ui.button variant="secondary" x-on:click="retry()">تلاش دوباره</x-modern.ui.button>
            </x-modern.feedback.alert>
        </div>
        <div x-ref="results" x-on:click="handleResultsClick($event)" x-bind:aria-busy="loading ? 'true' : 'false'" tabindex="-1">
            @include('modern.teams.rankings.results')
        </div>
    </x-modern.layouts.page>
</x-modern.public.layout>
