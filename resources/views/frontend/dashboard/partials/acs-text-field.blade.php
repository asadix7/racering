{{-- Account settings text field: label, name, value, [locked, lg, numeric, ltr, maxlength, prefix] --}}
@php $locked = $locked ?? false; @endphp
<label class="acs-field">
    <span class="acs-field__label">{{ $label }}</span>
    <span class="acs-input {{ !empty($lg) ? 'acs-input--lg' : '' }} {{ $locked ? 'acs-input--locked' : '' }}">
        <input class="acs-input__control {{ !empty($ltr) ? 'acs-input__control--ltr' : '' }}" type="text"
               @if($name && !$locked) name="{{ $name }}" @endif
               @if(!empty($numeric)) inputmode="numeric" @endif
               @if(!empty($maxlength)) maxlength="{{ $maxlength }}" @endif
               value="{{ $value }}" @if($locked) disabled @endif>
        @if($locked)
            <span class="acs-input__tick" aria-hidden="true"></span>
        @elseif(!empty($prefix))
            <span class="acs-input__prefix">{{ $prefix }}</span>
        @endif
    </span>
</label>
