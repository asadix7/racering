# سیستم طراحی مدرن آتوریت — قرارداد اولیه

کامپوننت‌های anonymous Blade در resources/views/components/modern مستقل از Team و مدل‌های تجاری‌اند. خروجی HTML سمت سرور، Tailwind 4 با پیشوند tw: برای layout، CSS معنایی scoped برای primitives، Alpine فقط برای تعامل لازم. نه preflight سراسری، نه پکیج جدید. تمام کنترل‌های تعاملی هدف لمس حداقل 44px و focus قابل مشاهده دارند.

| کامپوننت | قرارداد |
|---|---|
| layouts.page | size=compact/default/wide، main و slot |
| layouts.page-header | title، description اختیاری، slot عملیات |
| ui.card | section و slot |
| ui.button | variant=primary/secondary/danger/ghost؛ href برای لینک داخلی معتبر یا type برای button؛ پیش‌فرض button |
| ui.badge | tone=neutral/success/warning/error؛ متن وضعیت الزامی |
| forms.field | id یکتا، label، hint، error، required؛ slot کنترل |
| forms.input / textarea / select | name، label، id اختیاری، hint/error/required؛ input و textarea value اسکالر؛ select options در slot؛ attribute bag برای constraints |
| feedback.alert | tone=info/success/warning/error؛ role مناسب |
| feedback.empty-state | title، description، slot اقدام |
| navigation.pagination | paginator، label؛ لینک‌های واقعی، prev/next، adapter قدیمی حفظ شده |

نمونه: `<x-modern.forms.input name="name" label="نام" :value="old('name')" :error="$errors->first('name')" required maxlength="255" />`

تم پیش‌فرض روشن، data-theme=dark فقط opt-in در layout. صفحات قبلی که هنوز رنگ‌های ثابت دارند dark-ready نیستند. فعال‌سازی سراسری بعد از مهاجرت و بررسی تضاد رنگ. نام‌های کاربری و شناسه‌ها در مصرف‌کننده با dir=ltr یا bdi، متن آزاد dir=auto. شناسه ورودی در فرم تکراری باید صریح و یکتا باشد. هیچ JavaScript برای submit پایه لازم نیست. لینک href فقط از route یا URL معتبر برنامه؛ عدم استفاده برای URL کنترل‌شده توسط کاربر بدون اعتبارسنجی.

گالری اجزای واقعی Blade در گام بعد، بدون route تولید عمومی؛ بررسی Chromium، صفحه‌کلید، 320/375/768/1280px و RTL/light/dark. اجزای پیچیده نظیر modal و OTP با نیاز واقعی و آزمون focus/escape ساخته شوند. این قرارداد اولیه است و نسخه نهایی طراحی برند نیست.

## افزوده‌های 05.3b

ui.section-heading، ui.status (labels/tones از مصرف‌کننده)، forms.checkbox، forms.otp (کد شش‌رقمی بدون value)، feedback.form-notices، feedback.countdown (ISO timestamp، صرفاً نمایشی و بدون تغییر اعتبار سرور)، feedback.confirm-panel، navigation.section-links (شناسه anchor محلی). جلوگیری ارسال دوباره POST فقط در modern-shell با حفظ submitter، reset در pageshow. اجزای فرم همچنان بدون JS کار می‌کنند. گالری و آزمون مرورگر در 05.3e.

## افزوده‌های 05.3c

ui.avatar (حرف اول، بدون تصویر/درخواست خارجی)، ui.identity (نام و توضیح)، ui.date-time (زمان معتبر ISO در datetime، نمایش میلادی YYYY/MM/DD HH:mm با bdi؛ تبدیل شمسی در بازبینی مشترک). ui-filter-grid و ui-feed-item الگوهای scoped. داده‌های عمومی فقط projection قبلی + نوع عضویت و وضعیت درخواست خود کاربر مجاز؛ تصاویر/هویت نویسنده و شرایط خصوصی منتشر نمی‌شوند.

## افزوده‌های 05.3d

ui.table (جدول معنایی با slot head، caption و ناحیه اسکرول قابل دسترسی)، ui.key-value (داخل dl)، ui.audit-entry (actor/date/title)، ui.change-list (قبل/بعد اسکالر، فقط کلیدهای مجاز labels، missing برای ارث‌بری). ui.date-time اکنون با پکیج موجود morilog/jalali تاریخ شمسی نمایش می‌دهد و datetime استاندارد ISO را حفظ می‌کند. بدون وابستگی جدید. جزئیات کاپیتان‌ها به‌صورت ساختاریافته با شناسه کاربر و برچسب مجوز، بدون JSON خام.

## گالری و قرارداد مرورگر (05.3e)

گالری واقعی Blade در tests/Fixtures/modern/component-gallery.blade.php، export فقط CLI با safety gate دیتابیس تست، بدون route عمومی. Full CI در Surface بعد از build واقعی مدرن خروجی HTML روشن/تیره را رندر می‌کند؛ Chromium در 320/375/768/1280، عدم overflow کلی، اسکرول محلی جدول، خطای فرم و ARIA، OTP، escaping، focus و submitter را بررسی می‌کند. تصاویر 8 حالت در artifact surface/modern-gallery. بدون پکیج جدید. گالری اجزای مشترک است نه تأیید عملیاتی تمام صفحات تیم؛ dark عمومی فعال نشده.

## C.0 — زیرساخت ابزارهای بصری آتوریت

Lucide 1.96.0 (ISC) و Chart.js 4.5.1 (MIT) فقط در manifest و lock مستقل modern-ui با نسخه دقیق اضافه شده‌اند. ماژول atorit-icons.js صادرات انتخابی دارد؛ استفاده از registry کامل ممنوع. atorit-charts.js تنها هنگام فراخوانی، Chart.js را به‌صورت dynamic import دریافت می‌کند؛ مصرف‌کننده مسئول destroy در حذف fragment، متن جایگزین و داده جدولی قابل دسترس است. از CDN استفاده نمی‌شود. Preline صرفاً مرجع الگوی طراحی است، نه وابستگی یا runtime؛ هر الگوی اقتباسی باید با مجوز و RTL بازبینی شود.

مقادیر برند از public-layout.css: زمینه تاریک #0A0B0D، سطح #18191C، متن #F7F7F7، برند #F10039؛ روشن #FFFFFF / #FAFAFA / #181D27؛ شعاع کارت 12px، هدف لمسی 44px. فونت فعلی AtoritPublic از فایل‌های Regular/Bold یکان‌بخ است؛ تغییر به نسخه متغیر در C.1 تنها پس از بررسی فایل‌های واقعی. پوسته عمومی و داشبورد هنوز tokenهای متفاوت دارند. مراجع: tournaments.scss، components/tournament-card.blade.php، profile/profile.scss و frontend/layouts/tournament.blade.php. حفظ Tailwind prefix tw:، Alpine و Blade؛ بدون بازگشت به Bootstrap/jQuery. مراحل بعد: کامپوننت مشترک و گالری RTL/light/dark، بازبینی نمونه با کارفرما، سپس صفحات عملیاتی. هیچ صفحه یا پوسته عملیاتی در C.0 تغییر نمی‌کند.

## C.1 — Atorit UI Kit

اجزای opt-in جدید در modern/ui و modern/feedback و modern/navigation: icon (نام محدود و SVG محلی Lucide)، stat-card، wallet-card، entity-card (تیم/مسابقه/موجودیت با slot)، profile-hero، member-card، match-card، medal-card، tabs (لینک‌های واقعی و aria-current، نه tab جعلی)، steps (نمایش مرحله؛ کنترل flow در مصرف‌کننده)، dialog (native showModal، sheet موبایل و drawer، Escape، focus return، دکمه بستن)، loading و notice. داده اسکالر فرمت‌شده و slot، بدون وابستگی به مدل Team، query، route یا business rules. مسیر و تصویر را مصرف‌کننده فقط از منبع معتبر برنامه فراهم می‌کند. کنترل مالی، تأیید سمت سرور و فرم POST/CSRF همچنان وظیفه مصرف‌کننده است. Dialog برای عملیات کوتاه؛ جریان چندمرحله‌ای طولانی در صفحه واقعی. هیچ فرم مالی یا داده واقعی در گالری نیست.

CSS در ui-kit.css فقط کلاس‌های جدید داخل modern-shell؛ توکن‌های موجود حفظ شده‌اند. JS در ui-kit.js رویدادهای اختصاصی data-ui-kit-open/close و lazy Lucide با allowlist و MutationObserver برای fragment؛ هیچ کتابخانه جدید یا تغییر قالب عملیاتی. گالری واقعی و تست Chromium برای RTL، 8 حالت، باز/بسته، focus و آیکون افزوده شد؛ نتیجه اجرای جدید هنوز باید تأیید شود. Chart.js adapter از C.0 موجود است و نمودار واقعی در اولین مصرف مالی/ورزشی توسعه می‌یابد. تأیید بصری نمونه کارت و پروفایل توسط کارفرما و تطبیق رندر زنده همچنان باز است.

## گالری مدیریتی

مسیر GET `/admin/ui-kit` فقط برای مدیر کل فعال است؛ داده‌ها مصنوعی، پاسخ private/no-store و فرم نمونه بدون مقصد عملیاتی است. گالری Blade مشترک با fixture مرورگر و انتخاب تم از query استفاده می‌شود. استقرار و تأیید بصری جداگانه بررسی شوند.

## C.1.1 — Atorit Glass

پوسته انتخابی `appearance="glass"` در layout مشترک؛ فقط گالری مدیریتی و fixture مرورگر فعال می‌کنند. CSS مستقل `glass-theme.css` با selector محدود `.modern-shell.modern-glass`؛ ظاهر پیش‌فرض و public بدون تغییر قرارداد. توکن‌های روشن #F0F2F7 / #181D27 / #CE0035 و تاریک #0A0B0D / #F7F7F7 / #FF6688، شعاع ۱۲/۲۲، blur ۱۶ فقط روی کارت غیرتودرتو، زمان انتقال ۱۸۰ms؛ فونت محلی یکان‌بخ، fallback و حالت کاهش حرکت/شفافیت. رنگ قرمز اصلی برند #F10039 مرجع است و رنگ دکمه برای تضاد متن تنظیم شده. چهار فاز C.1.1 بصری، C.1.2 تعامل، C.1.3 فرم و داده، C.1.4 گالری و کیفیت. آزمون مرورگر موجود با قرارداد جدید گسترش یافت؛ نتیجه CI و پذیرش بصری هنوز باز است.

## C.1.2 — تعاملات و ناوبری

- navigation.tabs: variant اختیاری segmented/underline/pill/buttons؛ icon/count اختیاری، همان لینک واقعی.
- navigation.tab-panels: id یکتا، items با label/icon/count، slot های panel0، panel1 و ...؛ تب واقعی Alpine با RTL، ArrowLeft/Right، Home/End، aria-selected و roving tabindex. داده و کنترل مجوز در مصرف‌کننده.
- feedback.dialog: size اختیاری sm/md/lg/full؛ presentation قبلی modal/sheet/drawer، full برای modal؛ حفظ showModal، Escape و focus return. عملیات مالی در فرم سرور، نه در کامپوننت.
- feedback.popover: disclosure تعاملی برای منوی عملیات و محتوای تکمیلی (نه ARIA menu)، Escape/outside؛ feedback.tooltip: متن راهنما با focus/hover؛ feedback.disclosure: details/summary؛ navigation.breadcrumb: لینک‌ها و aria-current.
- CSS مستقل interactive-components.css، بدون وابستگی جدید. گالری نمونه هر چهار variant و اندازه، تست مرورگر گسترش یافته؛ نتیجه CI و پذیرش بصری باز است.

## C.1.3 — فرم و نمایش داده

اجزای جدید opt-in: forms.switch (checkbox بومی؛ مقدار خاموش در فرم ارسال نمی‌شود)، file-upload (انتخاب محلی، کنترل نوع/اندازه و ذخیره در سرور)، filter-bar (GET و action معتبر)، wizard (slot panel0… و actions، اعتبارسنجی بومی مرحله، حفظ مقادیر، فرم و مجوز در مصرف‌کننده)؛ feedback.skeleton/progress/toast (اعلان بدون حذف خودکار؛ event atorit-toast با detail.id، متن ثابت Blade)؛ ui.timeline/avatar-group/data-table/series-chart. جدول پیشرفته از table/pagination موجود استفاده می‌کند و فیلتر/مرتب‌سازی در سرور است. series-chart فقط line/bar، حداکثر ۱۲۰ نقطه label/value معتبر، lazy Chart.js، destroy هنگام حذف fragment و جدول HTML مستقل؛ داده نمونه صرفاً در گالری. CSS مستقل data-components.css و Alpine ثبت‌شده در data-components.js. کارت‌های کیف پول/ورزشی/پروفایل C.1 حفظ شده و در صفحات واقعی مصرف می‌شوند. تست مرورگر گسترش یافته؛ CI و پذیرش بصری باز است.

## C.1.4 — گالری حرفه‌ای

گالری مدیریتی و fixture CLI یک Blade مشترک دارند. دسته‌بندی و قرارداد مصرف از App\\Support\\UiKitCatalog؛ هفت گروه و نمونه‌های کد escaped با clipboard API در HTTPS و fallback انتخاب دستی. جستجو فهرست را فیلتر می‌کند و پیش‌نمایش‌ها را از DOM حذف نمی‌کند. توکن‌های واقعی CSS، تایپوگرافی و مقیاس‌ها در ابتدای گالری. CSS مستقل gallery-showcase.css؛ هیچ تغییر پوسته عملیاتی یا مجوز. برای پذیرش: Full Surface در ۸ ترکیب، مرور واقعی روشن/تاریک و صفحه‌کلید، تست clipboard، نبود overflow و خطای console/network. پوشش خودکار توسعه یافته ولی اجرای Full Surface و تأیید بصری هنوز باز است. پس از تأیید، C.2 با همین اجزا آغاز شود.

### اصلاح رندر Blade

در تگ کامپوننت Blade، binding سمت Alpine باید با `::` یا `x-bind:` نوشته شود؛ `:` برای PHP است. تست Feature رندر واقعی گالری، مستقل از مرورگر شبانه، اضافه شد تا خطای runtime پیش از ادغام شناسایی شود.

## C.1.5 — Liquid Glass Polish

سه سطح مشترک data-glass=light/medium/dense در appearance=glass: روشن ۳۰/۵۶/۹۴ درصد، تاریک ۱۵/۵۸/۹۴ درصد؛ blur پایه ۲۴ و شناور ۳۶ و backdrop مودال ۱۶ پیکسل. انعکاس ظریف، حاشیه نیمه‌شفاف، تب کپسولی و سطح خواناتر فرم/نمودار/مودال. opacity کل محتوا تغییر نمی‌کند. fallback مات و کاهش شفافیت حفظ شده؛ CI و پذیرش بصری باز است.

## C.1.6 — Motion & Micro-interactions

توکن‌های ۱۲۰/۱۸۰/۲۵۰/۲۸۰/۳۲۰ms، انیمیشن ورود modal/sheet/drawer و خروج fade با حفظ native dialog، حرکت indicator تب segmented با Alpine و ResizeObserver، انتقال ورود پنل و wizard، popover/tooltip/toast، hover کارت، disclosure و shimmer. بدون وابستگی جدید؛ حرکت فقط در appearance=glass و reduced-motion رعایت می‌شود. بستن با Escape و focus return حفظ شده؛ native form method=dialog بدون تأخیر بسته می‌شود. تست مرورگر گسترش یافته؛ CI و پذیرش بصری باز است.

## C.1.7 — Async navigation

قابلیت opt-in `x-modern.layouts.async-page` و `:async="true"` برای tabs. فقط مسیرهای GET مجاز همان تیم، Fetch با قرارداد X-Async-Fragment و sanitize موجود، لغو پاسخ قدیمی، تاریخچه مرورگر، skeleton و خطای قابل بازیابی، حفظ مجوز سرور و فرم POST بومی. سه صفحه مالی فعال؛ سایر صفحات بدون تغییر. تست مرورگر و feature اضافه شده؛ پذیرش باز.

### Profile Hero — نسخه فشرده

`variant="compact"` برای صفحات عملیاتی (بدون کاور و همپوشانی آواتار)، پیش‌فرض `cover` برای پروفایل کامل حفظ شده است. عنوان با bdi مستقل و تراز منطقی start، فاصله و اندازه متناسب با موبایل، سطح شیشه‌ای موجود بدون تغییر توکن. داشبورد کیف پول و نمونه گالری به‌روزرسانی شدند؛ تست رندر و هندسه مرورگر در دو تم اضافه شد. پذیرش واقعی باز است.

### C.1.8a — پوسته و داشبورد تیم‌ها

team-panel.layout از appearance=glass، تب segmented مشترک، برند فشرده و انتخاب تم query استفاده می‌کند. داشبورد از stat-card، compact profile-hero، member-card، status، empty-state، pagination و dialog راهنما استفاده می‌کند. قرارداد realtime بدون تغییر؛ انتخاب تم در لینک‌های داشبورد و ناوبری مشترک حفظ می‌شود. ناوبری fragment بین صفحات عملیاتی و مالی و بازطراحی جزئی فرم‌ها در بسته‌های بعدی. تست Feature و پذیرش بصری باز.

### C.1.8b — فرم‌ها و عضویت

فرم ایجاد/ویرایش با دو بخش هویت و معرفی، file-upload و compact profile-hero. عضویت با segmented navigation، pill anchor navigation، stat-card، member-card، disclosure و native dialog تأیید. فرم‌های حساس به همان endpoint و روش POST ارسال می‌شوند؛ هیچ تغییر دامنه یا مجوز. برای حفظ دسترسی به خطاهای اعتبارسنجی، فرم ایجاد/ویرایش تک‌صفحه‌ای باقی مانده است. CI و پذیرش باز.

### C.1.8c — نقش‌ها و انتقال

استفاده از profile-hero compact، cards، disclosure، badges، steps، select، confirm-panel، dialog و OTP/countdown در مدیریت کاپیتان و انتقال‌ها. مجوز مالی جدا و بدون تغییر default، وضعیت مرحله براساس داده واقعی، ارسال فرم بومی و تأیید سمت سرور حفظ شده است. CI و پذیرش بصری باز.

### C.1.8d — محتوا و یکپارچگی مالی

پوسته team-panel.layout برای صفحات مالی از طریق opt-in در async-page، با حفظ fragment contract و ناوبری پویا داخل کیف پول. مدیریت محتوا با compact hero، کارت، pill navigation، member-card و مودال حذف؛ عملیات مسابقه از match-card و ورودی‌های مشترک استفاده می‌کند. تم در لینک بازگشت مالی و سربرگ حفظ می‌شود. ناوبری بین پنل عملیاتی و مالی و POST بومی باقی است تا چرخه Pusher و مجوزها بدون ریسک تغییر کنند؛ حفظ تم پس از همه redirectها و ناوبری سراسری هنوز باز است. CI و پذیرش بصری باز.

### C.1.9a — ناوبری پویا و تم

`async-region` و `async-fragment` قرارداد مشترک برای shell ثابت و محتوای Blade. مسیرهای GET مجاز به شکل exact یا __segment__ در allowlist تعریف می‌شوند. هدر X-Async-Fragment پس از کنترل مجوز و private/no-store؛ قرارداد X-Team-Fragment حفظ شده است. تم محلی panel با localStorage، query و تغییر فوری؛ فرم POST بومی باقی است. رویدادهای navigation:before/after برای توقف/نصب مجدد team-live؛ countdown روی محتوای جدید کار می‌کند. تست feature و مرورگر اضافه شده، پذیرش باز. صفحات عمومی و legacy بدون تغییر.

### C.1.9b — ارسال فرم ناهمگام

Opt-in با data-async-form و پاسخ JSON negotiated توسط X-Async-Form؛ Laravel validation 422 در همان فرم، حفظ FormData/submitter و CSRF، اعلان مشترک، بازخوانی GET مجاز پس از موفقیت. فرم مالی، OTP و نتیجه مسابقه native باقی است. خطای نامعلوم write هرگز خودکار retry نمی‌شود. به‌روزرسانی region (نه patch مستقل هر کارت)، بدون reload؛ CI و پذیرش باز.

### C.1.9c — هماهنگی بلادرنگ و ظرافت تعاملات

`fragment-patch` برای جزیره‌های read-only دارای data-async-key و هویت پایدار؛ فرم، مودال و Alpine state هرگز به عنوان جزیره حفظ نمی‌شوند. پاسخ تازه سرور منبع حقیقت است. `live-invalidation` تجمیع رویدادها، توقف هنگام فرم و مودال، صفحه عضویت و reconnect؛ داشبورد قرارداد X-Team-Fragment موجود را حفظ می‌کند. پاسخ قدیمی داشبورد پس از invalidation یا لغو دور انداخته می‌شود. حرکت کوتاه و reduced-motion، toast و حفظ اسکرول در بازخوانی هم‌زمینه. CI و پذیرش باز؛ به‌روزرسانی مستقیم مالی/OTP انجام نمی‌شود.

## وضعیت ادغام 2026-12-27

C.1.9a–c در #139–#141 ادغام شدند؛ هر دو CI روی head هر PR موفق. توضیحات «CI باز» در بخش‌های قبلی سابقه تاریخی است. قرارداد فعلی: ناوبری GET مجاز، POST opt-in و JSON، بازخوانی سرور و حفظ جزیره‌های read-only؛ بلادرنگ داشبورد و عضویت. فرم مالی، OTP و نتیجه مسابقه native باقی است. C.1.9d هنوز باز: تأیید مرورگر واقعی، عدم تداخل درخواست، امنیت، کارایی، موبایل و پذیرش کارفرما. فهرست مسیرها و backlog در [نقشه UI](../testing/trello-1-package-c-ui.md).

## W.1 — قرارداد ویزارد مشترک

از همان `forms.wizard` موجود استفاده شود. `id` یکتا، `items` آرایه عنوان مراحل، `panel0…` محتوای مراحل، `actions` عملیات نهایی، `initial-step` اندیس صفرمبنا، `optional-steps` آرایه اندیس مراحل اختیاری (به‌جز آخر). مصرف‌کننده مالک فرم، route و CSRF است؛ یک wizard در هر فرم، بدون فرم تو در تو. دکمه ارسال واقعی فقط در actions. اختیاری بودن به معنی بی‌نیازی از فیلد required است، نه حذف داده یا عبور از اعتبارسنجی. همه ورودی‌ها در DOM باقی می‌مانند؛ پنهان شدن مرحله به معنی disabled نیست. بدون Alpine همه مراحل و عملیات نهایی نمایش داده می‌شوند. اعتبارسنجی native و سرور همچنان الزامی است؛ رویداد داخلی atorit:form-errors پس از رندر خطای async، مرحله دارای نخستین خطا را آشکار می‌کند. هیچ وابستگی به Team، ذخیره پیش‌نویس یا تغییر API ندارد. فرم تیم در W.2 متصل می‌شود. تست gallery در CI Surface؛ پذیرش واقعی و پولیش W.3 جداگانه.

## W.3 — ظاهر اختیاری ویزارد

`polished=true` ظاهر مرحله‌ای با نوار پیشرفت و نشان تکمیل، انیمیشن کوتاه با رعایت reduced-motion و footer مستقل فعال می‌کند. slot اختیاری `leading` برای لغو/بازگشت امن در تمام مراحل است. در فرم ایجاد تیم فعال شده؛ فرم ویرایش، route، قرارداد ارسال و اعتبارسنجی سرور تغییری ندارد. گالری صرفاً fixture رگرسیون برای هر دو تم و پنج عرض است. پذیرش بصری/عملیاتی منوط به اجرای CI و بازبینی واقعی مرورگر است.
