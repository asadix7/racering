@once
<style>
    .tweet-hashtags { display: flex; flex-wrap: wrap; gap: 6px; margin: 6px 0 12px; }
    .tweet-hashtag-item { color: var(--accent-blue, #1e78ff); background: rgba(30,120,255,.1); border-radius: 6px; padding: 3px 8px; font-size: 12px; text-decoration: none; direction: ltr; }
    .tweet-hashtag-item:hover { background: rgba(30,120,255,.2); color: var(--accent-blue, #1e78ff); }
</style>
@endonce
@php
    $tweetHashtags = collect($tweet->content['hashtags'] ?? [])->filter()->values();
@endphp
@if($tweetHashtags->isNotEmpty())
    <div class="tweet-hashtags" aria-label="هشتگ‌ها">
        @foreach($tweetHashtags as $ht)
            <a href="{{ route('search', ['slug' => $ht]) }}" class="tweet-hashtag-item">#{{ $ht }}</a>
        @endforeach
    </div>
@endif
