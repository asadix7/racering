<x-modern.ui.card id="public-compositions" class="tw:mt-4">
    <x-modern.ui.section-heading title="ترکیب‌بندی عمومی تیم‌ها" description="نمونه واقعی کامپوننت‌ها؛ داده آزمایشی و بدون عملیات شبکه" />
    <div class="ui-public-composition">
        <x-modern.ui.section-heading title="ویرایشگر مشترک تصویر" description="انتخاب، پیش‌نمایش و برش موضعی بدون ارسال شبکه" />
        <div class="ui-editor-media"><x-modern.forms.file-upload name="gallery-avatar" id="gallery-avatar" label="لوگوی نمونه" accept="image/jpeg,image/png,image/webp" ratio="1:1" :enhanced="true" :max-bytes="2097152" /><x-modern.forms.file-upload name="gallery-cover" id="gallery-cover" label="کاور نمونه" accept="image/jpeg,image/png,image/webp" ratio="3:1" :enhanced="true" :max-bytes="5242880" :min-width="600" :min-height="200" :max-width="6000" :max-height="6000" /></div>
        <div class="tw:flex tw:items-center tw:gap-4"><x-modern.ui.loading-indicator label="نمونه بارگذاری موضعی" /><x-modern.ui.loading-indicator mode="inline" label="نمونه بارگذاری دکمه" /></div>
        <x-modern.public.discovery-header title="تیم‌های آتوریت" description="نمونه ترکیب عنوان و فیلترهای عمومی">
            <x-slot:actions><span class="ui-discovery-current">همه تیم‌ها</span><x-modern.ui.button variant="quiet" size="sm" href="#public-compositions">رتبه‌بندی</x-modern.ui.button></x-slot:actions>
            <x-modern.public.discovery-filters action="#public-compositions" x-on:submit.prevent>
                <div class="ui-discovery-search"><x-modern.forms.input name="gallery-discovery-q" label="جستجوی تیم" placeholder="جستجوی تیم…" /><x-modern.ui.icon name="search" /></div>
                <x-modern.forms.select name="gallery-discovery-game" label="بازی"><option>همه بازی‌ها</option></x-modern.forms.select>
                <div class="ui-discovery-filter-actions"><x-modern.ui.button variant="secondary" size="md">جستجو</x-modern.ui.button></div>
            </x-modern.public.discovery-filters>
        </x-modern.public.discovery-header>
        <div class="tw:flex tw:flex-wrap tw:items-center tw:gap-2" data-gallery-button-sizes>
            <x-modern.ui.button size="sm" variant="secondary">کوچک</x-modern.ui.button>
            <x-modern.ui.button size="md" variant="quiet">کم‌تأکید</x-modern.ui.button>
            <x-modern.ui.button size="lg">اقدام اصلی</x-modern.ui.button>
            <x-modern.ui.button size="icon" variant="secondary" aria-label="اشتراک نمونه"><x-modern.ui.icon name="check" /></x-modern.ui.button>
        </div>
        <div class="ui-discovery-grid">
            @foreach(['آریا','پارس','Racing Team'] as $name)
                <x-modern.public.discovery-card :title="$name">
                    <x-slot:overlay><x-modern.ui.badge>عضویت آزاد</x-modern.ui.badge></x-slot:overlay>
                    <x-slot:identity>
                        <div class="ui-discovery-card-identity"><div class="ui-discovery-identity"><x-modern.ui.avatar :name="$name" size="md" /><div><h3><bdi>{{ $name }}</bdi></h3><span class="ui-muted">Warzone</span></div></div><x-modern.ui.follow-control :preview="true" :subject="$name" size="sm" idle-variant="quiet" presentation="heart" :count="12" /></div>
                    </x-slot:identity>
                    <div class="ui-discovery-card-meta"><span><x-modern.ui.icon name="users" /> ۵ عضو</span></div>
                    <x-slot:footer><x-modern.public.membership-price :amount="0" /><a class="ui-discovery-card-link" href="#public-compositions">مشاهده تیم <x-modern.ui.icon name="chevron-left" /></a></x-slot:footer>
                </x-modern.public.discovery-card>
            @endforeach
        </div>
        <x-modern.ui.profile-hero title="تیم آریا" subtitle="Warzone" cover-ratio="profile">
            <x-slot:actions><x-modern.ui.button size="md">عضویت</x-modern.ui.button><x-modern.ui.button size="sm" variant="quiet">دنبال کردن</x-modern.ui.button></x-slot:actions>
        </x-modern.ui.profile-hero>
        <x-modern.ui.stat-grid :items="[['label'=>'بازی','value'=>24],['label'=>'برد','value'=>16],['label'=>'امتیاز','value'=>51]]" />
        <div id="gallery-cinematic-profile" class="modern-shell modern-public modern-glass" data-theme="{{ $theme }}">
            <div data-public-width="hybrid">
                <div class="ui-public-team-profile ui-public-team-profile--immersive">
                    <x-modern.ui.profile-hero variant="immersive" summary-placement="overlay" title="تیم آریا" subtitle="Warzone" class="ui-public-profile-hero ui-team-cinematic-hero">
                        <p class="ui-profile-eyebrow"><span aria-hidden="true"></span> پروفایل رسمی تیم</p>
                        <div class="ui-public-profile-identity-meta"><x-modern.ui.badge>عضویت آزاد</x-modern.ui.badge></div>
                        <x-slot:actions>
                            <div class="ui-public-profile-membership"><x-modern.ui.button size="sm">عضویت</x-modern.ui.button></div>
                            <div class="ui-profile-social-actions"><x-modern.ui.button variant="quiet" size="sm">اشتراک‌گذاری</x-modern.ui.button></div>
                        </x-slot:actions>
                        <x-slot:summary><x-modern.ui.stat-grid class="ui-profile-scoreboard" label="آمار تیم نمونه" :items="[['label'=>'اعضا','value'=>12,'icon'=>'users'],['label'=>'بازی','value'=>24],['label'=>'برد','value'=>16],['label'=>'تساوی','value'=>3],['label'=>'باخت','value'=>5],['label'=>'امتیاز','value'=>51,'icon'=>'medal']]" /></x-slot:summary>
                    </x-modern.ui.profile-hero>
                </div>
            </div>
        </div>
        <x-modern.ui.card id="gallery-player-rows">
            <x-modern.ui.section-heading title="ردیف اعضای تیم" description="نمونه مشترک امتیاز بازی، نقش و پروفایل" />
            <ul class="ui-list">
                <x-modern.ui.player-row name="Shadow" username="shadow" :avatar="asset('assets/img/default.jpg')" role="مالک" :score="2480.0" profile-url="#gallery-player-rows" />
                <x-modern.ui.player-row name="Phoenix" username="phoenix" :avatar="asset('assets/img/default.jpg')" role="کاپیتان 1" :score="2150.5" />
                <x-modern.ui.player-row name="Ghost" username="ghost" :avatar="asset('assets/img/default.jpg')" role="عضو" />
            </ul>
        </x-modern.ui.card>
        <div id="gallery-pro-promo" class="modern-shell modern-public modern-glass" data-theme="{{ $theme }}" style="width:min(100%,17rem);margin-inline:auto">
            <x-modern.public.pro-upgrade-card :active="false" />
        </div>
        <div id="gallery-dynamic-loading" x-on:gallery:tab-error="tabLoading=false; tabError='خطای نمونه'" x-on:gallery:tab-ready="tabLoading=false; tabError=''" x-data="{ activeTab:'overview', tabLoading:false, tabError:'', selectTab(event) { event.preventDefault(); this.tabError=''; this.tabLoading=true; }, retryTab() { this.tabError=''; this.tabLoading=true; } }">
            <x-modern.ui.dynamic-tabs id="gallery-dynamic" url="/gallery" active="overview" :tabs="['overview'=>'معرفی','members'=>'اعضا']">
                <x-modern.ui.card><h3>محتوای نمونه</h3><p>نمایش پایدار محتوا هنگام بارگذاری تب دیگر.</p><button type="button" class="ui-button" data-variant="secondary">اقدام نمونه</button></x-modern.ui.card>
            </x-modern.ui.dynamic-tabs>
        </div>
        <x-modern.ui.card id="gallery-team-context">
            <x-modern.ui.section-heading title="انتخاب تیم و کارت زمینه‌ای" description="لینک‌های نمونه؛ بدون عملیات واقعی یا اطلاعات خصوصی" />
            <x-modern.team-panel.context-picker id="gallery-context-picker" selected="aria" all-href="#public-compositions" :items="[['value'=>'aria','label'=>'آریا','game'=>'Warzone','href'=>'#gallery-context-aria'],['value'=>'pars','label'=>'پارس','game'=>'Warzone','href'=>'#gallery-context-pars']]" />
            <div class="tw:grid tw:gap-3 tw:sm:grid-cols-2">
                <x-modern.team-panel.team-context-card id="gallery-context-aria" name="آریا" game="Warzone" role="مالک" :member-count="0" :selected="true" href="#gallery-context-aria" />
                <x-modern.team-panel.team-context-card id="gallery-context-pars" name="پارس" game="Warzone" href="#gallery-context-pars" />
            </div>
            <x-modern.feedback.empty-state title="هنوز تیمی انتخاب نشده است." />
        </x-modern.ui.card>
        @include('modern.gallery.usage', ['groupId'=>'public-compositions'])
        <div class="ui-compare-controls">
            <x-modern.forms.team-picker id="gallery-team-first" name="first" label="تیم اول" :items="[['value'=>'aria','label'=>'آریا','game'=>'Warzone'],['value'=>'pars','label'=>'پارس','game'=>'Warzone']]" />
            <x-modern.forms.team-picker id="gallery-team-second" name="second" label="تیم دوم" :items="[['value'=>'aria','label'=>'آریا','game'=>'Warzone'],['value'=>'pars','label'=>'پارس','game'=>'Warzone']]" />
            <x-modern.ui.button size="md" variant="secondary">مقایسه نمونه</x-modern.ui.button>
        </div>
        <x-modern.feedback.skeleton :rows="3" label="نمونه بارگذاری تیم‌ها" />
        <x-modern.feedback.empty-state title="هنوز نتیجه‌ای ثبت نشده است." description="نمونه وضعیت خالی صفحات عمومی" />
    </div>
</x-modern.ui.card>
