<?php

namespace App\Services;

use App\Models\PushSubscription;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Sends browser Web Push messages. Never throws: push is best-effort and must
 * not break the request that triggered it.
 */
class WebPushService
{
    public static function enabled(): bool
    {
        return class_exists(\Minishlink\WebPush\WebPush::class)
            && config('services.webpush.public_key')
            && config('services.webpush.private_key');
    }

    public static function sendToUser($userId, string $title, string $body, ?string $url = null, ?string $tag = null): void
    {
        try {
            if (!self::enabled()) {
                return;
            }
            $subs = PushSubscription::where('user_id', $userId)->get();
            if ($subs->isEmpty()) {
                return;
            }

            $webPush = new \Minishlink\WebPush\WebPush([
                'VAPID' => [
                    'subject'    => config('services.webpush.subject'),
                    'publicKey'  => config('services.webpush.public_key'),
                    'privateKey' => config('services.webpush.private_key'),
                ],
            ], ['TTL' => 86400, 'urgency' => 'normal'], 5);

            $payload = json_encode([
                'title' => Str::limit($title, 80, '…'),
                'body'  => Str::limit($body, 180, '…'),
                'url'   => $url ?: url('/'),
                'tag'   => $tag,
            ], JSON_UNESCAPED_UNICODE);

            foreach ($subs as $sub) {
                $webPush->queueNotification(
                    \Minishlink\WebPush\Subscription::create([
                        'endpoint'        => $sub->endpoint,
                        'publicKey'       => $sub->p256dh,
                        'authToken'       => $sub->auth,
                        'contentEncoding' => $sub->content_encoding ?: 'aes128gcm',
                    ]),
                    $payload
                );
            }

            foreach ($webPush->flush() as $report) {
                if ($report->isSubscriptionExpired()) {
                    PushSubscription::where('endpoint_hash', hash('sha256', $report->getEndpoint()))->delete();
                }
            }
        } catch (\Throwable $e) {
            Log::channel('single')->warning('WebPush failed: ' . $e->getMessage());
        }
    }
}
