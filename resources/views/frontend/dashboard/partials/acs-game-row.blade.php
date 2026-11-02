{{-- Account settings game account card: selected console id, account name --}}
<div class="acs-game">
    <div class="acs-field">
        <span class="acs-field__label">پلتفرم</span>
        <div class="acs-select">
            <select class="acs-select__native" name="gameid[]">
                <option value="">انتخاب کنید</option>
                @foreach($consoles as $console)
                    <option value="{{ $console->id }}" {{ $selected == $console->id ? 'selected' : '' }}>{{ $console->name }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <label class="acs-field">
        <span class="acs-field__label">آی دی من</span>
        <span class="acs-input">
            <input class="acs-input__control acs-input__control--game" name="gameUsername[]" type="text" value="{{ $account }}">
        </span>
    </label>
</div>
