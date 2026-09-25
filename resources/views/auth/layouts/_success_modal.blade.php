<div class="auth-stage__modal-overlay{{ (!empty($isOpen) || session('status')) ? ' is-open' : '' }}" data-auth-modal>
    <div class="auth-stage__modal">
        <div class="auth-stage__modal-head">
            <button class="auth-stage__modal-close" data-auth-modal-close type="button" aria-label="بستن">
                <img
                    src="{{ asset('assets/img/icons/modal-close.svg') }}"
                    alt=""
                    width="24"
                    height="24"
                >
            </button>
        </div>
        <div class="auth-stage__modal-body">
            <div class="auth-stage__modal-icon">
                <img
                    src="{{ asset('assets/img/icons/modal-success.svg') }}"
                    alt=""
                    width="24"
                    height="24"
                >
            </div>
            <h2 class="auth-stage__modal-title">{{ $title ?? 'عملیات با موفقیت انجام شد' }}</h2>
            @isset($message)
                <p class="auth-stage__modal-copy">{{ $message }}</p>
            @endisset
            <a class="auth-stage__submit" href="{{ $actionHref ?? route('login') }}">{{ $actionText ?? 'رفتن به صفحه ورود' }}</a>
        </div>
    </div>
</div>
