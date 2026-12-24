@props(['actor', 'items'])
@php($shortcuts = collect($items)->keyBy('id'))
<header class="ui-admin-header">
    <div class="ui-admin-header-start">
        <button type="button" class="ui-admin-icon-button ui-admin-sidebar-toggle" x-cloak
                @click="toggleMenu()" :aria-expanded="menuOpen" aria-controls="admin-navigation"
                aria-label="باز و بسته کردن منوی مدیریت" title="منوی مدیریت">
            <x-modern.admin.icon name="menu" />
        </button>
        <span class="ui-admin-header-label">پنل مدیریت</span>
    </div>
    <div class="ui-admin-header-actions">
        <a class="ui-admin-icon-button" href="{{ route('home') }}" aria-label="مشاهده سایت" title="مشاهده سایت">
            <x-modern.admin.icon name="external" />
        </a>
        <button type="button" class="ui-admin-icon-button" x-cloak
                @click="toggleTheme()" :aria-pressed="theme === 'dark'"
                aria-label="تغییر حالت روشن و تاریک"
                :title="theme === 'dark' ? 'حالت روشن' : 'حالت تاریک'">
            <span x-show="theme === 'light'"><x-modern.admin.icon name="theme" /></span>
            <span x-show="theme === 'dark'" x-cloak><x-modern.admin.icon name="sun" /></span>
        </button>
        @foreach (['notifications' => 'fas fa-bell', 'tickets' => 'fe fe-message-square'] as $id => $icon)
            @if ($shortcut = $shortcuts->get($id))
                @if ($shortcut['url'])
                    <a class="ui-admin-icon-button ui-admin-shortcut" href="{{ $shortcut['url'] }}"
                       aria-label="{{ $shortcut['label'] }}{{ $shortcut['count'] > 0 ? '، '.$shortcut['count'].' مورد' : '' }}" title="{{ $shortcut['label'] }}">
                        <x-modern.admin.icon :name="$icon" />
                        @if ($shortcut['count'] > 0)
                            <span class="ui-admin-shortcut-count" aria-hidden="true">{{ $shortcut['count'] }}</span>
                        @endif
                    </a>
                @endif
            @endif
        @endforeach
        <details class="ui-admin-account">
            <summary aria-label="حساب کاربری" title="{{ $actor->displayName() }}">
                <img class="ui-admin-avatar" src="{{ $actor->avatar() }}" alt="" width="34" height="34">
                <x-modern.admin.icon name="chevron" />
            </summary>
            <div class="ui-admin-account-panel">
                <strong dir="auto">{{ $actor->displayName() }}</strong>
                <span class="ui-muted">{{ $actor->isSuperAdmin() ? 'مدیرکل' : 'مدیر' }}</span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <x-modern.ui.button type="submit" variant="secondary">خروج از حساب</x-modern.ui.button>
                </form>
            </div>
        </details>
    </div>
</header>
