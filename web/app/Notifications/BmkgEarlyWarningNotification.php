<?php

namespace App\Notifications;

use App\Models\Village;
use Illuminate\Notifications\Notification;

class BmkgEarlyWarningNotification extends Notification
{
    public function __construct(
        public readonly Village $village,
        public readonly string $severity,
        public readonly float $rainfallMm,
        public readonly ?string $weatherCondition = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $levelUpper = strtoupper($this->severity);
        $districtName = $this->village->district?->name ?? 'Sambas';
        $rainText = number_format($this->rainfallMm, 1, ',', '.');
        $condText = $this->weatherCondition ? " ({$this->weatherCondition})" : '';

        return [
            'type' => 'bmkg_early_warning',
            'category' => 'early_warning',
            'severity' => $this->severity,
            'title' => "Peringatan Dini Hujan {$levelUpper} — Desa {$this->village->name}",
            'message' => "Prakiraan BMKG di Desa {$this->village->name}, Kec. {$districtName} mencapai {$rainText} mm{$condText} (melampaui ambang Renkon BPBD). Pantau kondisi air dan siapkan jalur evakuasi.",
            'village_id' => $this->village->id,
            'rainfall_mm' => $this->rainfallMm,
            'url' => route('public.map', ['village_id' => $this->village->id], false),
        ];
    }
}
