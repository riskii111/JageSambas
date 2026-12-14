<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class BpbdBroadcastNotification extends Notification
{
    public function __construct(
        public readonly string $severity,
        public readonly string $title,
        public readonly string $message,
        public readonly string $senderName,
        public readonly string $targetLabel,
        public readonly ?string $actionUrl = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $isEarlyWarning = in_array($this->severity, ['waspada', 'siaga', 'awas'], true);

        return [
            'type' => 'bpbd_broadcast',
            'category' => $isEarlyWarning ? 'early_warning' : 'info',
            'severity' => $this->severity,
            'title' => $this->title,
            'message' => $this->message,
            'sender_name' => $this->senderName,
            'target_label' => $this->targetLabel,
            'url' => $this->actionUrl ?: null,
        ];
    }
}
