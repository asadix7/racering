@php($theme = request()->query('theme') === 'dark' ? 'dark' : 'light')
<div class="ui-team-overview">
<div class="ui-team-summary-grid" aria-label="خلاصه تیم‌های من">
    <x-modern.ui.stat-card data-async-key="owned-count" label="تیم‌های تحت مالکیت" :value="$ownedTotal" icon="crown" data-glass="medium" />
    <x-modern.ui.stat-card data-async-key="joined-count" label="عضویت‌های من" :value="$overview['stats']['memberships']" hint="شامل عضویت در تیم‌های تحت مالکیت" icon="users" data-glass="medium" />
    <x-modern.ui.stat-card label="اعضای یکتای تیم‌های تحت مالکیت" :value="$overview['stats']['owned_members']" />
    <x-modern.ui.stat-card label="مسابقات در حال برگزاری" :value="$overview['stats']['active']" />
    <x-modern.ui.stat-card label="مسابقات پیش رو" :value="$overview['stats']['upcoming']" />
    <x-modern.ui.stat-card label="افتخارات تیم‌ها" :value="$overview['stats']['honors']" :hint="'قهرمانی: '.$overview['stats']['championships']" />
    <x-modern.ui.stat-card label="درخواست‌های در انتظار بررسی" :value="$overview['stats']['incoming']" />
    <x-modern.ui.stat-card label="دعوت‌های دریافتی" :value="$overview['stats']['invites']" />
</div>
<x-modern.ui.card class="ui-team-action-panel" data-glass="dense">
    <x-modern.ui.section-heading title="دسترسی سریع" />
    <nav aria-label="عملیات تیم‌ها" class="ui-team-action-grid">
    @can('create', \App\Models\Team::class)
        <x-modern.ui.button :href="route('dashboard.teams.create',['theme'=>$theme])"><x-modern.ui.icon name="users" />ایجاد تیم</x-modern.ui.button>
    @endcan

    @if (config('teams.public_enabled'))
        <x-modern.ui.button variant="ghost" :href="route('teams.public.index')">جستجوی تیم‌ها</x-modern.ui.button>
    @endif
    <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.competitions.index',['theme'=>$theme])">مسابقات تیم‌های من</x-modern.ui.button>
    <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.membership.index',['theme'=>$theme])">دعوت‌ها و عضویت‌های من</x-modern.ui.button>
    @if ($overview['can_manage'])
        <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.membership.index',['section'=>'management','theme'=>$theme])">بررسی درخواست‌های عضویت</x-modern.ui.button>
    @endif
    </nav>
</x-modern.ui.card>
<form method="GET" action="{{ route('dashboard.teams.index') }}" class="ui-team-filter" data-async-native>
    <input type="hidden" name="theme" value="{{ $theme }}">
    @if($team)<input type="hidden" name="team" value="{{ $team->public_id }}">@endif
    <x-modern.forms.input name="q" label="جستجوی تیم‌های من" :value="$search" maxlength="100" />
    <x-modern.forms.select name="sort" label="مرتب‌سازی">
        <option value="oldest" @selected($sort==='oldest')>قدیمی‌ترین</option>
        <option value="newest" @selected($sort==='newest')>جدیدترین</option>
        <option value="name" @selected($sort==='name')>نام تیم</option>
    </x-modern.forms.select>
    <div class="ui-kit-actions"><x-modern.ui.button type="submit">جستجو</x-modern.ui.button><x-modern.ui.button variant="quiet" :href="route('dashboard.teams.index',array_filter(['theme'=>$theme,'team'=>$team?->public_id]))">پاک‌کردن</x-modern.ui.button></div>
</form>
<div class="ui-team-list-grid">
    @foreach ([['تیم‌های تحت مالکیت', $owned], ['عضویت در سایر تیم‌ها', $joined]] as [$heading, $items])
        <x-modern.ui.card data-glass="dense" class="ui-team-list-panel">
            <x-modern.ui.section-heading :title="$heading">
                <x-modern.ui.badge>{{ $items->total() }}</x-modern.ui.badge>
            </x-modern.ui.section-heading>
            @forelse ($items as $item)
                @php($facts = $overview['cards'][$item->id])
                <a data-async-key="team-{{ $item->public_id }}" class="ui-choice-card ui-team-choice" @if ($team?->id === $item->id) aria-current="true" @endif
                   href="{{ route('dashboard.teams.index', ['team' => $item->public_id, 'theme'=>$theme,'q'=>$search,'sort'=>$sort]) }}">
                    <div class="ui-team-choice-identity">
                        @if ($item->avatar_path)
                            <img class="ui-team-choice-avatar" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->avatar_path) }}" alt="" loading="lazy">
                        @else
                            <x-modern.ui.avatar :name="$item->name" />
                        @endif
                        <div class="tw:min-w-0"><strong><bdi>{{ $item->name }}</bdi></strong><p class="ui-muted"><bdi>{{ $item->game?->faName ?: $item->game?->name }}</bdi> · {{ $item->members_count }} عضو</p>
                        <p class="ui-muted">{{ $facts['role'] }} · {{ $facts['fee'] > 0 ? 'عضویت پولی' : 'عضویت رایگان' }} · {{ $facts['active'] }} مسابقه در حال برگزاری</p>
                        @if ($facts['state'])
                            <p class="ui-muted">{{ ['free'=>'بدون دوره پولی فعال','active'=>'دارای اعتبار','scheduled'=>'دوره آتی','grace'=>'مهلت تمدید','expired'=>'منقضی'][$facts['state']] }}
                            @if($facts['ends_at'] && $facts['state'] !== 'free') · <x-modern.ui.date-time :value="$facts['ends_at']" />@endif</p>
                        @endif
                        <span class="ui-muted">{{ (int)$item->owner_id === (int)$user->id ? 'مدیریت تیم' : 'مشاهده تیم و عضویت' }}</span></div>
                    </div>
                    <x-modern.ui.status :value="$item->lifecycle_status" :labels="['active' => 'فعال', 'suspended' => 'معلق', 'dissolved' => 'منحل‌شده']" :tones="['active' => 'success', 'suspended' => 'warning', 'dissolved' => 'error']" />
                </a>
            @empty
                <x-modern.feedback.empty-state title="تیمی در این بخش وجود ندارد." description="از ایجاد تیم یا دعوت‌های عضویت برای شروع استفاده کنید." />
            @endforelse
            <x-modern.navigation.pagination :paginator="$items" :label="$heading" />
        </x-modern.ui.card>
    @endforeach
</div>
@if ($team)
    <x-modern.ui.profile-hero :variant="$team->displayCoverUrl() ? 'cover' : 'compact'" cover-ratio="profile" :image="$team->displayCoverUrl()" class="ui-team-selected-hero" :title="$team->name" :subtitle="$team->game?->faName ?: $team->game?->name" :avatar="$team->avatar_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($team->avatar_path) : null">
        <x-modern.ui.status :value="$team->lifecycle_status" :labels="['active'=>'فعال','suspended'=>'معلق','dissolved'=>'منحل‌شده']" :tones="['active'=>'success','suspended'=>'warning','dissolved'=>'error']" />
    </x-modern.ui.profile-hero>
    @if ($renewal !== null)
        <x-modern.team-panel.membership-validity :team="$team" :renewal="$renewal" />
    @endif
    <x-modern.ui.card class="ui-team-action-panel" data-glass="dense">
        <x-modern.ui.section-heading title="مدیریت تیم انتخاب‌شده" />
        <p class="ui-muted">{{ (int) $team->owner_id === (int) $user->id ? 'نقش شما: مالک' : 'نقش شما: عضو' }}</p>
        @if ($team->tagline)<p dir="auto" class="tw:font-semibold">{{ $team->tagline }}</p>@endif
        @if ($team->region)<p dir="auto" class="ui-muted">منطقه: {{ $team->region }}</p>@endif
        @if ($team->description)<p dir="auto" class="tw:whitespace-pre-wrap tw:break-words">{{ $team->description }}</p>@endif
        @php($publicTeamAvailable = config('teams.public_enabled') && $team->isActive() && $team->game?->teams_enabled && $team->game?->publish)
        <nav aria-label="عملیات تیم انتخاب‌شده" class="ui-team-action-grid">
            @if ($publicTeamAvailable)
                <x-modern.ui.button variant="secondary" :href="route('teams.public.show', $team->username)">صفحه عمومی تیم</x-modern.ui.button>
            @endif
            @can('view', $team)
                <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.finance.wallet.dashboard', ['publicId'=>$team->public_id,'theme'=>$theme])"><x-modern.ui.icon name="wallet" />کیف پول تیم</x-modern.ui.button>
            @endcan
            @can('update', $team)
                <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.edit', ['publicId'=>$team->public_id,'theme'=>$theme])">ویرایش تیم</x-modern.ui.button>
            @endcan
            <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.membership.index', ['team' => $team->public_id,'theme'=>$theme])">عضویت و اعضای تیم</x-modern.ui.button>
            @can('manageCaptains', $team)
                <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.captains.index', ['team' => $team->public_id,'theme'=>$theme])">مدیریت کاپیتان‌ها</x-modern.ui.button>
            @endcan
            @can('transferOwnership', $team)
                <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.ownership.index', ['team' => $team->public_id,'theme'=>$theme])">انتقال مالکیت این تیم</x-modern.ui.button>
            @endcan
            @if ($team->isActive() && $team->game?->teams_enabled && $team->game?->publish)
                <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.content.index', ['team' => $team->public_id,'theme'=>$theme])">محتوای تیم</x-modern.ui.button>
            @endif
        </nav>
        @unless ($publicTeamAvailable)
            <p class="ui-muted tw:text-sm" role="status">صفحه عمومی تیم در حال حاضر در دسترس نیست.</p>
        @endunless
        </x-modern.ui.card>
    @include('modern.teams.partials.dissolution')
    <div id="team-sporting" class="ui-sporting-section">
        <x-modern.ui.section-heading title="عملکرد و افتخارات" />
    <x-modern.ui.card class="tw:mt-3">
        <x-modern.ui.section-heading title="آمار رسمی تیم" description="شامل نتایج ثبت‌شده عمومی و خصوصی؛ ویژه اعضای مجاز." />
        @if($sporting['rating'])
            <x-modern.ui.stat-grid :items="[['label'=>'امتیاز مهارتی','value'=>number_format((float) $sporting['rating']->rating,2)],['label'=>'بازی','value'=>$sporting['rating']->played],['label'=>'برد','value'=>$sporting['rating']->wins],['label'=>'تساوی','value'=>$sporting['rating']->draws],['label'=>'باخت','value'=>$sporting['rating']->losses]]" />
        @else
            <x-modern.feedback.empty-state title="هنوز نتیجه رسمی ثبت نشده است." />
        @endif
        <x-modern.ui.section-heading title="تاریخچه نتایج" />
        @forelse($sporting['results'] as $result)
            <x-modern.ui.card class="ui-team-result-row">
                <p>{{ $result->created_at ? verta($result->created_at)->format('Y/n/j H:i') : '—' }} · {{ (int) $result->host_team_id === (int) $team->id ? $result->host_score.' — '.$result->guest_score : $result->guest_score.' — '.$result->host_score }}</p>
                <x-modern.ui.button variant="secondary" size="sm" :href="route('dashboard.teams.competitions.operations',['competitionId'=>$result->competition_id,'theme'=>$theme])">جزئیات مسابقه</x-modern.ui.button>
            </x-modern.ui.card>
        @empty
            <x-modern.feedback.empty-state title="تاریخچه‌ای وجود ندارد." />
        @endforelse
        <x-modern.navigation.pagination :paginator="$sporting['results']->appends(request()->query())" />
    </x-modern.ui.card>
    <div class="ui-sporting-grid tw:mt-3">
        <x-modern.ui.series-chart title="روند امتیاز مهارتی تیم" :points="$teamTrend" unit="امتیاز" :table-open="false" />
        <x-modern.ui.series-chart title="روند امتیاز مهارتی من در این بازی" :points="$playerTrend" unit="امتیاز" :table-open="false" />
    </div>
    <x-modern.ui.card class="tw:mt-3" data-glass="dense">
        <x-modern.ui.section-heading title="عملکرد شخصی من" description="فقط آمار شخصی شما در بازی این تیم، شامل تمام حضورهای رسمی در تیم‌های مختلف." />
        @if($playerSporting['rating'])
            <x-modern.ui.stat-grid :items="[['label'=>'امتیاز مهارتی','value'=>number_format((float) $playerSporting['rating']->rating,2)],['label'=>'بازی','value'=>$playerSporting['rating']->played],['label'=>'برد','value'=>$playerSporting['rating']->wins],['label'=>'تساوی','value'=>$playerSporting['rating']->draws],['label'=>'باخت','value'=>$playerSporting['rating']->losses]]" />
            <x-modern.ui.table label="تاریخچه عملکرد شخصی">
                <x-slot:head><tr><th scope="col">تاریخ</th><th scope="col">امتیاز پیشین</th><th scope="col">امتیاز جدید</th><th scope="col">نتیجه</th></tr></x-slot:head>
                @foreach($playerSporting['history'] as $row)
                    <tr><td>{{ $row->created_at ? verta($row->created_at)->format('Y/n/j') : '—' }}</td><td>{{ number_format((float) $row->rating_before,2) }}</td><td>{{ number_format((float) $row->rating_after,2) }}</td><td>{{ [0=>'باخت',1=>'تساوی',3=>'برد'][$row->points] ?? '—' }}</td></tr>
                @endforeach
            </x-modern.ui.table>
            <x-modern.navigation.pagination :paginator="$playerSporting['history']->appends(request()->query())" />
        @else
            <x-modern.feedback.empty-state title="هنوز حضور رسمی شما در این بازی ثبت نشده است." />
        @endif
    </x-modern.ui.card>
    <div class="ui-sporting-grid tw:mt-3">
        <x-modern.team-panel.sporting-honors title="افتخارات رسمی تیم" :counts="$sporting['medals']" :history="$sporting['honors']" />
        <x-modern.team-panel.sporting-honors title="افتخارات شخصی من در این بازی" :counts="$playerSporting['medals']" :history="$playerSporting['honors']" />
    </div>
    </div>
    <x-modern.ui.card class="tw:mt-3" data-glass="dense">
        <x-modern.ui.section-heading title="اعضای فعلی" />
        <div class="tw:grid tw:gap-2 tw:sm:grid-cols-2">
            @forelse ($members as $member)
                <x-modern.ui.member-card :data-async-key="'roster-'.$team->public_id.'-'.$member->user_id" :name="$member->username">
                    <x-modern.ui.badge>{{ (int) $member->user_id === (int) $team->owner_id ? 'مالک' : ($member->captain_priority ? 'کاپیتان '.$member->captain_priority : 'عضو') }}</x-modern.ui.badge>
                </x-modern.ui.member-card>
            @empty
                <x-modern.feedback.empty-state title="عضوی برای نمایش وجود ندارد." />
            @endforelse
        </div>
        <x-modern.navigation.pagination :paginator="$members" label="صفحه‌بندی اعضای تیم" />
    </x-modern.ui.card>
@endif

</div>
