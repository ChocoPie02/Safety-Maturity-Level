<?php

namespace App\Http\Controllers;

use App\Enums\StatusPeriode;
use App\Enums\StatusProgram;
use App\Models\AssessmentPeriod;
use App\Models\AssessmentScore;
use App\Models\ImprovementProgram;
use App\Models\MeasurementItem;
use App\Models\PeriodResult;
use App\Models\User;
use App\Penilaian\Banding;
use App\Penilaian\HasilPeriode;
use App\Services\LaporanPdf;
use App\Services\RekapSml;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Dashboard SML satu periode, dari skor sampai ke buktinya. */
class HasilSmlController extends Controller
{
    /** @return Collection<int, AssessmentPeriod> periode yang hasilnya boleh dibuka, yang terbaru dahulu */
    public static function daftar(User $user): Collection
    {
        return AssessmentPeriod::query()->untuk($user)->where('status', '!=', StatusPeriode::Draf)->with(['site', 'hasilBerlaku' => fn ($q) => $q->select(['id', 'period_id', 'persen', 'level', 'terbit_pada'])])
            ->orderByDesc('selesai')->orderByDesc('id')->get()->filter(fn (AssessmentPeriod $p) => Gate::forUser($user)->allows('lihatHasil', $p))->values()->toBase();
    }

    public function periode(AssessmentPeriod $periode): View
    {
        Gate::authorize('lihatHasil', $periode);
        $h = HasilPeriode::tampil($periode);

        return view('hasil.periode', ['p' => $periode, 'h' => $h, 'banding' => Banding::ringkas($h), 'program' => $periode->program()->with('parameter')->get(), 'tren' => $this->tren($periode)]);
    }

    public function parameter(AssessmentPeriod $periode, string $kode): View
    {
        Gate::authorize('lihatHasil', $periode);
        $h = HasilPeriode::tampil($periode);
        $semua = collect($h['indikator'])->flatMap(fn (array $i) => array_map(fn (array $x) => [...$x, 'asal' => $i['asal']], $i['parameter']));
        $x = $semua->first(fn (array $x) => $x['kode'] === $kode) ?? abort(404);
        $kodeItem = array_column($x['item'], 'kode');
        // Bukti dan catatannya hanya untuk yang boleh membaca isian assessor.
        $bukti = ! $x['asal'] && Gate::allows('lihatIsian', $periode) ? AssessmentScore::query()->with(['butir.item', 'isian', 'bukti.dokumen', 'foto'])->where('sah', true)
            ->whereIn('session_id', $periode->isian()->dihitung()->select('id'))->whereHas('butir.item', fn ($q) => $q->whereIn('code', $kodeItem))->get()->groupBy(fn (AssessmentScore $s) => $s->butir->item->code) : collect();

        return view('hasil.parameter', [
            'p' => $periode, 'x' => $x, 'bukti' => $bukti, 'program' => $periode->program()->whereRelation('parameter', 'code', $kode)->first(),
            'rubrik' => $periode->hasilBerlaku->rubrik ?? MeasurementItem::query()->whereIn('code', $kodeItem)->get()->mapWithKeys(fn (MeasurementItem $i) => [$i->code => array_values($i->rubrik())])->all(),
        ]);
    }

    public function program(Request $request, AssessmentPeriod $periode, ImprovementProgram $program): RedirectResponse
    {
        Gate::authorize('update', $periode);
        abort_unless($program->period_id === $periode->id, 404);
        $isi = $request->validate([
            'tindakan' => ['required', 'string', 'max:4000'], 'penanggung_jawab' => ['nullable', 'string', 'max:160'], 'tenggat' => ['nullable', 'date'],
            'status' => ['required', Rule::enum(StatusProgram::class)], 'catatan' => ['nullable', 'string', 'max:2000'],
        ]);
        $program->update([...$isi, 'disunting' => true, 'user_id' => $request->user()->id]);

        return redirect()->to(route('hasil.periode', $periode)."#program-{$program->id}")->with('kabar', 'Program tersimpan.');
    }

    public function pdf(AssessmentPeriod $periode): Response
    {
        Gate::authorize('lihatHasil', $periode);

        return LaporanPdf::buat($periode);
    }

    public function rekap(AssessmentPeriod $periode): BinaryFileResponse
    {
        Gate::authorize('unduhRekap', $periode);

        return RekapSml::unduh($periode);
    }

    /** @return list<array{label: string, nilai: float}> skor yang sudah terbit di site ini, sampai periode yang dibuka */
    private function tren(AssessmentPeriod $p): array
    {
        return array_values(PeriodResult::query()->berlaku()->with('periode')->whereRelation('periode', 'site_id', $p->site_id)->get(['id', 'period_id', 'persen'])
            ->sortBy('periode.selesai')->map(fn (PeriodResult $r) => ['label' => $r->periode->nama, 'nilai' => $r->persen])->all());
    }
}
