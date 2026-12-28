<x-modern.public.layout :realtime="true" :title="$team->name" :canonical="route('teams.public.show', $team->username)">
    <div class="ui-public-team-profile" x-data="teamProfile" data-profile-url="{{ route('teams.public.show', $team->username) }}" data-public-team-id="{{ $team->public_id }}" @auth data-user-id="{{ auth()->id() }}" @endauth>
        <div class="ui-public-profile-toolbar">
            <x-modern.navigation.breadcrumb :items="[['label'=>'تیم‌ها','href'=>route('teams.public.index')],['label'=>'پروفایل تیم']]" />
            <div class="ui-public-profile-refresh">
                <a href="{{ request()->fullUrl() }}" class="ui-button" data-variant="secondary" x-on:click.prevent="refreshLive()">به‌روزرسانی</a>
                <p x-cloak x-show="liveStatus" x-text="liveStatus" role="status" aria-live="polite" class="ui-muted"></p>
            </div>
        </div>
        <x-modern.feedback.form-notices :notice="session('team_notice')" :messages="$errors->all()" />
        <p x-show="notice" x-cloak role="status" aria-live="polite" class="ui-alert" data-tone="success" x-text="notice"></p>
        <div x-show="error" x-cloak role="alert" class="ui-alert" data-tone="error"><span x-text="error"></span></div>
        <div class="ui-public-profile-summary" x-ref="header">
            @include('modern.teams.public.partials.header')
        </div>
        <div class="ui-sporting-grid">
            <div data-team-panel="honors" x-ref="honors" x-on:click="paginate($event, 'honors')" x-bind:aria-busy="loading ? 'true' : 'false'" tabindex="-1">
                @include('modern.teams.public.partials.honors')
            </div>
            <div data-team-panel="history" x-ref="history" x-on:click="paginate($event, 'history')" x-bind:aria-busy="loading ? 'true' : 'false'" tabindex="-1">
                @include('modern.teams.public.partials.history')
            </div>
        </div>
        <div class="ui-public-profile-grid">
            <div data-team-panel="posts" x-ref="posts" x-on:click="paginate($event, 'posts')" x-bind:aria-busy="loading ? 'true' : 'false'" tabindex="-1">
                @include('modern.teams.public.partials.posts')
            </div>
            <div data-team-panel="members" x-ref="members" x-on:click="paginate($event, 'members')" x-bind:aria-busy="loading ? 'true' : 'false'" tabindex="-1">
                @include('modern.teams.public.partials.members')
            </div>
        </div>
    </div>
</x-modern.public.layout>
