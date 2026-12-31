<div {{ $attributes->class(['ui-glass-filter-bar']) }} x-data="{ open: false }">
    {{ $search }}
    <button type="button" class="ui-glass-filter-toggle" aria-label="فیلترها" x-bind:aria-expanded="open.toString()" x-on:click="open = !open"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 4h18l-7 8v7l-4 2v-9z"/></svg></button>
    <div class="ui-glass-filter-options" x-bind:class="{ 'is-open': open, 'is-collapsed': !open }">
        {{ $slot }}
        <button type="button" class="ui-glass-filter-apply" x-on:click="open = false">اعمال فیلتر</button>
    </div>
</div>
