<?php

namespace App\Http\Controllers;

use App\Dashboard\Data;
use App\Dashboard\Papan;
use App\Enums\IzinModul;
use App\Models\Kuesioner;
use App\Models\Module;
use Illuminate\Http\RedirectResponse;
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

    public function modul(Request $request, Module $modul): View|RedirectResponse
    {
        // Sama dengan alamat yang tidak ada, supaya nama modul lain tidak bisa ditebak.
        abort_unless($request->user()->bisaModul($modul, IzinModul::LihatDashboard), 404);

        $dashboard = Papan::terbit($request->user(), $modul);
        if ($modul->slug !== 'sml' && $dashboard->count() === 1) {
            return redirect()->route('dashboard', $dashboard->firstOrFail());
        }

        return view('hasil.modul', ['modul' => $modul, 'dashboard' => $dashboard, 'periode' => $modul->slug === 'sml' ? HasilSmlController::daftar($request->user()) : collect()]);
    }

    /** Dashboard yang disusun di Builder satu kuesioner. Draf hanya untuk yang menyusunnya. */
    public function dashboard(Request $request, Kuesioner $kuesioner): View
    {
        $user = $request->user();
        $draf = $request->boolean('draf');
        abort_unless($draf ? $user->can('update', $kuesioner) : Papan::boleh($user, $kuesioner), 404);
        $isi = Papan::isi($kuesioner, $draf) ?? abort(404);
        $data = new Data($kuesioner, $user, $request->query());

        return view('hasil.dashboard', ['k' => $kuesioner, 'isi' => $isi, 'data' => $data, 'draf' => $draf, 'sisip' => $request->boolean('sisip')]);
    }
}
