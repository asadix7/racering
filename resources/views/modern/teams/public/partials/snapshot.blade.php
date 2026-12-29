<div data-profile-fragment="header">
    @include('modern.teams.public.partials.header')
</div>
@foreach ($legacySnapshot ? ['overview', 'membership-terms', 'posts', 'members', 'honors', 'history'] : [$activeTab] as $panel)
    <div data-profile-fragment="{{ $panel }}">
        @include('modern.teams.public.partials.'.$panel)
    </div>
@endforeach
