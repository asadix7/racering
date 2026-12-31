@php($hasFilters = $search !== '' || $game !== '' || collect($filters)->contains(fn ($value) => $value !== '' && $value !== []))
<p class="ui-discovery-result-count">{{ $hasFilters ? 'نتایج جستجو' : 'تیم‌های فعال' }} · نمایش {{ $teams->total() }} تیم</p>
@if ($teams->isEmpty())
    <x-modern.public.card>
        <x-modern.feedback.empty-state :title="$hasFilters ? 'تیمی مطابق جستجوی شما پیدا نشد.' : 'هنوز تیمی برای نمایش وجود ندارد.'" description="نام دیگری جستجو کنید یا فیلترها را تغییر دهید.">
            <x-modern.ui.button variant="secondary" size="sm" :href="route('teams.public.index')">مشاهده همه تیم‌ها</x-modern.ui.button>
        </x-modern.feedback.empty-state>
    </x-modern.public.card>
@else
    <div class="ui-public-team-grid ui-discovery-grid">
        @foreach ($teams as $team)
            <x-modern.public.team-card :team="$team" :annual-fee="$annualFees[$team->id]" :follow-state="$followStates[$team->id]" :can-follow="$canFollow" :follow-guest="$followGuest" :discovery="true" :member-count="(int) ($memberCounts[$team->id] ?? 0)" :public-facts="$publicFacts[$team->id] ?? null" :membership-link="true" :member-limit="$memberLimits[$team->game_id] ?? null" :public-owner="$team->public_owner" :public-captain="$memberFacts->get($team->id)?->captain" />
        @endforeach
    </div>
    <x-modern.navigation.pagination :paginator="$teams" label="صفحه‌بندی نتایج تیم‌ها" />
@endif
