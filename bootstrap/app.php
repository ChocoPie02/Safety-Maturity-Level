<?php

use App\Exceptions\KirimanDitolak;
use App\Http\Controllers\IsiController;
use App\Http\Middleware\KepalaAman;
use App\Http\Middleware\PastikanAktif;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\RoleMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: fn () => Route::middleware(KepalaAman::class)->group(__DIR__.'/../routes/isi.php'),
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [KepalaAman::class, PastikanAktif::class]);
        $middleware->prependToPriorityList(AuthenticatesRequests::class, PastikanAktif::class);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('beranda'));
        $middleware->alias(['role' => RoleMiddleware::class]);
        $middleware->trustProxies(at: env('PROKSI_TEPERCAYA') ?: null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport(KirimanDitolak::class);
        $exceptions->render(fn (KirimanDitolak $e) => IsiController::tolak($e));
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
