<?php

namespace App\Http\Controllers\Kerja;

use App\Enums\KelompokSasaran;
use App\Enums\Metode;
use App\Enums\StatusPeriode;
use App\Exceptions\PeriodeDitolak;
use App\Http\Controllers\Controller;
use App\Models\AssessmentPeriod;
use App\Models\AssessmentSession;
use App\Models\Calibration;
use App\Models\ItemMethod;
use App\Penilaian\HasilPeriode;
use App\Penilaian\Isian;
use App\Penilaian\PeriksaLapangan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Tempat kerja assessor: memilih periode, memulai isian, dan melihat kemajuannya. */
class BerandaController extends Controller
{
    public function daftar(Request $request): View|RedirectResponse
    {
        $periode = AssessmentPeriod::query()->untuk($request->user())->with('site')->whereIn('status', [StatusPeriode::Dibuka, StatusPeriode::Ditutup])->orderByDesc('mulai')->get();
        [$buka, $tutup] = $periode->partition(fn (AssessmentPeriod $p) => $p->terbuka());

        return view('kerja.daftar', ['buka' => $buka, 'tutup' => $tutup]);
    }

    public function periode(Request $request, AssessmentPeriod $periode): View
    {
        Gate::authorize('lihatIsian', $periode);
        $kemajuan = HasilPeriode::kemajuan($periode);
        $butir = $periode->butir()->toBase()->distinct()->get(['metode', 'kelompok'])->map(fn (object $b) => "{$b->metode}/{$b->kelompok}")->flip();
        $pilihan = [];
        foreach ([...Isian::LAPANGAN, ...Isian::BERSAMA] as $m) {
            foreach (KelompokSasaran::cases() as $k) {
                if ($butir->has("{$m->value}/{$k->value}")) {
                    $pilihan[$m->value][] = ['kelompok' => $k, ...$kemajuan["{$m->value}/{$k->value}"]];
                }
            }
        }

        return view('kerja.periode', [
            'p' => $periode, 'pilihan' => $pilihan, 'kemajuan' => $kemajuan, 'bisaIsi' => Gate::allows('isi', $periode),
            'isian' => $periode->isian()->whereNull(['calibration_id', 'kunci_bersama'])->with('user')->withCount(['skor' => fn ($q) => $q->where(fn ($q) => $q->whereNotNull('skor')->orWhere('na', true))])
                ->where(fn ($q) => $q->whereNotNull('dikirim_pada')->orWhere('user_id', $request->user()->id))->orderByRaw('dikirim_pada is null desc')->latest('id')->get(),
            'latihan' => $periode->latihan()->with(['a', 'b', 'isian'])->get()->filter(fn (Calibration $c) => $request->user()->admin() || in_array($request->user()->id, [$c->assessor_a, $c->assessor_b], true)),
            'periksa' => PeriksaLapangan::daftar($periode),
        ]);
    }

    public function mulai(Request $request, AssessmentPeriod $periode): RedirectResponse
    {
        Gate::authorize('isi', $periode);
        $isi = $request->validate(['metode' => ['required', Rule::enum(Metode::class)->only([...Isian::LAPANGAN, ...Isian::BERSAMA])], 'kelompok' => ['required', Rule::enum(KelompokSasaran::class)]]);
        try {
            $s = Isian::mulai($periode, $request->user(), Metode::from($isi['metode']), KelompokSasaran::from($isi['kelompok']));
        } catch (PeriodeDitolak $e) {
            return back()->withErrors($e->getMessage());
        }

        return redirect()->route('kerja.isian', $s);
    }

    public function latihan(Request $request, Calibration $latihan): View|RedirectResponse
    {
        Gate::authorize('lihatIsian', $latihan->periode);
        $user = $request->user();
        $peserta = in_array($user->id, [$latihan->assessor_a, $latihan->assessor_b], true);
        abort_unless($peserta || $user->admin(), 404);
        $isian = $latihan->isian()->with('skor')->get()->keyBy('user_id');
        if ($peserta && ! $isian->get($user->id)?->terkirim() && Gate::allows('isi', $latihan->periode)) {
            $s = $isian->get($user->id) ?? AssessmentSession::query()->firstOrCreate(
                ['calibration_id' => $latihan->id, 'user_id' => $user->id],
                ['period_id' => $latihan->period_id, 'kelompok' => KelompokSasaran::Umum, 'tanggal' => today()],
            );

            return redirect()->route('kerja.isian', $s);
        }
        $baris = [];
        if ($latihan->selesai()) {
            foreach (ItemMethod::query()->with('item')->whereIn('id', $latihan->butir)->get()->sortBy('item.sort') as $b) {
                [$a, $z] = array_map(fn (int $id) => $isian[$id]->skor->firstWhere('item_method_id', $b->id), [$latihan->assessor_a, $latihan->assessor_b]);
                $baris[] = ['butir' => $b, 'a' => $a, 'b' => $z, 'beda' => ($a?->na !== $z?->na) || abs((int) $a?->skor - (int) $z?->skor) >= Calibration::SELISIH];
            }
        }

        return view('kerja.latihan', ['l' => $latihan, 'isian' => $isian, 'baris' => $baris]);
    }
}
