<x-modern.team-panel.layout title="مسابقات تیمی">
    <x-modern.layouts.page size="wide" class="ui-team-polish-page ui-team-operations" data-team-competition-list>
        <x-modern.layouts.page-header title="مسابقات تیمی" description="مسابقات تیم‌های شما و مسابقاتی که مدیریت می‌کنید.">
            <x-modern.ui.button data-async-native :href="route('competitions',['is_team'=>1])">یافتن مسابقه</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <div class="ui-team-operational-grid">
        @forelse($competitions as $competition)
            <x-modern.ui.card class="ui-team-operation-card">
                <x-modern.ui.section-heading :title="$competition->title">
                    <x-modern.ui.badge>{{ $competition->status()['name'] ?? 'نامشخص' }}</x-modern.ui.badge>
                </x-modern.ui.section-heading>
                <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.competitions.operations',['competitionId'=>$competition->id,'theme'=>request()->query('theme')])">مشاهده بازی‌ها و وضعیت</x-modern.ui.button>
            </x-modern.ui.card>
        @empty
            <x-modern.feedback.empty-state title="هنوز مسابقه‌ای برای نمایش وجود ندارد." />
        @endforelse
        </div>
        <x-modern.navigation.pagination :paginator="$competitions" />
    </x-modern.layouts.page>
</x-modern.team-panel.layout>
