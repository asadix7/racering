{{-- Manage tournament: alerts, title card (cover, title, game, actions) and tab switch.
     Figma: Atorit-Website 4038:180149 (desktop 4038:180155, mobile 5559:256637). --}}
@php
    $mgtTabs  = [
        'manage'        => 'مدیریت',
        'matches'       => 'مسابقات',
        'gallery'       => 'گالری',
        'announcements' => 'اطلاع رسانی',
        'settings'      => 'تنظیمات',
    ];
@endphp

<header class="mgt-head">
    <div class="mgt-head__info">
        <button type="button" class="mgt-head__menu" data-mgt-menu aria-haspopup="true" aria-expanded="false" aria-label="بخش‌های مدیریت مسابقه">
            <span class="dl-ico" style="--s:20px;--ico:url('{{ $ico('mgt-menu.svg') }}')"></span>
        </button>
        <img class="mgt-head__cover" src="{{ $mgtThumb }}" alt="{{ $competition->title }}" onerror="this.src='/assets/img/default.jpg'">
        <div class="mgt-head__text">
            <h1 class="mgt-head__title" title="{{ $competition->title }}">{{ $competition->title }}</h1>
            @if($mgtGame)
                <p class="mgt-head__game">{{ $mgtGame }}</p>
            @endif
        </div>
        <ul class="mgt-head__menu-list" data-mgt-menu-list role="menu" hidden>
            @foreach($mgtTabs as $key => $label)
                <li role="none"><button type="button" role="menuitem" data-mgt-tab="{{ $key }}">{{ $label }}</button></li>
            @endforeach
        </ul>
    </div>

    <div class="mgt-head__actions">
        <a class="mgt-btn mgt-btn--ghost mgt-head__view" href="{{ $competition->url() }}" target="_blank" title="{{ $competition->title }}">
            مشاهده
            <span class="dl-ico" style="--s:20px;--ico:url('{{ $ico('mgt-eye.svg') }}')"></span>
        </a>
        @if($competition->canCancelAction())
            <button type="button" class="mgt-btn mgt-btn--danger-text mgt-head__cancel" data-action="cancel" onclick="actions(this)" {{ $competition->isCanceled() ? 'disabled' : '' }}>
                لغو مسابقه
                <img src="{{ asset('assets/img/mgt-chequered-flag.png') }}" alt="" width="20" height="20">
            </button>
        @endif
        @unless($competition->is_fake)
            <button type="button" class="mgt-btn mgt-btn--success mgt-head__start" data-action="start" onclick="actions(this)" {{ !$competition->canStart() ? 'disabled' : '' }}>
                شروع مسابقه
                <img src="{{ asset('assets/img/mgt-trophy.png') }}" alt="" width="20" height="20">
            </button>
        @endunless
    </div>
</header>

<nav class="mgt-tabs" aria-label="بخش‌های مدیریت مسابقه">
    <div class="mgt-tabs__list" role="tablist">
        @foreach($mgtTabs as $key => $label)
            <button type="button" class="mgt-tabs__item{{ $key === 'manage' ? ' is-active' : '' }}" role="tab"
                    id="mgt-tab-{{ $key }}" aria-controls="mgt-pane-{{ $key }}" aria-selected="{{ $key === 'manage' ? 'true' : 'false' }}"
                    data-mgt-tab="{{ $key }}">{{ $label }}</button>
        @endforeach
    </div>
</nav>
