<x-modern.public.layout :realtime="true" :glass="true" :title="$team->name" :canonical="route('teams.public.show', $team->username)">
    <div class="ui-public-team-profile" x-data="teamProfile" x-bind:data-public-mutation="joining ? 'true' : 'false'" data-profile-url="{{ route('teams.public.show', $team->username) }}" data-public-team-id="{{ $team->public_id }}" @auth data-user-id="{{ auth()->id() }}" @endauth>
        <div class="ui-public-profile-toolbar">
            <x-modern.navigation.breadcrumb :items="[['label'=>'تیم‌ها','href'=>route('teams.public.index')],['label'=>'پروفایل تیم']]" />
            <div class="ui-public-profile-refresh">
                <x-modern.ui.button :href="request()->fullUrl()" variant="quiet" size="sm" x-on:click.prevent="refreshLive()">به‌روزرسانی</x-modern.ui.button>
                <p x-cloak x-show="liveStatus" x-text="liveStatus" role="status" aria-live="polite" class="ui-muted"></p>
            </div>
        </div>
        <x-modern.feedback.form-notices :notice="session('team_notice')" :messages="$errors->all()" />
        <p x-show="notice" x-cloak role="status" aria-live="polite" class="ui-alert" data-tone="success" x-text="notice"></p>
        <div x-show="error" x-cloak role="alert" class="ui-alert" data-tone="error"><span x-text="error"></span></div>
        <nav class="ui-profile-section-nav" aria-label="بخش‌های پروفایل تیم">
            @foreach (['overview'=>'معرفی','membership-terms'=>'عضویت','posts'=>'محتوا','members'=>'اعضا','honors'=>'افتخارات','history'=>'نتایج'] as $section=>$label)
                <x-modern.ui.button variant="quiet" size="sm" :href="'#'.$section">{{ $label }}</x-modern.ui.button>
            @endforeach
        </nav>
        <x-modern.ui.loading-indicator x-show="loading" x-cloak />
        <div class="ui-public-profile-summary" x-ref="header">
            @include('modern.teams.public.partials.header')
        </div>
        <div class="ui-public-profile-grid">
            <div data-public-async-region data-team-panel="posts" x-ref="posts" x-on:click="paginate($event, 'posts')" x-bind:aria-busy="loading ? 'true' : 'false'" tabindex="-1">
                @include('modern.teams.public.partials.posts')
            </div>
            <div data-public-async-region data-team-panel="members" x-ref="members" x-on:click="paginate($event, 'members')" x-bind:aria-busy="loading ? 'true' : 'false'" tabindex="-1">
                @include('modern.teams.public.partials.members')
            </div>
        </div>
        <div class="ui-sporting-grid">
            <div id="honors" data-public-async-region data-team-panel="honors" x-ref="honors" x-on:click="paginate($event, 'honors')" x-bind:aria-busy="loading ? 'true' : 'false'" tabindex="-1">
                @include('modern.teams.public.partials.honors')
            </div>
            <div id="history" data-public-async-region data-team-panel="history" x-ref="history" x-on:click="paginate($event, 'history')" x-bind:aria-busy="loading ? 'true' : 'false'" tabindex="-1">
                @include('modern.teams.public.partials.history')
            </div>
        </div>
    </div>
</x-modern.public.layout>
