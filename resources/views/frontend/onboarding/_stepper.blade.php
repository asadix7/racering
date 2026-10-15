<div class="onb-stepper" aria-label="مرحله {{ $step }} از ۲">
    <span class="onb-stepper__label">مرحله {{ $step === 1 ? '۱' : '۲' }} از ۲</span>
    <span class="onb-stepper__steps">
        <span class="onb-stepper__bar {{ $step >= 1 ? 'is-active' : '' }}"></span>
        <span class="onb-stepper__bar {{ $step >= 2 ? 'is-active' : '' }}"></span>
    </span>
</div>
