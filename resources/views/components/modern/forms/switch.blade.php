@props(['name','id'=>null,'label','checked'=>false,'value'=>'1'])
@php($id ??= 'switch-'.str_replace(['[',']','.'], ['-','','-'], $name))
<label class="ui-kit-switch" for="{{ $id }}">
    <input id="{{ $id }}" type="checkbox" role="switch" name="{{ $name }}" value="{{ $value }}" @checked($checked) {{ $attributes }}>
    <span class="ui-kit-switch-track" aria-hidden="true"></span>
    <span>{{ $label }}</span>
</label>
