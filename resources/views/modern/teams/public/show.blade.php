<x-modern.public.layout :realtime="true" :glass="true" width="hybrid" :title="$team->name" :canonical="route('teams.public.show', $team->username)">
    <div class="ui-public-team-profile ui-public-team-profile--immersive" x-data="teamProfile" x-bind:data-public-mutation="joining ? 'true' : 'false'" data-active-tab="{{ $activeTab }}" data-profile-url="{{ route('teams.public.show', $team->username) }}" data-public-team-id="{{ $team->public_id }}" @auth data-user-id="{{ auth()->id() }}" @endauth>
        <div class="ui-public-profile-toolbar ui-public-contained">
            <x-modern.navigation.breadcrumb :items="[['label'=>'تیم‌ها','href'=>route('teams.public.index')],['label'=>'پروفایل تیم']]" />
            <div class="ui-public-profile-refresh">
                <x-modern.ui.button :href="request()->fullUrl()" variant="quiet" size="sm" x-on:click.prevent="refreshLive()">به‌روزرسانی</x-modern.ui.button>
                <span x-cloak x-show="liveStatus" class="ui-profile-live-status" x-bind:data-state="liveState" x-bind:title="liveStatus" tabindex="0">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                        <path d="M5 17a4 4 0 0 1-.7-7.94A7 7 0 0 1 18 9a4 4 0 0 1 1 7.87"/>
                        <path x-show="liveState === 'connected'" d="m8 17 2.5 2.5L16 14"/>
                        <path x-show="liveState === 'connecting'" d="M8 18h.01M12 18h.01M16 18h.01"/>
                        <path x-show="liveState === 'disconnected'" d="M9 15l6 6m0-6-6 6"/>
                        <path x-show="liveState === 'error'" d="M12 14v4m0 3h.01"/>
                    </svg>
                    <span class="ui-sr-only" role="status" aria-live="polite" x-text="liveStatus"></span>
                    <span class="ui-profile-live-hint" aria-hidden="true" x-text="liveStatus"></span>
                </span>
            </div>
        </div>
        <div class="ui-public-contained">
        <x-modern.feedback.form-notices :notice="session('team_notice')" :messages="$errors->all()" />
        <p x-show="notice" x-cloak role="status" aria-live="polite" class="ui-alert" data-tone="success" x-text="notice"></p>
        <div x-show="error && !tabError && !tabLoading" x-cloak role="alert" class="ui-alert" data-tone="error"><span x-text="error"></span></div>
        <x-modern.ui.loading-indicator x-show="joining" x-cloak />
        </div>
        <div class="ui-public-profile-summary" x-ref="header">
            @include('modern.teams.public.partials.header')
        </div>
        <div class="ui-public-contained ui-team-tab-container">
            <x-modern.ui.dynamic-tabs id="team-profile" :url="route('teams.public.show', $team->username)" :active="$activeTab" :tabs="['overview'=>'معرفی','membership-terms'=>'عضویت','members'=>'اعضا','posts'=>'محتوا','honors'=>'افتخارات','competitions'=>'مسابقات','history'=>'نتایج']" label="بخش‌های پروفایل تیم">
                <div x-ref="tabPanel" data-team-tab-content="{{ $activeTab }}" x-bind:data-team-tab-content="displayedTab" x-on:click="paginateTab($event)" tabindex="-1">
                    @include('modern.teams.public.partials.'.$activeTab)
                </div>
            </x-modern.ui.dynamic-tabs>
        </div>
    </div>
</x-modern.public.layout>
