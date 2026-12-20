@props(['tone' => 'info'])
@php($tone = in_array($tone, ['info','success','warning','error'], true) ? $tone : 'info')
<div role="{{ $tone === 'error' ? 'alert' : 'status' }}" data-tone="{{ $tone }}" {{ $attributes->class('ui-alert') }}>{{ $slot }}</div>
