<?php

namespace App\Enums;

use App\Models\Module;
use Filament\Support\Contracts\HasLabel;

enum IzinModul: string implements HasLabel
{
    case LihatDashboard = 'lihat_dashboard';
    case KelolaKuesioner = 'kelola_kuesioner';
    case EksporData = 'ekspor_data';

    public function getLabel(): string
    {
        return match ($this) {
            self::LihatDashboard => 'Lihat dashboard',
            self::KelolaKuesioner => 'Kelola kuesioner',
            self::EksporData => 'Ekspor data',
        };
    }

    /** Nama izin yang disimpan, misalnya "modul.sml.lihat_dashboard". */
    public function untuk(Module $modul): string
    {
        return "modul.{$modul->slug}.{$this->value}";
    }
}
