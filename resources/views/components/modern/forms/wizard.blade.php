@props(['id','items','initialStep'=>0,'optionalSteps'=>[],'label'=>'مراحل فرم'])
@php($items = array_values($items))
<div {{ $attributes->class('ui-kit-wizard') }} x-data="atoritWizard" data-step-count="{{ count($items) }}" data-initial-step="{{ (int) $initialStep }}" data-optional-steps="{{ json_encode(array_values($optionalSteps), JSON_THROW_ON_ERROR) }}" @invalid.capture="revealInvalid($event)">
    <ol class="ui-kit-steps" aria-label="{{ $label }}">
        @foreach ($items as $item)
            <li :aria-current="active === {{ $loop->index }} ? 'step' : null" :data-complete="completed.includes({{ $loop->index }}) && active !== {{ $loop->index }} ? 'true' : 'false'"><span aria-hidden="true">{{ $loop->iteration }}</span><span>{{ $item }}@if(in_array($loop->index,$optionalSteps,true)) <small class="ui-muted">(اختیاری)</small>@endif</span></li>
        @endforeach
    </ol>
    <p class="ui-wizard-progress ui-muted" x-cloak aria-live="polite" x-text="'مرحله '+(active+1)+' از '+count"></p>
    @foreach ($items as $item)
        <section data-wizard-panel="{{ $loop->index }}" id="{{ $id }}-step-{{ $loop->index }}" x-show="active === {{ $loop->index }}" aria-labelledby="{{ $id }}-heading-{{ $loop->index }}">
            <h3 id="{{ $id }}-heading-{{ $loop->index }}" tabindex="-1">{{ $item }}</h3>
            {{ ${'panel'.$loop->index} ?? '' }}
        </section>
    @endforeach
    <div class="ui-kit-actions ui-wizard-actions">
        <x-modern.ui.button variant="secondary" x-show="active > 0" x-cloak x-on:click="go(active - 1)">مرحله قبل</x-modern.ui.button>
        <x-modern.ui.button variant="quiet" x-show="active < count - 1 && optional.includes(active)" x-cloak x-on:click="next()">عبور از مرحله</x-modern.ui.button>
        <x-modern.ui.button x-show="active < count - 1" x-cloak x-on:click="next()">مرحله بعد</x-modern.ui.button>
        <div x-show="active === count - 1">{{ $actions ?? '' }}</div>
    </div>
    <noscript><p class="ui-muted">همه مراحل در یک صفحه نمایش داده شده‌اند. پس از تکمیل اطلاعات، فرم را ثبت کنید.</p></noscript>
</div>
