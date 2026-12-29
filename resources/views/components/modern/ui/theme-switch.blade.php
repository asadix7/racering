@props(['theme'=>null])
@if ($theme !== null)
    <div {{ $attributes->class('ui-theme-switch') }} role="group" aria-label="ظاهر سایت">
        @foreach (['light'=>'حالت روشن','dark'=>'حالت تاریک'] as $value=>$label)
            <a href="{{ request()->fullUrlWithQuery(['theme'=>$value]) }}" data-async-native data-async-theme-choice="{{ $value }}" aria-label="{{ $label }}" title="{{ $label }}" @if($theme === $value) aria-current="true" @endif><x-modern.ui.icon :name="$value === 'light' ? 'sun' : 'moon'" /></a>
        @endforeach
    </div>
@else
<div {{ $attributes->class('ui-theme-switch') }} role="group" aria-label="ظاهر سایت" x-cloak>
    <button type="button" aria-label="حالت روشن" x-bind:aria-pressed="theme === 'light'" x-on:click="setTheme('light')"><x-modern.ui.icon name="sun" /></button>
    <button type="button" aria-label="حالت تاریک" x-bind:aria-pressed="theme === 'dark'" x-on:click="setTheme('dark')"><x-modern.ui.icon name="moon" /></button>
</div>
@endif
