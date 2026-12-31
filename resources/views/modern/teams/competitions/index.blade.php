<x-modern.team-panel.layout title="مسابقات تیمی">
    <x-modern.layouts.page size="wide" class="ui-team-polish-page ui-team-operations" data-team-competition-list data-async-live-page>
        @php
            $theme = request()->query('theme') === 'dark' ? 'dark' : 'light';
            $context = array_filter(['team'=>$selectedTeam?->public_id,'theme'=>$theme]);
            $tabs = [];
            foreach ($filters as $key=>$label) {
                $tabs[] = ['label'=>$label,'count'=>$counts[$key],'href'=>route('dashboard.teams.competitions.index',$context+['status'=>$key,'calendar'=>$calendar['mode'],'date'=>$calendar['date']]),'active'=>$filter===$key];
            }
            $competitionLabels = [1=>'عضوگیری',2=>'وقفه مسابقه',3=>'در حال برگزاری',4=>'پایان‌یافته',5=>'لغوشده',6=>'پیش‌نویس'];
            $competitionTones = [1=>'info',2=>'warning',3=>'success',4=>'neutral',5=>'error',6=>'neutral'];
            $participantLabels = [0=>'محروم',1=>'ثبت‌نام‌شده؛ در انتظار',2=>'در حال رقابت',3=>'پایان حضور',4=>'انصراف یا لغو حضور'];
        @endphp
        <x-modern.layouts.page-header title="مسابقات تیمی" :description="$selectedTeam ? 'مسابقات ثبت‌شده تیم '.$selectedTeam->name : 'مسابقات تیم‌های شما و مسابقاتی که مدیریت می‌کنید.'">
            @if ($selectedTeam)
                <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.index',$context)">بازگشت به تیم</x-modern.ui.button>
                <x-modern.ui.button variant="quiet" :href="route('dashboard.teams.competitions.index',['theme'=>$theme])">همه مسابقات تیمی</x-modern.ui.button>
            @endif
            <x-modern.ui.button data-async-native :href="route('competitions',['is_team'=>1])">یافتن مسابقه</x-modern.ui.button>
        </x-modern.layouts.page-header>
        <div class="ui-team-summary-grid tw:mb-4">
            <x-modern.ui.stat-card label="مسابقات ثبت‌نام‌شده" :value="$counts['registered']" icon="check" />
            <x-modern.ui.stat-card label="مسابقات در حال برگزاری" :value="$counts['running']" icon="gamepad-2" />
            <x-modern.ui.stat-card label="مسابقات پایان‌یافته" :value="$counts['finished']" icon="trophy" />
        </div>
        <div class="ui-team-operational-grid">
            <x-modern.ui.card data-glass="dense">
                <x-modern.ui.section-heading title="مسابقات پیش رو" description="نزدیک‌ترین مسابقات ثبت‌نام‌شده تیم‌های شما" />
                @forelse ($upcoming as $item)
                    <div class="ui-team-result-row">
                        <strong dir="auto">{{ $item->title }}</strong>
                        <x-modern.ui.date-time :value="$item->start_at" />
                        <x-modern.ui.button size="sm" variant="secondary" :href="route('dashboard.teams.competitions.operations',['competitionId'=>$item->id]+$context)">جزئیات</x-modern.ui.button>
                    </div>
                @empty
                    <x-modern.feedback.empty-state title="مسابقه پیش روی ثبت‌شده‌ای وجود ندارد." />
                @endforelse
            </x-modern.ui.card>
            <x-modern.ui.card data-glass="dense">
                <x-modern.ui.section-heading title="برنامه بازی‌های پیش رو" description="پنج بازی نزدیک با زمان تعیین‌شده" />
                @forelse ($schedule as $row)
                    <div class="ui-team-result-row">
                        <strong dir="auto">{{ $row['title'] }}</strong>
                        <x-modern.ui.date-time :value="$row['start_at']" />
                        <x-modern.ui.button size="sm" variant="secondary" :href="route('dashboard.teams.competitions.operations',['competitionId'=>$row['competition_id']]+$context)">برنامه بازی‌ها</x-modern.ui.button>
                    </div>
                @empty
                    <x-modern.feedback.empty-state title="بازی زمان‌بندی‌شده‌ای در پیش ندارید." />
                @endforelse
            </x-modern.ui.card>
        </div>
        <x-modern.ui.competition-calendar :calendar="$calendar" :context="$context" :status="$filter" />
        <x-modern.ui.section-heading title="فهرست مسابقات" description="وضعیت مسابقه و ثبت‌نام تیم مستقل‌اند؛ یک مسابقه می‌تواند در چند دسته قرار بگیرد." />
        <x-modern.navigation.tabs :items="$tabs" variant="segmented" label="فیلتر مسابقات تیمی" class="tw:mb-4" />
        <div class="ui-team-operational-grid" data-team-competition-cards>
        @forelse ($competitions as $competition)
            @php
                $rows = $participants->get($competition->id, collect());
                $state = (int) $competition->getRawOriginal('status');
            @endphp
            <x-modern.ui.card class="ui-team-operation-card" data-glass="dense" :data-competition-id="$competition->id">
                <x-modern.ui.section-heading :title="$competition->title">
                    <x-modern.ui.status :value="$state" :labels="$competitionLabels" :tones="$competitionTones" />
                </x-modern.ui.section-heading>
                <p class="ui-muted">{{ $competition->gameRelation?->faName ?: $competition->gameRelation?->name }} · {{ (int)$competition->entry_price === 0 ? 'رایگان' : 'ورودی '.number_format((int)$competition->entry_price).' تومان' }}</p>
                @if ($competition->start_at)<p>شروع: <x-modern.ui.date-time :value="$competition->start_at" /></p>@endif
                @if ($competition->registration_deadline && $state === 1)<p>مهلت ثبت‌نام: <x-modern.ui.date-time :value="$competition->registration_deadline" /></p>@endif
                @if (!$competition->isVisible())
                    <p class="ui-muted">وضعیت انتشار: {{ !$competition->publish ? 'منتشر نشده' : \App\Models\Enums\CompetitionApprovalStatus::label((int)$competition->approval_status) }}</p>
                @endif
                @forelse ($rows as $participant)
                    @php
                        $related = $myTeams->get($participant->participant_id);
                    @endphp
                    @if ($related)
                        <div class="ui-team-participation-row">
                            <x-modern.ui.member-card :name="$related->name">
                                <x-modern.ui.status :value="(int)$participant->status" :labels="$participantLabels" :tones="[0=>'error',1=>'info',2=>'success',3=>'neutral',4=>'warning']" />
                            </x-modern.ui.member-card>
                            @if ((int)$participant->placement > 0 && (int)$participant->status === 3)
                                <p>رتبه ثبت‌شده: <bdi>{{ $participant->placement }}</bdi></p>
                            @endif
                            @if (($canRegister[$related->id] ?? false) && $competition->isVisible() && in_array((int)$participant->status,[1,2,3],true))
                                <x-modern.ui.button variant="quiet" size="sm" :href="route('dashboard.teams.competitions.registration',['competitionId'=>$competition->id,'team'=>$related->public_id,'theme'=>$theme])">ترکیب و ثبت‌نام</x-modern.ui.button>
                            @endif
                        </div>
                    @endif
                @empty
                    <p class="ui-muted">برای تیم‌های شما ثبت‌نامی در این مسابقه وجود ندارد.</p>
                @endforelse
                <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.competitions.operations',['competitionId'=>$competition->id]+$context)">مشاهده بازی‌ها و وضعیت</x-modern.ui.button>
            </x-modern.ui.card>
        @empty
            <x-modern.feedback.empty-state title="در این دسته مسابقه‌ای برای نمایش وجود ندارد." description="فیلتر دیگری انتخاب کنید یا مسابقات تیمی را جستجو کنید." />
        @endforelse
        </div>
        <x-modern.navigation.pagination :paginator="$competitions" />
    </x-modern.layouts.page>
</x-modern.team-panel.layout>
