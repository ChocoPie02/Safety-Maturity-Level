<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard;

/** Halaman awal admin. Namanya dibedakan dari dashboard hasil kuesioner. */
class Ringkasan extends Dashboard
{
    protected static ?string $title = 'Ringkasan';

    protected static ?string $navigationLabel = 'Ringkasan';
}
