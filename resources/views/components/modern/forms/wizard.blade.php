@props(['id','items','initialStep'=>0,'optionalSteps'=>[],'label'=>'مراحل فرم','polished'=>false])
@php($items = array_values($items))
<div {{ $attributes->class('ui-kit-wizard') }} x-data="atoritWizard" @if($polished) data-wizard-appearance="polished" @endif data-step-count="{{ count($items) }}" data-initial-step="{{ (int) $initialStep }}" data-optional-steps="{{ json_encode(array_values($optionalSteps), JSON_THROW_ON_ERROR) }}" @invalid.capture="revealInvalid($event)">
    <ol class="ui-kit-steps" aria-label="{{ $label }}">
        @foreach ($items as $item)
            <li :aria-current="active === {{ $loop->index }} ? 'step' : null" :data-complete="completed.includes({{ $loop->index }}) && active !== {{ $loop->index }} ? 'true' : 'false'"><span aria-hidden="true">@if($polished)<span x-show="!completed.includes({{ $loop->index }}) || active === {{ $loop->index }}">{{ $loop->iteration }}</span><span x-cloak x-show="completed.includes({{ $loop->index }}) && active !== {{ $loop->index }}"><x-modern.ui.icon name="check" /></span>@else{{ $loop->iteration }}@endif</span><span>{{ $item }}@if(in_array($loop->index,$optionalSteps,true)) <small class="ui-muted">(اختیاری)</small>@endif</span></li>
        @endforeach
    </ol>
    <p class="ui-wizard-progress ui-muted" x-cloak aria-live="polite" x-text="'مرحله '+(active+1).toLocaleString('fa-IR')+' از '+count.toLocaleString('fa-IR')"></p>
    @foreach ($items as $item)
        <section data-wizard-panel="{{ $loop->index }}" id="{{ $id }}-step-{{ $loop->index }}" x-show="active === {{ $loop->index }}" @if($polished) x-transition:enter="ui-wizard-enter" x-transition:enter-start="ui-wizard-enter-start" x-transition:enter-end="ui-wizard-enter-end" @endif aria-labelledby="{{ $id }}-heading-{{ $loop->index }}">
            <h3 id="{{ $id }}-heading-{{ $loop->index }}" tabindex="-1">{{ $item }}</h3>
            {{ ${'panel'.$loop->index} ?? '' }}
        </section>
    @endforeach
    <div class="ui-kit-actions ui-wizard-actions" @if($polished) data-wizard-footer @endif>
        @isset($leading)<div class="ui-wizard-leading">{{ $leading }}</div>@endisset
        <x-modern.ui.button variant="secondary" x-show="active > 0" x-cloak x-on:click="go(active - 1)">@if($polished)<x-modern.ui.icon name="arrow-right" />@endif مرحله قبل</x-modern.ui.button>
        <x-modern.ui.button variant="quiet" x-show="active < count - 1 && optional.includes(active)" x-cloak x-on:click="next()">عبور از مرحله</x-modern.ui.button>
        <x-modern.ui.button x-show="active < count - 1" x-cloak x-on:click="next()">مرحله بعد @if($polished)<x-modern.ui.icon name="arrow-left" />@endif</x-modern.ui.button>
        <div x-show="active === count - 1">{{ $actions ?? '' }}</div>
    </div>
    <noscript><p class="ui-muted">همه مراحل در یک صفحه نمایش داده شده‌اند. پس از تکمیل اطلاعات، فرم را ثبت کنید.</p></noscript>
</div>
