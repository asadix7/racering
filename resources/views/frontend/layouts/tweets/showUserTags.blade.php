
<style>
    .tweet-tagged-users { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin: 10px 0 14px; direction: rtl; }
    .tweet-tagged-users__label { color: var(--text-muted, #98a2ac); font-size: 12px; }
    .tweet-tagged-users__item { color: var(--accent-pink, #f10039); background: rgba(241,0,57,.1); border-radius: 6px; padding: 3px 8px; font-size: 12px; text-decoration: none; }
    .tweet-tagged-users__item small { color: var(--text-muted, #98a2ac); font-size: 10px; margin-right: 4px; direction: ltr; }
    .tweet-tagged-users__item:hover { color: var(--accent-pink, #f10039); background: rgba(241,0,57,.18); }
</style>
@php
    $userTagNames = collect($tweet->content['userTags'] ?? [])->filter()->values();
    $taggedUsers = \App\Models\User::whereIn('username', $userTagNames)->get()->keyBy('username');
@endphp
@if($userTagNames->isNotEmpty())
    <div class="tweet-tagged-users" aria-label="کاربران تگ شده">
        @foreach($userTagNames as $userNameTaged)
            @php $taggedUser = $taggedUsers->get($userNameTaged); @endphp
            <a href="{{ route('dashboard.user.profile', $userNameTaged) }}" class="tweet-tagged-users__item">
                {{ $taggedUser ? $taggedUser->displayName(false) : $userNameTaged }}
            </a>
        @endforeach
    </div>
@endif

