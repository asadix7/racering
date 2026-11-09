<script>
    $(function () {
        const $root = $('[data-mgt]');
        if (!$root.length) return;
        const toast = (type, msg) => (typeof showDashToast === 'function' ? showDashToast(type, msg) : alert(msg));
        const fa = (n) => Number(n).toLocaleString('fa-IR');
        const esc = (s) => $('<div>').text(s == null ? '' : String(s)).html();
        const ordinals = ['صفرم', 'اول', 'دوم', 'سوم', 'چهارم', 'پنجم', 'ششم', 'هفتم', 'هشتم', 'نهم', 'دهم', 'یازدهم', 'دوازدهم', 'سیزدهم', 'چهاردهم', 'پانزدهم', 'شانزدهم', 'هفدهم', 'هجدهم', 'نوزدهم', 'بیستم'];
        const panes = ['manage', 'matches', 'gallery', 'announcements', 'settings'];
        let map = null;

        // ── Tabs (desktop switch + mobile menu) ─────────────────
        const $menu = $root.find('[data-mgt-menu-list]');
        const $menuBtn = $root.find('[data-mgt-menu]');
        function closeMenu() { $menu.prop('hidden', true); $menuBtn.attr('aria-expanded', 'false'); }

        function showTab(tab, push) {
            if (!panes.includes(tab)) tab = 'manage';
            $root.attr('data-active', tab);
            $root.find('.mgt-tabs__item').each(function () {
                const on = $(this).data('mgt-tab') === tab;
                $(this).toggleClass('is-active', on).attr('aria-selected', on ? 'true' : 'false');
            });
            $menu.find('[data-mgt-tab]').each(function () { $(this).toggleClass('is-active', $(this).data('mgt-tab') === tab); });
            $root.find('[data-mgt-pane]').each(function () {
                const on = $(this).data('mgt-pane') === tab;
                $(this).toggleClass('is-active', on).prop('hidden', !on);
            });
            if (push && history.replaceState) history.replaceState(null, '', '#' + tab);
            if (tab === 'settings') initMap();
        }
        $root.on('click', '[data-mgt-tab]', function () { showTab($(this).data('mgt-tab'), true); closeMenu(); });
        $menuBtn.on('click', function (e) {
            e.stopPropagation();
            const open = $menu.prop('hidden');
            $menu.prop('hidden', !open);
            $menuBtn.attr('aria-expanded', open ? 'true' : 'false');
        });
        $(document).on('click', (e) => { if (!$(e.target).closest('[data-mgt-menu-list]').length) closeMenu(); });
        $(document).on('keydown', (e) => { if (e.key === 'Escape') closeMenu(); });

        // #manage · #matches(?id=…) · #gallery · #announcements · #settings
        const hash = window.location.hash.replace('#', '');
        const [hashTab, hashQuery] = hash.split('?');
        const qs = new URLSearchParams(window.location.search);
        const openTimeMatch = qs.get('open') === 'time' ? qs.get('matchId') : null;
        showTab(openTimeMatch ? 'matches' : (hashTab || 'manage'), false);
        // arriving from the "set the match time" popup: open that match's time picker right away
        if (openTimeMatch) {
            setTimeout(() => $(`.match-item[data-id="${openTimeMatch}"] .set-time:not(.disabled)`).first().trigger('click'), 500);
        }
        if (hashTab === 'matches' && hashQuery && hashQuery.indexOf('id=') === 0) {
            setTimeout(() => $(`[data-id="${hashQuery.slice(3)}"]`).trigger('click'), 400);
        }

        // ── Client pagination + status filter (participants, match tables) ──
        function pageTable($table, perPage) {
            const per = perPage || Number($table.data('mgt-paged')) || 10;
            const $pager = $table.find('[data-mgt-pager]').first();
            const filter = $table.data('mgt-filter-value') || 'all';
            const $rows = $table.find('.mgt-table__row, .mgt-match').filter(function () {
                return filter === 'all' || $(this).data('status') === filter;
            });
            const pages = Math.max(1, Math.ceil($rows.length / per));
            const n = Math.min(Number($table.data('mgt-page')) || 1, pages);
            $table.find('.mgt-table__row, .mgt-match').hide();
            $rows.each(function (i) { $(this).toggle(i >= (n - 1) * per && i < n * per); });
            $table.find('.mgt-mtable__empty').prop('hidden', !!$rows.length);
            if (typeof dlPagination === 'function') dlPagination($pager, n, per, $rows.length);
        }
        window.mgtInitTables = function ($scope) {
            $scope.find('[data-mgt-paged], [data-mgt-mtable]').each(function () {
                const $table = $(this);
                const per = $table.is('[data-mgt-mtable]') ? 10 : undefined;
                if (!$table.find('.mgt-table__row, .mgt-match').length) return;
                if (!$table.find('.mgt-mtable__empty').length && $table.is('[data-mgt-mtable]')) {
                    $table.find('[data-mgt-pager]').before('<p class="mgt-empty mgt-mtable__empty" hidden>مسابقه ای با این وضعیت وجود ندارد</p>');
                }
                $table.off('.mgtPage')
                    .on('click.mgtPage', '[data-mgt-pager] [data-page]:not(.disabled):not(.active)', function () {
                        $table.data('mgt-page', Number($(this).data('page')));
                        pageTable($table, per);
                    })
                    .on('click.mgtPage', '[data-mgt-filter]', function () {
                        $(this).addClass('is-active').siblings().removeClass('is-active');
                        $table.data('mgt-filter-value', $(this).data('mgt-filter')).data('mgt-page', 1);
                        pageTable($table, per);
                    });
                pageTable($table, per);
            });
        };
        window.mgtInitTables($root);

        // ── Stage / group chips (matches tab) ──
        $root.on('click', '[data-mgt-step]', function () {
            const key = String($(this).data('mgt-step'));
            const $scope = $(this).closest('[data-mgt-steps]');
            $(this).addClass('is-active').attr('aria-pressed', 'true').siblings('[data-mgt-step]').removeClass('is-active').attr('aria-pressed', 'false');
            $scope.find('[data-mgt-step-pane]').each(function () {
                if ($(this).parentsUntil($scope, '[data-mgt-steps]').length) return; // nested stage keeps its own state
                $(this).prop('hidden', String($(this).data('mgt-step-pane')) !== key);
            });
        });

        // ── Inline date picker used by the match / stage time popups ──
        window.mgtInlinePicker = function (popup) {
            const $p = $(popup);
            $p.find('#timePicker').pDatepicker({
                inline: true,
                calendarType: 'persian',
                toolbox: {calendarSwitch: {enabled: true}},
                navigator: {scroll: {enabled: false}},
                maxDate: new persianDate().add('month', 3).valueOf(),
                minDate: new persianDate().add('hour', 1).valueOf(),
                timePicker: {enabled: true, meridian: {enabled: false}, second: {enabled: false}},
                formatter: function (unix) { $p.find('input.pickedTime').val(parseInt(unix / 1000)); },
            });
        };

        // ── Copy / share links ─────────────────────────────────
        function copy(text) {
            const done = () => toast('success', 'لینک کپی شد');
            if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(text).then(done);
            const $t = $('<textarea>').val(text).appendTo('body').trigger('select');
            document.execCommand('copy');
            $t.remove();
            done();
        }
        $(document).on('click', '[data-mgt-copy]', function () { copy(String($(this).data('mgt-copy'))); });
        $root.on('click', '.dl-champion__share', function () { copy($(this).data('url')); });

        // ── Plain textareas are stored as HTML (same as create-tournament) ──
        function textToHtml(text) {
            if (!text || /<\/?[a-z][\s\S]*>/i.test(text)) return text;
            return text.split(/\n{2,}/).map((p) => `<p>${esc(p).replace(/\n/g, '<br>')}</p>`).join('');
        }
        $root.on('submit', 'form[data-mgt-html-fields]', function () {
            $($(this).data('mgt-html-fields')).each(function () { this.value = textToHtml(this.value); });
        });

        // ── Settings form ──────────────────────────────────────
        const $form = $('#mgt-settings');
        if (!$form.length) return;

        function syncToggles() {
            $form.find('[data-ct-toggle-target]').each(function () {
                const key = $(this).data('ct-toggle-target');
                $(this).toggleClass('is-shown', $form.find(`input[data-ct-toggle="${key}"]:checked`).val() === '1');
            });
        }
        $form.on('change', 'input[data-ct-toggle]', function () {
            syncToggles();
            if ($(this).data('ct-toggle') === 'presence') initMap();
        });
        syncToggles();

        function syncEmpty(el) { $(el).toggleClass('is-empty', !$(el).val()); }
        $form.find('.ct-select select').each(function () { syncEmpty(this); }).on('change', function () { syncEmpty(this); });

        function syncPriority() {
            const $p = $form.find('input[name=priority]');
            if (!$p.length) return;
            const goal = $p.filter(':checked').val() !== 'face_to_face_game';
            $('#goal_difference').val(goal ? 1 : 2);
            $('#face_to_face_game').val(goal ? 2 : 1);
        }
        $form.on('change', 'input[name=priority]', syncPriority);
        syncPriority();

        // slug availability (admins only)
        let slugTimer;
        const original = $('#mgt-slug').val();
        $form.on('input', '#mgt-slug', function () {
            const $status = $form.find('[data-mgt-slug-status]').removeClass('is-ok is-bad');
            clearTimeout(slugTimer);
            if (!this.value || this.value === original) { $status.text(''); return; }
            $status.text('در حال بررسی ...');
            slugTimer = setTimeout(() => {
                $.get(@json(route('dashboard.competitions.ajaxForm')), {action: 'check_slug', slug: this.value}, (res) => {
                    $('#mgt-slug').val(res.slug);
                    $status.toggleClass('is-ok', !!res.ok).toggleClass('is-bad', !res.ok)
                        .text(res.ok ? 'تبریک ، آدرس باز است.' : 'آدرس تکراری است.');
                });
            }, 1000);
        });

        // date pickers
        function initPicker(selector) {
            const $input = $(selector);
            if (!$input.length || typeof $input.pDatepicker !== 'function') return;
            const $alt = $form.find(`input[name=${$input.data('alt')}]`);
            const start = Number($alt.val());
            const picker = $input.pDatepicker({
                format: 'HH:mm YYYY/MM/DD',
                initialValue: false,
                calendarType: 'gregorian',
                autoClose: true,
                toolbox: {calendarSwitch: {enabled: true}},
                navigator: {scroll: {enabled: false}},
                minDate: new persianDate().add('hour', 1).valueOf(),
                maxDate: new persianDate().add('month', 3).valueOf(),
                timePicker: {enabled: true, meridian: {enabled: false}, second: {enabled: false}},
                formatter: function (unix) {
                    $alt.val(parseInt(unix / 1000));
                    const p = new persianDate(unix);
                    p.formatPersian = true;
                    return p.format(this.format);
                },
            });
            if (start) {
                picker.setDate(start * 1000);
                $alt.val(start); // keep the stored value even if it is outside the picker range
            }
        }
        initPicker('#mgt-start');
        initPicker('#mgt-deadline');

        // platforms multi select
        const $multi = $form.find('[data-mgt-multi]');
        function syncPlatforms() {
            const names = $multi.find('input:checked').map(function () { return $(this).data('name'); }).get();
            $multi.find('[data-mgt-multi-toggle]').toggleClass('is-empty', !names.length).text(names.length ? names.join('، ') : 'انتخاب کنید');
        }
        $multi.on('change', 'input', syncPlatforms);
        $multi.on('click', '[data-mgt-multi-toggle]', function () {
            const open = !$multi.hasClass('is-open');
            $multi.toggleClass('is-open', open);
            $(this).attr('aria-expanded', open);
        });
        $(document).on('click', (e) => {
            if (!$(e.target).closest('[data-mgt-multi]').length) $multi.removeClass('is-open').find('[data-mgt-multi-toggle]').attr('aria-expanded', false);
        });
        syncPlatforms();

        // province → cities
        function loadCities($province, init) {
            const $city = $($province.data('mgt-province'));
            if (!$province.val()) return;
            $.get(@json(route('api.cities')), {province_id: $province.val()}, (res) => {
                const placeholder = $city.find('option').first().clone().prop('selected', true);
                $city.empty().append(placeholder);
                if (res.ok) res.cities.forEach((c) => $city.append(new Option(c.name, c.id)));
                if (init && $city.data('selected')) $city.val(String($city.data('selected')));
                syncEmpty($city[0]);
            }).fail((xhr) => typeof showError === 'function' && showError(xhr.status));
        }
        $form.find('[data-mgt-province]').each(function () { if ($(this).val()) loadCities($(this), true); })
            .on('change', function () { loadCities($(this), false); });

        // map.ir — built once the in-person section is visible
        function initMap() {
            if (typeof Mapp === 'undefined' || !$('#map').is(':visible')) return;
            if (map) { setTimeout(() => map.map.invalidateSize(), 50); return; }
            const lat = $form.find('input[name=latitude]').val();
            const lng = $form.find('input[name=longitude]').val();
            map = new Mapp({element: '#map', presets: {latlng: {lat, lng}, zoom: 10}, apiKey: @json(config('app.map_api_key'))});
            map.addLayers();
            map.addMarker({name: 'advanced-marker', latlng: {lat, lng}, icon: map.icons.red, popup: false});
            map.map.on('click', function (e) {
                map.addMarker({name: 'advanced-marker', latlng: e.latlng, icon: map.icons.red, popup: false});
                $form.find('input[name=latitude]').val(e.latlng.lat);
                $form.find('input[name=longitude]').val(e.latlng.lng);
            });
            setTimeout(() => map.map.invalidateSize(), 300);
        }
        function flyTo(text, type, province) {
            if (!map) return;
            const body = {text, $select: type};
            if (province) body.$filter = `province eq ${province}`;
            $.ajax({
                url: 'https://map.ir/search/v2/', method: 'POST', data: JSON.stringify(body),
                headers: {'x-api-key': @json(config('app.map_api_key')), 'content-type': 'application/json'},
                success: (d) => { if (d.value && d.value.length) map.map.flyTo([d.value[0].geom.coordinates[1], d.value[0].geom.coordinates[0]], 12); },
            });
        }
        $form.on('change', '#mgt-province', function () { flyTo($(this).find('option:selected').text(), 'province'); });
        $form.on('change', '#mgt-city', function () { flyTo($(this).find('option:selected').text(), 'city', $('#mgt-province option:selected').text()); });
        if ($root.attr('data-active') === 'settings') initMap();

        // awards
        const $awards = $form.find('[data-mgt-awards]');
        const awardsTotal = () => $awards.find('input').get().reduce((t, el) => t + (Number(el.value) || 0), 0);
        $form.on('click', '[data-mgt-add-award]', function () {
            const count = $awards.find('input').length;
            const max = Number($awards.data('max'));
            const maxTotal = Number($awards.data('maxtotal'));
            if (count >= max) return toast('info', `امکان افزودن بیشتر از ${fa(max)} آیتم وجود ندارد`);
            if (awardsTotal() + 1000 > maxTotal) return toast('info', `مجموع جوایز نمی‌تواند بیشتر از ${fa(maxTotal)} تومان باشد`);
            const label = `جایزه نفر ${ordinals[count + 1] || count + 1}`;
            $awards.append(`<input class="ct-input ct-field--432 awards-input" name="awards[${count}]" type="number" step="1000" min="1000" placeholder="${label}" aria-label="${label}">`);
            $awards.find('input').last().trigger('focus');
        });
        $awards.on('focus', 'input', function () { $(this).data('prev', this.value); })
            .on('change', 'input', function () {
                const maxTotal = Number($awards.data('maxtotal'));
                if (awardsTotal() > maxTotal) {
                    toast('info', `مجموع جوایز نمی‌تواند بیشتر از ${fa(maxTotal)} تومان باشد`);
                    this.value = $(this).data('prev') || '';
                }
            });

        // retry chances
        const $chances = $form.find('[data-mgt-chances]');
        $form.on('click', '[data-mgt-add-chance]', function () {
            const count = $chances.find('input').length;
            const max = Number($chances.data('max'));
            if (count >= max) return toast('info', `امکان افزودن بیشتر از ${fa(max)} آیتم وجود ندارد`);
            const label = `هزینه ${count + 1} تلاش مجدد`;
            $chances.append(`<input class="ct-input ct-field--432 chances-input" name="retryChances[${count}]" type="number" step="1000" placeholder="${label}" aria-label="${label}">`);
            $chances.find('input').last().trigger('focus');
        });

        // ── Live refresh of the manage / matches panes (no full page reload) ──
        // Re-reads the current page, swaps the two panes and restores the selected league week.
        const weekKey = 'mgtWeek:' + @json($competition->id);
        const safeStore = {
            get: () => { try { return sessionStorage.getItem(weekKey); } catch (e) { return null; } },
            set: (v) => { try { sessionStorage.setItem(weekKey, v); } catch (e) {} },
        };
        window.mgtRememberWeek = (id) => safeStore.set(String(id));
        window.mgtRefresh = function (done) {
            const activeWeek = $('.mgt-chipcard.is-active').data('id') || safeStore.get();
            $.get(window.location.href.split('#')[0], function (html) {
                const doc = new DOMParser().parseFromString(html, 'text/html');
                ['mgt-pane-manage', 'mgt-pane-matches'].forEach(function (id) {
                    const fresh = doc.getElementById(id);
                    if (fresh) $('#' + id).html(fresh.innerHTML);
                });
                window.mgtInitTables($root);
                if (activeWeek) {
                    const $chip = $root.find(`.mgt-chipcard[data-id="${activeWeek}"]`);
                    if ($chip.length && !$chip.hasClass('is-active')) actions($chip[0]);
                }
                if (typeof done === 'function') done();
            }).fail(function () { window.location.reload(); });
        };

        // re-open the week the organizer was on before a page refresh
        (function restoreWeek() {
            const saved = safeStore.get();
            if (!saved || (hashTab === 'matches' && hashQuery)) return;
            const $chip = $root.find(`.mgt-chipcard[data-id="${saved}"]`);
            if ($chip.length && !$chip.hasClass('is-active')) setTimeout(() => actions($chip[0]), 0);
        })();

        // required fields
        $form.on('submit', function (e) {
            let valid = true;
            $form.find('input[required], select[required]').each(function () {
                const empty = !$(this).val() || String($(this).val()).trim() === '';
                ($(this).closest('.ct-select').length ? $(this).closest('.ct-select') : $(this)).toggleClass('is-invalid', empty);
                if (empty) valid = false;
            });
            if (!valid) {
                e.preventDefault();
                e.stopImmediatePropagation();
                toast('error', 'لطفاً تمام فیلدهای الزامی را پر کنید.');
                return;
            }
            const startAt = Number($form.find('input[name=start_at]').val());
            const deadline = Number($form.find('input[name=registration_deadline]').val());
            if (startAt && deadline && deadline > startAt) {
                e.preventDefault();
                e.stopImmediatePropagation();
                $('#mgt-deadline').closest('.ct-select').addClass('is-invalid');
                toast('error', 'مهلت ثبت نام نباید بعد از زمان شروع مسابقه باشد.');
            }
        });
        $form.on('input change', '.is-invalid input, .is-invalid select, input.is-invalid', function () {
            $(this).removeClass('is-invalid').closest('.ct-select').removeClass('is-invalid');
        });
    });
</script>
