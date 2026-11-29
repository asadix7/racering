<?php

namespace App\Services;

use App\Models\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AntiSpamService
{
    private const DEFAULTS = [
        'comments' => ['max' => 5, 'decay' => 600, 'duplicate' => true],
        'posts' => ['max' => 5, 'decay' => 600, 'duplicate' => true],
        'messages' => ['minute_max' => 20, 'hour_max' => 100, 'decay' => 900, 'duplicate' => true],
        'follows' => ['max' => 30, 'decay' => 600, 'duplicate' => true],
        'block_minutes' => 15,
    ];

    public function check(string $action, Request $request, ?string $fingerprint = null): array
    {
        if ($request->user()?->isSuperAdmin()) return ['ok' => true];

        $settings = $this->settings($action);
        $user = $request->user();
        $identity = $user ? 'user:' . $user->getAuthIdentifier() : 'guest';
        $ip = 'ip:' . $request->ip();
        $base = 'anti-spam:' . $action . ':' . $identity . ':' . $ip;

        if (Cache::has($base . ':blocked')) {
            return $this->blocked($action, (int) Cache::get($base . ':blocked'));
        }

        foreach ([$identity, $ip] as $subject) {
            $key = 'anti-spam:' . $action . ':' . $subject;
            if (RateLimiter::tooManyAttempts($key, $settings['max'])) {
                $retryAfter = RateLimiter::availableIn($key);
                $minutes = max(1, (int) $this->value('antiSpamBlockMinutes', self::DEFAULTS['block_minutes']));
                Cache::put($base . ':blocked', $minutes * 60, $minutes * 60);
                Log::warning('Anti-spam request blocked', ['action' => $action, 'user_id' => optional($user)->id, 'ip' => $request->ip()]);
                return $this->blocked($action, max($minutes * 60, $retryAfter));
            }
            RateLimiter::hit($key, $settings['decay']);
        }

        if ($settings['duplicate'] && $fingerprint) {
            $duplicateKey = $base . ':duplicate:' . sha1($fingerprint);
            if (Cache::has($duplicateKey)) {
                return $this->blocked($action, (int) $settings['decay']);
            }
            Cache::put($duplicateKey, true, $settings['decay']);
        }

        return ['ok' => true];
    }

    public function checkMessage(Request $request, ?string $fingerprint = null): array
    {
        $settings = $this->settings('messages');
        $result = $this->check('messages', $request, $fingerprint);
        if (!$result['ok'] || $request->user()?->isSuperAdmin()) return $result;

        $user = $request->user();
        $ip = $request->ip();
        foreach ([
            'user:' . optional($user)->id . ':minute' => 60,
            'user:' . optional($user)->id . ':hour' => 3600,
            'ip:' . $ip . ':minute' => 60,
            'ip:' . $ip . ':hour' => 3600,
        ] as $suffix => $ttl) {
            $key = 'anti-spam:messages:' . $suffix;
            $limit = Str::endsWith($suffix, ':hour') ? $settings['hour_max'] : $settings['max'];
            if (RateLimiter::tooManyAttempts($key, $limit)) return $this->blocked('messages', max($ttl, RateLimiter::availableIn($key)));
            RateLimiter::hit($key, $ttl);
        }
        return ['ok' => true];
    }

    private function settings(string $action): array
    {
        $defaults = self::DEFAULTS[$action] ?? self::DEFAULTS['comments'];
        return [
            'max' => (int) $this->value('antiSpam' . ucfirst($action) . 'Max', $defaults['max'] ?? $defaults['minute_max']),
            'decay' => (int) $this->value('antiSpam' . ucfirst($action) . 'Decay', $defaults['decay']),
            'duplicate' => filter_var($this->value('antiSpam' . ucfirst($action) . 'Duplicate', $defaults['duplicate']), FILTER_VALIDATE_BOOLEAN),
            'minute_max' => (int) $this->value('antiSpamMessagesMinuteMax', $defaults['minute_max'] ?? 20),
            'hour_max' => (int) $this->value('antiSpamMessagesHourMax', $defaults['hour_max'] ?? 100),
        ];
    }

    private function value(string $key, $default)
    {
        $value = optional(Options::firstWhere('key', $key))->value;
        return $value === null || $value === '' ? $default : $value;
    }

    private function blocked(string $action, int $seconds): array
    {
        return ['ok' => false, 'msg' => 'به دلیل فعالیت زیاد، ارسال این درخواست موقتاً محدود شده است', 'retry_after' => max(1, $seconds), 'spam_action' => $action];
    }
}
