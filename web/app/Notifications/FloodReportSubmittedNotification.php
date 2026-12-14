<?php

namespace App\Notifications;

use App\Models\FloodReport;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;

class FloodReportSubmittedNotification extends Notification implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly FloodReport $report,
        public readonly bool $isRevision = false,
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
        $this->report->loadMissing('village.district');
        $villageName = $this->report->village?->name ?? 'Sambas';
        $subject = $this->isRevision
            ? "[JageSambas] Revisi Laporan Banjir {$this->report->report_code}"
            : "[JageSambas] Laporan Banjir Baru {$this->report->report_code}";

        return (new MailMessage)
            ->subject($subject)
            ->greeting("Halo {$notifiable->name},")
            ->line($this->isRevision
                ? "Warga telah mengirim revisi laporan banjir {$this->report->report_code} di Desa {$villageName}."
                : "Laporan banjir baru {$this->report->report_code} telah masuk untuk Desa {$villageName}.")
            ->line('Perkiraan tinggi air: ' . $this->report->waterLevelLabel())
            ->line('Deskripsi: ' . str($this->report->description)->limit(180))
            ->action('Periksa & Verifikasi Laporan', $this->targetUrl($notifiable, true));
    }

    public function toArray(object $notifiable): array
    {
        $this->report->loadMissing('village');
        $villageName = $this->report->village?->name ?? 'Sambas';

        return [
            'type' => $this->isRevision ? 'flood_report_revised' : 'flood_report_submitted',
            'title' => $this->isRevision
                ? "Revisi Laporan {$this->report->report_code}"
                : "Laporan Banjir Baru {$this->report->report_code}",
            'message' => "Desa {$villageName} · Tinggi air: {$this->report->waterLevelLabel()}",
            'report_id' => $this->report->id,
            'report_code' => $this->report->report_code,
            'village_id' => $this->report->village_id,
            'url' => $this->targetUrl($notifiable, false),
        ];
    }

    private function targetUrl(object $notifiable, bool $absolute): string
    {
        if ($notifiable instanceof User && $notifiable->isAdminBpbd()) {
            return route('bpbd.laporan', ['q' => $this->report->report_code], $absolute);
        }

        return route('desa.verifikasi', ['report_id' => $this->report->id], $absolute);
    }
}
