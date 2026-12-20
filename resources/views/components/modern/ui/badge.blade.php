@props(['tone' => 'neutral'])
<span data-tone="{{ in_array($tone, ['neutral','success','warning','error'], true) ? $tone : 'neutral' }}" {{ $attributes->class('ui-badge') }}>{{ $slot }}</span>
