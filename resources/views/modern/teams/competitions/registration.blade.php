<x-modern.team-panel.layout :title="$title">
    <x-modern.layouts.page size="wide" data-team-enrollment>
        @php($theme = request()->query('theme') === 'dark' ? 'dark' : 'light')
        <x-modern.navigation.breadcrumb :items="[['label'=>'تیم‌های من','href'=>route('dashboard.teams.index',['theme'=>$theme])],['label'=>'مسابقات','href'=>route('competitions',['is_team'=>1])],['label'=>'ثبت‌نام تیمی']]" />
        <x-modern.layouts.page-header title="ثبت‌نام تیمی" description="مسابقه را بررسی کنید و تیم مجاز خود را انتخاب کنید.">
            <x-modern.ui.button variant="secondary" data-async-native :href="$competition->url()">جزئیات مسابقه</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <x-modern.ui.profile-hero :title="$competition->title" :image="$competition->thumbnail('sm-thumb')" :subtitle="$competition->game()->name()" :heading-level="2">
            <x-modern.ui.badge>مسابقه تیمی</x-modern.ui.badge>
            <x-slot:summary>
                <x-modern.ui.stat-grid :items="[
                    ['label'=>'ظرفیت تیم‌ها','value'=>$competition->filledCapacity().' / '.$competition->capacity],
                    ['label'=>'هزینه هر تیم','value'=>(int) $competition->entry_price === 0 ? 'رایگان' : number_format((int) $competition->entry_price).' تومان'],
                    ['label'=>'بازیکنان اصلی','value'=>$competition->team_starter_count ?? '—'],
                    ['label'=>'حداکثر ذخیره','value'=>$competition->team_reserve_count ?? '—'],
                    ['label'=>'مهلت ثبت‌نام','value'=>$competition->registration_deadline ? verta($competition->registration_deadline)->format('Y/n/j H:i') : '—'],
                ]" />
            </x-slot:summary>
        </x-modern.ui.profile-hero>
        @if ($reason)
            <x-modern.feedback.notice tone="warning">{{ $reason }}</x-modern.feedback.notice>
        @endif
        <x-modern.ui.section-heading title="انتخاب تیم" />
        @if ($teams->isEmpty())
            <x-modern.ui.card>
                <x-modern.feedback.empty-state title="تیم مجاز برای این مسابقه ندارید" description="مالک یا کاپیتان دارای مجوز ثبت‌نام یک تیم فعال در همین بازی باشید.">
                    <x-modern.ui.button :href="route('dashboard.teams.index',['theme'=>$theme])">تیم‌های من</x-modern.ui.button>
                </x-modern.feedback.empty-state>
            </x-modern.ui.card>
        @else
            <div class="ui-followed-team-grid">
                @foreach ($teams as $candidate)
                    @php($registered = $registrations->get($candidate->id))
                    <x-modern.ui.entity-card :title="$candidate->name" :image="$candidate->coverUrl()" cover-ratio="profile" :data-enrollment-team="$candidate->public_id">
                        <p class="ui-muted">{{ $candidate->members_count }} عضو · {{ (int) $candidate->owner_id === (int) auth()->id() ? 'مالک' : 'کاپیتان' }}</p>
                        @if ($registered)
                            <x-modern.ui.badge tone="neutral">دارای سابقه ثبت‌نام</x-modern.ui.badge>
                        @endif
                        <x-slot:actions>
                            <x-modern.ui.button :variant="$team && $team->is($candidate) ? 'primary' : 'secondary'" :href="route('dashboard.teams.competitions.registration',['competitionId'=>$competition->id,'team'=>$candidate->public_id,'theme'=>$theme])" :aria-current="$team && $team->is($candidate) ? 'true' : null">{{ $team && $team->is($candidate) ? 'تیم انتخاب‌شده' : 'انتخاب تیم' }}</x-modern.ui.button>
                        </x-slot:actions>
                    </x-modern.ui.entity-card>
                @endforeach
            </div>
        @endif
        @if ($team)
            <x-modern.ui.card data-selected-enrollment-team="{{ $team->public_id }}">
                <x-modern.ui.section-heading :title="$team->name" />
                @if ($registrations->has($team->id))
                    <x-modern.feedback.notice>برای این تیم سابقه ثبت‌نام وجود دارد. ثبت‌نام مجدد مجاز نیست.</x-modern.feedback.notice>
                @elseif (!$reason)
                    <x-modern.feedback.notice>تیم انتخاب شده است. انتخاب ترکیب و تأیید هزینه در مرحله بعد انجام می‌شود. هنوز ثبت‌نام یا پرداختی انجام نشده است.</x-modern.feedback.notice>
                @endif
            </x-modern.ui.card>
        @endif
    </x-modern.layouts.page>
</x-modern.team-panel.layout>
