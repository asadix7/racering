@props(['value'])
@php($date = \Illuminate\Support\Carbon::parse($value))
<time datetime="{{ $date->toIso8601String() }}" {{ $attributes->class('ui-muted') }}><bdi>{{ $date->format('Y/m/d H:i') }}</bdi></time>
