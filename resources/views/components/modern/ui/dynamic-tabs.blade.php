@props(['tabs','active','id','url','label'=>'بخش‌های صفحه'])
<nav class="ui-dynamic-tabs" aria-label="{{ $label }}" data-dynamic-tabs>
    @foreach($tabs as $key=>$title)
        <a id="{{ $id }}-tab-{{ $key }}" href="{{ $url }}?{{ http_build_query(array_merge(request()->except(['section','tab']), ['tab'=>$key])) }}"
            data-dynamic-tab="{{ $key }}" aria-controls="{{ $id }}-panel"
            @if($active === $key) aria-current="page" @endif
            x-bind:aria-current="activeTab === $el.dataset.dynamicTab ? 'page' : null"
            x-on:click="selectTab($event)">{{ $title }}</a>
    @endforeach
</nav>
<div id="{{ $id }}-panel" class="ui-dynamic-tab-panel" role="region" aria-labelledby="{{ $id }}-tab-{{ $active }}"
    x-bind:aria-labelledby="'{{ $id }}-tab-' + activeTab" x-bind:aria-busy="tabLoading ? 'true' : 'false'">
    <div x-show="tabLoading" x-cloak class="ui-tab-loading" role="status">
        <x-modern.ui.loading-indicator label="در حال دریافت محتوا…" />
        <div aria-hidden="true" class="ui-tab-skeleton"></div>
    </div>
    <div x-show="tabError" x-cloak role="alert" class="ui-alert" data-tone="error">
        <span x-text="tabError"></span>
        <x-modern.ui.button variant="secondary" size="sm" x-on:click="retryTab()">تلاش دوباره</x-modern.ui.button>
    </div>
    {{ $slot }}
</div>
