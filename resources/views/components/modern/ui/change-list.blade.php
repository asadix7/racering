@props(['before', 'after', 'labels' => [], 'missing' => '—'])
@php
    $old = is_array($before) ? $before : [];
    $new = is_array($after) ? $after : [];
    $keys = array_unique(array_merge(array_keys($old), array_keys($new)));
    $keys = array_filter($keys, fn ($key) => array_key_exists($key, $labels) && ($old[$key] ?? null) !== ($new[$key] ?? null));
@endphp
@if (count($keys))
    <dl class="ui-change-list">
        @foreach ($keys as $key)
            <div>
                <dt>{{ $labels[$key] }}</dt>
                <dd>
                    <span class="ui-muted">قبل: <bdi>{{ is_scalar($old[$key] ?? null) ? $old[$key] : $missing }}</bdi></span>
                    <span>بعد: <bdi>{{ is_scalar($new[$key] ?? null) ? $new[$key] : $missing }}</bdi></span>
                </dd>
            </div>
        @endforeach
    </dl>
@else
    <p class="ui-muted">تغییر قابل نمایش وجود ندارد.</p>
@endif
