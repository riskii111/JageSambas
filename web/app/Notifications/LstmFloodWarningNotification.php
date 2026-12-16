<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LstmFloodWarningNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param array<string, mixed> $forecastSummary
     */
    public function __construct(public readonly array $forecastSummary) {}

    public function via(object $notifiable): array
    {
        $channels = ['database'];
        $role = (string) ($notifiable->role ?? '');
        if (in_array($role, ['admin_bpbd', 'operator_desa'], true) && ! empty($notifiable->email)) {
            $channels[] = 'mail';
        }

        return $channels;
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
        $statusCode = strtoupper((string) ($this->forecastSummary['overall_status_code'] ?? 'SIAGA'));
        $riskPct = number_format((float) ($this->forecastSummary['overall_risk_pct'] ?? 0), 1, ',', '.');
        $originDate = (string) ($this->forecastSummary['origin_date'] ?? '-');
        $advisory = (string) ($this->forecastSummary['headline_advisory'] ?? 'Debit DAS Sambas–Selakau diprakirakan meningkat.');
        $role = (string) ($notifiable->role ?? '');

        $actionUrl = match ($role) {
            'admin_bpbd' => route('bpbd.dashboard'),
            'operator_desa' => route('desa.dashboard'),
            default => route('public.map'),
        };

        $mail = (new MailMessage)
            ->subject("[PERINGATAN DINI LSTM JageSambas] Status {$statusCode} Banjir Kiriman ({$riskPct}%)")
            ->greeting("Halo {$notifiable->name},")
            ->line("Model temporal LSTM-v1.1 (Copernicus GloFAS v4 + BMKG + Pasut BIG) mendeteksi potensi peningkatan debit banjir kiriman status **{$statusCode}** (indeks risiko **{$riskPct}%**, origin {$originDate}).")
            ->line($advisory);

        foreach (array_slice((array) ($this->forecastSummary['horizons'] ?? []), 0, 3) as $hz) {
            $hilir = number_format((float) ($hz['stations']['hilir_sambas_besar']['predicted_m3s'] ?? 0), 1, ',', '.');
            $selakau = number_format((float) ($hz['stations']['das_selakau']['predicted_m3s'] ?? 0), 1, ',', '.');
            $mail->line("• {$hz['horizon_label']} ({$hz['target_date_label']}): " . strtoupper((string) $hz['status_code']) . " ({$hz['risk_score_pct']}%) · Hilir {$hilir} m³/s · Selakau {$selakau} m³/s.");
        }

        return $mail
            ->line('Catatan transparansi: debit sungai bersumber dari proksi ilmiah Copernicus GloFAS v4 sambil menanti Pos Duga Air resmi BWS Kalimantan I.')
            ->action('Pantau Dashboard & Peta JageSambas', $actionUrl);
    }

    public function toArray(object $notifiable): array
    {
        $statusCode = strtolower((string) ($this->forecastSummary['overall_status_code'] ?? 'siaga'));
        $statusUpper = strtoupper($statusCode);
        $riskPct = number_format((float) ($this->forecastSummary['overall_risk_pct'] ?? 0), 1, ',', '.');
        $originDate = (string) ($this->forecastSummary['origin_date'] ?? '-');
        $advisory = (string) ($this->forecastSummary['headline_advisory'] ?? 'Potensi banjir kiriman DAS Sambas–Selakau.');
        $role = (string) ($notifiable->role ?? '');

        $url = match ($role) {
            'admin_bpbd' => route('bpbd.dashboard', [], false),
            'operator_desa' => route('desa.dashboard', [], false),
            default => route('public.map', [], false),
        };

        return [
            'type' => 'lstm_flood_warning',
            'category' => 'early_warning',
            'severity' => $statusCode,
            'title' => "Peringatan Dini LSTM {$statusUpper} ({$riskPct}%) — Banjir Kiriman 3 Hari",
            'message' => "{$advisory} (Origin data: {$originDate}; proksi Copernicus GloFAS v4).",
            'origin_date' => $originDate,
            'risk_score_pct' => (float) ($this->forecastSummary['overall_risk_pct'] ?? 0),
            'url' => $url,
        ];
    }
}
