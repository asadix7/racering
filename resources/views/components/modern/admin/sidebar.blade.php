@props(['items', 'activeGroup' => null])
<aside class="ui-admin-sidebar" aria-label="سایدبار مدیریت">
    <a class="ui-admin-brand" href="{{ route('admin.home') }}">
        <img src="{{ config('app.logo') }}" alt="{{ config('app.name', 'آتوریت') }}" width="130" height="44">
    </a>
    <details class="ui-admin-menu" id="admin-navigation" data-admin-menu open @toggle="syncMenu($event)">
        <summary class="ui-admin-menu-heading">
            <x-modern.admin.icon name="menu" />
            <span>منوی مدیریت</span>
            <x-modern.admin.icon name="chevron" />
        </summary>
        <nav aria-label="ناوبری مدیریت">
            <ul class="ui-admin-nav">
                @foreach ($items as $item)
                    @php
                        $active = $activeGroup === $item['id'];
                        $exact = $active && $item['route'] && request()->routeIs($item['route'])
                            && collect($item['parameters'])->every(fn ($value, $key) => (string) request()->query($key) === (string) $value);
                    @endphp
                    <li data-nav-id="{{ $item['id'] }}" @if ($active) data-active="true" @endif>
                        @if ($item['children'] !== [])
                            <details class="ui-admin-submenu" @if ($active) open @endif>
                                <summary class="ui-admin-nav-entry">
                                    <x-modern.admin.icon :name="$item['icon']" />
                                    <span>{{ $item['label'] }}</span>
                                    @if ($item['count'] > 0)
                                        <x-modern.ui.badge :tone="$item['tone']">{{ $item['count'] }}</x-modern.ui.badge>
                                    @endif
                                    <x-modern.admin.icon name="chevron" />
                                </summary>
                                <ul class="ui-admin-subnav">
                                    @php($hasParentLink = $item['url'] && !collect($item['children'])->contains('url', $item['url']))
                                    @if ($hasParentLink)
                                        <li><a href="{{ $item['url'] }}" @if ($exact) aria-current="page" @endif>نمای کلی</a></li>
                                    @endif
                                    @foreach ($item['children'] as $child)
                                        @if ($child['action'] === 'create-user')
                                            <li><a href="{{ route('admin.home', ['open' => 'create-user']) }}#new-user">{{ $child['label'] }}</a></li>
                                        @elseif ($child['url'])
                                            @php($current = $active && request()->routeIs($child['route']) && collect($child['parameters'])->every(fn ($value, $key) => (string) request()->query($key) === (string) $value))
                                            <li><a href="{{ $child['url'] }}" @if ($current) aria-current="page" @endif>{{ $child['label'] }}</a></li>
                                        @endif
                                    @endforeach
                                </ul>
                            </details>
                        @elseif ($item['url'])
                            <a class="ui-admin-nav-entry" href="{{ $item['url'] }}" @if ($exact) aria-current="page" @elseif ($active) aria-current="location" @endif>
                                <x-modern.admin.icon :name="$item['icon']" />
                                <span>{{ $item['label'] }}</span>
                                @if ($item['count'] > 0)
                                    <x-modern.ui.badge :tone="$item['tone']">{{ $item['count'] }}</x-modern.ui.badge>
                                @endif
                            </a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </nav>
    </details>
</aside>
