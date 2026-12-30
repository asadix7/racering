<x-modern.public.card id="members">
    <x-modern.ui.section-heading title="اعضای فعلی" />
    @if ($members->isEmpty())
        <x-modern.feedback.empty-state title="عضوی برای نمایش وجود ندارد." />
    @else
        <ul class="ui-list ui-profile-member-list">
            @foreach ($members as $member)
                <x-modern.ui.player-row class="ui-profile-member-row"
                    :name="$member->name" :username="$member->username" :avatar="$member->avatar"
                    :role="(int) $member->user_id === (int) $team->owner_id ? 'مالک' : ($member->captain_priority ? 'کاپیتان '.$member->captain_priority : 'عضو')"
                    :score="$member->score" :profile-url="$member->profile_url" />
            @endforeach
        </ul>
    @endif
    <x-modern.navigation.pagination :paginator="$members" label="صفحه‌بندی اعضا" />
</x-modern.public.card>
