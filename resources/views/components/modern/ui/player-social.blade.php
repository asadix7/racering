@props(['name', 'userId', 'state' => 'idle', 'endpoint' => null, 'loginUrl' => null, 'messageUrl' => null])
<div class="ui-player-social" x-data="atoritPlayerFollow"
    data-player-follow-id="{{ $endpoint ? $userId : '' }}" data-player-follow-state="{{ $state }}"
    data-player-follow-endpoint="{{ $endpoint }}">
    <div class="ui-player-social-buttons">
        @if($endpoint)
            <x-modern.ui.button variant="quiet" size="sm" disabled data-player-follow
                x-bind:disabled="!ready || pending || uncertain" x-on:click="change()"
                data-player-follow-visual="{{ $state }}" x-bind:data-player-follow-visual="state"
                x-bind:data-variant="state === 'idle' ? 'quiet' : 'secondary'"
                x-bind:aria-label="label + ' ' + $el.dataset.subject" x-bind:title="label" data-subject="{{ $name }}">
                <span class="ui-player-follow-heart" x-show="!pending"><x-modern.ui.icon name="heart" /></span>
                <x-modern.ui.loading-indicator mode="inline" x-show="pending" x-cloak />
                <span x-text="pending ? 'در حال ثبت…' : (state === 'following' ? 'دنبال‌شده' : state === 'requested' ? 'درخواست ارسال شد' : 'دنبال کردن')">{{ $state === 'following' ? 'دنبال‌شده' : ($state === 'requested' ? 'درخواست ارسال شد' : 'دنبال کردن') }}</span>
            </x-modern.ui.button>
        @elseif($loginUrl)
            <x-modern.ui.button variant="quiet" size="sm" :href="$loginUrl" data-public-native data-player-follow-login :aria-label="'ورود برای دنبال کردن '.$name"><x-modern.ui.icon name="heart" /> دنبال کردن</x-modern.ui.button>
        @endif
        @if($messageUrl)
            <x-modern.ui.button variant="quiet" size="sm" :href="$messageUrl" data-public-native data-player-message :aria-label="'ارسال پیام به '.$name"><x-modern.ui.icon name="mail" /> پیام</x-modern.ui.button>
        @endif
    </div>
    @if($endpoint)
        <p class="ui-muted" role="status" x-show="notice" x-text="notice" x-cloak></p>
        <p class="ui-error" role="alert" x-show="error" x-text="error" x-cloak></p>
        <noscript><a href="{{ request()->fullUrlWithQuery(['tab'=>'members']) }}">برای مشاهده وضعیت، صفحه را بازخوانی کنید.</a></noscript>
    @endif
</div>
