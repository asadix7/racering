$(function () {
    if (window.__matchActionChecked) return;
    window.__matchActionChecked = true;
    window.__matchPopupDone = window.__matchPopupDone || $.Deferred();
    const done = () => window.__matchPopupDone.resolve();
    // the matches page opens its own popup when it was asked to
    if (['time', 'result'].includes(new URLSearchParams(location.search).get('open'))) return;

    const csrf = $('meta[name="csrf-token"]').attr('content');
    const esc = v => $('<div>').text(v == null ? '' : v).html();
    const toast = (ok, msg) => { if (typeof showDashToast === 'function' && msg) showDashToast(ok ? 'success' : 'error', msg); };
    

    $.get(atoritGlobalConfig.routes['dashboard.matches.pendingTimeOffer'], function (res) {
        if (!res || !res.ok) return done();
        let kind = null, o = null;
        const order = [['resultOffer', 'result-offer'], ['organizerResultTask', 'organizer-result-task'], ['resultTask', 'result-task'], ['offer', 'time-offer'], ['organizerTask', 'organizer-time-task'], ['timeTask', 'time-task']];
        for (const [field, name] of order) {
            const item = res[field];
            if (!item) continue;
            // the matches page already has the result button on every row
            if (name === 'result-task' && location.pathname.indexOf('/dashboard/matches') === 0) continue;
            kind = name; o = item;
            break;
        }
        if (!o) return done();

        const opp = o.opponent || {};
        const players = o.host ? `<div class="mt-box"><div class="mt-offer"><span class="mt-offer__label">بازیکنان</span><span class="mt-offer__when"><strong>${esc(o.host)} - ${esc(o.guest)}</strong></span></div></div>` : '';
        const oppInner = `<img class="mt-avatar" src="${esc(opp.avatar)}" alt="" onerror="this.src='/assets/img/default.jpg'"><strong>${esc(opp.name)}</strong>`;
        const opponent = !opp.name ? '' : `<div class="mt-opponent">
                <span class="mt-opponent__role"><i class="mt-opponent__icon" aria-hidden="true"></i>${esc(opp.role)}</span>
                ${opp.url ? `<a class="mt-opponent__player" href="${esc(opp.url)}">${oppInner}</a>` : `<span class="mt-opponent__player">${oppInner}</span>`}
            </div>`;
        const comp = `<a href="${esc(o.competition.url)}">${esc(o.competition.title)}</a>`;
        const more = o.count > 1 ? `<p class="mt-lead">${esc(o.count - 1)} بازی دیگر هم منتظر شما است.</p>` : '';

        let title, body;
        if (kind === 'time-offer') {
            title = 'پیشنهاد زمان بازی';
            body = `<p class="mt-lead">حریف شما زمان زیر را برای شروع بازی ${comp} پیشنهاد داده است.</p>${opponent}
                <div class="mt-box">
                    <div class="mt-offer"><span class="mt-offer__label"><i class="mt-offer__icon" aria-hidden="true"></i>پیشنهاد حریف</span>
                        <span class="mt-offer__when"><strong>${esc(o.proposal.long)}</strong><span class="mt-pill mt-pill--lg">${esc(o.proposal.time)}</span></span></div>
                    <a class="mt-btn mt-btn--glass mt-btn--edit" href="${esc(o.matchesUrl)}">${o.canPropose ? 'پیشنهاد زمان دیگر' : 'درخواست تعیین زمان توسط برگزارکننده'}</a>
                </div>
                <button type="button" class="mt-btn mt-btn--success mt-btn--tick" data-respond="time" data-decision="accept">تایید زمان پیشنهادی</button>`;
        } else if (kind === 'result-offer') {
            title = 'تایید نتیجه بازی';
            body = `<p class="mt-lead">حریف شما نتیجه بازی ${comp} را ثبت کرده است. اگر درست است تایید کنید، در غیر این صورت اعتراض ثبت کنید.</p>${opponent}
                <div class="mt-box"><div class="mt-offer"><span class="mt-offer__label">نتیجه ثبت‌شده</span>
                    <span class="mt-offer__when"><strong>${esc(o.hostScore)} - ${esc(o.guestScore)}</strong></span></div></div>
                <button type="button" class="mt-btn mt-btn--success mt-btn--tick" data-respond="result" data-decision="accept">تایید نتیجه</button>
                <button type="button" class="mt-btn mt-btn--danger" data-respond="result" data-decision="reject">رد نتیجه و ثبت اعتراض</button>`;
        } else if (kind === 'organizer-time-task' || kind === 'organizer-result-task') {
            const side = p => {
                const inner = `<img class="mt-avatar" src="${esc(p.avatar)}" alt="" onerror="this.src='/assets/img/default.jpg'"><strong>${esc(p.name)}</strong>`;
                return p.url ? `<a class="mt-opponent__player" href="${esc(p.url)}">${inner}</a>` : `<span class="mt-opponent__player">${inner}</span>`;
            };
            const roles = ['میزبان', 'میهمان'];
            const playerRows = (o.players || []).map((p, i) => `<div class="mt-opponent">
                <span class="mt-opponent__role"><i class="mt-opponent__icon" aria-hidden="true"></i>${roles[i]}</span>${side(p)}</div>`).join('');
            const isResult = kind === 'organizer-result-task';
            title = isResult ? 'ثبت نتیجه بازی توسط شما' : 'تعیین زمان بازی توسط شما';
            const leads = {
                referred: `بازیکنان بازی ${comp} در تعیین زمان به توافق نرسیدند و تعیین زمان به شما ارجاع شده است.`,
                disagreed: `مهلت این مرحله رو به پایان است و بازیکنان بازی ${comp} روی زمان پیشنهادی توافق نکرده‌اند.`,
                none: `مهلت این مرحله رو به پایان است و هیچ‌یک از بازیکنان بازی ${comp} زمانی پیشنهاد نداده‌اند.`,
                unconfirmed: `مهلت این مرحله رو به پایان است و زمان بازی ${comp} هنوز نهایی نشده است.`
            };
            const lead = isResult
                ? `مهلت این مرحله تمام شده و هیچ‌یک از بازیکنان نتیجه بازی ${comp} را ثبت نکرده‌اند. نتیجه بازی را ثبت کنید.`
                : `${leads[o.reason] || leads.unconfirmed} زمان بازی را تعیین کنید.`;
            body = `<p class="mt-lead">${lead}</p>${playerRows || players}${more}
                <a class="mt-btn mt-btn--success mt-btn--tick" href="${esc(o.matchesUrl)}">${isResult ? 'ثبت نتیجه' : 'تعیین زمان'}</a>`;
        } else if (kind === 'time-task') {
            title = 'تعیین زمان بازی';
            body = `<p class="mt-lead">زمان شروع بازی ${comp} هنوز مشخص نشده است. زمان مناسب خود را پیشنهاد دهید.</p>${opponent}${more}
                <a class="mt-btn mt-btn--success mt-btn--tick" href="${esc(o.matchesUrl)}">تعیین زمان</a>`;
        } else {
            title = 'ثبت نتیجه بازی';
            body = `<p class="mt-lead">زمان بازی ${comp} گذشته و هنوز نتیجه‌ای ثبت نشده است. نتیجه را ثبت کنید.</p>${opponent}${more}
                <a class="mt-btn mt-btn--success mt-btn--tick" href="${esc(o.matchesUrl)}">ثبت نتیجه</a>`;
        }

        const $overlay = $(`<div class="support-modal-overlay mt-overlay" aria-hidden="false">
            <div class="support-modal mt-modal" role="dialog" aria-modal="true" aria-labelledby="mt-offer-title">
                <div class="support-modal__header">
                    <h2 class="support-modal__title" id="mt-offer-title">${title}</h2>
                    <button type="button" class="support-modal__close" data-offer-close aria-label="بستن"></button>
                </div>
                <div class="support-modal__body mt-modal__body">${body}</div>
            </div></div>`).appendTo('body');

        function close() {
            $overlay.removeClass('show');
            setTimeout(() => { $overlay.remove(); if (!$('.support-modal-overlay.show').length) $('body').removeClass('support-modal-open'); done(); }, 200);
        }
        $overlay.on('click', '[data-offer-close]', () => close());
        // following the link must not leave the popup waiting on the next page
                $overlay.on('mousedown', e => { if (e.target === $overlay[0]) close(); });

        $overlay.on('click', '[data-respond]', function () {
            const $btn = $(this);
            $overlay.find('[data-respond]').prop('disabled', true);
            $.post(atoritGlobalConfig.routes['dashboard.matches.respond'], {
                _token: csrf, kind: $btn.data('respond'), decision: $btn.data('decision'), match_id: o.matchId, type: o.type
            }).done(function (r) {
                toast(r.ok, r.msg);
                if (!r.ok) { $overlay.find('[data-respond]').prop('disabled', false); return; }
                if (r.redirect) { location.href = r.redirect; return; }
                close();
            }).fail(function () {
                toast(false, 'مشکلی پیش آمد');
                $overlay.find('[data-respond]').prop('disabled', false);
            });
        });

        $overlay.addClass('is-visible');
        $('body').addClass('support-modal-open');
        requestAnimationFrame(() => $overlay.addClass('show'));
    }).fail(done);
});
