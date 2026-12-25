<x-modern.public.card id="members">
                <x-modern.ui.section-heading title="اعضای فعلی" />
                <ul class="ui-list">
                    @forelse ($members as $member)
                        <li class="tw:flex-wrap">
                            <x-modern.ui.identity :name="$member->username" size="sm" />
                            <x-modern.ui.badge>{{ (int) $member->user_id === (int) $team->owner_id ? 'مالک' : ($member->captain_priority ? 'کاپیتان '.$member->captain_priority : 'عضو') }}</x-modern.ui.badge>
                        </li>
                    @empty
                        <li>عضوی برای نمایش وجود ندارد.</li>
                    @endforelse
                </ul>
                <x-modern.navigation.pagination :paginator="$members" label="صفحه‌بندی اعضا" />
            </x-modern.public.card>
