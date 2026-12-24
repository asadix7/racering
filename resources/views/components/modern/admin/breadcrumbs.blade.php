@props(['title', 'items' => []])
<nav class="ui-admin-breadcrumbs" aria-label="مسیر راهنما">
    <ol>
        @if ($title !== 'داشبورد')
            <li><a href="{{ route('admin.home') }}">مدیریت</a></li>
        @endif
        @foreach ($items as $item)
            <li>
                @if (!empty($item['url']))
                    <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
                @else
                    <span>{{ $item['label'] }}</span>
                @endif
            </li>
        @endforeach
        <li aria-current="page">{{ $title }}</li>
    </ol>
</nav>
