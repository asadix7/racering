@props(['mode'])
@if ($mode === 'invite')
    <x-modern.ui.badge class="ui-invite-status" tabindex="0" title="عضویت در این تیم فقط با دعوت امکان‌پذیر است.">
        <x-modern.ui.icon name="mail" />
        <span>فقط دعوت</span>
    </x-modern.ui.badge>
@else
    <x-modern.ui.status :value="$mode" :labels="['open' => 'عضویت آزاد', 'approval' => 'با تأیید مدیر', 'invite' => 'فقط دعوت']" :tones="['open' => 'success', 'approval' => 'warning']" />
@endif
