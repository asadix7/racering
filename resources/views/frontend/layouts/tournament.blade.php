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

    $rankedParticipants = $competition->participants()
        ->with('participant')
        ->orderBy('placement', 'asc')
        ->get()
        ->filter(fn ($participant) => !is_null($participant->placement))
        ->values();

    $podiumOrder = [2, 1, 3];
    $podiumCards = collect($podiumOrder)->map(function ($placement) use ($rankedParticipants, $awardAmounts) {
        $participant = $rankedParticipants->firstWhere('placement', $placement);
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

    $awardTableParticipants = $rankedParticipants->slice(3)->values();
@endphp
<style>
    .select2-container .select2-selection--single .select2-selection__rendered {
        color: black; /* تغییر رنگ متن به سیاه */
    }
    #tabs { scrollbar-width: thin; scrollbar-color: #888 #e6e6e6; }
    #tabs::-webkit-scrollbar { height: 10px; }
    #tabs::-webkit-scrollbar-track { background: #e6e6e6; border-radius: 999px; }
    #tabs::-webkit-scrollbar-thumb { background: #888; border-radius: 999px; }
    #tabs::-webkit-scrollbar-thumb:hover { background: #666; }

    body.light-mode .tab-title {
        margin-bottom: 8px;
    }

    body.light-mode #tabs {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 6px;
        border-radius: 18px;
        background: rgba(255, 255, 255, 0.94);
        border: 1px solid rgba(0, 0, 0, 0.06);
        box-shadow: 0 12px 34px rgba(16, 24, 40, 0.06);
        scrollbar-color: rgba(83, 88, 98, 0.32) rgba(0, 0, 0, 0);
    }

    body.light-mode #tabs::-webkit-scrollbar {
        height: 8px;
    }

    body.light-mode #tabs::-webkit-scrollbar-track {
        background: transparent;
    }

    body.light-mode #tabs::-webkit-scrollbar-thumb {
        background: rgba(83, 88, 98, 0.24);
    }

    body.light-mode .tab-title-berakrt {
        align-items: center;
        background: transparent;
        border: 1px solid transparent;
        border-radius: 12px;
        color: #535862;
        cursor: pointer;
        display: inline-flex;
        flex: 0 0 auto;
        font-size: 14px;
        font-weight: 600;
        justify-content: center;
        line-height: 20px;
        min-height: 42px;
        padding: 10px 16px;
        position: relative;
        transition: color 0.2s ease, background-color 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
        white-space: nowrap;
    }

    body.light-mode .tab-title-berakrt:hover {
        background: rgba(255, 255, 255, 0.78);
        border-color: rgba(0, 0, 0, 0.05);
        color: #181d27;
    }

    body.light-mode .tab-title-berakrt.active {
        background: #ffffff;
        border-color: rgba(0, 0, 0, 0.06);
        color: #181d27;
        box-shadow: 0 1px 2px rgba(16, 24, 40, 0.04), 0 8px 18px rgba(16, 24, 40, 0.08);
    }

    body.light-mode .tab-title-berakrt.active::after {
        content: "";
        position: absolute;
        inset: auto 12px 6px;
        height: 2px;
        border-radius: 999px;
        background: linear-gradient(90deg, #f10039 0%, #ff7a59 100%);
    }

    .leaderboard-wrapper table {
        @apply leaderboard-table;
    }

    .tournament-awards-figma {
        background: #090b10;
        border: 1px solid rgba(255, 255, 255, 0.06);
        border-radius: 32px;
        margin-top: 24px;
        overflow: hidden;
        padding: 24px;
    }

    .tournament-awards-figma__podium {
        display: grid;
        gap: 18px;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        margin-bottom: 28px;
        align-items: end;
    }

    .tournament-awards-figma__card {
        position: relative;
        padding-top: 78px;
    }

    .tournament-awards-figma__card.platform-box {
        display: flex;
        flex-direction: column;
        align-items: center;
        width: 100%;
    }

    .tournament-awards-figma__avatar-wrap {
        position: absolute;
        top: 0;
        left: 50%;
        transform: translateX(-50%);
        text-align: center;
        z-index: 2;
    }

    .tournament-awards-figma__avatar-ring {
        width: 122px;
        height: 122px;
        border-radius: 50%;
        overflow: hidden;
        background: rgba(255, 255, 255, 0.06);
        padding: 4px;
        transition: transform 0.3s ease, box-shadow 0.3s;
    }

    .tournament-awards-figma__avatar-ring img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 50%;
    }

    .platform-rank-1 .tournament-awards-figma__avatar-ring {
        border: 6px solid rgba(255, 215, 0, 0.5);
        box-shadow: 0 4px 55px 10px rgba(227, 240, 113, 0.3);
    }

    .platform-rank-2 .tournament-awards-figma__avatar-ring {
        border: 6px solid #c0c0c0;
        box-shadow: 0 4px 55px 10px rgba(227, 240, 113, 0.3);
    }

    .platform-rank-3 .tournament-awards-figma__avatar-ring {
        border: 6px solid #cd7f32;
        box-shadow: 0 4px 55px 10px rgba(227, 240, 113, 0.3);
    }

    .tournament-awards-figma__player-name {
        color: #fff;
        font-size: 24px;
        line-height: 32px;
        margin-top: 14px;
    }

    .tournament-awards-figma__player-handle {
        color: #82889a;
        display: block;
        font-size: 12px;
        line-height: 18px;
        margin-top: 4px;
    }

    .tournament-awards-figma__body {
        background: linear-gradient(180deg, rgba(63, 32, 43, 0.95) 0%, rgba(14, 16, 20, 0.98) 100%);
        border: 1px solid rgba(255, 255, 255, 0.06);
        border-radius: 0 0 24px 24px;
        border-top: 1px solid rgba(255, 255, 255, 0.08);
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
        padding: 92px 18px 18px;
        min-height: 345px;
    }

    .tournament-awards-figma__podium-shell {
        position: relative;
        width: 100%;
        z-index: 1;
    }

    .tournament-awards-figma__podium-top {
        width: 100%;
        height: 33px;
        display: block;
        margin-bottom: -1px;
    }

    .tournament-awards-figma__headline {
        text-align: center;
        margin-bottom: 24px;
    }

    .tournament-awards-figma__headline img {
        width: 48px;
        height: 48px;
        margin-bottom: 8px;
    }
    .tournament-awards-figma__headline .img-rank-1 {
        width: auto;
        height:auto;
    }

    .tournament-awards-figma__headline strong {
        color: #fff;
        display: block;
        font-size: 17px;
        line-height: 26px;
        font-weight: 700;
    }

    .tournament-awards-figma__stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
    }

    .tournament-awards-figma__stat {
        background: rgba(65, 70, 81, 0.18);
        border-radius: 12px;
        padding: 10px 8px;
        text-align: center;
    }

    .tournament-awards-figma__stat-value {
        color: #fff;
        display: block;
        font-size: 16px;
        font-weight: 700;
        line-height: 24px;
    }

    .tournament-awards-figma__stat-label {
        color: #8a8fa0;
        display: block;
        font-size: 12px;
        line-height: 19px;
        margin-top: 8px;
    }

    .tournament-awards-figma__divider {
        height: 1px;
        margin: 18px 0;
        opacity: 0.32;
        background: radial-gradient(50% 50% at 50% 50%, #cc8b8b 0%, rgba(163, 59, 59, 0) 100%);
    }

    .tournament-awards-figma__prize {
        align-items: center;
        display: flex;
        gap: 6px;
        justify-content: center;
        margin-bottom: 16px;
    }

    .tournament-awards-figma__prize-amount {
        color: #f10039;
        font-size: 36px;
        font-weight: 700;
        letter-spacing: -0.03em;
        line-height: 44px;
    }

    .tournament-awards-figma__prize-currency {
        color: #f7ede4;
        font-size: 12px;
        line-height: 19px;
    }

    .tournament-awards-figma__actions {
        display: flex;
        gap: 10px;
        justify-content: center;
        flex-wrap: wrap;
    }

    .tournament-awards-figma__action,
    .tournament-awards-figma__action:focus,
    .tournament-awards-figma__action:hover {
        align-items: center;
        color: #fff;
        display: inline-flex;
        font-size: 12px;
        gap: 6px;
        line-height: 18px;
        text-decoration: none;
    }

    .tournament-awards-figma__action.is-disabled {
        cursor: not-allowed;
        opacity: 0.45;
        pointer-events: none;
    }

    .tournament-awards-figma__table {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .tournament-awards-figma__table-header,
    .tournament-awards-figma__table-row {
        display: grid;
        grid-template-columns: 72px minmax(220px, 1.4fr) 88px 88px 88px 120px minmax(190px, 1fr);
        align-items: center;
        gap: 12px;
    }

    .tournament-awards-figma__table-header {
        color: #818799;
        font-size: 14px;
        line-height: 20px;
        padding: 0 16px 10px;
    }

    .tournament-awards-figma__table-row {
        background: rgba(241, 0, 57, 0.06);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 12px;
        padding: 10px 16px;
    }

    .tournament-awards-figma__rank,
    .tournament-awards-figma__metric,
    .tournament-awards-figma__prize-cell {
        color: #fff;
        font-size: 14px;
        font-weight: 600;
        line-height: 20px;
    }

    .tournament-awards-figma__prize-cell {
        color: #f10039;
    }

    .tournament-awards-figma__player {
        display: flex;
        align-items: center;
        /*justify-content: ;*/
        gap: 10px;
    }

    .tournament-awards-figma__player-meta {
        text-align: right;
    }

    .tournament-awards-figma__player-meta strong {
        color: #fff;
        display: block;
        font-size: 14px;
        line-height: 20px;
    }

    .tournament-awards-figma__player-meta span {
        color: #7f8597;
        display: block;
        font-size: 12px;
        line-height: 16px;
        margin-top: 2px;
    }

    .tournament-awards-figma__player-avatar {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        object-fit: cover;
    }

    .tournament-awards-figma__row-actions {
        display: flex;
        align-items: center;
        gap: 12px;
        justify-content: flex-start;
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
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.96) 0%, rgba(252, 243, 246, 0.96) 100%);
        border-color: rgba(0, 0, 0, 0.08);
        box-shadow: 0 16px 40px rgba(229, 57, 53, 0.06);
    }

    body.light-mode .tournament-awards-figma__body {
        background: linear-gradient(180deg, #ffffff 0%, #fdf5f7 52%, #f6e7eb 100%);
        border-color: rgba(0, 0, 0, 0.06);
        border-top-color: rgba(0, 0, 0, 0.04);
        box-shadow: 0 10px 30px rgba(229, 57, 53, 0.08);
    }

    body.light-mode .tournament-awards-figma__podium-top stop:first-child {
        stop-color: #f5dfe5;
    }

    body.light-mode .tournament-awards-figma__podium-top stop:last-child {
        stop-color: #fff7f9;
    }

    body.light-mode .tournament-awards-figma__player-name,
    body.light-mode .tournament-awards-figma__headline strong,
    body.light-mode .tournament-awards-figma__stat-value,
    body.light-mode .tournament-awards-figma__rank,
    body.light-mode .tournament-awards-figma__metric,
    body.light-mode .tournament-awards-figma__player-meta strong {
        color: #1a1a2e;
    }

    body.light-mode .tournament-awards-figma__player-handle,
    body.light-mode .tournament-awards-figma__stat-label,
    body.light-mode .tournament-awards-figma__player-meta span,
    body.light-mode .tournament-awards-figma__empty,
    body.light-mode .tournament-awards-figma__empty-text,
    body.light-mode .tournament-awards-figma__table-header {
        color: #7b8090;
    }

    body.light-mode .tournament-awards-figma__stat {
        background: rgba(244, 224, 230, 0.65);
        border: 1px solid rgba(0, 0, 0, 0.04);
    }

    body.light-mode .tournament-awards-figma__divider {
        background: radial-gradient(50% 50% at 50% 50%, rgba(241, 0, 57, 0.22) 0%, rgba(241, 0, 57, 0) 100%);
    }

    body.light-mode .tournament-awards-figma__prize-currency {
        color: #7b8090;
    }

    body.light-mode .tournament-awards-figma__prize-amount,
    body.light-mode .tournament-awards-figma__prize-cell {
        color: #f10039;
    }

    body.light-mode .tournament-awards-figma__action,
    body.light-mode .tournament-awards-figma__action:focus,
    body.light-mode .tournament-awards-figma__action:hover {
        color: #1a1a2e;
    }

    body.light-mode .tournament-awards-figma__action:hover {
        background: rgba(241, 0, 57, 0.06);
    }

    body.light-mode .tournament-awards-figma__action.is-disabled {
        color: #a6abba;
    }

    body.light-mode .tournament-awards-figma__table-row {
        background: rgba(255, 255, 255, 0.95);
        border-color: rgba(0, 0, 0, 0.06);
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03);
    }

    body.light-mode .tournament-awards-figma__avatar-ring {
        background: #ffffff;
    }

    body.light-mode .platform-rank-1 .tournament-awards-figma__avatar-ring {
        border-color: rgba(255, 215, 0, 0.6);
        box-shadow: 0 4px 40px 8px rgba(255, 215, 0, 0.25);
    }

    body.light-mode .platform-rank-2 .tournament-awards-figma__avatar-ring {
        border-color: rgba(192, 192, 192, 0.75);
        box-shadow: 0 4px 40px 8px rgba(192, 192, 192, 0.18);
    }

    body.light-mode .platform-rank-3 .tournament-awards-figma__avatar-ring {
        border-color: rgba(205, 127, 50, 0.75);
        box-shadow: 0 4px 40px 8px rgba(205, 127, 50, 0.18);
    }

    body.light-mode .tournament-awards-figma__empty-visual {
        opacity: 0.22;
    }

    @media (max-width: 991px) {
        body.light-mode #tabs {
            padding: 5px;
            border-radius: 16px;
            gap: 6px;
        }

        body.light-mode .tab-title-berakrt {
            min-height: 38px;
            font-size: 13px;
            padding: 8px 12px;
        }

        .tournament-awards-figma {
            padding: 16px 0 0;
            border-radius: 24px;
        }

        .tournament-awards-figma__podium {
            display: flex;
            align-items: flex-end;
            gap: 12px;
            justify-content: center;
            margin-bottom: 32px;
            overflow-x: auto;
            padding: 0 5px 6px;
            scrollbar-width: none;
            flex-wrap: nowrap;
        }

        .tournament-awards-figma__podium::-webkit-scrollbar {
            display: none;
        }

        .tournament-awards-figma__card {
            flex: 0 0 33%;
            min-width: 117px;
        }

        .platform-rank-1.tournament-awards-figma__card {
            /*flex-basis: 101px;*/
            /*min-width: 101px;*/
        }

        .tournament-awards-figma__card {
            padding-top: 56px;
        }

        .tournament-awards-figma__avatar-ring {
            width: 56px;
            height: 56px;
            padding: 3px;
        }

        .platform-rank-1 .tournament-awards-figma__avatar-ring,
        .platform-rank-2 .tournament-awards-figma__avatar-ring,
        .platform-rank-3 .tournament-awards-figma__avatar-ring {
            border-width: 3px;
            box-shadow: 0 1.723px 23.692px 4.308px rgba(227, 240, 113, 0.3);
        }

        .tournament-awards-figma__avatar-wrap {
            width: 100%;
        }

        .tournament-awards-figma__player-name {
            font-size: 12px;
            font-weight: 600;
            line-height: 18px;
            margin-top: 16px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .tournament-awards-figma__player-handle {
            display: none;
        }

        .tournament-awards-figma__podium-top {
            height: 23px;
        }

        .platform-rank-1 .tournament-awards-figma__body {
            min-height: 145px;
        }

        .platform-rank-2 .tournament-awards-figma__body,
        .platform-rank-3 .tournament-awards-figma__body {
            min-height: 142px;
        }

        .tournament-awards-figma__body {
            border-radius: 0 0 10px 10px;
            padding: 50px 8px 10px;
        }

        .tournament-awards-figma__headline {
            margin-bottom: 4px;
        }

        .tournament-awards-figma__headline img {
            width: 23px;
            height: 23px;
            margin-bottom: 4px;
        }

        .tournament-awards-figma__headline strong {
            font-size: 11px;
            line-height: 16px;
        }

        .tournament-awards-figma__stats {
            display: flex;
            justify-content: center;
        }

        .tournament-awards-figma__stat {
            width: 58px;
            padding: 4px;
            border-radius: 8px;
        }

        .tournament-awards-figma__stats .tournament-awards-figma__stat:nth-child(1),
        .tournament-awards-figma__stats .tournament-awards-figma__stat:nth-child(2) {
            display: none;
        }

        .tournament-awards-figma__stat-value {
            font-size: 14px;
            line-height: 20px;
        }

        .tournament-awards-figma__stat-label {
            font-size: 11px;
            line-height: 14px;
            margin-top: 0;
        }

        .tournament-awards-figma__divider {
            display: none;
        }

        .tournament-awards-figma__prize {
            gap: 6px;
            margin: 4px 0 0;
        }

        .tournament-awards-figma__prize-amount {
            font-size: 16px;
            line-height: 24px;
        }

        .tournament-awards-figma__prize-currency {
            font-size: 11px;
            line-height: 14px;
            writing-mode: vertical-rl;
            transform: rotate(180deg);
        }

        .tournament-awards-figma__actions {
            gap: 4px;
            margin-top: 4px;
        }

        .tournament-awards-figma__action,
        .tournament-awards-figma__action:focus,
        .tournament-awards-figma__action:hover {
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 8px;
        }

        .tournament-awards-figma__action span {
            display: none;
        }

        .tournament-awards-figma__action i {
            font-size: 16px;
        }

        .tournament-awards-figma__table-header {
            display: grid;
            grid-template-columns: 68px minmax(0, 147px) minmax(0, 111px) 33px;
            gap: 8px;
            align-items: end;
            padding: 0 8px 2px;
            color: #535862;
            font-size: 14px;
            line-height: 20px;
        }

        .tournament-awards-figma__table-header > div:nth-child(3),
        .tournament-awards-figma__table-header > div:nth-child(4),
        .tournament-awards-figma__table-header > div:nth-child(5),
        .tournament-awards-figma__table-header > div:nth-child(7) {
            display: none;
        }

        .tournament-awards-figma__table-header > div:nth-child(1) {
            grid-column: 4;
            text-align: right;
            width: auto;
        }

        .tournament-awards-figma__table-header > div:nth-child(2) {
            grid-column: 2;
            text-align: right;
            width: auto;
        }

        .tournament-awards-figma__table-header > div:nth-child(6) {
            grid-column: 3;
            text-align: right;
            width: auto;
        }

        .tournament-awards-figma__table-row {
            grid-template-columns: 68px minmax(0, 147px) minmax(0, 111px) 33px;
            gap: 8px;
            padding: 6px 8px;
            background: rgba(241, 0, 57, 0.05);
            border: 0;
            border-radius: 12px;
            min-height: 76px;
        }

        .tournament-awards-figma__table-row > .tournament-awards-figma__metric {
            display: none;
        }

        .tournament-awards-figma__rank {
            grid-column: 4;
            width: auto;
            color: #181d27;
            font-size: 14px;
            font-weight: 600;
            line-height: 20px;
            text-align: right;
        }

        .tournament-awards-figma__player {
            grid-column: 2;
            gap: 8px;
            justify-self: end;
            width: 100%;
        }

        .tournament-awards-figma__player-meta strong {
            font-size: 12px;
            line-height: 18px;
            color: #181d27;
        }

        .tournament-awards-figma__player-meta span {
            font-size: 12px;
            line-height: 16px;
            margin-top: 4px;
            color: #535862;
        }

        .tournament-awards-figma__player-avatar {
            width: 32px;
            height: 32px;
        }

        .tournament-awards-figma__prize-cell {
            grid-column: 3;
            font-size: 12px;
            line-height: 18px;
            color: #f10039;
            font-weight: 600;
            justify-self: end;
            white-space: nowrap;
        }

        .tournament-awards-figma__row-actions {
            grid-column: 1;
            gap: 4px;
            justify-content: flex-start;
            flex-wrap: nowrap;
        }

        .tournament-awards-figma__row-actions .tournament-awards-figma__action {
            color: #181d27;
            background: transparent;
            border: 1px solid rgba(24, 29, 39, 0.12);
            border-radius: 8px;
            width: 32px;
            height: 32px;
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

    .tournament-gallery-figma.tournoment-image-and-video {
        background: #090b10;
        border: 1px solid rgba(255, 255, 255, 0.06);
        border-radius: 32px;
        box-shadow: none;
        margin-bottom: 40px;
        padding: 24px;
    }

    .tournament-gallery-figma .tournoment-image-and-video__headr {
        align-items: flex-end;
        gap: 8px;
        margin-bottom: 24px;
    }

    .tournament-gallery-figma .tournoment-image-and-video__headr span {
        color: #ffffff;
        font-size: 24px;
        font-weight: 800;
        line-height: 32px;
        margin-left: 0;
    }

    .tournament-gallery-figma .tournoment-image-and-video__headr em {
        color: #9499ac;
        font-size: 14px;
        font-style: normal;
        font-weight: 600;
        line-height: 22px;
    }

    .tournament-gallery-figma .tournoment-image-and-video__headr:before {
        background: rgba(255, 255, 255, 0.08);
        bottom: -12px;
        left: -24px;
        right: -24px;
    }

    .tournament-gallery-figma .tournoment-image-and-video__gallery {
        display: grid;
        grid-template-columns: repeat(12, minmax(0, 1fr));
        gap: 8px;
        align-items: stretch;
        overflow: visible !important;
    }

    .tournament-gallery-figma .tournoment-image-and-video__inner-gallery {
        background: #12151c;
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 14px;
        box-shadow: 0 32px 60px rgba(0, 0, 0, 0.28);
        grid-column: span 4;
        margin: 0 !important;
        min-height: 220px;
        overflow: hidden;
        position: relative;
        transition: transform 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease;
    }

    .tournament-gallery-figma .tournoment-image-and-video__inner-gallery:nth-child(1) {
        grid-column: 1 / -1;
        min-height: 440px;
    }

    .tournament-gallery-figma .tournoment-image-and-video__inner-gallery:nth-child(2),
    .tournament-gallery-figma .tournoment-image-and-video__inner-gallery:nth-child(4) {
        grid-column: span 3;
        min-height: 184px;
    }

    .tournament-gallery-figma .tournoment-image-and-video__inner-gallery:nth-child(3) {
        grid-column: span 6;
        min-height: 184px;
    }

    .tournament-gallery-figma .tournoment-image-and-video__inner-gallery:nth-child(5) {
        grid-column: span 7;
        min-height: 332px;
    }

    .tournament-gallery-figma .tournoment-image-and-video__inner-gallery:nth-child(6),
    .tournament-gallery-figma .tournoment-image-and-video__inner-gallery:nth-child(7) {
        grid-column: span 5;
        min-height: 162px;
    }

    .tournament-gallery-figma .tournoment-image-and-video__inner-gallery > a,
    .tournament-gallery-figma .tournoment-image-and-video__inner-gallery figure {
        display: block;
        height: 100%;
        margin: 0;
        position: relative;
        width: 100%;
    }

    .tournament-gallery-figma .tournoment-image-and-video__inner-gallery figure:before {
        background: linear-gradient(180deg, rgba(8, 10, 14, 0.08) 0%, rgba(8, 10, 14, 0.64) 100%);
        opacity: 1;
        visibility: visible;
    }

    .tournament-gallery-figma .tournoment-image-and-video__inner-gallery img,
    .tournament-gallery-figma .tournoment-image-and-video__inner-gallery video {
        border-radius: 14px;
        display: block;
        height: 100%;
        object-fit: cover;
        width: 100%;
    }

    .tournament-gallery-figma .tournoment-image-and-video__inner-gallery:hover {
        border-color: rgba(241, 0, 57, 0.28);
        box-shadow: 0 38px 72px rgba(0, 0, 0, 0.34);
        transform: translateY(-2px);
    }

    .tournament-gallery-figma .tournoment-image-and-video__inner-gallery:hover figure {
        filter: none;
    }

    .tournament-gallery-figma .tournoment-image-and-video__inner-gallery figure img,
    .tournament-gallery-figma .tournoment-image-and-video__inner-gallery figure video {
        transition: transform 0.35s ease;
    }

    .tournament-gallery-figma .tournoment-image-and-video__inner-gallery:hover figure img,
    .tournament-gallery-figma .tournoment-image-and-video__inner-gallery:hover figure video {
        transform: scale(1.02);
    }

    .tournament-gallery-figma .tournoment-image-and-video__inner-gallery .icon-gallery {
        background: rgba(12, 14, 18, 0.52);
        border: 1px solid rgba(255, 255, 255, 0.14);
        border-radius: 12px;
        color: #ffffff;
        font-size: 18px;
        left: 16px;
        padding: 12px;
        top: 16px;
    }

    .tournament-gallery-figma .tournoment-image-and-video__inner-gallery:hover .icon-gallery {
        opacity: 1;
        visibility: visible;
    }

    .tournament-gallery-figma .tournoment-image-and-video__gallery-zoom {
        background: rgba(8, 10, 14, 0.38);
        border-radius: 16px;
        inset: 0;
        justify-content: center;
        left: 0;
        opacity: 0;
        padding: 24px;
        top: 0;
        transform: none;
        visibility: hidden;
    }

    .tournament-gallery-figma .tournoment-image-and-video__gallery-zoom i {
        background: linear-gradient(180deg, #f10039 0%, #8b0021 100%);
        border-radius: 18px;
        box-shadow: 0 14px 32px rgba(139, 0, 33, 0.28);
        font-size: 22px;
        margin-bottom: 12px;
        padding: 16px;
    }

    .tournament-gallery-figma .tournoment-image-and-video__gallery-zoom em {
        color: #ffffff;
        font-size: 13px;
        font-style: normal;
        font-weight: 700;
        line-height: 20px;
    }

    .tournament-gallery-figma .tournoment-image-and-video__footer {
        align-items: center;
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        justify-content: center;
        margin-top: 24px;
    }

    .tournament-gallery-figma .tournoment-image-and-video__footer span {
        align-items: center;
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 12px;
        color: #ffffff;
        display: inline-flex;
        font-size: 14px;
        font-weight: 700;
        height: 44px;
        justify-content: center;
        margin-left: 0;
        min-width: 44px;
        padding: 0 14px;
    }

    .tournament-gallery-figma .tournoment-image-and-video__footer span:hover,
    .tournament-gallery-figma .tournoment-image-and-video__footer .active {
        background: rgba(255, 255, 255, 0.1);
        border-color: rgba(255, 255, 255, 0.16);
        color: #ffffff;
    }

    body.light-mode .tournament-gallery-figma.tournoment-image-and-video {
        background: #ffffff;
        border-color: rgba(0, 0, 0, 0.06);
        box-shadow: 0 18px 48px rgba(16, 24, 40, 0.08);
    }

    body.light-mode .tournament-gallery-figma .tournoment-image-and-video__headr span {
        color: #181d27;
    }

    body.light-mode .tournament-gallery-figma .tournoment-image-and-video__headr em {
        color: #717680;
    }

    body.light-mode .tournament-gallery-figma .tournoment-image-and-video__headr:before {
        background: #e9eaeb;
    }

    body.light-mode .tournament-gallery-figma .tournoment-image-and-video__inner-gallery {
        background: #f8fafc;
        border-color: rgba(0, 0, 0, 0.08);
        box-shadow: 0 22px 48px rgba(16, 24, 40, 0.08);
    }

    body.light-mode .tournament-gallery-figma .tournoment-image-and-video__inner-gallery figure:before {
        background: linear-gradient(180deg, rgba(12, 18, 28, 0.04) 0%, rgba(12, 18, 28, 0.18) 100%);
    }

    body.light-mode .tournament-gallery-figma .tournoment-image-and-video__inner-gallery .icon-gallery {
        background: rgba(255, 255, 255, 0.72);
        border-color: rgba(0, 0, 0, 0.08);
        color: #181d27;
    }

    body.light-mode .tournament-gallery-figma .tournoment-image-and-video__gallery-zoom {
        background: rgba(255, 255, 255, 0.36);
    }

    body.light-mode .tournament-gallery-figma .tournoment-image-and-video__footer span {
        background: #ffffff;
        border-color: #e9eaeb;
        color: #181d27;
    }

    body.light-mode .tournament-gallery-figma .tournoment-image-and-video__footer span:hover,
    body.light-mode .tournament-gallery-figma .tournoment-image-and-video__footer .active {
        background: rgba(241, 0, 57, 0.08);
        border-color: rgba(241, 0, 57, 0.16);
        color: #f10039;
    }

    @media (max-width: 991px) {
        .tournament-gallery-figma.tournoment-image-and-video {
            border-radius: 24px;
            padding: 18px;
        }

        .tournament-gallery-figma .tournoment-image-and-video__headr {
            align-items: flex-start;
            flex-direction: column;
            gap: 4px;
        }

        .tournament-gallery-figma .tournoment-image-and-video__headr span {
            font-size: 20px;
            line-height: 28px;
        }

        .tournament-gallery-figma .tournoment-image-and-video__gallery {
            grid-template-columns: repeat(6, minmax(0, 1fr));
        }

        .tournament-gallery-figma .tournoment-image-and-video__inner-gallery:nth-child(1) {
            min-height: 260px;
        }

        .tournament-gallery-figma .tournoment-image-and-video__inner-gallery:nth-child(2),
        .tournament-gallery-figma .tournoment-image-and-video__inner-gallery:nth-child(3),
        .tournament-gallery-figma .tournoment-image-and-video__inner-gallery:nth-child(4),
        .tournament-gallery-figma .tournoment-image-and-video__inner-gallery:nth-child(5),
        .tournament-gallery-figma .tournoment-image-and-video__inner-gallery:nth-child(6),
        .tournament-gallery-figma .tournoment-image-and-video__inner-gallery:nth-child(7) {
            grid-column: span 3;
            min-height: 170px;
        }
    }

    @media (max-width: 575px) {
        .tournament-gallery-figma.tournoment-image-and-video {
            padding: 14px;
        }

        .tournament-gallery-figma .tournoment-image-and-video__headr span {
            font-size: 18px;
            line-height: 26px;
        }

        .tournament-gallery-figma .tournoment-image-and-video__headr em {
            font-size: 12px;
            line-height: 18px;
        }

        .tournament-gallery-figma .tournoment-image-and-video__headr:before {
            left: -14px;
            right: -14px;
        }

        .tournament-gallery-figma .tournoment-image-and-video__gallery {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 6px;
        }

        .tournament-gallery-figma .tournoment-image-and-video__inner-gallery:nth-child(1) {
            min-height: 192px;
        }

        .tournament-gallery-figma .tournoment-image-and-video__inner-gallery:nth-child(2),
        .tournament-gallery-figma .tournoment-image-and-video__inner-gallery:nth-child(3),
        .tournament-gallery-figma .tournoment-image-and-video__inner-gallery:nth-child(4),
        .tournament-gallery-figma .tournoment-image-and-video__inner-gallery:nth-child(5),
        .tournament-gallery-figma .tournoment-image-and-video__inner-gallery:nth-child(6),
        .tournament-gallery-figma .tournoment-image-and-video__inner-gallery:nth-child(7) {
            min-height: 132px;
        }

        .tournament-gallery-figma .tournoment-image-and-video__gallery-zoom i {
            font-size: 18px;
            margin-bottom: 8px;
            padding: 13px;
        }

        .tournament-gallery-figma .tournoment-image-and-video__gallery-zoom em {
            font-size: 11px;
        }

        .tournament-gallery-figma .tournoment-image-and-video__footer {
            gap: 6px;
        }

        .tournament-gallery-figma .tournoment-image-and-video__footer span {
            border-radius: 10px;
            font-size: 13px;
            height: 40px;
            min-width: 40px;
            padding: 0 12px;
        }
    }

    .leaderboard-wrapper.tournament-leaderboard-figma {
        margin-top: 24px;
        position: relative;
    }

    .leaderboard-wrapper.tournament-leaderboard-figma::before {
        content: "";
        position: absolute;
        inset: auto 10% -48px;
        height: 260px;
        background: radial-gradient(circle, rgba(241, 0, 57, 0.16) 0%, rgba(241, 0, 57, 0) 72%);
        filter: blur(90px);
        pointer-events: none;
        z-index: 0;
    }

    .leaderboard-wrapper.tournament-leaderboard-figma > * {
        position: relative;
        z-index: 1;
    }

    .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin {
        margin-top: 0;
    }

    .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin::before {
        display: none;
    }

    .leaderboard-wrapper.tournament-leaderboard-figma .competition-stages__header {
        align-items: center;
        background: rgba(9, 11, 16, 0.82);
        border: 1px solid rgba(255, 255, 255, 0.06);
        border-radius: 18px;
        margin: 0 0 14px;
        padding: 16px 18px;
    }

    .leaderboard-wrapper.tournament-leaderboard-figma .competition-stages__header + .ranking-tables {
        margin-bottom: 22px;
    }

    .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-tables {
        border-collapse: separate;
        border-spacing: 0 8px;
    }

    .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-tables tr:first-child {
        transform: none;
    }

    .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-tables th,
    .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-tables th:first-child,
    .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-tables th:last-child {
        color: #9499ac;
        font-size: 14px;
        font-weight: 500;
        line-height: 20px;
        padding: 0 16px 10px;
        text-align: center;
    }

    .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-tables th:nth-child(2) span {
        padding-right: 0;
    }

    .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-tables td {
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

    .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-tables td:first-child {
        border-right: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 0 12px 12px 0;
    }

    .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-tables td:last-child {
        border-left: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 12px 0 0 12px;
    }

    .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .the-first-winners-tbl:hover td {
        background: rgba(43, 17, 25, 0.94);
        border-color: rgba(241, 0, 57, 0.18);
        transform: none;
    }

    .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .rank-number-tbl {
        color: #ffffff;
        font-size: 16px;
        font-weight: 700;
    }

    .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .player-name-tbl span {
        gap: 8px;
    }

    .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .player-name-tbl a {
        color: #ffffff;
    }

    .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .pic-player-tbl {
        width: 32px;
        height: 32px;
        border: 2px solid rgba(255, 255, 255, 0.12);
        box-shadow: 0 0 0 3px rgba(255, 255, 255, 0.04);
    }

    .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .prize-money-tbl {
        color: #ffffff;
        font-weight: 600;
    }

    .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .prize-money-tbl em,
    .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .competition-stages__date {
        color: #9499ac;
    }

    .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .competition-stages__header span {
        color: #ffffff;
        font-size: 18px;
        line-height: 28px;
    }

    .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .competition-stages__lavel {
        color: #e3f071;
    }

    .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-row--qualified td {
        background: linear-gradient(180deg, rgba(22, 72, 49, 0.92) 0%, rgba(18, 48, 31, 0.92) 100%);
        border-color: rgba(77, 181, 121, 0.24);
    }

    body.light-mode .leaderboard-wrapper.tournament-leaderboard-figma::before {
        background: radial-gradient(circle, rgba(241, 0, 57, 0.08) 0%, rgba(241, 0, 57, 0) 72%);
    }

    body.light-mode .leaderboard-wrapper.tournament-leaderboard-figma .competition-stages__header {
        background: rgba(255, 255, 255, 0.94);
        border-color: #e9eaeb;
        box-shadow: 0 14px 34px rgba(16, 24, 40, 0.06);
    }

    body.light-mode .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-tables th {
        color: #535862;
    }

    body.light-mode .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-tables td {
        background: #fff6f8;
        border-bottom-color: rgba(214, 28, 78, 0.10);
        border-top-color: rgba(214, 28, 78, 0.10);
        color: #181d27;
    }

    body.light-mode .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-tables td:first-child {
        border-right-color: rgba(214, 28, 78, 0.10);
    }

    body.light-mode .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-tables td:last-child {
        border-left-color: rgba(214, 28, 78, 0.10);
    }

    body.light-mode .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .player-name-tbl a,
    body.light-mode .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .competition-stages__header span,
    body.light-mode .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .prize-money-tbl,
    body.light-mode .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .rank-number-tbl {
        color: #181d27;
    }

    body.light-mode .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .prize-money-tbl em,
    body.light-mode .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .competition-stages__date {
        color: #717680;
    }

    body.light-mode .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .the-first-winners-tbl:hover td {
        background: #ffeef2;
        border-color: rgba(214, 28, 78, 0.16);
    }

    body.light-mode .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-row--qualified td {
        background: linear-gradient(180deg, #ecfdf3 0%, #dcfae6 100%);
        border-color: rgba(18, 183, 106, 0.18);
    }

    @media (max-width: 767px) {
        .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin {
            padding-bottom: 8px;
        }

        .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .competition-stages__header {
            min-width: 720px;
        }

        .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-tables td,
        .leaderboard-wrapper.tournament-leaderboard-figma .competition-ranking-skin .ranking-tables th {
            padding-left: 12px;
            padding-right: 12px;
        }
    }

    body.light-mode .reports-tournoment .logs-container {
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    body.light-mode .reports-tournoment__player-report {
        align-items: stretch;
        background: transparent;
        border-radius: 28px;
        box-shadow: none;
        margin-bottom: 0;
        min-height: 124px;
    }

    body.light-mode [data-tabc^=apps-] .reports-tournoment__player-report {
        background: #f5f5f5;
        border: 1px solid rgba(0, 0, 0, 0.04);
        border-radius: 28px;
        box-shadow: none;
        backdrop-filter: blur(80px);
    }

    body.light-mode .reports-tournoment__player-report::after {
        width: 4px;
        right: 0;
        top: 33px;
        bottom: 33px;
        height: auto;
        border-radius: 20px 0 0 20px;
    }

    body.light-mode .reports-tournoment__content-section {
        align-items: flex-start;
        background: transparent;
        border-radius: 28px;
        box-shadow: none;
        gap: 16px;
        min-height: 124px;
        padding: 16px 20px;
    }

    body.light-mode .reports-tournoment__content-section-right {
        flex: 1 1 auto;
        min-width: 0;
    }

    body.light-mode .reports-tournoment__content-section-right em {
        color: #181d27;
        display: block;
        font-size: 16px;
        font-style: normal;
        font-weight: 700;
        line-height: 24px;
    }

    body.light-mode .reports-tournoment__content-section-right-bottom {
        align-items: center;
        display: flex;
        flex-wrap: wrap;
        gap: 8px 16px;
        margin-top: 16px;
    }

    body.light-mode .reports-tournoment__content-section-right-bottom span,
    body.light-mode .reports-tournoment__content-section-right-bottom span *:not(ins) {
        color: #181d27;
        font-size: 14px;
        font-weight: 325;
        line-height: 20px;
    }

    body.light-mode .reports-tournoment__content-section-right-bottom a,
    body.light-mode .reports-tournoment__content-section-right-bottom a *,
    body.light-mode .reports-tournoment__content-section-right-bottom u {
        color: #181d27 !important;
        text-decoration: underline;
        text-underline-offset: 2px;
    }

    body.light-mode .reports-tournoment__content-section-right-bottom ins {
        color: #181d27;
        font-size: 16px;
        font-weight: 700;
        line-height: 24px;
        margin-left: 0;
        min-width: 0;
    }

    body.light-mode .reports-tournoment__content-section-right-bottom ins::before {
        display: none;
    }

    body.light-mode .reports-tournoment__content-section-left {
        flex: 0 0 auto;
        min-width: 72px;
    }

    body.light-mode .reports-tournoment__content-section-left span {
        color: #535862;
        display: block;
        font-size: 11px;
        font-weight: 325;
        line-height: 14px;
        text-align: left;
        white-space: nowrap;
    }

    body.light-mode .reports-tournoment__player-report-pic {
        margin-left: 12px;
    }

    body.light-mode .reports-tournoment__player-report-pic img {
        border-radius: 14px;
        height: 84px;
        object-fit: cover;
        width: 86px;
    }

    body.light-mode .reports-tournoment__footer-number {
        align-items: center;
        background: #ffffff;
        border: 1px solid #e9eaeb;
        border-radius: 18px;
        box-shadow: 0 12px 30px rgba(16, 24, 40, 0.05);
        margin-bottom: 50px;
        padding: 12px 16px;
    }

    body.light-mode .reports-tournoment__footer-number span {
        align-items: center;
        border: 1px solid transparent;
        border-radius: 12px;
        color: #535862;
        display: inline-flex;
        font-size: 14px;
        font-weight: 600;
        justify-content: center;
        min-width: 40px;
        padding: 8px 12px;
    }

    body.light-mode .reports-tournoment__footer-number span:hover {
        background: rgba(241, 0, 57, 0.06);
        color: #181d27;
    }

    body.light-mode .reports-tournoment__footer-number .active {
        background: rgba(241, 0, 57, 0.08);
        border-color: rgba(241, 0, 57, 0.14);
        color: #181d27;
    }

    /* Announcement section dark mode */
    .news-tournoment {
        background: rgba(9, 11, 16, 0.96);
        border: 1px solid rgba(255, 255, 255, 0.06);
        border-radius: 24px;
        box-shadow: none;
    }

    .news-tournoment__items li::before {
        background-color: rgba(255, 255, 255, 0.06);
    }

    .news-tournoment__item-title {
        color: #f10039;
    }

    .news-tournoment__item-body,
    .news-tournoment__item-text,
    .news-tournoment__item-content {
        color: #c8cfdb;
    }

    .news-tournoment__item-date {
        color: #6b7280;
    }

    body.light-mode .news-tournoment {
        background: #ffffff;
        border-color: rgba(0, 0, 0, 0.06);
        box-shadow: 0 1px 3px rgba(140, 160, 180, 0.15);
    }

    body.light-mode .news-tournoment__items li::before {
        background-color: #eaedef;
    }

    body.light-mode .news-tournoment__item-body,
    body.light-mode .news-tournoment__item-text,
    body.light-mode .news-tournoment__item-content {
        color: #6a7279;
    }

    body.light-mode .news-tournoment__item-date {
        color: #9099a2;
    }

    @media (max-width: 767px) {
        body.light-mode .reports-tournoment__content-section {
            gap: 12px;
            padding: 14px 16px;
        }

        body.light-mode .reports-tournoment__content-section-left {
            min-width: 0;
            width: 100%;
        }

        body.light-mode .reports-tournoment__content-section-left span {
            text-align: right;
        }

        body.light-mode .reports-tournoment__player-report::after {
            top: 24px;
            bottom: 24px;
        }

        body.light-mode .reports-tournoment__footer-number {
            padding: 10px 12px;
        }
    }
</style>
<div class="tournament__tab-slide">
    <div data-tabindex="popular">

        <div class="tab-title">
            <div id="tabs" class="tab-title-right">
                @if($competition->is_fake)
                    <div data-tab="apps-b8" data-parent="popular" class="tab-title-berakrt">توضیحات</div>
                    <div data-tab="apps-b" data-parent="popular" class="tab-title-berakrt ">براکت ها</div>

                    <div data-tab="apps-b2" data-parent="popular" class="tab-title-berakrt">نتایج</div>
                    <div data-tab="apps-b5" data-parent="popular" class="tab-title-berakrt">قوانین</div>
                @else
                    @if(!empty($bracketTabView))
                        <div data-tab="apps-b" data-parent="popular" class="tab-title-berakrt ">براکت ها</div>
                    @endif

                    <div data-tab="apps-b1" data-parent="popular" class="tab-title-berakrt active">جوایز</div>

                    @if(!empty($resultTabView))
                        <div data-tab="apps-b2" data-parent="popular" class="tab-title-berakrt">نتایج</div>
                        <div data-tab="rankingTab" data-parent="popular" class="tab-title-berakrt"> جدول رده‌بندی </div>
                    @endif

                    <div data-tab="apps-b3" data-parent="popular" class="tab-title-berakrt">اطلاعیه ها</div>
                    <div data-tab="apps-b4" data-parent="popular" class="tab-title-berakrt">گزارشات</div>
                    <div data-tab="apps-b5" data-parent="popular" class="tab-title-berakrt">قوانین</div>
                    <div data-tab="apps-b8" data-parent="popular" class="tab-title-berakrt">توضیحات</div>
                    <div data-tab="apps-b7" data-parent="popular" class="tab-title-berakrt"
                         data-action="comments" onclick="actions(this)">نظرات</div>
                    <div data-tab="apps-b6" data-parent="popular" class="tab-title-berakrt">گالری تصاویر و فیلم</div>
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
                                <div class="tournament-awards-figma__card platform-box platform-rank-{{ $card['placement'] }}">
                                    <div class="tournament-awards-figma__avatar-wrap">
                                        <div class="tournament-awards-figma__avatar-ring">
                                            <img
                                                    src="{{ $participantModel && method_exists($participantModel, 'avatar') ? $participantModel->avatar() : asset('assets/img/default.jpg') }}"
                                                    alt="{{ $participant?->displayName() ?? $card['label'] }}"
                                                    onerror="this.src='{{ asset('assets/img/default.jpg') }}'"
                                            >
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
                                                <img
                                                        class="theme-dependent-img img-rank-{{$card['placement']}}"
                                                        src="{{ $card['medal'] }}"
                                                        data-src-dark="{{ $card['medal'] }}"
                                                        data-src-light="{{ $card['medalLight'] }}"
                                                        alt="مدال {{ $card['label'] }}"
                                                >
                                                <strong>{{ $card['label'] }}</strong>
                                            </div>
                                            <div class="tournament-awards-figma__stats">
                                                <div class="tournament-awards-figma__stat">
                                                    <span class="tournament-awards-figma__stat-value">{{ $participant?->countDraws() ?? '۰' }}</span>
                                                    <span class="tournament-awards-figma__stat-label">تساوی</span>
                                                </div>
                                                <div class="tournament-awards-figma__stat">
                                                    <span class="tournament-awards-figma__stat-value">{{ $participant?->countLoses() ?? '۰' }}</span>
                                                    <span class="tournament-awards-figma__stat-label">باخت</span>
                                                </div>
                                                <div class="tournament-awards-figma__stat">
                                                    <span class="tournament-awards-figma__stat-value">{{ $participant?->countWins() ?? '۰' }}</span>
                                                    <span class="tournament-awards-figma__stat-label">برد</span>
                                                </div>
                                            </div>
                                            <div class="tournament-awards-figma__divider"></div>
                                            <div class="tournament-awards-figma__prize">
                                                <span class="tournament-awards-figma__prize-currency">تومان</span>
                                                <span class="tournament-awards-figma__prize-amount">{{ $card['amount'] > 0 ? number_format($card['amount']) : '۰' }}</span>
                                            </div>
                                            <div class="tournament-awards-figma__actions">
                                                @if($canInteract)
                                                    <a href="{{ $participantModel->chatUrl() }}" class="tournament-awards-figma__action" title="{{ $participant?->displayName() }}">
                                                        <i class="far fa-comment-alt"></i>
                                                        <span>ارسال پیام</span>
                                                    </a>
                                                    <button
                                                            class="tournament-awards-figma__action toggleFollowEvent {{ $isFollowed ? 'active' : '' }}"
                                                            data-type="{{ $participantModel->getMorphClass() }}"
                                                            data-id="{{ $participantModel->id }}"
                                                            type="button"
                                                    >
                                                        <i class="{{ $isFollowed ? 'fas fa-heart text-danger' : 'far fa-heart' }}"></i>
                                                        <span>{{ $isFollowed ? 'دنبال شده' : 'دنبال کردن' }}</span>
                                                    </button>
                                                @else
                                                    <span class="tournament-awards-figma__action is-disabled">
                                                        <i class="far fa-comment-alt"></i>
                                                        <span>ارسال پیام</span>
                                                    </span>
                                                    <span class="tournament-awards-figma__action is-disabled">
                                                        <i class="far fa-heart"></i>
                                                        <span>دنبال کردن</span>
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        @if($awardTableParticipants->isNotEmpty())
                            <div class="tournament-awards-figma__table">
                                <div class="tournament-awards-figma__table-header">
                                    <div>رتبه</div>
                                    <div>نام بازیکن</div>
                                    <div>برد</div>
                                    <div>باخت</div>
                                    <div>تساوی</div>
                                    <div>جایزه</div>
                                    <div></div>
                                </div>

                                @foreach($awardTableParticipants as $participant)
                                    @php
                                        $participantModel = $participant->participant;
                                        $canInteract = $participantModel && $participantModel->getMorphClass() === 'User';
                                        $isFollowed = $canInteract ? has_like($participantModel, 'active') : false;
                                        $prizeAmount = (int) data_get($awardAmounts->get($participant->placement - 1), 'amount', 0);
                                        $username = $participantModel && method_exists($participantModel, 'username') ? $participantModel->username() : null;
                                    @endphp
                                    <div class="tournament-awards-figma__table-row">
                                        <div class="tournament-awards-figma__rank">{{ $participant->placement() }}</div>
                                        <div class="tournament-awards-figma__player">
                                            <img
                                                    class="tournament-awards-figma__player-avatar"
                                                    src="{{ $participantModel && method_exists($participantModel, 'avatar') ? $participantModel->avatar() : asset('assets/img/default.jpg') }}"
                                                    alt="{{ $participant->displayName() }}"
                                                    onerror="this.src='{{ asset('assets/img/default.jpg') }}'"
                                            >
                                            <div class="tournament-awards-figma__player-meta">
                                                <strong>{{ $participant->displayName() }}</strong>
                                                @if($username)
                                                    <span>{{ '@' . $username }}</span>
                                                @endif
                                            </div>

                                        </div>
                                        <div class="tournament-awards-figma__metric">{{ $participant->countWins() }}</div>
                                        <div class="tournament-awards-figma__metric">{{ $participant->countLoses() }}</div>
                                        <div class="tournament-awards-figma__metric">{{ $participant->countDraws() }}</div>
                                        <div class="tournament-awards-figma__prize-cell">
                                            {{ $prizeAmount > 0 ? number_format($prizeAmount) . ' ت' : '-' }}
                                        </div>
                                        <div class="tournament-awards-figma__row-actions">
                                            @if($canInteract)
                                                <a href="{{ $participantModel->chatUrl() }}" class="tournament-awards-figma__action" title="{{ $participant->displayName() }}">
                                                    <i class="far fa-comment-alt"></i>
                                                    <span>ارسال پیام</span>
                                                </a>
                                                <button
                                                        class="tournament-awards-figma__action toggleFollowEvent {{ $isFollowed ? 'active' : '' }}"
                                                        data-type="{{ $participantModel->getMorphClass() }}"
                                                        data-id="{{ $participantModel->id }}"
                                                        type="button"
                                                >
                                                    <i class="{{ $isFollowed ? 'fas fa-heart text-danger' : 'far fa-heart' }}"></i>
                                                    <span>{{ $isFollowed ? 'دنبال شده' : 'دنبال کردن' }}</span>
                                                </button>
                                            @else
                                                <span class="tournament-awards-figma__action is-disabled">
                                                    <i class="far fa-comment-alt"></i>
                                                    <span>ارسال پیام</span>
                                                </span>
                                                <span class="tournament-awards-figma__action is-disabled">
                                                    <i class="far fa-heart"></i>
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

            <div data-tabc="rankingTab" data-parent="popular" class="leaderboard-wrapper tournament-leaderboard-figma">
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
                    <div class="news-tournoment">
                        <ul class="news-tournoment__items">
                            @foreach($announcements as $announcement)
                                <li data-id="{{$announcement->id}}">
                                    <h2 class="news-tournoment__item-title">{{$announcement->title}}</h2>
                                    <p class="news-tournoment__item-body">{!! $announcement->description !!}</p>
                                    <span class="news-tournoment__item-date">{{Pdate($announcement->created_at)}}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="news-tournoment__footer-number">

                    </div>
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
                        <div class="tournoment-rules-game__header text-center">
                            <span style="color: var(--text-primary)">قوانین بازی</span>
                            <hr style="opacity: 0.32;
background: var(--divider, radial-gradient(50% 50% at 50% 50%, #CC8B8B 0%, rgba(163, 59, 59, 0.00) 100%));height: 1px">
                        </div>
                        <div class="tournoment-rules-game__text col-24">{!! $rules !!}</div>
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
                    <div class="tournoment-image-and-video tournament-gallery-figma">
                        <div class="tournoment-image-and-video__headr">
                            <span>چندرسانه‌ای</span>
                            <em>{{$competition->title}}</em>
                        </div>
                        <div class="tournoment-image-and-video__gallery">
                            @foreach((array)@$gallery['data'] as $media)
                                <div class="tournoment-image-and-video__inner-gallery">
                                    <a href="{{@$media['original']}}" class="glightbox">
                                        <figure>
                                            {!! @$media['htmlTag'] !!}
                                        </figure>
                                        {!! @$media['typeIcon'] !!}
                                        <div class="tournoment-image-and-video__gallery-zoom">
                                            <i class="icon-screen-shot"></i>
                                            <em>تمام صفحه</em>
                                        </div>
                                    </a>
                                </div>
                            @endforeach
                        </div>
                        @if($gallery['pagination']['countAll'] > $gallery['pagination']['perPage'])
                            <div class="tournoment-image-and-video__footer text-center">

                                @for($page = 1;$gallery['pagination']['countAll'] > ($page * $gallery['pagination']['perPage'] - $gallery['pagination']['perPage']);$page++)
                                    <span data-page="{{$page}}" data-action="gallery" onclick="actions(this)" {!! $page == 1?'class="active"':'' !!}>{{$page}}</span>
                                @endfor

                            </div>
                        @endif
                    </div>
                @endif
            </div>
            <!-- comments -->
            <div data-tabc="apps-b7" data-parent="popular" id="captureArea">
                <div class="user-comments-tournoment">
                    <div class="user-comments-tournoment__header">
                        <div class="user-comments-tournoment__header-right">
                            <span>دیدگاه کاربران</span>
                            <em>{{$competition->title}}</em>
                        </div>
                        <div class="user-comments-tournoment__header-left">
                            <span>فیلتر </span>
                            <div class="comments__select">
                                <select>
                                    <option value="latest">جدید</option>
                                    <option value="popular" selected>محبوب</option>
                                    <option value="oldest">قدیمی</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="comments__pagination"></div>

                    @if(isLogin() && $commentsActivate == 1)
                        <div id="comment-form-container" class="user-comments-tournoment__submit">
                            <div class="user-comments-tournoment__submit-top">
                                <figure>
                                    <img src="{{auth()->user()->avatar()}}" alt="{{auth()->user()->displayName(false)}}" onerror="this.src='/assets/img/default.jpg'">
                                </figure>
                                <em>{{auth()->user()->displayName()}} بنویس
                                    <span>بر روی مسابقه {{$competition->title}} <span></span></span>
                                </em>
                            </div>
                            <form id="comment_form" class="user-comments-tournoment__submit-content" onsubmit="sendTournamentComment($(this).find('input[name=title]').val(),$(this).find('textarea[name=content]').val(),this)">
                                @csrf
                                <div class="user-comments-tournoment__submit-content-right">
                                    <button type="submit">
                                        <i class="icon-arr-up"></i>
                                        <span>ارسال دیدگاه</span>
                                    </button>
                                </div>
                                <div class="user-comments-tournoment__submit-content-left">
                                    <input name="title" type="text" placeholder="عنوان خود را اینجا وارد نمایید  ..." value="{{old('title')}}">
                                    @include('frontend.hashtag.suggest', ['txtName'=>'content', 'txtId'=>'content'])
                                </div>
                            </form>
                        </div>
                    @endif

                    @if(!isLogin() && $commentsActivate == 1)
                        <div class="tournament-awards-figma__empty">
                            <div class="tournament-awards-figma__empty-visual" aria-hidden="true">
                                <img class="tournament-awards-figma__empty-layer" src="{{ $awardsEmptyStateAssets['background'] }}" alt="">
                                <img class="tournament-awards-figma__empty-search" src="{{ $awardsEmptyStateAssets['search'] }}" alt="">
                                <img class="tournament-awards-figma__empty-line tournament-awards-figma__empty-line--one" src="{{ $awardsEmptyStateAssets['lineOne'] }}" alt="">
                                <img class="tournament-awards-figma__empty-line tournament-awards-figma__empty-line--two" src="{{ $awardsEmptyStateAssets['lineTwo'] }}" alt="">
                            </div>
                            <div class="tournament-awards-figma__empty-text">برای ارسال دیدگاه ابتدا وارد حساب کاربری خود شوید.</div>
                        </div>
                    @endif
                </div>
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

<div id="register" class="overlay">
    <div class="popup">
        <div class="content box-div">
            <form onsubmit="ajaxForm(this)" data-action="ticket" method="POST" action="{{route('competitions.single.action',$competition->id)}}">
                <div class="box-div__header">
                    <h2>خرید بلیط و شرکت در مسابقه</h2>
                    <i class="icon-close"></i>
                </div>
                @if(!is_null($chances = $competition->retryChances()) && $chances = json_decode($chances->value,true))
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
                                           name="platformId" placeholder="آیدی شما در این بازی">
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
@section('script')
    <link rel="stylesheet" href="{{ asset('assets/css/leaderboard.css') }}">
    <script type="text/javascript" src="https://cdn.map.ir/web-sdk/1.4.2/js/mapp.env.js"></script>
    <script type="text/javascript" src="https://cdn.map.ir/web-sdk/1.4.2/js/mapp.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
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

            if (window.location.hash === "#comment") {

                setTimeout(function () { $('[data-tab="apps-b7"]').trigger("click");}, 500);
            }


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
            Toast.fire({
                title: "لینک مسابقه کپی شد",
                icon: "success"
            });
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
            gallery: (elem,data,response) => {
                if (response.ok) {
                    $(`.tournoment-image-and-video__footer span.active`).removeClass('active');
                    $(elem).addClass('active');
                    let htmlRender = ``;
                    response.data.forEach(function(media){
                        htmlRender += `<div class="tournoment-image-and-video__inner-gallery"><a href="${media.original}" class="glightbox">
                                                <figure>
                                                    ${media.htmlTag}
                                                </figure>
                                                ${media.typeIcon}
                                                <div class="tournoment-image-and-video__gallery-zoom">
                                                    <i class="icon-screen-shot"></i>
                                                    <em>تمام صفحه</em>
                                                </div>
                                            </a></div>`;

                    });
                    $(`.tournoment-image-and-video__gallery`).html(htmlRender);
                    lightbox.reload();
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
                        htmlRender += `<li data-id="${item.id}">
                                            <h2 class="news-tournoment__item-title">${item.title}</h2>
                                            <p class="news-tournoment__item-text">${item.excerpt}</p>
                                            ${item.excerpt !== item.content?`<p class="news-tournoment__item-content">${item.content}</p>
                                            <button class="news-tournoment__item-btn-view">مشاهده کامل</button>`:''}
                                            <span class="news-tournoment__item-date">${item.created_at}</span>
                                        </li>`;
                    });
                    $(`ul.news-tournoment__items`).html(htmlRender);
                }
            },
            comments: (elem,data,response) => {

                var hasComment = urlParams.get('did');
                let Path = window.location.pathname;
                if(hasComment){
                    Path = window.location.pathname +"?did="+hasComment;
                }
                window.location.href = window.location.origin+ Path  + '#comment';
                $('.user-comments-tournoment__content').remove();
                $('.user-comments-tournoment .alert-top-beraket, .user-comments-tournoment .tournament-awards-figma__empty').remove();

                let htmlRender = ``;
                if (response.data.length > 0){
                    response.data.forEach((comment) => {
                        htmlRender += pushComment(comment);
                    });
                }
                else {
                    htmlRender = `<div class="tournament-awards-figma__empty">
                        <div class="tournament-awards-figma__empty-visual" aria-hidden="true">
                            <img class="tournament-awards-figma__empty-layer" src="{{ $awardsEmptyStateAssets['background'] }}" alt="">
                            <img class="tournament-awards-figma__empty-search" src="{{ $awardsEmptyStateAssets['search'] }}" alt="">
                            <img class="tournament-awards-figma__empty-line tournament-awards-figma__empty-line--one" src="{{ $awardsEmptyStateAssets['lineOne'] }}" alt="">
                            <img class="tournament-awards-figma__empty-line tournament-awards-figma__empty-line--two" src="{{ $awardsEmptyStateAssets['lineTwo'] }}" alt="">
                        </div>
                        <div class="tournament-awards-figma__empty-text">دیدگاهی یافت نشد.</div>
                    </div>`;
                }
                $(htmlRender).insertBefore('.comments__pagination');

                if (response.countAll > response.perPage){
                    let paginationRender = '<div class="news-tournoment__footer-number">';
                    const SortType = $(`.comments__select select`).val();
                    for(let page = 1;response.countAll > (page * response.perPage - response.perPage);page++){
                        paginationRender += `<span data-page="${page}" data-sort="${SortType}" data-action="comments" onclick="actions(this)" ${page === response.page?'class="active"':''}>${page}</span>`;
                    }
                    paginationRender += '</div>';
                    $('.comments__pagination').html(paginationRender);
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
            },
            "delete-comment":(elem,data,response)=>{
                if(response.ok){
                    location.reload();
                }
            }
        }

        function pushComment(comment,location = 'bottom',currentDepth = 1,maxDepth = 50){

            let htmlRender = "";
            let ParentClass = currentDepth === 1 ? "parent" : "isReply" ;

            let title = comment.title==null ?  "" : comment.title  ;
            htmlRender += `<div data-id="${comment.id}" data-name="${comment.user.name}" class="user-comments-tournoment__content ${ParentClass}" style="flex-wrap:wrap">
                                    <div class="user-comments-tournoment__date-avatar">
                                        <figure class="user-comments-tournoment__content-profil">
                                            <img src="${comment.user.avatar}" alt="${comment.user.name}">
                                        </figure>
                                        <em>${comment.date.day}</em>
                                        <span>${comment.date.month}</span>
                                        <span>${comment.date.year}</span>
                                    </div>
                                    <div class="user-comments-tournoment__content-left" style="width: unset">
                                        <div class="user-comments-tournoment__content-left-top">
                                            <em class="user-comments-tournoment__content-posted-by"><a href="${comment.user.url}" title="${comment.user.name}">${comment.user.blueTick} ${comment.user.name}</a> نوشته</em>
                                            <span class="user-comments-tournoment__content-title">${title}</span>
                                        </div>
                                        <p class="user-comments-tournoment__content-text">${comment.content}</p>`;

            if(comment.user_tags != null) {
                comment.user_tags.forEach(function (item) {
                    htmlRender += `<a href="/u/${item}" style="color:orangered"><b>@${item}</b></a><br></div>`;
                });
            }

            commentReplyHtml = ` <div class="d-none d-lg-flex">

                                    <div class="comments__like ml-3 "
                                          onclick="attachedComment(this)" data-id="${comment.id}">
                                        <i class="icon-link"></i>
                                        <span>پیوند ثابت</span>
                                    </div>`;

            if(comment.canDelete){
                commentReplyHtml += `
                        <div title="حذف" class="comments__like ml-0 ml-lg-2 " onclick="actions(this)"
                                 data-action="delete-comment" data-id="${comment.id}">
                                <i class="icon-close-circle-border"></i>
                                <span>حذف</span>
                                </div>`;


            }
            commentReplyHtml += `</div>
    <div class="comments__dropdown-toggle d-block d-lg-none">
        <i class="icon-arr-l-no-d"></i>
    </div>    <div class="comments__dropdown-menu d-none">`;
            if(comment.canDelete) {
                commentReplyHtml += `
                        <div title="حذف" class="comments__like comments__dropdown-item ml-0 ml-lg-2 " onclick="actions(this)"
                                 data-action="delete-comment" data-id="${comment.id}">
                                <i class="icon-close-circle-border"></i>
                                <span>حذف</span>
                                </div>`;
            }
            commentReplyHtml += `


            <div class="comments__like comments__dropdown-item ml-3 "
            onclick="attachedComment(this)" data-id="${comment.id}">
                <i class="icon-link"></i>
            <span>پیوند ثابت</span>
            </div></div>`;





            htmlRender += `</div><div style="flex: 0 100%;" class="comments__footer mt-5 row position-relative justify-content-lg-start">
                                            <div class="comments__like ml-3 toggleLikeEvent${comment.liked?' active':''}" data-type="Comment" data-id="${comment.id}">
                                                <i class="icon-like"></i>
                                                <!--<span style="margin-left: 10px;">می پسندم</span>-->
                                                <em class="counter">${comment.likes}</em>
                                            </div>
                                            <div  class="comments__like mr-2  ml-3 toggleDislikeEvent ${comment.disliked?'active':''}" data-type="Comment" data-id="${comment.id}">
                                                <i class="icon-dislike"></i>
                                                <!--<span style="margin-left: 10px;">نمیپسندم</span>-->
                                                <em class="counter">${comment.dislikes}</em>
                                            </div>`;
            if(comment.replies.length>0 && ParentClass === 'parent'){
                htmlRender += `<div class="comments__show-replies comments__like ml-0 ml-lg-2">
                    <i class="icon-eye"></i>
                    <span style="align-self: center;margin-left: 15px;">نمایش پاسخ‌ها</span>
                </div>`;
            }
            htmlRender += ` <div onclick="replyComment(this)" style="margin-left: auto;" class="comments__reply comments__like ml-0 ml-lg-2">
                <i class="icon-arr-right-down-curve" style="margin-left: 7px;"></i>
                <span>
پاسخ
</span>

            </div>${commentReplyHtml}</div>`;




            htmlRender += `</div>`;

            // htmlRender += `</div>`;
            if(comment.replies.length > 0){
                //  htmlRender += `<ul style="margin-top:44px;margin-right:35px;">`;
                comment.replies.forEach(function(reply){
                    htmlRender += pushComment(reply,location,currentDepth+1);
                });
                // htmlRender += `</ul>`;
            }


            return htmlRender
        }


        function attachedComment(element){
            const parentDive = $(element).parents('div.user-comments-tournoment__content');
            let commentID = parentDive.prevAll("div.parent").attr('data-id');
            if(parentDive.hasClass("parent")){
                commentID = parentDive.attr('data-id');
            }

            if(commentID==undefined){

                commentID = element.attr('data-id');
            }
            reloadWithQueryStringVars({"did": commentID});
        }



        //Action buttons
        function actions(elem){
            let action = $(elem).attr('data-action');
            if (action in confirmables) {
                Swal.fire({
                    ...confirmables[action],
                    showCancelButton: true,
                    confirmButtonText: `تایید`,
                    cancelButtonText: `لغو`,
                }).then((result) => {
                    if (result.isConfirmed) {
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
                Swal.fire({
                    ...confirmables[action],
                    showCancelButton: true,
                    confirmButtonText: `تایید`,
                    cancelButtonText: `لغو`,
                }).then((result) => {
                    if (result.isConfirmed) {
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
                    Swal.fire({
                        icon: response.ok ? 'success' : 'error',
                        title: response.msg,
                    }).then((result) => {
                        if (!response.ok && response.msg.includes('تنظیمات')) { // Check if the "OK" button was clicked
                            window.location.href = '/dashboard/settings'; // Redirect after clicking OK
                        }
                        if (!response.ok && response.msg.includes('ثبت‌نام')) { // Check if the "OK" button was clicked
                            const currentUrl = encodeURIComponent(window.location.href);
                            window.location.href = `/login?redirect=${currentUrl}`;                        }
                    });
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
        //Comments
        function sortComments(){
            $('.tab-title-berakrt[data-tab=apps-b7]').attr('data-sort',$('.comments__select select').val());
        }
        sortComments();
        function replyComment(element){
            const parent = $(element).parents('[data-id]:eq(0)');
            let commentForm = $(`#comment_form`);
            let parentElement = commentForm.find('input[name=parent_id]');
            if (parentElement.length > 0){
                parentElement.val(parent.attr('data-id'));
            }else {
                commentForm.append(`<input type="hidden" name="parent_id" value="${parent.attr('data-id')}">`);
            }
            $(`.user-comments-tournoment__submit-top em span span`).html(`«در پاسخ به ${parent.attr('data-name')}» <i class="icon-close-circle-border" onclick="cancelCommentReply()"></i>`);
            $([document.documentElement, document.body]).animate({
                scrollTop: $('#comment-form-container').offset().top
            }, 500);
        }
        function cancelCommentReply(){
            $(`#comment_form input[name=parent_id]`).remove();
            $(`.user-comments-tournoment__submit-top em span span`).html('');
        }
        $(document).on('change','.comments__select select',function(){
            sortComments();
            $('.tab-title-berakrt[data-tab=apps-b7]').click();
        });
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
        function printBracket(){
            showLoader();
            const size = [400,600];
            let bracketWindow = window.open('', 'PRINT', `width=${size[0]},height=${size[1]},resizable=0`);
            bracketWindow.document.write(`<html>
                                            <head>
                                                ${document.querySelector('head').innerHTML}
                                                <style type="text/css" media="print">
                                                    @media print {
                                                        body {
                                                            print-color-adjust: exact;
                                                            -webkit-print-color-adjust: exact;
                                                        }
                                                    }
                                                    @page {
    size: 3000px auto;
    margin-left: 0px;
                                                        margin-right: 0px;
                                                        margin-top: 0px;
                                                        margin-bottom: 0px;
                                                        margin: 0;
                                                        print-color-adjust: exact;
                                                        -webkit-print-color-adjust: exact;
                                                    }
                                                </style>
                                            </head>
                                            <body class="print-bracket">
                                                <div class="tournament">
                                                    <div class="container">
                                                        <div class="head">
                                                            <div id="qrcode"></div>
                                                            <div class="competition-title"><a href="{{$competition->url()}}" title="{{$competition->title}}">{{$competition->title}}</a></div>
                                                        </div>
                                                        ${document.querySelector('.brackets').outerHTML}
                                                    </div>
                                                </div>
                                            </body>
                                        </html>`);
            bracketWindow.focus(); // necessary for IE >= 10*/
            const domListener = setInterval(function(){
                if (document.getElementsByClassName("print-bracket")){
                    try{
                        new QRCode(bracketWindow.document.getElementById('qrcode'), {
                            text: `{{$competition->url()}}`,
                            width: 128,
                            height: 128,
                            colorDark : "#000000",
                            colorLight : "#ffffff",
                            correctLevel : QRCode.CorrectLevel.H
                        });
                        closeLoader();
                        bracketWindow.print();
                        bracketWindow.document.close(); // necessary for IE >= 10
                        bracketWindow.close();
                    }catch (e){
                        //err
                    }
                    clearTimeout(domListener);
                }
            },300);
        }

        function sendTournamentComment(title,content, resetFormElement = null){
            event.preventDefault();
            var userTags = null;
            if($(resetFormElement).find('input[name="user_tags[]"]')){
                var userTags = [];
                $('input[name="user_tags[]"]').each(function() {
                    userTags.push($(this).val());
                });
            }

            let data = {
                _token: $('meta[name="csrf-token"]').attr('content'),
                content:content,
                parent_id:$(resetFormElement).find('input[name="parent_id"]').val(),
                userTags: userTags
            };
            if(title){
                data.title = title;
            }
            $.ajax({
                url: `{{route('competitions.single.action',[$competition->id,'action'=>'new-comment'])}}`,
                type: "POST",
                data: data,
                success: function(response){
                    Toast.fire({
                        'icon': response.ok?'success':'error',
                        'title': response.msg
                    });

                    if(response.ok){

                        $('.hatshtag_section').html('');
                        $(resetFormElement)[0].reset();
                        setTimeout(function () {
                            location = "#comment";
                            location.reload(true);
                        }, 1000);
                    }

                },
                error: function (xhr){
                    showError(xhr.status);
                }
            });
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
    <script src="https://unpkg.com/dom-to-image-more/dist/dom-to-image-more.min.js"></script>
    <script>

        function takeScreenshot() {
            showLoader();
            const div1 = document.getElementById('tournament-information');


            const elements = [...document.querySelectorAll('[data-tabc^="apps-"]')]
                .filter(el => getComputedStyle(el).display !== 'none');
            const div2 = elements[0];


// temp container
            const temp = document.createElement('div');
            temp.classList.add('tournament')
            temp.style.background = '#fff';
            temp.style.padding = '30px';      // ✅ offset
            // temp.style.display = 'inline-block';
            // temp.style.direction = 'rtl';
            // temp.style.fontFamily = 'Vazirmatn, Tahoma, sans-serif';

// Clone divs
            const clone1 = div1.cloneNode(true)
            const el = clone1.querySelector('#map');
            el?.remove();
            const clone2 = div2.cloneNode(true);

// ✅ Add margin BETWEEN divs
            clone1.style.marginBottom = '20px';          // vertical spacing
// OR: clone1.style.marginLeft = '20px';     // horizontal spacing

            temp.appendChild(clone1);
            temp.appendChild(clone2);

// must be in DOM
            document.body.appendChild(temp);

            domtoimage.toPng(temp,{  copyStyle: true}).then(dataUrl => {
                const link = document.createElement('a');
                link.download = 'screenshot.png';

                link.href = dataUrl;
                link.click();

                document.body.removeChild(temp); // cleanup
                closeLoader();
            });

        }
    </script>
@endsection
