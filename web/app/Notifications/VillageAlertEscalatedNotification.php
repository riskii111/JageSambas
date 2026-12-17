<?php

namespace App\Notifications;

use App\Models\Village;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;

class VillageAlertEscalatedNotification extends Notification implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Village $village,
        public readonly string $previousStatus,
        public readonly string $newStatus,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function viaConnections(): array
    {
        return [
            'database' => 'sync',
            'mail' => (string) config('queue.default', 'database'),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->village->loadMissing('district');
        $districtName = $this->village->district?->name ?? 'Sambas';
        $statusUpper = strtoupper($this->newStatus);
        $prevUpper = strtoupper($this->previousStatus ?: 'normal');

        if ($this->newStatus === 'normal') {
            return (new MailMessage)
                ->subject("[PEMBARUAN JageSambas] Status Desa {$this->village->name} Kembali NORMAL")
                ->greeting("Halo {$notifiable->name},")
                ->line("Pusdalops BPBD Kabupaten Sambas menetapkan status resmi Desa {$this->village->name} (Kec. {$districtName}) kembali NORMAL (sebelumnya: {$prevUpper}).")
                ->line('Tetap jaga kewaspadaan lingkungan dan pantau informasi resmi melalui JageSambas.')
                ->action('Buka Peta Kewaspadaan', route('public.map', ['village_id' => $this->village->id]));
        }

        return (new MailMessage)
            ->subject("[PERINGATAN JageSambas] Status Siaga Desa {$this->village->name}: {$statusUpper}")
            ->greeting("Halo {$notifiable->name},")
            ->line("Pusdalops BPBD Kabupaten Sambas menetapkan status siaga resmi Desa {$this->village->name} (Kec. {$districtName}) menjadi {$statusUpper} (sebelumnya: {$prevUpper}).")
            ->line('Harap pantau peta kewaspadaan, siapkan langkah mitigasi/evakuasi sesuai panduan BPBD, dan utamakan keselamatan.')
            ->action('Buka Peta Kewaspadaan', route('public.map', ['village_id' => $this->village->id]));
    }

    public function toArray(object $notifiable): array
    {
        $statusUpper = strtoupper($this->newStatus);
        $prevUpper = strtoupper($this->previousStatus ?: 'normal');
        $isNormal = $this->newStatus === 'normal';

        return [
            'type' => 'village_alert_escalated',
            'title' => $isNormal
                ? "Status Kembali NORMAL · Desa {$this->village->name}"
                : "Status Siaga {$statusUpper} · Desa {$this->village->name}",
            'message' => $isNormal
                ? "BPBD menetapkan status resmi Desa {$this->village->name} kembali NORMAL (sebelumnya {$prevUpper})."
                : "BPBD menetapkan status siaga resmi Desa {$this->village->name} menjadi {$statusUpper}.",
            'severity' => $isNormal ? 'normal' : $this->newStatus,
            'village_id' => $this->village->id,
            'previous_status' => $this->previousStatus,
            'new_status' => $this->newStatus,
            'url' => route('public.map', ['village_id' => $this->village->id], false),
        ];
    }
}
