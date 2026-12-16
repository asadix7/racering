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
            $root.find('[data-mgt-section-title]').text(tab === 'manage' ? 'مسابقات' : $root.find(`.mgt-tabs__item[data-mgt-tab="${tab}"]`).text().trim());
            const activeTab = $root.find('.mgt-tabs__item.is-active')[0];
            if (activeTab && activeTab.scrollIntoView) activeTab.scrollIntoView({block: 'nearest', inline: 'center'});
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
        const openAction = ['time', 'result'].includes(qs.get('open')) ? qs.get('open') : null;
        const openMatch = openAction ? qs.get('matchId') : null;
        showTab(openMatch ? 'matches' : (hashTab || 'manage'), false);
        // arriving from the "set the match time / result" popup: open that match's dialog right away
        if (openMatch) {
            setTimeout(() => $(`.match-item[data-id="${openMatch}"] .set-${openAction}:not(.disabled)`).first().trigger('click'), 500);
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
            const $allRows = $table.find('.mgt-table__row, .mgt-match');
            $allRows.each(function () {
                this.hidden = true;
                this.style.setProperty('display', 'none', 'important');
                $(this).addClass('is-mgt-filter-hidden');
            });
            $rows.each(function (i) {
                if (i >= (n - 1) * per && i < n * per) {
                    this.hidden = false;
                    this.style.removeProperty('display');
                    $(this).removeClass('is-mgt-filter-hidden');
                }
            });
            $table.find('.mgt-mtable__empty').prop('hidden', !!$rows.length);
            if (typeof dlPagination === 'function') dlPagination($pager, n, per, $rows.length);
        }
        window.mgtInitTables = function ($scope) {
            $scope.find('[data-mgt-paged], [data-mgt-mtable]').each(function () {
                const $table = $(this);
                const per = $table.is('[data-mgt-mtable]') ? 10 : undefined;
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
        // The chosen group / stage is remembered per scope (sessionStorage) so a page refresh or a live refresh lands on it again
        const stepKey = 'mgtSteps:' + @json($competition->id);
        const stepStore = {
            all: () => { try { return JSON.parse(sessionStorage.getItem(stepKey)) || {}; } catch (e) { return {}; } },
            set: (scope, key) => { try { const all = stepStore.all(); all[scope] = key; sessionStorage.setItem(stepKey, JSON.stringify(all)); } catch (e) {} },
        };
        function activateStep($btn) {
            const key = String($btn.data('mgt-step'));
            const $scope = $btn.closest('[data-mgt-steps]');
            $btn.addClass('is-active').attr('aria-pressed', 'true').siblings('[data-mgt-step]').removeClass('is-active').attr('aria-pressed', 'false');
            $scope.find('[data-mgt-step-pane]').each(function () {
                if ($(this).parentsUntil($scope, '[data-mgt-steps]').length) return; // nested stage keeps its own state
                $(this).prop('hidden', String($(this).data('mgt-step-pane')) !== key);
            });
            return key;
        }
        $root.on('click', '[data-mgt-step]', function () {
            const $scope = $(this).closest('[data-mgt-steps]');
            stepStore.set($root.find('[data-mgt-steps]').index($scope), activateStep($(this)));
        });
        function restoreSteps() {
            const saved = stepStore.all();
            $root.find('[data-mgt-steps]').each(function (i) {
                if (saved[i] == null) return;
                const $btn = $(this).find('[data-mgt-step]').filter(function () { return String($(this).data('mgt-step')) === String(saved[i]); }).first();
                if ($btn.length && !$btn.hasClass('is-active')) activateStep($btn);
            });
        }
        restoreSteps();

        // ── Inline date picker used by the match / stage time popups ──
        window.mgtInlinePicker = function (popup) {
            const $p = $(popup);
            $p.find('#timePicker').pDatepicker({
                inline: true,
                // no preselected value: an untouched picker must not submit the current moment
                initialValue: false,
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

        // glass dropdown replacing the native select popup (select stays as the value store)
        $form.find('.ct-select > select:not(:disabled)').each(function () {
            const $sel = $(this), $box = $sel.parent();
            // edit-tournament also loads the shared select enhancer; mark this control so
            // the shared enhancer does not create a second button/menu for the same select.
            if ($box.data('ctEnhanced')) return;
            $box.data('ctEnhanced', true);
            // Cache-safe fallback: never display the native and custom controls together.
            $sel.attr('aria-hidden', 'true').css({position: 'absolute', inset: 0, opacity: 0, pointerEvents: 'none'});
            const $btn = $('<button type="button" class="ct-select__value" aria-haspopup="listbox" aria-expanded="false"></button>');
            const $menu = $('<div class="ct-select__menu" role="listbox"></div>');
            $box.addClass('is-custom').prepend($btn).append($menu);
            function label() {
                const $o = $sel.find('option:selected');
                const empty = !$sel.val();
                $btn.toggleClass('is-empty', empty).text($o.length ? $o.text() : '');
            }
            function close() { $box.removeClass('is-open'); $btn.attr('aria-expanded', false); }
            $btn.on('click', function () {
                const open = !$box.hasClass('is-open');
                $('.ct-select.is-open').not($box).removeClass('is-open').children('.ct-select__value').attr('aria-expanded', false);
                if (open) {
                    $menu.empty();
                    $sel.find('option').each(function () {
                        $('<div class="ct-select__option" role="option"></div>')
                            .text($(this).text()).attr('data-value', this.value)
                            .toggleClass('is-selected', this.selected && !!this.value)
                            .toggleClass('is-disabled', this.disabled)
                            .toggleClass('is-placeholder', !this.value)
                            .appendTo($menu);
                    });
                }
                $box.toggleClass('is-open', open);
                $btn.attr('aria-expanded', open);
            });
            $menu.on('click', '.ct-select__option:not(.is-disabled)', function () {
                $sel.val($(this).attr('data-value')).trigger('change');
                close();
            });
            $sel.on('change', label);
            new MutationObserver(label).observe(this, {childList: true});
            label();
        });
        $(document).on('click', (e) => {
            if (!$(e.target).closest('.ct-select.is-custom').length) $('.ct-select.is-open').removeClass('is-open').children('.ct-select__value').attr('aria-expanded', false);
        }).on('keydown', (e) => { if (e.key === 'Escape') $('.ct-select.is-open').removeClass('is-open'); });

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
                calendarType: 'persian',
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
        // admin changed the game: load that game's platforms
        $form.on('change', '#mgt-game', function () {
            $.get(@json(route('dashboard.competitions.ajaxForm')), {action: 'consoles', game_id: $(this).val()}, (res) => {
                const $menu = $multi.find('.ct-multi__menu').empty();
                if (!res.ok || !res.consoles.length) {
                    $menu.append('<div class="ct-multi__empty">پلتفرمی برای این بازی ثبت نشده است</div>');
                } else {
                    res.consoles.forEach((c) => {
                        $('<label class="ct-multi__option" role="option"></label>')
                            .append($('<input type="checkbox" name="platforms[]">').val(c.id).attr('data-name', c.name))
                            .append(document.createTextNode(' ' + c.name))
                            .appendTo($menu);
                    });
                }
                syncPlatforms();
            }).fail((xhr) => typeof showError === 'function' && showError(xhr.status));
        });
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
            const capacity = Number($form.find('[name=capacity]').val()) || Infinity;
            const max = Math.min(Number($awards.data('max')), capacity);
            const maxTotal = Number($awards.data('maxtotal'));
            if (count >= max) return toast('error', capacity < Number($awards.data('max')) ? `تعداد برندگان جوایز نمی‌تواند بیشتر از تعداد شرکت‌کنندگان (${fa(capacity)} نفر) باشد` : `امکان افزودن بیشتر از ${fa(max)} آیتم وجود ندارد`);
            if (awardsTotal() + 1000 > maxTotal) return toast('error', `مجموع جوایز نمی‌تواند بیشتر از ${fa(maxTotal)} تومان باشد`);
            const label = `جایزه نفر ${ordinals[count + 1] || count + 1}`;
            $awards.append(`<input class="ct-input ct-field--432 awards-input" name="awards[${count}]" type="number" step="1000" min="1000" placeholder="${label}" aria-label="${label}">`);
            $awards.find('input').last().trigger('focus');
        });
        // fewer participants than prize ranks: drop the extra ranks
        $form.on('change', '[name=capacity]', function () {
            const cap = Number($(this).val()) || 0;
            const $inputs = $awards.find('input');
            if (!cap || $inputs.length <= cap) return;
            $inputs.slice(Math.max(cap, 1)).remove();
            toast('error', `تعداد برندگان جوایز نمی‌تواند بیشتر از تعداد شرکت‌کنندگان (${fa(cap)} نفر) باشد`);
        });
        $awards.on('focus', 'input', function () { $(this).data('prev', this.value); })
            .on('change', 'input', function () {
                const maxTotal = Number($awards.data('maxtotal'));
                if (awardsTotal() > maxTotal) {
                    toast('error', `مجموع جوایز نمی‌تواند بیشتر از ${fa(maxTotal)} تومان باشد`);
                    this.value = $(this).data('prev') || '';
                }
            });

        // retry chances
        const $chances = $form.find('[data-mgt-chances]');
        $form.on('click', '[data-mgt-add-chance]', function () {
            const count = $chances.find('input').length;
            const max = Number($chances.data('max'));
            if (count >= max) return toast('error', `امکان افزودن بیشتر از ${fa(max)} آیتم وجود ندارد`);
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
        window.mgtRefresh = function (done, onFail) {
            const activeWeek = $('.mgt-chipcard.is-active').data('id') || safeStore.get();
            $.ajax({url: window.location.href.split('#')[0], cache: false}).done(function (html) {
                const doc = new DOMParser().parseFromString(html, 'text/html');
                ['mgt-pane-manage', 'mgt-pane-matches'].forEach(function (id) {
                    const fresh = doc.getElementById(id);
                    if (fresh) $('#' + id).html(fresh.innerHTML);
                });
                // the header (start / cancel buttons) sits outside the panes — sync its enabled state too
                ['.mgt-head__start', '.mgt-head__cancel'].forEach(function (sel) {
                    const fresh = doc.querySelector(sel);
                    if (!fresh) return;
                    $(sel).prop('disabled', fresh.hasAttribute('disabled'));
                    if (fresh.hasAttribute('data-needs-draw')) $(sel).attr('data-needs-draw', '1'); else $(sel).removeAttr('data-needs-draw');
                    if (fresh.hasAttribute('data-blocked')) $(sel).attr('data-blocked', fresh.getAttribute('data-blocked')); else $(sel).removeAttr('data-blocked');
                });
                window.mgtInitTables($root);
                restoreSteps();
                if (activeWeek) {
                    const $chip = $root.find(`.mgt-chipcard[data-id="${activeWeek}"]`);
                    if ($chip.length && !$chip.hasClass('is-active')) actions($chip[0]);
                }
                window.mgtScheduleMatchTimers();
                if (typeof done === 'function') done();
            }).fail(onFail || function () { window.location.reload(); });
        };

        // ── Changes made elsewhere (sign-ups, draw, results) arrive over Pusher ──
        (function watchLiveChanges() {
            const key = @json(config('broadcasting.connections.pusher.key'));
            if (typeof Pusher === 'undefined' || !key) return;
            let timer = null;
            // never swap the panes under an open dialog or a field being edited
            const busy = () => $('#set-time:visible, #set-result:visible, #add-admin:visible, .dash-modal-overlay:visible, .swal2-container:visible').length > 0
                || $(document.activeElement).is('#mgt-pane-manage :input:not(button), #mgt-pane-matches :input:not(button)');
            const schedule = (delay) => {
                clearTimeout(timer);
                timer = setTimeout(() => (busy() ? schedule(3000) : window.mgtRefresh(null, () => {})), delay);
            };
            try {
                new Pusher(key, Object.assign({cluster: @json(config('broadcasting.connections.pusher.options.cluster'))}, @json(config('broadcasting.connections.pusher.client'))))
                    .subscribe('competition.' + @json((int) $competition->id))
                    .bind('competition.updated', (data) => {
                        if (((data && data.sections) || []).some((s) => s !== 'announcements')) schedule(1500);
                    });
            } catch (e) { /* realtime is optional */ }
        })();

        // ── Unlock "set result" by itself when a match time (or the competition start) arrives ──
        const serverOffset = (Number($root.data('now')) * 1000 || Date.now()) - Date.now();
        const compStart = Number($root.data('comp-start')) * 1000 || 0;
        const handledDue = {};
        let compArmed = compStart > Date.now() + serverOffset;
        let matchTimer = null;
        window.mgtScheduleMatchTimers = function () {
            clearTimeout(matchTimer);
            const now = Date.now() + serverOffset;
            let next = compArmed ? compStart : Infinity;
            let due = false;
            if (compArmed && compStart <= now) { compArmed = false; due = true; }
            $root.find('.match-item[data-has-time="1"]').each(function () {
                const $row = $(this);
                if ($row.hasClass('ended') || !$row.find('.set-result.disabled').length) return;
                const at = Number($row.data('start')) * 1000;
                const key = $row.data('id') + ':' + at;
                if (handledDue[key]) return;
                if (at <= now) { handledDue[key] = true; due = true; } else next = Math.min(next, at);
            });
            if (due) return window.mgtRefresh();
            if (next < Infinity) matchTimer = setTimeout(window.mgtScheduleMatchTimers, Math.min(next - now + 1500, 3600000));
        };
        window.mgtScheduleMatchTimers();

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
