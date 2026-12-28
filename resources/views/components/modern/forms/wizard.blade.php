@props(['id','items'])
@php($items = array_values($items))
<div {{ $attributes->class('ui-kit-wizard') }} x-data="atoritWizard" data-step-count="{{ count($items) }}" @invalid.capture="revealInvalid($event)">
    <ol class="ui-kit-steps" aria-label="مراحل فرم">
        @foreach ($items as $item)
            <li :aria-current="active === {{ $loop->index }} ? 'step' : null" :data-complete="active > {{ $loop->index }} ? 'true' : 'false'"><span aria-hidden="true">{{ $loop->iteration }}</span><span>{{ $item }}</span></li>
        @endforeach
    </ol>
    @foreach ($items as $item)
        <section data-wizard-panel="{{ $loop->index }}" id="{{ $id }}-step-{{ $loop->index }}" x-show="active === {{ $loop->index }}" x-transition:enter="ui-motion-panel-enter" x-transition:enter-start="ui-motion-panel-start" x-transition:enter-end="ui-motion-panel-end" @if (!$loop->first) x-cloak @endif aria-labelledby="{{ $id }}-heading-{{ $loop->index }}">
            <h3 id="{{ $id }}-heading-{{ $loop->index }}" tabindex="-1">{{ $item }}</h3>
            {{ ${'panel'.$loop->index} ?? '' }}
        </section>
    @endforeach
    <div class="ui-kit-actions">
        <x-modern.ui.button variant="secondary" x-show="active > 0" x-cloak x-on:click="go(active - 1)">مرحله قبل</x-modern.ui.button>
        <x-modern.ui.button x-show="active < count - 1" x-on:click="next()">مرحله بعد</x-modern.ui.button>
        <div x-show="active === count - 1" x-cloak>{{ $actions ?? '' }}</div>
    </div>
    <noscript><p>برای استفاده از فرم چندمرحله‌ای، جاوااسکریپت را فعال کنید.</p></noscript>
</div>
