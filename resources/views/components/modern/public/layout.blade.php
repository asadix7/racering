@props(['title' => 'آتوریت', 'canonical' => null, 'realtime' => false])
<x-modern.layout :title="$title" :canonical="$canonical" :realtime="$realtime" theme="dark" appearance="public">
    <div class="ui-public-shell" x-data="publicShell">
        <a class="ui-public-skip" href="#public-content">رفتن به محتوای اصلی</a>
        <x-modern.public.header />
        <main class="ui-public-main ui-public-container" id="public-content" tabindex="-1">
            {{ $slot }}
        </main>
        <x-modern.public.footer />
    </div>
</x-modern.layout>
