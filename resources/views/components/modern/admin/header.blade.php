@props(['actor'])
<header class="ui-admin-header">
    <a class="ui-admin-brand" href="{{ route('admin.home') }}">
        <x-modern.admin.icon name="home" />
        <span>{{ config('app.name', 'آتوریت') }} <small>پنل مدیریت</small></span>
    </a>
    <div class="ui-admin-header-actions">
        <a class="ui-button" data-variant="ghost" href="{{ route('home') }}">مشاهده سایت</a>
        <button type="button" class="ui-button" data-variant="secondary" x-cloak
                @click="toggleTheme()" :aria-pressed="theme === 'dark'" aria-label="تغییر حالت روشن و تاریک">
            <x-modern.admin.icon name="theme" />
            <span x-text="theme === 'dark' ? 'حالت روشن' : 'حالت تاریک'">حالت تاریک</span>
        </button>
        <details class="ui-admin-account">
            <summary><x-modern.ui.avatar :name="$actor->displayName()" size="sm" /><span dir="auto">{{ $actor->displayName() }}</span><x-modern.admin.icon name="chevron" /></summary>
            <div class="ui-admin-account-panel">
                <span class="ui-muted">{{ $actor->isSuperAdmin() ? 'مدیرکل' : 'مدیر' }}</span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <x-modern.ui.button type="submit" variant="secondary">خروج از حساب</x-modern.ui.button>
                </form>
            </div>
        </details>
    </div>
</header>
