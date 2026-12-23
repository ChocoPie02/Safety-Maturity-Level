<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\EmployeeResource;
use App\Filament\Resources\SiteResource;
use App\Filament\Resources\UserResource;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class RingkasanData extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Site aktif', SiteResource::getEloquentQuery()->where('is_active', true)->count())->url(SiteResource::getUrl()),
            Stat::make('Karyawan aktif', EmployeeResource::getEloquentQuery()->where('is_active', true)->count())->url(EmployeeResource::getUrl()),
            Stat::make('Pengguna aktif', UserResource::getEloquentQuery()->where('is_active', true)->count())->url(UserResource::getUrl()),
        ];
    }
}
