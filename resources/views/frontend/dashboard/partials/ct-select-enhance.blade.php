{{-- Replaces the browser's native <select> popup inside .ct-select with a themed list
     (native popups ignore the site font/digits). The real <select> stays in the DOM for submit/validation. --}}
<script>
    $(function () {
        function enhance($wrap) {
            const $sel = $wrap.children('select');
            if (!$sel.length || $sel.prop('disabled') || $wrap.data('ctEnhanced')) return;
            $wrap.data('ctEnhanced', true).addClass('is-custom');

            const $btn = $('<button type="button" class="ct-select__value" aria-haspopup="listbox" aria-expanded="false"></button>');
            const $menu = $('<div class="ct-multi__menu ct-select__menu" role="listbox"></div>');
            $sel.attr({ tabindex: -1, 'aria-hidden': 'true' }).before($btn);
            $wrap.append($menu);
            if ($sel.attr('aria-label')) $btn.attr('aria-label', $sel.attr('aria-label'));

            const label = () => {
                const opt = $sel.find('option:selected');
                const has = !!$sel.val();
                $btn.text(opt.length ? opt.text() : '').toggleClass('is-empty', !has);
            };
            const build = () => {
                $menu.empty();
                $sel.find('option').each(function () {
                    if (this.disabled && !this.value) return; // placeholder
                    $('<div class="ct-select__option" role="option"></div>')
                        .text($(this).text()).attr('data-value', this.value)
                        .toggleClass('is-selected', this.value === $sel.val() && !!this.value)
                        .toggleClass('is-disabled', this.disabled)
                        .appendTo($menu);
                });
            };
            const close = () => { $wrap.removeClass('is-open'); $btn.attr('aria-expanded', false); };
            const open = () => {
                $('.ct-select.is-open').not($wrap).removeClass('is-open');
                build();
                $wrap.addClass('is-open'); $btn.attr('aria-expanded', true);
                const sel = $menu.find('.is-selected')[0];
                if (sel) $menu[0].scrollTop = sel.offsetTop - $menu[0].clientHeight / 2;
            };

            $btn.on('click', () => ($wrap.hasClass('is-open') ? close() : open()));
            $btn.on('keydown', function (e) {
                if (e.key === 'Escape') return close();
                if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                    e.preventDefault();
                    const opts = $sel.find('option').filter(function () { return !this.disabled; });
                    const i = opts.index(opts.filter(':selected'));
                    const n = opts.eq(Math.min(opts.length - 1, Math.max(0, i + (e.key === 'ArrowDown' ? 1 : -1))));
                    if (n.length) { $sel.val(n.val()).trigger('change'); if ($wrap.hasClass('is-open')) build(); }
                }
            });
            $menu.on('click', '.ct-select__option', function (e) {
                e.preventDefault(); // inside a <label>: stop the click being re-dispatched to the toggle button
                if ($(this).hasClass('is-disabled')) return;
                $sel.val($(this).attr('data-value')).trigger('change');
                close(); $btn.trigger('focus');
            });
            $sel.on('change', label);
            new MutationObserver(label).observe($sel[0], { childList: true, subtree: true, attributes: true, attributeFilter: ['selected'] });
            label();
        }

        function run() { $('.ct-select').each(function () { enhance($(this)); }); }
        run();
        // selects added later (e.g. ajax-injected step forms)
        new MutationObserver(run).observe(document.body, { childList: true, subtree: true });
        $(document).on('click', function (e) {
            if (!$(e.target).closest('.ct-select').length) $('.ct-select.is-open').removeClass('is-open').children('.ct-select__value').attr('aria-expanded', false);
        });
    });
</script>
