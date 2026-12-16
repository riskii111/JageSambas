<?php

namespace App\Services;

use App\Models\PushSubscription;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class WebPushService
{
    public function publicKey(): string
    {
        return trim((string) config('services.webpush.vapid_public_key', ''));
    }

    public function isConfigured(): bool
    {
        $pub = $this->publicKey();
        $priv = trim((string) config('services.webpush.vapid_private_key', ''));

        return $pub !== '' && $priv !== '';
    }

    /**
     * Kirim Web Push notification ke seluruh langganan aktif milik sekumpulan pengguna.
     *
     * @param iterable<int, mixed> $users
     * @param array<string, mixed> $payload
     * @return array{sent: int, failed: int, pruned: int, skipped: bool}
     */
    public function sendToUsers(iterable $users, array $payload): array
    {
        if (! $this->isConfigured()) {
            return ['sent' => 0, 'failed' => 0, 'pruned' => 0, 'skipped' => true];
        }

        $userIds = [];
        foreach ($users as $u) {
            if (is_object($u) && isset($u->id)) {
                $userIds[] = (int) $u->id;
            } elseif (is_numeric($u)) {
                $userIds[] = (int) $u;
            }
        }
        $userIds = array_values(array_unique(array_filter($userIds)));
        if (empty($userIds)) {
            return ['sent' => 0, 'failed' => 0, 'pruned' => 0, 'skipped' => true];
        }

        $subs = PushSubscription::whereIn('user_id', $userIds)->get();
        if ($subs->isEmpty()) {
            return ['sent' => 0, 'failed' => 0, 'pruned' => 0, 'skipped' => true];
        }

        $sent = 0;
        $failed = 0;
        $pruned = 0;

        try {
            $auth = [
                'VAPID' => [
                    'subject' => (string) config('services.webpush.vapid_subject', 'mailto:pusdalops@jagesambas.go.id'),
                    'publicKey' => $this->publicKey(),
                    'privateKey' => trim((string) config('services.webpush.vapid_private_key', '')),
                ],
            ];

            $webPush = new WebPush($auth);
            $webPush->setReuseVAPIDHeaders(true);

            $encodedPayload = json_encode([
                'title' => (string) ($payload['title'] ?? 'Peringatan JageSambas'),
                'body' => (string) ($payload['body'] ?? ''),
                'url' => (string) ($payload['url'] ?? '/notifikasi'),
                'tag' => (string) ($payload['tag'] ?? 'jagesambas-alert'),
                'severity' => (string) ($payload['severity'] ?? 'info'),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';

            $subByEndpoint = [];
            foreach ($subs as $sub) {
                $subByEndpoint[$sub->endpoint] = $sub;
                $webPush->queueNotification(
                    Subscription::create([
                        'endpoint' => $sub->endpoint,
                        'publicKey' => $sub->public_key,
                        'authToken' => $sub->auth_token,
                        'contentEncoding' => $sub->content_encoding ?: 'aes128gcm',
                    ]),
                    $encodedPayload
                );
            }

            foreach ($webPush->flush() as $report) {
                $ep = $report->getRequest()->getUri()->__toString();
                if ($report->isSuccess()) {
                    $sent++;
                    continue;
                }

                $failed++;
                $resp = $report->getResponse();
                $statusCode = $resp ? $resp->getStatusCode() : 0;
                if ($statusCode === 404 || $statusCode === 410 || $report->isSubscriptionExpired()) {
                    if (isset($subByEndpoint[$ep])) {
                        $subByEndpoint[$ep]->delete();
                        $pruned++;
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning('WebPushService send failure', [
                'error' => mb_substr($e->getMessage(), 0, 200),
            ]);
        }

        return [
            'sent' => $sent,
            'failed' => $failed,
            'pruned' => $pruned,
            'skipped' => false,
        ];
    }
}
