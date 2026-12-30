<x-modern.team-panel.layout :title="$title">
    <x-modern.layouts.page size="wide" class="ui-team-polish-page ui-team-operations" data-team-enrollment>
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
        <x-modern.feedback.form-notices :notice="session('team_notice')" :messages="$errors->all()" />
        @if ($reason)
            <x-modern.feedback.notice tone="warning">{{ $reason }}</x-modern.feedback.notice>
        @endif
        <x-modern.ui.section-heading title="انتخاب تیم" />
        @if ($teams->isEmpty())
            <x-modern.ui.card>
                <x-modern.feedback.empty-state :title="$availability['hasTeam'] ? 'تیم مجاز برای این مسابقه ندارید' : 'در این بازی تیم ندارید'" :description="$availability['reason']">
                    @if (!$reason && $availability['canCreate'])
                        <x-modern.ui.button :href="route('dashboard.teams.create',['theme'=>$theme])">ایجاد تیم</x-modern.ui.button>
                    @endif
                    @if ($availability['hasTeam'])
                        <x-modern.ui.button :href="route('dashboard.teams.index',['theme'=>$theme])">تیم‌های من</x-modern.ui.button>
                    @endif
                    @if (config('teams.public_enabled'))
                        <x-modern.ui.button variant="secondary" :href="route('teams.public.index',['game'=>$competition->game_id,'theme'=>$theme])">مشاهده تیم‌ها</x-modern.ui.button>
                    @endif
                </x-modern.feedback.empty-state>
            </x-modern.ui.card>
        @else
            <div class="ui-team-operational-grid">
                @foreach ($teams as $candidate)
                    @php($registered = $registrations->get($candidate->id))
                    <x-modern.ui.entity-card class="ui-team-operation-card" :title="$candidate->name" :image="$candidate->coverUrl()" cover-ratio="profile" :data-enrollment-team="$candidate->public_id">
                        <p class="ui-muted">{{ $candidate->members_count }} عضو · {{ (int) $candidate->owner_id === (int) auth()->id() ? 'مالک' : 'کاپیتان' }}</p>
                        @if ($registered)
                            <x-modern.ui.badge tone="neutral">دارای سابقه ثبت‌نام</x-modern.ui.badge>
                        @elseif (!$reason && $candidate->members_count < (int) $competition->team_starter_count)
                            <x-modern.feedback.notice tone="warning">تعداد اعضای تیم برای ترکیب اصلی کافی نیست.</x-modern.feedback.notice>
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
                @include('modern.teams.competitions.partials.enrollment-form')
            </x-modern.ui.card>
        @endif
    </x-modern.layouts.page>
</x-modern.team-panel.layout>
