<script>
(() => {
    const root = document.querySelector('.h2h');
    const art = root.dataset.art;
    const icons = @json(asset('assets/img/icons')) + '/';
    const fa = number => number == null ? '—' : Number(number).toLocaleString('fa-IR');
    const escapeText = value => String(value ?? '').replace(/[&<>"']/g, character => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    })[character]);
    const colors = ['purple', 'red', 'blue'];
    const players = @json($cards);
    const stats = @json($stats);
    const pairs = @json($pairs);
    const searchUrl = @json(route('dashboard.head-to-head.players'));
    const tabs = ['نمای کلی','آمار مسابقه','بازی ها','تقابل رو در رو','عملکرد اخیر','افتخارات'];
    const rankNames = {1: 'قهرمانی', 2: 'مقام دوم', 3: 'مقام سوم'};
    const selected = players.map(player => ({id: String(player.id), label: player.name + ' (@' + player.username + ')'}));
    let activeTab = 0;
    const picker = root.querySelector('dialog');
    const form = picker.querySelector('form');
    const fieldsBox = root.querySelector('.h2h-fields');
    const icon = (file, description = '') => `<img src="${art}${file}" alt="${description}">`;
    const fallbackAvatar = @json(asset('assets/img/default.jpg'));
    root.addEventListener('error', event => {
        const image = event.target;
        if (image.matches?.('img[data-player-avatar]') && image.src !== fallbackAvatar) {
            image.src = fallbackAvatar;
        }
    }, true);
    const portrait = player => `<img data-player-avatar src="${escapeText(player.avatar)}" alt="${escapeText(player.name)}">`;
    const avatar = player => `<span class="h2h-avatar">${portrait(player)}</span>`;
    const template = id => document.getElementById(id).innerHTML;

    /* ---------- lineup ---------- */
    const addCard = () => `<div class="h2h-add">${icon('add-player.svg')}<p>برای مقایسه همزمان بازیکن دیگری اضافه کنید</p><button class="h2h-primary" data-edit="${selected.length}">${icon('plus.svg')}افزودن بازیکن</button></div>`;
    const flag = player => player.country_code === 'IR' ? `<span class="h2h-flag">${icon('flag-ir.svg')}</span>` : '';
    const stars = rating => {
        // ratings are 0.5-5 averages: round to the nearest half star instead of dropping the fraction
        const halves = Math.max(0, Math.min(10, Math.round((rating || 0) * 2)));
        return Array.from({length: 5}, (_, i) => {
            const filled = halves - i * 2;
            if (filled >= 2) return icon('star-on.svg');
            return filled === 1 ? `<span class="h2h-star-half">${icon('star-off.svg')}${icon('star-on.svg')}</span>` : icon('star-off.svg');
        }).join('');
    };
    const card = (player, index) => `<article class="h2h-player h2h-${colors[index]}">
        <div class="h2h-tools"><button data-remove="${index}" aria-label="حذف ${escapeText(player.name)}">${icon('close.svg')}</button><button data-edit="${index}" aria-label="تغییر ${escapeText(player.name)}">${icon('replace.svg')}</button></div>
        <div class="h2h-hex"><div class="h2h-hex-frame">${portrait(player)}</div><img class="h2h-hex-reflect" src="${icons}dl-rank-reflect.svg" alt=""></div>
        <div class="h2h-identity">
            <h2><span>${escapeText(player.name)}</span>${player.verified ? icon('verified.svg') : ''}</h2>
            ${player.country ? `<span class="h2h-country">${flag(player)}${escapeText(player.country)}</span>` : ''}
            <div class="h2h-titles"><span class="dl-champion__badge dl-champion__badge--scaled">${template('h2hTplBadgeFirst')}</span>${fa(player.titles)} قهرمانی</div>
            <div class="h2h-rating"><b>${fa(player.rating)}</b><span>${stars(player.rating)}</span></div>
        </div>
        <div class="h2h-facts">
            <span><b>${escapeText(player.city || '—')}</b><i>${icon('fact-game.svg')}شهر</i></span>
            <span><b>${fa(player.age)}</b><i>${icon('fact-puzzle.svg')}سن</i></span>
            <span><b>${fa(player.followers)}</b><i>${icon('fact-puzzle.svg')}دنبال‌کننده</i></span>
        </div>
        ${player.bio ? `<div class="h2h-bio"><p>${escapeText(player.bio)}</p></div>` : ''}
    </article>`;

    /* ---------- result boxes ---------- */
    const section = (name, contents, extra = '') => `<section class="h2h-box ${extra}"><h2>${name}</h2>${contents}</section>`;
    const best = (values, mode) => {
        const target = mode === 'min' ? Math.min(...values) : Math.max(...values);
        return values.filter(v => v === target).length === 1 ? target : null;
    };
    function quickTable(list) {
        const rows = [['تعداد مسابقه', 'max', 'win'], ['برد', 'max', 'win'], ['مساوی', null], ['باخت', 'max', 'lose']];
        const data = list.map(p => { const {W, D, L} = stats[p.id]; return [W + D + L, W, D, L]; });
        const columns = `style="--cols:${list.length}"`;
        return `<div class="h2h-quick" ${columns}><div class="h2h-quick-head"><span></span>${list.map(p => avatar(p)).join('')}</div>${rows.map(([label, mode, tone], i) => {
            const winner = mode ? best(data.map(d => d[i]), mode) : null;
            return `<div class="h2h-quick-row"><span class="h2h-quick-label">${label}</span>${data.map(d => `<span class="${winner !== null && d[i] === winner ? 'is-' + tone : ''}">${fa(d[i])}</span>`).join('')}</div>`;
        }).join('')}</div>`;
    }
    function rankTable(list) {
        const labels = [['flag.svg', 'رنکینگ کشوری'], ['world.svg', 'رنکینگ استانی']];
        return `<div class="h2h-rank" style="--cols:${list.length}">
            <div class="h2h-rank-labels"><span class="h2h-rank-gap"></span>${labels.map(([file, label]) => `<span>${icon(file)}${label}</span>`).join('')}</div>
            ${list.map((p, index) => `<div class="h2h-rank-col"><span class="h2h-rank-avatar">${avatar(p)}</span><div class="h2h-panel h2h-${colors[index]}">${[0, 1].map(i => `<span>${p.ranks[i] == null ? '—' : '<bdi>#' + fa(p.ranks[i]) + '</bdi>'}</span>`).join('')}</div></div>`).join('')}
        </div>`;
    }
    function awardCard(player, award) {
        const place = award.place;
        const badge = place === 2
            ? `<span class="dl-champion__badge" aria-hidden="true"><img class="l-bg th-d" src="${icons}dl-rank-badge-bg.svg" alt=""><img class="l-bg th-l" src="${icons}dl-rank-badge-bg-light.svg" alt="">` +
              [['l-ribbon','ribbon'],['l-shade','shade'],['l-star','star'],['l-mask','mask'],['l-dot','dot'],['l-line','line']].map(([cls, name]) => `<span class="l ${cls}"><img src="${icons}dl-rank-badge-${name}.svg" alt=""></span>`).join('') + '</span>'
            : `<span class="dl-champion__badge dl-champion__badge--scaled">${template(place === 1 ? 'h2hTplBadgeFirst' : 'h2hTplBadgeThird')}</span>`;
        const game = `<p class="dl-champion__game">${escapeText(award.game)}</p>`;
        const name = `<a class="dl-champion__name" href="${escapeText(award.url)}">${escapeText(award.title)}</a>`;
        const divider = '<div class="dl-champion__divider"></div>';
        const info = place === 1 ? game + name + divider : game + divider + name;
        return `<article class="dl-champion dl-champion--${place}">
            <div class="dl-champion__cover"><img src="${escapeText(award.thumbnail)}" alt="" loading="lazy" onerror="this.style.display='none'"></div>
            <div class="dl-champion__hex"><div class="dl-champion__hex-frame"><img data-player-avatar src="${escapeText(player.avatar)}" alt="${escapeText(player.name)}"></div><img class="dl-champion__hex-reflect" src="${icons}dl-rank-reflect.svg" alt=""></div>
            ${place === 1 ? `<div class="dl-champion__crown">${template('h2hTplCrown')}</div>` : ''}${place === 3 ? `<div class="dl-champion__medal">${template('h2hTplMedalThird')}</div>` : ''}
            <div class="dl-champion__body"><div class="dl-champion__head">${badge}<h5 class="dl-champion__title">${rankNames[place] || 'مقام ' + fa(place)}</h5></div>${info}</div>
            <div class="dl-champion__rank"><span>رتبه</span><strong>${fa(place)}</strong><span>از ${fa(award.participants)} شرکت کننده</span></div>
            <div class="dl-champion__actions"><a class="dl-champion__results" href="${escapeText(award.url)}#results">مشاهده نتایج</a></div>
        </article>`;
    }
    function results(list) {
        const quick = section('مقایسه سریع', quickTable(list));
        const record = list.flatMap((p, i) => list.slice(i + 1).map((q, k) => {
            const meeting = pairs[p.id]?.[q.id] || {};
            if (!(meeting.W || meeting.D || meeting.L)) {
                return `<div class="h2h-record h2h-record--empty">${avatar(p)}<span>این دو بازیکن هنوز رو در رو بازی نکرده‌اند</span>${avatar(q)}</div>`;
            }
            return `<div class="h2h-record"><span class="h2h-record-side">${avatar(p)}<b class="is-first">${fa(meeting.W || 0)}</b><em>برد</em></span><span class="h2h-record-side"><b class="is-draw">${fa(meeting.D || 0)}</b><em>مساوی</em></span><span class="h2h-record-side">${avatar(q)}<b class="is-second">${fa(meeting.L || 0)}</b><em>برد</em></span></div>`;
        })).join('');
        const history = section('سابقه تقابل رو در رو', record);
        const resultLabels = {W: 'برد', L: 'باخت', D: 'مساوی'};
        const recentRows = list.map((p, index) => {
            const badges = stats[p.id].recent.map(v => `<b class="result-${v}" title="${resultLabels[v]}">${v}</b>`).join('');
            const outcomes = badges
                ? `<div class="h2h-recent-badges">${badges}</div>`
                : '<span>هنوز مسابقه‌ای ثبت نشده است</span>';
            return `<div class="h2h-recent h2h-${colors[index]}">${avatar(p)}${outcomes}</div>`;
        });
        const recent = section('عملکرد اخیر', '<p>آخرین ۱۰ مسابقه</p>' + recentRows.join('<div class="h2h-divider">VS</div>'));
        const rank = section('رنکینگ', rankTable(list));
        const honors = section('افتخارات', list.map((p, index) => `<div class="h2h-award-head h2h-${colors[index]}">${avatar(p)}<span>${escapeText(p.name)}</span></div>
            <div class="h2h-awards">${p.awards.map(award => awardCard(p, award)).join('') || '<span class="h2h-awards-empty">افتخاری ثبت نشده است</span>'}</div>`).join(''), 'h2h-honors');
        return `<div class="h2h-results"><div>${quick}${history}</div><div>${recent}${rank}</div>${honors}</div>`;
    }
    function render() {
        const cards = players.map(card);
        if (cards.length < 3) cards.push(addCard());
        root.querySelector('.h2h-lineup').innerHTML = cards.map((html, i) => (i ? `<div class="h2h-versus">${icon(i === 1 ? 'versus.png' : 'versus-blue.png')}</div>` : '') + html).join('');
        root.querySelector('.h2h-content').innerHTML = players.length > 1 ? results(players) :
            `<div class="h2h-tabs">${tabs.map((t, i) => `<button data-tab="${i}" aria-pressed="${i === activeTab}">${t}</button>`).join('')}</div><div class="h2h-empty">${icon('empty.svg')}چیزی برای نمایش وجود ندارد.</div>`;
    }

    /* ---------- player picker: each field searches inside itself ---------- */
    const slots = colors.map(() => null);
    let openSlot = -1;
    const fieldHtml = i => `${i ? '<div class="h2h-vs"><span>VS</span></div>' : ''}<div class="h2h-field" data-slot="${i}">
        <label for="h2h-player-${i}">بازیکن ${fa(i + 1)}</label>
        <div class="h2h-combo">
            <input id="h2h-player-${i}" type="text" role="combobox" aria-expanded="false" aria-controls="h2h-list-${i}" aria-autocomplete="list" autocomplete="off" maxlength="100" placeholder="نام کاربری بازیکن">
            ${icon('select-arrow.svg')}
            <ul id="h2h-list-${i}" role="listbox" hidden></ul>
        </div>
    </div>`;
    const slotInput = i => fieldsBox.querySelector(`#h2h-player-${i}`);
    const slotList = i => fieldsBox.querySelector(`#h2h-list-${i}`);
    const requests = colors.map(() => 0);
    const timers = [];

    function setList(i, items, message = '') {
        const list = slotList(i);
        const taken = new Set(slots.filter((s, k) => s && k !== i).map(s => s.id));
        const visible = items.filter(item => !taken.has(String(item.id)));
        list.innerHTML = visible.length
            ? visible.map(item => `<li role="option" data-id="${escapeText(item.id)}" aria-selected="${slots[i]?.id === String(item.id)}">${escapeText(item.label)}</li>`).join('')
            : `<li class="h2h-combo-message" role="presentation">${escapeText(message || 'بازیکنی یافت نشد.')}</li>`;
    }
    function showList(i, open) {
        slotList(i).hidden = !open;
        slotInput(i).setAttribute('aria-expanded', String(open));
        openSlot = open ? i : (openSlot === i ? -1 : openSlot);
    }
    async function findPlayers(i, term) {
        const version = ++requests[i];
        if (term.trim().length < 2) return setList(i, [], 'نام کاربری بازیکن را وارد کنید.');
        setList(i, [], 'در حال جستجو…');
        try {
            const url = new URL(searchUrl);
            url.searchParams.set('q', term.trim());
            const response = await fetch(url, {headers: {Accept: 'application/json'}});
            if (!response.ok) throw new Error();
            const matches = await response.json();
            if (version === requests[i]) setList(i, matches);
        } catch {
            if (version === requests[i]) setList(i, [], 'جستجو انجام نشد. دوباره تلاش کنید.');
        }
    }
    function choose(i, id, label) {
        slots[i] = {id: String(id), label};
        slotInput(i).value = label;
        showList(i, false);
    }
    function closeSlot(i) {
        // leaving a field restores the chosen player's name (or clears a half-typed search)
        slotInput(i).value = slots[i]?.label || '';
        showList(i, false);
    }
    function edit(index) {
        fieldsBox.innerHTML = colors.map((_, i) => fieldHtml(i)).join('');
        colors.forEach((_, i) => {
            slots[i] = selected[i] || null;
            slotInput(i).value = slots[i]?.label || '';
        });
        picker.showModal();
        slotInput(index).focus();
    }
    fieldsBox.addEventListener('focusin', event => {
        const input = event.target.closest('input');
        if (!input) return;
        const i = Number(input.closest('.h2h-field').dataset.slot);
        if (openSlot !== -1 && openSlot !== i) closeSlot(openSlot);
        if (openSlot === i) return;
        showList(i, true);
        input.select();
        findPlayers(i, '');
    });
    fieldsBox.addEventListener('input', event => {
        const i = Number(event.target.closest('.h2h-field').dataset.slot);
        slots[i] = null;
        showList(i, true);
        clearTimeout(timers[i]);
        requests[i]++;
        timers[i] = setTimeout(() => findPlayers(i, event.target.value), 180);
    });
    fieldsBox.addEventListener('keydown', event => {
        const input = event.target.closest('input');
        if (!input) return;
        const i = Number(input.closest('.h2h-field').dataset.slot);
        const list = slotList(i);
        const options = [...list.querySelectorAll('[role=option]')];
        const current = options.findIndex(option => option.classList.contains('is-active'));
        const move = step => {
            if (list.hidden) showList(i, true);
            if (!options.length) return;
            options.forEach(option => option.classList.remove('is-active'));
            const next = options[(current + step + options.length) % options.length];
            next.classList.add('is-active');
            next.scrollIntoView({block: 'nearest'});
        };
        if (event.key === 'ArrowDown') { event.preventDefault(); move(1); }
        else if (event.key === 'ArrowUp') { event.preventDefault(); move(-1); }
        else if (event.key === 'Enter' && !list.hidden) {
            event.preventDefault();
            const active = options[current] || (options.length === 1 ? options[0] : null);
            if (active) choose(i, active.dataset.id, active.textContent);
        } else if (event.key === 'Escape' && !list.hidden) {
            event.preventDefault();
            event.stopPropagation();
            closeSlot(i);
        }
    });
    // mousedown keeps focus in the input so the list does not close before the pick registers
    fieldsBox.addEventListener('mousedown', event => {
        const option = event.target.closest('[role=option]');
        if (option) {
            event.preventDefault();
            choose(Number(option.closest('.h2h-field').dataset.slot), option.dataset.id, option.textContent);
        } else if (event.target.closest('.h2h-combo') && !event.target.closest('input')) {
            event.preventDefault();
            slotInput(Number(event.target.closest('.h2h-field').dataset.slot)).focus();
        }
    });
    picker.addEventListener('mousedown', event => {
        if (openSlot !== -1 && !event.target.closest('.h2h-combo')) closeSlot(openSlot);
    });
    picker.addEventListener('close', () => { openSlot = -1; });

    function compare(ids) {
        const url = new URL(form.action);
        // An explicit empty slot distinguishes clearing the lineup from a first visit.
        (ids.length ? ids : ['']).forEach(id => url.searchParams.append('players[]', id));
        location.assign(url);
    }
    root.addEventListener('click', event => {
        const button = event.target.closest('button');
        if (event.target === picker || button?.hasAttribute('data-close')) picker.close();
        if (!button) return;
        if (button.dataset.edit !== undefined) edit(Number(button.dataset.edit));
        if (button.dataset.remove !== undefined) { compare(selected.filter((_, i) => i !== Number(button.dataset.remove)).map(s => s.id)); }
        if (button.dataset.tab !== undefined) {
            activeTab = Number(button.dataset.tab);
            render();
            root.querySelector(`[data-tab="${activeTab}"]`).focus();
        }
    });
    form.addEventListener('submit', event => {
        event.preventDefault();
        compare(slots.filter(Boolean).map(slot => slot.id));
    });
    render();
})();
</script>
