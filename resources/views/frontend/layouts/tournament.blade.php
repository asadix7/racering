@php
    $prizesMeta = $competition->prizes();
    $awardsEmptyStateAssets = [
        'background' => asset('assets/img/tournament/background.svg'),
        'search' => asset('assets/img/tournament/search.svg'),
        'lineOne' => asset('assets/img/tournament/lineOne.svg'),
        'lineTwo' => asset('assets/img/tournament/lineTwo.svg'),
    ];
    $awardAmounts = collect(
        is_null($prizesMeta) || empty(json_decode($prizesMeta->value, true))
            ? []
            : json_decode($prizesMeta->value, true)
    )->values();

    // Build rankedParticipantsByPlacement from the dynamically computed ranking
    // ($rankedParticipantIds comes from the controller via the strategy, same algo as leaderboard tab).
    // Until the competition is finished that ranking is provisional, so no winners are shown.
    if (!$competition->isFinished()) {
        $rankedParticipantsByPlacement = collect();
    } elseif (!empty($rankedParticipantIds ?? [])) {
        $allParticipants = $competition->participants()->with('participant')->get()->keyBy('id');
        $rankedParticipantsByPlacement = collect($rankedParticipantIds)
            ->map(fn ($placement, $participantId) => [
                'placement'   => $placement,
                'participant' => $allParticipants->get($participantId),
            ])
            ->filter(fn ($row) => !is_null($row['participant']))
            ->sortBy('placement')
            ->mapWithKeys(fn ($row) => [(int) $row['placement'] => $row['participant']]);
    } else {
        // Fallback: medals table placement (legacy / elimination competitions)
        $medalParticipantsByPlacement = $competition->medals()
            ->with('participant.participant')
            ->latest('id')
            ->get()
            ->filter(fn ($medal) => !is_null($medal->participant) && !is_null($medal->placement))
            ->unique(fn ($medal) => (int) $medal->placement)
            ->mapWithKeys(fn ($medal) => [(int) $medal->placement => $medal->participant]);

        $rankedParticipantsByPlacement = $medalParticipantsByPlacement->isNotEmpty()
            ? $medalParticipantsByPlacement
            : $competition->participants()
                ->with('participant')
                ->whereNotNull('placement')
                ->orderBy('placement', 'asc')
                ->get()
                ->keyBy(fn ($participant) => (int) $participant->placement);
    }

    $podiumOrder = [3, 1, 2];
    $podiumCards = collect($podiumOrder)->map(function ($placement) use ($rankedParticipantsByPlacement, $awardAmounts) {
        $participant = $rankedParticipantsByPlacement->get($placement);
        $award = $awardAmounts->get($placement - 1);

        return [
            'placement' => $placement,
            'participant' => $participant,
            'label' => match ($placement) {
                1 => 'رتبه اول',
                2 => 'رتبه دوم',
                3 => 'رتبه سوم',
            },
            'amount' => (int) data_get($award, 'amount', 0),
            'medal' => match ($placement) {
                1 => asset('assets/img/leaderboard_leader.svg'),
                2 => asset('assets/img/silver.svg'),
                3 => asset('assets/img/bronze.svg'),
            },
            'medalLight' => match ($placement) {
                1 => asset('assets/img/leaderboard_leader_light.svg'),
                2 => asset('assets/img/silver.svg'),
                3 => asset('assets/img/bronze.svg'),
            },
            'accent' => match ($placement) {
                1 => '#f10039',
                2 => '#b8c3d1',
                3 => '#cd7f32',
            },
            'glow' => match ($placement) {
                1 => 'rgba(227, 240, 113, 0.3)',
                2 => 'rgba(184, 195, 209, 0.3)',
                3 => 'rgba(205, 127, 50, 0.28)',
            },
        ];
    });

    $awardTableRows = $awardAmounts
        ->slice(3)
        ->map(function ($award, $index) use ($rankedParticipantsByPlacement) {
            $placement = $index + 1;

            return [
                'placement' => $placement,
                'participant' => $rankedParticipantsByPlacement->get($placement),
                'amount' => (int) data_get($award, 'amount', 0),
            ];
        })
        ->values();
@endphp
<style>
    .select2-container .select2-selection--single .select2-selection__rendered {
        color: black; /* تغییر رنگ متن به سیاه */
    }
    /* ==========================================================================
       Tournament Rules & Description Typography & Card
       ========================================================================== */
    .tournoment-rules-game {
        background: var(--post-card-bg, #f5f5f5);
        backdrop-filter: blur(80px);
        -webkit-backdrop-filter: blur(80px);
        border-radius: 28px;
        padding: 24px 40px;
        margin-bottom: 24px;
    }
    .tournoment-rules-game__header {
        margin-bottom: 24px;
    }
    .tournoment-rules-game__header span {
        font-size: 16px;
        font-weight: var(--fw-bold, 725);
        line-height: 24px;
        color: var(--text-primary);
    }
    .tournoment-rules-game__text {
        color: var(--text-subtle, #414651) !important;
        font-size: 14px !important;
        font-weight: var(--fw-regular, 450) !important;
        line-height: 20px !important;
        text-align: right !important;
    }
    .tournoment-rules-game__text * {
        max-width: 100%;
        font-size: 14px !important;
        line-height: 20px !important;
        color: inherit;
    }
    .tournoment-rules-game__text p,
    .tournoment-rules-game__text span,
    .tournoment-rules-game__text div,
    .tournoment-rules-game__text li,
    .tournoment-rules-game__text font {
        font-size: 14px !important;
        font-weight: var(--fw-regular, 450) !important;
        line-height: 20px !important;
        color: inherit;
    }
    .tournoment-rules-game__text p {
        margin-bottom: 14px;
    }
    .tournoment-rules-game__text p:last-child {
        margin-bottom: 0;
    }
    .tournoment-rules-game__text h1,
    .tournoment-rules-game__text h1 * {
        font-size: 18px !important;
        font-weight: var(--fw-bold, 725) !important;
        line-height: 1.6 !important;
        color: var(--text-primary) !important;
        margin-top: 20px;
        margin-bottom: 10px;
    }
    .tournoment-rules-game__text h2,
    .tournoment-rules-game__text h2 * {
        font-size: 16px !important;
        font-weight: var(--fw-bold, 725) !important;
        line-height: 1.6 !important;
        color: var(--text-primary) !important;
        margin-top: 18px;
        margin-bottom: 8px;
    }
    .tournoment-rules-game__text h3,
    .tournoment-rules-game__text h3 * {
        font-size: 15px !important;
        font-weight: var(--fw-semibold, 600) !important;
        line-height: 1.6 !important;
        color: var(--text-primary) !important;
        margin-top: 16px;
        margin-bottom: 8px;
    }
    .tournoment-rules-game__text strong,
    .tournoment-rules-game__text b {
        font-weight: var(--fw-bold, 725) !important;
        color: var(--text-primary);
    }
    .tournoment-rules-game__text ul,
    .tournoment-rules-game__text ol {
        padding-right: 21px;
        margin-bottom: 14px;
    }

    /* Results tab circular team/user avatars */
    .team-logo {
        width: 32px !important;
        height: 32px !important;
        flex: 0 0 32px !important;
        border-radius: 50% !important;
        object-fit: cover !important;
    }

    /* ==========================================================================
       Tournament Tabs Bar (Design Tokens & Styles)
       ========================================================================== */
    :root {
        --font-family-yekan: "Yekan Bakh FaNum VF", YekanBakh, Tahoma, sans-serif;
        --fw-light: 325;
        --fw-regular: 450;
        --fw-semibold: 600;
        --fw-bold: 725;
    }

    #tabs,
    .tournament__tab-slide .tab-title-right {
        display: flex;
        align-items: center;
        gap: 4.5px;
        padding: 4.5px;
        border-radius: 12px;
        background: var(--post-card-bg, rgba(255, 255, 255, 0.04));
        border: none;
        box-shadow: none;
        direction: rtl;
        width: 100%;
        min-height: 42px;
        box-sizing: border-box;
        overflow-x: auto;
        scrollbar-width: none;
        -ms-overflow-style: none;
    }

    #tabs::-webkit-scrollbar,
    .tournament__tab-slide .tab-title-right::-webkit-scrollbar {
        display: none;
    }

    body.light-mode #tabs,
    body.light-mode .tournament__tab-slide .tab-title-right {
        background: #f5f5f5;
        border: none;
        box-shadow: none;
    }

    /* Tab Items (Toggle) */
    .tournament__tab-slide .tab-title-berakrt {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 1 0 auto;
        width: auto;
        height: 33px;
        min-height: 33px;
        padding: 0 16px;
        border-radius: 8px;
        border: none;
        background: transparent;
        color: #f7f7f7;
        font-family: var(--font-family-yekan, "Yekan Bakh FaNum VF", Tahoma, sans-serif);
        font-size: 14px;
        font-weight: 450;
        line-height: 20px;
        cursor: pointer;
        user-select: none;
        white-space: nowrap;
        margin: 0;
        transition: color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
        position: relative;
    }

    .tournament__tab-slide .tab-title-berakrt::before,
    .tournament__tab-slide .tab-title-berakrt::after {
        display: none !important;
        content: none !important;
    }

    .tournament__tab-slide .tab-title-berakrt:hover {
        color: #ffffff;
    }

    /* Dark Mode Active Tab */
    .tournament__tab-slide .tab-title-berakrt.active {
        background: #f5f5f5;
        color: #181d27;
        font-weight: 450;
        box-shadow: 0 0 16px rgba(255, 255, 255, 0.25);
    }

    .tournament__tab-slide .tab-title-berakrt.active:hover {
        color: #181d27;
    }

    /* Light Mode Inactive Tabs */
    body.light-mode .tournament__tab-slide .tab-title-berakrt {
        color: #181d27;
        background: transparent;
        border: none;
        box-shadow: none;
    }

    body.light-mode .tournament__tab-slide .tab-title-berakrt:hover {
        color: #000000;
        background: transparent;
    }

    /* Light Mode Active Tab */
    body.light-mode .tournament__tab-slide .tab-title-berakrt.active {
        background: #181d27;
        color: #fafafa;
        font-weight: 450;
        border: none;
        box-shadow: none;
    }

    body.light-mode .tournament__tab-slide .tab-title-berakrt.active:hover {
        color: #ffffff;
    }

    .leaderboard-wrapper table {
        @apply leaderboard-table;
    }

    .tournament-awards-figma {
        background: transparent;
        border: none;
        border-radius: 0;
        margin-top: 32px;
        padding: 0;
    }

    .tournament-awards-figma__podium {
        display: grid;
        gap: 24px;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        margin-bottom: 36px;
        align-items: end;
    }

    .tournament-awards-figma__card {
        position: relative;
        padding-top: 80px;
    }

    .tournament-awards-figma__card.platform-box {
        display: flex;
        flex-direction: column;
        align-items: center;
        width: 100%;
    }

    .platform-rank-1.tournament-awards-figma__card {
        z-index: 3;
    }

    .tournament-awards-figma__avatar-wrap {
        position: absolute;
        top: 0;
        left: 50%;
        transform: translateX(-50%);
        text-align: center;
        z-index: 5;
    }

    .tournament-awards-figma__avatar-wrap .avatar-wrapper-box {
        margin-bottom: 0;
    }

    .tournament-awards-figma__avatar-wrap .avatar-card {
        width: 114px;
        height: 114px;
    }

    .platform-rank-1 .tournament-awards-figma__avatar-wrap .avatar-card {
        width: 122px;
        height: 122px;
    }

    .tournament-awards-figma__player-name {
        color: #fff;
        font-size: 24px;
        font-weight: 400;
        line-height: 32px;
        margin-top: 14px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 240px;
    }

    .tournament-awards-figma__player-handle {
        display: none;
    }

    .tournament-awards-figma__body {
        background: linear-gradient(180deg, #392025 0%, #23181a 45%, rgba(10, 11, 13, 0) 100%);
        border-left: 1px solid rgba(255, 255, 255, 0.05);
        border-right: 1px solid rgba(255, 255, 255, 0.05);
        border-top: 1px solid rgba(255, 255, 255, 0.07);
        border-bottom: none;
        border-radius: 0 0 16px 16px;
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
        padding: 75px 20px 24px;
        min-height: 345px;
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        width: 100%;
    }

    .platform-rank-1 .tournament-awards-figma__body {
        min-height: 375px;
    }

    .tournament-awards-figma__podium-shell {
        position: relative;
        width: 100%;
        z-index: 1;
    }

    .tournament-awards-figma__podium-top {
        width: 100%;
        height: 32px;
        display: block;
        margin-bottom: -1px;
    }

    .tournament-awards-figma__headline {
        text-align: center;
        margin-bottom: 20px;
        display: flex;
        flex-direction: column;
        align-items: center;
    }

    .tournament-awards-figma__headline img {
        width: 47px;
        height: 47px;
        margin-bottom: 8px;
        object-fit: contain;
    }

    .tournament-awards-figma__headline .img-rank-1 {
        width: 177px;
        height: auto;
        max-height: 81px;
    }

    .tournament-awards-figma__headline strong {
        color: #fff;
        display: block;
        font-size: 16px;
        line-height: 24px;
        font-weight: 700;
    }

    .platform-rank-1 .tournament-awards-figma__headline strong {
        display: none;
    }

    .tournament-awards-figma__stats {
        display: flex;
        flex-direction: row-reverse;
        gap: 8px;
        width: 100%;
        max-width: 220px;
        margin-bottom: 16px;
    }

    .tournament-awards-figma__stats > * {
        flex: 1 1 0;
        min-width: 0;
    }

    .tournament-awards-figma__stat {
        background: rgba(148, 150, 156, 0.10);
        border-radius: 12px;
        padding: 8px 6px;
        text-align: center;
    }

    .tournament-awards-figma__stat-value {
        color: #fff;
        display: block;
        font-size: 16px;
        font-weight: 600;
        line-height: 24px;
    }

    .tournament-awards-figma__stat-label {
        color: #cecfd2;
        display: block;
        font-size: 12px;
        line-height: 19px;
        margin-top: 4px;
    }

    .tournament-awards-figma__divider {
        display: none;
    }

    .tournament-awards-figma__prize {
        align-items: baseline;
        display: flex;
        gap: 6px;
        justify-content: center;
        margin-bottom: 16px;
    }

    .tournament-awards-figma__prize-amount {
        color: #f10039;
        font-size: 30px;
        font-weight: 600;
        letter-spacing: -0.02em;
        line-height: 38px;
    }

    .platform-rank-1 .tournament-awards-figma__prize-amount {
        font-size: 36px;
        line-height: 44px;
    }

    .tournament-awards-figma__prize-currency {
        color: #f7f7f7;
        font-size: 12px;
        line-height: 19px;
    }

    .tournament-awards-figma__actions {
        display: flex;
        gap: 12px;
        justify-content: center;
        align-items: center;
        flex-wrap: wrap;
    }

    .tournament-awards-figma__action,
    .tournament-awards-figma__action:focus,
    .tournament-awards-figma__action:hover {
        align-items: center;
        color: #f7f7f7;
        display: inline-flex;
        font-size: 12px;
        gap: 6px;
        line-height: 18px;
        text-decoration: none;
        background: transparent;
        border: none;
        padding: 4px 8px;
        cursor: pointer;
        transition: opacity 0.2s;
    }

    .tournament-awards-figma__action:hover {
        opacity: 0.85;
        color: #fff;
    }

    .tournament-awards-figma__action.is-disabled {
        cursor: not-allowed;
        opacity: 0.45;
        pointer-events: none;
    }

    .tournament-awards-figma__action-icon {
        display: block;
        flex-shrink: 0;
        width: 16px;
        height: 16px;
    }

    .tournament-awards-figma__action-icon.is-active {
        color: #f10039;
    }

    .tournament-awards-figma__table {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .tournament-awards-figma__table-header,
    .tournament-awards-figma__table-row {
        display: grid;
        grid-template-columns: 48px minmax(200px, 1.8fr) 94px 94px 94px 110px minmax(190px, 1fr);
        align-items: center;
        gap: 12px;
    }

    .tournament-awards-figma__table-header {
        color: #94969c;
        font-size: 14px;
        line-height: 20px;
        padding: 0 16px 6px;
    }

    .tournament-awards-figma__th-rank,
    .tournament-awards-figma__th-win,
    .tournament-awards-figma__th-loss,
    .tournament-awards-figma__th-draw,
    .tournament-awards-figma__th-prize {
        text-align: center;
    }

    .tournament-awards-figma__th-player {
        padding-right: 42px;
        text-align: right;
    }

    .tournament-awards-figma__table-row {
        background: rgba(241, 0, 57, 0.05);
        border: none;
        border-radius: 12px;
        padding: 6px 16px;
        height: 50px;
    }

    .tournament-awards-figma__rank,
    .tournament-awards-figma__metric {
        color: #f7f7f7;
        font-size: 14px;
        font-weight: 500;
        line-height: 20px;
        text-align: center;
    }

    .tournament-awards-figma__prize-cell {
        color: #f10039;
        font-size: 14px;
        font-weight: 500;
        line-height: 20px;
        text-align: center;
        white-space: nowrap;
    }

    .tournament-awards-figma__player {
        display: flex;
        align-items: center;
        gap: 10px;
        overflow: hidden;
    }

    .tournament-awards-figma__player-meta {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 8px;
        overflow: hidden;
        text-align: right;
    }

    .tournament-awards-figma__player-meta strong {
        color: #f7f7f7;
        display: block;
        font-size: 12px;
        font-weight: 500;
        line-height: 18px;
        white-space: nowrap;
    }

    .tournament-awards-figma__player-meta span {
        color: #94969c;
        display: block;
        font-size: 12px;
        line-height: 16px;
        direction: ltr;
        white-space: nowrap;
    }

    .tournament-awards-figma__player-avatar {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        object-fit: cover;
        flex-shrink: 0;
    }

    .tournament-awards-figma__row-actions {
        display: flex;
        align-items: center;
        gap: 12px;
        justify-content: center;
        flex-wrap: wrap;
    }

    .tournament-awards-figma__empty {
        align-items: center;
        color: #535862;
        display: flex;
        flex-direction: column;
        justify-content: center;
        min-height: 320px;
        padding: 16px 0 8px;
        text-align: center;
    }

    .tournament-awards-figma__empty-visual {
        width: 250px;
        height: 200px;
        opacity: 0.3;
        position: relative;
        margin-bottom: 8px;
    }

    .tournament-awards-figma__empty-layer,
    .tournament-awards-figma__empty-search,
    .tournament-awards-figma__empty-line {
        position: absolute;
        display: block;
        max-width: none;
    }

    .tournament-awards-figma__empty-layer {
        inset: 32.5% 14.4% 32.5% 18.8%;
        width: 167px;
        height: 70px;
    }

    .tournament-awards-figma__empty-search {
        inset: 33% 31.04% 24.81% 34.8%;
        width: 86px;
        height: 84px;
    }

    .tournament-awards-figma__empty-line--one {
        top: 46%;
        right: 25%;
        bottom: 50.11%;
        left: 65.33%;
        width: 24px;
        height: 8px;
    }

    .tournament-awards-figma__empty-line--two {
        inset: 56.5% 66.33% 39.11% 20.91%;
        width: 32px;
        height: 9px;
    }

    .tournament-awards-figma__empty-text {
        color: #535862;
        font-size: 18px;
        font-weight: 325;
        line-height: 28px;
    }

    .user-comments-tournoment {
        background: rgba(9, 11, 16, 0.96);
        border: 1px solid rgba(255, 255, 255, 0.06);
        border-radius: 32px;
        padding: 24px;
        position: relative;
        overflow: hidden;
    }

    /* Make hashtag textarea match cm-input style */
    #captureArea .cm-input-area textarea {
        width: 100%;
        background: transparent;
        border: none;
        outline: none;
        color: inherit;
        font-family: inherit;
        font-size: 14px;
        resize: vertical;
        min-height: 80px;
        padding: 6px 0;
        direction: rtl;
    }
    #captureArea .cm-input-area textarea::placeholder { color: rgba(255,255,255,.35); }
    body.light-mode #captureArea .cm-input-area textarea { color: #181d27; }
    body.light-mode #captureArea .cm-input-area textarea::placeholder { color: #888; }

    .user-comments-tournoment__header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        padding-bottom: 16px;
        margin-bottom: 20px;
        gap: 16px;
        flex-wrap: wrap;
    }

    .user-comments-tournoment__header-right span {
        color: #f10039;
        display: block;
        font-size: 13px;
        font-weight: 700;
        line-height: 20px;
    }

    .user-comments-tournoment__header-right em {
        color: #fff;
        display: block;
        font-size: 24px;
        font-style: normal;
        font-weight: 800;
        line-height: 32px;
        margin-top: 4px;
    }

    .user-comments-tournoment__header-left {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        color: #7f8597;
        font-size: 13px;
        line-height: 20px;
    }

    .comments__select select {
        background: rgba(255, 255, 255, 0.08);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 10px;
        color: #fff;
        min-width: 108px;
        padding: 8px 12px;
    }

    .comments__select select option {
        background: #090b10;
        color: #fff;
    }

    .user-comments-tournoment__submit {
        background: rgba(255, 255, 255, 0.03);
        border: 1px solid rgba(255, 255, 255, 0.06);
        border-radius: 24px;
        padding: 18px;
        margin-bottom: 24px;
    }

    .user-comments-tournoment__submit-top {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 16px;
    }

    .user-comments-tournoment__submit-top figure {
        margin: 0;
    }

    .user-comments-tournoment__submit-top img {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        object-fit: cover;
        border: 1px solid rgba(255, 255, 255, 0.12);
    }

    .user-comments-tournoment__submit-top em {
        color: #fff;
        font-size: 14px;
        font-style: normal;
        font-weight: 700;
        line-height: 22px;
    }

    .user-comments-tournoment__submit-top em > span {
        display: block;
        color: #7f8597;
        font-size: 12px;
        font-weight: 500;
        margin-top: 4px;
    }

    .user-comments-tournoment__submit-content {
        display: flex;
        gap: 16px;
        align-items: flex-start;
    }

    .user-comments-tournoment__submit-content-left {
        flex: 1 1 auto;
    }

    .user-comments-tournoment__submit-content-left input,
    .user-comments-tournoment__submit-content-left textarea {
        width: 100%;
        background: rgba(255, 255, 255, 0.06);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 14px;
        color: #fff;
        padding: 12px 14px;
        margin-bottom: 12px;
    }

    .user-comments-tournoment__submit-content-left input::placeholder,
    .user-comments-tournoment__submit-content-left textarea::placeholder {
        color: #7f8597;
    }

    .user-comments-tournoment__submit-content-right {
        flex: 0 0 auto;
    }

    .user-comments-tournoment__submit-content-right button {
        background: linear-gradient(180deg, #f10039 0%, #8b0021 100%);
        border: 0;
        border-radius: 14px;
        color: #fff;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 14px;
        font-weight: 700;
        min-height: 48px;
        padding: 0 18px;
        box-shadow: 0 10px 24px rgba(139, 0, 33, 0.28);
    }

    .user-comments-tournoment__content {
        display: flex;
        flex-wrap: wrap;
        gap: 16px;
        align-items: flex-start;
        background: rgba(26, 15, 20, 0.68);
        border: 1px solid rgba(255, 255, 255, 0.06);
        border-radius: 24px;
        padding: 18px;
        margin-bottom: 14px;
        backdrop-filter: blur(14px);
    }

    .user-comments-tournoment__content.isReply {
        display: none;
        margin-right: 52px;
        background: rgba(20, 23, 31, 0.74);
    }

    .user-comments-tournoment__content.isReply.show {
        display: flex;
    }

    .user-comments-tournoment__date-avatar {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 6px;
        min-width: 54px;
        color: #7f8597;
        font-size: 12px;
        line-height: 16px;
    }

    .user-comments-tournoment__content-profil {
        margin: 0;
        width: 44px;
        height: 44px;
    }

    .user-comments-tournoment__content-profil img {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        object-fit: cover;
        border: 1px solid rgba(255, 255, 255, 0.12);
    }

    .user-comments-tournoment__date-avatar em {
        color: #fff;
        font-style: normal;
        font-size: 14px;
        font-weight: 700;
        line-height: 20px;
    }

    .user-comments-tournoment__content-left {
        flex: 1 1 0;
        min-width: 0;
    }

    .user-comments-tournoment__content-left-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
        margin-bottom: 10px;
        flex-wrap: wrap;
    }

    .user-comments-tournoment__content-posted-by,
    .user-comments-tournoment__content-title {
        color: #fff;
        font-size: 14px;
        font-style: normal;
        line-height: 22px;
    }

    .user-comments-tournoment__content-posted-by {
        font-weight: 700;
    }

    .user-comments-tournoment__content-posted-by a {
        color: #fff;
        text-decoration: none;
    }

    .user-comments-tournoment__content-title {
        color: #e3f071;
        font-weight: 600;
    }

    .user-comments-tournoment__content-text {
        color: #cfd3dd;
        font-size: 14px;
        line-height: 28px;
        margin: 0;
    }

    .comments__footer {
        width: 100%;
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 14px !important;
    }

    .comments__like,
    .comments__reply {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: #7f8597;
        cursor: pointer;
        font-size: 12px;
        line-height: 18px;
        transition: color 0.2s ease, background-color 0.2s ease;
        padding: 6px 10px;
        border-radius: 10px;
    }

    .comments__like:hover,
    .comments__reply:hover,
    .comments__like.active,
    .comments__show-replies.showing {
        color: #fff;
        background: rgba(255, 255, 255, 0.06);
    }

    .comments__like .counter {
        color: inherit;
        font-style: normal;
        font-weight: 700;
    }

    .comments__dropdown-toggle {
        color: #7f8597;
        cursor: pointer;
        margin-right: auto;
        padding: 6px;
    }

    .comments__dropdown-menu {
        width: 100%;
        display: none;
        flex-direction: column;
        gap: 8px;
        margin-top: 10px;
    }

    .comments__dropdown-menu.active {
        display: flex;
    }

    .comments__dropdown-item {
        justify-content: flex-start;
        width: 100%;
        margin: 0 !important;
    }

    .comments__pagination {
        display: flex;
        justify-content: center;
        gap: 8px;
        flex-wrap: wrap;
        margin-top: 16px;
    }

    .comments__pagination .news-tournoment__footer-number,
    .comments__pagination .reports-tournoment__footer-number {
        display: flex;
        justify-content: center;
        gap: 8px;
        width: 100%;
    }

    .comments__pagination span {
        align-items: center;
        background: rgba(255, 255, 255, 0.04);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 10px;
        color: #fff;
        cursor: pointer;
        display: inline-flex;
        height: 36px;
        justify-content: center;
        min-width: 36px;
        padding: 0 10px;
    }

    .comments__pagination span.active {
        background: rgba(241, 0, 57, 0.18);
        border-color: rgba(241, 0, 57, 0.28);
        color: #fff;
    }

    body.light-mode .user-comments-tournoment {
        background: rgba(255, 255, 255, 0.96);
        border-color: rgba(0, 0, 0, 0.06);
    }

    body.light-mode .user-comments-tournoment__header {
        border-bottom-color: #e9eaeb;
    }

    body.light-mode .user-comments-tournoment__header-right em,
    body.light-mode .user-comments-tournoment__content-posted-by,
    body.light-mode .user-comments-tournoment__content-posted-by a {
        color: #181d27;
    }

    body.light-mode .user-comments-tournoment__header-left,
    body.light-mode .user-comments-tournoment__submit-top em > span,
    body.light-mode .user-comments-tournoment__date-avatar,
    body.light-mode .comments__like,
    body.light-mode .comments__reply {
        color: #717680;
    }

    body.light-mode .comments__select select,
    body.light-mode .user-comments-tournoment__submit,
    body.light-mode .user-comments-tournoment__submit-content-left input,
    body.light-mode .user-comments-tournoment__submit-content-left textarea {
        background: rgba(255, 255, 255, 0.92);
        border-color: #e9eaeb;
        color: #181d27;
    }

    body.light-mode .user-comments-tournoment__submit-content-left input::placeholder,
    body.light-mode .user-comments-tournoment__submit-content-left textarea::placeholder {
        color: #717680;
    }

    body.light-mode .user-comments-tournoment__content {
        background: rgba(255, 255, 255, 0.94);
        border-color: #e9eaeb;
    }

    body.light-mode .user-comments-tournoment__content.isReply {
        background: #f9fafb;
    }

    body.light-mode .user-comments-tournoment__date-avatar em,
    body.light-mode .user-comments-tournoment__content-title {
        color: #181d27;
    }

    body.light-mode .user-comments-tournoment__content-text {
        color: #414651;
    }

    body.light-mode .comments__like:hover,
    body.light-mode .comments__reply:hover,
    body.light-mode .comments__like.active {
        color: #181d27;
        background: rgba(241, 0, 57, 0.06);
    }

    body.light-mode .comments__pagination span {
        background: #fff;
        border-color: #e9eaeb;
        color: #181d27;
    }

    body.light-mode .comments__pagination span.active {
        background: rgba(241, 0, 57, 0.1);
        border-color: rgba(241, 0, 57, 0.2);
    }

    body.light-mode .tournament-awards-figma {
        background: transparent;
        border: none;
        box-shadow: none;
    }

    body.light-mode .tournament-awards-figma__body {
        background: linear-gradient(180deg, #f3e6e9 0%, #dec4ca 45%, rgba(255, 255, 255, 0) 100%);
        border-left: 1px solid rgba(0, 0, 0, 0.04);
        border-right: 1px solid rgba(0, 0, 0, 0.04);
        border-top: 1px solid rgba(0, 0, 0, 0.05);
        box-shadow: none;
    }

    body.light-mode .tournament-awards-figma__podium-top stop:first-child {
        stop-color: #f3e6e9;
    }

    body.light-mode .tournament-awards-figma__podium-top stop:last-child {
        stop-color: #dec4ca;
    }

    body.light-mode .tournament-awards-figma__player-name,
    body.light-mode .tournament-awards-figma__headline strong,
    body.light-mode .tournament-awards-figma__stat-value,
    body.light-mode .tournament-awards-figma__rank,
    body.light-mode .tournament-awards-figma__metric,
    body.light-mode .tournament-awards-figma__player-meta strong {
        color: #181d27;
    }

    body.light-mode .tournament-awards-figma__player-handle,
    body.light-mode .tournament-awards-figma__stat-label,
    body.light-mode .tournament-awards-figma__player-meta span,
    body.light-mode .tournament-awards-figma__empty,
    body.light-mode .tournament-awards-figma__empty-text,
    body.light-mode .tournament-awards-figma__table-header,
    body.light-mode .tournament-awards-figma__prize-currency {
        color: #7b8090;
    }

    body.light-mode .tournament-awards-figma__stat {
        background: rgba(148, 150, 156, 0.12);
        border: none;
    }

    body.light-mode .tournament-awards-figma__prize-amount,
    body.light-mode .tournament-awards-figma__prize-cell {
        color: #f10039;
    }

    body.light-mode .tournament-awards-figma__action,
    body.light-mode .tournament-awards-figma__action:focus,
    body.light-mode .tournament-awards-figma__action:hover {
        color: #181d27;
    }

    body.light-mode .tournament-awards-figma__action:hover {
        opacity: 0.8;
    }

    body.light-mode .tournament-awards-figma__action.is-disabled {
        color: #a6abba;
    }

    body.light-mode .tournament-awards-figma__table-row {
        background: rgba(241, 0, 57, 0.04);
        border: 1px solid rgba(0, 0, 0, 0.04);
        box-shadow: none;
    }

    body.light-mode .platform-rank-1 .tournament-awards-figma__avatar-wrap .avatar-aura::before {
        box-shadow: 0 4px 40px 8px rgba(255, 215, 0, 0.25);
    }

    body.light-mode .platform-rank-2 .tournament-awards-figma__avatar-wrap .avatar-aura::before {
        box-shadow: 0 4px 40px 8px rgba(192, 192, 192, 0.18);
    }

    body.light-mode .platform-rank-3 .tournament-awards-figma__avatar-wrap .avatar-aura::before {
        box-shadow: 0 4px 40px 8px rgba(205, 127, 50, 0.18);
    }

    body.light-mode .tournament-awards-figma__empty-visual {
        opacity: 0.22;
    }

    @media (max-width: 991px) {
        #tabs,
        .tournament__tab-slide .tab-title-right,
        body.light-mode #tabs {
            padding: 4.5px;
            border-radius: 12px;
            gap: 4px;
        }

        .tournament__tab-slide .tab-title-berakrt,
        body.light-mode .tab-title-berakrt {
            min-height: 33px;
            height: 33px;
            font-size: 13px;
            padding: 0 12px;
            flex-shrink: 0;
            border-radius: 8px;
        }

        .tournament-awards-figma {
            margin-top: 16px;
            padding: 0;
            border-radius: 0;
        }

        .tournament-awards-figma__podium {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 12px;
            align-items: end;
            margin-bottom: 24px;
            padding: 0;
            overflow: visible;
        }

        .tournament-awards-figma__card {
            flex: unset;
            min-width: 0;
            padding-top: 52px;
        }

        .platform-rank-1.tournament-awards-figma__card {
            padding-top: 58px;
        }

        .tournament-awards-figma__avatar-wrap {
            width: 100%;
        }

        .tournament-awards-figma__avatar-wrap .avatar-card {
            width: 56px;
            height: 56px;
        }

        .platform-rank-1 .tournament-awards-figma__avatar-wrap .avatar-card {
            width: 56px;
            height: 56px;
        }

        .tournament-awards-figma__avatar-wrap .avatar-aura::before {
            border-width: 2px;
        }

        .tournament-awards-figma__avatar-wrap .avatar-aura::after {
            inset: 3px;
            border-width: 2px;
        }

        .tournament-awards-figma__avatar-wrap .avatar-image {
            inset: 5px;
        }

        .tournament-awards-figma__player-name {
            font-size: 12px;
            font-weight: 500;
            line-height: 18px;
            margin-top: 4px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            /*max-width: 105px;*/
        }

        .tournament-awards-figma__player-handle {
            display: none;
        }

        .tournament-awards-figma__podium-top {
            height: 14px;
        }

        .tournament-awards-figma__body {
            border-radius: 0 0 10px 10px;
            padding: 16px 4px 10px;
            min-height: 143px;
        }

        .platform-rank-1 .tournament-awards-figma__body {
            min-height: 161px;
            padding-top: 20px;
        }

        .tournament-awards-figma__headline {
            margin-bottom: 4px;
        }

        .tournament-awards-figma__headline img {
            width: 23px;
            height: 23px;
            margin-bottom: 2px;
        }

        .tournament-awards-figma__headline .img-rank-1 {
            width: 98px;
            height: auto;
            max-height: 45px;
            margin-bottom: 2px;
        }

        .tournament-awards-figma__headline strong {
            display: none;
        }

        .tournament-awards-figma__stats {
            display: flex;
            justify-content: center;
            margin-bottom: 6px;
            max-width: none;
        }

        .tournament-awards-figma__stat--draw,
        .tournament-awards-figma__stat--lose {
            display: none;
        }

        .tournament-awards-figma__stat--win {
            display: inline-flex;
            flex-direction: row;
            align-items: center;
            justify-content: center;
            gap: 4px;
            padding: 3px 8px;
            border-radius: 8px;
            background: rgba(148, 150, 156, 0.10);
            width: auto;
        }

        .tournament-awards-figma__stat--win .tournament-awards-figma__stat-value {
            font-size: 13px;
            font-weight: 600;
            line-height: 18px;
        }

        .tournament-awards-figma__stat--win .tournament-awards-figma__stat-label {
            color: #cecfd2;
            font-size: 11px;
            line-height: 14px;
            margin-top: 0;
        }

        body.light-mode .tournament-awards-figma__stat--win .tournament-awards-figma__stat-label {
            color: #7b8090;
        }

        .tournament-awards-figma__divider {
            display: none;
        }

        .tournament-awards-figma__prize {
            gap: 4px;
            margin: 4px 0 6px;
        }

        .tournament-awards-figma__prize-amount {
            font-size: 16px;
            font-weight: 600;
            line-height: 22px;
        }

        .platform-rank-1 .tournament-awards-figma__prize-amount {
            font-size: 16px;
            line-height: 22px;
        }

        .tournament-awards-figma__prize-currency {
            font-size: 11px;
            line-height: 14px;
            writing-mode: vertical-rl;
            transform: rotate(180deg);
        }

        .tournament-awards-figma__actions {
            gap: 6px;
            margin-top: 2px;
        }

        .tournament-awards-figma__action,
        .tournament-awards-figma__action:focus,
        .tournament-awards-figma__action:hover {
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 8px;
            padding: 0;
            color: #f7f7f7;
            background: transparent;
            border: none;
        }

        body.light-mode .tournament-awards-figma__action,
        body.light-mode .tournament-awards-figma__action:focus,
        body.light-mode .tournament-awards-figma__action:hover {
            color: #181d27;
        }

        .tournament-awards-figma__action span {
            display: none;
        }

        /* Mobile Table */
        .tournament-awards-figma__table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 8px 6px;
            color: #94969c;
            font-size: 14px;
            line-height: 20px;
        }

        .tournament-awards-figma__th-win,
        .tournament-awards-figma__th-loss,
        .tournament-awards-figma__th-draw,
        .tournament-awards-figma__th-actions {
            display: none;
        }

        .tournament-awards-figma__th-rank {
            width: 33px;
            text-align: right;
        }

        .tournament-awards-figma__th-player {
            flex: 1;
            text-align: right;
            padding-right: 12px;
        }

        .tournament-awards-figma__th-prize {
            /*text-align: left;*/
            width: 100px;
        }

        .tournament-awards-figma__table-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 6px 10px;
            background: rgba(241, 0, 57, 0.05);
            border: none;
            border-radius: 12px;
            height: 50px;
            min-height: 50px;
            gap: 8px;
        }

        .tournament-awards-figma__metric {
            display: none;
        }

        .tournament-awards-figma__rank {
            width: 24px;
            text-align: right;
            font-size: 14px;
            font-weight: 500;
            line-height: 20px;
            color: #f7f7f7;
            flex-shrink: 0;
        }

        body.light-mode .tournament-awards-figma__rank {
            color: #181d27;
        }

        .tournament-awards-figma__player {
            flex: 1;
            display: flex;
            align-items: center;
            gap: 8px;
            overflow: hidden;
            min-width: 0;
        }

        .tournament-awards-figma__player-avatar {
            width: 32px;
            height: 32px;
            flex-shrink: 0;
        }

        .tournament-awards-figma__player-meta {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            overflow: hidden;
            gap: 0;
        }

        .tournament-awards-figma__player-meta strong {
            font-size: 12px;
            font-weight: 500;
            line-height: 18px;
            color: #f7f7f7;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 90px;
        }

        body.light-mode .tournament-awards-figma__player-meta strong {
            color: #181d27;
        }

        .tournament-awards-figma__player-meta span {
            font-size: 11px;
            line-height: 14px;
            color: #94969c;
            white-space: nowrap;
            direction: ltr;
        }

        .tournament-awards-figma__prize-cell {
            color: #f10039;
            font-size: 12px;
            font-weight: 500;
            line-height: 18px;
            white-space: nowrap;
            flex-shrink: 0;
            text-align: center;
            margin: 0 4px;
        }

        .tournament-awards-figma__row-actions {
            display: flex;
            align-items: center;
            gap: 4px;
            flex-shrink: 0;
        }

        .tournament-awards-figma__row-actions .tournament-awards-figma__action {
            width: 32px;
            height: 32px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #f7f7f7;
            background: transparent;
            border: none;
        }

        body.light-mode .tournament-awards-figma__row-actions .tournament-awards-figma__action {
            color: #181d27;
        }

        .tournament-awards-figma__empty {
            min-height: 260px;
        }

        .user-comments-tournoment {
            padding: 16px;
            border-radius: 24px;
        }

        .user-comments-tournoment__header {
            align-items: flex-start;
            flex-direction: column;
        }

        .user-comments-tournoment__submit-content {
            flex-direction: column-reverse;
        }

        .user-comments-tournoment__submit-content-right,
        .user-comments-tournoment__submit-content-right button {
            width: 100%;
        }

        .user-comments-tournoment__content {
            padding: 14px;
            gap: 12px;
        }

        .user-comments-tournoment__content.isReply {
            margin-right: 20px;
        }

        .comments__footer {
            gap: 4px;
            justify-content: flex-start;
        }
    }

    /* ==========================================================================
       Tournament Gallery (Figma Pixel-Perfect Implementation)
       Node IDs: 303:76290 (Dark Mode), 327:19721 (Light Mode)
       ========================================================================== */
    .tournament-gallery-figma {
        width: 100%;
        margin-top: 24px;
        margin-bottom: 40px;
        direction: rtl;
    }

    .tournament-gallery-grid {
        display: flex;
        flex-direction: column;
        gap: 8px;
        width: 100%;
    }

    .tournament-gallery-row {
        width: 100%;
        display: flex;
        gap: 8px;
    }

    /* Row 1: Hero Media (Full Width) */
    .tournament-gallery-row--hero {
        height: 448px;
    }

    .tournament-gallery-card--hero {
        height: 100%;
        border-radius: 14px;
    }

    /* Row 2: Triplet Row (3 Columns) */
    .tournament-gallery-row--triplet {
        height: 354px;
        display: grid;
        grid-template-columns: 318.5fr 428fr 301.5fr;
        gap: 8px;
    }

    .tournament-gallery-row--triplet .tournament-gallery-card {
        height: 100%;
        border-radius: 12px;
    }

    /* Row 3: Asymmetric Row (Stacked right, Tall left in RTL) */
    .tournament-gallery-row--asymmetric {
        height: 642px;
        display: grid;
        grid-template-columns: 445fr 611fr;
        gap: 8px;
    }

    .tournament-gallery-col--stacked {
        display: flex;
        flex-direction: column;
        gap: 8px;
        height: 100%;
    }

    .tournament-gallery-col--stacked .tournament-gallery-card {
        height: calc((100% - 8px) / 2);
        border-radius: 13px;
    }

    .tournament-gallery-col--tall {
        height: 100%;
    }

    .tournament-gallery-col--tall .tournament-gallery-card {
        height: 100%;
        border-radius: 13px;
    }

    /* Gallery Cards Common */
    .tournament-gallery-card {
        width:100%;
        position: relative;
        overflow: hidden;
        background: rgba(255, 255, 255, 0.03);
        border: 1px solid rgba(255, 255, 255, 0.08);
        box-shadow: 0 16px 36px rgba(0, 0, 0, 0.35);
        transition: transform 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease;
    }

    .tournament-gallery-card:hover {
        border-color: rgba(241, 0, 57, 0.4);
        box-shadow: 0 20px 42px rgba(0, 0, 0, 0.45);
        transform: translateY(-2px);
    }

    .tournament-gallery-card__link {
        display: block;
        width: 100%;
        height: 100%;
        position: relative;
        overflow: hidden;
        text-decoration: none;
    }

    .tournament-gallery-card__figure {
        margin: 0;
        width: 100%;
        height: 100%;
        position: relative;
        overflow: hidden;
    }

    .tournament-gallery-card__figure img,
    .tournament-gallery-card__figure video {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.45s cubic-bezier(0.2, 0.8, 0.2, 1);
    }

    .tournament-gallery-card:hover .tournament-gallery-card__figure img,
    .tournament-gallery-card:hover .tournament-gallery-card__figure video {
        transform: scale(1.04);
    }

    .tournament-gallery-card__overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(180deg, rgba(10, 12, 16, 0.05) 0%, rgba(10, 12, 16, 0.5) 100%);
        pointer-events: none;
        transition: opacity 0.25s ease;
    }

    .tournament-gallery-card:hover .tournament-gallery-card__overlay {
        opacity: 0.7;
    }

    /* Play Buttons */
    .tournament-gallery-card__play-btn {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 64px;
        height: 64px;
        display: flex;
        align-items: center;
        justify-content: center;
        pointer-events: none;
        z-index: 2;
        transition: transform 0.3s cubic-bezier(0.2, 0.8, 0.2, 1);
        filter: drop-shadow(0 6px 12px rgba(0, 0, 0, 0.3));
    }

    .tournament-gallery-card__play-btn img {
        width: 100%;
        height: 100%;
        display: block;
    }

    .tournament-gallery-card__play-btn--hero {
        width: 121px;
        height: 121px;
        filter: drop-shadow(0 9px 9px rgba(0, 0, 0, 0.25));
    }

    .tournament-gallery-card__play-btn--tall {
        width: 84px;
        height: 84px;
    }

    .tournament-gallery-card:hover .tournament-gallery-card__play-btn {
        transform: translate(-50%, -50%) scale(1.1);
    }

    /* Corner Badge (Video / Picture) */
    .tournament-gallery-card__badge {
        position: absolute;
        top: 14px;
        right: 14px;
        width: 32px;
        height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        background: rgba(18, 21, 28, 0.75);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        border: 1px solid rgba(255, 255, 255, 0.12);
        color: #ffffff;
        font-size: 14px;
        z-index: 2;
        transition: border-color 0.2s ease, transform 0.2s ease;
    }

    .tournament-gallery-card__badge--video {
        color: #f10039;
    }

    .tournament-gallery-card:hover .tournament-gallery-card__badge {
        border-color: rgba(241, 0, 57, 0.5);
        transform: scale(1.05);
    }

    /* Fullscreen Zoom Pill */
    .tournament-gallery-card__zoom {
        position: absolute;
        bottom: 14px;
        left: 14px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 8px;
        background: rgba(18, 21, 28, 0.8);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        border: 1px solid rgba(255, 255, 255, 0.12);
        color: #ffffff;
        font-size: 12px;
        font-weight: 500;
        z-index: 2;
        opacity: 0;
        transform: translateY(6px);
        transition: opacity 0.25s ease, transform 0.25s ease;
        pointer-events: none;
    }

    .tournament-gallery-card__zoom i {
        font-size: 14px;
        color: #f10039;
    }

    .tournament-gallery-card:hover .tournament-gallery-card__zoom {
        opacity: 1;
        transform: translateY(0);
    }

    /* Centered RTL Pagination */
    .tournament-gallery-pagination {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        margin: 36px auto 16px;
        width: 100%;
    }

    .tournament-gallery-pagination__numbers {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .tournament-gallery-pagination__btn {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        border: 1px solid transparent;
        background: transparent;
        color: rgba(255, 255, 255, 0.85);
        font-family: var(--font-family-yekan, "Yekan Bakh FaNum VF", Tahoma, sans-serif);
        font-size: 16px;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s ease;
        padding: 0;
        outline: none;
    }

    .tournament-gallery-pagination__btn:hover:not(:disabled):not(.is-disabled) {
        background: rgba(255, 255, 255, 0.06);
        color: #ffffff;
    }

    .tournament-gallery-pagination__btn.is-active {
        background: rgba(255, 255, 255, 0.10);
        border-color: rgba(255, 255, 255, 0.12);
        color: #ffffff;
        font-weight: 600;
        cursor: default;
    }

    .tournament-gallery-pagination__btn--prev,
    .tournament-gallery-pagination__btn--next {
        background: rgba(255, 255, 255, 0.05);
        border-color: rgba(255, 255, 255, 0.08);
        color: #ffffff;
    }

    .tournament-gallery-pagination__btn--prev:hover:not(:disabled):not(.is-disabled),
    .tournament-gallery-pagination__btn--next:hover:not(:disabled):not(.is-disabled) {
        background: rgba(255, 255, 255, 0.12);
        border-color: rgba(255, 255, 255, 0.16);
        color: #ffffff;
    }

    .tournament-gallery-pagination__btn.is-disabled,
    .tournament-gallery-pagination__btn:disabled {
        opacity: 0.3;
        cursor: not-allowed;
        pointer-events: none;
    }

    /* Light Mode Overrides */
    body.light-mode .tournament-gallery-card {
        background: #ffffff;
        border-color: rgba(0, 0, 0, 0.08);
        box-shadow: 0 8px 24px rgba(16, 24, 40, 0.06);
    }

    body.light-mode .tournament-gallery-card:hover {
        border-color: rgba(241, 0, 57, 0.35);
        box-shadow: 0 14px 30px rgba(16, 24, 40, 0.1);
    }

    body.light-mode .tournament-gallery-card__overlay {
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.05) 0%, rgba(16, 24, 40, 0.4) 100%);
    }

    body.light-mode .tournament-gallery-card__badge {
        background: rgba(255, 255, 255, 0.9);
        border-color: rgba(0, 0, 0, 0.08);
        color: #181d27;
        box-shadow: 0 4px 12px rgba(16, 24, 40, 0.06);
    }

    body.light-mode .tournament-gallery-card__badge--video {
        color: #f10039;
    }

    body.light-mode .tournament-gallery-card__zoom {
        background: rgba(255, 255, 255, 0.92);
        border-color: rgba(0, 0, 0, 0.08);
        color: #181d27;
        box-shadow: 0 4px 12px rgba(16, 24, 40, 0.06);
    }

    body.light-mode .tournament-gallery-pagination__btn {
        color: #181d27;
    }

    body.light-mode .tournament-gallery-pagination__btn:hover:not(:disabled):not(.is-disabled) {
        background: rgba(0, 0, 0, 0.04);
        color: #000000;
    }

    body.light-mode .tournament-gallery-pagination__btn.is-active {
        background: rgba(0, 0, 0, 0.06);
        border-color: rgba(0, 0, 0, 0.08);
        color: #181d27;
    }

    body.light-mode .tournament-gallery-pagination__btn--prev,
    body.light-mode .tournament-gallery-pagination__btn--next {
        background: rgba(0, 0, 0, 0.04);
        border-color: rgba(0, 0, 0, 0.06);
        color: #181d27;
    }

    body.light-mode .tournament-gallery-pagination__btn--prev:hover:not(:disabled):not(.is-disabled),
    body.light-mode .tournament-gallery-pagination__btn--next:hover:not(:disabled):not(.is-disabled) {
        background: rgba(0, 0, 0, 0.08);
        border-color: rgba(0, 0, 0, 0.12);
        color: #000000;
    }

    /* Responsive Media Queries */
    @media (max-width: 991px) {
        .tournament-gallery-row--hero {
            height: 300px;
        }

        .tournament-gallery-card__play-btn--hero {
            width: 80px;
            height: 80px;
        }

        .tournament-gallery-row--triplet {
            height: 240px;
        }

        .tournament-gallery-row--asymmetric {
            height: auto;
            grid-template-columns: 1fr 1fr;
        }

        .tournament-gallery-col--stacked {
            height: 360px;
        }

        .tournament-gallery-col--tall {
            height: 360px;
        }

        .tournament-gallery-card__play-btn--tall {
            width: 64px;
            height: 64px;
        }
    }

    @media (max-width: 575px) {
        .tournament-gallery-grid {
            gap: 6px;
        }

        .tournament-gallery-row {
            gap: 6px;
        }

        .tournament-gallery-row--hero {
            height: 200px;
        }

        .tournament-gallery-card__play-btn--hero {
            width: 56px;
            height: 56px;
        }

        .tournament-gallery-row--triplet {
            height: auto;
            grid-template-columns: repeat(2, 1fr);
            gap: 6px;
        }

        .tournament-gallery-row--triplet .tournament-gallery-card {
            height: 150px;
        }

        .tournament-gallery-row--triplet .tournament-gallery-card:nth-child(3) {
            grid-column: span 2;
            height: 150px;
        }

        .tournament-gallery-row--asymmetric {
            height: auto;
            grid-template-columns: 1fr;
            gap: 6px;
        }

        .tournament-gallery-col--stacked {
            height: auto;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 6px;
        }

        .tournament-gallery-col--stacked .tournament-gallery-card {
            height: 150px;
        }

        .tournament-gallery-col--tall {
            height: 200px;
        }

        .tournament-gallery-card__play-btn {
            width: 44px;
            height: 44px;
        }

        .tournament-gallery-pagination__btn {
            width: 38px;
            height: 38px;
            font-size: 14px;
            border-radius: 10px;
        }
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma {
        margin-top: 24px;
        position: relative;
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma::before {
        content: "";
        position: absolute;
        inset: auto 10% -48px;
        height: 260px;
        background: radial-gradient(circle, rgba(241, 0, 57, 0.16) 0%, rgba(241, 0, 57, 0) 72%);
        filter: blur(90px);
        pointer-events: none;
        z-index: 0;
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma > * {
        position: relative;
        z-index: 1;
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin {
        margin-top: 0;
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin::before {
        display: none;
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-stages__header {
        align-items: center;
        background: rgba(9, 11, 16, 0.82);
        border: 1px solid rgba(255, 255, 255, 0.06);
        border-radius: 18px;
        margin: 0 0 14px;
        padding: 16px 18px;
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-stages__header::before {
        display: none;
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-stages__header + .ranking-tables {
        margin-bottom: 22px;
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-tables {
        border-collapse: separate;
        border-spacing: 0 8px;
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-tables tr:first-child {
        transform: none;
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-tables th,
    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-tables th:first-child,
    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-tables th:last-child {
        color: #9499ac;
        font-size: 14px;
        font-weight: 500;
        line-height: 20px;
        padding: 0 16px 10px;
        text-align: center;
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-tables th:nth-child(2) span {
        display: inline-flex;
        padding-right: 0;
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-tables td {
        background: rgba(31, 13, 19, 0.88);
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        border-top: 1px solid rgba(255, 255, 255, 0.08);
        color: #ffffff;
        font-size: 14px;
        font-weight: 600;
        line-height: 20px;
        padding: 14px 16px;
        text-align: center;
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-tables td:first-child {
        border-right: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 0 12px 12px 0;
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-tables td:last-child {
        border-left: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 12px 0 0 12px;
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .the-first-winners-tbl:hover td {
        background: rgba(43, 17, 25, 0.94);
        border-color: rgba(241, 0, 57, 0.18);
        transform: none;
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .rank-number-tbl {
        color: #ffffff;
        font-size: 16px;
        font-weight: 700;
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .rank-number-tbl__inner {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 1px;
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .rank-number-tbl__arrow {
        width: 24px;
        height: 24px;
        flex-shrink: 0;
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .player-name-tbl > .player-identity {
        display: inline-grid;
        grid-template-columns: 32px minmax(0, 1fr);
        align-items: center;
        gap: 8px;
        width: 220px;
        max-width: 100%;
        direction: rtl;
        text-align: right;
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .player-name-tbl .player-avatar-link {
        display: block;
        width: 32px;
        height: 32px;
        line-height: 0;
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .player-name-tbl a {
        color: #ffffff;
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .player-name-tbl .player-name-link {
        display: inline-flex;
        align-items: center;
        justify-content: flex-start;
        gap: 4px;
        direction: rtl;
        min-width: 0;
        width: 100%;
        white-space: nowrap;
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .player-name-tbl .player-name-link bdi {
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .player-name-tbl .icon-blue-tick {
        flex-shrink: 0;
        margin: 0;
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .earn-points-tbl {
        padding-left: 8px;
        padding-right: 8px;
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .earn-points-tbl .points-badge {
        display: inline-flex;
        justify-content: center;
        width: max-content;
        margin: 0 auto;
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .pic-player-tbl {
        width: 32px;
        height: 32px;
        border: 2px solid rgba(255, 255, 255, 0.12);
        box-shadow: 0 0 0 3px rgba(255, 255, 255, 0.04);
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .prize-money-tbl {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding-left: 0;
        color: #ffffff;
        font-weight: 600;
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .prize-money-tbl em,
    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .competition-stages__date {
        color: #9499ac;
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .competition-stages__header span {
        color: #ffffff;
        font-size: 18px;
        line-height: 28px;
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .competition-stages__lavel {
        color: #e3f071;
    }

    .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-row--qualified td {
        background: linear-gradient(180deg, rgba(22, 72, 49, 0.92) 0%, rgba(18, 48, 31, 0.92) 100%);
        border-color: rgba(77, 181, 121, 0.24);
    }

    body.light-mode .tournament-ranking-wrapper.tournament-leaderboard-figma::before {
        background: radial-gradient(circle, rgba(241, 0, 57, 0.08) 0%, rgba(241, 0, 57, 0) 72%);
    }

    body.light-mode .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-stages__header {
        background: rgba(255, 255, 255, 0.94);
        border-color: #e9eaeb;
        box-shadow: 0 14px 34px rgba(16, 24, 40, 0.06);
    }

    body.light-mode .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-tables th {
        color: #535862;
    }

    body.light-mode .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-tables td {
        background: #fff6f8;
        border-bottom-color: rgba(214, 28, 78, 0.10);
        border-top-color: rgba(214, 28, 78, 0.10);
        color: #181d27;
    }

    body.light-mode .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-tables td:first-child {
        border-right-color: rgba(214, 28, 78, 0.10);
    }

    body.light-mode .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-tables td:last-child {
        border-left-color: rgba(214, 28, 78, 0.10);
    }

    body.light-mode .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .player-name-tbl a,
    body.light-mode .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .competition-stages__header span,
    body.light-mode .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .prize-money-tbl,
    body.light-mode .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .rank-number-tbl {
        color: #181d27;
    }

    body.light-mode .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .prize-money-tbl em,
    body.light-mode .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .competition-stages__date {
        color: #717680;
    }

    body.light-mode .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .earn-points-tbl .coin-value {
        color: #181d27;
    }

    body.light-mode .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .the-first-winners-tbl:hover td {
        background: #ffeef2;
        border-color: rgba(214, 28, 78, 0.16);
    }

    body.light-mode .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-row--qualified td {
        background: linear-gradient(180deg, #ecfdf3 0%, #dcfae6 100%);
        border-color: rgba(18, 183, 106, 0.18);
    }

    @media (max-width: 767px) {
        .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin {
            padding-bottom: 8px;
        }

        .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .competition-stages__header {
            min-width: 720px;
        }

        .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-tables td,
        .tournament-ranking-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-tables th {
            padding-left: 12px;
            padding-right: 12px;
        }
    }

    .reports-tournoment .logs-container {
        --tournament-report-text: #f7f7f7;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    body.light-mode .reports-tournoment .logs-container {
        --tournament-report-text: #181d27;
    }

    .reports-tournoment__player-report {
        align-items: stretch;
        border-radius: 28px;
        box-shadow: none;
        margin-bottom: 0;
    }

    [data-tabc^=apps-] .reports-tournoment__player-report {
        background: var(--post-card-bg, rgba(255, 255, 255, 0.04));
        border: none;
        border-radius: 28px;
        box-shadow: none;
        backdrop-filter: blur(80px);
        -webkit-backdrop-filter: blur(80px);
    }

    .reports-tournoment__player-report::after {
        width: 4px;
        right: 0;
        top: 26%;
        bottom: 26%;
        height: auto;
        border-radius: 20px 0 0 20px;
    }

    .reports-tournoment__content-section {
        align-items: flex-start;
        background: transparent;
        border-radius: 28px;
        box-shadow: none;
        gap: 16px;
        min-height: 80px;
        padding: 16px;
    }

    .reports-tournoment__content-section-right {
        flex: 1 1 auto;
        min-width: 0;
    }

    .reports-tournoment__content-section-right em {
        color: var(--tournament-report-text, #f7f7f7);
        display: block;
        font-size: 16px;
        font-style: normal;
        font-weight: 600;
        line-height: 24px;
    }

    .reports-tournoment__content-section-right-bottom {
        align-items: center;
        display: flex;
        flex-wrap: wrap;
        gap: 8px 16px;
        margin-top: 16px;
    }

    .reports-tournoment__content-section-right-bottom span,
    .reports-tournoment__content-section-right-bottom span *:not(ins) {
        color: var(--tournament-report-text, #f7f7f7);
        font-size: 14px;
        font-weight: 325;
        line-height: 20px;
    }

    .reports-tournoment__content-section-right-bottom a,
    .reports-tournoment__content-section-right-bottom a *,
    .reports-tournoment__content-section-right-bottom u {
        color: var(--tournament-report-text, #f7f7f7) !important;
        text-decoration: underline;
        text-underline-offset: 2px;
    }

    .reports-tournoment__content-section-right-bottom ins {
        color: var(--tournament-report-text, #f7f7f7);
        font-size: 16px;
        font-weight: 600;
        line-height: 24px;
        margin-left: 0;
        min-width: 0;
        text-decoration: none;
    }

    .reports-tournoment__content-section-right-bottom ins::before {
        display: none;
    }

    .reports-tournoment__content-section-left {
        flex: 0 0 auto;
        min-width: 72px;
    }

    .reports-tournoment__content-section-left span {
        color: var(--more-color, #a4a7ae);
        display: block;
        font-size: 11px;
        font-weight: 325;
        line-height: 14px;
        text-align: left;
        white-space: nowrap;
    }

    .reports-tournoment__player-report-pic {
        margin-left: 12px;
    }

    .reports-tournoment__player-report-pic img {
        border-radius: 14px;
        height: 84px;
        object-fit: cover;
        width: 86px;
    }

    .reports-tournoment__player-report.status-white::after {
        background-color: #f7f7f7;
    }

    .reports-tournoment__player-report.status-yellow::after {
        background-color: #d1f100;
    }

    .reports-tournoment__player-report.status-cyan::after {
        background-color: #00d5f1;
    }

    .reports-tournoment__player-report.status-red::after {
        background-color: #f10039;
    }

    .reports-tournoment__player-report.status-green::after {
        background-color: #00b442;
    }

    .reports-tournoment__player-report.status-default::after {
        background-color: #717680;
    }

    body.light-mode .reports-tournoment__content-section-left span {
        color: #535862;
    }

    body.light-mode .reports-tournoment__player-report.status-white::after {
        background-color: #181d27;
    }

    .reports-tournoment__footer-number {
        align-items: center;
        background: transparent;
        border: 0;
        border-radius: 0;
        box-shadow: none;
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        justify-content: center;
        margin-top: 32px;
        margin-bottom: 50px;
        padding: 0;
        width: 100%;
    }

    .reports-tournoment__footer-number span {
        align-items: center;
        background: rgba(255, 255, 255, 0.04);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 10px;
        color: #f7f7f7;
        cursor: pointer;
        display: inline-flex;
        font-size: 14px;
        font-weight: 450;
        height: 36px;
        justify-content: center;
        line-height: 20px;
        min-width: 36px;
        padding: 0 10px;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .reports-tournoment__footer-number span:hover {
        background: rgba(255, 255, 255, 0.08);
        border-color: rgba(255, 255, 255, 0.12);
        color: #ffffff;
    }

    .reports-tournoment__footer-number .active {
        background: rgba(241, 0, 57, 0.18);
        border-color: rgba(241, 0, 57, 0.28);
        color: #ffffff;
    }

    .reports-tournoment__footer-number .ellipsis {
        background: transparent;
        border-color: transparent;
        cursor: default;
        pointer-events: none;
    }

    body.light-mode .reports-tournoment__footer-number span {
        background: #ffffff;
        border-color: #e9eaeb;
        color: #181d27;
    }

    body.light-mode .reports-tournoment__footer-number span:hover {
        background: rgba(0, 0, 0, 0.04);
        border-color: #d5d7da;
        color: #000000;
    }

    body.light-mode .reports-tournoment__footer-number .active {
        background: rgba(241, 0, 57, 0.1);
        border-color: rgba(241, 0, 57, 0.2);
        color: #181d27;
    }

    body.light-mode .reports-tournoment__footer-number .ellipsis {
        background: transparent;
        border-color: transparent;
    }

    /* Tournament Announcements Figma Styling */
    .tournament-announcements-figma {
        display: flex;
        flex-direction: column;
        gap: 24px;
        width: 100%;
        margin-bottom: 24px;
    }

    .tournament-announcements-figma .announcements-container {
        display: flex;
        flex-direction: column;
        gap: 24px;
    }

    .announcement-card {
        position: relative;
        display: flex;
        flex-direction: column;
        /*align-items: flex-end;*/
        gap: 24px;
        width: 100%;
        padding: 24px 40px;
        background: var(--post-card-bg, #f5f5f5);
        backdrop-filter: blur(80px);
        -webkit-backdrop-filter: blur(80px);
        border-radius: 28px;
    }

    .announcement-card__accent,
    .announcement-card__icon,
    .announcement-card__date svg {
        display: none;
    }

    .announcement-card__title {
        font-size: 16px;
        font-weight: var(--fw-bold, 725);
        line-height: 24px;
        color: var(--text-primary);
        margin: 0;
        text-align: right;
        width: 100%;
    }

    .announcement-card__body {
        width: 100%;
        font-size: 14px;
        font-weight: var(--fw-regular, 450);
        line-height: 20px;
        color: var(--text-subtle);
        text-align: right;
    }

    .announcement-card__body p {
        margin: 0 0 14px 0;
    }

    .announcement-card__body p:last-child {
        margin-bottom: 0;
    }

    .announcement-card__body ul,
    .announcement-card__body ol {
        padding-right: 21px;
        margin-bottom: 14px;
    }

    .announcement-card__date {
        display: inline-flex;
        align-items: center;
        color: var(--text-subtle);
        opacity: 0.7;
        font-size: 11px;
        font-weight: var(--fw-regular, 450);
        line-height: 14px;
    }

    /* Backward compatibility fallback */
    .news-tournoment {
        background: rgba(9, 11, 16, 0.96);
        border: 1px solid rgba(255, 255, 255, 0.06);
        border-radius: 24px;
        box-shadow: none;
    }

    @media (max-width: 767px) {
        .reports-tournoment__content-section {
            gap: 12px;
            padding: 14px 16px;
        }

        .reports-tournoment__content-section-left {
            min-width: 0;
            width: 100%;
        }

        .reports-tournoment__content-section-left span {
            text-align: right;
        }

        .reports-tournoment__player-report::after {
            top: 24px;
            bottom: 24px;
        }

        .reports-tournoment__footer-number {
            gap: 6px;
            margin-top: 24px;
        }

        .reports-tournoment__footer-number span {
            height: 34px;
            min-width: 34px;
            padding: 0 8px;
        }

        .tournoment-rules-game,
        .announcement-card {
            padding: 20px;
            border-radius: 20px;
        }
    }
</style>
<div class="tournament__tab-slide">
    <div data-tabindex="popular">

        <div class="tab-title">
            <div id="tabs" class="tab-title-right">
                @if($competition->is_fake)
                    <div data-tab="apps-b8" data-parent="popular" class="tab-title-berakrt active">توضیحات</div>
                    <div data-tab="apps-b" data-parent="popular" class="tab-title-berakrt">براکت ها</div>
                    <div data-tab="apps-b2" data-parent="popular" class="tab-title-berakrt">نتایج</div>
                    <div data-tab="apps-b5" data-parent="popular" class="tab-title-berakrt">قوانین</div>
                @else
                    <div data-tab="apps-b8" data-parent="popular" class="tab-title-berakrt active">توضیحات</div>

                    @if(!empty($bracketTabView))
                        <div data-tab="apps-b" data-parent="popular" class="tab-title-berakrt">براکت ها</div>
                    @endif

                    <div data-tab="apps-b1" data-parent="popular" class="tab-title-berakrt">جوایز</div>

                    @if(!empty($resultTabView))
                        <div data-tab="apps-b2" data-parent="popular" class="tab-title-berakrt">نتایج</div>
                    @endif

                    @php $announcementsCount = count($announcements); @endphp
                    <div data-tab="apps-b3" data-parent="popular" class="tab-title-berakrt">اطلاعیه ها@if($announcementsCount > 0) ({{ $announcementsCount }})@endif</div>

                    <div data-tab="apps-b4" data-parent="popular" class="tab-title-berakrt">گزارشات</div>

                    <div data-tab="apps-b5" data-parent="popular" class="tab-title-berakrt">قوانین</div>

                    @if(!empty($resultTabView))
                        <div data-tab="rankingTab" data-parent="popular" class="tab-title-berakrt">جدول رده‌بندی</div>
                    @endif

                    @php $commentsCount = $competition->comments()->where('publish', '1')->count(); @endphp
                    <div data-tab="apps-b7" data-parent="popular" class="tab-title-berakrt">نظرات@if($commentsCount > 0) ({{ $commentsCount }})@endif</div>
                    <div data-tab="apps-b6" data-parent="popular" class="tab-title-berakrt">گالری</div>
                @endif
            </div>
            {{--            <div class="tab-title-left mt-4" style="justify-content: start;">--}}
            {{--                @if($edit_route)--}}

            {{--                    <a href="{{$edit_route}}"  target="_blank">--}}
            {{--                        <strong>--}}
            {{--                            ویرایش و مدیریت تورنومنت--}}
            {{--                        </strong>--}}

            {{--                        <i class="icon-pen "></i>--}}
            {{--                    </a>--}}

            {{--                @endif--}}
            {{--                <i class="icon-camera"  onclick="takeScreenshot()"></i>--}}
            {{--                <i class="icon-andis popup-button" data-show="#embed"></i>--}}
            {{--                {!! $matches->count() > 0?'<i class="icon-chap" onclick="printBracket()"></i>':'' !!}--}}
            {{--                <i class="icon-screen-shot" onclick="openFullscreen()"></i>--}}
            {{--                @if(in_array($competition->status,[3]))--}}
            {{--                    <div class="tab-title-live-report">--}}
            {{--                        <span>گزارش زنده</span>--}}
            {{--                        <em></em>--}}
            {{--                    </div>--}}
            {{--                @endif--}}
            {{--            </div>--}}

        </div>
        <div class="tab-content">


            {!! $bracketTabView !!}

            <div data-tabc="apps-b1" data-parent="popular">
                <div class="tournament-awards-figma">
                    @if($podiumCards->contains(fn ($card) => !is_null($card['participant'])) || $awardAmounts->isNotEmpty())
                        <div class="tournament-awards-figma__podium">
                            @foreach($podiumCards as $card)
                                @php
                                    $participant = $card['participant'];
                                    $participantModel = $participant?->participant;
                                    $canInteract = $participantModel && $participantModel->getMorphClass() === 'User';
                                    $isFollowed = $canInteract ? has_like($participantModel, 'active') : false;
                                    $username = $participantModel && method_exists($participantModel, 'username') ? $participantModel->username() : null;
                                    $profileUrl = $canInteract && method_exists($participantModel, 'url') ? $participantModel->url() : 'javascript:void(0)';
                                @endphp
                                @php
                                    $rankClass = match($card['placement']) { 1 => 'rank-gold', 2 => 'rank-silver', 3 => 'rank-bronze' };
                                @endphp
                                <div class="tournament-awards-figma__card platform-box platform-rank-{{ $card['placement'] }}">
                                    <div class="tournament-awards-figma__avatar-wrap">
                                        <div class="avatar-wrapper-box">
                                            <div class="avatar-card {{ $rankClass }}">
                                                <span class="avatar-aura"></span>
                                                <span class="avatar-image">
                                                    <img
                                                            src="{{ $participantModel && method_exists($participantModel, 'avatar') ? $participantModel->avatar() : asset('assets/img/default.jpg') }}"
                                                            alt="{{ $participant?->displayName() ?? $card['label'] }}"
                                                            onerror="this.src='{{ asset('assets/img/default.jpg') }}'"
                                                    >
                                                </span>
                                            </div>
                                        </div>
                                        <div class="tournament-awards-figma__player-name">
                                            {{ $participant?->displayName() ?? $card['label'] }}
                                            {{--                                            @if($username)--}}
                                            {{--                                                <span class="tournament-awards-figma__player-handle">{{ '@' . $username }}</span>--}}
                                            {{--                                            @endif--}}
                                        </div>
                                    </div>
                                    <div class="tournament-awards-figma__podium-shell">
                                        <svg class="tournament-awards-figma__podium-top" viewBox="0 0 353 33" fill="none" preserveAspectRatio="none" aria-hidden="true">
                                            <path d="M73.5711 0L0 32.326H353L292.162 0H73.5711Z" fill="url(#paint_linear_awards_{{ $card['placement'] }})"/>
                                            <defs>
                                                <linearGradient id="paint_linear_awards_{{ $card['placement'] }}" x1="190.077" y1="56.0757" x2="190.077" y2="14.1839" gradientUnits="userSpaceOnUse">
                                                    <stop offset="0.0887564" stop-color="#2A161C"/>
                                                    <stop offset="1" stop-color="#593039"/>
                                                </linearGradient>
                                            </defs>
                                        </svg>
                                        <div class="tournament-awards-figma__body">
                                            <div class="tournament-awards-figma__headline">
                                                @if($card['placement'] === 1)
                                                    {{-- Desktop banner (≥992px) --}}
                                                    <img
                                                            class="mx-auto theme-dependent-img img-rank-1 d-none d-lg-block"
                                                            src="{{ $card['medal'] }}"
                                                            data-src-dark="{{ $card['medal'] }}"
                                                            data-src-light="{{ $card['medalLight'] }}"
                                                            alt="مدال {{ $card['label'] }}"
                                                    >
                                                    {{-- Mobile banner (<992px) --}}
                                                    <img
                                                            class="theme-dependent-img img-rank-1 d-lg-none"
                                                            src="{{ asset('assets/img/leaderboard_leader_nfar_aval.svg') }}"
                                                            data-src-dark="{{ asset('assets/img/leaderboard_leader_nfar_aval.svg') }}"
                                                            data-src-light="{{ asset('assets/img/leaderboard_leader_light_nfar_aval.svg') }}"
                                                            alt="مدال {{ $card['label'] }}"
                                                    >
                                                @else
                                                    <img
                                                            class="theme-dependent-img img-rank-{{$card['placement']}}"
                                                            src="{{ $card['medal'] }}"
                                                            data-src-dark="{{ $card['medal'] }}"
                                                            data-src-light="{{ $card['medalLight'] }}"
                                                            alt="مدال {{ $card['label'] }}"
                                                    >
                                                @endif
                                                <strong>{{ $card['label'] }}</strong>
                                            </div>
                                            <div class="tournament-awards-figma__stats">
                                                <div class="tournament-awards-figma__stat tournament-awards-figma__stat--draw">
                                                    <span class="tournament-awards-figma__stat-value">{{ $participant?->countDraws() ?? '۰' }}</span>
                                                    <span class="tournament-awards-figma__stat-label">تساوی</span>
                                                </div>
                                                <div class="tournament-awards-figma__stat tournament-awards-figma__stat--lose">
                                                    <span class="tournament-awards-figma__stat-value">{{ $participant?->countLoses() ?? '۰' }}</span>
                                                    <span class="tournament-awards-figma__stat-label">باخت</span>
                                                </div>
                                                <div class="tournament-awards-figma__stat tournament-awards-figma__stat--win">
                                                    <span class="tournament-awards-figma__stat-value">{{ $participant?->countWins() ?? '۰' }}</span>
                                                    <span class="tournament-awards-figma__stat-label">برد</span>
                                                </div>
                                            </div>
                                            <div class="tournament-awards-figma__divider"></div>
                                            <div class="tournament-awards-figma__prize">
                                                <span class="tournament-awards-figma__prize-amount">{{ $card['amount'] > 0 ? number_format($card['amount']) : '۰' }}</span>
                                                <span class="tournament-awards-figma__prize-currency">تومان</span>
                                            </div>
                                            <div class="tournament-awards-figma__actions">
                                                @if($canInteract)
                                                    <a href="{{ $participantModel->chatUrl() }}" class="tournament-awards-figma__action" title="{{ $participant?->displayName() }}">
                                                        <svg class="tournament-awards-figma__action-icon" width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                            <path d="M10.6667 1.33333H5.33333C2.66667 1.33333 1.33333 2.66667 1.33333 5.33333V14C1.33333 14.3667 1.63333 14.6667 2 14.6667H10.6667C13.3333 14.6667 14.6667 13.3333 14.6667 10.6667V5.33333C14.6667 2.66667 13.3333 1.33333 10.6667 1.33333Z" stroke="currentColor" stroke-width="0.8" stroke-linecap="round" stroke-linejoin="round"/>
                                                            <path d="M8.60667 5.22667L5.14667 8.68667C5.01334 8.82 4.88667 9.08 4.86001 9.26667L4.67334 10.5867C4.60668 11.0667 4.94001 11.4 5.42001 11.3333L6.73999 11.1467C6.92666 11.12 7.18668 10.9933 7.32001 10.86L10.78 7.4C11.3733 6.80667 11.66 6.11333 10.78 5.23333C9.90001 4.34667 9.20667 4.62667 8.60667 5.22667Z" stroke="currentColor" stroke-width="0.8" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/>
                                                            <path d="M8.11334 5.72C8.40668 6.76667 9.22668 7.59333 10.28 7.88667" stroke="currentColor" stroke-width="0.8" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/>
                                                        </svg>
                                                        <span>ارسال پیام</span>
                                                    </a>
                                                    <button
                                                            class="tournament-awards-figma__action toggleFollowEvent {{ $isFollowed ? 'active' : '' }}"
                                                            data-type="{{ $participantModel->getMorphClass() }}"
                                                            data-id="{{ $participantModel->id }}"
                                                            type="button"
                                                    >
                                                        <svg class="tournament-awards-figma__action-icon {{ $isFollowed ? 'is-active' : '' }}" width="16" height="16" viewBox="0 0 16 16" fill="{{ $isFollowed ? 'currentColor' : 'none' }}" xmlns="http://www.w3.org/2000/svg">
                                                            <path d="M8.41333 13.8733C8.18667 13.9533 7.81333 13.9533 7.58667 13.8733C5.65333 13.2133 1.33333 10.46 1.33333 5.79333C1.33333 3.73333 2.99333 2.06667 5.04 2.06667C6.25333 2.06667 7.32667 2.65333 8 3.56C8.67333 2.65333 9.75333 2.06667 10.96 2.06667C13.0067 2.06667 14.6667 3.73333 14.6667 5.79333C14.6667 10.46 10.3467 13.2133 8.41333 13.8733Z" stroke="currentColor" stroke-width="0.8" stroke-linecap="round" stroke-linejoin="round"/>
                                                        </svg>
                                                        <span>{{ $isFollowed ? 'دنبال شده' : 'دنبال کردن' }}</span>
                                                    </button>
                                                @else
                                                    <span class="tournament-awards-figma__action is-disabled">
                                                        <svg class="tournament-awards-figma__action-icon" width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                            <path d="M10.6667 1.33333H5.33333C2.66667 1.33333 1.33333 2.66667 1.33333 5.33333V14C1.33333 14.3667 1.63333 14.6667 2 14.6667H10.6667C13.3333 14.6667 14.6667 13.3333 14.6667 10.6667V5.33333C14.6667 2.66667 13.3333 1.33333 10.6667 1.33333Z" stroke="currentColor" stroke-width="0.8" stroke-linecap="round" stroke-linejoin="round"/>
                                                            <path d="M8.60667 5.22667L5.14667 8.68667C5.01334 8.82 4.88667 9.08 4.86001 9.26667L4.67334 10.5867C4.60668 11.0667 4.94001 11.4 5.42001 11.3333L6.73999 11.1467C6.92666 11.12 7.18668 10.9933 7.32001 10.86L10.78 7.4C11.3733 6.80667 11.66 6.11333 10.78 5.23333C9.90001 4.34667 9.20667 4.62667 8.60667 5.22667Z" stroke="currentColor" stroke-width="0.8" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/>
                                                            <path d="M8.11334 5.72C8.40668 6.76667 9.22668 7.59333 10.28 7.88667" stroke="currentColor" stroke-width="0.8" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/>
                                                        </svg>
                                                        <span>ارسال پیام</span>
                                                    </span>
                                                    <span class="tournament-awards-figma__action is-disabled">
                                                        <svg class="tournament-awards-figma__action-icon" width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                            <path d="M8.41333 13.8733C8.18667 13.9533 7.81333 13.9533 7.58667 13.8733C5.65333 13.2133 1.33333 10.46 1.33333 5.79333C1.33333 3.73333 2.99333 2.06667 5.04 2.06667C6.25333 2.06667 7.32667 2.65333 8 3.56C8.67333 2.65333 9.75333 2.06667 10.96 2.06667C13.0067 2.06667 14.6667 3.73333 14.6667 5.79333C14.6667 10.46 10.3467 13.2133 8.41333 13.8733Z" stroke="currentColor" stroke-width="0.8" stroke-linecap="round" stroke-linejoin="round"/>
                                                        </svg>
                                                        <span>دنبال کردن</span>
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        @if($awardTableRows->isNotEmpty())
                            <div class="tournament-awards-figma__table">
                                <div class="tournament-awards-figma__table-header">
                                    <div class="tournament-awards-figma__th-rank">رتبه</div>
                                    <div class="tournament-awards-figma__th-player">نام بازیکن</div>
                                    <div class="tournament-awards-figma__th-win">برد</div>
                                    <div class="tournament-awards-figma__th-loss">باخت</div>
                                    <div class="tournament-awards-figma__th-draw">تساوی</div>
                                    <div class="tournament-awards-figma__th-prize">جایزه</div>
                                    <div class="tournament-awards-figma__th-actions"></div>
                                </div>

                                @foreach($awardTableRows as $awardRow)
                                    @php
                                        $participant = $awardRow['participant'];
                                        $participantModel = $participant?->participant;
                                        $canInteract = $participantModel && $participantModel->getMorphClass() === 'User';
                                        $isFollowed = $canInteract ? has_like($participantModel, 'active') : false;
                                        $prizeAmount = $awardRow['amount'];
                                        $participantName = $participant?->displayName() ?? 'برنده مشخص نشده';
                                        $username = $participantModel && method_exists($participantModel, 'username') ? $participantModel->username() : null;
                                        if ($username) {
                                            $username = ltrim($username, '@');
                                        }
                                    @endphp
                                    <div class="tournament-awards-figma__table-row">
                                        <div class="tournament-awards-figma__rank">{{ $awardRow['placement'] }}</div>
                                        <div class="tournament-awards-figma__player">
                                            <img
                                                    class="tournament-awards-figma__player-avatar"
                                                    src="{{ $participantModel && method_exists($participantModel, 'avatar') ? $participantModel->avatar() : asset('assets/img/default.jpg') }}"
                                                    alt="{{ $participantName }}"
                                                    onerror="this.src='{{ asset('assets/img/default.jpg') }}'"
                                            >
                                            <div class="tournament-awards-figma__player-meta">
                                                <strong>{{ $participantName }}</strong>
                                                @if($username)
                                                    <span>{{ '@' . $username }}</span>
                                                @endif
                                            </div>

                                        </div>
                                        <div class="tournament-awards-figma__metric tournament-awards-figma__metric--win">{{ $participant?->countWins() ?? '۰' }}</div>
                                        <div class="tournament-awards-figma__metric tournament-awards-figma__metric--loss">{{ $participant?->countLoses() ?? '۰' }}</div>
                                        <div class="tournament-awards-figma__metric tournament-awards-figma__metric--draw">{{ $participant?->countDraws() ?? '۰' }}</div>
                                        <div class="tournament-awards-figma__prize-cell">
                                            {{ $prizeAmount > 0 ? number_format($prizeAmount) . ' ت' : '-' }}
                                        </div>
                                        <div class="tournament-awards-figma__row-actions">
                                            @if($canInteract)
                                                <a href="{{ $participantModel->chatUrl() }}" class="tournament-awards-figma__action" title="{{ $participantName }}">
                                                    <svg class="tournament-awards-figma__action-icon" width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                            <path d="M10.6667 1.33333H5.33333C2.66667 1.33333 1.33333 2.66667 1.33333 5.33333V14C1.33333 14.3667 1.63333 14.6667 2 14.6667H10.6667C13.3333 14.6667 14.6667 13.3333 14.6667 10.6667V5.33333C14.6667 2.66667 13.3333 1.33333 10.6667 1.33333Z" stroke="currentColor" stroke-width="0.8" stroke-linecap="round" stroke-linejoin="round"/>
                                                            <path d="M8.60667 5.22667L5.14667 8.68667C5.01334 8.82 4.88667 9.08 4.86001 9.26667L4.67334 10.5867C4.60668 11.0667 4.94001 11.4 5.42001 11.3333L6.73999 11.1467C6.92666 11.12 7.18668 10.9933 7.32001 10.86L10.78 7.4C11.3733 6.80667 11.66 6.11333 10.78 5.23333C9.90001 4.34667 9.20667 4.62667 8.60667 5.22667Z" stroke="currentColor" stroke-width="0.8" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/>
                                                            <path d="M8.11334 5.72C8.40668 6.76667 9.22668 7.59333 10.28 7.88667" stroke="currentColor" stroke-width="0.8" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/>
                                                        </svg>
                                                    <span>ارسال پیام</span>
                                                </a>
                                                <button
                                                        class="tournament-awards-figma__action toggleFollowEvent {{ $isFollowed ? 'active' : '' }}"
                                                        data-type="{{ $participantModel->getMorphClass() }}"
                                                        data-id="{{ $participantModel->id }}"
                                                        type="button"
                                                >
                                                    <svg class="tournament-awards-figma__action-icon {{ $isFollowed ? 'is-active' : '' }}" width="16" height="16" viewBox="0 0 16 16" fill="{{ $isFollowed ? 'currentColor' : 'none' }}" xmlns="http://www.w3.org/2000/svg">
                                                        <path d="M8.41333 13.8733C8.18667 13.9533 7.81333 13.9533 7.58667 13.8733C5.65333 13.2133 1.33333 10.46 1.33333 5.79333C1.33333 3.73333 2.99333 2.06667 5.04 2.06667C6.25333 2.06667 7.32667 2.65333 8 3.56C8.67333 2.65333 9.75333 2.06667 10.96 2.06667C13.0067 2.06667 14.6667 3.73333 14.6667 5.79333C14.6667 10.46 10.3467 13.2133 8.41333 13.8733Z" stroke="currentColor" stroke-width="0.8" stroke-linecap="round" stroke-linejoin="round"/>
                                                    </svg>
                                                    <span>{{ $isFollowed ? 'دنبال شده' : 'دنبال کردن' }}</span>
                                                </button>
                                            @else
                                                <span class="tournament-awards-figma__action is-disabled">
                                                    <svg class="tournament-awards-figma__action-icon" width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                            <path d="M10.6667 1.33333H5.33333C2.66667 1.33333 1.33333 2.66667 1.33333 5.33333V14C1.33333 14.3667 1.63333 14.6667 2 14.6667H10.6667C13.3333 14.6667 14.6667 13.3333 14.6667 10.6667V5.33333C14.6667 2.66667 13.3333 1.33333 10.6667 1.33333Z" stroke="currentColor" stroke-width="0.8" stroke-linecap="round" stroke-linejoin="round"/>
                                                            <path d="M8.60667 5.22667L5.14667 8.68667C5.01334 8.82 4.88667 9.08 4.86001 9.26667L4.67334 10.5867C4.60668 11.0667 4.94001 11.4 5.42001 11.3333L6.73999 11.1467C6.92666 11.12 7.18668 10.9933 7.32001 10.86L10.78 7.4C11.3733 6.80667 11.66 6.11333 10.78 5.23333C9.90001 4.34667 9.20667 4.62667 8.60667 5.22667Z" stroke="currentColor" stroke-width="0.8" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/>
                                                            <path d="M8.11334 5.72C8.40668 6.76667 9.22668 7.59333 10.28 7.88667" stroke="currentColor" stroke-width="0.8" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"/>
                                                        </svg>
                                                    <span>ارسال پیام</span>
                                                </span>
                                                <span class="tournament-awards-figma__action is-disabled">
                                                    <svg class="tournament-awards-figma__action-icon" width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                        <path d="M8.41333 13.8733C8.18667 13.9533 7.81333 13.9533 7.58667 13.8733C5.65333 13.2133 1.33333 10.46 1.33333 5.79333C1.33333 3.73333 2.99333 2.06667 5.04 2.06667C6.25333 2.06667 7.32667 2.65333 8 3.56C8.67333 2.65333 9.75333 2.06667 10.96 2.06667C13.0067 2.06667 14.6667 3.73333 14.6667 5.79333C14.6667 10.46 10.3467 13.2133 8.41333 13.8733Z" stroke="currentColor" stroke-width="0.8" stroke-linecap="round" stroke-linejoin="round"/>
                                                    </svg>
                                                    <span>دنبال کردن</span>
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    @else
                        <div class="tournament-awards-figma__empty">
                            <div class="tournament-awards-figma__empty-visual" aria-hidden="true">
                                <img class="tournament-awards-figma__empty-layer" src="{{ $awardsEmptyStateAssets['background'] }}" alt="">
                                <img class="tournament-awards-figma__empty-search" src="{{ $awardsEmptyStateAssets['search'] }}" alt="">
                                <img class="tournament-awards-figma__empty-line tournament-awards-figma__empty-line--one" src="{{ $awardsEmptyStateAssets['lineOne'] }}" alt="">
                                <img class="tournament-awards-figma__empty-line tournament-awards-figma__empty-line--two" src="{{ $awardsEmptyStateAssets['lineTwo'] }}" alt="">
                            </div>
                            <div class="tournament-awards-figma__empty-text">چیزی برای نمایش وجود ندارد.</div>
                        </div>
                    @endif
                </div>
            </div>

            {!! $resultTabView !!}

            <div data-tabc="rankingTab" data-parent="popular" class="tournament-ranking-wrapper tournament-leaderboard-figma">
                {!! $rankingTabView !!}
            </div>


            <div data-tabc="apps-b3" data-parent="popular">
                @if(count($announcements) == 0)
                    <div class="tournament-awards-figma__empty">
                        <div class="tournament-awards-figma__empty-visual" aria-hidden="true">
                            <img class="tournament-awards-figma__empty-layer" src="{{ $awardsEmptyStateAssets['background'] }}" alt="">
                            <img class="tournament-awards-figma__empty-search" src="{{ $awardsEmptyStateAssets['search'] }}" alt="">
                            <img class="tournament-awards-figma__empty-line tournament-awards-figma__empty-line--one" src="{{ $awardsEmptyStateAssets['lineOne'] }}" alt="">
                            <img class="tournament-awards-figma__empty-line tournament-awards-figma__empty-line--two" src="{{ $awardsEmptyStateAssets['lineTwo'] }}" alt="">
                        </div>
                        <div class="tournament-awards-figma__empty-text">هنوز اطلاعیه ای ثبت نشده.</div>
                    </div>
                @else
                    <div class="tournament-announcements-figma">
                        <div class="announcements-container">
                            @foreach($announcements as $announcement)
                                <article class="announcement-card" data-id="{{ $announcement->id }}">
                                    <h3 class="announcement-card__title">{{ $announcement->title }}</h3>
                                    <div class="announcement-card__body">
                                        {!! $announcement->description !!}
                                    </div>
                                    <div class="announcement-card__date">
                                        <span>{{ Pdate($announcement->created_at) }}</span>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </div>
{{--                    <div class="news-tournoment__footer-number"></div>--}}
                @endif
            </div>
            <div data-tabc="apps-b4" data-parent="popular">
                @if(empty($logs['data']))
                    <div class="tournament-awards-figma__empty">
                        <div class="tournament-awards-figma__empty-visual" aria-hidden="true">
                            <img class="tournament-awards-figma__empty-layer" src="{{ $awardsEmptyStateAssets['background'] }}" alt="">
                            <img class="tournament-awards-figma__empty-search" src="{{ $awardsEmptyStateAssets['search'] }}" alt="">
                            <img class="tournament-awards-figma__empty-line tournament-awards-figma__empty-line--one" src="{{ $awardsEmptyStateAssets['lineOne'] }}" alt="">
                            <img class="tournament-awards-figma__empty-line tournament-awards-figma__empty-line--two" src="{{ $awardsEmptyStateAssets['lineTwo'] }}" alt="">
                        </div>
                        <div class="tournament-awards-figma__empty-text">هنوز گزارشی ثبت نشده.</div>
                    </div>
                @else
                    <div class="reports-tournoment">
                        <div class="logs-container">
                            @foreach($logs['data'] as $log)
                                @php
                                    // Map the title to a specific status class/color
                                    $titleClass = match(trim(@$log['title'])) {
                                        'ثبت نتیجه'                 => 'status-white',   // Result Recorded
                                        'تغییرات در مشخصات مسابقه' => 'status-yellow',  // Match Info Updated
                                        'شروع مسابقه'               => 'status-cyan',    // Match Started
                                        'لغو شده'                   => 'status-red',     // Canceled
                                        'برندگان'                   => 'status-green',   // Winners
                                        default                      => 'status-default',
                                    };
                                @endphp

                                {{-- Applied the dynamic class to the report container --}}
                                <div class="reports-tournoment__player-report {{ $titleClass }}">
                                    @if(!is_null(@$log['photo']))
                                        <figure class="reports-tournoment__player-report-pic">
                                            <img src="{{ @$log['photo'] }}" alt="{{ @$log['title'] }}">
                                        </figure>
                                    @endif
                                    <div class="reports-tournoment__content-section">
                                        <div class="reports-tournoment__content-section-right">
                                            <em>{{ @$log['title'] }}</em>
                                            <div class="reports-tournoment__content-section-right-bottom">
                                                <span>{!! @$log['content'] !!}</span>
                                            </div>
                                        </div>
                                        <div class="reports-tournoment__content-section-left">
                                            <span>{{ @$log['time'] }}</span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach                        </div>
                        <div class="reports-tournoment__footer-number">
                            @php
                                $perPage = $logs['pagination']['perPage'];
                                $countAll = $logs['pagination']['countAll'];
                                $totalPages = ceil($countAll / $perPage);
                                $currentPage = 1; // Default to 1; adjust if you can get this from request or logs
                                $range = 2; // Show 2 pages before and after the current page
                            @endphp

                            @for($page = 1; $page <= $totalPages; $page++)

                                @if($page == 1 || $page == 2 || $page == $totalPages || ($page >= $currentPage - $range && $page <= $currentPage + $range))
                                    <span
                                            data-page="{{$page}}"
                                            data-action="logs"
                                            onclick="actions(this)"
                {!! $page == $currentPage ? 'class="active"' : '' !!}
            >
                {{$page}}
            </span>
                                @elseif($page == $currentPage - $range - 1 && $currentPage - $range > 2)
                                    <span class="ellipsis">...</span>
                                @elseif($page == $currentPage + $range + 1 && $currentPage + $range < $totalPages - 1)
                                    <span class="ellipsis">...</span>

                                @endif
                            @endfor
                        </div>
                    </div>
                @endif
            </div>
            <div data-tabc="apps-b5" data-parent="popular">
                @if(!is_null($rules))
                    <div class="tournoment-rules-game">
                        <div class="tournoment-rules-game__header">
                            <span>قوانین بازی</span>
                            <hr style="opacity: 0.32;
background: var(--divider, radial-gradient(50% 50% at 50% 50%, #CC8B8B 0%, rgba(163, 59, 59, 0.00) 100%));height: 1px">
                        </div>
                        <div class="tournoment-rules-game__text col-24" style="padding-top: 2rem;">{!! $rules !!}</div>
                    </div>
                @else
                    <div class="tournament-awards-figma__empty">
                        <div class="tournament-awards-figma__empty-visual" aria-hidden="true">
                            <img class="tournament-awards-figma__empty-layer" src="{{ $awardsEmptyStateAssets['background'] }}" alt="">
                            <img class="tournament-awards-figma__empty-search" src="{{ $awardsEmptyStateAssets['search'] }}" alt="">
                            <img class="tournament-awards-figma__empty-line tournament-awards-figma__empty-line--one" src="{{ $awardsEmptyStateAssets['lineOne'] }}" alt="">
                            <img class="tournament-awards-figma__empty-line tournament-awards-figma__empty-line--two" src="{{ $awardsEmptyStateAssets['lineTwo'] }}" alt="">
                        </div>
                        <div class="tournament-awards-figma__empty-text">هنوز قانونی برای بازی قرار نگرفته.</div>
                    </div>
                @endif
            </div>
            <div data-tabc="apps-b8" data-parent="popular">
                <?php
                $competition_content = empty($competition->content) ? $game->content : $competition->content;
                ?>

                @if(!is_null($competition_content))
                    <div class="tournoment-rules-game">
                        <div class="tournoment-rules-game__text">{!! $competition_content !!}</div>
                    </div>
                @else
                    <div class="tournament-awards-figma__empty">
                        <div class="tournament-awards-figma__empty-visual" aria-hidden="true">
                            <img class="tournament-awards-figma__empty-layer" src="{{ $awardsEmptyStateAssets['background'] }}" alt="">
                            <img class="tournament-awards-figma__empty-search" src="{{ $awardsEmptyStateAssets['search'] }}" alt="">
                            <img class="tournament-awards-figma__empty-line tournament-awards-figma__empty-line--one" src="{{ $awardsEmptyStateAssets['lineOne'] }}" alt="">
                            <img class="tournament-awards-figma__empty-line tournament-awards-figma__empty-line--two" src="{{ $awardsEmptyStateAssets['lineTwo'] }}" alt="">
                        </div>
                        <div class="tournament-awards-figma__empty-text">هنوز توضیحات برای بازی قرار نگرفته.</div>
                    </div>
                @endif
            </div>

            <div data-tabc="apps-b6" data-parent="popular">
                @if(empty($gallery['data']))
                    <div class="tournament-awards-figma__empty">
                        <div class="tournament-awards-figma__empty-visual" aria-hidden="true">
                            <img class="tournament-awards-figma__empty-layer" src="{{ $awardsEmptyStateAssets['background'] }}" alt="">
                            <img class="tournament-awards-figma__empty-search" src="{{ $awardsEmptyStateAssets['search'] }}" alt="">
                            <img class="tournament-awards-figma__empty-line tournament-awards-figma__empty-line--one" src="{{ $awardsEmptyStateAssets['lineOne'] }}" alt="">
                            <img class="tournament-awards-figma__empty-line tournament-awards-figma__empty-line--two" src="{{ $awardsEmptyStateAssets['lineTwo'] }}" alt="">
                        </div>
                        <div class="tournament-awards-figma__empty-text">هنوز محتوایی قرار نگرفته.</div>
                    </div>
                @else
                    @php
                        $galleryItems = collect($gallery['data'] ?? []);
                        $heroMedia = $galleryItems->get(0);
                        $tripletMedia = $galleryItems->slice(1, 3)->values();
                        $asymmetricMedia = $galleryItems->slice(4, 3)->values();
                        $galleryCountAll = (int) data_get($gallery, 'pagination.countAll', 0);
                        $galleryPerPage = (int) data_get($gallery, 'pagination.perPage', 7);
                        $galleryTotalPages = $galleryPerPage > 0 ? (int) ceil($galleryCountAll / $galleryPerPage) : 1;
                    @endphp

                    <div class="tournament-gallery-figma">
                        <div class="tournament-gallery-grid">
                            {{-- Row 1: Hero Media --}}
                            @if($heroMedia)
                                @php
                                    $isVideo = !empty($heroMedia['isVideo']) || (@$heroMedia['type'] === 'video');
                                @endphp
                                <div class="tournament-gallery-row tournament-gallery-row--hero">
                                    <div class="tournament-gallery-card tournament-gallery-card--hero {{ $isVideo ? 'is-video' : 'is-image' }}">
                                        <a href="{{ @$heroMedia['original'] }}" class="glightbox tournament-gallery-card__link" data-gallery="tournament-gallery">
                                            <figure class="tournament-gallery-card__figure">
                                                {!! @$heroMedia['htmlTag'] !!}
                                                <div class="tournament-gallery-card__overlay"></div>
                                            </figure>
                                            @if($isVideo)
                                                <div class="tournament-gallery-card__play-btn tournament-gallery-card__play-btn--hero" aria-hidden="true">
                                                    <img src="{{ asset('assets/img/tournament/gallery-play-btn.svg') }}" alt="Play video">
                                                </div>
                                                <span class="tournament-gallery-card__badge tournament-gallery-card__badge--video" title="ویدئو">
                                                    <i class="icon-video"></i>
                                                </span>
                                            @else
                                                <span class="tournament-gallery-card__badge tournament-gallery-card__badge--image" title="تصویر">
                                                    <i class="icon-picture"></i>
                                                </span>
                                            @endif
                                            <div class="tournament-gallery-card__zoom">
                                                <i class="icon-screen-shot"></i>
                                                <span>تمام صفحه</span>
                                            </div>
                                        </a>
                                    </div>
                                </div>
                            @endif

                            {{-- Row 2: Triplet Row (Up to 3 items) --}}
                            @if($tripletMedia->isNotEmpty())
                                <div class="tournament-gallery-row tournament-gallery-row--triplet">
                                    @foreach($tripletMedia as $media)
                                        @php
                                            $isVideo = !empty($media['isVideo']) || (@$media['type'] === 'video');
                                        @endphp
                                        <div class="tournament-gallery-card {{ $isVideo ? 'is-video' : 'is-image' }}">
                                            <a href="{{ @$media['original'] }}" class="glightbox tournament-gallery-card__link" data-gallery="tournament-gallery">
                                                <figure class="tournament-gallery-card__figure">
                                                    {!! @$media['htmlTag'] !!}
                                                    <div class="tournament-gallery-card__overlay"></div>
                                                </figure>
                                                @if($isVideo)
                                                    <div class="tournament-gallery-card__play-btn" aria-hidden="true">
                                                        <img src="{{ asset('assets/img/tournament/gallery-play-btn.svg') }}" alt="Play video">
                                                    </div>
                                                    <span class="tournament-gallery-card__badge tournament-gallery-card__badge--video" title="ویدئو">
                                                        <i class="icon-video"></i>
                                                    </span>
                                                @else
                                                    <span class="tournament-gallery-card__badge tournament-gallery-card__badge--image" title="تصویر">
                                                        <i class="icon-picture"></i>
                                                    </span>
                                                @endif
                                                <div class="tournament-gallery-card__zoom">
                                                    <i class="icon-screen-shot"></i>
                                                    <span>تمام صفحه</span>
                                                </div>
                                            </a>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            {{-- Row 3: Asymmetric Row (Stacked right, Tall left in RTL) --}}
                            @if($asymmetricMedia->isNotEmpty())
                                @php
                                    $stackedMedia = $asymmetricMedia->slice(0, 2)->values();
                                    $tallMedia = $asymmetricMedia->get(2);
                                @endphp
                                <div class="tournament-gallery-row tournament-gallery-row--asymmetric">
                                    @if($stackedMedia->isNotEmpty())
                                        <div class="tournament-gallery-col tournament-gallery-col--stacked">
                                            @foreach($stackedMedia as $media)
                                                @php
                                                    $isVideo = !empty($media['isVideo']) || (@$media['type'] === 'video');
                                                @endphp
                                                <div class="tournament-gallery-card {{ $isVideo ? 'is-video' : 'is-image' }}">
                                                    <a href="{{ @$media['original'] }}" class="glightbox tournament-gallery-card__link" data-gallery="tournament-gallery">
                                                        <figure class="tournament-gallery-card__figure">
                                                            {!! @$media['htmlTag'] !!}
                                                            <div class="tournament-gallery-card__overlay"></div>
                                                        </figure>
                                                        @if($isVideo)
                                                            <div class="tournament-gallery-card__play-btn" aria-hidden="true">
                                                                <img src="{{ asset('assets/img/tournament/gallery-play-btn.svg') }}" alt="Play video">
                                                            </div>
                                                            <span class="tournament-gallery-card__badge tournament-gallery-card__badge--video" title="ویدئو">
                                                                <i class="icon-video"></i>
                                                            </span>
                                                        @else
                                                            <span class="tournament-gallery-card__badge tournament-gallery-card__badge--image" title="تصویر">
                                                                <i class="icon-picture"></i>
                                                            </span>
                                                        @endif
                                                        <div class="tournament-gallery-card__zoom">
                                                            <i class="icon-screen-shot"></i>
                                                            <span>تمام صفحه</span>
                                                        </div>
                                                    </a>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif

                                    @if($tallMedia)
                                        @php
                                            $isVideo = !empty($tallMedia['isVideo']) || (@$tallMedia['type'] === 'video');
                                        @endphp
                                        <div class="tournament-gallery-col tournament-gallery-col--tall">
                                            <div class="tournament-gallery-card {{ $isVideo ? 'is-video' : 'is-image' }}">
                                                <a href="{{ @$tallMedia['original'] }}" class="glightbox tournament-gallery-card__link" data-gallery="tournament-gallery">
                                                    <figure class="tournament-gallery-card__figure">
                                                        {!! @$tallMedia['htmlTag'] !!}
                                                        <div class="tournament-gallery-card__overlay"></div>
                                                    </figure>
                                                    @if($isVideo)
                                                        <div class="tournament-gallery-card__play-btn tournament-gallery-card__play-btn--tall" aria-hidden="true">
                                                            <img src="{{ asset('assets/img/tournament/gallery-play-btn.svg') }}" alt="Play video">
                                                        </div>
                                                        <span class="tournament-gallery-card__badge tournament-gallery-card__badge--video" title="ویدئو">
                                                            <i class="icon-video"></i>
                                                        </span>
                                                    @else
                                                        <span class="tournament-gallery-card__badge tournament-gallery-card__badge--image" title="تصویر">
                                                            <i class="icon-picture"></i>
                                                        </span>
                                                    @endif
                                                    <div class="tournament-gallery-card__zoom">
                                                        <i class="icon-screen-shot"></i>
                                                        <span>تمام صفحه</span>
                                                    </div>
                                                </a>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>

                        {{-- Pagination --}}
                        @if($galleryTotalPages > 1)
                            <div class="tournament-gallery-pagination" data-total-pages="{{ $galleryTotalPages }}" data-current-page="1">
                                <button type="button" class="tournament-gallery-pagination__btn tournament-gallery-pagination__btn--prev is-disabled" data-action="gallery" data-page="1" disabled aria-label="صفحه قبل">
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="9 18 15 12 9 6"></polyline>
                                    </svg>
                                </button>
                                <div class="tournament-gallery-pagination__numbers">
                                    @for($page = 1; $page <= $galleryTotalPages; $page++)
                                        <button type="button" class="tournament-gallery-pagination__btn tournament-gallery-pagination__btn--num {{ $page === 1 ? 'is-active' : '' }}" data-page="{{ $page }}" data-action="gallery" onclick="actions(this)">
                                            {{ convert2persian($page) }}
                                        </button>
                                    @endfor
                                </div>
                                <button type="button" class="tournament-gallery-pagination__btn tournament-gallery-pagination__btn--next {{ $galleryTotalPages <= 1 ? 'is-disabled' : '' }}" data-action="gallery" data-page="2" {{ $galleryTotalPages <= 1 ? 'disabled' : '' }} onclick="actions(this)" aria-label="صفحه بعد">
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="15 18 9 12 15 6"></polyline>
                                    </svg>
                                </button>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
            <!-- comments -->
            <div data-tabc="apps-b7" data-parent="popular" id="captureArea">
                <x-comments :model="$competition" :comments-activate="$commentsActivate ?? 1" />
            </div>

        </div>
    </div>
</div>
<div id="embed" class="overlay">
    <div class="popup">
        <div class="content box-div">
            <div class="box-div__header">
                <h2>کد اشتراک گذاری براکت مسابقه</h2>
                <i class="icon-close"></i>
            </div>
            <div class="box-div__form">
                <label>
                    کد iframe
                    <textarea class="embed-code" onclick="this.focus();this.select()" readonly><iframe width="998" height="720" title="{{$competition->title}}" src="{{$competition->IframeUrl()}}"></iframe></textarea>
                </label>
            </div>
        </div>
    </div>
</div>
<div id="fake" class="overlay">
    <div class="popup">
        <div class="content box-div">
            <p>

                این مسابقه غیررسمی است و امکان ثبت‌نام ندارد. شرکت‌کنندگان فقط توسط برگزارکننده تعیین می‌شوند. کاربران می‌توانند تنها براکت و نتایج را مشاهده کنند.
            </p>

        </div>
    </div>
</div>

@if(!$competition->is_fake)
<div id="register" class="overlay">
    <div class="popup">
        <div class="content box-div">
            <form onsubmit="ajaxForm(this)" data-action="ticket" method="POST" action="{{route('competitions.single.action',$competition->id)}}">
                <div class="box-div__header">
                    <h2>خرید بلیط و شرکت در مسابقه</h2>
                    <i class="icon-close"></i>
                </div>
                @if(!is_null($chances = $competition->retryChances()) && !empty($chances = json_decode($chances->value,true)))
                    <div class="box-div__alert-text">
                        <em>
                            <i class="icon-alert"></i>
                            این مسابقه قابلیت خرید چند سهم دارد ، در صورت نیاز سهم مورد نظرتان را انتخاب نمایید
                        </em>
                    </div>
                    <div class="box-div__number select-chance">
                        <button class="btn-input" type="button"><i class="icon-plus"></i></button>
                        <span>
                            <input  type="text" name="retries" data-chances="{{json_encode($chances)}}" data-price="{{$competition->price()}}" readonly>
                            سهم
                        </span>
                        <button class="btn-input-non" type="button"><i class="icon-minus"></i></button>
                    </div>
                    <div class="box-div__footer">
                        <div class="box-div__computing">
                            <em>هزینه ها</em>
                            <ul>
                                @foreach($chances as $retries => $price)
                                    <li><b>{{ $retries +1 }}</b> <span>سهم اضافه</span>
                                        <ins>{{number_format($price)}}</ins>
                                        <em>تومان</em></li>
                                @endforeach
                            </ul>
                        </div>
                        <div class="box-div__final-amount ">
                            <span class="final-amountnumber">
                                مبلغ نهایی
                                <ins>{{number_format($competition->price())}}</ins>
                                <em>تومان</em>
                            </span>
                            @if($canPayedWithWallet)
                                <label class="wallet">
                                    <input type="checkbox" name="wallet" value="1" checked>
                                    پرداخت از <b>کیف پول</b>
                                    <em>«{{number_format($userWallet)}}»</em>
                                    <b>+ کیف پول هدیه</b>
                                    <em>«{{number_format($giftWallet)}}»</em>

                                </label>
                            @endif
                            @if(!isset(auth()->user()->displayName))
                                <input class="off-coupon" style="border: 1px solid;"
                                       name="displayName" placeholder="نام نمایشی">
                            @endif
                            @auth
                                @if(auth()->user()->dontHaveGameAccount($competition))

                                    <input class="off-coupon" style="border: 1px solid;"
                                           name="platformId" placeholder="آیدی شما در این بازی" required>
                                @endif
                            @endauth
                            <input class="off-coupon" style="border: 1px solid;"
                                   name="coupon" placeholder="کد تخفیف ">

                            <button type="submit">پرداخت<i class="icon-arr-left-bold"></i></button>
                        </div>
                    </div>
                @else
                    <div class="box-div__alert-text">
                        <em>
                            <i class="icon-alert"></i>
                            بعد از تکمیل خرید بلافاصله به شرکت کنندگان اضافه خواهید شد
                        </em>
                    </div>
                    <div class="box-div__footer single-condition">
                        <div class="box-div__final-amount">
                            <span class="final-amountnumber">
                                مبلغ نهایی
                                <ins>{{number_format($competition->price())}}</ins>
                                <em>تومان</em>
                            </span>
                            @if($canPayedWithWallet)
                                <label class="wallet">
                                    <input type="checkbox" name="wallet" value="1"
                                            {{$userWallet > $competition->price() ? 'checked' : ''}}
                                    >
                                    پرداخت از <b>کیف پول</b>
                                    <em>«{{number_format($userWallet)}}»</em>
                                    <b>+ کیف پول هدیه</b>
                                    <em>«{{number_format($giftWallet)}}»</em>

                                </label>
                            @endif
                            @auth
                                @if(!isset(auth()->user()->displayName) or auth()->user()->displayName=='کاربرمهمان')
                                    <input class="off-coupon" style="border: 1px solid;"
                                           name="displayName" placeholder="نام نمایشی" required>
                                @endif
                                @if(auth()->user()->dontHaveGameAccount($competition))

                                    <input class="off-coupon" style="border: 1px solid;"
                                           name="platformId" placeholder="آیدی شما در این بازی" required>
                                @endif
                            @endauth
                            <input class="off-coupon" style="border: 1px solid;"
                                   name="coupon" placeholder="کد تخفیف ">

                            <button type="submit">


                                @if($competition->price()==0)
                                    ثبت نام رایگان
                                @else
                                    @if($userWallet > $competition->price())
                                        شرکت در مسابقه
                                    @else
                                        پرداخت ورودی
                                    @endif
                                @endif


                                <i class="icon-arr-left-bold"></i></button>
                        </div>
                    </div>
                @endif
            </form>
        </div>
    </div>
</div>
@endif
@section('script')
    <link rel="stylesheet" href="{{ asset('assets/css/leaderboard.css') }}">
    <script type="text/javascript" src="{{ asset('assets/vendor/mapir') }}/js/mapp.env.js"></script>
    <script type="text/javascript" src="{{ asset('assets/vendor/mapir') }}/js/mapp.min.js"></script>
    <script src="{{ asset('assets/vendor/html2canvas/html2canvas.min.js') }}"></script>
    <script src="{{ asset('assets/js/pusher.min.js') }}"></script>
    <script>
        $(function () {
            if (window.initCompetitionLive) {
                window.initCompetitionLive({
                    id: {{ (int) $competition->id }},
                    key: @json(config('broadcasting.connections.pusher.key')),
                    cluster: @json(config('broadcasting.connections.pusher.options.cluster')),
                    extra: @json(config('broadcasting.connections.pusher.client'))
                });
            }
        });
    </script>
    <script>
        // Keep .theme-dependent-img elements (e.g. the podium medal icons) in sync
        // with the site's dark/light theme, the same way leaderboard.blade.php does
        // for its theme-dependent images via data-src-dark / data-src-light.
        function syncThemeDependentImages(isLight) {
            document.querySelectorAll('.theme-dependent-img').forEach(function (img) {
                var src = isLight ? img.dataset.srcLight : img.dataset.srcDark;
                if (src) {
                    img.src = src;
                }
            });
        }

        // Initial sync based on whatever theme is already applied to <body>.
        syncThemeDependentImages(document.body.classList.contains('light-mode'));

        // This page doesn't own the theme toggle itself (it lives in the layout),
        // so we watch body's class list and re-sync whenever it flips.
        new MutationObserver(function (mutations) {
            mutations.forEach(function (mutation) {
                if (mutation.attributeName === 'class') {
                    syncThemeDependentImages(document.body.classList.contains('light-mode'));
                }
            });
        }).observe(document.body, { attributes: true });

        $(document).on('click', '.comments__dropdown-toggle', function () {
            $(this).next('.comments__dropdown-menu').toggleClass('active');
        });
        $(document).ready(function () {
            // Handle click event for Show Replies button
            $(document).on('click', '.comments__show-replies', function () {

                var $parent = $(this).closest('.parent');
                var $replies = $parent.nextUntil('.parent', '.isReply'); // Select all .isReply until next .parent

                // Toggle visibility of replies
                $replies.toggleClass('show');

                // Update button text and icon based on state
                var isVisible = $replies.hasClass('show');
                $(this).find('span').text(isVisible ? 'مخفی کردن پاسخ‌ها' : 'نمایش پاسخ‌ها');
                $(this).find('i').toggleClass('icon-eye icon-eye-off');
            });
        });
        const token = $('meta[name=csrf-token]').attr('content');

        $(document).ready(function(){
            const tournamentHashTabs = {
                '#comment': 'apps-b7',
                '#rules': 'apps-b5',
                '#results': 'apps-b2',
                '#participants': 'rankingTab',
                '#bracket': 'apps-b',
                '#awards': 'apps-b1',
                '#announcements': 'apps-b3',
                '#reports': 'apps-b4',
                '#gallery': 'apps-b6'
            };

            function tabForHash(hash) {
                return hash.indexOf('#comment-') === 0 ? 'apps-b7' : tournamentHashTabs[hash];
            }

            // Keep the open tab in the URL so a refresh returns to it.
            // The default tab (apps-b8) has no hash.
            $('#tabs [data-tab]').on('click', function () {
                const tabName = $(this).attr('data-tab');
                // A hash already pointing at this tab stays (e.g. #comment-12).
                if (tabForHash(window.location.hash) === tabName) {
                    return;
                }
                const hash = Object.keys(tournamentHashTabs).find(function (key) {
                    return tournamentHashTabs[key] === tabName;
                }) || '';
                history.replaceState(history.state, '', window.location.pathname + window.location.search + hash);
            });

            function openTournamentHashTab(shouldScroll) {
                const hash = window.location.hash;
                const isCommentLink = hash.indexOf('#comment-') === 0;
                const tabName = tabForHash(hash);
                const $tab = tabName ? $('[data-tab="' + tabName + '"]') : $();

                if (!$tab.length) {
                    return;
                }

                $tab.trigger('click');

                if (isCommentLink) {
                    setTimeout(function () {
                        const $comment = $(hash);
                        if ($comment.length) {
                            $comment[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                        } else if (shouldScroll) {
                            document.getElementById('tabs')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        }
                    }, 300);
                    return;
                }

                if (shouldScroll) {
                    document.getElementById('tabs')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            }

            setTimeout(function () { openTournamentHashTab(window.location.hash !== ''); }, 500);
            window.addEventListener('hashchange', function () { openTournamentHashTab(true); });


            if($('#map').length){
                const latitude = $('#map').attr('data-latitude');
                const longitude = $('#map').attr('data-longitude');
                var map = new Mapp({
                    element: '#map',
                    presets: {
                        latlng: {
                            lat: latitude,
                            lng: longitude,
                        },
                        zoom: 16
                    },
                    apiKey: '{{config('app.map_api_key')}}',
                    gestureHandling: true,
                    gestureHandlingOptions: {
                        duration: 1200,
                        text: {
                            touch: "نقشه را با دو انگشت حرکت دهید",
                            scroll: "برای بزرگنمایی نقشه از ctrl + scroll  استفاده کنید",
                            scrollMac: "برای بزرگنمایی نقشه از \u2318  + scroll  استفاده کنید"
                        }
                    }
                });
                map.addVectorLayers();
                map.addMarker({
                    name: 'advanced-marker',
                    latlng: {
                        lat: latitude,
                        lng: longitude
                    },
                    icon: map.icons.red,
                    popup: false
                });
            }

            // لیست کدهای رنگ
            var colors = ['#FF5733', '#33FF57', '#5733FF', '#FFFF33', '#33FFFF', '#FF33FF'];

            // اندازه لیست کدهای رنگ
            var colorCount = colors.length;

            // انتخاب تمام المان‌های متناظر با کدهای رنگ
            var $matches = $('.match');
            var $matchItems = $('.matchItem:nth-child(2n) > div:after, .matchItem:nth-child(2n-1) > div:after');
            let $color = colors[Math.floor(Math.random() * colors.length)];
            // تعیین پس‌زمینه المان‌ها با استفاده از کدهای رنگ
            console.log($color);
            var redAfter = jQuery('<style>.container:after{border:1px solid #F00; }</style>');
            var blueAfter = jQuery('<style>.container:after{border:1px solid #00f; }</style>');


            $matches.each(function (index) {
                $(this).append(redAfter)
                //$(this).css('background-color', $color);
            });

            $matchItems.each(function (index) {
                $(this).append(blueAfter)

            });



        });

        const lightbox = GLightbox();
        $(document).on('click','.news-tournoment__item-btn-view',function (){
            $(this).parents('li').find('.news-tournoment__item-text').hide(100);
            $(this).parents('li').find('.news-tournoment__item-content').show(100);
            $(this).hide();
        });

        //Social media share
        $('.share-button').on('click',function(){
            const url = $(this).data('url');
            navigator.clipboard.writeText(url);
            showDashToast("success", "لینک مسابقه کپی شد");
        });

        //actions to need confirm
        const confirmables = {
            "delete-comment": {
                icon : 'info',
                title:'  آیا از حذف مطمئن هستید؟ '
            }
        };

        const getLogStatusClass = (title) => {
            switch ((title || '').trim()) {
                case 'ثبت نتیجه':
                    return 'status-white';
                case 'تغییرات در مشخصات مسابقه':
                    return 'status-yellow';
                case 'شروع مسابقه':
                    return 'status-cyan';
                case 'لغو شده':
                    return 'status-red';
                case 'برندگان':
                    return 'status-green';
                default:
                    return 'status-default';
            }
        };

        //Ajax Callback's
        const callbacks = {
            gallery: (elem, data, response) => {
                if (response.ok && Array.isArray(response.data)) {
                    const items = response.data;
                    const playBtnSvg = "{{ asset('assets/img/tournament/gallery-play-btn.svg') }}";

                    const renderCard = (media, isHero, isTall) => {
                        const isVideo = Boolean(media.isVideo || media.type === 'video');
                        let cardClass = 'tournament-gallery-card ' + (isVideo ? 'is-video' : 'is-image');
                        if (isHero) cardClass += ' tournament-gallery-card--hero';

                        let playBtnClass = 'tournament-gallery-card__play-btn';
                        if (isHero) playBtnClass += ' tournament-gallery-card__play-btn--hero';
                        else if (isTall) playBtnClass += ' tournament-gallery-card__play-btn--tall';

                        const playBtnHtml = isVideo
                            ? `<div class="${playBtnClass}" aria-hidden="true">
                                <img src="${playBtnSvg}" alt="Play video">
                               </div>`
                            : '';

                        const badgeHtml = isVideo
                            ? `<span class="tournament-gallery-card__badge tournament-gallery-card__badge--video" title="ویدئو">
                                <i class="icon-video"></i>
                               </span>`
                            : `<span class="tournament-gallery-card__badge tournament-gallery-card__badge--image" title="تصویر">
                                <i class="icon-picture"></i>
                               </span>`;

                        return `<div class="${cardClass}">
                            <a href="${media.original || '#'}" class="glightbox tournament-gallery-card__link" data-gallery="tournament-gallery">
                                <figure class="tournament-gallery-card__figure">
                                    ${media.htmlTag || ''}
                                    <div class="tournament-gallery-card__overlay"></div>
                                </figure>
                                ${playBtnHtml}
                                ${badgeHtml}
                                <div class="tournament-gallery-card__zoom">
                                    <i class="icon-screen-shot"></i>
                                    <span>تمام صفحه</span>
                                </div>
                            </a>
                        </div>`;
                    };

                    let htmlRender = '';
                    if (items.length > 0) {
                        // Row 1: Hero
                        const hero = items[0];
                        if (hero) {
                            htmlRender += `<div class="tournament-gallery-row tournament-gallery-row--hero">${renderCard(hero, true, false)}</div>`;
                        }

                        // Row 2: Triplet (items 1..3)
                        const triplet = items.slice(1, 4);
                        if (triplet.length > 0) {
                            htmlRender += `<div class="tournament-gallery-row tournament-gallery-row--triplet">` +
                                triplet.map(m => renderCard(m, false, false)).join('') +
                            `</div>`;
                        }

                        // Row 3: Asymmetric (items 4..6: 2 stacked, 1 tall)
                        const asymmetric = items.slice(4, 7);
                        if (asymmetric.length > 0) {
                            const stacked = asymmetric.slice(0, 2);
                            const tall = asymmetric[2];

                            htmlRender += `<div class="tournament-gallery-row tournament-gallery-row--asymmetric">`;
                            if (stacked.length > 0) {
                                htmlRender += `<div class="tournament-gallery-col tournament-gallery-col--stacked">` +
                                    stacked.map(m => renderCard(m, false, false)).join('') +
                                `</div>`;
                            }
                            if (tall) {
                                htmlRender += `<div class="tournament-gallery-col tournament-gallery-col--tall">` +
                                    renderCard(tall, false, true) +
                                `</div>`;
                            }
                            htmlRender += `</div>`;
                        }
                    }

                    $('.tournament-gallery-grid').html(htmlRender);

                    // Update pagination
                    const $pagination = $('.tournament-gallery-pagination');
                    if ($pagination.length) {
                        const totalPages = parseInt($pagination.attr('data-total-pages'), 10) || 1;
                        const currentPage = parseInt(data.page, 10) || 1;
                        $pagination.attr('data-current-page', currentPage);

                        $pagination.find('.tournament-gallery-pagination__btn--num').each(function () {
                            const pageNum = parseInt($(this).attr('data-page'), 10);
                            if (pageNum === currentPage) {
                                $(this).addClass('is-active');
                            } else {
                                $(this).removeClass('is-active');
                            }
                        });

                        const $prevBtn = $pagination.find('.tournament-gallery-pagination__btn--prev');
                        if (currentPage <= 1) {
                            $prevBtn.addClass('is-disabled').attr('disabled', 'disabled').attr('data-page', '1').removeAttr('onclick');
                        } else {
                            $prevBtn.removeClass('is-disabled').removeAttr('disabled').attr('data-page', currentPage - 1).attr('onclick', 'actions(this)');
                        }

                        const $nextBtn = $pagination.find('.tournament-gallery-pagination__btn--next');
                        if (currentPage >= totalPages) {
                            $nextBtn.addClass('is-disabled').attr('disabled', 'disabled').attr('data-page', totalPages).removeAttr('onclick');
                        } else {
                            $nextBtn.removeClass('is-disabled').removeAttr('disabled').attr('data-page', currentPage + 1).attr('onclick', 'actions(this)');
                        }
                    }

                    if (typeof GLightbox !== 'undefined') {
                        GLightbox({ selector: '.glightbox' });
                    } else if (typeof lightbox !== 'undefined' && lightbox.reload) {
                        lightbox.reload();
                    }

                    const $galleryTab = $('[data-tabc="apps-b6"]');
                    if ($galleryTab.length && typeof $galleryTab.offset === 'function') {
                        $('html, body').animate({
                            scrollTop: $galleryTab.offset().top - 120
                        }, 250);
                    }
                }
            },
            logs: (elem, data, response) => {
                if (response.ok) {
                    // Update logs content
                    let htmlRender = '';
                    response.data.forEach(function(log) {
                        htmlRender += `<div class="reports-tournoment__player-report ${getLogStatusClass(log.title)}">
                ${log.photo ? `<figure class="reports-tournoment__player-report-pic"><img src="${log.photo}" alt="${log.title}"></figure>` : ''}
                <div class="reports-tournoment__content-section">
                    <div class="reports-tournoment__content-section-right">
                        <em>${log.title}</em>
                        <div class="reports-tournoment__content-section-right-bottom">
                            <span>${log.content}</span>
                        </div>
                    </div>
                    <div class="reports-tournoment__content-section-left">
                        <span>${log.time}</span>
                    </div>
                </div>
            </div>`;
                    });
                    $(`.logs-container`).html(htmlRender);
                    console.log(response)
                    // Update pagination
                    const perPage = response.perPage;
                    const countAll = response.countAll;
                    console.log(countAll)
                    const totalPages = Math.ceil(countAll / perPage);
                    console.log(totalPages)
                    const currentPage = parseInt(data.page) || 1; // Get current page from the clicked element
                    const range = 2; // Same range as in Blade

                    let paginationRender = '';
                    for (let page = 1; page <= totalPages; page++) {
                        console.log(page)
                        console.log(currentPage)
                        if (page === 1 || page === 2 || page === totalPages || (page >= currentPage - range && page <= currentPage + range)) {
                            paginationRender += `<span data-page="${page}" data-action="logs" onclick="actions(this)" ${page === currentPage ? 'class="active"' : ''}>${page}</span>`;
                        } else if (page === currentPage - range - 1 && currentPage - range > 2) {
                            paginationRender += `<span class="ellipsis">...</span>`;
                        } else if (page === currentPage + range + 1 && currentPage + range < totalPages - 1) {
                            paginationRender += `<span class="ellipsis">...</span>`;
                        }
                    }
                    $(`.reports-tournoment__footer-number`).html(paginationRender);
                }
            },
            announcements: (elem,data,response) => {
                if (response.ok){
                    $(`.news-tournoment__footer-number span.active`).removeClass('active');
                    $(elem).addClass('active');
                    let htmlRender = ``;
                    response.data.forEach(function(item){
                        htmlRender += `<article class="announcement-card" data-id="${item.id}">
                            <h3 class="announcement-card__title">${item.title}</h3>
                            <div class="announcement-card__body">
                                ${item.content || item.excerpt || ''}
                            </div>
                            <div class="announcement-card__date">
                                <span>${item.created_at}</span>
                            </div>
                        </article>`;
                    });
                    if ($(`.tournament-announcements-figma .announcements-container`).length) {
                        $(`.tournament-announcements-figma .announcements-container`).html(htmlRender);
                    } else {
                        $(`ul.news-tournoment__items`).html(htmlRender);
                    }
                }
            },
            ticket: (form,data,response) => {
                if (response.ok){
                    setTimeout(function(){
                        if (typeof response.result === 'undefined'){
                            //Payed with Wallet
                            window.location.reload();
                        }else {
                            //Redirect to Gateway
                            window.location.replace(response.result.action);
                        }
                    },1000);
                }
            }
        }



        //Action buttons
        function actions(elem){
            let action = $(elem).attr('data-action');
            if (action in confirmables) {
                showDashConfirm({
                    title: confirmables[action].title || '',
                    confirmText: 'تایید',
                    cancelText: 'لغو',
                    danger: true,
                }).then((confirmed) => {
                    if (confirmed) {
                        actionRequest(elem);
                    }
                });
            } else {
                actionRequest(elem);
            }
        }
        function actionRequest(elem) {
            let data = {
                ...getDataAttributes(elem),
                _token: token,
                did :  urlParams.get('did'),
                cmId :  $(elem).attr("data-id"),

            };
            $.ajax({
                url: `{{route('competitions.single.action',$competition->id)}}`,
                type: "POST",
                data: data,
                beforeSend: function () {
                    showLoader();
                },
                success: function (response) {
                    if (data.action in callbacks) {
                        callbacks[data.action](elem, data, response);
                    }
                },
                error: function (xhr) {
                    showError(xhr.status);
                },
                complete: function () {
                    closeLoader();
                }
            });
        }
        // Action Forms
        function ajaxForm(form){
            event.preventDefault();
            let action = $(form).attr('data-action');
            if (action in confirmables) {
                showDashConfirm({
                    title: confirmables[action].title || '',
                    confirmText: 'تایید',
                    cancelText: 'لغو',
                    danger: true,
                }).then((confirmed) => {
                    if (confirmed) {
                        formRequest(form, action);
                    }
                });
            } else {
                formRequest(form, action);
            }
        }
        function formRequest(form, action) {
            let fd = new FormData(form);
            fd.append('_token', token);
            fd.append('action', action);
            $.ajax({
                url: $(form).attr('action'),
                type: $(form).attr('method'),
                processData: false,
                contentType: false,
                data: fd,
                beforeSend: function () {
                    showLoader();
                },
                success: function (response) {
                    $('#add-participant').removeClass('active');
                    showDashToast(response.ok ? 'success' : 'error', response.msg);
                    if (!response.ok && response.msg.includes('تنظیمات')) {
                        setTimeout(() => { window.location.href = '/dashboard/settings'; }, 1500);
                    }
                    if (!response.ok && response.msg.includes('ثبت‌نام')) {
                        const currentUrl = encodeURIComponent(window.location.href);
                        setTimeout(() => { window.location.href = `/login?redirect=${currentUrl}`; }, 1500);
                    }
                    if (action in callbacks) {
                        callbacks[action](form, fd, response);
                    }
                },
                error: function (xhr) {
                    showError(xhr.status);
                },
                complete: function () {
                    closeLoader();
                }
            });
        }
        function getDataAttributes(elem, dataAttributes = ['action','page','sort']) {
            let results = {};
            dataAttributes.forEach(function (attribute) {
                let dataValue = $(elem).attr(`data-${attribute}`);
                if (typeof dataValue !== 'undefined')
                    results[attribute] = $(elem).attr(`data-${attribute}`);
            });
            return results;
        }
        function openFullscreen() {
            if (document.fullscreenEnabled){
                document.exitFullscreen();
            }
            if (document.documentElement.requestFullscreen) {
                document.documentElement.requestFullscreen();
            } else if (document.documentElement.webkitRequestFullscreen) { /* Safari */
                document.documentElement.webkitRequestFullscreen();
            } else if (document.documentElement.msRequestFullscreen) { /* IE11 */
                document.documentElement.msRequestFullscreen();
            }
        }
        async function printBracket(){
            const bracketTab = document.querySelector('[data-tabc="bracketTab"]')
                || document.querySelector('.competition-bracket-tab');
            const bracket = bracketTab?.querySelector('.brackets') || document.querySelector('.brackets');
            if (!bracket) {
                if (typeof showDashToast === 'function') showDashToast('error', 'براکتی برای چاپ وجود ندارد');
                return;
            }
            showLoader();
            const bracketClone = bracket.cloneNode(true);
            bracketClone.querySelectorAll('[hidden]').forEach((element) => element.removeAttribute('hidden'));
            document.querySelector('.competition-print-root')?.remove();

            const printRoot = document.createElement('section');
            printRoot.className = 'competition-print-root tournament competition-bracket-tab';
            printRoot.setAttribute('dir', 'rtl');
            printRoot.innerHTML = `
                <header class="competition-print-header">
                    <div class="competition-print-qr" aria-hidden="true"></div>
                    <h1>{{$competition->title}}</h1>
                </header>
                <div class="competition-print-stage"></div>`;
            printRoot.querySelector('.competition-print-stage').appendChild(bracketClone);
            document.body.appendChild(printRoot);

            let printStyle = document.getElementById('competition-print-style');
            if (!printStyle) {
                printStyle = document.createElement('style');
                printStyle.id = 'competition-print-style';
                printStyle.textContent = `
                    .competition-print-root {
                        display: block; position: fixed; top: 0; left: -100000px;
                        width: max-content; visibility: hidden; pointer-events: none;
                    }
                    @media print {
                        @page { size: A3 landscape; margin: 10mm; }
                        html, body { margin: 0 !important; background: #fff !important; }
                        body { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
                        body > *:not(.competition-print-root) { display: none !important; }
                        .competition-print-root {
                            display: block !important; position: static !important; width: 100% !important;
                            visibility: visible !important; pointer-events: auto !important;
                            overflow: visible !important; direction: rtl; color: #181d27;
                            font-family: YekanBakh, Tahoma, sans-serif !important;
                        }
                        .competition-print-header {
                            display: flex; align-items: center; justify-content: center; gap: 24px;
                            min-height: 110px; margin-bottom: 20px; break-inside: avoid;
                        }
                        .competition-print-header h1 { margin: 0; color: #181d27; font-size: 30px; font-weight: 700; }
                        .competition-print-qr img, .competition-print-qr canvas { width: 96px !important; height: 96px !important; }
                        .competition-print-stage { transform-origin: top right; overflow: visible !important; }
                        .competition-print-root .brackets {
                            display: flex !important; flex-direction: row !important;
                            width: max-content !important; overflow: visible !important; margin: 0 !important;
                        }
                        .competition-print-root .brackets > div,
                        .competition-print-root .brackets > div[hidden] { display: flex !important; }
                        .competition-print-root .team-name { direction: rtl; unicode-bidi: plaintext; font-weight: 500 !important; }
                        .competition-print-root .online-play,
                        .competition-print-root .competition-bracket-tab__stage-switch { display: none !important; }
                    }`;
                document.head.appendChild(printStyle);
            }

            try {
                if (document.fonts && document.fonts.ready) await document.fonts.ready;
                await Promise.all(Array.from(printRoot.querySelectorAll('img')).map((image) => image.complete
                    ? Promise.resolve()
                    : new Promise((resolve) => {
                        image.addEventListener('load', resolve, {once: true});
                        image.addEventListener('error', resolve, {once: true});
                    })));
                if (typeof QRCode !== 'undefined') {
                    new QRCode(printRoot.querySelector('.competition-print-qr'), {
                        text: `{{$competition->url()}}`, width: 96, height: 96,
                        colorDark: '#000000', colorLight: '#ffffff', correctLevel: QRCode.CorrectLevel.H
                    });
                }
                const stage = printRoot.querySelector('.competition-print-stage');
                await new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));
                const contentWidth = bracketClone.scrollWidth;
                stage.style.zoom = contentWidth > 0 ? Math.min(1, 1480 / contentWidth) : 1;
                closeLoader();
                const cleanup = () => printRoot.remove();
                window.addEventListener('afterprint', cleanup, {once: true});
                window.print();
                setTimeout(cleanup, 60000);
            } catch (error) {
                printRoot.remove();
                closeLoader();
                alert('آماده‌سازی چاپ با خطا مواجه شد. لطفاً دوباره تلاش کنید.');
            }
        }
    </script>
    <script>
        $(function () {
            var $tabs = $("#tabs");
            var animated = false;

            function isInViewport($el) {
                var elementTop = $el.offset().top;
                var elementBottom = elementTop + $el.outerHeight();

                var viewportTop = $(window).scrollTop();
                var viewportBottom = viewportTop + $(window).height();

                return elementBottom > viewportTop + 200 && elementTop < viewportBottom;
            }

            function animateScroll() {
                if (animated) return;
                animated = true;

                var maxScroll = $tabs[0].scrollWidth - $tabs.innerWidth();
                var delta = Math.max(120, maxScroll) * -1;

                // حرکت به سمت راست
                $tabs.animate({ scrollLeft: delta }, 1000, function () {

                    // برگرداندن به ابتدا
                    setTimeout(function () {

                        $tabs.animate({ scrollLeft: 0 }, 1100);
                    }, 300);
                });
            }

            $(window).on("scroll", function () {
                if (isInViewport($tabs)) {
                    animateScroll();
                }
            });

            // اگر کاربر اول بار همین‌جا بود
            if (isInViewport($tabs)) {
                animateScroll();
            }
        });
    </script>
    <script>

        async function takeScreenshot() {
            showLoader();
            const div1 = document.querySelector('.hero-tournament-section');


            const elements = [...document.querySelectorAll('[data-tabc^="apps-"]')]
                .filter(el => getComputedStyle(el).display !== 'none');
            const div2 = elements[0];


// temp container
            const temp = document.createElement('div');
            temp.classList.add('tournament', 'tournament-capture');
            temp.style.position = 'fixed';
            temp.style.left = '-100000px';
            temp.style.top = '0';
            temp.style.width = Math.min(Math.max(document.documentElement.clientWidth, 390), 1440) + 'px';
            temp.style.background = getComputedStyle(document.body).backgroundColor || '#0a0b0d';
            temp.style.padding = '30px';
            temp.style.direction = 'rtl';
            temp.style.fontFamily = 'YekanBakh, Tahoma, sans-serif';

// Clone divs (hero without its action rail, then the active tab)
            if (div1) {
                const clone1 = div1.cloneNode(true);
                clone1.querySelector('.floating-action-bar')?.remove();
                clone1.style.marginBottom = '20px';
                temp.appendChild(clone1);
            }
            if (div2) temp.appendChild(div2.cloneNode(true));

// must be in DOM
            document.body.appendChild(temp);

            temp.querySelectorAll('.team-name, .competition-title, .hero-tournament-title, .tournament-awards-figma__name').forEach((element) => {
                element.style.fontFamily = 'YekanBakh, Tahoma, sans-serif';
                element.style.fontWeight = '500';
                element.style.direction = 'rtl';
                element.style.unicodeBidi = 'plaintext';
            });
            const captureTitle = temp.querySelector('.hero-tournament-title');
            if (captureTitle) {
                captureTitle.style.setProperty('font-family', 'YekanBakh, Tahoma, sans-serif', 'important');
                captureTitle.style.setProperty('font-weight', '700', 'important');
                captureTitle.style.setProperty('font-size', '42px', 'important');
                captureTitle.style.setProperty('line-height', '1.5', 'important');
                captureTitle.style.setProperty('letter-spacing', '0', 'important');
                captureTitle.style.setProperty('word-spacing', '0', 'important');
                captureTitle.style.setProperty('white-space', 'normal', 'important');
                captureTitle.style.setProperty('overflow-wrap', 'anywhere', 'important');
                captureTitle.style.setProperty('max-width', '100%', 'important');
            }
            const capturePrizeCard = temp.querySelector('.prize-card-glass');
            const capturePrizeLabel = temp.querySelector('.prize-label-title');
            const capturePrizeAmount = temp.querySelector('.prize-amount-wrapper');
            const capturePrizeNumber = temp.querySelector('.prize-number');
            const capturePrizeCurrency = temp.querySelector('.prize-currency');
            if (capturePrizeCard) capturePrizeCard.style.setProperty('font-family', 'YekanBakh, Tahoma, sans-serif', 'important');
            if (capturePrizeLabel) {
                capturePrizeLabel.style.setProperty('font-family', 'YekanBakh, Tahoma, sans-serif', 'important');
                capturePrizeLabel.style.setProperty('font-size', '28px', 'important');
                capturePrizeLabel.style.setProperty('font-weight', '700', 'important');
                capturePrizeLabel.style.setProperty('line-height', '42px', 'important');
                capturePrizeLabel.style.setProperty('letter-spacing', '0', 'important');
                capturePrizeLabel.style.setProperty('word-spacing', '0', 'important');
                capturePrizeLabel.style.setProperty('color', '#f7f7f7', 'important');
            }
            if (capturePrizeAmount) {
                capturePrizeAmount.style.setProperty('display', 'inline-flex', 'important');
                capturePrizeAmount.style.setProperty('width', 'auto', 'important');
                capturePrizeAmount.style.setProperty('direction', 'rtl', 'important');
                capturePrizeAmount.style.setProperty('gap', '8px', 'important');
                capturePrizeAmount.style.setProperty('align-items', 'baseline', 'important');
            }
            if (capturePrizeNumber) {
                capturePrizeNumber.style.setProperty('font-family', 'YekanBakh, Tahoma, sans-serif', 'important');
                capturePrizeNumber.style.setProperty('font-size', '40px', 'important');
                capturePrizeNumber.style.setProperty('font-weight', '700', 'important');
                capturePrizeNumber.style.setProperty('line-height', '52px', 'important');
                capturePrizeNumber.style.setProperty('letter-spacing', '0', 'important');
                capturePrizeNumber.style.setProperty('direction', 'ltr', 'important');
                capturePrizeNumber.style.setProperty('unicode-bidi', 'isolate', 'important');
                capturePrizeNumber.style.setProperty('color', '#d5e64e', 'important');
            }
            if (capturePrizeCurrency) {
                capturePrizeCurrency.style.setProperty('font-family', 'YekanBakh, Tahoma, sans-serif', 'important');
                capturePrizeCurrency.style.setProperty('font-size', '16px', 'important');
                capturePrizeCurrency.style.setProperty('font-weight', '400', 'important');
                capturePrizeCurrency.style.setProperty('direction', 'rtl', 'important');
                capturePrizeCurrency.style.setProperty('unicode-bidi', 'isolate', 'important');
                capturePrizeCurrency.style.setProperty('white-space', 'nowrap', 'important');
            }
            // html2canvas does not reliably support background-clip:text and
            // otherwise paints a rectangle behind Persian titles.
            temp.querySelectorAll('*').forEach((element) => {
                const style = getComputedStyle(element);
                if (style.backgroundClip === 'text' || style.webkitBackgroundClip === 'text') {
                    element.style.setProperty('background', 'none', 'important');
                    element.style.setProperty('background-image', 'none', 'important');
                    element.style.setProperty('-webkit-background-clip', 'border-box', 'important');
                    element.style.setProperty('background-clip', 'border-box', 'important');
                    element.style.setProperty('-webkit-text-fill-color', style.color === 'rgba(0, 0, 0, 0)' ? '#f7f7f7' : style.color, 'important');
                    if (style.color === 'rgba(0, 0, 0, 0)') element.style.setProperty('color', '#f7f7f7', 'important');
                }
            });

            try {
                if (document.fonts && document.fonts.ready) await document.fonts.ready;
                await Promise.all(Array.from(temp.querySelectorAll('img')).map((image) => {
                    if (image.complete) return Promise.resolve();
                    return new Promise((resolve) => {
                        image.addEventListener('load', resolve, {once: true});
                        image.addEventListener('error', resolve, {once: true});
                    });
                }));
                // Give the browser one paint after fonts and images settle.
                await new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));

                const captureOptions = {
                    backgroundColor: getComputedStyle(document.body).backgroundColor || '#0a0b0d',
                    useCORS: true,
                    allowTaint: false,
                    scale: Math.min(Math.max(window.devicePixelRatio || 1, 2.5), 3),
                    logging: false,
                    onclone: (clonedDocument) => {
                        const capture = clonedDocument.querySelector('.tournament-capture');
                        if (capture) capture.style.fontFamily = 'YekanBakh, Tahoma, sans-serif';
                    }
                };
                const canvas = await html2canvas(temp, captureOptions);
                const link = document.createElement('a');
                link.download = @json('competition-' . $competition->slug . '.png');
                link.href = canvas.toDataURL('image/png');
                link.click();
            } catch (error) {
                alert('ساخت تصویر با خطا مواجه شد. لطفاً دوباره تلاش کنید.');
            } finally {
                temp.remove();
                closeLoader();
            }

        }
    </script>
@endsection
