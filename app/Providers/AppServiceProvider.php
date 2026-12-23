<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Satu site sering memakai satu alamat internet bersama, jadi batasnya longgar per alamat.
        // Percobaan ID yang salah dibatasi lebih ketat per ID di Pengenalan.
        RateLimiter::for('kenal', fn (Request $r) => Limit::perMinute(60)->by('kenal-ip:'.$r->ip()));
        RateLimiter::for('kirim', fn (Request $r) => Limit::perMinute(120)->by('kirim-ip:'.$r->ip()));
    }
}
