<x-modern.public.layout title="مقایسه تیم‌ها" :glass="true">
    <section class="ui-page ui-public-sporting" data-size="wide" x-data="teamComparison" data-comparison-url="{{ route('teams.public.compare') }}">
        <x-modern.team-panel.public-navigation />
        <x-modern.layouts.page-header title="مقایسه رودررو" description="مقایسه آمار عمومی و نتایج مستقیم دو تیم از یک بازی">
            <x-modern.ui.button variant="secondary" size="sm" :href="route('teams.public.index')">همه تیم‌ها</x-modern.ui.button>
            <x-modern.ui.button variant="secondary" size="sm" :href="route('teams.public.rankings')">رتبه‌بندی</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <x-modern.public.card>
            <form method="get" action="{{ route('teams.public.compare') }}" x-ref="form" x-on:submit.prevent="compare()" class="ui-compare-controls" x-on:atorit:team-selected="selectionChanged($event)">
                <x-modern.forms.team-picker id="compare-first" name="first" label="تیم اول" :endpoint="route('teams.public.search')" :value="$first?->public_id ?? ''" :selected-label="$first?->name ?? ''" :game="$second?->game_id ?? ''" required />
                <x-modern.forms.team-picker id="compare-second" name="second" label="تیم دوم" :endpoint="route('teams.public.search')" :value="$second?->public_id ?? ''" :selected-label="$second?->name ?? ''" :game="$first?->game_id ?? ''" required />
                <x-modern.ui.button variant="secondary" size="md" type="submit" x-bind:disabled="loading">مقایسه</x-modern.ui.button>
            </form>
            <p class="ui-muted tw:text-sm">نام تیم را جستجو و از نتایج انتخاب کنید. هر دو تیم باید از یک بازی باشند.</p>
            <noscript><p class="ui-muted">بدون جاوااسکریپت، نام کاربری یا شناسه عمومی تیم را وارد کنید.</p></noscript>
        </x-modern.public.card>
        <div aria-live="polite">
            <x-modern.ui.loading-indicator x-show="loading" x-cloak label="در حال دریافت مقایسه…" />
            <x-modern.feedback.alert tone="error" x-cloak x-show="error"><span x-text="error"></span><x-modern.ui.button variant="secondary" size="sm" x-on:click="retry()">تلاش دوباره</x-modern.ui.button></x-modern.feedback.alert>
        </div>
        <div data-public-async-region x-ref="results" x-on:click="paginate($event)" x-bind:aria-busy="loading ? 'true' : 'false'" tabindex="-1">
            @include('modern.teams.compare.results')
        </div>
    </section>
</x-modern.public.layout>
