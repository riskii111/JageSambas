<?php

namespace App\Notifications;

use App\Models\FloodReport;
use App\Models\User;
use Illuminate\Notifications\Notification;

class OperatorFieldActionNotification extends Notification
{
    public function __construct(
        public readonly FloodReport $report,
        public readonly string $actionTitle,
        public readonly string $actionNote,
        public readonly string $operatorName,
        public readonly bool $escalatedToBpbd = false,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $this->report->loadMissing('village.district');
        $villageName = $this->report->village?->name ?? 'Sambas';
        $isBpbd = $notifiable instanceof User && $notifiable->isAdminBpbd();

        $title = $isBpbd
            ? "Eskalasi Tindakan Desa ({$this->report->report_code}): {$this->actionTitle}"
            : "Tindakan Petugas Desa ({$this->report->report_code}): {$this->actionTitle}";

        $message = "Desa {$villageName} · Oleh {$this->operatorName}: {$this->actionNote}";

        return [
            'type' => 'operator_field_action',
            'category' => 'report',
            'severity' => $this->escalatedToBpbd ? 'siaga' : 'info',
            'title' => $title,
            'message' => $message,
            'report_id' => $this->report->id,
            'report_code' => $this->report->report_code,
            'sender_name' => $this->operatorName,
            'escalated' => $this->escalatedToBpbd,
            'url' => $isBpbd
                ? route('bpbd.laporan', ['q' => $this->report->report_code], false)
                : route('warga.laporan-saya', [], false),
        ];
    }
}
