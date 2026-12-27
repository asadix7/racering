@props(['title', 'theme'=>'light', 'paths', 'teamPanel'=>false])
@if ($teamPanel)
    <x-modern.team-panel.layout :title="$title" :theme="$theme">
        <x-modern.layouts.page size="wide">{{ $slot }}</x-modern.layouts.page>
    </x-modern.team-panel.layout>
@elseif (request()->header('X-Async-Fragment') === '1')
    <x-modern.layouts.async-fragment :title="$title" :theme="$theme">{{ $slot }}</x-modern.layouts.async-fragment>
@else
    <x-modern.layout :title="$title" :theme="$theme" appearance="glass">
        <x-modern.layouts.page size="wide">
            <x-modern.layouts.async-region :title="$title" :theme="$theme" :paths="$paths">{{ $slot }}</x-modern.layouts.async-region>
        </x-modern.layouts.page>
    </x-modern.layout>
@endif
