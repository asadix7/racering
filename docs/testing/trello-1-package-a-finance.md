# Package A — operational team finance

> وضعیت جاری 2026-12-26: این بسته در main ادغام شده است. متن زیر سوابق تدریجی پیاده‌سازی است؛ مواردی که در commits بعدی رفع شده‌اند دیگر مانع توسعه اصلی نیستند. وضعیت معتبر، شواهد CI و شکاف‌های تأییدنشده در [checkpoint](trello-1-current-status.md) ثبت شده‌اند. UI و پذیرش عملیاتی در [C/D](trello-1-package-c-ui.md) باقی است.

User-directed production-first runtime: removed environment-only restrictions from team finance, membership and competition domain services, match operation routes/controller, and dissolution clearance. Existing authorization, transaction boundaries, quote validation, wallet restrictions and unresolved settlement guards remain. Paid membership expiration scheduled every ten minutes. No test bootstrap or database isolation changes.

This is not full package completion: secure finance HTTP entrypoints, team payment origin, gateway shortfall, final fee settlement and prize payout still need implementation. No production deployment or real transactions performed. Full CI is deferred until the package is complete per user instruction. Normal automatic targeted CI may run.
