@props(['name'])
<svg {{ $attributes->class('ui-admin-icon') }} width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('home')
        @case('fas fa-home')
            <path d="M3 10 12 3l9 7v10H3z M9 20v-7h6v7" />
            @break
        @case('fe fe-users')
            <circle cx="9" cy="8" r="3" /><path d="M3 20v-2a6 6 0 0 1 12 0v2 M16 5a3 3 0 0 1 0 6 M17 14a5 5 0 0 1 4 5v1" />
            @break
        @case('fe fe-message-square')
        @case('ti-comment-alt')
            <path d="M4 4h16v13H9l-5 4z M8 9h8 M8 13h5" />
            @break
        @case('fas fa-bell')
            <path d="M18 8a6 6 0 0 0-12 0c0 5-2 6-2 8h16c0-2-2-3-2-8 M10 20h4" />
            @break
        @case('fe fe-box')
        @case('fe fe-layout')
            <rect x="4" y="4" width="16" height="16" rx="2" /><path d="M4 9h16 M10 9v11" />
            @break
        @case('fe fe-command')
            <rect x="3" y="7" width="18" height="12" rx="4" /><path d="M7 11v4 M5 13h4 M15 12h.01 M18 15h.01" />
            @break
        @case('fe fe-award')
            <circle cx="12" cy="8" r="5" /><path d="m9 12-2 9 5-3 5 3-2-9" />
            @break
        @case('ti-bar-chart')
            <path d="M4 20h16 M7 16V9 M12 16V4 M17 16v-5" />
            @break
        @case('ti-credit-card')
            <rect x="3" y="5" width="18" height="14" rx="2" /><path d="M3 10h18 M7 15h4" />
            @break
        @case('fe fe-map-pin')
            <path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z" /><circle cx="12" cy="10" r="2" />
            @break
        @case('fe fe-settings')
            <circle cx="12" cy="12" r="3" /><path d="M12 2v3 M12 19v3 M2 12h3 M19 12h3 M5 5l2 2 M17 17l2 2 M19 5l-2 2 M7 17l-2 2" />
            @break
        @case('fe fe-help-circle')
        @case('fe fe-alert-octagon')
            <circle cx="12" cy="12" r="9" /><path d="M10 8a2 2 0 1 1 3 2c-1 1-1 2-1 3 M12 16h.01" />
            @break
        @case('theme')
            <path d="M20 15a9 9 0 0 1-11-11 9 9 0 1 0 11 11Z" />
            @break
        @case('sun')
            <circle cx="12" cy="12" r="4" /><path d="M12 2v2 M12 20v2 M2 12h2 M20 12h2 M5 5l1.5 1.5 M17.5 17.5 19 19 M19 5l-1.5 1.5 M6.5 17.5 5 19" />
            @break
        @case('external')
            <path d="M13 4h7v7 M20 4l-9 9 M10 4H4v16h16v-6" />
            @break
        @case('chevron')
            <path d="m9 6-6 6 6 6" transform="translate(6 0)" />
            @break
        @default
            <path d="M4 6h16 M4 12h16 M4 18h16" />
    @endswitch
</svg>
