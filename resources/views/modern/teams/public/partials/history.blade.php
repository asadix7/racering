<div class="ui-profile-detail-stack">
    <x-modern.public.card>
        <x-modern.ui.section-heading title="مسابقات عمومی تیم" description="مسابقاتی که تیم در آن ثبت‌نام معتبر دارد؛ موارد خصوصی نمایش داده نمی‌شوند." />
        @forelse($publicCompetitions as $competition)
            <x-modern.ui.card class="ui-team-result-row" data-public-competition>
                <x-modern.ui.section-heading :title="$competition->title">
                    <x-modern.ui.badge>{{ \App\Enums\CompetitionStatus::getStatusName((int) $competition->status) }}</x-modern.ui.badge>
                </x-modern.ui.section-heading>
                <p class="ui-muted">{{ $competition->start_at ? verta($competition->start_at)->format('Y/n/j H:i') : 'زمان شروع مشخص نشده' }}</p>
                <x-modern.ui.button variant="secondary" size="sm" :href="route('competitions.single',$competition->slug)">جزئیات مسابقه</x-modern.ui.button>
            </x-modern.ui.card>
        @empty
            <x-modern.feedback.empty-state title="مسابقه عمومی ثبت نشده است." />
        @endforelse
        <x-modern.navigation.pagination :paginator="$publicCompetitions" label="صفحه‌بندی مسابقات" />
    </x-modern.public.card>
<x-modern.public.card>
    <x-modern.ui.section-heading title="نتایج رسمی عمومی" />
    @forelse($publicHistory as $match)
        <x-modern.ui.match-card :host="$match->host_name ?? 'تیم غیرقابل نمایش'" :guest="$match->guest_name ?? 'تیم غیرقابل نمایش'" :host-score="$match->host_score" :guest-score="$match->guest_score" :label="$match->title">
            <span class="ui-muted">{{ $match->created_at ? verta($match->created_at)->format('Y/n/j') : '—' }}</span>
            <x-modern.ui.button variant="secondary" size="sm" :href="route('competitions.single',$match->slug)">جزئیات مسابقه</x-modern.ui.button>
        </x-modern.ui.match-card>
    @empty
        <x-modern.feedback.empty-state title="هنوز نتیجه عمومی ثبت نشده است." />
    @endforelse
    <x-modern.navigation.pagination :paginator="$publicHistory" label="صفحه‌بندی نتایج" />
</x-modern.public.card>
</div>
