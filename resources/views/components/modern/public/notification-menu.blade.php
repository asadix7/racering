@props(['unread'=>0])
<div x-data="publicNotifications" data-menu-url="{{ route('dashboard.notifications.menu',[],false) }}" data-read-url="{{ route('dashboard.notifications.readAll',[],false) }}" data-inbox-url="{{ route('dashboard.notifications',[],false) }}" data-unread="{{ $unread }}" data-user-id="{{ auth()->id() }}" x-effect="if (panel === 'notifications') loadOnOpen(); else resetOpen()">
    <x-modern.ui.header-popover name="notifications" label="اعلان‌ها" panel-class="ui-notification-menu">
        <x-slot:trigger><x-modern.ui.icon name="bell" /><span class="ui-topbar-unread" x-cloak x-show="unread > 0" x-text="unread > 99 ? '+۹۹' : unread.toLocaleString('fa-IR')"></span></x-slot:trigger>
        <div class="ui-notification-tabs" role="group" aria-label="نوع اعلان">
            <button type="button" x-on:click="tab='personal'" x-bind:aria-pressed="tab === 'personal'">اعلان‌های من <small x-text="counts.personal || ''"></small></button>
            <button type="button" x-on:click="tab='announcements'" x-bind:aria-pressed="tab === 'announcements'">اطلاعیه‌ها <small x-text="counts.announcements || ''"></small></button>
        </div>
        <div class="ui-notification-list" x-bind:aria-busy="loading ? 'true' : 'false'">
            <x-modern.ui.loading-indicator x-show="loading" label="در حال دریافت اعلان‌ها…" />
            <p role="alert" x-show="error" x-text="error"></p>
            <button class="ui-button" data-variant="quiet" type="button" x-show="error" x-on:click="load()">تلاش دوباره</button>
            <p class="ui-muted" x-show="!loading && !error && !items[tab].length">اعلانی برای نمایش وجود ندارد.</p>
            <template x-for="item in items[tab]" x-bind:key="item.id">
                <a class="ui-notification-item" x-bind:href="safeLink(item.url)" x-bind:data-unread="!item.markedAsRead">
                    <strong x-text="item.title"></strong><small x-text="item.createdAt?.friendly || ''"></small>
                </a>
            </template>
        </div>
        <div class="ui-notification-footer"><button type="button" x-on:click="markAll()" x-bind:disabled="writing || loading || !unread"><x-modern.ui.loading-indicator mode="inline" x-show="writing" label="در حال ثبت…" /> همه خوانده شود</button><a href="{{ route('dashboard.notifications') }}">مشاهده همه اعلان‌ها</a></div>
    </x-modern.ui.header-popover>
</div>
