<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Dari config, karena env() kosong setelah config:cache di server.
        if ($proksi = config('app.proksi_tepercaya')) {
            TrustProxies::at($proksi);
        }

        // Satu site sering memakai satu alamat internet bersama, jadi batasnya longgar per alamat.
        // Percobaan ID yang salah dibatasi lebih ketat per ID di Pengenalan.
        RateLimiter::for('kenal', fn (Request $r) => Limit::perMinute(300)->by('kenal-ip:'.$r->ip()));
        RateLimiter::for('kirim', fn (Request $r) => Limit::perMinute(600)->by('kirim-ip:'.$r->ip()));
    }
}
