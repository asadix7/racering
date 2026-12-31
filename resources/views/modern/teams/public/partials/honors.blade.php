<x-modern.public.card>
    <x-modern.ui.section-heading title="مدال‌ها و افتخارات عمومی" description="فقط رتبه‌های رسمی مسابقات عمومی پایان‌یافته" />
    <x-modern.ui.sporting-medals :counts="$publicHonors['counts']" />
    @forelse($publicHonors['history'] as $honor)
        <div class="ui-sporting-honor-row">
            <strong><a href="{{ route('competitions.single',$honor->slug) }}"><bdi>{{ $honor->title }}</bdi></a></strong>
            <x-modern.ui.badge>رتبه {{ $honor->placement }}</x-modern.ui.badge>
            <span class="ui-muted">{{ $honor->created_at ? verta($honor->created_at)->format('Y/n/j') : '—' }}</span>
        </div>
    @empty
        <x-modern.feedback.empty-state title="هنوز افتخار عمومی ثبت نشده است." />
    @endforelse
    <x-modern.navigation.pagination :paginator="$publicHonors['history']" label="صفحه‌بندی افتخارات" />
</x-modern.public.card>
