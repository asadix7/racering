# CI — اجرای انتخابی بر اساس دامنه تغییر

## سیاست جدید

اجرای پیش‌فرض push در main، feature و fix و اجرای pull request اکنون targeted است. ابتدا یک job سبک فایل‌های تغییرکرده را بررسی می‌کند، مجموعه‌های لازم را انتخاب می‌کند و علت انتخاب را در خلاصه اجرا می‌نویسد. این job تست مستقل قواعد انتخاب را نیز اجرا می‌کند. فایل‌های مستندات معمولی نیازی به ساخت Docker ندارند.

| نوع تغییر | بررسی پیش‌فرض |
| --- | --- |
| تست مستقل | همان کلاس در مجموعه مرتبط |
| وضعیت مسابقات | Feature مرتبط + TournamentEngine |
| انتساب مالی | Featureهای مالی + LedgerScenario |
| زمان‌بند | تست زمان‌بند + قراردادهای ایستا |
| بازی/تیم | تست‌های مرتبط + وابستگی‌های مسابقات؛ اگر تست مشخص نباشد مجموعه بک‌اند |
| مسیرها، پیکربندی، Provider، Middleware، مدل/کد مشترک یا ناشناخته | بک‌اند، schema و Surface گسترده‌تر |
| مهاجرت یا seed | بک‌اند و schema |
| تغییر قالب | کامپایل Blade و Feature/Surface مرتبط؛ قالب مشترک/ناشناخته route matrix |
| CSS/JS/assets | ساخت Webpack و بررسی CSS |
| lockfile/زیرساخت CI | بررسی متناسب با تغییر؛ تغییر زیرساخت PHP/CI سطح standard |
| خروجی مرجع | تست تولیدکننده خروجی مربوط؛ route/page matrix فقط هنگام نیاز |
| مرورگر و KnownBugs | شبانه یا درخواست صریح، مگر audit وابستگی مرورگر |

در push شاخه‌های توسعه، تغییرهای انباشته از merge-base با main بررسی می‌شوند تا لغو اجرای قبلی باعث حذف پوشش تغییرات نشود. در PR، اختلاف base با merge commit آزمایشی؛ در push main، اختلاف before با HEAD. اگر مبنای مقایسه در دسترس نباشد، standard جایگزین می‌شود. در manual targeted روی main، اختلاف آخرین کامیت با والد اول بررسی می‌شود.

انتخاب کلاس‌ها در محدوده testsuite و با filter و fail-on-empty-test-suite انجام می‌شود. نبود کلاس شناخته‌شده یا حذف فایل تست باعث اجرای کل مجموعه آن می‌شود. دیتابیس مستقل برای هر مجموعه انتخابی حفظ شده است. در حالت targeted فایل PHP کاربردی تغییرکرده lint می‌شود؛ تحلیل سراسری PHPStan و buildهای نامرتبط به standard/full منتقل شده‌اند. تغییرات ناشناخته بی‌صدا رد نمی‌شوند. این نگاشت باید همراه توسعه ماژول جدید به‌روز شود؛ تضمین پوشش کامل وابستگی‌های پویا نیست.

## درخواست اجرای گسترده

- پیش‌فرض: targeted؛ در اجرای دستی هم پیش‌فرض است.
- `[ci quick]`: رفتار quick قبلی (تمام business + schema + quality + frontend).
- `[ci standard]` یا `[ci baseline]`: quick + Surface + audit.
- `[ci journeys]`: standard + مسیرهای مرورگر ضروری.
- `[ci full]` یا `[ci browser]`: همه مجموعه‌ها، مرورگر کامل و گزارش KnownBugs.
- اجرای شبانه: هر روز 03:00 تهران، full بدون تغییر. گردش‌کار از default branch مخزن اجرا می‌شود.
- پیش از انتشار حساس (خصوصاً پرداخت و مهاجرت)، full را صریحاً درخواست کنید.

هیچ تستی حذف یا غیرفعال نشده است. موارد اجرا نشده پاس محسوب نمی‌شوند. KnownBugs طبق سیاست قبلی گزارش‌محور است. سرعت واقعی به صف runner، cache و دامنه تغییر وابسته است. پیش از ادغام اصلاح CI باید اجرای standard و قواعد selector تأیید شوند؛ اجرای انتخابی واقعی و اجرای شبانه پس از تغییر نیز باید بررسی شوند.

## PHP environment performance

The shared test action restores an optional installed-vendor archive keyed by the exact PHP image ID, platform, Composer manifest and lock. There is no prefix fallback for installed dependencies; Composer install still verifies the lock/platform and regenerates project autoload files. Only the backend job publishes the archive. Existing download-cache and image-layer caches remain. Never cache production dependencies or credentials.

The backend selector migrates and seeds the disposable MySQL once, checks the schema first when selected, and uses an ephemeral SQL dump including DROP/CREATE DATABASE to reset between selected business suites. A single suite needs no dump. Each suite retains its own PHP process and JUnit output. The snapshot is created fresh within the job and never uploaded or cached. Fail closed if migrate, dump or restore fails; do not run later suites against contaminated data. Failed tests still allow subsequent isolated suites to run. The separate quality/nightly environments retain their own fresh migrations.

Backend logs report migration, dump, restore and suite/container durations. Compare cold-cache and exact-cache-hit runs at the same test selection before claiming a speedup. Test selection, known-bug separation and nightly coverage are unchanged. Existing Blade/lint deduplication remains in the selector.
