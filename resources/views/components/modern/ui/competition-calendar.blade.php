@props(['calendar','context'=>[],'status'=>'all','preview'=>false])
@php
    $url = fn ($mode,$date) => $preview ? '#competition-calendar' : route('dashboard.teams.competitions.index', $context+['status'=>$status,'calendar'=>$mode,'date'=>$date]);
    $selected = collect($calendar['days'])->firstWhere('today',true)['date'] ?? $calendar['days'][0]['date'];
    $period = $calendar['mode']==='month'
        ? \Morilog\Jalali\Jalalian::fromCarbon(\Illuminate\Support\Carbon::parse($calendar['days'][0]['date']))->format('F Y')
        : $calendar['label'];
    $weekdays = ['یکشنبه','دوشنبه','سه‌شنبه','چهارشنبه','پنجشنبه','جمعه','شنبه'];
@endphp
<x-modern.ui.card data-glass="dense" data-team-calendar class="ui-calendar" x-data="{ selected: {{ \Illuminate\Support\Js::from($selected) }} }" x-init="$nextTick(() => { const day = $el.querySelector('[data-today]'); if (day && $el.querySelector('.ui-calendar-grid').scrollWidth > $el.querySelector('.ui-calendar-grid').clientWidth) day.scrollIntoView({block: 'nearest', inline: 'center'}); })">
    <div class="ui-calendar-header">
        <x-modern.ui.section-heading title="تقویم مسابقات" description="برنامه تیم‌های شما · به وقت تهران" />
        <x-modern.navigation.tabs class="ui-calendar-switch" label="نمای تقویم" :items="[['label'=>'هفتگی','href'=>$url('week',$calendar['date']),'active'=>$calendar['mode']==='week'],['label'=>'ماهانه','href'=>$url('month',$calendar['date']),'active'=>$calendar['mode']==='month']]" />
    </div>
    <div class="ui-calendar-toolbar">
        <div class="ui-calendar-navigation">
        <a class="ui-calendar-arrow" aria-label="بازه قبلی" href="{{ $url($calendar['mode'],$calendar['previous']) }}"><x-modern.ui.icon name="chevron-right" /></a>
        <strong class="ui-calendar-period" dir="{{ $calendar['mode']==='month' ? 'rtl' : 'ltr' }}">{{ $period }}</strong>
        <a class="ui-calendar-arrow" aria-label="بازه بعدی" href="{{ $url($calendar['mode'],$calendar['next']) }}"><x-modern.ui.icon name="chevron-left" /></a>
        </div>
        <x-modern.ui.button class="ui-calendar-today-link" variant="quiet" size="sm" :href="$url($calendar['mode'],now()->toDateString())">امروز</x-modern.ui.button>
    </div>
    <div class="ui-calendar-legend"><span data-kind="competition">شروع مسابقه</span><span data-kind="match">بازی تیمی</span></div>
    @if ($calendar['truncated'])
        <x-modern.feedback.notice tone="warning">۲۰۰ رویداد نخست نمایش داده می‌شود. برای جزئیات بیشتر نمای هفتگی یا تیم مشخص را انتخاب کنید.</x-modern.feedback.notice>
    @endif
    <div class="ui-calendar-grid" dir="rtl">
        @foreach (['شنبه','یکشنبه','دوشنبه','سه‌شنبه','چهارشنبه','پنجشنبه','جمعه'] as $name)
            <div class="ui-calendar-weekday">{{ $name }}</div>
        @endforeach
        @for ($i=0;$i<$calendar['offset'];$i++)
            <div class="ui-calendar-offset" aria-hidden="true"></div>
        @endfor
        @foreach ($calendar['days'] as $day)
            <div class="ui-calendar-day" data-calendar-day="{{ $day['date'] }}" @if($day['today']) data-today @endif>
                <button type="button" class="ui-calendar-day-button" @click="selected = {{ \Illuminate\Support\Js::from($day['date']) }}" aria-pressed="{{ $day['date']===$selected ? 'true' : 'false' }}" ::aria-pressed="selected === {{ \Illuminate\Support\Js::from($day['date']) }}" aria-label="{{ $weekdays[$day['weekday']] }} {{ $day['label'] }}، {{ count($day['events']) }} رویداد">
                    <span class="ui-calendar-mobile-weekday">{{ $weekdays[$day['weekday']] }}</span>
                    <span class="ui-calendar-number" @if($day['today']) aria-current="date" @endif>{{ $day['label'] }}</span>
                    @if (count($day['events']))<span class="ui-calendar-count">{{ count($day['events']) }}</span>@endif
                </button>
                <div class="ui-calendar-chips">
                    @foreach (collect($day['events'])->take(3) as $event)
                        <a class="ui-calendar-chip" data-kind="{{ $event['kind']==='competition'?'competition':'match' }}" title="{{ $event['title'] }}" href="{{ $preview ? '#competition-calendar' : route('dashboard.teams.competitions.operations',['competitionId'=>$event['competition_id']]+$context) }}">
                            <bdi>{{ \Illuminate\Support\Carbon::parse($event['start_at'])->format('H:i') }}</bdi><span dir="auto">{{ $event['title'] }}</span>
                        </a>
                    @endforeach
                    @if (count($day['events'])>3)
                        <button class="ui-calendar-more" type="button" @click="selected = {{ \Illuminate\Support\Js::from($day['date']) }}; $nextTick(() => $refs.agenda.focus())">+{{ count($day['events'])-3 }} رویداد</button>
                    @endif
                </div>
            </div>
        @endforeach
        @for ($i=0;$i<(7-($calendar['offset']+count($calendar['days']))%7)%7;$i++)
            <div class="ui-calendar-offset" aria-hidden="true"></div>
        @endfor
    </div>
    <div class="ui-calendar-agenda" x-ref="agenda" tabindex="-1">
        @foreach ($calendar['days'] as $day)
            <section x-show="selected === {{ \Illuminate\Support\Js::from($day['date']) }}" @if($day['date']!==$selected) x-cloak @endif>
                <h3>{{ $weekdays[$day['weekday']] }} {{ \Morilog\Jalali\Jalalian::fromCarbon(\Illuminate\Support\Carbon::parse($day['date']))->format('j F') }}</h3>
                @forelse ($day['events'] as $event)
                    <details class="ui-calendar-event">
                        <summary><bdi>{{ \Illuminate\Support\Carbon::parse($event['start_at'])->format('H:i') }}</bdi><strong dir="auto">{{ $event['title'] }}</strong><span>{{ $event['kind']==='competition'?'شروع مسابقه':'بازی تیمی' }}</span></summary>
                        <x-modern.ui.button size="sm" variant="secondary" :href="$preview ? '#competition-calendar' : route('dashboard.teams.competitions.operations',['competitionId'=>$event['competition_id']]+$context)">مشاهده جزئیات مسابقه</x-modern.ui.button>
                    </details>
                @empty
                    <div class="ui-calendar-empty"><x-modern.ui.icon name="calendar" /><span>برای این روز رویدادی ثبت نشده است.</span></div>
                @endforelse
            </section>
        @endforeach
    </div>
    <noscript><style>.ui-calendar-agenda [x-cloak]{display:block!important}.ui-calendar-grid{display:none!important}</style></noscript>
</x-modern.ui.card>
