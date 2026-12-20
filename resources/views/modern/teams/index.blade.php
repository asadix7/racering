<x-modern.layout title="تیم‌های من" :realtime="true">
    <main class="tw:mx-auto tw:max-w-5xl tw:p-4 tw:sm:p-8">
        <header class="tw:mb-6 tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-3">
            <div>
                <p class="tw:text-sm tw:text-slate-500">پنل کاربری آتوریت</p>
                <h1 class="tw:text-2xl tw:font-bold">تیم‌های من</h1>
            </div>
            <a class="tw:text-indigo-700" href="{{ route('dashboard') }}">بازگشت به داشبورد</a>
        </header>
        @if (session('team_notice'))
            <p role="status" class="tw:mb-4 tw:rounded-lg tw:bg-emerald-50 tw:p-3">{{ session('team_notice') }}</p>
        @endif
        <div data-team-live data-user-id="{{ $user->id }}" data-index-url="{{ route('dashboard.teams.index') }}">
            <div class="tw:mb-4 tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-2">
                <span data-team-status role="status" class="tw:text-sm tw:text-slate-600">در حال بررسی اتصال</span>
                <a data-team-refresh href="{{ request()->fullUrl() }}" class="tw:rounded-lg tw:border tw:border-slate-300 tw:bg-white tw:px-3 tw:py-2 tw:text-sm">به‌روزرسانی</a>
            </div>
            <div data-team-content>
                @include('modern.teams.content')
            </div>
        </div>
    </main>
</x-modern.layout>
