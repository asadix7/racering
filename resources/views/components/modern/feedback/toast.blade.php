@props(['id','tone'=>'success','message','label'=>'نمایش اعلان'])
@php($tone = in_array($tone,['success','warning','error','info'],true) ? $tone : 'info')
<div {{ $attributes->class('ui-kit-toast-host') }} x-data="{ visible: false }" @atorit-toast.window="if ($event.detail?.id === $el.dataset.toastId) visible = true" data-toast-id="{{ $id }}">
    @isset($trigger){{ $trigger }}@endisset
    <div class="ui-kit-toast" data-tone="{{ $tone }}" x-show="visible" x-transition:enter="ui-motion-toast-enter" x-transition:enter-start="ui-motion-toast-start" x-transition:enter-end="ui-motion-float-end" x-transition:leave="ui-motion-float-leave" x-transition:leave-start="ui-motion-float-end" x-transition:leave-end="ui-motion-toast-start" x-cloak>
        <span role="{{ $tone === 'error' ? 'alert' : 'status' }}">{{ $message }}</span>
        <x-modern.ui.button variant="ghost" aria-label="بستن اعلان" @click="visible = false"><x-modern.ui.icon name="x" /></x-modern.ui.button>
    </div>
</div>
