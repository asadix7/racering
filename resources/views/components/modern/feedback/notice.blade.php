@props(['tone'=>'info'])
<div role="{{ $tone === 'error' ? 'alert' : 'status' }}" data-tone="{{ in_array($tone,['info','success','warning','error'],true) ? $tone : 'info' }}" {{ $attributes->class('ui-alert ui-kit-notice') }}>{{ $slot }}</div>
