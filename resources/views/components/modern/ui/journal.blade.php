@props(['title'=>'ژورنال','paginator'=>null,'emptyTitle'=>'هنوز محتوایی منتشر نشده است.'])
<section {{ $attributes->class('ui-card ui-journal') }}>
    <x-modern.ui.section-heading :title="$title" />
    @isset($actions)<div class="ui-journal-actions">{{ $actions }}</div>@endisset
    @if (trim((string) $slot) === '')
        <x-modern.feedback.empty-state :title="$emptyTitle" />
    @else
        <div class="ui-journal-entries">{{ $slot }}</div>
    @endif
    @if ($paginator)<x-modern.navigation.pagination :paginator="$paginator" label="صفحه‌بندی محتوا" />@endif
</section>
