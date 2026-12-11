<?php

namespace App\Notifications;

use App\Models\FloodReport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;

class FloodReportStatusChangedNotification extends Notification implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly FloodReport $report,
        public readonly string $previousStatus,
        public readonly string $newStatus,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->report->loadMissing('village');
        $labels = FloodReport::statusLabels();
        $newLabel = $labels[$this->newStatus] ?? $this->newStatus;
        $prevLabel = $labels[$this->previousStatus] ?? $this->previousStatus;
        $villageName = $this->report->village?->name ?? 'Sambas';

        $url = $this->newStatus === FloodReport::STATUS_PERBAIKAN
            ? route('warga.laporan.edit', $this->report)
            : route('warga.laporan-saya');

        $mail = (new MailMessage)
            ->subject("[JageSambas] Status Laporan {$this->report->report_code}: {$newLabel}")
            ->greeting("Halo {$notifiable->name},")
            ->line("Status laporan banjir {$this->report->report_code} (Desa {$villageName}) berubah dari {$prevLabel} menjadi {$newLabel}.");

        if ($this->report->verifier_note) {
            $mail->line("Catatan petugas: {$this->report->verifier_note}");
        }

        return $mail->action(
            $this->newStatus === FloodReport::STATUS_PERBAIKAN ? 'Perbaiki Laporan Sekarang' : 'Lihat Riwayat Laporan',
            $url
        );
    }

    public function toArray(object $notifiable): array
    {
        $this->report->loadMissing('village');
        $labels = FloodReport::statusLabels();
        $newLabel = $labels[$this->newStatus] ?? $this->newStatus;
        $villageName = $this->report->village?->name ?? 'Sambas';

        return [
            'type' => 'flood_report_status_changed',
            'title' => "Status {$this->report->report_code}: {$newLabel}",
            'message' => $this->report->verifier_note
                ? "Desa {$villageName} · Catatan: {$this->report->verifier_note}"
                : "Status laporan Anda di Desa {$villageName} diperbarui menjadi {$newLabel}.",
            'report_id' => $this->report->id,
            'report_code' => $this->report->report_code,
            'previous_status' => $this->previousStatus,
            'new_status' => $this->newStatus,
            'url' => $this->newStatus === FloodReport::STATUS_PERBAIKAN
                ? route('warga.laporan.edit', $this->report, false)
                : route('warga.laporan-saya', [], false),
        ];
    }
}
