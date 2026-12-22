@props(['expiresAt'])
<p class="ui-muted" data-ui-countdown="{{ $expiresAt }}" aria-live="off">
    مهلت تأیید: <time dir="ltr" datetime="{{ $expiresAt }}">{{ $expiresAt }}</time>
</p>
