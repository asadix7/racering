@props(['team','amount','requiresTransfer'=>false])
@php
    $approval = $team->membership_mode === 'approval';
    $label = $approval ? 'ارسال درخواست عضویت' : ($requiresTransfer ? 'بررسی انتقال عضویت' : 'عضویت در تیم');
    $dialogId = 'join-team-'.$team->public_id;
@endphp
<div x-show="!joined">
    <x-modern.ui.button :data-ui-kit-open="$dialogId" :aria-controls="$dialogId" aria-haspopup="dialog" x-bind:disabled="loading">{{ $label }}</x-modern.ui.button>
    <noscript><a class="ui-button" href="{{ route('dashboard.teams.membership.index') }}">ادامه از پنل عضویت</a></noscript>
    <x-modern.feedback.dialog :id="$dialogId" title="تأیید عضویت" size="sm" presentation="responsive">
        <x-modern.feedback.confirm-panel :title="$team->name" :description="$approval ? 'درخواست برای بررسی به مدیر تیم ارسال می‌شود؛ ارسال درخواست به معنی عضویت قطعی نیست.' : ($requiresTransfer ? 'در این بازی عضو تیم دیگری هستید. ادامه، شما را به فرایند انتقال هدایت می‌کند و عضویت فعلی فوراً خاتمه نمی‌یابد.' : 'عضویت پس از بررسی شرایط و ظرفیت ثبت می‌شود.')">
            <x-modern.public.membership-price :amount="$amount" />
            @if ($amount > 0)<p class="ui-muted">در این مرحله وجهی دریافت نمی‌شود. مبلغ نهایی در زمان پرداخت باید دوباره تأیید شود.</p>@endif
        </x-modern.feedback.confirm-panel>
        <form method="POST" action="{{ route('dashboard.teams.membership.join') }}" class="ui-public-join-form" x-on:submit.prevent="join($el)">
            @csrf
            <input type="hidden" name="team" value="{{ $team->public_id }}">
            <input type="hidden" name="from_public" value="1">
            <x-modern.forms.checkbox name="confirm_membership" label="شرایط و تعرفه تیم را بررسی کردم." required />
            <p x-cloak x-show="error" x-text="error" role="alert" class="ui-error"></p>
            <div class="ui-editor-action-buttons">
                <x-modern.ui.button variant="secondary" data-ui-kit-close>انصراف</x-modern.ui.button>
                <x-modern.ui.button type="submit" x-bind:disabled="loading">{{ $label }}</x-modern.ui.button>
            </div>
        </form>
    </x-modern.feedback.dialog>
</div>
<a x-show="joined" x-cloak class="ui-button" data-variant="secondary" :href="membershipLink" x-text="membershipLabel"></a>
