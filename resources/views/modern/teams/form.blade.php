@php
    $title = $team ? 'ویرایش تیم' : 'ایجاد تیم';
    $back = route('dashboard.teams.index', array_merge($team ? ['team'=>$team->public_id] : [], ['theme'=>request()->query('theme') === 'dark' ? 'dark' : 'light']));
@endphp
<x-modern.team-panel.layout :title="$title">
    <x-modern.layouts.page size="wide" class="ui-team-editor-page">
        <x-modern.navigation.breadcrumb :items="[['label'=>'تیم‌های من','href'=>$back],['label'=>$title]]" />
        <x-modern.layouts.page-header :title="$title" :description="$team ? 'هویت و اطلاعات عمومی تیم را مدیریت کنید.' : 'هویت تیم و بازی مورد نظر را مشخص کنید.'" />
        <form data-async-form data-clear-field-errors data-team-identity-form method="POST" action="{{ $team ? route('dashboard.teams.update', $team->public_id) : route('dashboard.teams.store', [], false) }}" class="ui-profile-editor ui-team-editor" @unless($team) data-team-create-wizard @endunless x-data="teamEditor" data-public-base="{{ url('/teams') }}" data-preflight-url="{{ route('dashboard.teams.preflight', [], false) }}" data-editor-team="{{ $team?->public_id }}" enctype="multipart/form-data">
            @csrf
            @if ($errors->any())
                <x-modern.feedback.alert tone="error" class="tw:mb-4" data-team-server-summary>
                    @foreach ($errors->getMessages() as $field => $messages)
                        @foreach ($messages as $error)<p data-team-server-error="{{ $field }}">{{ $error }}</p>@endforeach
                    @endforeach
                </x-modern.feedback.alert>
            @endif
            @if ($team) @method('PATCH') @endif
            @if ($team)
                @include('modern.teams.editor.identity')
                @include('modern.teams.editor.media')
                @include('modern.teams.editor.about')
                @include('modern.teams.editor.actions')
            @else
                <x-modern.forms.wizard id="team-create-wizard" :items="['هویت تیم','شخصی‌سازی','بازبینی']" :optional-steps="[1]" :polished="true">
                    <x-slot:leading><x-modern.ui.button variant="quiet" :href="$back">انصراف</x-modern.ui.button></x-slot:leading>
                    <x-slot:panel0>@include('modern.teams.editor.identity')</x-slot:panel0>
                    <x-slot:panel1>
                        @include('modern.teams.editor.media')
                        @include('modern.teams.editor.about')
                    </x-slot:panel1>
                    <x-slot:panel2>@include('modern.teams.editor.review')</x-slot:panel2>
                    <x-slot:actions>@include('modern.teams.editor.actions')</x-slot:actions>
                </x-modern.forms.wizard>
                <p class="ui-muted">شما مالک و نخستین عضو تیم خواهید بود. پس از ایجاد، می‌توانید سایر اعضا را دعوت کنید.</p>
            @endif
        </form>
    </x-modern.layouts.page>
</x-modern.team-panel.layout>
