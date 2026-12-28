<div {{ $attributes->class('ui-theme-switch') }} role="group" aria-label="ظاهر سایت" x-cloak>
    <button type="button" aria-label="حالت روشن" x-bind:aria-pressed="theme === 'light'" x-on:click="setTheme('light')"><x-modern.ui.icon name="sun" /></button>
    <button type="button" aria-label="حالت تاریک" x-bind:aria-pressed="theme === 'dark'" x-on:click="setTheme('dark')"><x-modern.ui.icon name="moon" /></button>
</div>
