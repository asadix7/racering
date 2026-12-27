@props(['groups','label'=>'منوی پیشخوان'])
<nav aria-label="{{ $label }}" {{ $attributes->class('ui-grouped-sidebar') }}>
    @foreach ($groups as $group)
        @if (!empty($group['items']))
            <details class="ui-sidebar-group" @if ($group['open'] ?? true) open @endif>
                <summary><span>{{ $group['label'] }}</span><x-modern.ui.icon name="chevron-down" /></summary>
                <ul>
                    @foreach ($group['items'] as $item)
                        <li><a href="{{ $item['href'] }}" @if (isset($item['route'])) data-dashboard-route="{{ $item['route'] }}" @endif @if ($item['active'] ?? false) aria-current="page" @endif @if ($item['native'] ?? false) data-async-native @endif>
                            @if (!empty($item['icon']))<x-modern.ui.icon :name="$item['icon']" />@endif
                            <span class="ui-sidebar-label">{{ $item['label'] }}</span>
                            @if ($item['locked'] ?? false)<span class="ui-sidebar-lock" aria-label="ویژه کاربران پرو">Pro</span>@endif
                            @if (($item['count'] ?? 0) > 0)<x-modern.ui.badge :aria-label="'خوانده‌نشده: '.$item['count']">{{ $item['count'] }}</x-modern.ui.badge>@endif
                        </a></li>
                    @endforeach
                </ul>
            </details>
        @endif
    @endforeach
</nav>
