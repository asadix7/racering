<script type="text/javascript" src="{{ asset('assets/vendor/mapir') }}/js/mapp.env.js"></script>
<script type="text/javascript" src="{{ asset('assets/vendor/mapir') }}/js/mapp.min.js"></script>
<script>
    $(function () {
        const $form = $('#com_form');
        const $modal = $('#ct-publish-modal');
        const first = Number($form.data('step-first'));
        const last = Number($form.data('step-last'));
        const commission = Number($form.data('commission')) || 0;
        const ajaxFormUrl = @json(route('dashboard.competitions.ajaxForm'));
        const citiesUrl = @json(route('api.cities'));
        const icons = {
            next: @json(asset('assets/img/icons/ct-arrow-left.svg')),
            rocket: @json(asset('assets/img/icons/ct-rocket.svg')),
        };
        const ordinals = ['صفرم', 'اول', 'دوم', 'سوم', 'چهارم', 'پنجم', 'ششم', 'هفتم', 'هشتم', 'نهم', 'دهم', 'یازدهم', 'دوازدهم', 'سیزدهم', 'چهاردهم', 'پانزدهم', 'شانزدهم', 'هفدهم', 'هجدهم', 'نوزدهم', 'بیستم'];
        let current = first;
        let map = null;

        const fa = (n) => Number(n).toLocaleString('fa-IR');
        const esc = (s) => $('<div>').text(s == null ? '' : String(s)).html();
        const toast = (type, msg) => (typeof showDashToast === 'function' ? showDashToast(type, msg) : alert(msg));

        // Older drafts and submissions contain HTML; the new form uses plain textareas.
        [['#ct-description', '_description_text'], ['#ct-rules', '_rules_text']].forEach(([selector, original]) => {
            const $field = $(selector);
            const value = $field.val();
            if ($form.find(`[name=${original}]`).val() || !/<\/?[a-z][\s\S]*>/i.test(value)) return;
            const container = document.createElement('div');
            container.innerHTML = value.replace(/<br\s*\/?\s*>/gi, '\n').replace(/<\/(p|div|li|h[1-6])\s*>/gi, '\n\n');
            $field.val(container.textContent.replace(/\n+$/, ''));
        });

        // ── Steps ─────────────────────────────────────────────
        function showStep(step) {
            current = step;
            $form.find('[data-ct-step]').removeClass('is-active').filter(`[data-ct-step="${step}"]`).addClass('is-active');
            $form.find('[data-ct-step-item]').each(function () {
                const n = Number($(this).data('ct-step-item'));
                $(this).toggleClass('is-done', n < step).toggleClass('is-current', n === step);
            });
            $form.find('[data-ct-line]').each(function () {
                $(this).toggleClass('is-done', Number($(this).data('ct-line')) <= step);
            });

            const isReview = step === last;
            $form.find('[data-ct-footer-divider]').prop('hidden', step >= last - 1);
            $form.find('[data-ct-draft-footer]').prop('hidden', !isReview);
            $form.find('[data-ct-prev-icon]').prop('hidden', isReview);
            $form.find('[data-ct-edit-icon]').prop('hidden', !isReview);
            $form.find('[data-ct-prev-label]').text(isReview ? 'ویرایش' : 'مرحله قبل');
            $form.find('[data-ct-next-label]').text(isReview ? 'تایید و انتشار' : 'ادامه');
            $form.find('[data-ct-next-icon]').attr('src', isReview ? icons.rocket : icons.next);

            if (isReview) buildSummary();
            if (step === last - 1) initMap();
            window.scrollTo({top: 0, behavior: 'smooth'});
        }

        function isTeamDraft() {
            return $form.find('[name=is_team]').val() === '1';
        }

        function teamGameEnabled() {
            return $form.find('#ct-game option:selected').attr('data-teams-enabled') === '1';
        }

        function syncTeamSettings() {
            const $mode = $form.find('[name=is_team]');
            if (!$mode.length) return;
            const team = isTeamDraft();
            const enabled = teamGameEnabled();
            // Preserve a restored team draft even if its game is no longer eligible.
            // Never silently convert a team draft into an individual competition.
            $mode.find('option[value=1]').prop('disabled', !enabled && !team);
            const $fields = $form.find('[data-ct-team-field]');
            $fields.prop('hidden', !team).find('input').prop('disabled', !team).prop('required', team);
            if (!team) $fields.find('input').removeClass('is-invalid');
            $form.find('[data-ct-team-availability]').text(enabled
                ? 'این بازی از مسابقات تیمی پشتیبانی می‌کند.'
                : team ? 'بازی انتخاب‌شده برای مسابقات تیمی مجاز نیست. بازی دیگری انتخاب کنید یا نوع مسابقه را تغییر دهید.'
                    : 'برای انتخاب مسابقه تیمی ابتدا یک بازی دارای قابلیت تیمی انتخاب کنید.');
        }

        function validateTeamSettings() {
            if (!isTeamDraft()) return true;
            if (!teamGameEnabled()) {
                toast('error', 'بازی انتخاب‌شده برای مسابقات تیمی مجاز نیست.');
                return false;
            }
            let valid = true;
            $form.find('[data-ct-team-field] input[type=number]').each(function () {
                const value = this.value.trim();
                const number = Number(value);
                const invalid = !/^\d+$/.test(value) || !Number.isInteger(number)
                    || number < Number(this.min) || number > Number(this.max);
                $(this).toggleClass('is-invalid', invalid);
                if (invalid) valid = false;
            });
            if (!valid) {
                toast('error', 'تعداد بازیکنان را با عدد صحیح در محدوده مجاز وارد کنید.');
                return false;
            }
            const deadline = Number($form.find('[name=registration_deadline]').val());
            const start = Number($form.find('[name=start_at]').val());
            if (!Number.isInteger(deadline) || deadline <= Math.floor(Date.now() / 1000)
                || !Number.isInteger(start) || start < deadline) {
                $('#ct-deadline').closest('.ct-select').addClass('is-invalid');
                toast('error', 'مهلت ثبت‌نام تیمی باید در آینده و حداکثر تا زمان شروع مسابقه باشد.');
                return false;
            }
            return true;
        }

        function validateTeamPublication() {
            if (!validateTeamSettings()) return false;
            const nonZero = (selector) => $form.find(selector).toArray().some(el => el.value.trim() !== '' && Number(el.value) !== 0);
            const enabled = (name) => $form.find('input[name="' + name + '"]:checked').val() === '1';
            if (nonZero('.chances-input') ||
                ['hasRetryChances', 'have_restrictions', 'is_private', 'want_send_sms'].some(enabled)) {
                toast('error', 'انتشار تیمی فقط عمومی و بدون تلاش مجدد، پیامک یا محدودیت انفرادی مجاز است. تنظیمات را اصلاح کنید یا پیش‌نویس ذخیره کنید.');
                return false;
            }
            return true;
        }

        $form.on('change', '[name=is_team], #ct-game', syncTeamSettings);
        syncTeamSettings();

        function validateStep(step) {
            let valid = true;
            $form.find(`[data-ct-step="${step}"]`).find('input[required], select[required], textarea[required]').each(function () {
                const $el = $(this);
                const empty = !$el.val() || String($el.val()).trim() === '';
                const $box = $el.closest('.ct-select').length ? $el.closest('.ct-select') : $el;
                $box.toggleClass('is-invalid', empty);
                if (empty) valid = false;
            });
            if (!valid) toast('error', 'لطفاً تمام فیلدهای الزامی را پر کنید.');
            const $stepEl = $form.find(`[data-ct-step="${step}"]`);
            const startAt = Number($form.find('input[name=start_at]').val());
            const deadline = Number($form.find('input[name=registration_deadline]').val());
            const now = Math.floor(Date.now() / 1000);
            if (valid && $stepEl.find('#ct-start, #ct-deadline').length && ((startAt && startAt <= now) || (deadline && deadline <= now))) {
                if (startAt && startAt <= now) $('#ct-start').closest('.ct-select').addClass('is-invalid');
                if (deadline && deadline <= now) $('#ct-deadline').closest('.ct-select').addClass('is-invalid');
                toast('error', 'ساعت و تاریخ مهلت ثبت‌نام و زمان شروع مسابقه باید پس از زمان حال باشند.');
                return false;
            }
            if (valid && startAt && deadline && deadline > startAt) {
                $('#ct-deadline').closest('.ct-select').addClass('is-invalid');
                toast('error', 'مهلت ثبت نام نباید بعد از زمان شروع مسابقه باشد.');
                valid = false;
            }
            if (valid && $stepEl.find('[data-ct-team-settings]').length) valid = validateTeamSettings();
            return valid;
        }

        $form.on('input change', '.is-invalid input, .is-invalid select, input.is-invalid, textarea.is-invalid', function () {
            $(this).removeClass('is-invalid').closest('.ct-select').removeClass('is-invalid');
        });

        $form.on('click', '[data-ct-next]', function () {
            if (current === last) {
                if (isTeamDraft() && !validateTeamPublication()) return;
                if (!$form.find('input[name=Acceptrules]').is(':checked')) {
                    toast('error', 'لطفاً قوانین را مطالعه کرده و بپذیرید.');
                    return;
                }
                openModal();
                return;
            }
            if (validateStep(current)) showStep(current + 1);
        });

        $form.on('click', '[data-ct-prev]', function () {
            if (current === first) {
                window.location.href = $form.find('[data-ct-back]').attr('href'); // back to step 1 (type page)
                return;
            }
            showStep(current === last ? first : current - 1);
        });

        $form.on('click', '[data-ct-back]', function (e) {
            if (current > first) {
                e.preventDefault();
                showStep(current - 1);
            }
        });

        // ── Toggled sections (retry / presence / restrictions) ──
        function syncToggles() {
            $form.find('[data-ct-toggle-target]').each(function () {
                const key = $(this).data('ct-toggle-target');
                const on = $form.find(`input[data-ct-toggle="${key}"]:checked`).val() === '1';
                $(this).toggleClass('is-shown', on);
            });
        }
        $form.on('change', 'input[data-ct-toggle]', function () {
            syncToggles();
            if ($(this).data('ct-toggle') === 'presence') initMap();
        });
        syncToggles();

        // ── Placeholder colour on selects ──
        function syncEmpty(el) { $(el).toggleClass('is-empty', !$(el).val()); }
        $form.find('.ct-select select').each(function () { syncEmpty(this); }).on('change', function () { syncEmpty(this); });

        // ── League / group tie-break priority → hidden weights ──
        function syncPriority() {
            const goal = $form.find('input[name=priority]:checked').val() === 'goal_difference';
            $('#goal_difference').val(goal ? 1 : 2);
            $('#face_to_face_game').val(goal ? 2 : 1);
        }
        $form.on('change', 'input[name=priority]', syncPriority);
        syncPriority();

        // ── Slug availability ──
        let slugTimer;
        $form.on('input', '#ct-slug', function () {
            const $status = $form.find('[data-ct-slug-status]').removeClass('is-ok is-bad');
            clearTimeout(slugTimer);
            if (!this.value) { $status.text(''); return; }
            $status.text('در حال بررسی ...');
            slugTimer = setTimeout(() => {
                $.get(ajaxFormUrl, {action: 'check_slug', slug: this.value}, (res) => {
                    $('#ct-slug').val(res.slug);
                    $status.toggleClass('is-ok', !!res.ok).toggleClass('is-bad', !res.ok)
                        .text(res.ok ? 'تبریک ، آدرس باز است.' : 'آدرس تکراری است.');
                });
            }, 1000);
        });

        // ── Entry price limit ──
        $form.on('input', '#form-game__entry-input', function () {
            const max = Number($(this).data('max'));
            if (max && Number(this.value) > max) {
                toast('error', `حداکثر هزینه ورودی مسابقه ${fa(max)} میباشد`);
                this.value = max;
            }
        });

        // ── Commission ──
        function capacity() {
            const groups = $form.find('input[name=count_of_group]');
            if (groups.length) {
                return (Number(groups.val()) || 0) * (Number($form.find('input[name=count_of_each_group_members]').val()) || 0);
            }
            return Number($form.find('[name=capacity]').val()) || 0;
        }
        function syncCommission() { $('#commission').text(fa(capacity() * commission)); }
        $form.on('change input', '[name=capacity], input[name=count_of_group], input[name=count_of_each_group_members]', syncCommission);
        syncCommission();

        // ── Date pickers ──
        function initPicker(selector) {
            const $input = $(selector);
            if (!$input.length || typeof $input.pDatepicker !== 'function') return;
            const $alt = $form.find(`input[name=${$input.data('alt')}]`);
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
                onSelect: function () { $input.closest('.ct-select').removeClass('is-invalid'); },
            });
            if ($alt.val()) picker.setDate(Number($alt.val()) * 1000);
        }
        initPicker('#ct-start');
        initPicker('#ct-deadline');

        // ── Platforms (multi select) ──
        const $multi = $form.find('[data-ct-multi]');
        const oldPlatforms = $multi.data('old') || [];

        function syncPlatformsLabel() {
            const names = $multi.find('input:checked').map(function () { return $(this).data('name'); }).get();
            $multi.find('[data-ct-multi-toggle]').toggleClass('is-empty', !names.length)
                .text(names.length ? names.join('، ') : 'انتخاب کنید');
        }

        function loadConsoles() {
            const gameId = $('#ct-game').val();
            if (!gameId) return;
            $.get(ajaxFormUrl, {action: 'consoles', game_id: gameId}, (res) => {
                const $menu = $multi.find('[data-ct-multi-menu]').empty();
                if (!res.ok || !res.consoles.length) {
                    $menu.html('<div class="ct-multi__empty">پلتفرمی برای این بازی ثبت نشده است</div>');
                } else {
                    res.consoles.forEach((c) => {
                        const checked = oldPlatforms.includes(Number(c.id)) ? 'checked' : '';
                        $menu.append(`<label class="ct-multi__option" role="option"><input type="checkbox" name="platforms[]" value="${esc(c.id)}" data-name="${esc(c.name)}" ${checked}>${esc(c.name)}</label>`);
                    });
                }
                syncPlatformsLabel();
            }).fail((xhr) => typeof showError === 'function' && showError(xhr.status));
        }

        $form.on('change', '#ct-game', loadConsoles);
        $multi.on('change', 'input', syncPlatformsLabel);
        $multi.on('click', '[data-ct-multi-toggle]', function () {
            const open = !$multi.hasClass('is-open');
            $multi.toggleClass('is-open', open);
            $(this).attr('aria-expanded', open);
        });
        $(document).on('click', function (e) {
            if (!$(e.target).closest('[data-ct-multi]').length) {
                $multi.removeClass('is-open').find('[data-ct-multi-toggle]').attr('aria-expanded', false);
            }
        });
        loadConsoles();

        // ── Province → cities ──
        function loadCities($province, init) {
            const $city = $($province.data('ct-province'));
            if (!$province.val()) return;
            $.get(citiesUrl, {province_id: $province.val()}, (res) => {
                const placeholder = $city.find('option').first().clone().prop('selected', true);
                $city.empty().append(placeholder);
                if (res.ok) res.cities.forEach((c) => $city.append(new Option(c.name, c.id)));
                if (init && $city.data('selected')) $city.val(String($city.data('selected')));
                syncEmpty($city[0]);
            }).fail((xhr) => typeof showError === 'function' && showError(xhr.status));
        }
        $form.find('[data-ct-province]').each(function () {
            if ($(this).val()) loadCities($(this), true);
        }).on('change', function () { loadCities($(this), false); });

        // ── Map (map.ir) — only built once the "حضوری" section is visible ──
        function initMap(retries) {
            retries = retries === undefined ? 5 : retries;
            // Wait for layout: the step / presence section has just been un-hidden.
            requestAnimationFrame(() => setTimeout(() => {
                if (map) { map.map.invalidateSize(); return; }
                if (typeof Mapp === 'undefined' || typeof $.env !== 'function') return;
                const $map = $('#map');
                if (!$map.is(':visible') || !$map.height()) {
                    if (retries > 0 && $form.find('input[name=is_presence]:checked').val() === '1') setTimeout(() => initMap(retries - 1), 200);
                    return;
                }
                let lat = parseFloat($form.find('input[name=latitude]').val());
                let lng = parseFloat($form.find('input[name=longitude]').val());
                if (!isFinite(lat) || !isFinite(lng)) { lat = 35.6997021054039; lng = 51.33811120184514; }
                let instance = null;
                try {
                    instance = new Mapp({element: '#map', presets: {latlng: {lat, lng}, zoom: 12}, apiKey: @json(config('app.map_api_key'))});
                    instance.addLayers();
                    instance.addMarker({name: 'advanced-marker', latlng: {lat, lng}, icon: instance.icons.red, popup: false});
                    instance.map.on('click', function (e) {
                        instance.addMarker({name: 'advanced-marker', latlng: e.latlng, icon: instance.icons.red, popup: false});
                        $form.find('input[name=latitude]').val(e.latlng.lat);
                        $form.find('input[name=longitude]').val(e.latlng.lng);
                    });
                    map = instance;
                    map.map.invalidateSize();
                    setTimeout(() => map && map.map.invalidateSize(), 300);
                } catch (err) {
                    console.error('map.ir init failed', err);
                    if (instance && instance.map && instance.map.remove) { try { instance.map.remove(); } catch (e) {} }
                    $map.empty().removeClass('leaflet-container');
                    map = null; // allow a retry on the next step show / presence toggle
                }
            }, 50));
        }

        function flyTo(text, type, province) {
            if (!map) return;
            const body = {text, $select: type};
            if (province) body.$filter = `province eq ${province}`;
            $.ajax({
                url: 'https://map.ir/search/v2/', method: 'POST', data: JSON.stringify(body),
                headers: {'x-api-key': @json(config('app.map_api_key')), 'content-type': 'application/json'},
                success: (d) => {
                    if (d.value && d.value.length) map.map.flyTo([d.value[0].geom.coordinates[1], d.value[0].geom.coordinates[0]], 12);
                },
            });
        }
        $form.on('change', '#ct-province', function () { flyTo($(this).find('option:selected').text(), 'province'); });
        $form.on('change', '#ct-city', function () { flyTo($(this).find('option:selected').text(), 'city', $('#ct-province option:selected').text()); });

        // ── Awards ──
        const $awards = $form.find('[data-ct-awards]');
        const awardsTotal = () => $awards.find('input').get().reduce((t, el) => t + (Number(el.value) || 0), 0);

        $form.on('click', '[data-ct-add-award]', function () {
            const count = $awards.find('input').length;
            const cap = capacity() || Infinity;
            const max = Math.min(Number($awards.data('max')), cap);
            const maxTotal = Number($awards.data('maxtotal'));
            if (count >= max) return toast('error', cap < Number($awards.data('max')) ? `تعداد برندگان جوایز نمی‌تواند بیشتر از تعداد شرکت‌کنندگان (${fa(cap)} نفر) باشد` : `امکان افزودن بیشتر از ${fa(max)} آیتم وجود ندارد`);
            if (awardsTotal() + 1000 > maxTotal) return toast('error', `مجموع جوایز نمی‌تواند بیشتر از ${fa(maxTotal)} تومان باشد`);
            const label = `جایزه نفر ${ordinals[count + 1] || count + 1}`;
            $awards.append(`<input class="ct-input ct-field--432 awards-input" name="awards[${count}]" type="number" step="1000" min="1000" placeholder="${label}" aria-label="${label}">`);
            $awards.find('input').last().trigger('focus');
        });

        // fewer participants than prize ranks: drop the extra ranks
        $form.on('change', '[name=capacity], input[name=count_of_group], input[name=count_of_each_group_members]', function () {
            const cap = capacity();
            if (!cap) return;
            const $inputs = $awards.find('input');
            if ($inputs.length <= cap) return;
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

        // ── Retry chances ──
        const $chances = $form.find('[data-ct-chances]');
        $form.on('click', '[data-ct-add-chance]', function () {
            const count = $chances.find('input').length;
            const max = Number($chances.data('max'));
            if (count >= max) return toast('error', `امکان افزودن بیشتر از ${fa(max)} آیتم وجود ندارد`);
            const label = `هزینه ${count + 1} تلاش مجدد`;
            $chances.append(`<input class="ct-input ct-field--432 chances-input" name="retryChances[${count}]" type="number" step="1000" placeholder="${label}" aria-label="${label}">`);
            $chances.find('input').last().trigger('focus');
        });

        // ── Review summary (Figma 3752:211302) ──
        function val(name) { return $form.find(`[name="${name}"]`).filter(':not(:radio), :radio:checked').val(); }
        function selectedText(name) {
            const $el = $form.find(`select[name="${name}"]`);
            return $el.val() ? $el.find('option:selected').text() : '';
        }
        function row(key, value) {
            return `<div class="ct-summary__row"><span class="ct-summary__key">${esc(key)}</span><span class="ct-summary__val">${esc(value || 'ندارد')}</span></div>`;
        }
        function tagsRow(key, tags) {
            const html = tags.length ? tags.map((t) => `<span class="ct-summary__tag">${esc(t)}</span>`).join('') : '<span class="ct-summary__tag">ندارد</span>';
            return `<div class="ct-summary__row ct-summary__row--stack"><span class="ct-summary__key">${esc(key)}</span><div class="ct-summary__tags">${html}</div></div>`;
        }
        const yesNo = (v) => (v === '1' ? 'بله' : 'خیر');
        const range = (a, b) => (a || b ? `${a ? fa(a) : '—'} تا ${b ? fa(b) : '—'}` : 'ندارد');

        function buildSummary() {
            const presence = val('is_presence') === '1';
            const restricted = val('have_restrictions') === '1';
            const awards = $awards.find('input').get().map((el, i) => (el.value ? `نفر ${ordinals[i + 1] || i + 1}: ${fa(el.value)} تومان` : null)).filter(Boolean);
            const chances = $chances.find('input').get().map((el, i) => `تلاش ${fa(i + 1)}: ${el.value ? fa(el.value) + ' تومان' : 'ندارد'}`);
            const platforms = $multi.find('input:checked').map(function () { return $(this).data('name'); }).get();
            const entry = val('entry_price');
            const genders = {'0': 'همه', '1': 'مرد', '2': 'زن'};

            let html = row('نام مسابقه', val('title'));
            if ($form.find('[name=is_team]').length) {
                html += row('شیوه شرکت در مسابقه', isTeamDraft() ? 'تیمی' : 'انفرادی');
                if (isTeamDraft()) {
                    html += row('تعداد بازیکنان اصلی', fa(val('team_starter_count')));
                    html += row('تعداد بازیکنان ذخیره', fa(val('team_reserve_count')));
                    html += row('بازپرداخت انصراف تیم', fa(val('team_refund_policy_quote')) + '٪');
                    html += row('ظرفیت مسابقه (تیم)', fa(val('capacity')));
                    html += row('مهلت ثبت‌نام', $('#ct-deadline').val());
                    html += row('وضعیت', 'انتشار تیمی رایگان؛ بدون جایزه نقدی');
                }
            }
            html += row('آدرس', presence ? [selectedText('province'), selectedText('city'), val('address')].filter(Boolean).join('، ') : 'آنلاین');
            if ($awards.length) html += tagsRow('جوایز', awards);
            if ($form.find('[name=entry_price]').length) html += row('هزینه شرکت', entry ? `${fa(entry)} تومان` : 'رایگان');
            html += row('پلتفرم‌ها', platforms.join('، '));
            html += row('زمان شروع', $('#ct-start').val());
            html += row('حضوری است؟', yesNo(val('is_presence')));
            if ($form.find('[name=have_restrictions]').length) html += row('محدودیت دارد؟', yesNo(val('have_restrictions')));
            if (restricted) {
                html += row('استان شرکت کننده', selectedText('restric_province'));
                html += row('شهر شرکت کننده', selectedText('restric_city'));
                html += row('سن شرکت کننده', range(val('min_age'), val('max_age')));
                html += row('رتبه شرکت کننده', range(val('ranking_from'), val('ranking_to')));
                html += row('جنسیت شرکت کننده', genders[val('gender')] || 'همه');
            }
            if ($chances.length && val('hasRetryChances') === '1') html += tagsRow('امکان تلاش مجدد', chances);
            $form.find('[data-ct-summary]').html(html);
        }

        // ── Submit ──
        function textToHtml(text) {
            if (!text || /<\/?[a-z][\s\S]*>/i.test(text)) return text;
            return text.split(/\n{2,}/).map((p) => `<p>${esc(p).replace(/\n/g, '<br>')}</p>`).join('');
        }
        function submit(publish) {
            if (isTeamDraft()) {
                if (!validateTeamSettings()) {
                    showStep(first + 1);
                    return;
                }
                if (publish && !validateTeamPublication()) return;
            }
            $('#set_draft_type').val(publish ? '1' : '0');
            $form.find('[name=_description_text]').val($('#ct-description').val());
            $form.find('[name=_rules_text]').val($('#ct-rules').val());
            ['#ct-description', '#ct-rules'].forEach((id) => $(id).val(textToHtml($(id).val())));
            $form.find('[data-ct-publish], [data-ct-draft], [data-ct-next]').prop('disabled', true);
            $form[0].submit();
        }

        function openModal() {
            $modal.addClass('is-open');
            $('body').addClass('ct-modal-open');
            $modal.find('[data-ct-publish]').trigger('focus');
        }
        function closeModal() {
            $modal.removeClass('is-open');
            $('body').removeClass('ct-modal-open');
        }
        $modal.on('click', '[data-ct-modal-close]', closeModal);
        // capture phase: other dashboard keydown handlers stop propagation before a bubbling listener runs
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && $modal.hasClass('is-open')) closeModal();
        }, true);
        // ── Publish: validate + check the wallet first; a shortfall is paid through the gateway ──
        const $payModal = $('#ct-pay-modal');
        const prepayUrl = @json(route('dashboard.competitions.prepay'));
        const payUrl = @json(route('api.pay'));
        let pay = null;

        function formPayload() {
            $('#set_draft_type').val('1');
            return $form.serializeArray()
                .filter((f) => f.name !== 'description' && f.name !== 'rules')
                .concat([
                    {name: 'description', value: textToHtml($('#ct-description').val())},
                    {name: 'rules', value: textToHtml($('#ct-rules').val())},
                ]);
        }

        function openPayModal(res) {
            const cost = res.cost;
            const line = (label, value, mod) => `<div class="ct-modal__cost${mod ? ' ct-modal__cost--' + mod : ''}"><span>${label}</span><span>${fa(value)} تومان</span></div>`;
            let html = '';
            if (cost.awards) html += line('مجموع جوایز', cost.awards);
            html += line('کارمزد ایجاد مسابقه', cost.commission);
            if (cost.cancellation) html += line('هزینه کنسلی', cost.cancellation);
            html += line('هزینه کل ایجاد مسابقه', cost.total, 'total');
            html += line('موجودی کیف پول شما', res.balance);
            html += line('مبلغ قابل پرداخت', res.shortfall, 'pay');
            $payModal.find('[data-ct-pay-costs]').html(html);
            pay = {token: res.token, amount: res.shortfall};
            $payModal.find('[data-ct-pay-submit]').prop('disabled', false);
            closeModal();
            $payModal.addClass('is-open');
            $('body').addClass('ct-modal-open');
        }

        function closePayModal() {
            $payModal.removeClass('is-open');
            $('body').removeClass('ct-modal-open');
        }

        $payModal.on('click', '[data-ct-pay-close]', closePayModal);
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && $payModal.hasClass('is-open')) closePayModal();
        }, true);

        $modal.on('click', '[data-ct-publish]', function () {
            const $btn = $(this).prop('disabled', true);
            $.ajax({url: prepayUrl, type: 'POST', data: formPayload(), dataType: 'json'})
                .done((res) => {
                    if (isTeamDraft() && Number(res.team_refund_policy_quote) !== Number($form.find('[name=team_refund_policy_quote]').val())) {
                        $btn.prop('disabled', false);
                        closeModal();
                        toast('error', 'سیاست بازپرداخت تغییر کرده است. صفحه را دوباره باز کنید.');
                        return;
                    }
                    if (res.need_payment) {
                        $btn.prop('disabled', false);
                        openPayModal(res);
                    } else {
                        submit(true);
                    }
                })
                .fail((xhr) => {
                    $btn.prop('disabled', false);
                    closeModal();
                    const errors = xhr.responseJSON && xhr.responseJSON.errors;
                    if (xhr.status === 422 && errors) {
                        toast('error', Object.values(errors)[0][0]);
                        showStep(stepForFields(Object.keys(errors)));
                    } else {
                        toast('error', 'مشکلی در بررسی اطلاعات مسابقه رخ داد. لطفا دوباره تلاش کنید.');
                    }
                });
        });

        $payModal.on('click', '[data-ct-pay-submit]', function () {
            if (!pay) return;
            const $btn = $(this).prop('disabled', true);
            $.ajax({
                url: payUrl, type: 'POST', dataType: 'json',
                data: {_token: $form.find('input[name=_token]').val(), amount: pay.amount, data: pay.token},
            }).done((res) => {
                if (res.ok && res.result && res.result.action) {
                    toast('success', 'در حال انتقال به درگاه پرداخت ...');
                    window.location.href = res.result.action;
                } else {
                    $btn.prop('disabled', false);
                    toast('error', res.error || res.msg || 'مشکلی در انتقال به درگاه رخ داد');
                }
            }).fail(() => {
                $btn.prop('disabled', false);
                toast('error', 'مشکلی در انتقال به درگاه رخ داد');
            });
        });

        $form.on('click', '[data-ct-draft]', () => submit(false));

        // The form is only ever sent by submit() (form.submit() fires no "submit" event), so block any stray native submit (Enter key, etc.)
        $form.on('submit', (e) => e.preventDefault());

        // Cancel just leaves the page — nothing is created or saved
        $form.on('click', '.ct-btn--cancel', function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();
            window.location.href = this.href;
        });

        const errorFields = $form.data('error-fields') || [];
        const locationFields = ['address', 'province', 'city', 'latitude', 'longitude', 'is_presence', 'have_restrictions', 'restric_province', 'restric_city', 'min_age', 'max_age', 'ranking_from', 'ranking_to', 'gender'];
        const settingsFields = ['game_id', 'entry_price', 'start_at', 'registration_deadline', 'platforms', 'is_team', 'team_starter_count', 'team_reserve_count', 'team_refund_policy_quote'];
        const infoFields = ['title', 'slug', 'description', 'rules', 'capacity', 'count_of_group', 'count_of_each_group_members', 'count_of_each_group_goNext', 'elimination_mode'];
        function stepForFields(fields) {
            const hasError = (list) => fields.some((field) => list.includes(field.split('.')[0]));
            return hasError(infoFields) ? first : hasError(settingsFields) ? first + 1 :
                hasError(locationFields) ? last - 1 : hasError(['awards', 'retryChances', 'hasRetryChances']) ? first + 2 : last;
        }
        const errorStep = stepForFields(errorFields);
        showStep(errorFields.length ? errorStep : first);
    });
</script>
