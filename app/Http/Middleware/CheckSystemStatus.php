<?php

namespace App\Http\Middleware;

use App\Models\Options;
use Closure;

class CheckSystemStatus
{
    public function handle($request, Closure $next)
    {
        // چک کردن وضعیت سیستم (مثلاً از تنظیمات یا پایگاه داده)
        $systemActive = Options::where('key', "deactivate_system")->first()->value ?? 0;
        // شما باید این را براساس وضعیت واقعی سیستم تنظیم کنید

        if ($systemActive) {
            // اگر سیستم غیرفعال باشد، می‌توانید مسیر‌ها را تغییر دهید یا خطای مناسبی نمایش دهید.
            return redirect()->route('dashboard')->withErrors(['error' => 'سیستم غیرفعال میباشد']);
        }

        return $next($request);
    }
}
