<style>
    .auth-stage,
    .login-page {
        --auth-bg-dark: #010306;
        --auth-bg-light: #ffffff;
        --auth-surface-dark: rgba(18, 20, 28, 0.78);
        --auth-surface-light: rgba(255, 255, 255, 0.92);
        --auth-border-dark: rgba(255, 255, 255, 0.08);
        --auth-border-light: #e9eaeb;
        --auth-text-dark: #ffffff;
        --auth-text-light: #181d27;
        --auth-muted-dark: #535862;
        --auth-muted-light: #535862;
        --auth-current-dark: #c0c4cc;
        --auth-current-light: #414651;
        --auth-input-dark: #21242f;
        --auth-input-light: #e9eaeb;
        --auth-input-border-dark: rgba(255, 255, 255, 0.1);
        --auth-input-border-light: #d5d7da;
        --auth-input-text-dark: #ffffff;
        --auth-input-text-light: #181d27;
        --auth-placeholder: #717680;
        --auth-primary: #f10039;
        --auth-primary-end: #8b0021;
        --auth-primary-border: #b86e9f;
        --auth-dot-idle-dark: rgba(255, 255, 255, 0.18);
        --auth-dot-idle-light: rgba(0, 0, 0, 0.14);
        --auth-shadow-card-light: 0 4px 32px rgba(0, 0, 0, 0.08);
        --auth-shadow-button: 0 1px 1px rgba(0, 0, 0, 0.16), 0 0 1px #b7b7b7, 0 4px 12px rgba(116, 116, 116, 0.24);
        --auth-font: "Vazirmatn", "Yekan Bakh FaNum VF", YekanBakh, sans-serif;
        background: var(--auth-bg-dark);
        color: var(--auth-text-dark);
        font-family: var(--auth-font);
        min-height: calc(100vh - 80px);
        overflow: hidden;
        padding: 32px 0 40px;
        position: relative;
    }

    body.light-mode .auth-stage,
    body.light-mode .login-page {
        background: var(--auth-bg-light);
        color: var(--auth-text-light);
    }

    .auth-stage__desktop-artwork {
        inset: 0 auto 0 0;
        pointer-events: none;
        position: absolute;
        width: min(55vw, 900px);
    }

    .auth-stage__desktop-hero {
        height: min(74vh, 737px);
        left: 0;
        max-width: 100%;
        object-fit: cover;
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        width: 100%;
    }

    .auth-stage__desktop-glow,
    .auth-stage__glow {
        background: radial-gradient(circle, rgba(241, 0, 57, 0.22) 0%, rgba(241, 0, 57, 0.12) 28%, rgba(241, 0, 57, 0) 68%);
        border-radius: 50%;
        filter: blur(10px);
        pointer-events: none;
        position: absolute;
    }

    .auth-stage__desktop-glow {
        bottom: -320px;
        height: 709px;
        left: -80px;
        opacity: 0.55;
        width: 709px;
    }

    body.light-mode .auth-stage__desktop-glow,
    body.light-mode .auth-stage__glow {
        opacity: 0.22;
    }

    .auth-stage__desktop-banner {
        border-radius: 8px;
        bottom: 20px;
        box-shadow: -4px 23px 25px rgba(0, 0, 0, 0.18);
        height: auto;
        left: 105px;
        max-width: min(487px, 42vw);
        object-fit: cover;
        position: absolute;
        width: 100%;
    }

    .auth-stage__layout {
        align-items: center;
        display: flex;
        justify-content: flex-end;
        margin: 0 auto;
        max-width: 1440px;
        min-height: calc(100vh - 152px);
        padding: 0 32px;
        position: relative;
        z-index: 1;
    }

    .auth-stage__panel {
        margin-right: 0;
        max-width: 595px;
        padding: 36px 24px;
        width: 100%;
    }

    .auth-stage__stack {
        align-items: center;
        display: flex;
        flex-direction: column;
        gap: 24px;
        width: 100%;
    }

    .auth-stage__stack--narrow {
        gap: 20px;
    }

    .auth-stage__progress {
        display: flex;
        gap: 8px;
        justify-content: center;
    }

    .auth-stage__progress span {
        background: var(--auth-dot-idle-dark);
        border-radius: 999px;
        display: block;
        height: 8px;
        transition: all 0.25s ease;
        width: 8px;
    }

    .auth-stage__progress span.is-active {
        background: var(--auth-primary);
        width: 24px;
    }

    body.light-mode .auth-stage__progress span {
        background: var(--auth-dot-idle-light);
    }

    body.light-mode .auth-stage__progress span.is-active {
        background: var(--auth-primary);
    }

    .auth-stage__back {
        align-items: center;
        align-self: flex-end;
        color: #f7f7f7;
        display: inline-flex;
        font-size: 14px;
        gap: 12px;
        justify-content: center;
        line-height: 20px;
        padding: 4px 0;
        text-decoration: none;
        width: 100%;
        margin: auto;
    }

    .auth-stage__back:hover { opacity: 0.8; text-decoration: none; }

    body.light-mode .auth-stage__back { color: #414651; }

    .auth-stage__back-icon {
        align-items: center;
        color: inherit;
        display: inline-flex;
        font-size: 18px;
        justify-content: center;
        line-height: 1;
    }

    .auth-stage__card {
        align-items: center;
        background: transparent;
        border-radius: 32px;
        display: flex;
        flex-direction: column;
        gap: 24px;
        width: 100%;
    }

    .auth-stage__card--surface {
        background: var(--auth-surface-dark);
        border: 1px solid var(--auth-border-dark);
        backdrop-filter: blur(14px);
        padding: 32px 86px;
    }

    body.light-mode .auth-stage__card--surface {
        background: var(--auth-surface-light);
        border-color: var(--auth-border-light);
        box-shadow: var(--auth-shadow-card-light);
    }

    .auth-stage__title {
        color: var(--auth-text-dark);
        font-size: 30px;
        font-weight: 600;
        line-height: 46px;
        margin: 0;
        text-align: center;
    }

    body.light-mode .auth-stage__title {
        color: var(--auth-text-light);
    }

    .auth-stage__subtitle {
        color: var(--auth-muted-dark);
        font-size: 14px;
        line-height: 20px;
        margin: 0;
        max-width: 392px;
        text-align: center;
    }

    body.light-mode .auth-stage__subtitle {
        color: var(--auth-muted-light);
    }

    .auth-stage__form {
        display: flex;
        flex-direction: column;
        gap: 24px;
        width: 100%;
    }

    .auth-stage__field {
        width: 100%;
    }

    .auth-stage__input,
    .auth-stage__otp-digit {
        background: var(--auth-input-dark);
        border: 1.5px solid var(--auth-input-border-dark);
        border-radius: 12px;
        color: var(--auth-input-text-dark);
        font-family: inherit;
        font-size: 14px;
        line-height: 20px;
        outline: none;
        padding: 12px 20px;
        text-align: right;
        transition: border-color 0.2s ease, background-color 0.2s ease;
        width: 100%;
    }

    .auth-stage__input::placeholder,
    .auth-stage__otp-digit::placeholder {
        color: var(--auth-placeholder);
    }

    body.light-mode .auth-stage__input,
    body.light-mode .auth-stage__otp-digit {
        background: var(--auth-input-light);
        border-color: var(--auth-input-border-light);
        color: var(--auth-input-text-light);
    }

    .auth-stage__input.is-invalid,
    .auth-stage__otp-box.is-invalid {
        border-color: var(--auth-primary) !important;
    }

    .auth-stage__feedback {
        color: var(--auth-primary);
        display: block;
        font-size: 12px;
        line-height: 19px;
        margin-top: 4px;
        text-align: right;
    }

    .auth-stage__submit,
    .auth-stage__secondary {
        align-items: center;
        border-radius: 12px;
        cursor: pointer;
        display: inline-flex;
        font-family: inherit;
        font-size: 16px;
        font-weight: 600;
        gap: 8px;
        height: 44px;
        justify-content: center;
        width: 100%;
    }

    .auth-stage__submit {
        background: linear-gradient(180deg, var(--auth-primary) 0%, var(--auth-primary-end) 100%);
        border: 2px solid var(--auth-primary-border);
        box-shadow: var(--auth-shadow-button);
        color: #fff;
    }

    .auth-stage__submit:hover {
        opacity: 0.9;
    }

    .auth-stage__secondary {
        background: transparent;
        border: 0;
        color: var(--auth-text-dark);
        text-decoration: none;
    }

    body.light-mode .auth-stage__secondary {
        color: var(--auth-text-light);
    }

    .auth-stage__secondary:hover { text-decoration: none; }

    .auth-stage__forgot {
        align-items: center;
        border-radius: 8px;
        color: var(--auth-text-dark);
        display: flex;
        font-size: 12px;
        font-weight: 600;
        height: 32px;
        justify-content: center;
        line-height: 18px;
        overflow: hidden;
        padding: 0 12px;
        width: 100%;
    }

    body.light-mode .auth-stage__forgot { color: var(--auth-text-light); }
    .auth-stage__forgot:hover { opacity: 0.8; text-decoration: none; }

    .auth-stage__toggle-link {
        color: inherit;
        text-align: center;
    }

    .auth-stage__toggle-link em {
        color: var(--auth-muted-dark);
        display: block;
        font-style: normal;
        font-size: 13px;
        line-height: 18px;
        margin-bottom: 2px;
    }

    body.light-mode .auth-stage__toggle-link em {
        color: var(--auth-muted-light);
    }

    .auth-stage__otp-meta {
        align-items: flex-start;
        display: flex;
        gap: 12px;
        justify-content: space-between;
        width: 100%;
    }

    .auth-stage__otp-text,
    .auth-stage__otp-actions {
        color: var(--auth-muted-dark);
        font-size: 14px;
        line-height: 20px;
    }

    body.light-mode .auth-stage__otp-text,
    body.light-mode .auth-stage__otp-actions {
        color: var(--auth-muted-light);
    }

    .auth-stage__otp-text ins {
        color: inherit;
        direction: ltr;
        display: inline-flex;
        text-decoration: none;
    }

    .auth-stage__otp-actions {
        display: flex;
        flex-direction: column;
        gap: 6px;
        text-align: left;
    }

    .auth-stage__otp-actions a {
        color: #98a2b3;
        text-decoration: none;
    }

    .auth-stage__otp-actions .time {
        color: var(--auth-primary);
        direction: ltr;
        display: inline-flex;
        font-style: normal;
        justify-content: flex-start;
    }

    .auth-stage__otp-row {
        direction: ltr;
        display: flex;
        gap: 14px;
        width: 100%;
    }

    .auth-stage__otp-box {
        align-items: center;
        background: var(--auth-input-dark);
        border: 1.5px solid var(--auth-input-border-dark);
        border-radius: 12px;
        display: flex;
        flex: 1 1 0;
        height: 56px;
        justify-content: center;
        transition: border-color 0.2s ease, background-color 0.2s ease;
    }

    body.light-mode .auth-stage__otp-box {
        background: var(--auth-input-light);
        border-color: var(--auth-input-border-light);
    }

    .auth-stage__otp-box.is-filled {
        border-color: var(--auth-primary);
    }

    body.light-mode .auth-stage__otp-box.is-filled {
        background: #e9eaeb;
    }

    .auth-stage__otp-digit {
        background: transparent;
        border: 0;
        font-size: 24px;
        font-weight: 700;
        padding: 0;
        text-align: center;
    }

    .auth-stage__captcha {
        align-items: flex-start;
        display: flex;
        flex-direction: column;
        gap: 12px;
        width: 100%;
    }

    .auth-stage__captcha-label {
        font-size: 14px;
        font-weight: 600;
        line-height: 20px;
        margin: 0;
    }

    .auth-stage__captcha-row {
        align-items: center;
        display: flex;
        gap: 12px;
        justify-content: space-between;
        width: 100%;
    }

    .auth-stage__captcha-art {
        background: #fff;
        border-radius: 12px;
        min-height: 46px;
        overflow: hidden;
        padding: 6px 12px;
    }

    .auth-stage__captcha-reload {
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid var(--auth-border-dark);
        border-radius: 12px;
        color: var(--auth-text-dark);
        cursor: pointer;
        font-size: 20px;
        height: 44px;
        min-width: 44px;
    }

    body.light-mode .auth-stage__captcha-reload {
        background: #f5f5f5;
        border-color: var(--auth-border-light);
        color: var(--auth-text-light);
    }

    .auth-stage__modal-overlay {
        align-items: center;
        background: rgba(10, 11, 13, 0.65);
        backdrop-filter: blur(8px);
        display: none;
        inset: 0;
        justify-content: center;
        position: fixed;
        z-index: 500;
    }

    .auth-stage__modal-overlay.is-open {
        display: flex;
    }

    .auth-stage__modal {
        background: rgba(10, 11, 13, 1);
        border: 0;
        border-radius: 24px;
        overflow: hidden;
        width: min(516px, calc(100% - 48px));
    }

    body.light-mode .auth-stage__modal {
        background: rgba(255, 255, 255, 0.92);
        border-color: var(--auth-border-light);
        box-shadow: var(--auth-shadow-card-light);
    }

    .auth-stage__modal-head {
        display: flex;
        justify-content: flex-start;
        padding: 8px;
    }

    .auth-stage__modal-close {
        align-items: center;
        background: transparent;
        border: 0;
        border-radius: 8px;
        cursor: pointer;
        display: inline-flex;
        height: 44px;
        justify-content: center;
        /*margin-right: auto;*/
        padding: 10px;
        width: 44px;
    }

    .auth-stage__modal-close img {
        display: block;
        flex: 0 0 24px;
        height: 24px;
        width: 24px;
    }

    .auth-stage__modal-close:hover {
        opacity: 0.85;
    }

    .auth-stage__modal-body {
        align-items: center;
        display: flex;
        flex-direction: column;
        gap: 24px;
        padding: 24px;
    }

    .auth-stage__modal-icon {
        align-items: center;
        background: rgba(255, 255, 255, 0.05);
        border-radius: 50%;
        display: flex;
        height: 48px;
        justify-content: center;
        width: 48px;
    }

    body.light-mode .auth-stage__modal-icon {
        background: #f5f5f5;
    }

    .auth-stage__modal-icon img {
        display: block;
        flex: 0 0 24px;
        height: 24px;
        width: 24px;
    }

    .auth-stage__modal-title {
        color: var(--auth-text-dark);
        font-size: 16px;
        font-weight: 600;
        line-height: 24px;
        margin: 0;
        text-align: center;
    }

    body.light-mode .auth-stage__modal-title {
        color: var(--auth-text-light);
    }

    .auth-stage__modal-copy {
        color: var(--auth-muted-dark);
        font-size: 14px;
        line-height: 20px;
        margin: 0;
        text-align: center;
    }

    body.light-mode .auth-stage__modal-copy {
        color: var(--auth-muted-light);
    }

    .auth-stage__password-wrap {
        position: relative;
        width: 100%;
    }

    .auth-stage__password-toggle {
        align-items: center;
        background: transparent;
        border: 0;
        color: #98a2b3;
        cursor: pointer;
        display: inline-flex;
        font-size: 18px;
        inset: 0 auto 0 16px;
        justify-content: center;
        position: absolute;
    }

    .auth-stage__password-wrap:has(.auth-stage__feedback) .auth-stage__password-toggle {
        bottom: 23px;
    }

    .auth-stage__password-toggle.is-active .icon-eye-off::before {
        content: "\e98a";
    }

    @media (max-width: 1199px) {
        .auth-stage__desktop-artwork {
            display: none;
        }

        .auth-stage__layout {
            justify-content: center;
            min-height: calc(100vh - 128px);
            padding: 0 20px;
        }

        .auth-stage__panel {
            max-width: 640px;
            padding: 24px 0;
        }
    }

    @media (max-width: 767px) {
        .auth-stage {
            min-height: calc(100vh - 56px);
            padding: 16px 0 32px;
        }

        .auth-stage__layout {
            align-items: flex-start;
            min-height: auto;
            padding: 0 12px;
        }

        .auth-stage__panel {
            max-width: none;
            padding: 0;
        }

        .auth-stage__card--surface {
            background: transparent;
            border: 0;
            border-radius: 0;
            box-shadow: none;
            padding: 0;
        }

        .auth-stage__stack {
            gap: 24px;
            padding-top: 28px;
        }

        .auth-stage__back {
            align-self: flex-start;
            justify-content: start;
        }

        .auth-stage__title {
            font-size: 24px;
            line-height: 32px;
            max-width: 100%;
            padding: 0 24px;
        }

        .auth-stage__subtitle {
            max-width: 100%;
            padding: 0 8px;
        }

        .auth-stage__otp-meta {
            flex-direction: column;
        }
    }
</style>
