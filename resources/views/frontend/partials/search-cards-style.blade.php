<style>
    :root {
        --bp-card-bg: rgba(255,255,255,0.02);
        --bp-card-border: rgba(255,255,255,0.08);
        --bp-text-primary: #FFFFFF;
        --bp-text-secondary: rgba(206,207,210,1);
        --bp-text-muted: #535862;
        --bp-shadow: none;
    }
    body.light-mode {
        --bp-card-bg: #FFFFFF;
        --bp-card-border: rgba(0,0,0,0.08);
        --bp-text-primary: #181d27;
        --bp-text-secondary: rgba(65,70,81,1);
        --bp-text-muted: #535862;
        --bp-shadow: 0 10px 30px rgba(0,0,0,0.04);
    }

    /* ── Search page: equal-height cards ── */
    .search-swiper .swiper-wrapper { align-items: stretch; }
    .sc-competition-card { display: flex; flex-direction: column; text-decoration: none; color: inherit; height: 100%; }
    .sc-competition-card .competition-card__body { flex: 1; display: flex; flex-direction: column; }
    .sc-competition-card .competition-card__footer { margin-top: auto; }
    .sc-user-card { height: 100%; display: flex; flex-direction: column; }

    /* ── Competition card: linked ── */
    .sc-competition-card:hover { text-decoration: none; }

    /* ── Competition status (search only) — matches Figma node 2413:111878 ── */
    /* Base: 12px/450/18px, gap 4px, pr-12px pl-8px, rounded-8px, full-width, h-32px */
    .sc-st {
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 4px !important;
        padding: 0 12px 0 8px !important;
        border-radius: 8px !important;
        height: 32px !important;
        width: 100% !important;
        font-size: 12px !important;
        font-weight: 450 !important;
        line-height: 18px !important;
        overflow: hidden !important;
    }
    .sc-st svg { flex-shrink: 0; }
    .sc-st--ended, .sc-st--cancelled { color: #f2f4f7 !important; }
    .sc-st--inprogress { color: #f59e0b !important; }
    .sc-st--break { color: #94a3b8 !important; }
    .sc-st--joined { color: #22c55e !important; }
    .sc-st--rank { color: #f5c518 !important; }
    body.light-mode .sc-st--ended,
    body.light-mode .sc-st--cancelled { color: #414651 !important; }
    body.light-mode .sc-st--inprogress { color: #93370d !important; }
    body.light-mode .sc-st--break { color: #475467 !important; }
    body.light-mode .sc-st--joined { color: #15803d !important; }
    body.light-mode .sc-st--rank { color: #854d0e !important; }
    .sc-st--open {
        background: linear-gradient(180deg, #f10039 0%, #8b0021 100%) !important;
        color: #fff !important;
        box-shadow: 0 4px 12px rgba(116,116,116,0.24) !important;
    }

    /* ── User card: linked ── */
    .sc-user-card { text-decoration: none; color: inherit; display: block; }
    .sc-user-card:hover { text-decoration: none; }
    .bp-custom-card {
        background-color: var(--bp-card-bg);
        border: 1px solid var(--bp-card-border);
        border-radius: 18px;
        overflow: hidden;
        box-shadow: var(--bp-shadow);
        display: flex;
        flex-direction: column;
        height: 100%;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        cursor: pointer;
        text-decoration: none;
    }
    .bp-custom-card:hover { transform: translateY(-4px); }
    .bp-card-img-wrapper { position: relative; width: 100%; overflow: hidden; height: 195px; }
    .bp-card-img-wrapper img { width: 100%; height: 100%; object-fit: cover; }
    .bp-card-content { padding: 16px; display: flex; flex-direction: column; flex-grow: 1; }
    .bp-card-label-row { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; direction: rtl; }
    .bp-card-tag { font-size: 12px; font-weight: 450; color: #94979c; border-radius: 4px; background: rgba(255,255,255,0.07); display: inline-flex; padding: 0 6px; align-items: center; line-height: 18px; white-space: nowrap; }
    body.light-mode .bp-card-tag { background: rgba(0,0,0,0.05); color: #535862; }
    .bp-card-readtime { display: flex; align-items: center; gap: 8px; font-size: 12px; font-weight: 325; line-height: 19px; color: var(--bp-text-secondary); white-space: nowrap; }
    .bp-card-readtime img { display: block; flex-shrink: 0; filter: brightness(0) invert(1) opacity(0.45); }
    body.light-mode .bp-card-readtime img { filter: none; }
    body.light-mode .bp-card-readtime { color: #414651; }
    .bp-card-title { font-size: 15px; font-weight: 600; line-height: 1.6; margin-bottom: 10px; color: var(--bp-text-primary); text-align: right; }
    body.light-mode .bp-card-title { color: #181d27; }
    .bp-card-desc { font-size: 12px; font-weight: 325; color: #94979c; line-height: 19px; margin-bottom: 0; text-align: right; }
    body.light-mode .bp-card-desc { color: #535862; }
    .bp-card-footer { display: flex; align-items: center; justify-content: space-between; margin-top: auto; padding-top: 12px; width: 100%; direction: rtl; }
    .bp-card-stats { display: flex; align-items: center; gap: 8px; }
    .bp-card-stat { display: flex; gap: 4px; font-size: 12px; font-weight: 325; line-height: 19px; color: var(--bp-text-secondary); }
    .bp-card-stat img { display: block; flex-shrink: 0; filter: brightness(0) invert(1) opacity(0.45); }
    body.light-mode .bp-card-stat img { filter: none; }
    body.light-mode .bp-card-stat { color: #414651; }
    .bp-card-time { font-size: 12px; font-weight: 325; line-height: 19px; color: var(--bp-text-secondary); white-space: nowrap; }
    body.light-mode .bp-card-time { color: #414651; }
    .search-filter-tabs .tab.active,
    .search-filter-tabs .tab:hover {
        background: #f0f0f1;
        color: #000;
    }

</style>
