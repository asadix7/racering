@props(['calendar','context'=>[],'status'=>'all'])
@php
    $url = fn ($mode,$date) => route('dashboard.teams.competitions.index', $context+['status'=>$status,'calendar'=>$mode,'date'=>$date]);
@endphp
<x-modern.ui.card data-glass="dense" data-team-calendar class="tw:my-4">
    <x-modern.ui.section-heading title="تقویم مسابقات تیمی" description="زمان شروع مسابقات و بازی‌های زمان‌بندی‌شده تیم‌های شما؛ به وقت تهران." />
    <x-modern.navigation.tabs variant="segmented" label="نمای تقویم" :items="[['label'=>'هفتگی','href'=>$url('week',$calendar['date']),'active'=>$calendar['mode']==='week'],['label'=>'ماهانه','href'=>$url('month',$calendar['date']),'active'=>$calendar['mode']==='month']]" />
    <div class="tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-2 tw:my-3">
        <x-modern.ui.button variant="secondary" size="sm" :href="$url($calendar['mode'],$calendar['previous'])">قبلی</x-modern.ui.button>
        <strong dir="ltr">{{ $calendar['label'] }}</strong>
        <x-modern.ui.button variant="secondary" size="sm" :href="$url($calendar['mode'],$calendar['next'])">بعدی</x-modern.ui.button>
        <x-modern.ui.button variant="quiet" size="sm" :href="$url($calendar['mode'],now()->toDateString())">امروز</x-modern.ui.button>
    </div>
    @if ($calendar['truncated'])
        <x-modern.feedback.notice tone="warning">۲۰۰ رویداد نخست نمایش داده می‌شود. برای جزئیات بیشتر نمای هفتگی یا تیم مشخص را انتخاب کنید.</x-modern.feedback.notice>
    @endif
    <div class="tw:grid tw:grid-cols-1 tw:gap-2 tw:lg:grid-cols-7" dir="rtl">
        @foreach (['شنبه','یکشنبه','دوشنبه','سه‌شنبه','چهارشنبه','پنجشنبه','جمعه'] as $name)
            <div class="tw:hidden tw:lg:block tw:text-center ui-muted">{{ $name }}</div>
        @endforeach
        @for ($i=0;$i<$calendar['offset'];$i++)
            <div class="tw:hidden tw:lg:block" aria-hidden="true"></div>
        @endfor
        @foreach ($calendar['days'] as $day)
            <x-modern.ui.card class="tw:min-w-0" :data-calendar-day="$day['date']">
                <div class="tw:flex tw:items-center tw:justify-between">
                    <strong>{{ $day['label'] }} <span class="tw:lg:hidden">{{ ['یکشنبه','دوشنبه','سه‌شنبه','چهارشنبه','پنجشنبه','جمعه','شنبه'][$day['weekday']] }}</span></strong>
                    @if ($day['today'])<x-modern.ui.badge>امروز</x-modern.ui.badge>@endif
                </div>
                @forelse ($day['events'] as $event)
                    <a class="tw:block tw:break-words tw:my-2 ui-choice-card" href="{{ route('dashboard.teams.competitions.operations',['competitionId'=>$event['competition_id']]+$context) }}">
                        <span class="ui-muted">{{ \Illuminate\Support\Carbon::parse($event['start_at'])->format('H:i') }} · {{ $event['kind']==='competition' ? 'شروع مسابقه' : 'بازی' }}</span>
                        <strong dir="auto" class="tw:block">{{ $event['title'] }}</strong>
                    </a>
                @empty
                    <span class="ui-muted tw:text-xs">بدون رویداد</span>
                @endforelse
            </x-modern.ui.card>
        @endforeach
    </div>
</x-modern.ui.card>
