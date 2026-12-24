<!-- Sidemenu -->
<div class="main-sidebar main-sidebar-sticky side-menu">
    <div class="sidemenu-logo">
        <a class="main-logo" href="{{route('home')}}">
            <img src="{{config('app.logo')}}" class="header-brand-img desktop-logo light-logo"
                 alt="{{config('app.name')}}">
            <img src="{{config('app.logo-sm')}}" class="header-brand-img icon-logo light-logo"
                 alt="{{config('app.name')}}">
            <img src="{{config('app.logo')}}" class="header-brand-img desktop-logo theme-logo"
                 alt="{{config('app.name')}}">
            <img src="{{config('app.logo-sm')}}" class="header-brand-img icon-logo theme-logo"
                 alt="{{config('app.name')}}">
        </a>
    </div>
    <div class="main-sidebar-body">
        <ul class="nav">
            @foreach ($adminNavigation as $item)
                <li class="nav-item">
                    <a class="nav-link{{ $item['children'] !== [] ? ' with-sub' : '' }}" href="{{ $item['url'] ?? '#' }}">
                        <span class="shape1"></span><span class="shape2"></span>
                        <i class="{{ $item['icon'] }} sidemenu-icon"></i><span class="sidemenu-label">{{ $item['label'] }}</span>
                        @if ($item['children'] !== [])
                            <i class="angle fe fe-chevron-left"></i>
                        @endif
                        @if ($item['count'] > 0 && !in_array($item['id'], ['comments', 'reports'], true))
                            <span class="badge badge-{{ $item['tone'] }} side-badge" @if ($item['id'] === 'competitions') title="در انتظار بررسی" @endif>{{ $item['count'] }}</span>
                        @endif
                    </a>
                    @if ($item['count'] > 0 && in_array($item['id'], ['comments', 'reports'], true))
                        <span class="badge badge-{{ $item['tone'] }} side-badge">{{ $item['count'] }}</span>
                    @endif
                    @if ($item['children'] !== [])
                        <ul class="nav-sub">
                            @foreach ($item['children'] as $child)
                                <li class="nav-sub-item">
                                    @if ($child['action'] === 'create-user')
                                        <a class="nav-sub-link" href="#" data-target="#new-user" data-toggle="modal">{{ $child['label'] }}</a>
                                    @elseif ($child['url'] !== null)
                                        <a class="nav-sub-link" href="{{ $child['url'] }}">{{ $child['label'] }}</a>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
</div>
<!-- End Sidemenu -->
