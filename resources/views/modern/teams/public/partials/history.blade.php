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
