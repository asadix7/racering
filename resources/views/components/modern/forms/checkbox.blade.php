@props(['label', 'name' => null, 'value' => '1', 'checked' => false, 'required' => false])
<label class="ui-checkbox">
    <input type="checkbox" @if ($name !== null) name="{{ $name }}" @endif value="{{ $value }}" @checked($checked) @required($required) {{ $attributes }}>
    <span>{{ $label }}{{ $slot }}</span>
</label>
