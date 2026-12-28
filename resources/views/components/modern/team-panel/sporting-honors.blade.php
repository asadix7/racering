@props(['title','counts','history'])
<x-modern.ui.card data-glass="dense">
    <x-modern.ui.section-heading :title="$title" />
    <x-modern.ui.sporting-medals :counts="$counts" />
    @forelse($history as $honor)
        <div class="ui-sporting-honor-row">
            <span>رتبه {{ $honor->placement }}</span>
            <x-modern.ui.badge>{{ ['gold'=>'طلا','silver'=>'نقره','bronze'=>'برنز'][$honor->medal] ?? 'رتبه رسمی' }}</x-modern.ui.badge>
            <span class="ui-muted">{{ $honor->created_at ? verta($honor->created_at)->format('Y/n/j') : '—' }}</span>
        </div>
    @empty
        <x-modern.feedback.empty-state title="هنوز افتخاری ثبت نشده است." />
    @endforelse
    <x-modern.navigation.pagination :paginator="$history->appends(request()->query())" />
</x-modern.ui.card>
