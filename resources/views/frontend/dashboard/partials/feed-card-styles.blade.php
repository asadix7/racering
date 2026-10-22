<style>
    /* ─── Dashboard Typography & Text Colors (Figma node 14-77939) ─── */
    .create-post-card .card-title {
        font-size: 16px;
        font-weight: 700;
        line-height: 24px;
        color: var(--text-primary, #F7F7F7);
    }
    body.light-mode .create-post-card .card-title {
        color: #181D27;
    }

    .post-title-input {
        font-size: 14px;
        font-weight: 500;
        line-height: 20px;
        color: var(--text-primary, #F7F7F7);
        font-family: inherit;
    }
    .post-textarea {
        font-size: 14px;
        font-weight: 400;
        line-height: 22px;
        color: var(--text-primary, #F7F7F7);
        font-family: inherit;
    }
    body.light-mode .post-title-input,
    body.light-mode .post-textarea {
        color: #181D27;
    }

    .post-title-input::placeholder,
    .post-textarea::placeholder,
    .dash-tag-input::placeholder,
    .dash-hashtag-input::placeholder {
        font-size: 14px;
        font-weight: 400;
        color: #535862;
    }
    body.light-mode .post-title-input::placeholder,
    body.light-mode .post-textarea::placeholder,
    body.light-mode .dash-tag-input::placeholder,
    body.light-mode .dash-hashtag-input::placeholder {
        color: #717680;
    }

    .btn-submit-post {
        font-size: 14px;
        font-weight: 700;
        line-height: 20px;
    }

    .attach-btn {
        background: transparent;
        border: none;
        padding: 4px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.2s ease, opacity 0.2s ease;
    }
    .attach-btn:hover {
        transform: scale(1.08);
    }

    .dash-tag-section { position: relative; margin-top: 12px; }
    .dash-tag-input { width: 100%; border: 1px solid var(--border-color-hard); border-radius: 10px; background: var(--input-bg); color: var(--text-primary, #F7F7F7); padding: 9px 12px; font-size: 13px; font-weight: 400; line-height: 20px; outline: none; font-family: inherit; }
    body.light-mode .dash-tag-input { color: #181D27; }
    .dash-tag-input:focus { border-color: var(--accent-pink); }
    .dash-tag-list { position: absolute; right: 0; left: 0; top: calc(100% + 4px); z-index: 20; margin: 0; padding: 0; list-style: none; overflow: hidden; border: 1px solid var(--border-color-hard); border-radius: 10px; background: #1d2028; box-shadow: 0 10px 24px rgba(0,0,0,.28); }
    body.light-mode .dash-tag-list { background: #fff; box-shadow: 0 10px 24px rgba(0,0,0,.12); }
    .dash-tag-list li { display: flex; align-items: center; gap: 9px; padding: 8px 10px; cursor: pointer; border-bottom: 1px solid var(--border-color); }
    .dash-tag-list li:last-child { border-bottom: 0; }
    .dash-tag-list li:hover { background: var(--menu-item-bg); }
    .dash-tag-list img { width: 32px; height: 32px; border-radius: 50%; object-fit: cover; }
    .dash-tag-list .dash-tag-user { display: flex; flex-direction: column; text-align: right; }
    .dash-tag-list .dash-tag-name { color: var(--text-primary, #F7F7F7); font-size: 13px; font-weight: 700; line-height: 20px; }
    body.light-mode .dash-tag-list .dash-tag-name { color: #181D27; }
    .dash-tag-list .dash-tag-username { color: #a4a7ae; font-size: 11px; font-weight: 400; line-height: 16px; direction: ltr; }
    body.light-mode .dash-tag-list .dash-tag-username { color: #535862; }
    .dash-tagged-users { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
    .dash-tag-chip { display: inline-flex; align-items: center; gap: 6px; padding: 4px 8px; border-radius: 7px; background: rgba(241,0,57,.12); color: var(--text-primary, #F7F7F7); font-size: 12px; font-weight: 500; line-height: 18px; }
    body.light-mode .dash-tag-chip { color: #181D27; }
    .dash-tag-chip button { border: 0; background: transparent; color: var(--accent-pink, #f10039); cursor: pointer; padding: 0; line-height: 1; }
    .dash-hashtag-section { position: relative; margin-top: 10px; }
    .dash-hashtag-input { width: 100%; border: 1px solid var(--border-color-hard); border-radius: 10px; background: var(--input-bg); color: var(--text-primary, #F7F7F7); padding: 9px 12px; font-size: 13px; font-weight: 400; line-height: 20px; outline: none; font-family: inherit; }
    body.light-mode .dash-hashtag-input { color: #181D27; }
    .dash-hashtag-input:focus { border-color: var(--accent-pink); }
    .dash-hashtag-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
    .dash-hashtag-chip { display: inline-flex; align-items: center; gap: 5px; padding: 3px 9px; border-radius: 7px; background: rgba(30,120,255,.12); color: var(--accent-blue, #1e78ff); font-size: 12px; font-weight: 500; line-height: 18px; }
    .dash-hashtag-chip button { border: 0; background: transparent; color: var(--accent-blue, #1e78ff); cursor: pointer; padding: 0; line-height: 1; }

    /* ─── Feed Post Cards Typography & Colors (Figma node 14-77939 / 14-78151 / 14-78152) ─── */
    .dash-center-col .feed-post-card .author-name {
        font-size: 14px;
        font-weight: 600;
        line-height: 20px;
        color: var(--text-primary, #F7F7F7);
        margin: 0;
    }
    body.light-mode .dash-center-col .feed-post-card .author-name {
        color: #181D27;
    }
    .dash-center-col .feed-post-card .post-author-info a {
        color: inherit;
        text-decoration: none;
    }

    .dash-center-col .feed-post-card .post-date {
        font-size: 12px;
        font-weight: 400;
        line-height: 19px;
        color: rgba(255, 255, 255, 0.43);
    }
    body.light-mode .dash-center-col .feed-post-card .post-date {
        color: #6b7280;
    }

    .dash-center-col .feed-post-card .post-view-count {
        font-size: 11px;
        font-weight: 400;
        line-height: 14px;
        color: rgba(255, 255, 255, 0.7);
    }
    body.light-mode .dash-center-col .feed-post-card .post-view-count {
        color: #535862;
    }

    .dash-center-col .feed-post-card .post-menu-toggle {
        font-size: 14px;
        font-weight: 400;
        line-height: 1;
        letter-spacing: 1px;
        color: rgba(255, 255, 255, 0.43);
    }
    body.light-mode .dash-center-col .feed-post-card .post-menu-toggle {
        color: #535862;
    }

    .dash-center-col .feed-post-card .repost-by-label {
        font-size: 12px;
        font-weight: 500;
        line-height: 19px;
        color: #CECFD2;
    }
    body.light-mode .dash-center-col .feed-post-card .repost-by-label {
        color: #535862;
    }

    .dash-center-col .feed-post-card .feed-post-title,
    .dash-center-col .feed-post-card .feed-post-title a {
        font-size: 16px;
        font-weight: 700;
        line-height: 24px;
        color: var(--text-primary, #F7F7F7);
        text-decoration: none;
        margin-bottom: 10px;
    }
    body.light-mode .dash-center-col .feed-post-card .feed-post-title,
    body.light-mode .dash-center-col .feed-post-card .feed-post-title a {
        color: #181D27;
    }

    .dash-center-col .feed-post-card .feed-post-text {
        font-size: 14px;
        font-weight: 400;
        line-height: 24px;
        color: #CECFD2;
        margin-bottom: 14px;
        white-space: pre-line;
        word-break: break-word;
    }
    body.light-mode .dash-center-col .feed-post-card .feed-post-text {
        color: #414651;
    }

    .dash-center-col .feed-post-card .stat-item {
        font-size: 13px;
        font-weight: 500;
        line-height: 20px;
        color: #9CA3AF;
    }
    body.light-mode .dash-center-col .feed-post-card .stat-item {
        color: #535862;
    }
    .dash-center-col .feed-post-card .stat-item a {
        color: inherit;
        text-decoration: none;
    }
    .dash-center-col .feed-post-card .stat-item.active,
    .dash-center-col .feed-post-card .stat-item.toggleLikeEvent.active {
        color: var(--accent-pink, #F10039);
    }

    .dash-center-col .feed-post-card .action-btn {
        font-size: 16px;
        font-weight: 400;
        line-height: 1;
        color: #9CA3AF;
    }
    body.light-mode .dash-center-col .feed-post-card .action-btn {
        color: #535862;
    }
    .dash-center-col .feed-post-card .action-btn:hover {
        color: var(--text-primary, #F7F7F7);
    }
    body.light-mode .dash-center-col .feed-post-card .action-btn:hover {
        color: #181D27;
    }

    .dash-center-col .feed-post-card .action-btn.active,
    .dash-center-col .feed-post-card .savePostBtn.active,
    .dash-center-col .feed-post-card .savePostBtn.active .icon-bookmark {
        color: var(--accent-pink, #F10039);
    }
    body.light-mode .dash-center-col .feed-post-card .action-btn.active,
    body.light-mode .dash-center-col .feed-post-card .savePostBtn.active {
        color: #F10039;
    }

    .dash-center-col .feed-post-card .post-dropdown-menu {
        background: #161B26;
        border: 1px solid rgba(255, 255, 255, 0.1);
    }
    body.light-mode .dash-center-col .feed-post-card .post-dropdown-menu {
        background: #ffffff;
        border-color: rgba(0, 0, 0, 0.1);
    }
    .dash-center-col .feed-post-card .post-dropdown-item {
        font-size: 13px;
        font-weight: 500;
        line-height: 20px;
        color: #CECFD2;
    }
    body.light-mode .dash-center-col .feed-post-card .post-dropdown-item {
        color: #414651;
    }
    .dash-center-col .feed-post-card .post-dropdown-item:hover {
        background: rgba(255, 255, 255, 0.06);
        color: var(--text-primary, #F7F7F7);
    }
    body.light-mode .dash-center-col .feed-post-card .post-dropdown-item:hover {
        background: rgba(0, 0, 0, 0.04);
        color: #181D27;
    }
    .dash-center-col .feed-post-card .post-dropdown-item.text-danger {
        color: var(--accent-pink, #F10039) !important;
    }

    /* ─── Empty State Text ─── */
    .dash-center-col .empty-body__main-text {
        font-size: 15px;
        font-weight: 500;
        line-height: 24px;
        color: #CECFD2;
    }
    body.light-mode .dash-center-col .empty-body__main-text {
        color: #535862;
    }

    /* ─── Load More (Figma node 14-77939) ─── */
    .dash-load-more__btn {
        font-size: 14px;
        font-weight: 600;
        line-height: 20px;
        color: #CECFD2;
    }
    body.light-mode .dash-load-more__btn {
        color: #181D27;
    }
    .dash-load-more__btn:hover {
        color: var(--color-primary, #DD293F);
    }
</style>
