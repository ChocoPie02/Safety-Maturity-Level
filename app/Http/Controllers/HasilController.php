<?php

namespace App\Http\Controllers;

use App\Enums\IzinModul;
use App\Models\Module;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HasilController extends Controller
{
    public function daftar(Request $request): View
    {
        $modul = Module::query()->orderBy('name')->get()
            ->filter(fn (Module $m) => $request->user()->bisaModul($m, IzinModul::LihatDashboard));

        return view('hasil.daftar', ['modul' => $modul]);
    }

    public function modul(Request $request, Module $modul): View
    {
        // Sama dengan alamat yang tidak ada, supaya nama modul lain tidak bisa ditebak.
        abort_unless($request->user()->bisaModul($modul, IzinModul::LihatDashboard), 404);

        return view('hasil.modul', ['modul' => $modul, 'periode' => $modul->slug === 'sml' ? HasilSmlController::daftar($request->user()) : collect()]);
    }
}
