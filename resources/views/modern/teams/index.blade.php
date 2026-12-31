<x-modern.team-panel.layout title="داشبورد تیم‌های من" :realtime="true">
    <x-modern.layouts.page size="wide" class="ui-team-polish-page" data-team-live data-user-id="{{ $user->id }}" data-index-url="{{ route('dashboard.teams.index') }}">
        <x-modern.layouts.page-header title="داشبورد تیم‌های من" description="تیم‌های خود را مدیریت کنید و به امکانات آن‌ها دسترسی داشته باشید.">
            <x-modern.ui.button variant="ghost" data-ui-kit-open="team-panel-guide" aria-haspopup="dialog" aria-controls="team-panel-guide"><x-modern.ui.icon name="circle-alert" />راهنما</x-modern.ui.button>
            <div class="ui-team-live-status">
                <span class="ui-team-live-indicator" data-team-connection="checking" tabindex="0" title="در حال بررسی اتصال" aria-label="در حال بررسی اتصال" role="img">
                    <span data-team-connection-icon="online"><x-modern.ui.icon name="cloud" /></span>
                    <span data-team-connection-icon="offline"><x-modern.ui.icon name="cloud-off" /></span>
                    <span data-team-connection-icon="checking"><x-modern.ui.icon name="refresh-cw" /></span>
                    <span data-team-connection-icon="error"><x-modern.ui.icon name="circle-alert" /></span>
                </span>
                <span data-team-status role="status" class="ui-sr-only">در حال بررسی اتصال</span>
                <x-modern.ui.button variant="secondary" size="icon" data-team-refresh data-async-native :href="request()->fullUrl()" title="به‌روزرسانی" aria-label="به‌روزرسانی"><x-modern.ui.icon name="refresh-cw" /></x-modern.ui.button>
            </div>
            <x-modern.ui.button variant="secondary" :href="route('dashboard')">بازگشت به داشبورد</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <x-modern.feedback.form-notices :notice="session('team_notice')" :messages="$errors->all()" />
            <div data-team-content>
                @include('modern.teams.content')
            </div>
        <x-modern.feedback.dialog id="team-panel-guide" title="راهنمای پنل تیم‌ها" size="sm">
            <p>برای مشاهده اعضا و امکانات مدیریتی، یکی از تیم‌ها را انتخاب کنید. اگر مالک یا کاپیتان مجاز باشید، دسترسی کیف پول تیم نیز در همان بخش نمایش داده می‌شود.</p>
            <x-slot:actions><x-modern.ui.button data-ui-kit-close>متوجه شدم</x-modern.ui.button></x-slot:actions>
        </x-modern.feedback.dialog>
    </x-modern.layouts.page>
</x-modern.team-panel.layout>
