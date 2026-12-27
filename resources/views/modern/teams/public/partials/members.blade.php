<x-modern.public.card id="members">
    <x-modern.ui.section-heading title="اعضای فعلی" />
    @if ($members->isEmpty())
        <x-modern.feedback.empty-state title="عضوی برای نمایش وجود ندارد." />
    @else
        <ul class="ui-list ui-profile-member-list">
            @foreach ($members as $member)
                <li class="ui-profile-member-row">
                    <x-modern.ui.identity :name="$member->username" size="sm" />
                    <x-modern.ui.badge>{{ (int) $member->user_id === (int) $team->owner_id ? 'مالک' : ($member->captain_priority ? 'کاپیتان '.$member->captain_priority : 'عضو') }}</x-modern.ui.badge>
                </li>
            @endforeach
        </ul>
    @endif
    <x-modern.navigation.pagination :paginator="$members" label="صفحه‌بندی اعضا" />
</x-modern.public.card>
