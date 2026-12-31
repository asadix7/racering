<div {{ $attributes->class(['ui-glass-filter-bar']) }} x-data="{ open: false }">
    {{ $search }}
    <button type="button" class="ui-glass-filter-toggle" aria-label="فیلترها" x-bind:aria-expanded="open.toString()" x-on:click="open = !open"><span aria-hidden="true">☰</span></button>
    <div class="ui-glass-filter-options" x-bind:class="{ 'is-open': open }">
        {{ $slot }}
        <button type="button" class="ui-glass-filter-apply" x-on:click="open = false">اعمال فیلتر</button>
    </div>
</div>
