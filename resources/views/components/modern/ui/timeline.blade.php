@props(['items','label'=>'تاریخچه'])
<ol aria-label="{{ $label }}" {{ $attributes->class('ui-kit-timeline') }}>
    @foreach ($items as $item)
        <li><span class="ui-kit-timeline-dot" aria-hidden="true"><x-modern.ui.icon :name="$item['icon'] ?? 'clock'" /></span>
            <div><strong>{{ $item['title'] }}</strong>
                @if (isset($item['date']))<div class="ui-muted"><bdi>{{ $item['date'] }}</bdi></div>@endif
                @if (isset($item['description']))<p>{{ $item['description'] }}</p>@endif
            </div>
        </li>
    @endforeach
</ol>
