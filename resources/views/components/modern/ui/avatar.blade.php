@props(['name', 'size' => 'md'])
<span aria-hidden="true" data-size="{{ in_array($size, ['sm','md','lg'], true) ? $size : 'md' }}" {{ $attributes->class('ui-avatar') }}>{{ mb_substr(trim((string) $name), 0, 1) ?: '؟' }}</span>
