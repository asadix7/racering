document.addEventListener('DOMContentLoaded', () => {
        const headerConfig = JSON.parse(document.getElementById('atorit-header-config').textContent);
        const openMenuBtn = document.getElementById('openMenuBtn');
        const closeMenuBtn = document.getElementById('closeMenuBtn');
        const mobileSidebar = document.getElementById('mobileSidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        const body = document.body;

        // --- Mobile Menu Toggle ---
        let menuTimer = null;
        let menuOpen = false;
        let priorOverflow = '';
        function toggleMenu(show, restoreFocus = true) {
            if (!mobileSidebar || menuOpen === show) return;
            menuOpen = show;
            clearTimeout(menuTimer);
            openMenuBtn?.setAttribute('aria-expanded', String(show));
            mobileSidebar.setAttribute('aria-hidden', String(!show));
            if (show) {
                priorOverflow = body.style.overflow;
                mobileSidebar.style.visibility = 'visible';
                mobileSidebar.classList.remove('d-none');
                mobileSidebar.classList.add('open');
                sidebarOverlay?.classList.add('open');
                body.style.overflow = 'hidden';
                closeMenuBtn?.focus();
            } else {
                if (restoreFocus && openMenuBtn?.getClientRects().length) openMenuBtn.focus();
                mobileSidebar.classList.remove('open');
                sidebarOverlay?.classList.remove('open');
                menuTimer = setTimeout(() => {
                    mobileSidebar.classList.add('d-none');
                    mobileSidebar.style.visibility = 'hidden';
                }, 300);
                body.style.overflow = priorOverflow;
            }
        }

        if (openMenuBtn) openMenuBtn.addEventListener('click', () => toggleMenu(true));
        if (closeMenuBtn) closeMenuBtn.addEventListener('click', () => toggleMenu(false));
        if (sidebarOverlay) sidebarOverlay.addEventListener('click', () => toggleMenu(false));

        const desktopNavigation = document.getElementById('legacyDesktopNavigation');
        const desktopMenuTrigger = desktopNavigation?.querySelector('summary');
        document.addEventListener('click', event => {
            if (desktopNavigation?.open && !desktopNavigation.contains(event.target)) desktopNavigation.open = false;
        });
        document.addEventListener('keydown', event => {
            if (event.key !== 'Escape') return;
            if (desktopNavigation?.open) {
                desktopNavigation.open = false;
                desktopMenuTrigger?.focus();
            } else if (menuOpen) {
                toggleMenu(false);
            }
        });
        const desktopViewport = window.matchMedia('(min-width:1201px)');
        desktopViewport.addEventListener('change', event => {
            if (event.matches && menuOpen) toggleMenu(false, false);
            if (!event.matches && desktopNavigation) desktopNavigation.open = false;
        });

        // --- Pillar Render Engine Logic ---
        const pillarsContainer = document.getElementById('pillars-container');
        const pillarCount = 18;

        function updatePillars(isDarkMode) {
            if (!pillarsContainer) return;

            pillarsContainer.innerHTML = '';
            for (let i = 0; i < pillarCount; i++) {
                const pillar = document.createElement('div');
                pillar.className = 'pillar';

                if (isDarkMode) {
                    pillar.style.background = 'linear-gradient(268.66deg, rgba(22, 22, 24, 0.4) 1.07%, rgba(0, 0, 0, 0.4) 17.36%, rgba(26, 26, 29, 0.004) 98.79%)';
                } else {
                    pillar.style.background = 'linear-gradient(268.66deg, rgba(234, 234, 237, 0.2) 1.07%, rgba(255, 255, 255, 0.2) 17.36%, rgba(253, 253, 253, 0.002) 98.79%)';
                }
                pillarsContainer.appendChild(pillar);
            }
        }

        // --- Theme Control ---
        const desktopThemeBtns = document.querySelectorAll('#desktopThemeToggle .theme-btn');
        const mobileThemeBtns = document.querySelectorAll('#mobileThemeToggle button');

        function setTheme(theme) {
            const isDarkMode = theme !== 'light';

            if (isDarkMode) {
                body.classList.remove('light-mode');
            } else {
                body.classList.add('light-mode');
            }

            try { localStorage.setItem('site_theme', isDarkMode ? 'dark' : 'light'); } catch (e) { /* Theme persistence is optional. */ }
            document.dispatchEvent(new CustomEvent('themeChanged', { detail: isDarkMode ? 'dark' : 'light' }));

            desktopThemeBtns.forEach(btn => {
                btn.classList.remove('active');
                if (btn.classList.contains(theme)) btn.classList.add('active');
            });

            mobileThemeBtns.forEach(btn => {
                btn.classList.remove('active');
                if (btn.dataset.themeVal === theme || (theme === 'dark' && btn.dataset.themeVal === 'auto')) {
                    btn.classList.add('active');
                }
            });

            document.querySelectorAll('.mobile-theme-asset').forEach(img => {
                const src = isDarkMode ? img.dataset.srcDark : img.dataset.srcLight;
                if (src) img.src = src;
            });

            updatePillars(isDarkMode);
        }

        desktopThemeBtns.forEach(btn => {
            btn.addEventListener('click', (e) => {
                const theme = e.currentTarget.classList.contains('light') ? 'light' : 'dark';
                setTheme(theme);
            });
        });

        mobileThemeBtns.forEach(btn => {
            btn.addEventListener('click', (e) => {
                const themeVal = e.currentTarget.dataset.themeVal;
                const targetTheme = themeVal === 'light' ? 'light' : 'dark';
                setTheme(targetTheme);
            });
        });

        // --- Guest / Authenticated State ---
        function setAuthState(isAuthenticated) {
            body.classList.toggle('authenticated-mode', isAuthenticated);
            body.classList.toggle('guest-mode', !isAuthenticated);
        }

        const loginTriggers = [
            document.getElementById('desktopLoginBtn'),
            document.getElementById('joinTournamentBtn'),
            document.getElementById('createTournamentBtn')
        ];

        loginTriggers.forEach(el => {
            if (!el) return;
            el.addEventListener('click', (e) => {
                e.preventDefault();
                setAuthState(true);
                toggleMenu(false);
            });
        });

        const logoutLink = document.getElementById('sidebarLogoutLink');
        if (logoutLink) {
            logoutLink.addEventListener('click', (e) => {
                e.preventDefault();
                setAuthState(false);
                toggleMenu(false);
            });
        }

        // --- Dropdowns & Submenus ---
        const desktopUserDropdown = document.getElementById('desktopUserDropdown');
        if (desktopUserDropdown) {
            desktopUserDropdown.addEventListener('click', (e) => {
                e.stopPropagation();
                if (typeof closeDesktopNotif === 'function') closeDesktopNotif();
                desktopUserDropdown.classList.toggle('open');
            });
            document.addEventListener('click', (e) => {
                if (desktopUserDropdown.classList.contains('open') &&
                    !desktopUserDropdown.contains(e.target)) {
                    desktopUserDropdown.classList.remove('open');
                }
            });
        }

        // --- Mobile avatar dropdown ---
        const mobileAvatarBtn = document.getElementById('mobileAvatarBtn');
        const mobileUserDropdown = document.getElementById('mobileUserDropdown');
        const usernameToggle = document.getElementById('sidebarUsernameToggle');

        const mobileDropdownTriggers = [mobileAvatarBtn, usernameToggle].filter(Boolean);

        function openMobileDropdown() {
            if (!mobileUserDropdown) return;
            mobileUserDropdown.classList.add('open');
            mobileUserDropdown.setAttribute('aria-hidden', 'false');
            mobileDropdownTriggers.forEach(el => el.setAttribute('aria-expanded', 'true'));
        }

        function closeMobileDropdown() {
            if (!mobileUserDropdown) return;
            mobileUserDropdown.classList.remove('open');
            mobileUserDropdown.setAttribute('aria-hidden', 'true');
            mobileDropdownTriggers.forEach(el => el.setAttribute('aria-expanded', 'false'));
        }

        mobileDropdownTriggers.forEach(trigger => {
            trigger.addEventListener('click', (e) => {
                e.stopPropagation();
                mobileUserDropdown.classList.contains('open') ? closeMobileDropdown() : openMobileDropdown();
            });
        });

        if (mobileUserDropdown) {
            // Close when clicking outside
            document.addEventListener('click', (e) => {
                if (!mobileUserDropdown.contains(e.target) && !mobileDropdownTriggers.includes(e.target)) {
                    closeMobileDropdown();
                }
            });

            // Close when sidebar opens
            if (openMenuBtn) openMenuBtn.addEventListener('click', closeMobileDropdown);
        }

        // Profile accordion in auth sidebar
        const profileToggle = document.getElementById('sidebarProfileToggle');
        const profileItem = document.getElementById('sidebarProfileItem');
        const profileSubmenu = document.getElementById('sidebarProfileSubmenu');

        if (profileToggle) {
            profileToggle.addEventListener('click', () => {
                if (!profileItem) return;
                const isOpen = profileItem.classList.toggle('open');
                if (profileSubmenu) profileSubmenu.setAttribute('aria-hidden', String(!isOpen));
            });
        }

        // --- Notification Popover & Drawer ---
        if (headerConfig.authenticated) {
        const csrfToken = headerConfig.csrf;
        const desktopNotifDropdown = document.getElementById('desktopNotifDropdown');
        const desktopNotifBtn = document.getElementById('desktopNotifBtn');
        const desktopNotifPanel = document.getElementById('desktopNotifPanel');
        const desktopNotifList = document.getElementById('desktopNotifList');
        const desktopReadAllBtn = document.getElementById('desktopReadAllBtn');

        const mobileNotifDrawer = document.getElementById('mobileNotifDrawer');
        const mobileNotifBtn = document.getElementById('mobileNotifBtn');
        const mudNotifBtn = document.getElementById('mudNotifBtn');
        const sidebarNotifBtn = document.getElementById('sidebarNotifBtn');
        const mndCloseBtn = document.getElementById('mndCloseBtn');
        const mndBackdrop = document.getElementById('mndBackdrop');
        const mobileNotifList = document.getElementById('mobileNotifList');
        const mobileReadAllBtn = document.getElementById('mobileReadAllBtn');

        let notificationsData = { personal: [], announcements: [] };
        let notifActiveTab = 'personal';
        let notifIsFetching = false;
        let notifHasFetched = false;
        let notifRefreshPending = false;
        let notifRefreshTimer = null;
        let notifInboxSubscribed = false;
        let notifInitialInviteCheck = true;

        function escapeNotifHtml(str) {
            if (!str) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function formatNotifRichText(str) {
            if (!str) return '';

            const template = document.createElement('template');
            template.innerHTML = String(str);

            function serializeNode(node) {
                if (node.nodeType === Node.TEXT_NODE) {
                    return escapeNotifHtml(node.textContent);
                }

                if (node.nodeType !== Node.ELEMENT_NODE) return '';

                const content = Array.from(node.childNodes).map(serializeNode).join('');
                if (node.tagName !== 'A') return content;

                const rawHref = node.getAttribute('href') || '';
                let safeHref = '';
                try {
                    const parsedHref = new URL(rawHref, window.location.origin);
                    if (['http:', 'https:'].includes(parsedHref.protocol)) {
                        safeHref = parsedHref.href;
                    }
                } catch (e) {
                    safeHref = '';
                }

                if (!safeHref) return `<span class="notif-item-link">${content}</span>`;
                return `<a class="notif-item-link" href="${escapeNotifHtml(safeHref)}">${content}</a>`;
            }

            return Array.from(template.content.childNodes).map(serializeNode).join('');
        }

        function openDesktopNotif() {
            if (!desktopNotifDropdown) return;
            if (desktopUserDropdown) desktopUserDropdown.classList.remove('open');
            desktopNotifDropdown.classList.add('open');
            if (desktopNotifBtn) desktopNotifBtn.setAttribute('aria-expanded', 'true');
            if (desktopNotifPanel) desktopNotifPanel.setAttribute('aria-hidden', 'false');
            fetchNotifications();
        }

        function closeDesktopNotif() {
            if (!desktopNotifDropdown) return;
            desktopNotifDropdown.classList.remove('open');
            if (desktopNotifBtn) desktopNotifBtn.setAttribute('aria-expanded', 'false');
            if (desktopNotifPanel) desktopNotifPanel.setAttribute('aria-hidden', 'true');
        }

        function toggleDesktopNotif() {
            if (!desktopNotifDropdown) return;
            desktopNotifDropdown.classList.contains('open') ? closeDesktopNotif() : openDesktopNotif();
        }

        function openMobileNotifDrawer() {
            if (!mobileNotifDrawer) return;
            closeMobileDropdown();
            toggleMenu(false);
            mobileNotifDrawer.classList.add('open');
            mobileNotifDrawer.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            fetchNotifications();
        }

        function closeMobileNotifDrawer() {
            if (!mobileNotifDrawer) return;
            mobileNotifDrawer.classList.remove('open');
            mobileNotifDrawer.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
        }

        if (desktopNotifBtn) {
            desktopNotifBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                toggleDesktopNotif();
            });
        }

        if (desktopNotifPanel) {
            desktopNotifPanel.addEventListener('click', (e) => {
                e.stopPropagation();
            });
        }

        document.addEventListener('click', (e) => {
            if (desktopNotifDropdown && desktopNotifDropdown.classList.contains('open') && !desktopNotifDropdown.contains(e.target)) {
                closeDesktopNotif();
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeDesktopNotif();
                closeMobileNotifDrawer();
            }
        });

        [mobileNotifBtn, mudNotifBtn, sidebarNotifBtn].forEach(btn => {
            if (btn) {
                btn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    openMobileNotifDrawer();
                });
            }
        });

        if (mndCloseBtn) mndCloseBtn.addEventListener('click', closeMobileNotifDrawer);
        if (mndBackdrop) mndBackdrop.addEventListener('click', closeMobileNotifDrawer);
        if (openMenuBtn) openMenuBtn.addEventListener('click', closeMobileNotifDrawer);

        // Switch tab controls
        document.querySelectorAll('[data-notif-tab]').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const targetTab = btn.getAttribute('data-notif-tab');
                if (targetTab === notifActiveTab) return;
                notifActiveTab = targetTab;
                document.querySelectorAll('[data-notif-tab]').forEach(b => {
                    const isSelected = b.getAttribute('data-notif-tab') === notifActiveTab;
                    b.classList.toggle('active', isSelected);
                    b.setAttribute('aria-selected', isSelected ? 'true' : 'false');
                });
                renderActiveNotifTab();
            });
        });

        function updateNotifBadges(totalUnread, unreadPersonal) {
            const total = typeof totalUnread === 'number' ? totalUnread : 0;
            const personal = typeof unreadPersonal === 'number' ? unreadPersonal : 0;

            const totalText = total > 99 ? '+99' : String(total);
            document.querySelectorAll('.btn-notif-badge.notif-badge-val, #mudNotifBtn .notif-tab-badge, #sidebarNotifBtn .notif-tab-badge').forEach(badge => {
                badge.textContent = totalText;
                badge.classList.toggle('d-none', total <= 0);
            });

            const personalText = personal > 99 ? '+99' : String(personal);
            document.querySelectorAll('.notif-switch-btn[data-notif-tab="personal"] .notif-tab-badge').forEach(badge => {
                badge.textContent = personalText;
                badge.classList.toggle('d-none', personal <= 0);
            });
        }

        function scheduleNotifRefresh() {
            // Coalesce bursts without postponing refresh indefinitely.
            if (notifRefreshTimer !== null) return;
            notifRefreshTimer = setTimeout(() => {
                notifRefreshTimer = null;
                fetchNotifications();
            }, 350);
        }

        function fetchNotifications() {
            if (notifIsFetching) {
                notifRefreshPending = true;
                return;
            }
            notifIsFetching = true;
            notifRefreshPending = false;

            if (!notifHasFetched) {
                const loadingHtml = '<li class="notif-menu-loading">در حال بارگذاری...</li>';
                if (desktopNotifList) desktopNotifList.innerHTML = loadingHtml;
                if (mobileNotifList) mobileNotifList.innerHTML = loadingHtml;
            }

            fetch(headerConfig.routes['dashboard.notifications.menu'], {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(res => {
                if (!res.ok) throw new Error('Notification refresh failed');
                return res.json();
            })
            .then(data => {
                if (data && data.ok) {
                    notificationsData.personal = data.personal || [];
                    notificationsData.announcements = data.announcements || [];
                    notifHasFetched = true;
                    updateNotifBadges(data.unreadCount, data.unreadPersonalCount);
                    renderActiveNotifTab();
                    if (notifInitialInviteCheck) {
                        notifInitialInviteCheck = false;
                        showInitialPendingInvite(data);
                    }
                } else if (!notifHasFetched) {
                    showNotifError();
                }
            })
            .catch(() => {
                if (!notifHasFetched) showNotifError();
            })
            .finally(() => {
                notifIsFetching = false;
                if (notifRefreshPending) scheduleNotifRefresh();
            });
        }

        function showNotifError() {
            const errHtml = '<li class="notif-menu-empty"><span class="notif-empty-text">خطا در بارگذاری اعلان‌ها</span></li>';
            if (desktopNotifList) desktopNotifList.innerHTML = errHtml;
            if (mobileNotifList) mobileNotifList.innerHTML = errHtml;
        }

        function renderActiveNotifTab() {
            const items = notificationsData[notifActiveTab] || [];
            const isAnnouncementTab = notifActiveTab === 'announcements';
            let html = '';

            if (items.length === 0) {
                const isLight = document.body.classList.contains('light-mode');
                const emptyImg = isLight ? headerConfig.assets['assets/img/empty-state-light.svg'] : headerConfig.assets['assets/img/empty-state-dark.svg'];
                html = `
                    <li class="notif-menu-empty">
                        <img
                            class="notif-empty-icon mobile-theme-asset"
                            src="${escapeNotifHtml(emptyImg)}"
                            data-src-dark="${escapeNotifHtml(headerConfig.assets['assets/img/empty-state-dark.svg'])}"
                            data-src-light="${escapeNotifHtml(headerConfig.assets['assets/img/empty-state-light.svg'])}"
                            alt=""
                        >
                        <span class="notif-empty-text">اعلانی یافت نشد</span>
                    </li>
                `;
            } else {
                html = items.map((item, index) => {
                    const isUnread = !item.markedAsRead;
                    const dateStr = item.createdAt ? (item.createdAt.friendly || item.createdAt.date) : '';
                    const mainText = isAnnouncementTab ? item.title : (item.text || item.title);
                    const description = isAnnouncementTab ? item.text : '';
                    let actionHtml = '';

                    if (item.invite) {
                        if (item.invite.isPending) {
                            actionHtml = `
                                <div class="notif-item-action">
                                    <button type="button" class="notif-action-btn notif-invite-btn" data-invite-id="${item.invite.id}" data-confirm="1">تایید</button>
                                    <button type="button" class="notif-action-btn notif-invite-btn" data-invite-id="${item.invite.id}" data-confirm="0">رد</button>
                                </div>
                            `;
                        } else {
                            actionHtml = `
                                <div class="notif-item-action">
                                    <span class="notif-action-status">${escapeNotifHtml(item.invite.statusText || '')}</span>
                                </div>
                            `;
                        }
                    }

                    if (item.matchAction) {
                        const ma = item.matchAction;
                        const attrs = `data-kind="${ma.kind}" data-match-id="${escapeNotifHtml(ma.matchId)}" data-type="${ma.type}"`;
                        actionHtml = ma.pending ? `
                            <div class="notif-item-action">
                                <button type="button" class="notif-action-btn notif-match-respond-btn" ${attrs} data-decision="accept">تایید</button>
                                <button type="button" class="notif-action-btn notif-match-respond-btn" ${attrs} data-decision="reject">رد</button>
                            </div>
                        ` : `
                            <div class="notif-item-action">
                                <span class="notif-action-status">بررسی شده</span>
                            </div>
                        `;
                    }

                    if (item.followRequest) {
                        actionHtml = item.followRequest.isPending ? `
                            <div class="notif-item-action">
                                <button type="button" class="notif-action-btn notif-follow-request-btn" data-requester-id="${item.followRequest.requesterId}" data-confirm="1">تایید</button>
                                <button type="button" class="notif-action-btn notif-follow-request-btn" data-requester-id="${item.followRequest.requesterId}" data-confirm="0">رد</button>
                            </div>
                        ` : `
                            <div class="notif-item-action">
                                <span class="notif-action-status">بررسی شده</span>
                            </div>
                        `;
                    }

                    const itemHtml = `
                        <li class="notif-menu-item ${isUnread ? 'unread' : ''}" data-notif-id="${item.id}" ${item.invite && item.invite.isPending ? `data-invite-popup="${item.invite.id}"` : ''} ${item.url ? `data-url="${escapeNotifHtml(item.url)}"` : ''} style="${item.url ? 'cursor: pointer;' : ''}">
                            <div class="notif-item-body">
                                <div class="notif-item-header">
                                    ${isUnread ? '<span class="notif-unread-dot"></span>' : ''}
                                    <p class="notif-item-title">${formatNotifRichText(mainText)}</p>
                                </div>
                                ${description ? `<p class="notif-item-desc">${formatNotifRichText(description)}</p>` : ''}
                                <span class="notif-item-time">${escapeNotifHtml(dateStr)}</span>
                            </div>
                            ${actionHtml}
                        </li>
                    `;

                    const nextItem = items[index + 1];
                    const needsDivider = isUnread && nextItem && nextItem.markedAsRead;
                    return itemHtml + (needsDivider ? '<li class="notif-menu-divider" aria-hidden="true"></li>' : '');
                }).join('');
            }

            if (desktopNotifList) desktopNotifList.innerHTML = html;
            if (mobileNotifList) mobileNotifList.innerHTML = html;
        }

        // ── Invite popup ─────────────────────────────────────────────
        function findInvite(inviteId) {
            let found = null;
            ['personal', 'announcements'].forEach(tab => {
                (notificationsData[tab] || []).forEach(notif => {
                    if (notif.invite && String(notif.invite.id) === String(inviteId)) {
                        found = Object.assign({ notifId: notif.id }, notif.invite);
                    }
                });
            });
            return found;
        }

        function openInvitePopup(invite) {
            const popup = document.getElementById('invitePopup');
            if (!popup || !invite) return;
            popup.dataset.inviteId = invite.id;
            popup.dataset.notifId = invite.notifId || '';
            document.getElementById('invitePopupAvatar').src = invite.inviterAvatar || headerConfig.assets['assets/img/default.jpg'];
            const nameEl = document.getElementById('invitePopupName');
            nameEl.textContent = invite.inviterName || '';
            if (invite.inviterUrl) nameEl.setAttribute('href', invite.inviterUrl); else nameEl.removeAttribute('href');
            const thumb = document.getElementById('invitePopupThumb');
            thumb.src = invite.thumbnail || '';
            thumb.classList.toggle('d-none', !invite.thumbnail);
            document.getElementById('invitePopupGame').textContent = invite.gameName || '';
            document.getElementById('invitePopupTitle').textContent = invite.competitionTitle || '';
            const isAdminInvite = invite.kind === 'admin';
            document.getElementById('invitePopupHeading').textContent = isAdminInvite ? 'دعوت به عنوان ادمین مسابقه' : 'دعوت به مسابقه';
            document.getElementById('invitePopupText').textContent = isAdminInvite ? 'شما را به عنوان ادمین مسابقه زیر دعوت کرده است' : 'شما را به مسابقه زیر دعوت کرده است';
            const permsBox = document.getElementById('invitePopupPermissions');
            permsBox.classList.toggle('d-none', !isAdminInvite);
            permsBox.querySelector('ul').innerHTML = isAdminInvite
                ? (invite.permissions || []).map(p => `<li>${escapeNotifHtml(p)}</li>`).join('')
                : '';
            const link = document.getElementById('invitePopupLink');
            if (invite.competitionUrl) link.setAttribute('href', invite.competitionUrl); else link.removeAttribute('href');
            popup.querySelectorAll('.invite-popup__btn').forEach(b => b.disabled = false);
            popup.classList.add('open');
            popup.setAttribute('aria-hidden', 'false');
        }

        function closeInvitePopup() {
            const popup = document.getElementById('invitePopup');
            if (!popup) return;
            popup.classList.remove('open');
            popup.setAttribute('aria-hidden', 'true');
        }

        function respondToInvite(inviteId, confirmValue, notifItem) {
            const popup = document.getElementById('invitePopup');
            const buttons = [];
            if (notifItem) notifItem.querySelectorAll('.notif-invite-btn').forEach(b => buttons.push(b));
            if (popup) popup.querySelectorAll('.invite-popup__btn').forEach(b => buttons.push(b));
            buttons.forEach(b => b.disabled = true);

            const isAdminInvite = String(inviteId).indexOf('admin-') === 0;
            const responseUrl = isAdminInvite
                ? headerConfig.routes['dashboard.notifications.adminInviteResponse']
                : headerConfig.routes['dashboard.notifications.inviteResponse'];
            fetch(responseUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ id: isAdminInvite ? String(inviteId).slice(6) : inviteId, confirm: confirmValue, _token: csrfToken })
            })
            .then(r => r.json())
            .then(res => {
                if (res && res.ok) {
                    const statusHtml = `<span class="notif-action-status">${escapeNotifHtml(res.status || '')}</span>`;
                    document.querySelectorAll(`[data-invite-popup="${inviteId}"]`).forEach(li => {
                        const container = li.querySelector('.notif-item-action');
                        if (container) container.innerHTML = statusHtml;
                        li.removeAttribute('data-invite-popup');
                        if (li.classList.contains('unread')) markSingleNotifAsRead(li.getAttribute('data-notif-id'), li);
                    });
                    ['personal', 'announcements'].forEach(tab => {
                        (notificationsData[tab] || []).forEach(notif => {
                            if (notif.invite && String(notif.invite.id) === String(inviteId)) {
                                notif.invite.isPending = false;
                                notif.invite.statusText = res.status || '';
                            }
                        });
                    });
                    closeInvitePopup();
                    if (typeof showDashToast === 'function') showDashToast('success', res.msg);
                } else {
                    if (typeof showDashToast === 'function') showDashToast('error', (res && res.msg) || 'خطایی رخ داده است');
                    buttons.forEach(b => b.disabled = false);
                }
            })
            .catch(() => {
                buttons.forEach(b => b.disabled = false);
            });
        }

        (function initInvitePopup() {
            const popup = document.getElementById('invitePopup');
            if (!popup) return;
            popup.addEventListener('click', (e) => {
                if (e.target.closest('[data-invite-popup-close]')) { closeInvitePopup(); return; }
                const btn = e.target.closest('.invite-popup__btn');
                if (btn) respondToInvite(popup.dataset.inviteId, btn.getAttribute('data-confirm'), null);
            });
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeInvitePopup(); });

            // The same HTTP request serves the initial invitation and the notification menu.
            fetchNotifications();
        })();

        function showInitialPendingInvite(data) {
            if (!document.getElementById('invitePopup')) return;
            let seen = [];
            try { seen = JSON.parse(localStorage.getItem('seenInvitePopups') || '[]'); } catch (e) {}
            if (!Array.isArray(seen)) seen = [];
            const pending = (data.personal || []).find(n => n.invite && n.invite.isPending && !n.markedAsRead && seen.indexOf(n.invite.id) === -1);
            if (!pending) return;
            seen.push(pending.invite.id);
            try { localStorage.setItem('seenInvitePopups', JSON.stringify(seen.slice(-50))); } catch (e) {}
            openInvitePopup(Object.assign({ notifId: pending.id }, pending.invite));
        }

        // The database remains authoritative; subscribe again after reconnect to recover missed alerts.
        try {
            const realtime = window.atoritRealtime && window.atoritRealtime.get();
            if (realtime) {
                const inbox = realtime.subscribe('private-App.Models.User.' + headerConfig.userId);
                inbox.bind('notifications.changed', scheduleNotifRefresh);
                inbox.bind('pusher:subscription_succeeded', () => {
                    notifInboxSubscribed = true;
                    scheduleNotifRefresh();
                });
                inbox.bind('pusher:subscription_error', () => {
                    notifInboxSubscribed = false;
                    scheduleNotifRefresh();
                });
                realtime.connection.bind('state_change', ({ current }) => {
                    if (current !== 'connected') notifInboxSubscribed = false;
                });
            }
        } catch (error) { /* HTTP menu remains usable */ }
        // No polling when the private subscription works or realtime is disabled.
        // During an outage, refresh at most once per minute in visible tabs only.
        if (window.atoritRealtime) {
            setInterval(() => {
                if (!notifInboxSubscribed && !document.hidden && navigator.onLine) {
                    scheduleNotifRefresh();
                }
            }, 60000);
        }
        window.addEventListener('focus', scheduleNotifRefresh);
        window.addEventListener('online', scheduleNotifRefresh);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) scheduleNotifRefresh();
        });

        function handleNotifListClick(e) {
            const matchBtn = e.target.closest('.notif-match-respond-btn');
            if (matchBtn) {
                e.preventDefault();
                e.stopPropagation();
                const notifItem = matchBtn.closest('.notif-menu-item');
                const notifId = notifItem ? notifItem.getAttribute('data-notif-id') : null;
                const actionContainer = matchBtn.closest('.notif-item-action');
                actionContainer.querySelectorAll('button').forEach(b => b.disabled = true);

                fetch(headerConfig.routes['dashboard.matches.respond'], {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        kind: matchBtn.dataset.kind,
                        decision: matchBtn.dataset.decision,
                        match_id: matchBtn.dataset.matchId,
                        type: matchBtn.dataset.type,
                        _token: csrfToken
                    })
                })
                .then(r => r.json())
                .then(res => {
                    if (res && res.ok) {
                        if (notifId) markSingleNotifAsRead(notifId, notifItem);
                        if (res.redirect) {
                            window.location.href = res.redirect;
                            return;
                        }
                        actionContainer.innerHTML = `<span class="notif-action-status">تایید شد</span>`;
                        ['personal', 'announcements'].forEach(tab => {
                            (notificationsData[tab] || []).forEach(notif => {
                                if (notif.matchAction && notif.matchAction.matchId === matchBtn.dataset.matchId && notif.matchAction.kind === matchBtn.dataset.kind) {
                                    notif.matchAction.pending = false;
                                }
                            });
                        });
                        if (typeof showDashToast === 'function') showDashToast('success', res.msg);
                    } else {
                        if (typeof showDashToast === 'function') showDashToast('error', (res && res.msg) || 'خطایی رخ داده است');
                        actionContainer.querySelectorAll('button').forEach(b => b.disabled = false);
                    }
                })
                .catch(() => {
                    actionContainer.querySelectorAll('button').forEach(b => b.disabled = false);
                });
                return;
            }

            const followBtn = e.target.closest('.notif-follow-request-btn');
            if (followBtn) {
                e.preventDefault();
                e.stopPropagation();
                const requesterId = followBtn.getAttribute('data-requester-id');
                const confirmValue = followBtn.getAttribute('data-confirm');
                const notifItem = followBtn.closest('.notif-menu-item');
                const notifId = notifItem ? notifItem.getAttribute('data-notif-id') : null;
                const actionContainer = followBtn.closest('.notif-item-action');
                actionContainer.querySelectorAll('button').forEach(b => b.disabled = true);

                fetch(headerConfig.routes['dashboard.notifications.followRequestResponse'], {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ id: requesterId, confirm: confirmValue, _token: csrfToken })
                })
                .then(r => r.json())
                .then(res => {
                    if (res && res.ok) {
                        actionContainer.innerHTML = `<span class="notif-action-status">${escapeNotifHtml(res.status || '')}</span>`;
                        ['personal', 'announcements'].forEach(tab => {
                            (notificationsData[tab] || []).forEach(notif => {
                                if (notif.followRequest && String(notif.followRequest.requesterId) === String(requesterId)) {
                                    notif.followRequest.isPending = false;
                                }
                            });
                        });
                        if (notifId) markSingleNotifAsRead(notifId, notifItem);
                    } else {
                        alert(res.msg || 'خطایی رخ داده است');
                        actionContainer.querySelectorAll('button').forEach(b => b.disabled = false);
                    }
                })
                .catch(() => {
                    actionContainer.querySelectorAll('button').forEach(b => b.disabled = false);
                });
                return;
            }

            const inviteBtn = e.target.closest('.notif-invite-btn');
            if (inviteBtn) {
                e.preventDefault();
                e.stopPropagation();
                respondToInvite(inviteBtn.getAttribute('data-invite-id'), inviteBtn.getAttribute('data-confirm'), inviteBtn.closest('.notif-menu-item'));
                return;
            }

            const item = e.target.closest('.notif-menu-item');
            if (!item) return;

            const notifId = item.getAttribute('data-notif-id');
            const url = item.getAttribute('data-url');
            const isUnread = item.classList.contains('unread');

            if (item.getAttribute('data-invite-popup') && !e.target.closest('a')) {
                const pendingInvite = findInvite(item.getAttribute('data-invite-popup'));
                if (pendingInvite) {
                    if (isUnread && notifId) markSingleNotifAsRead(notifId, item);
                    openInvitePopup(pendingInvite);
                    return;
                }
            }

            if (isUnread && notifId) {
                markSingleNotifAsRead(notifId, item);
            }

            if (url && url !== '#' && url !== 'javascript:;') {
                window.location.href = url;
            }
        }

        function markSingleNotifAsRead(notifId, itemElement) {
            fetch(headerConfig.routes['dashboard.notifications.mark'], {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ id: notifId, _token: csrfToken })
            }).catch(() => {});

            if (itemElement) {
                itemElement.classList.remove('unread');
                const dot = itemElement.querySelector('.notif-unread-dot');
                if (dot) dot.remove();
            }

            let found = false;
            let wasPersonal = false;
            ['personal', 'announcements'].forEach(tab => {
                (notificationsData[tab] || []).forEach(notif => {
                    if (String(notif.id) === String(notifId) && !notif.markedAsRead) {
                        notif.markedAsRead = true;
                        found = true;
                        if (tab === 'personal') wasPersonal = true;
                    }
                });
            });

            if (found) {
                const totalBadge = document.querySelector('.btn-notif-badge.notif-badge-val');
                let currentTotal = totalBadge ? parseInt(totalBadge.textContent, 10) : 0;
                if (isNaN(currentTotal)) currentTotal = 1;
                const newTotal = Math.max(0, currentTotal - 1);

                const personalBadge = document.querySelector('.notif-switch-btn[data-notif-tab="personal"] .notif-tab-badge');
                let currentPersonal = personalBadge ? parseInt(personalBadge.textContent, 10) : 0;
                if (isNaN(currentPersonal)) currentPersonal = wasPersonal ? 1 : 0;
                const newPersonal = wasPersonal ? Math.max(0, currentPersonal - 1) : currentPersonal;

                updateNotifBadges(newTotal, newPersonal);
            }
        }

        if (desktopNotifList) desktopNotifList.addEventListener('click', handleNotifListClick);
        if (mobileNotifList) mobileNotifList.addEventListener('click', handleNotifListClick);

        function handleReadAllNotifications() {
            const readAllBtns = [desktopReadAllBtn, mobileReadAllBtn].filter(Boolean);
            readAllBtns.forEach(btn => {
                btn.disabled = true;
                btn.dataset.originalText = btn.textContent;
                btn.textContent = 'در حال ثبت...';
            });

            fetch(headerConfig.routes['dashboard.notifications.readAll'], {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ _token: csrfToken })
            })
            .then(r => r.json())
            .then(res => {
                if (res && res.ok) {
                    ['personal', 'announcements'].forEach(tab => {
                        (notificationsData[tab] || []).forEach(notif => {
                            notif.markedAsRead = true;
                        });
                    });
                    updateNotifBadges(0, 0);
                    renderActiveNotifTab();
                }
            })
            .catch(err => console.error(err))
            .finally(() => {
                readAllBtns.forEach(btn => {
                    btn.disabled = false;
                    if (btn.dataset.originalText) btn.textContent = btn.dataset.originalText;
                });
            });
        }

        if (desktopReadAllBtn) desktopReadAllBtn.addEventListener('click', handleReadAllNotifications);
        if (mobileReadAllBtn) mobileReadAllBtn.addEventListener('click', handleReadAllNotifications);
        }

        // --- Initializations on page load ---
        const initialTheme = body.classList.contains('light-mode') ? 'light' : 'dark';
        setTheme(initialTheme);

        // --- Header Search ---
        document.querySelectorAll('.header-search-form').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                var q = (form.querySelector('[name="s"]').value || '').trim();
                if (q) window.location.href = '/search/' + encodeURIComponent(q);
                else form.querySelector('[name="s"]').focus();
            });
        });
    });
