@props(['title' => 'پنل تیم‌ها', 'realtime' => false])
<x-modern.layout :title="$title" :realtime="$realtime">
    <div class="ui-team-panel">
        <a class="ui-team-panel-skip" href="#team-panel-content">رفتن به محتوای پنل</a>
        <nav class="ui-team-panel-nav" aria-label="ناوبری پنل تیم‌ها">
            <span class="ui-team-panel-label">پنل تیم‌ها</span>
            @foreach ([
                ['route' => 'dashboard.teams.index', 'label' => 'تیم‌های من', 'active' => ['dashboard.teams.index', 'dashboard.teams.create', 'dashboard.teams.edit']],
                ['route' => 'dashboard.teams.membership.index', 'label' => 'عضویت و دعوت‌ها', 'active' => ['dashboard.teams.membership.index']],
                ['route' => 'dashboard.teams.ownership.index', 'label' => 'انتقال مالکیت', 'active' => ['dashboard.teams.ownership.index']],
                ['route' => 'dashboard.teams.transfer.index', 'label' => 'انتقال عضویت', 'active' => ['dashboard.teams.transfer.index']],
            ] as $item)
                <a href="{{ route($item['route']) }}" @if (request()->routeIs(...$item['active'])) aria-current="page" @endif>{{ $item['label'] }}</a>
            @endforeach
        </nav>
        <div id="team-panel-content" tabindex="-1">
            {{ $slot }}
        </div>
    </div>
</x-modern.layout>
