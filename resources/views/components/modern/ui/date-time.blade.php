@props(['value'])
@php
    $date = \Illuminate\Support\Carbon::parse($value);
    $display = \Morilog\Jalali\Jalalian::fromCarbon($date)->format('Y/m/d H:i');
@endphp
<time datetime="{{ $date->toIso8601String() }}" {{ $attributes->class('ui-muted') }}><bdi>{{ $display }}</bdi></time>
