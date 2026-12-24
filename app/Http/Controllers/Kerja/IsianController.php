<?php

namespace App\Http\Controllers\Kerja;

use App\Enums\Metode;
use App\Exceptions\IsianBentrok;
use App\Exceptions\PeriodeDitolak;
use App\Http\Controllers\Controller;
use App\Kuesioner\Susunan;
use App\Models\AssessmentPhoto;
use App\Models\AssessmentScore;
use App\Models\AssessmentSession;
use App\Models\Document;
use App\Models\ItemMethod;
use App\Models\Parameter;
use App\Penilaian\Foto;
use App\Penilaian\Isian;
use App\Penilaian\LayarIsian;
use App\Penilaian\TinjauanBersama;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Satu isian assessor. Halamannya sekali dimuat, lalu tiap butir disimpan sendiri-sendiri. */
class IsianController extends Controller
{
    public function buka(Request $request, AssessmentSession $isian): View
    {
        $this->bolehLihat($request, $isian);
        $ubah = $this->bisaUbah($request, $isian);

        return view('kerja.isian', ['s' => $isian, 'data' => LayarIsian::data($isian, $ubah), 'umum' => $isian->metode === Metode::Wawancara ? (new Susunan($isian->periode->kuesioner))->umum : []]);
    }

    /** Data umum isian: tanggal, lokasi, dan keterangan peserta. */
    public function umum(Request $request, AssessmentSession $isian): JsonResponse
    {
        $this->bolehUbah($request, $isian);
        $isi = $request->validate([
            'tanggal' => ['required', 'date', 'before_or_equal:today'], 'lokasi' => ['nullable', 'string', 'max:160'], 'pekerjaan' => ['nullable', 'string', 'max:2000'],
            'data_umum' => ['nullable', 'array', 'max:20'], 'data_umum.*' => ['nullable', 'string', 'max:160'],
        ], ['tanggal.before_or_equal' => 'Tanggalnya tidak boleh setelah hari ini.']);
        // Isian yang sudah dihitung tidak boleh kehilangan syaratnya.
        if ($isian->terkirim() && (($isian->perluLokasi() && blank($isi['lokasi'] ?? null)) || ($isian->metode === Metode::Pengujian && blank($isi['pekerjaan'] ?? null)))) {
            return response()->json(['message' => 'Isian ini sudah terkirim, jadi lokasi dan deskripsi pekerjaannya tidak boleh kosong.'], 422);
        }
        $isian->update($isi);

        return response()->json(['tersimpan' => true]);
    }

    public function butir(Request $request, AssessmentSession $isian, int $butir): JsonResponse
    {
        $this->bolehUbah($request, $isian);
        $isi = $request->validate([
            'skor' => ['nullable', 'integer', 'between:1,5'], 'na' => ['boolean'], 'catatan' => ['nullable', 'string', 'max:4000'], 'alasan_ganti' => ['nullable', 'string', 'max:1000'],
            'versi' => ['integer'], 'angka' => ['nullable', 'array:nilai,realisasi,target,tahun_1,tahun_2,syarat'],
            'angka.nilai' => ['nullable', 'numeric', 'between:0,1000000'], 'angka.realisasi' => ['nullable', 'numeric', 'between:0,1000000000'], 'angka.target' => ['nullable', 'numeric', 'gt:0', 'max:1000000000'],
            'angka.tahun_1' => ['nullable', 'numeric', 'between:0,1000000'], 'angka.tahun_2' => ['nullable', 'numeric', 'between:0,1000000'], 'angka.syarat' => ['nullable', 'boolean'],
        ]);

        return $this->jawab($isian, $butir, fn (ItemMethod $b) => Isian::simpan($isian, $b, $request->user(), $isi));
    }

    public function foto(Request $request, AssessmentSession $isian, int $butir): JsonResponse
    {
        $this->bolehUbah($request, $isian);
        abort_unless($isian->perluLokasi() || $isian->bersama(), 404);
        $request->validate(['foto' => ['required', 'file', 'max:'.Foto::KB, 'mimetypes:image/jpeg,image/png,image/webp']], [
            'foto.mimetypes' => 'Berkas ini bukan foto JPG, PNG, atau WebP.', 'foto.max' => 'Fotonya terlalu besar. Batasnya 10 MB.', 'foto.uploaded' => 'Fotonya gagal terkirim. Batasnya 10 MB.',
        ]);

        return $this->jawab($isian, $butir, fn (ItemMethod $b) => Foto::tambah($isian, $b, $request->user(), $request->file('foto')));
    }

    public function hapusFoto(Request $request, AssessmentSession $isian, AssessmentPhoto $foto): JsonResponse
    {
        $this->bolehUbah($request, $isian);
        abort_unless($foto->skor->session_id === $isian->id, 404);

        return $this->jawab($isian, $foto->skor->item_method_id, fn (ItemMethod $b) => Foto::hapus($isian, $b, $request->user(), $foto));
    }

    public function pasangDokumen(Request $request, AssessmentSession $isian, int $butir): JsonResponse
    {
        $this->bolehUbah($request, $isian);
        abort_unless($isian->bersama(), 404);
        $dokumen = Document::query()->where('site_id', $isian->periode->site_id)->findOrFail($request->integer('dokumen'));

        return $this->jawab($isian, $butir, fn (ItemMethod $b) => Isian::ubah($isian, $b, $request->user(), fn (AssessmentScore $x) => $x->bukti()->updateOrCreate(['document_id' => $dokumen->id], ['perlu_ditinjau' => false])));
    }

    public function lepasDokumen(Request $request, AssessmentSession $isian, int $butir, int $dokumen): JsonResponse
    {
        $this->bolehUbah($request, $isian);

        return $this->jawab($isian, $butir, fn (ItemMethod $b) => Isian::ubah($isian, $b, $request->user(), fn (AssessmentScore $x) => $x->bukti()->where('document_id', $dokumen)->delete()));
    }

    public function na(Request $request, AssessmentSession $isian): RedirectResponse
    {
        $this->bolehUbah($request, $isian);
        $isi = $request->validate(['parameter' => ['required', 'exists:parameters,id'], 'alasan' => ['required', 'string', 'max:1000']], ['alasan.required' => 'Tulis alasan mengapa parameter ini tidak berlaku.']);
        $p = Parameter::query()->findOrFail($isi['parameter']);
        $n = $this->coba(fn () => TinjauanBersama::tandaiNa($isian, $p, $request->user(), $isi['alasan']));

        return is_int($n) ? back()->with('kabar', "$n item di parameter {$p->code} ditandai N/A.") : $n;
    }

    public function pakaiLalu(Request $request, AssessmentSession $isian): RedirectResponse
    {
        $this->bolehUbah($request, $isian);
        $n = $this->coba(fn () => TinjauanBersama::pakaiDokumenLalu($isian, $request->user()));

        return is_int($n) ? back()->with('kabar', $n ? "Dokumen periode lalu ditambahkan ke $n item dan ditandai perlu ditinjau." : 'Tidak ada dokumen baru yang bisa ditambahkan dari periode lalu.') : $n;
    }

    public function kirim(Request $request, AssessmentSession $isian): JsonResponse
    {
        $this->bolehUbah($request, $isian);
        try {
            Isian::kirim($isian);
        } catch (PeriodeDitolak $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['ke' => $isian->calibration_id ? route('kerja.latihan', $isian->calibration_id) : route('kerja.periode', $isian->period_id)]);
    }

    /** Hanya draf milik sendiri. Isian terkirim tetap ada supaya hasilnya bisa ditelusuri. */
    public function hapus(Request $request, AssessmentSession $isian): RedirectResponse
    {
        $this->bolehUbah($request, $isian);
        abort_if($isian->terkirim() || $isian->bersama() || $isian->calibration_id, 403);
        $isian->load('skor.foto')->skor->flatMap->foto->each(fn (AssessmentPhoto $f) => Foto::buang($f));
        $isian->delete();

        return redirect()->route('kerja.periode', $isian->period_id)->with('kabar', 'Draf dihapus.');
    }

    /** @param Closure(ItemMethod): AssessmentScore $kerja */
    private function jawab(AssessmentSession $isian, int $butir, Closure $kerja): JsonResponse
    {
        $b = $isian->butir()->with('item.aturan')->findOrFail($butir);
        try {
            $x = $kerja($b);
        } catch (IsianBentrok $e) {
            $x = $isian->skor()->where('item_method_id', $b->id)->firstOrFail();

            return response()->json(['message' => $e->getMessage(), 'isi' => LayarIsian::isi($x->setRelation('butir', $b)->setRelation('isian', $isian))], 409);
        } catch (PeriodeDitolak $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['isi' => LayarIsian::isi($x->unsetRelation('foto')->unsetRelation('bukti'))]);
    }

    /** @param Closure(): int $kerja */
    private function coba(Closure $kerja): int|RedirectResponse
    {
        try {
            return $kerja();
        } catch (PeriodeDitolak $e) {
            return back()->withErrors($e->getMessage());
        }
    }

    private function bolehLihat(Request $request, AssessmentSession $s): void
    {
        Gate::authorize('lihatIsian', $s->periode);
        // Draf dan latihan hanya terlihat oleh pembuatnya.
        abort_unless($s->user_id === $request->user()->id || $s->bersama() || ($s->terkirim() && ! $s->calibration_id), 404);
    }

    private function bisaUbah(Request $request, AssessmentSession $s): bool
    {
        return Gate::allows('isi', $s->periode) && ($s->bersama() || $s->user_id === $request->user()->id) && ! ($s->calibration_id && $s->terkirim());
    }

    private function bolehUbah(Request $request, AssessmentSession $s): void
    {
        $this->bolehLihat($request, $s);
        abort_unless($this->bisaUbah($request, $s), 403, 'Isian ini tidak bisa diubah. Periodenya sudah ditutup atau isiannya milik assessor lain.');
    }
}
