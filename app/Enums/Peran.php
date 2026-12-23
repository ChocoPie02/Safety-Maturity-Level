<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Peran: string implements HasLabel
{
    case SuperAdmin = 'super_admin';
    case SiteAdmin = 'site_admin';
    case Assessor = 'assessor';
    case Viewer = 'viewer';

    public function getLabel(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Admin pusat',
            self::SiteAdmin => 'Admin site',
            self::Assessor => 'Assessor',
            self::Viewer => 'Pembaca dashboard',
        };
    }

    /** Halaman pertama setelah login. */
    public function beranda(): string
    {
        return match ($this) {
            self::SuperAdmin, self::SiteAdmin => '/admin',
            self::Assessor => '/kerja',
            self::Viewer => '/hasil',
        };
    }
}
