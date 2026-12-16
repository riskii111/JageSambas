<?php

namespace App\Jobs;

use App\Models\User;
use App\Models\Village;
use App\Notifications\BpbdBroadcastNotification;
use App\Services\WebPushService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Notification;

class SendBpbdBroadcastJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $severity,
        public readonly string $title,
        public readonly string $message,
        public readonly string $senderName,
        public readonly string $targetLabel,
        public readonly ?string $actionUrl,
        public readonly string $targetScope,
        public readonly ?int $districtId = null,
        public readonly ?int $villageId = null,
    ) {}

    public function handle(): void
    {
        $recipientQuery = User::where('is_active', true);

        if ($this->targetScope === 'operators') {
            $recipientQuery->where('role', User::ROLE_OPERATOR_DESA);
        } elseif ($this->targetScope === 'district') {
            if ($this->districtId === null) {
                return;
            }
            $villageIds = Village::where('district_id', $this->districtId)->pluck('id');
            $recipientQuery->where(function ($q) use ($villageIds) {
                $q->whereIn('village_id', $villageIds)
                    ->orWhere('role', User::ROLE_ADMIN_BPBD);
            });
        } elseif ($this->targetScope === 'village') {
            if ($this->villageId === null) {
                return;
            }
            $recipientQuery->where(function ($q) {
                $q->where('village_id', $this->villageId)
                    ->orWhere('role', User::ROLE_ADMIN_BPBD);
            });
        } elseif ($this->targetScope !== 'all') {
            return;
        }

        $notification = new BpbdBroadcastNotification(
            severity: $this->severity,
            title: $this->title,
            message: $this->message,
            senderName: $this->senderName,
            targetLabel: $this->targetLabel,
            actionUrl: $this->actionUrl,
        );

        $sendPush = in_array($this->severity, ['waspada', 'siaga', 'awas'], true);
        $webPush = $sendPush ? app(WebPushService::class) : null;
        $pushPayload = $sendPush ? [
            'title' => '[' . strtoupper($this->severity) . '] ' . trim($this->title),
            'body' => mb_substr(trim($this->message), 0, 180),
            'url' => $this->actionUrl ?: '/notifikasi',
            'tag' => 'bpbd-broadcast',
            'severity' => $this->severity,
        ] : [];

        $recipientQuery->orderBy('id')->chunkById(
            200,
            function ($chunk) use ($notification, $webPush, $pushPayload): void {
                Notification::send($chunk, $notification);
                if ($webPush !== null) {
                    $webPush->sendToUsers($chunk, $pushPayload);
                }
            }
        );
    }
}
