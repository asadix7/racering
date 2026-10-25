{{-- Modals for the finance pages: open/close, OTP boxes, resend countdown, amount fields --}}
<script>
    window.FinModal = {
        open: function ($modal) {
            $modal.addClass('is-visible').attr('aria-hidden', 'false');
            $('body').addClass('support-modal-open');
            requestAnimationFrame(function () { $modal.addClass('show'); });
            $modal.find('.wlt-otp__box, .wlt-input').first().trigger('focus');
        },

        close: function ($modal) {
            $modal.removeClass('show').attr('aria-hidden', 'true');
            setTimeout(function () {
                $modal.removeClass('is-visible');
                $('body').removeClass('support-modal-open');
            }, 200);
        },

        // "۱۲۳,۴۵۶" → 123456
        digits: function (value) {
            return parseInt(String(value).replace(/[۰-۹]/g, function (d) { return d.charCodeAt(0) - 1776; }).replace(/[^0-9]/g, ''), 10) || 0;
        }
    };

    $(function () {
        $(document).on('click', '[data-fin-modal]', function () {
            FinModal.open($($(this).data('fin-modal')));
        });

        $('.wlt-modal').on('click', '[data-close]', function () { FinModal.close($(this).closest('.wlt-modal')); })
            .on('mousedown', function (e) { if (e.target === this) FinModal.close($(this)); });
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape') FinModal.close($('.wlt-modal.is-visible'));
        });

        // amount inputs: show thousands separators, post plain digits
        $('[data-amount-form]').each(function () {
            var $input = $(this).find('input[name=requestAmount]');
            $input.on('input', function () {
                var value = FinModal.digits(this.value);
                this.value = value ? value.toLocaleString('en-US') : '';
            });
            $(this).on('submit', function () {
                $input.val(FinModal.digits($input.val()));
            });
        });

        // OTP boxes → single `otp` value
        $('[data-otp]').each(function () {
            var $wrap = $(this);
            var $boxes = $wrap.find('.wlt-otp__box');
            var $hidden = $wrap.find('input[name=otp]');

            function sync() {
                $hidden.val($boxes.map(function () { return this.value; }).get().join(''));
            }

            $boxes.on('input', function () {
                this.value = this.value.replace(/\D/g, '').slice(-1);
                sync();
                if (this.value) $boxes.eq($boxes.index(this) + 1).trigger('focus');
            }).on('keydown', function (e) {
                if (e.key === 'Backspace' && !this.value) $boxes.eq($boxes.index(this) - 1).trigger('focus');
            }).on('paste', function (e) {
                var text = (e.originalEvent.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '');
                if (!text) return;
                e.preventDefault();
                $boxes.each(function (i) { this.value = text[i] || ''; });
                sync();
            });
        });

        // "۰۱:۲۶ مانده تا دریافت مجدد کد", then a resend link
        $('[data-countdown]').each(function () {
            var $timer = $(this);
            var $text = $timer.find('[data-countdown-text]');
            var left = parseInt($timer.data('countdown'), 10) || 0;

            function pad(n) { return (n < 10 ? '0' : '') + n; }

            function tick() {
                if (left <= 0) {
                    $text.prop('hidden', true);
                    $timer.find('.wlt-modal__resend').prop('hidden', false);
                    return;
                }
                $text.text((pad(Math.floor(left / 60)) + ':' + pad(left % 60)).replace(/\d/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; }) + ' مانده تا دریافت مجدد کد');
                left--;
                setTimeout(tick, 1000);
            }

            tick();
        });
    });
</script>
