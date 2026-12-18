(function () {
            var wrap    = document.getElementById('bpSelect');
            var trigger = wrap && wrap.querySelector('.bp-select__trigger');
            var menu    = document.getElementById('bpSelectMenu');
            var label   = wrap && wrap.querySelector('.bp-select__label');
            if (!wrap || !trigger || !menu) return;

            function open()  { wrap.classList.add('is-open');  trigger.setAttribute('aria-expanded', 'true'); }
            function close() { wrap.classList.remove('is-open'); trigger.setAttribute('aria-expanded', 'false'); }
            function toggle() { wrap.classList.contains('is-open') ? close() : open(); }

            trigger.addEventListener('click', function (e) { e.stopPropagation(); toggle(); });

            menu.addEventListener('click', function (e) {
                var opt = e.target.closest('.bp-select__option');
                if (!opt) return;
                var slug = opt.dataset.slug;

                // update label & active state
                label.textContent = opt.dataset.label;
                menu.querySelectorAll('.bp-select__option').forEach(function (o) { o.classList.remove('is-active'); });
                opt.classList.add('is-active');
                close();

                // fire existing tab system
                var tab = document.querySelector('.tip__tab-title[data-tab="' + slug + '"][data-parent="best-players"]');
                if (tab) tab.click();
            });

            document.addEventListener('click', function (e) {
                if (!wrap.contains(e.target)) close();
            });
        })();
