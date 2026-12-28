<x-modern.public.layout title="رتبه‌بندی تیم‌ها">
    <x-modern.layouts.page size="wide">
        <x-modern.layouts.page-header title="رتبه‌بندی تیم‌ها" description="جدول امتیاز مسابقات عمومی، به تفکیک بازی">
            <x-modern.ui.button variant="secondary" :href="route('teams.public.index')">همه تیم‌ها</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <x-modern.public.card>
            <form method="get" action="{{ route('teams.public.rankings') }}" class="tw:flex tw:flex-wrap tw:gap-3">
                <x-modern.forms.select name="game" label="بازی">
                    @foreach($games as $item)<option value="{{ $item->id }}" @selected($game === (string) $item->id)>{{ $item->faName ?: $item->name }}</option>@endforeach
                </x-modern.forms.select>
                <x-modern.ui.button type="submit">نمایش رتبه‌بندی</x-modern.ui.button>
            </form>
        </x-modern.public.card>
        @include('modern.teams.rankings.results')
    </x-modern.layouts.page>
</x-modern.public.layout>
