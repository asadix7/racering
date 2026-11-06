<!-- Sidemenu -->
<div class="main-sidebar main-sidebar-sticky side-menu">
    <div class="sidemenu-logo">
        <a class="main-logo" href="{{route('home')}}">
            <img src="{{config('app.logo')}}" class="header-brand-img desktop-logo light-logo"
                 alt="{{config('app.name')}}">
            <img src="{{config('app.logo-sm')}}" class="header-brand-img icon-logo light-logo"
                 alt="{{config('app.name')}}">
            <img src="{{config('app.logo')}}" class="header-brand-img desktop-logo theme-logo"
                 alt="{{config('app.name')}}">
            <img src="{{config('app.logo-sm')}}" class="header-brand-img icon-logo theme-logo"
                 alt="{{config('app.name')}}">
        </a>
    </div>
    <div class="main-sidebar-body">
        <ul class="nav">
            <li class="nav-item">
                <a class="nav-link" href="{{route('admin.home')}}"><span class="shape1"></span><span
                            class="shape2"></span><i class="fas fa-home sidemenu-icon"></i><span class="sidemenu-label">داشبورد</span></a>
            </li>
            <li class="nav-item">
                <a class="nav-link with-sub" href="{{route('admin.users.all')}}"><span class="shape1"></span><span
                            class="shape2"></span><i class="fe fe-users sidemenu-icon"></i><span class="sidemenu-label">کاربران</span><i
                            class="angle fe fe-chevron-left"></i></a>
                <ul class="nav-sub">
                    <li class="nav-sub-item">
                        <a class="nav-sub-link" href="{{route('admin.users.all')}}">لیست کاربران</a>
                    </li>
                    <li class="nav-sub-item">
                        <a class="nav-sub-link" href="#" data-target="#new-user" data-toggle="modal">افزودن کاربر</a>
                    </li>
                </ul>
            </li>
            <li class="nav-item">
                <a class="nav-link with-sub" href="{{route('admin.groups.list')}}"><span class="shape1"></span><span
                            class="shape2"></span><i class="fe fe-users sidemenu-icon"></i><span class="sidemenu-label">گروه های مدیریتی</span><i
                            class="angle fe fe-chevron-left"></i></a>
                <ul class="nav-sub">
                    <li class="nav-sub-item">
                        <a class="nav-sub-link" href="{{route('admin.groups.list')}}">لیست گروها</a>
                    </li>


                </ul>
            </li>

            <li class="nav-item">
                <a class="nav-link with-sub" href="{{route('admin.tickets')}}"><span class="shape1"></span><span
                            class="shape2"></span><i class="fe fe-message-square sidemenu-icon"></i><span
                            class="sidemenu-label">تیکت ها</span><i class="angle fe fe-chevron-left"></i>
                    @if(($count = auth()->user()->accessibleTickets()->where('status','1')->count()))
                        <span class="badge badge-success side-badge">{{$count}}</span>
                    @endif
                </a>
                <ul class="nav-sub">
                    <li class="nav-sub-item">
                        <a class="nav-sub-link" href="{{route('admin.tickets')}}">تیکت ها</a>
                    </li>
                    <li class="nav-sub-item">
                        <a class="nav-sub-link" href="{{route('admin.tickets.categories')}}">دسته بندی ها</a>
                    </li>
                </ul>
            </li>

            <li class="nav-item">
                <a class="nav-link with-sub" href="{{route('admin.blog.posts')}}"><span class="shape1"></span><span
                            class="shape2"></span><i class="fe fe-box sidemenu-icon"></i><span class="sidemenu-label">بلاگ</span><i
                            class="angle fe fe-chevron-left"></i></a>
                <ul class="nav-sub">
                    <li class="nav-sub-item">
                        <a class="nav-sub-link" href="{{route('admin.blog.posts')}}">لیست پست ها</a>
                    </li>
                    <li class="nav-sub-item">
                        <a class="nav-sub-link" href="{{route('admin.blog.post.add')}}">افزودن پست جدید</a>
                    </li>
                    <li class="nav-sub-item">
                        <a class="nav-sub-link" href="{{route('admin.blog.categories')}}">دسته بندی ها</a>
                    </li>
                </ul>
            </li>
            <li class="nav-item">
                <a class="nav-link with-sub" href="{{route('admin.pages.all')}}"><span class="shape1"></span><span
                            class="shape2"></span><i class="fe fe-layout sidemenu-icon"></i><span
                            class="sidemenu-label">برگه ها</span><i class="angle fe fe-chevron-left"></i></a>
                <ul class="nav-sub">
                    <li class="nav-sub-item">
                        <a class="nav-sub-link" href="{{route('admin.pages.all')}}">لیست برگه ها</a>
                    </li>
                    <li class="nav-sub-item">
                        <a class="nav-sub-link" href="{{route('admin.pages.add')}}">افزودن برگه جدید</a>
                    </li>
                </ul>
            </li>
            <li class="nav-item">
                <a class="nav-link with-sub" href="{{route('admin.games.all')}}"><span class="shape1"></span><span
                            class="shape2"></span><i class="fe fe-command sidemenu-icon"></i><span
                            class="sidemenu-label">بازی ها</span><i class="angle fe fe-chevron-left"></i></a>
                <ul class="nav-sub">
                    <li class="nav-sub-item">
                        <a class="nav-sub-link" href="{{route('admin.games.all')}}">لیست بازی ها</a>
                    </li>
                    <li class="nav-sub-item">
                        <a class="nav-sub-link" href="{{route('admin.games.add')}}">افزودن بازی جدید</a>
                    </li>
                    <li class="nav-sub-item">
                        <a class="nav-sub-link" href="{{route('admin.games.categories')}}">دسته بندی ها</a>
                    </li>
                    <li class="nav-sub-item">
                        <a class="nav-sub-link" href="{{route('admin.games.consoles')}}">کنسول ها</a>
                    </li>
                </ul>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="{{route('admin.competitions.all')}}"><span class="shape1"></span><span
                            class="shape2"></span><i class="fe fe-award sidemenu-icon"></i><span class="sidemenu-label">مسابقات</span>
                    @php
                        $competitionsAwaitingReview = \App\Models\Competition\Competition::query()
                            ->where(fn ($q) => $q->where('publish', 1)->where('approval_status', \App\Models\Enums\CompetitionApprovalStatus::PENDING))
                            ->orWhereHas('revisions', fn ($q) => $q->where('status', \App\Models\Enums\CompetitionApprovalStatus::PENDING))
                            ->count();
                    @endphp
                    @if($competitionsAwaitingReview)
                        <span class="badge badge-warning side-badge" title="در انتظار بررسی">{{ $competitionsAwaitingReview }}</span>
                    @endif
                </a>
            </li>
            {{--  <li class="nav-item" data-toggle="tooltip" data-title="در حال حاضر این قسمت غیرفعال است :(">
                <a class="nav-link disabled"><span class="shape1"></span><span class="shape2"></span><i class="fe fe-calendar sidemenu-icon"></i><span class="sidemenu-label">ایونت ها</span></a>
            </li> --}}
            <li class="nav-item">
                <a class="nav-link" href="{{route('admin.menus.all')}}"><span class="shape1"></span><span
                            class="shape2"></span><i class="fe fe-menu sidemenu-icon"></i><span class="sidemenu-label">فهرست ها</span></a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="{{route('admin.discount.all')}}"><span class="shape1"></span><span
                            class="shape2"></span><i class="fe fe-menu sidemenu-icon"></i><span class="sidemenu-label">کدتخفیف  ها</span></a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="{{route('admin.plans.all')}}"><span class="shape1"></span><span
                            class="shape2"></span><i class="fe fe-menu sidemenu-icon"></i><span class="sidemenu-label">تعرفه ها</span></a>
            </li>
            <li class="nav-item">
                <a class="nav-link with-sub" href="{{route('admin.faq.questions')}}"><span class="shape1"></span><span
                            class="shape2"></span><i class="fe fe-help-circle sidemenu-icon"></i><span
                            class="sidemenu-label">راهنمای کاربران</span><i class="angle fe fe-chevron-left"></i>
                    @if(($count = \App\Models\FAQ::where(['status' => 1])->count()) > 0)
                        <span class="badge badge-secondary side-badge">{{$count}}</span>
                    @endif
                </a>
                <ul class="nav-sub">
                    <li class="nav-sub-item">
                        <a class="nav-sub-link" href="{{route('admin.faq.questions')}}">سوالات</a>
                    </li>
                    <li class="nav-sub-item">
                        <a class="nav-sub-link" href="{{route('admin.faq.categories')}}">دسته بندی ها</a>
                    </li>
                </ul>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="{{route('admin.notifications.all')}}"><span class="shape1"></span><span
                            class="shape2"></span><i class="fas fa-bell sidemenu-icon"></i><span class="sidemenu-label">اعلانات</span>
                    @if(($count = auth()->user()->notifications()->whereIn('type',collect(config('app.admin.notifications'))->pluck('class'))->whereNull('read_at')->count()) > 0)
                        <span class="badge badge-info side-badge">{{$count}}</span>
                    @endif
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link"
                   href="{{route('dashboard.complaints',["type"=>\App\Enums\ComplaintStatus::ADMIN_CHECK->value])}}">
                    <span class="shape1"></span><span class="shape2"></span>
                    <i class="fas fa-bell sidemenu-icon"></i><span class="sidemenu-label">شکایت مسابقات</span>
                    @if(($count = \App\Models\Complaint::where(['status' => \App\Enums\ComplaintStatus::ADMIN_CHECK->value])->count()))
                        <span class="badge badge-info side-badge">{{$count}}</span>
                    @endif
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="{{route('admin.comments.reports')}}">
                    <span class="shape1"></span><span class="shape2"></span>
                    <i class="fas fa-bell sidemenu-icon"></i>
                    <span class="sidemenu-label">گزارش نظرات</span>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link with-sub" href="{{route('admin.comments')}}">
                    <span class="shape1"></span><span class="shape2"></span>
                    <i class="ti-comment-alt sidemenu-icon"></i>
                    <span class="sidemenu-label">نظرات </span>
                    <i class="angle fe fe-chevron-left"></i>
                </a>
                @if(($count = \App\Models\Comment::where(['publish' => 0])->count()) > 0)
                    <span class="badge badge-warning side-badge">{{$count}}</span>
                @endif

                <ul class="nav-sub">
                    <li class="nav-sub-item">
                        <a class="nav-sub-link"
                           href="{{route('admin.comments',['type'=>'-1'])}}">
                            همه</a>
                    </li>
                    <li class="nav-sub-item">
                        <a class="nav-sub-link"
                           href="{{route('admin.comments',['type'=>'0'])}}">
                            درانتظاربررسی</a>
                    </li>
                    <li class="nav-sub-item">
                        <a class="nav-sub-link"
                           href="{{route('admin.comments',['type'=>'1'])}}">
                            تایید شده</a>
                    </li>
                </ul>
            </li>


            <li class="nav-item">
                <a class="nav-link with-sub" href="{{route('admin.reports')}}">
                    <span class="shape1"></span><span class="shape2"></span>
                    <i class="ti-comment-alt sidemenu-icon"></i>
                    <span class="sidemenu-label">ریپورت ها </span>
                    <i class="angle fe fe-chevron-left"></i>
                </a>
                @if(($unreadReportsCount) > 0)
                    <span class="badge badge-warning side-badge">{{$unreadReportsCount}}</span>
                @endif

                <ul class="nav-sub">
                    <li class="nav-sub-item">
                        <a class="nav-sub-link"
                           href="{{route('admin.reports',['status'=>'-1'])}}">
                            همه</a>
                    </li>
                    <li class="nav-sub-item">
                        <a class="nav-sub-link"
                           href="{{route('admin.reports',['status'=>'0'])}}">
                            درانتظاربررسی</a>
                    </li>
                    <li class="nav-sub-item">
                        <a class="nav-sub-link"
                           href="{{route('admin.reports',['status'=>'1'])}}">
                            تایید شده</a>
                    </li>
                </ul>
            </li>



            <li class="nav-item">
                <a class="nav-link with-sub" href="{{route('admin.visits.all',['type'=>'blogs'])}}"><span
                            class="shape1"></span><span class="shape2"></span><i class="ti-bar-chart sidemenu-icon"></i><span
                            class="sidemenu-label">آمار </span><i class="angle fe fe-chevron-left"></i></a>
                <ul class="nav-sub">
                    <li class="nav-sub-item">
                        <a class="nav-sub-link" href="{{route('admin.visits.all',['type'=>'daily'])}}">آمار بازدید
                            روزانه</a>
                    </li>
                    <li class="nav-sub-item">
                        <a class="nav-sub-link" href="{{route('admin.visits.all',['type'=>'weekly'])}}">آمار بازدید
                            هفتگی</a>
                    </li>
                    <li class="nav-sub-item">
                        <a class="nav-sub-link" href="{{route('admin.visits.all',['type'=>'monthly'])}}">آمار بازدید
                            ماهانه</a>
                    </li>
                    <li class="nav-sub-item">
                        <a class="nav-sub-link" href="{{route('admin.visits.all',['type'=>'yearly'])}}">آمار بازدید
                            سالانه</a>
                    </li>
                </ul>
            </li>


            <li class="nav-item">
                <a class="nav-link with-sub" href="{{route('admin.visits.all',['type'=>'blogs'])}}"><span
                            class="shape1"></span><span class="shape2"></span><i
                            class="ti-credit-card sidemenu-icon"></i><span class="sidemenu-label">سوابق مالی </span><i
                            class="angle fe fe-chevron-left"></i></a>
                <ul class="nav-sub">
                    <li class="nav-sub-item">
                        <a class="nav-sub-link" href="{{route('admin.financial.all')}}">لیست سفارشات</a>
                    </li>
                    <li class="nav-sub-item">
                        <a class="nav-sub-link" href="{{route('admin.frozenAssets.all')}}">بلوکه شده ها</a>
                    </li>
                    <li class="nav-sub-item">
                        <a class="nav-sub-link" href="{{route('admin.wallTransactions.all')}}">گزارش کیف پول</a>
                    </li>
                    <li class="nav-sub-item">
                        <a class="nav-sub-link" href="{{route('admin.income.all')}}">لیست درآمد</a>
                    </li>

                </ul>
            </li>


            <li class="nav-item">
                <a class="nav-link" href="{{route('admin.withdraw.all')}}"><span class="shape1"></span><span
                            class="shape2"></span><i class="fas fa-bell sidemenu-icon"></i><span class="sidemenu-label">تسویه حساب ها</span>
                    @if(($count = \App\Models\FrozenAssets::where(['type' => 'withdraw_request','status' => '1'])->count()))
                        <span class="badge badge-info side-badge">{{$count}}</span>
                    @endif
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="{{route('admin.identify.all')}}"><span class="shape1"></span><span
                            class="shape2"></span><i class="fas fa-bell sidemenu-icon"></i><span class="sidemenu-label">احراز هویت ها</span>
                    @if(($count = \App\Models\User::withCount([
                            'cards' => function($q){$q->where(['status' => 0]);},
                            'identity' => function($q){$q->where(['status' => 0]);}
                        ])
                        ->having('identity_count', '>', 0)
                        ->orHaving('cards_count', '>', 0)
                        ->leftJoin('meta',function($join){
                            $join->on('users.id','=','meta.metable_id')
                                ->where([
                                    'meta.metable_type' => morphName(\App\Models\User::class),
                                    'meta.key' => 'identified',
                                ]);})->whereIn('meta.value',["0",null])->count()))
                        <span class="badge badge-info side-badge">{{$count}}</span>
                    @endif
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link" href="{{route('admin.rules')}}"><span class="shape1"></span><span
                            class="shape2"></span><i class="fe fe-alert-octagon sidemenu-icon"></i><span
                            class="sidemenu-label">قوانین</span></a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="{{route('admin.locations.all')}}"><span class="shape1"></span><span
                            class="shape2"></span><i class="fe fe-map-pin sidemenu-icon"></i><span
                            class="sidemenu-label">لوکیشن ها</span></a>
            </li>
            <li class="nav-item">
                <a class="nav-link with-sub" href="{{route('admin.settings.all')}}"><span class="shape1"></span><span
                            class="shape2"></span><i class="fe fe-settings sidemenu-icon"></i><span
                            class="sidemenu-label">تنظیمات</span><i class="angle fe fe-chevron-left"></i></a>
                <ul class="nav-sub">
                    <li class="nav-sub-item">
                        <a class="nav-sub-link" href="{{route('admin.settings.all')}}">تنظیمات اصلی</a>
                    </li>
                    <li class="nav-sub-item">
                        <a class="nav-sub-link" href="{{route('admin.settings.theme.all')}}">تنظیمات قالب</a>
                    </li>
                    <li class="nav-sub-item">
                        <a class="nav-sub-link" href="{{route('admin.badwords.all')}}">سانسور</a>
                    </li>
                </ul>
            </li>
        </ul>
    </div>
</div>
<!-- End Sidemenu -->
