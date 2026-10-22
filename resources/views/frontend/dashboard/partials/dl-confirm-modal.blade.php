{{-- Shared confirm modal for dashboard list pages. Usage: window.dlConfirm({ text, icon?, onConfirm }) --}}
<div class="dl-modal-overlay" id="dlConfirmOverlay" aria-hidden="true">
    <div class="dl-modal" role="dialog" aria-modal="true" aria-labelledby="dlConfirmText">
        <div class="dl-modal__head">
            <button type="button" class="dl-modal__close" data-dl-close aria-label="بستن">
                <span class="dl-ico" style="--s:24px;--ico:url('{{ asset('assets/img/icons/dl-modal-x-close.svg') }}')"></span>
            </button>
        </div>
        <div class="dl-modal__body">
            <div class="dl-modal__icon">
                <span class="dl-ico" id="dlConfirmIcon" style="--s:24px;--ico:url('{{ asset('assets/img/icons/dl-modal-info-circle.svg') }}')"></span>
            </div>
            <p class="dl-modal__text" id="dlConfirmText"></p>
            <div class="dl-modal__actions">
                <button type="button" class="dl-btn dl-btn--primary dl-btn--lg" id="dlConfirmYes">بله، مطمئنم</button>
                <button type="button" class="dl-btn dl-btn--glass dl-btn--lg" data-dl-close>خیر</button>
            </div>
        </div>
    </div>
</div>
<script>
    (function () {
        var overlay = document.getElementById('dlConfirmOverlay');
        if (!overlay) return;
        var yes = document.getElementById('dlConfirmYes');
        var textEl = document.getElementById('dlConfirmText');
        var iconEl = document.getElementById('dlConfirmIcon');
        var iconDefault = iconEl.style.getPropertyValue('--ico');
        var onConfirm = null;
        var lastFocus = null;

        function close() {
            overlay.classList.remove('is-visible');
            overlay.setAttribute('aria-hidden', 'true');
            setTimeout(function () { overlay.classList.remove('is-open'); }, 200);
            onConfirm = null;
            if (lastFocus) lastFocus.focus();
        }

        window.dlConfirm = function (opts) {
            lastFocus = document.activeElement;
            textEl.textContent = opts.text || '';
            iconEl.style.setProperty('--ico', opts.icon ? "url('" + opts.icon + "')" : iconDefault);
            onConfirm = opts.onConfirm || null;
            overlay.classList.add('is-open');
            overlay.setAttribute('aria-hidden', 'false');
            requestAnimationFrame(function () { overlay.classList.add('is-visible'); });
            yes.focus();
        };

        overlay.addEventListener('click', function (e) {
            if (e.target === overlay || e.target.closest('[data-dl-close]')) close();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && overlay.classList.contains('is-open')) close();
        });
        yes.addEventListener('click', function () {
            var cb = onConfirm;
            close();
            if (cb) cb();
        });
    })();
</script>
