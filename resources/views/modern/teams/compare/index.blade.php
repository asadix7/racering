<x-modern.public.layout title="مقایسه تیم‌ها">
    <x-modern.layouts.page size="wide" x-data="teamComparison" data-comparison-url="{{ route('teams.public.compare') }}">
        <x-modern.layouts.page-header title="مقایسه رودررو" description="مقایسه آمار عمومی و نتایج مستقیم دو تیم از یک بازی">
            <x-modern.ui.button variant="secondary" :href="route('teams.public.index')">یافتن نام کاربری تیم</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <x-modern.public.card>
            <form method="get" action="{{ route('teams.public.compare') }}" x-ref="form" x-on:submit.prevent="compare()" class="ui-sporting-grid">
                <x-modern.forms.input name="first" label="نام کاربری تیم اول" :value="$first?->username ?? $first?->public_id" maxlength="30" required dir="ltr" />
                <x-modern.forms.input name="second" label="نام کاربری تیم دوم" :value="$second?->username ?? $second?->public_id" maxlength="30" required dir="ltr" />
                <x-modern.ui.button type="submit" x-bind:disabled="loading">مقایسه</x-modern.ui.button>
            </form>
        </x-modern.public.card>
        <div aria-live="polite">
            <x-modern.feedback.alert tone="info" x-cloak x-show="loading">در حال دریافت مقایسه…</x-modern.feedback.alert>
            <x-modern.feedback.alert tone="error" x-cloak x-show="error"><span x-text="error"></span><x-modern.ui.button variant="secondary" x-on:click="retry()">تلاش دوباره</x-modern.ui.button></x-modern.feedback.alert>
        </div>
        <div x-ref="results" x-on:click="paginate($event)" x-bind:aria-busy="loading ? 'true' : 'false'" tabindex="-1">
            @include('modern.teams.compare.results')
        </div>
    </x-modern.layouts.page>
</x-modern.public.layout>
