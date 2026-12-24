<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\PerluDinilai;
use App\Filament\Widgets\RingkasanData;
use App\Http\Middleware\KepalaAman;
use App\Http\Middleware\PastikanAktif;
use App\Support\InisialAvatar;
use App\Support\Pengaturan;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName(fn () => Pengaturan::ambil('nama_aplikasi'))
            ->brandLogo(fn () => Pengaturan::alamatLogo())
            ->colors(fn () => ['primary' => Pengaturan::palet()])
            ->font('Barlow', url: fn () => asset('huruf/huruf.css'), provider: LocalFontProvider::class)
            ->defaultAvatarProvider(InisialAvatar::class)
            ->darkMode(false)
            ->renderHook(PanelsRenderHook::HEAD_START, fn () => view('filament.muat-ulang'))
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => Blade::render("@vite('resources/css/admin.css')"))
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->widgets([RingkasanData::class, PerluDinilai::class])
            ->navigationGroups(['Safety Maturity Level', 'Data master', 'Akses'])
            ->navigationItems([
                NavigationItem::make('Dashboard modul')->icon(Heroicon::OutlinedChartBar)->url(fn () => route('hasil'))->sort(1),
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
                KepalaAman::class,
                PastikanAktif::class,
            ])
            ->authMiddleware([Authenticate::class]);
    }
}
