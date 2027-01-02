@php
    $theme = request()->query('theme') === 'dark' ? 'dark' : 'light';
@endphp
<div class="ui-team-overview">
@if (!$team)
<section class="ui-team-home-hero ui-card" data-glass="dense" aria-labelledby="team-home-heading">
    <div class="ui-team-home-copy">
        <p class="ui-team-home-kicker">باشگاه تیم‌های آتوریت</p>
        <h2 id="team-home-heading">تیم خودت، مسیر قهرمانی خودت</h2>
        <p>تیم‌هایت را مدیریت کن، هم‌تیمی پیدا کن و برای مسابقات آماده شو.</p>
        <div class="ui-team-home-cta">
            @can('create', \App\Models\Team::class)
                <x-modern.ui.button :href="route('dashboard.teams.create',['theme'=>$theme])"><x-modern.ui.icon name="plus" />ایجاد تیم</x-modern.ui.button>
            @endcan
            @if(config('teams.public_enabled'))
                <x-modern.ui.button variant="secondary" :href="route('teams.public.index',['theme'=>$theme])">کشف تیم‌ها</x-modern.ui.button>
            @endif
        </div>
    </div>
    <div class="ui-team-home-emblem" aria-hidden="true"><x-modern.ui.icon name="trophy" /></div>
</section>
<div class="ui-team-home-layout">
    <div class="ui-team-home-main">
<form method="GET" action="{{ route('dashboard.teams.index') }}" data-dashboard-filter class="ui-team-overview-filter">
    <input type="hidden" name="theme" value="{{ $theme }}">
    <x-modern.ui.glass-filter-bar>
        <x-slot:search><x-modern.ui.glass-filter-search name="q" label="جستجوی تیم‌های من" placeholder="جستجوی تیم..." :value="$search" maxlength="100" /></x-slot:search>
        <x-modern.ui.glass-filter-select name="game" label="بازی" :enhanced="true">
            <option value="">همه بازی‌ها</option>
            @foreach ($gameChoices as $gameChoice)
                <option value="{{ $gameChoice->id }}" @selected($dashboardFilters['game']===(string)$gameChoice->id)>{{ $gameChoice->faName ?: $gameChoice->name }}</option>
            @endforeach
        </x-modern.ui.glass-filter-select>
        <x-modern.ui.glass-filter-select name="role" label="نقش من" :enhanced="true" :searchable="false">
            @foreach ([''=>'همه نقش‌ها','owner'=>'مالک','captain'=>'کاپیتان','member'=>'عضو'] as $value=>$label)
                <option value="{{ $value }}" @selected($dashboardFilters['role']===$value)>{{ $label }}</option>
            @endforeach
        </x-modern.ui.glass-filter-select>
        <x-modern.ui.glass-filter-select name="sort" label="مرتب‌سازی" :enhanced="true" :searchable="false">
            @foreach (['oldest'=>'قدیمی‌ترین','newest'=>'جدیدترین','name'=>'نام تیم'] as $value=>$label)
                <option value="{{ $value }}" @selected($sort===$value)>{{ $label }}</option>
            @endforeach
        </x-modern.ui.glass-filter-select>
    </x-modern.ui.glass-filter-bar>
    <x-modern.ui.button type="submit" variant="secondary" size="sm" class="tw:mt-2">اعمال فیلترها</x-modern.ui.button>
</form>
<div class="ui-team-list-grid">
    @foreach ([['تیم‌های تحت مالکیت', $owned], ['عضویت در سایر تیم‌ها', $joined]] as [$heading, $items])
        <x-modern.ui.card data-glass="dense" class="ui-team-list-panel">
            <x-modern.ui.section-heading :title="$heading">
                <x-modern.ui.badge>{{ $items->total() }}</x-modern.ui.badge>
            </x-modern.ui.section-heading>
            @forelse ($items as $item)
                @php
                    $facts = $overview['cards'][$item->id];
                @endphp
                <x-modern.team-panel.team-context-card class="ui-team-home-card" :name="$item->name" :game="$item->game?->faName ?: $item->game?->name" :avatar="$item->avatar_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($item->avatar_path) : null" :role="$facts['role']" :member-count="$item->members_count" :href="route('dashboard.teams.index', ['team'=>$item->public_id,'theme'=>$theme,'q'=>$search,'sort'=>$sort,'game'=>$dashboardFilters['game'],'role'=>$dashboardFilters['role']])">
                    <div class="ui-team-home-card-facts">
                        <p class="ui-muted">{{ $facts['fee'] > 0 ? 'عضویت پولی' : 'عضویت رایگان' }} · {{ $facts['active'] }} مسابقه در حال برگزاری</p>
                        @if ($facts['state'])
                            <p class="ui-muted">{{ ['free'=>'بدون دوره پولی فعال','active'=>'دارای اعتبار','scheduled'=>'دوره آتی','grace'=>'مهلت تمدید','expired'=>'منقضی'][$facts['state']] }}
                            @if($facts['ends_at'] && $facts['state'] !== 'free') · <x-modern.ui.date-time :value="$facts['ends_at']" />@endif</p>
                        @endif
                    <x-modern.ui.status :value="$item->lifecycle_status" :labels="['active' => 'فعال', 'suspended' => 'معلق', 'dissolved' => 'منحل‌شده']" :tones="['active' => 'success', 'suspended' => 'warning', 'dissolved' => 'error']" />
                    </div>
                </x-modern.team-panel.team-context-card>
            @empty
                <x-modern.feedback.empty-state title="تیمی در این بخش وجود ندارد." description="از ایجاد تیم یا دعوت‌های عضویت برای شروع استفاده کنید." />
            @endforelse
            <x-modern.navigation.pagination :paginator="$items" :label="$heading" />
        </x-modern.ui.card>
    @endforeach
</div>
<x-modern.ui.team-recommendations :items="$recommendations" :theme="$theme" />
    </div>
    <aside class="ui-team-home-aside" aria-label="خلاصه و دسترسی سریع">
<x-modern.ui.card class="ui-team-action-panel" data-glass="dense">
    <x-modern.ui.section-heading title="دسترسی سریع" />
    <nav aria-label="عملیات تیم‌ها" class="ui-team-action-grid">

    <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.competitions.index',['theme'=>$theme])">مسابقات تیم‌های من</x-modern.ui.button>
    <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.membership.index',['theme'=>$theme])">دعوت‌ها و عضویت‌های من</x-modern.ui.button>
    @if ($overview['can_manage'])
        <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.membership.index',['section'=>'management','theme'=>$theme])">بررسی درخواست‌های عضویت</x-modern.ui.button>
    @endif
    </nav>
</x-modern.ui.card>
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
    </aside>
</div>
@else
    <div data-selected-team="{{ $team->public_id }}" class="ui-team-selected-workspace">
    <x-modern.navigation.breadcrumb :items="[['label'=>'تیم‌های من','href'=>route('dashboard.teams.index',['theme'=>$theme])],['label'=>$team->name]]" />
    <x-modern.ui.card data-glass="dense">
        <x-modern.team-panel.context-picker id="dashboard-team-context" :selected="$team->public_id" :items="$teamChoices->map(fn ($choice) => ['value'=>$choice->public_id,'label'=>$choice->name,'href'=>route('dashboard.teams.index',['team'=>$choice->public_id,'theme'=>$theme])])->all()" :all-href="route('dashboard.teams.index',['theme'=>$theme])" />
    </x-modern.ui.card>
    <x-modern.ui.profile-hero :variant="$team->displayCoverUrl() ? 'cover' : 'compact'" cover-ratio="profile" :image="$team->displayCoverUrl()" class="ui-team-selected-hero" :title="$team->name" :subtitle="$team->game?->faName ?: $team->game?->name" :avatar="$team->avatar_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($team->avatar_path) : null">
        <x-modern.ui.status :value="$team->lifecycle_status" :labels="['active'=>'فعال','suspended'=>'معلق','dissolved'=>'منحل‌شده']" :tones="['active'=>'success','suspended'=>'warning','dissolved'=>'error']" />
    </x-modern.ui.profile-hero>
    @php
        $activeGame = $team->isActive() && $team->game?->teams_enabled && $team->game?->publish;
        $publicTeamAvailable = config('teams.public_enabled') && $activeGame;
        $context = ['team'=>$team->public_id,'theme'=>$theme];
        $walletContext = ['publicId'=>$team->public_id,'theme'=>$theme];
        $canManageMembership = $team->isActive() && \Illuminate\Support\Facades\Gate::allows('hasCaptainCapability', [$team, \App\Enums\TeamCaptainPermission::ManageMembership]);
    @endphp
    <x-modern.ui.card class="ui-team-workspace-identity" data-glass="dense">
        <x-modern.ui.section-heading title="مدیریت تیم انتخاب‌شده" />
        <p data-selected-team-role class="ui-muted">نقش شما: {{ $selectedRole }}</p>
        @if ($team->tagline)<p dir="auto" class="tw:font-semibold">{{ $team->tagline }}</p>@endif
        @if ($team->region)<p dir="auto" class="ui-muted">منطقه: {{ $team->region }}</p>@endif
        @if ($team->description)<p dir="auto" class="tw:whitespace-pre-wrap tw:break-words">{{ $team->description }}</p>@endif
        @if ($publicTeamAvailable)
            <x-modern.ui.button variant="secondary" :href="route('teams.public.show', $team->username)">صفحه عمومی تیم</x-modern.ui.button>
        @else
            <p class="ui-muted tw:text-sm" role="status">صفحه عمومی تیم در حال حاضر در دسترس نیست.</p>
        @endif
    </x-modern.ui.card>
    @php
        $workspaceSection = request()->query('section', request()->has('members_page') ? 'members' : (request()->hasAny(['results_page','player_page','rating_page']) ? 'performance' : 'overview'));
        if (!in_array($workspaceSection,['overview','members','performance','honors','settings'],true) || ($workspaceSection === 'settings' && $dissolution === null)) $workspaceSection = 'overview';
        $workspaceTabs = [];
        foreach (['overview'=>'نمای کلی','members'=>'اعضا','performance'=>'عملکرد','honors'=>'افتخارات'] + ($dissolution !== null ? ['settings'=>'تنظیمات حساس'] : []) as $key=>$label) {
            $workspaceTabs[] = ['label'=>$label,'href'=>route('dashboard.teams.index',$context+['section'=>$key]),'active'=>$workspaceSection===$key];
        }
    @endphp
    <x-modern.navigation.tabs :items="$workspaceTabs" variant="segmented" label="بخش‌های تیم منتخب" />
    @if ($workspaceSection !== 'overview' && $renewal !== null)
        <x-modern.team-panel.membership-validity :team="$team" :renewal="$renewal" />
    @endif
    @if ($workspaceSection === 'overview')
    <div class="ui-team-workspace-layout" data-team-workspace-overview>
        <div class="ui-team-workspace-main">
    <x-modern.ui.stat-grid :items="[['label'=>'تعداد اعضا','value'=>$rosterTotal,'icon'=>'users'],['label'=>'امتیاز مهارتی','value'=>$sporting['rating'] ? number_format((float)$sporting['rating']->rating,2) : '—','icon'=>'trophy'],['label'=>'بازی‌های رسمی','value'=>$sporting['rating']?->played ?? 0,'icon'=>'gamepad-2']]" />
    <x-modern.ui.card class="ui-team-workspace-content" data-glass="dense">
        <x-modern.ui.section-heading title="فعالیت‌های تیم" description="محتوا و اطلاعیه‌های تیم را از فضای اختصاصی آن دنبال کنید." />
        @if ($activeGame)
            <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.content.index', $context)"><x-modern.ui.icon name="message-square" />محتوای تیم</x-modern.ui.button>
        @else
            <p class="ui-muted">محتوای تیم در حال حاضر در دسترس نیست.</p>
        @endif
    </x-modern.ui.card>
    <x-modern.ui.card data-glass="dense">
        <x-modern.ui.section-heading title="اعضای فعلی" />
        <div class="ui-team-workspace-members">
            @foreach ($members->take(4) as $member)
                <x-modern.ui.member-card :name="$member->username">
                    <x-modern.ui.badge>{{ (int) $member->user_id === (int) $team->owner_id ? 'مالک' : ($member->captain_priority ? 'کاپیتان '.$member->captain_priority : 'عضو') }}</x-modern.ui.badge>
                </x-modern.ui.member-card>
            @endforeach
        </div>
        <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.index',$context+['section'=>'members'])">مشاهده همه اعضا</x-modern.ui.button>
    </x-modern.ui.card>
        </div>
        <aside class="ui-team-workspace-aside" aria-label="دسترسی سریع تیم">
        @if ($renewal !== null)
            <x-modern.team-panel.membership-validity :team="$team" :renewal="$renewal" />
        @endif
    <div class="ui-team-operational-grid" data-team-management-actions>
        <x-modern.ui.card data-glass="dense">
            <x-modern.ui.section-heading title="اعضا و عضویت" />
            <nav aria-label="اعضا و عضویت" class="ui-team-action-grid">
                <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.membership.index', $context)">عضویت و اعضای تیم</x-modern.ui.button>
                @if ($canManageMembership || \Illuminate\Support\Facades\Gate::allows('manageCaptains',$team))
                    <x-modern.feedback.action-menu id="team-member-actions" label="عملیات اعضا">
                        @if ($canManageMembership)
                            <x-modern.ui.button variant="ghost" :href="route('dashboard.teams.membership.index', $context + ['section'=>'management'])">دعوت و بررسی درخواست‌ها</x-modern.ui.button>
                        @endif
                        @can('manageCaptains', $team)
                            <x-modern.ui.button variant="ghost" :href="route('dashboard.teams.captains.index', $context)">مدیریت کاپیتان‌ها</x-modern.ui.button>
                        @endcan
                    </x-modern.feedback.action-menu>
                @endif
            </nav>
        </x-modern.ui.card>
        <x-modern.ui.card data-glass="dense">
            <x-modern.ui.section-heading title="مسابقات و عملکرد" />
            <nav aria-label="مسابقات و عملکرد" class="ui-team-action-grid">
                <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.competitions.index', $context)">مسابقات تیمی</x-modern.ui.button>
            </nav>
        </x-modern.ui.card>
        @can('view', $team)
            <x-modern.ui.card data-glass="dense" data-team-finance-actions>
                <x-modern.ui.section-heading title="امور مالی تیم" />
                <nav aria-label="امور مالی تیم" class="ui-team-action-grid">
                    <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.finance.wallet.dashboard', $walletContext)"><x-modern.ui.icon name="wallet" />کیف پول تیم</x-modern.ui.button>
                    <x-modern.feedback.action-menu id="team-wallet-actions" label="عملیات مالی">
                        <x-modern.ui.button variant="ghost" :href="route('dashboard.teams.finance.wallet.transactions', $walletContext)">تراکنش‌های تیم</x-modern.ui.button>
                        @can('hasCaptainCapability', [$team, \App\Enums\TeamCaptainPermission::RequestWithdrawal])
                            <x-modern.ui.button variant="ghost" :href="route('dashboard.teams.finance.wallet.withdrawals', $walletContext)">درخواست برداشت وجه</x-modern.ui.button>
                        @endcan
                        @if ($activeGame && \Illuminate\Support\Facades\Gate::allows('update', $team))
                            <x-modern.ui.button variant="ghost" :href="route('dashboard.teams.membership.index', $context)">تعرفه و سوابق حق عضویت</x-modern.ui.button>
                        @endif
                    </x-modern.feedback.action-menu>
                </nav>
            </x-modern.ui.card>
        @endcan
        <x-modern.ui.card data-glass="dense">
            <x-modern.ui.section-heading title="محتوا و تنظیمات" />
            <nav aria-label="محتوا و تنظیمات" class="ui-team-action-grid">
                @if ($activeGame)
                    <x-modern.ui.button variant="secondary" :href="route('dashboard.teams.content.index', $context)">محتوای تیم</x-modern.ui.button>
                @endif
                @if (\Illuminate\Support\Facades\Gate::allows('update',$team) || \Illuminate\Support\Facades\Gate::allows('transferOwnership',$team) || $dissolution !== null)
                    <x-modern.feedback.action-menu id="team-settings-actions" label="تنظیمات تیم">
                        @can('update', $team)
                            <x-modern.ui.button variant="ghost" :href="route('dashboard.teams.edit', $walletContext)">ویرایش تیم</x-modern.ui.button>
                        @endcan
                        @can('transferOwnership', $team)
                            <x-modern.ui.button variant="ghost" :href="route('dashboard.teams.ownership.index', $context)">انتقال مالکیت این تیم</x-modern.ui.button>
                        @endcan
                        @if ($dissolution !== null)
                            <x-modern.ui.button variant="danger" :href="route('dashboard.teams.index',$context+['section'=>'settings']).'#team-dissolution'">بررسی شرایط انحلال تیم</x-modern.ui.button>
                        @endif
                    </x-modern.feedback.action-menu>
                @endif
            </nav>
            @unless ($activeGame)
                <p class="ui-muted">برخی عملیات تا فعال‌شدن تیم یا بازی در دسترس نیستند.</p>
            @endunless
        </x-modern.ui.card>
    </div>
        </aside>
    </div>
    @elseif ($workspaceSection === 'performance')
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
                <x-modern.ui.button variant="secondary" size="sm" :href="route('dashboard.teams.competitions.operations',['competitionId'=>$result->competition_id,'team'=>$team->public_id,'theme'=>$theme])">جزئیات مسابقه</x-modern.ui.button>
            </x-modern.ui.card>
        @empty
            <x-modern.feedback.empty-state title="تاریخچه‌ای وجود ندارد." />
        @endforelse
        <x-modern.navigation.pagination :paginator="$sporting['results']->appends(request()->query())->appends(['section'=>'performance'])" />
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
            <x-modern.navigation.pagination :paginator="$playerSporting['history']->appends(request()->query())->appends(['section'=>'performance'])" />
        @else
            <x-modern.feedback.empty-state title="هنوز حضور رسمی شما در این بازی ثبت نشده است." />
        @endif
    </x-modern.ui.card>
    </div>
    @elseif ($workspaceSection === 'honors')
    <div class="ui-sporting-grid tw:mt-3">
        <x-modern.team-panel.sporting-honors title="افتخارات رسمی تیم" :counts="$sporting['medals']" :history="$sporting['honors']" />
        <x-modern.team-panel.sporting-honors title="افتخارات شخصی من در این بازی" :counts="$playerSporting['medals']" :history="$playerSporting['honors']" />
    </div>
    @elseif ($workspaceSection === 'members')
    <x-modern.ui.card id="team-roster" class="tw:mt-3" data-glass="dense">
        <x-modern.ui.section-heading title="اعضای فعلی" />
        @include('modern.teams.partials.roster-filters', ['filterAction'=>route('dashboard.teams.index'),'filterSection'=>'members'])
        <div class="tw:grid tw:gap-2 tw:sm:grid-cols-2">
            @forelse ($members as $member)
                <x-modern.ui.member-card :data-async-key="'roster-'.$team->public_id.'-'.$member->user_id" :name="$member->username">
                    <x-modern.ui.badge>{{ (int) $member->user_id === (int) $team->owner_id ? 'مالک' : ($member->captain_priority ? 'کاپیتان '.$member->captain_priority : 'عضو') }}</x-modern.ui.badge>
                </x-modern.ui.member-card>
            @empty
                <x-modern.feedback.empty-state title="عضوی برای نمایش وجود ندارد." />
            @endforelse
        </div>
        <x-modern.navigation.pagination :paginator="$members->appends(['section'=>'members'])" label="صفحه‌بندی اعضای تیم" />
    </x-modern.ui.card>
    @elseif ($workspaceSection === 'settings')
    @include('modern.teams.partials.dissolution')
    @endif
    </div>
@endif

</div>
