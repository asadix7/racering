<x-modern.team-panel.layout title="تیم‌های من" :realtime="true">
    <x-modern.layouts.page>
        <x-modern.layouts.page-header title="تیم‌های من" description="پنل کاربری آتوریت">
            <x-modern.ui.button variant="secondary" :href="route('dashboard')">بازگشت به داشبورد</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <x-modern.feedback.form-notices :notice="session('team_notice')" :messages="$errors->all()" />
        <div data-team-live data-user-id="{{ $user->id }}" data-index-url="{{ route('dashboard.teams.index') }}">
            <div class="ui-live-bar">
                <span data-team-status role="status" class="ui-muted">در حال بررسی اتصال</span>
                <x-modern.ui.button variant="secondary" data-team-refresh :href="request()->fullUrl()">به‌روزرسانی</x-modern.ui.button>
            </div>
            <div data-team-content>
                @include('modern.teams.content')
            </div>
        </div>
    </x-modern.layouts.page>
</x-modern.team-panel.layout>
