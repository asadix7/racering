<x-modern.public.layout :realtime="true" :glass="true" width="hybrid" :title="$team->name" :canonical="route('teams.public.show', $team->username)">
    <div class="ui-public-team-profile ui-public-team-profile--immersive" x-data="teamProfile" x-bind:data-public-mutation="joining ? 'true' : 'false'" data-active-tab="{{ $activeTab }}" data-profile-url="{{ route('teams.public.show', $team->username) }}" data-public-team-id="{{ $team->public_id }}" @auth data-user-id="{{ auth()->id() }}" @endauth>
        <div class="ui-public-profile-toolbar ui-public-contained">
            <x-modern.navigation.breadcrumb :items="[['label'=>'تیم‌ها','href'=>route('teams.public.index')],['label'=>'پروفایل تیم']]" />
            <div class="ui-public-profile-refresh">
                <x-modern.ui.button :href="request()->fullUrl()" variant="quiet" size="sm" x-on:click.prevent="refreshLive()">به‌روزرسانی</x-modern.ui.button>
                <p x-cloak x-show="liveStatus" x-text="liveStatus" role="status" aria-live="polite" class="ui-muted"></p>
            </div>
        </div>
        <div class="ui-public-contained">
        <x-modern.feedback.form-notices :notice="session('team_notice')" :messages="$errors->all()" />
        <p x-show="notice" x-cloak role="status" aria-live="polite" class="ui-alert" data-tone="success" x-text="notice"></p>
        <div x-show="error" x-cloak role="alert" class="ui-alert" data-tone="error"><span x-text="error"></span></div>
        <x-modern.ui.loading-indicator x-show="loading" x-cloak />
        </div>
        <div class="ui-public-profile-summary" x-ref="header">
            @include('modern.teams.public.partials.header')
        </div>
        <div class="ui-public-contained ui-team-tab-container">
            <x-modern.ui.dynamic-tabs id="team-profile" :url="route('teams.public.show', $team->username)" :active="$activeTab" :tabs="['overview'=>'معرفی','membership-terms'=>'عضویت','members'=>'اعضا','posts'=>'محتوا','honors'=>'افتخارات','history'=>'نتایج']" label="بخش‌های پروفایل تیم">
                <div x-ref="tabPanel" data-team-tab-content="{{ $activeTab }}" x-bind:data-team-tab-content="displayedTab" x-show="!tabLoading && !tabError" x-on:click="paginateTab($event)" tabindex="-1">
                    @include('modern.teams.public.partials.'.$activeTab)
                </div>
            </x-modern.ui.dynamic-tabs>
        </div>
    </div>
</x-modern.public.layout>
