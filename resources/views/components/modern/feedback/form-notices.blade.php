@props(['notice' => null, 'messages' => []])
@if ($notice)
    <x-modern.feedback.alert tone="success" class="tw:mb-4">{{ $notice }}</x-modern.feedback.alert>
@endif
@if (count($messages))
    <x-modern.feedback.alert tone="error" class="tw:mb-4">
        <ul class="tw:m-0 tw:ps-5">
            @foreach ($messages as $message)<li>{{ $message }}</li>@endforeach
        </ul>
    </x-modern.feedback.alert>
@endif
