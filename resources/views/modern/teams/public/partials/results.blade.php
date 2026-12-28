<x-modern.ui.section-heading :title="$search !== '' || $game !== '' ? 'نتایج جستجو' : 'تیم‌های فعال'">
    <x-modern.ui.badge>{{ $teams->total() }} تیم</x-modern.ui.badge>
</x-modern.ui.section-heading>
@if ($teams->isEmpty())
    <x-modern.public.card>
        <x-modern.feedback.empty-state title="تیمی یافت نشد." description="نام دیگری جستجو کنید یا فیلتر بازی را تغییر دهید.">
            <x-modern.ui.button variant="secondary" :href="route('teams.public.index')">مشاهده همه تیم‌ها</x-modern.ui.button>
        </x-modern.feedback.empty-state>
    </x-modern.public.card>
@else
    <div class="ui-public-team-grid">
        @foreach ($teams as $team)
            <x-modern.public.team-card :team="$team" :annual-fee="$annualFees[$team->id]" :follow-state="$followStates[$team->id]" :can-follow="$canFollow" :follow-guest="$followGuest" />
        @endforeach
    </div>
    <x-modern.navigation.pagination :paginator="$teams" label="صفحه‌بندی نتایج تیم‌ها" />
@endif
