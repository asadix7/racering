<script>
(() => {
    const root = document.querySelector('.h2h');
    const art = root.dataset.art;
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
    const selected = players.map(player => String(player.id));
    let activeTab = 0;
    const picker = root.querySelector('dialog');
    const form = picker.querySelector('form');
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
    const addCard = () => `<div class="h2h-add">${icon('add-player.svg')}<span>برای مقایسه همزمان بازیکن دیگری اضافه کنید</span><button class="h2h-primary" data-edit="${selected.length}">افزودن بازیکن ＋</button></div>`;
    const card = (player, index) => `<article class="h2h-player h2h-${colors[index]}">
        <div class="h2h-tools"><button data-remove="${index}" aria-label="حذف ${escapeText(player.name)}">${icon('close.svg')}</button><button data-edit="${index}" aria-label="تغییر ${escapeText(player.name)}">${icon('replace.svg')}</button></div>
        <div class="h2h-portrait">${portrait(player)}</div>
        <h2>${escapeText(player.name)} ${player.verified ? icon('verified.svg') : ''}</h2><span>${escapeText(player.country)}</span>
        <strong>🏅 ${fa(player.titles)} قهرمانی</strong><div class="h2h-rating">${fa(player.rating)} <b>★</b></div>
        <div class="h2h-facts"><span><b>${escapeText(player.city || '—')}</b>شهر</span><span><b>${fa(player.age)}</b>سن</span><span><b>${fa(player.followers)}</b>دنبال‌کننده</span></div>
        <p>${escapeText(player.bio)}</p>
    </article>`;
    const section = (name, contents, extra = '') => `<section class="h2h-box ${extra}"><h2>${name}</h2>${contents}</section>`;
    const table = (players, labels, values) => `<table><thead><tr><td></td>${players.map(p => `<th scope="col">${avatar(p)}</th>`).join('')}</tr></thead><tbody>${labels.map((label, i) =>
        `<tr><th scope="row">${label}</th>${players.map(p => `<td>${values(p,i)}</td>`).join('')}</tr>`).join('')}</tbody></table>`;
    function results(players) {
        const quick = section('مقایسه سریع', table(players, ['تعداد مسابقه','برد','مساوی','باخت'], (p,i) => {
            const {W, D, L} = stats[p.id];
            return fa([W+D+L, W, D, L][i]);
        }));
        const record = players.flatMap((p,i) => players.slice(i+1).map(q => {
            const meeting = pairs[p.id]?.[q.id] || {};
            return `<div class="h2h-record"><span>${avatar(p)}<b>${fa(meeting.W || 0)}</b>برد</span><span><b>${fa(meeting.D || 0)}</b>مساوی</span><span>${avatar(q)}<b>${fa(meeting.L || 0)}</b>برد</span></div>`;
        })).join('');
        const history = section('سابقه تقابل رو در رو', record);
        const resultLabels = {W:'برد', L:'باخت', D:'مساوی'};
        const recent = section('عملکرد اخیر', '<p>آخرین ۱۰ مسابقه</p>' + players.map((p,index) => `<div class="h2h-recent h2h-${colors[index]}">${avatar(p)}${stats[p.id].recent.map(v => `<b class="result-${v}" title="${resultLabels[v]}">${v}</b>`).join('') || 'هنوز مسابقه‌ای ثبت نشده است'}</div>`).join('<div class="h2h-divider">VS</div>'));
        const rank = section('رنکینگ', table(players,['رنکینگ جهانی','رنکینگ کشوری'].map((label,i) => icon(i ? 'flag.svg' : 'world.svg') + ' ' + label), (p,i) => p.ranks[i] == null ? '—' : '<bdi>#' + fa(p.ranks[i]) + '</bdi>'));
        const honors = section('افتخارات', players.map((p,index) => `<div class="h2h-award-head h2h-${colors[index]}">${avatar(p)}${escapeText(p.name)}</div>
            <div class="h2h-awards">${p.awards.map(award => `<div>${icon((['cup','gold','silver'][award.place] || 'cup') + '.png')}
                ${escapeText(award.title)} · رتبه ${fa(award.place)}</div>`).join('') || 'افتخاری ثبت نشده است'}</div>`).reverse().join(''), 'h2h-honors');
        return `<div class="h2h-results"><div>${quick}${history}</div><div>${recent}${rank}</div>${honors}</div>`;
    }
    function render() {
        const cards = players.map(card);
        if (cards.length < 3) cards.push(addCard());
        root.querySelector('.h2h-lineup').innerHTML = cards.map((html,i) => (i ? `<div class="h2h-versus">${icon(i===1?'versus.png':'versus-blue.png')}</div>` : '') + html).join('');
        root.querySelector('.h2h-content').innerHTML = players.length > 1 ? results(players) :
            `<div class="h2h-tabs">${tabs.map((t,i) => `<button data-tab="${i}" aria-pressed="${i===activeTab}">${t}</button>`).join('')}</div><div class="h2h-empty">${icon('empty.svg')}چیزی برای نمایش وجود ندارد.</div>`;
    }
    function refreshOptions() {
        const fields = [...form.querySelectorAll('select')];
        fields.forEach(field => [...field.options].forEach(option => {
            option.disabled = option.value !== '' && fields.some(other => other !== field && other.value === option.value);
        }));
    }
    const search = form.querySelector('input[type="search"]');
    const status = form.querySelector('[data-search-status]');
    const playerOptions = players.map(p => ({id:String(p.id), label:p.name + ' (@' + p.username + ')'}));
    let requestNumber = 0;
    let timer;

    async function findPlayers() {
        const version = ++requestNumber;
        status.textContent = 'در حال جستجو…';
        try {
            const url = new URL(searchUrl);
            url.searchParams.set('q', search.value.trim());
            const response = await fetch(url, {headers:{Accept:'application/json'}});
            if (!response.ok) throw new Error();
            const matches = await response.json();
            if (version !== requestNumber) return;
            const fields = [...form.querySelectorAll('select')];
            const options = new Map();
            fields.forEach(field => {
                if (field.value) options.set(field.value, field.selectedOptions[0].text);
            });
            matches.forEach(p => options.set(String(p.id), p.label));
            fields.forEach(field => {
                const value = field.value;
                field.replaceChildren(new Option('انتخاب کنید', ''));
                options.forEach((label,id) => field.add(new Option(label, id)));
                field.value = value;
            });
            refreshOptions();
            status.textContent = matches.length ? '' : 'بازیکنی یافت نشد.';
        } catch {
            if (version === requestNumber) status.textContent = 'جستجو انجام نشد. دوباره تلاش کنید.';
        }
    }
    function edit(index) {
        search.value = '';
        root.querySelector('.h2h-fields').innerHTML = colors.map((_,i) => `${i?'<div class="h2h-divider">VS</div>':''}<label>بازیکن ${fa(i+1)}<select><option value="">انتخاب کنید</option></select></label>`).join('');
        form.querySelectorAll('select').forEach((field,i) => {
            playerOptions.forEach(p => field.add(new Option(p.label, p.id)));
            field.value = selected[i] || '';
        });
        refreshOptions();
        picker.showModal();
        form.querySelectorAll('select')[index].focus();
        findPlayers();
    }
    search.addEventListener('input', () => {
        requestNumber++;
        clearTimeout(timer);
        timer = setTimeout(findPlayers, 180);
    });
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
        if (button.dataset.remove !== undefined) { compare(selected.filter((_,i) => i !== Number(button.dataset.remove))); }
        if (button.dataset.tab !== undefined) {
            activeTab = Number(button.dataset.tab);
            render();
            root.querySelector(`[data-tab="${activeTab}"]`).focus();
        }
    });
    form.addEventListener('change', refreshOptions);
    form.addEventListener('submit', event => {
        event.preventDefault();
        compare([...form.querySelectorAll('select')].map(field => field.value).filter(Boolean));
    });
    render();
})();
</script>
