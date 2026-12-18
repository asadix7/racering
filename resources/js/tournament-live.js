/**
 * Live updates for the public tournament page.
 * The server broadcasts "competition.updated" with the changed sections on the
 * public channel competition.{id}; we refetch the page and swap only those panes.
 * Usage: window.initCompetitionLive({ id })
 */
(function () {
    var PANES = {
        bracket: 'apps-b',
        results: 'apps-b2',
        ranking: 'rankingTab',
        awards: 'apps-b1',
        announcements: 'apps-b3',
        logs: 'apps-b4'
    };
    var TAB_FOR_PANE = {};
    Object.keys(PANES).forEach(function (k) { TAB_FOR_PANE[PANES[k]] = k; });

    window.initCompetitionLive = function (cfg) {
        if (!cfg || !cfg.id || !window.atoritRealtime || window.__competitionLive) {
            return;
        }

        var queued = {};
        var timer = null;
        var busy = false;

        function pane(doc, name) {
            return doc.querySelector('[data-tabc="' + name + '"]');
        }

        function refresh() {
            var sections = Object.keys(queued);
            queued = {};
            if (!sections.length) { return; }
            if (busy) {
                sections.forEach(function (s) { queued[s] = true; });
                return;
            }
            busy = true;

            fetch(window.location.pathname + window.location.search, {
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then(function (r) { return r.ok ? r.text() : Promise.reject(r.status); })
                .then(function (html) {
                    var doc = new DOMParser().parseFromString(html, 'text/html');
                    sections.forEach(function (section) {
                        var name = PANES[section];
                        if (!name) { return; }
                        var live = pane(document, name);
                        var fresh = pane(doc, name);
                        if (!live || !fresh) { return; }
                        var scrollers = live.querySelectorAll('*');
                        var tops = [];
                        for (var i = 0; i < scrollers.length; i++) {
                            if (scrollers[i].scrollLeft || scrollers[i].scrollTop) {
                                tops.push([i, scrollers[i].scrollLeft, scrollers[i].scrollTop]);
                            }
                        }
                        var stageIndex = -1;
                        if (section === 'bracket') {
                            // The bracket's mobile stage switcher and desktop dragging come from inline
                            // scripts bound to the container, so rebuild it and re-run them.
                            var buttons = live.querySelectorAll('.competition-bracket-tab__stage-button');
                            for (var b = 0; b < buttons.length; b++) {
                                if (buttons[b].classList.contains('is-active')) { stageIndex = b; }
                            }
                            fresh.className = live.className;
                            // Tabs are hidden with an inline display:none, which the fetched
                            // pane lacks; without this the bracket shows above every tab.
                            fresh.style.display = live.style.display;
                            live.parentNode.replaceChild(fresh, live);
                            live = fresh;
                            fresh = null;
                            Array.prototype.forEach.call(doc.querySelectorAll('script'), function (old) {
                                if (!/stageSwitchInitialized|bracketDragInit/.test(old.textContent)) { return; }
                                var run = document.createElement('script');
                                run.textContent = old.textContent;
                                document.body.appendChild(run);
                                document.body.removeChild(run);
                            });
                            var newButtons = live.querySelectorAll('.competition-bracket-tab__stage-button');
                            if (stageIndex > -1 && newButtons[stageIndex]) { newButtons[stageIndex].click(); }
                        } else {
                            live.innerHTML = fresh.innerHTML;
                        }
                        var after = live.querySelectorAll('*');
                        tops.forEach(function (t) {
                            if (after[t[0]]) {
                                after[t[0]].scrollLeft = t[1];
                                after[t[0]].scrollTop = t[2];
                            }
                        });
                        document.dispatchEvent(new CustomEvent('competition:section-updated', { detail: { section: section, pane: live } }));
                    });
                })
                .catch(function () { /* stay silent; next event retries */ })
                .then(function () {
                    busy = false;
                    if (Object.keys(queued).length) { schedule(); }
                });
        }

        function schedule() {
            clearTimeout(timer);
            timer = setTimeout(refresh, 800);
        }

        try {
            var pusher = window.atoritRealtime.get();
            if (!pusher) return;
            var channel = pusher.subscribe('competition.' + cfg.id);
            channel.bind('competition.updated', function (data) {
                ((data && data.sections) || []).forEach(function (s) { queued[s] = true; });
                schedule();
            });
            var subscribed = false;
            channel.bind('pusher:subscription_succeeded', function () {
                if (subscribed) {
                    Object.keys(PANES).forEach(function (section) { queued[section] = true; });
                    schedule();
                }
                subscribed = true;
            });
            window.__competitionLive = pusher;
        } catch (e) { /* realtime is optional */ }
    };
})();
