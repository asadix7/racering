<x-modern.layout title="گالری سیستم طراحی آتوریت" :theme="$theme" appearance="glass">
    <x-modern.layouts.page size="wide">
        <x-modern.layouts.page-header title="گالری سیستم طراحی آتوریت" description="آتوریت گلس — نسخه آزمایشی سیستم طراحی، داده ساختگی">
            <x-modern.ui.button variant="secondary" href="#forms">فرم‌ها</x-modern.ui.button>
            @if ($adminPreview ?? false)
                <x-modern.ui.button variant="secondary" :href="route('admin.ui-kit', ['theme' => $theme === 'dark' ? 'light' : 'dark'])">{{ $theme === 'dark' ? 'حالت روشن' : 'حالت تاریک' }}</x-modern.ui.button>
            @endif
        </x-modern.layouts.page-header>
        @php
            $galleryGroups = \App\Support\UiKitCatalog::groups();
            $gallerySnippets = \App\Support\UiKitCatalog::snippets();
        @endphp
        <div class="gallery-showcase" x-data="{ query: '', matches(text) { return text.toLocaleLowerCase().includes(this.query.trim().toLocaleLowerCase()); }, get count() { return Array.from(this.$refs.catalog.querySelectorAll('[data-gallery-entry]')).filter(el => this.matches(el.dataset.galleryEntry)).length; } }">
            <aside class="gallery-sidebar">
                <div class="gallery-brand"><span class="gallery-brand-mark">A</span><div><strong>Atorit Glass</strong><small>Design System · v1.2</small></div></div>
                <label for="gallery-search" class="ui-field-label">جستجوی کامپوننت</label>
                <input id="gallery-search" class="ui-control" type="search" x-model="query" placeholder="مودال، wallet، فرم…" autocomplete="off">
                <nav aria-label="دسته‌بندی کامپوننت‌ها" x-ref="catalog">
                    @foreach ($galleryGroups as [$groupId,$groupLabel,$icon,$components])
                        <div class="gallery-nav-group">
                            <a class="gallery-nav-title" href="#{{ $groupId }}"><x-modern.ui.icon :name="$icon" />{{ $groupLabel }}</a>
                            @foreach ($components as $component)
                                <a class="gallery-nav-entry" href="#{{ $groupId }}" data-gallery-entry="{{ $groupLabel.' '.$component }}" x-show="matches($el.dataset.galleryEntry)"><bdi>{{ $component }}</bdi></a>
                            @endforeach
                        </div>
                    @endforeach
                </nav>
                <p class="ui-muted" role="status" x-show="count === 0" x-cloak>کامپوننتی پیدا نشد.</p>
            </aside>
            <div class="gallery-content">
                <section id="foundation" class="gallery-foundation">
                    <div class="gallery-intro">
                        <span class="gallery-eyebrow">ATORIT / DESIGN SYSTEM</span>
                        <h2>ظرافت در هر تعامل</h2>
                        <p>زبان بصری مشترک آتوریت، با اجزای شیشه‌ای، رنگ‌های برند و نمونه‌های واقعی Blade. همه داده‌های این صفحه آزمایشی‌اند.</p>
                    </div>
                    <div class="gallery-token-grid">
                        @foreach (['canvas'=>'زمینه','surface'=>'سطح','primary'=>'رنگ اصلی','text'=>'متن','muted'=>'متن ثانویه','border'=>'حاشیه'] as $token=>$label)
                            <div class="gallery-token"><span style="background:var(--ui-{{ $token }})"></span><strong>{{ $label }}</strong><bdi>--ui-{{ $token }}</bdi></div>
                        @endforeach
                    </div>
                    <div class="gallery-type" data-typography-reference><span class="gallery-eyebrow">TYPOGRAPHY / YEKAN BAKH</span>
                        <div style="display:grid;gap:.5rem;font-family:var(--ui-font-family)">
                            @foreach (['name'=>'نام کاربر','label'=>'کیف پول','nav'=>'مدیریت تیم‌ها','body'=>'اطلاعات حساب کاربری','caption'=>'نام کاربری','unit'=>'تومان','value'=>'۱۲۳٬۴۵۶'] as $role=>$sample)
                                <div style="font-size:var(--ui-type-{{ $role }});font-weight:var(--ui-weight-{{ in_array($role,['name','label','nav','value']) ? 'bold' : 'regular' }})">{{ $sample }} <bdi class="ui-muted">{{ $role }}</bdi></div>
                            @endforeach
                            @foreach ([100,200,300,400,500,600,700,725,900] as $weight)
                                <div style="font-weight:{{ $weight }}">آتوریت — {{ $weight }}</div>
                            @endforeach
                        </div><h2>عنوان نمونه آتوریت</h2><p>متن فارسی خوانا، فاصله‌گذاری منظم و اعداد قابل تشخیص.</p><div class="gallery-metrics"><span>۱۲px · کنترل</span><span>۲۲px · کارت</span><span>۴۴px · لمس</span><span>۱۲۰–۳۲۰ms · حرکت</span></div></div>
                    <div class="gallery-glass-samples" aria-label="سطوح شفافیت">
                        <div class="gallery-glass-sample" data-glass="light"><strong>شیشه سبک</strong><bdi>{{ $theme === 'dark' ? '۱۵٪' : '۳۰٪' }}</bdi><span>متن نمونه خوانا</span></div>
                        <div class="gallery-glass-sample" data-glass="medium"><strong>شیشه متوسط</strong><bdi>{{ $theme === 'dark' ? '۷۶٪' : '۸۰٪' }}</bdi><span>متن نمونه خوانا</span></div>
                        <div class="gallery-glass-sample" data-glass="dense"><strong>شیشه مات</strong><bdi>۹۴٪</bdi><span>متن نمونه خوانا</span></div>
                    </div>
                    @include('modern.gallery.usage', ['groupId'=>'foundation'])
                </section>
        <section id="team-recommendations">
            @php
                $recommendationSamples = collect(['آریا','پارس','ققنوس'])->map(function ($name,$index) {
                    $sample = new \App\Models\Team(['name'=>$name]);
                    $sample->forceFill(['public_id'=>'preview-'.$index,'membership_mode'=>$index===1?'approval':'open','roster_count'=>4+$index]);
                    $sample->setRelation('game', new \App\Models\Game(['name'=>'Dota 2']));
                    return ['team'=>$sample,'reasons'=>['favorite_game',$index===1?'recent_activity':'available_capacity']];
                });
            @endphp
            <x-modern.ui.team-recommendations :items="$recommendationSamples" :preview="true" />
        </section>
        <section id="competition-calendar">
            @php
                $sampleStart = now()->startOfWeek(\Illuminate\Support\Carbon::SATURDAY);
                $sampleDays = collect(range(0,6))->map(function ($i) use ($sampleStart) {
                    $day = $sampleStart->copy()->addDays($i);
                    return ['date'=>$day->toDateString(),'label'=>\Morilog\Jalali\Jalalian::fromCarbon($day)->format('j'),'weekday'=>$day->dayOfWeek,'today'=>$day->isToday(),
                        'events'=>collect(in_array($i,[1,3,5]) ? [['kind'=>$i===1?'competition':'league','competition_id'=>1,'title'=>'مسابقه آزمایشی آتوریت','start_at'=>$day->copy()->setTime(18,30)->toDateTimeString()]] : [])];
                })->all();
                $sampleCalendar = ['mode'=>'week','date'=>$sampleStart->toDateString(),'days'=>$sampleDays,'offset'=>0,'label'=>\Morilog\Jalali\Jalalian::fromCarbon($sampleStart)->format('Y/m/d'),'previous'=>$sampleStart->copy()->subWeek()->toDateString(),'next'=>$sampleStart->copy()->addWeek()->toDateString(),'truncated'=>false];
            @endphp
            <x-modern.ui.competition-calendar :calendar="$sampleCalendar" :preview="true" />
        </section>
        <x-modern.ui.card id="glass-filters" class="tw:mb-4">
            <x-modern.ui.section-heading title="فیلتر شیشه‌ای — نمونه مسابقات" />
            <x-modern.ui.glass-filter-bar data-gallery-glass-filters>
                <x-slot:search><x-modern.ui.glass-filter-search placeholder="جستجوی تیم..." /></x-slot:search>
                <x-modern.ui.glass-filter-select name="game" label="بازی" :enhanced="true"><option value="">همه بازی‌ها</option><option>Warzone</option><option>Fortnite</option></x-modern.ui.glass-filter-select>
                <x-modern.ui.glass-filter-select name="membership" label="حق عضویت" :enhanced="true" :searchable="false"><option value="">حق عضویت</option><option>رایگان</option><option>پولی</option></x-modern.ui.glass-filter-select>
                <x-modern.ui.glass-filter-select name="capacity" label="ظرفیت" :enhanced="true" :searchable="false"><option value="">ظرفیت</option><option>دارای ظرفیت</option></x-modern.ui.glass-filter-select>
            </x-modern.ui.glass-filter-bar>
            <div class="ui-glass-filter-bar" style="margin-top:12px">
                <x-modern.ui.glass-filter-select name="games[]" label="انتخاب چند بازی" :enhanced="true" multiple placeholder="انتخاب چند بازی"><option value="warzone">Warzone</option><option value="fortnite">Fortnite</option><option value="valorant">Valorant</option></x-modern.ui.glass-filter-select>
            </div>
            <p class="ui-muted">نمونه بصری؛ بدون درخواست شبکه.</p>
        </x-modern.ui.card>
        <x-modern.ui.card id="buttons" class="tw:mb-4">
            <x-modern.ui.section-heading title="عملیات و وضعیت‌ها" />
            <div class="tw:flex tw:flex-wrap tw:gap-2">
                <x-modern.ui.button>اصلی</x-modern.ui.button>
                <x-modern.ui.button variant="secondary">ثانویه</x-modern.ui.button>
                <x-modern.ui.button variant="danger">حذف</x-modern.ui.button>
                <x-modern.ui.button variant="ghost" href="#forms">لینک</x-modern.ui.button>
                <x-modern.ui.button disabled>غیرفعال</x-modern.ui.button>
                <x-modern.ui.status value="active" :labels="['active'=>'فعال']" :tones="['active'=>'success']" data-testid="status" />
                <x-modern.ui.badge tone="warning">در انتظار</x-modern.ui.badge>
                <x-modern.ui.badge tone="error">خطا</x-modern.ui.badge>
            </div>
            <div id="gallery-follow" class="tw:grid tw:grid-cols-1 tw:min-w-0 tw:gap-3 tw:mt-4">
                <x-modern.ui.section-heading title="دنبال کردن — نمونه تعاملی" />
                <p class="ui-muted">این نمونه‌ها آزمایشی‌اند و هیچ درخواست واقعی ارسال نمی‌کنند.</p>
                <x-modern.ui.follow-control :preview="true" :count="120" data-testid="follow-preview" />
                <x-modern.ui.follow-control :preview="true" :following="true" :count="121" data-testid="follow-preview-active" />
                <x-modern.ui.follow-control login-href="#gallery-follow" :count="120" data-testid="follow-preview-guest" />
                <x-modern.ui.follow-control :disabled="true" :count="120" data-testid="follow-preview-disabled" />
            </div>
            <div id="gallery-share" class="tw:grid tw:grid-cols-1 tw:min-w-0 tw:gap-3 tw:mt-4">
                <x-modern.ui.section-heading title="اشتراک‌گذاری — نمونه تعاملی" />
                <x-modern.ui.share-control id="gallery-share-dialog" url="https://example.com/teams/sample" share-title="تیم نمونه" :preview="true" />
            </div>
            @include('modern.gallery.usage', ['groupId'=>'buttons'])
        </x-modern.ui.card>
        <div class="tw:grid tw:gap-4 tw:lg:grid-cols-2">
            <x-modern.ui.card id="forms">
                <x-modern.ui.section-heading title="فرم‌ها و اعتبارسنجی" />
                <x-modern.feedback.form-notices notice="ثبت آزمایشی موفق بود." :messages="['نمونه خطای اعتبارسنجی']" />
                <form method="POST" action="{{ ($adminPreview ?? false) ? route('admin.ui-kit') : '/gallery-submit' }}" @if ($adminPreview ?? false) x-data x-on:submit.prevent @endif class="tw:grid tw:gap-3" id="gallery-form">
                    <x-modern.forms.input name="name" label="نام" :value="['invalid']" error="نام معتبر نیست." hint="نام را وارد کنید." required />
                    <x-modern.forms.select name="game" label="بازی" required><option value="1">بازی نمونه</option></x-modern.forms.select>
                    <x-modern.forms.textarea name="description" label="توضیحات" rows="3" :value="'<script>not executable</script>'" dir="auto" />
                    <x-modern.forms.checkbox name="acknowledge" label="تأیید می‌کنم." required />
                    <x-modern.forms.otp id="gallery-otp" />
                    <x-modern.feedback.countdown :expires-at="$expiresAt" />
                    <div class="tw:flex tw:flex-wrap tw:gap-2">
                        <x-modern.ui.button type="submit" name="accept" value="1">پذیرش</x-modern.ui.button>
                        <x-modern.ui.button type="submit" variant="secondary" name="accept" value="0">رد</x-modern.ui.button>
                    </div>
                </form>
                @include('modern.gallery.usage', ['groupId'=>'forms'])
        </x-modern.ui.card>
            <x-modern.ui.card id="records">
                <x-modern.ui.section-heading title="نمایش اطلاعات" />
                <x-modern.ui.identity :name="str_repeat('LongMixedName', 15)" description="نمونه فارسی و English" />
                <dl class="ui-key-grid"><x-modern.ui.key-value label="شناسه"><bdi>01ARZ3NDEKTSV4RRFFQ69G5FAV</bdi></x-modern.ui.key-value></dl>
                <x-modern.ui.table label="جدول نمونه">
                    <x-slot:head><tr><th scope="col">نام</th><th scope="col">وضعیت</th></tr></x-slot:head>
                    <tr><th scope="row">کاربر نمونه</th><td><x-modern.ui.badge tone="success">فعال</x-modern.ui.badge></td></tr>
                </x-modern.ui.table>
                <x-modern.ui.audit-entry actor="sample" :date="$date" title="تغییر نمونه">
                    <x-modern.ui.change-list :before="['limit'=>10,'private'=>'hidden']" :after="['limit'=>20,'private'=>'secret']" :labels="['limit'=>'سقف']" />
                </x-modern.ui.audit-entry>
                <x-modern.feedback.confirm-panel title="تأیید عملیات حساس" description="نمونه؛ هیچ تغییری در داده واقعی ایجاد نمی‌شود." />
                <x-modern.feedback.empty-state title="موردی وجود ندارد." description="نمونه وضعیت خالی." />
                <x-modern.navigation.pagination :paginator="$paginator" label="صفحه‌بندی نمونه" />
                @include('modern.gallery.usage', ['groupId'=>'records'])
        </x-modern.ui.card>
        </div>
        <x-modern.ui.card id="kit" class="tw:mt-4">
            <x-modern.ui.section-heading title="Atorit UI Kit — نمونه‌های مشترک" />
            <x-modern.ui.profile-hero title="تیم آریا" subtitle="ARYA · eFootball" cover-ratio="profile">
                <x-slot:actions><x-modern.ui.button data-ui-kit-open="gallery-membership" aria-haspopup="dialog" aria-controls="gallery-membership">عضویت نمونه</x-modern.ui.button></x-slot:actions>
            </x-modern.ui.profile-hero>
            <x-modern.ui.profile-hero id="gallery-compact-hero" variant="compact" title="Team_1" subtitle="کیف پول اختصاصی تیم" class="tw:mt-3">
                <x-modern.ui.badge tone="success">فعال</x-modern.ui.badge>
                <x-slot:actions><x-modern.ui.button variant="secondary" href="#kit">مشاهده تیم</x-modern.ui.button></x-slot:actions>
            </x-modern.ui.profile-hero>
            <x-modern.navigation.tabs class="tw:my-4" :items="[['label'=>'نمای کلی','href'=>'#kit','active'=>true],['label'=>'اعضا','href'=>'#kit-members'],['label'=>'مسابقات','href'=>'#kit-matches'],['label'=>'افتخارات','href'=>'#kit-medals']]" />
            <div class="tw:grid tw:gap-3 tw:sm:grid-cols-2 tw:lg:grid-cols-3">
                <x-modern.ui.stat-card label="رتبه" value="۱۲" icon="trophy" hint="در بازی نمونه" />
                <x-modern.ui.stat-card label="تعداد بازی" value="۲۴" icon="gamepad-2" />
                <x-modern.ui.wallet-card available="۴٬۵۰۰٬۰۰۰" reserved="۸۰۰٬۰۰۰">
                    <x-slot:actions><x-modern.ui.button variant="secondary" data-ui-kit-open="gallery-wallet" aria-haspopup="dialog" aria-controls="gallery-wallet">جزئیات نمونه</x-modern.ui.button></x-slot:actions>
                </x-modern.ui.wallet-card>
                <x-modern.ui.entity-card title="تیم پارس" subtitle="eFootball" href="#kit">
                    <x-slot:overlay><x-modern.ui.badge tone="success">عضویت آزاد</x-modern.ui.badge></x-slot:overlay>
                    <x-slot:actions><x-modern.ui.button variant="secondary" href="#kit">مشاهده</x-modern.ui.button></x-slot:actions>
                </x-modern.ui.entity-card>
                <x-modern.ui.match-card id="kit-matches" host="تیم آریا" guest="تیم پارس" host-score="۳" guest-score="۱" label="آخرین مسابقه" />
                <div id="kit-members"><x-modern.ui.member-card name="بازیکن نمونه" subtitle="کاپیتان"><x-modern.ui.badge>فعال</x-modern.ui.badge></x-modern.ui.member-card></div>
            </div>
            <div id="kit-medals" class="tw:grid tw:grid-cols-3 tw:gap-2 tw:my-4">
                <x-modern.ui.medal-card medal="gold" value="۲" label="طلا" />
                <x-modern.ui.medal-card medal="silver" value="۲" label="نقره" />
                <x-modern.ui.medal-card medal="bronze" value="۱" label="برنز" />
            </div>
            <x-modern.feedback.loading />
            <x-modern.feedback.notice tone="success">نمونه پیام موفقیت</x-modern.feedback.notice>
            <x-modern.feedback.dialog id="gallery-membership" title="عضویت نمونه" description="داده ساختگی؛ هیچ پرداختی انجام نمی‌شود." presentation="sheet">
                <x-modern.navigation.steps :items="['شرایط','تأیید','پرداخت']" :current="2" />
                <dl class="ui-key-grid"><x-modern.ui.key-value label="مبلغ">۲۵۰٬۰۰۰ تومان</x-modern.ui.key-value></dl>
                <x-slot:actions><x-modern.ui.button data-ui-kit-close>بازگشت</x-modern.ui.button></x-slot:actions>
            </x-modern.feedback.dialog>
            <x-modern.feedback.dialog id="gallery-wallet" title="جزئیات نمونه" presentation="drawer">
                <p>اطلاعات تراکنش ساختگی</p>
            </x-modern.feedback.dialog>
            <x-modern.ui.stat-grid label="نمونه آمار" :items="[['label'=>'برد','value'=>12,'icon'=>'trophy'],['label'=>'باخت','value'=>3],['label'=>'مساوی','value'=>null]]" />
            <x-modern.ui.journal id="gallery-journal" title="ژورنال نمونه" class="tw:my-4">
                <x-modern.ui.journal-entry author="تیم آریا" :date="$date" body="خبر آزمایشی تیم؛ این داده واقعی نیست." />
            </x-modern.ui.journal>
            <x-modern.navigation.grouped-sidebar id="gallery-grouped-menu" :groups="[['label'=>'مسابقات نمونه','items'=>[['label'=>'مسابقات','href'=>'#kit-matches','icon'=>'trophy','active'=>true]]],['label'=>'مالی نمونه','open'=>false,'items'=>[['label'=>'کیف پول نمونه','href'=>'#kit','icon'=>'wallet']]],['label'=>'تیم‌ها','items'=>[['label'=>'عضویت نمونه','href'=>'#kit-members','icon'=>'users','count'=>2]]]]" />
            @include('modern.gallery.usage', ['groupId'=>'kit'])
        </x-modern.ui.card>
        <x-modern.ui.card id="interactions" class="tw:mt-4">
            <x-modern.ui.section-heading title="تعاملات و ناوبری — C.1.2" />
            <x-modern.navigation.breadcrumb :items="[['label'=>'گالری','href'=>'#buttons'],['label'=>'تعاملات']]" />
            <div class="tw:grid tw:grid-cols-1 tw:min-w-0 tw:gap-4">
                @foreach (['segmented','underline','pill','buttons'] as $variant)
                    <div class="tw:min-w-0">
                        <p class="ui-muted"><bdi>{{ $variant }}</bdi></p>
                        <x-modern.navigation.tab-panels :id="'demo-'.$variant" :variant="$variant" :label="'نمونه '.$variant" :items="[['label'=>'نمای کلی','icon'=>'gamepad-2'],['label'=>'اعضا','icon'=>'users','count'=>3],['label'=>'افتخارات','icon'=>'trophy']]">
                            <x-slot:panel0>نمای کلی نمونه تیم</x-slot:panel0>
                            <x-slot:panel1>سه عضو نمونه</x-slot:panel1>
                            <x-slot:panel2>افتخارات نمونه تیم</x-slot:panel2>
                        </x-modern.navigation.tab-panels>
                    </div>
                @endforeach
                <div class="tw:flex tw:flex-wrap tw:gap-2">
                    @foreach (['sm'=>'کوچک','md'=>'متوسط','lg'=>'بزرگ','full'=>'تمام صفحه'] as $size=>$label)
                        <x-modern.ui.button variant="secondary" :data-ui-kit-open="'demo-modal-'.$size" aria-haspopup="dialog" :aria-controls="'demo-modal-'.$size">مودال {{ $label }}</x-modern.ui.button>
                        <x-modern.feedback.dialog :id="'demo-modal-'.$size" :title="'مودال '.$label" :size="$size" description="پیش‌نمایش تعاملی؛ بدون ذخیره داده">
                            <p>محتوای نمونه برای بررسی اندازه پنجره.</p>
                            <x-slot:actions><x-modern.ui.button data-ui-kit-close>تأیید نمونه</x-modern.ui.button></x-slot:actions>
                        </x-modern.feedback.dialog>
                    @endforeach
                </div>
                <div class="tw:grid tw:gap-3">
                    <x-modern.feedback.popover id="demo-actions" label="عملیات نمونه">
                        <x-modern.ui.button variant="ghost" href="#kit">مشاهده کارت‌ها</x-modern.ui.button>
                        <x-modern.ui.button variant="ghost" href="#forms">مشاهده فرم‌ها</x-modern.ui.button>
                    </x-modern.feedback.popover>
                    <x-modern.feedback.action-menu id="gallery-polish-actions" label="عملیات بیشتر">
                        <x-modern.ui.button variant="ghost" href="#forms">مشاهده فرم‌ها</x-modern.ui.button>
                        <x-modern.ui.button variant="secondary" data-ui-kit-open="gallery-responsive-dialog" aria-haspopup="dialog" aria-controls="gallery-responsive-dialog">تنظیمات نمونه</x-modern.ui.button>
                    </x-modern.feedback.action-menu>
                    <x-modern.feedback.dialog id="gallery-responsive-dialog" title="مودال واکنش‌گرا" presentation="responsive" size="md" :scroll-body="true" :track-dirty="true" :history="true" description="در موبایل از پایین صفحه باز می‌شود؛ داده‌ها آزمایشی هستند.">
                        <x-modern.forms.input name="preview_title" id="gallery-responsive-input" label="عنوان نمونه" />
                        <x-slot:actions><x-modern.ui.button data-ui-kit-close>بستن نمونه</x-modern.ui.button></x-slot:actions>
                    </x-modern.feedback.dialog>
                    <x-modern.feedback.tooltip id="demo-hint" label="راهنمای نمونه" text="راهنمای نمونه برای کنترل‌های آتوریت" />
                    <x-modern.feedback.disclosure title="اطلاعات بیشتر">محتوای بازشونده بدون وابستگی جاوااسکریپت.</x-modern.feedback.disclosure>
                </div>
            </div>
            @include('modern.gallery.usage', ['groupId'=>'interactions'])
        </x-modern.ui.card>
        <x-modern.ui.card id="data-components" class="tw:mt-4">
            <x-modern.ui.section-heading title="فرم‌ها و نمایش داده — C.1.3" />
            <div class="tw:grid tw:gap-4 tw:lg:grid-cols-2">
                <x-modern.ui.card>
                    <x-modern.ui.section-heading title="فرم چندمرحله‌ای نمونه" />
                    <form id="gallery-wizard-form" action="/gallery-submit" method="POST" enctype="multipart/form-data">
                    <x-modern.forms.wizard id="demo-wizard" :items="['اطلاعات','تأیید','پایان']" :optional-steps="[1]" :conditional-steps="[1]" :polished="true">
                        <x-slot:panel0><x-modern.forms.input name="demo_title" id="demo-wizard-title" label="عنوان نمونه" required /></x-slot:panel0>
                        <x-slot:panel1><x-modern.forms.switch name="demo_enabled" id="demo-switch" label="اعلان مسابقات" /><x-modern.forms.file-upload name="demo_file" id="demo-file" label="تصویر نمونه" accept="image/*" hint="انتخاب محلی؛ فایلی ارسال نمی‌شود." /></x-slot:panel1>
                        <x-slot:panel2><p>مرور اطلاعات؛ هیچ عملیات واقعی انجام نمی‌شود.</p></x-slot:panel2>
                        <x-slot:actions><x-modern.ui.button x-on:click="$dispatch('atorit-toast',{id:'demo-toast'})">پایان نمونه</x-modern.ui.button></x-slot:actions>
                    </x-modern.forms.wizard>
                    </form>
                    <x-modern.feedback.toast id="demo-toast" message="فرایند نمونه تکمیل شد." />
                </x-modern.ui.card>
                <x-modern.ui.card>
                    <x-modern.ui.section-heading title="وضعیت‌ها و تاریخچه" />
                    <x-modern.feedback.progress label="پیشرفت عضویت" :value="65" />
                    <div class="tw:my-4"><x-modern.feedback.skeleton :rows="3" /></div>
                    <x-modern.ui.avatar-group :items="[['name'=>'آریا'],['name'=>'پارس'],['name'=>'راد']]" />
                    <x-modern.ui.timeline class="tw:mt-4" :items="[['title'=>'ثبت تیم','date'=>'۱۴۰۵/۱۰/۰۱','icon'=>'check'],['title'=>'عضویت بازیکن','description'=>'نمونه رویداد','icon'=>'users']]" />
                </x-modern.ui.card>
                <x-modern.ui.series-chart id="demo-line-chart" title="روند موجودی نمونه" unit="هزار تومان" :points="[['label'=>'شنبه','value'=>120],['label'=>'یکشنبه','value'=>180],['label'=>'دوشنبه','value'=>160]]" />
                <x-modern.ui.series-chart id="demo-bar-chart" title="عملکرد ورزشی نمونه" type="bar" unit="امتیاز" :points="[['label'=>'آریا','value'=>3],['label'=>'پارس','value'=>2],['label'=>'راد','value'=>1]]" />
            </div>
            <x-modern.ui.data-table class="tw:mt-4" label="تراکنش‌های نمونه">
                <x-slot:toolbar><x-modern.forms.filter-bar action="#data-components" id="demo-filter" label="جستجوی نمونه" x-data x-on:submit.prevent>
                    <x-modern.forms.select name="demo_status" label="وضعیت"><option value="">همه</option><option value="paid">موفق</option></x-modern.forms.select>
                </x-modern.forms.filter-bar></x-slot:toolbar>
                <x-slot:head><tr><th scope="col">شرح</th><th scope="col">مبلغ</th><th scope="col">وضعیت</th><th scope="col">جزئیات</th></tr></x-slot:head>
                <tr><th scope="row">عضویت نمونه</th><td><bdi>۲۵۰٬۰۰۰</bdi></td><td><x-modern.ui.badge tone="success">موفق</x-modern.ui.badge></td><td><x-modern.ui.button variant="secondary" size="sm" data-ui-kit-open="gallery-record-detail" aria-haspopup="dialog" aria-controls="gallery-record-detail">جزئیات تراکنش نمونه</x-modern.ui.button></td></tr>
            </x-modern.ui.data-table>
            <x-modern.feedback.dialog id="gallery-record-detail" title="جزئیات تراکنش نمونه" presentation="drawer" size="md" :scroll-body="true">
                <dl class="ui-key-grid"><x-modern.ui.key-value label="مبلغ"><bdi>۲۵۰٬۰۰۰ تومان</bdi></x-modern.ui.key-value><x-modern.ui.key-value label="وضعیت">موفق</x-modern.ui.key-value></dl>
                <x-slot:actions><x-modern.ui.button data-ui-kit-close>بستن جزئیات</x-modern.ui.button></x-slot:actions>
            </x-modern.feedback.dialog>
            @include('modern.gallery.usage', ['groupId'=>'data-components'])
        </x-modern.ui.card>
            @include('modern.gallery.public-compositions')
            </div>
        </div>
    </x-modern.layouts.page>
</x-modern.layout>
