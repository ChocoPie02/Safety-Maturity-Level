<?php

namespace App\Http\Controllers\Kerja;

use App\Exceptions\PeriodeDitolak;
use App\Http\Controllers\Controller;
use App\Models\AssessmentPeriod;
use App\Models\AssessmentPhoto;
use App\Models\Document;
use App\Models\SmkpValue;
use App\Penilaian\TinjauanBersama;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Dokumen bukti, foto, dan nilai audit SMKP. Berkas selalu dibuka lewat pemeriksaan hak akses. */
class DokumenController extends Controller
{
    private const JENIS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png'];

    public function cari(Request $request, AssessmentPeriod $periode): JsonResponse
    {
        Gate::authorize('lihatIsian', $periode);
        $kata = addcslashes(mb_substr(trim((string) $request->string('cari')), 0, 100), '%_\\');

        return response()->json(['dokumen' => Document::query()->where('site_id', $periode->site_id)->when($kata !== '', fn ($q) => $q->where('judul', 'like', "%$kata%"))
            ->withCount('dipakai')->latest('id')->limit(20)->get()->map(fn (Document $d) => $this->ringkas($d))]);
    }

    public function simpan(Request $request, AssessmentPeriod $periode): JsonResponse
    {
        Gate::authorize('isi', $periode);

        return response()->json(['dokumen' => $this->ringkas($this->buat($request, $periode))], 201);
    }

    public function buka(Document $dokumen): StreamedResponse|RedirectResponse
    {
        $this->bolehSite($dokumen->site_id);
        if ($dokumen->url) {
            return redirect()->away($dokumen->url);
        }
        abort_unless($dokumen->path && Storage::disk('local')->exists($dokumen->path), 404);

        // Selalu diunduh, tidak dibuka di alamat aplikasi ini.
        return Storage::disk('local')->download($dokumen->path, $dokumen->nama_berkas, ['Cache-Control' => 'private, no-store']);
    }

    public function foto(AssessmentPhoto $foto): StreamedResponse
    {
        $isian = $foto->skor->isian;
        Gate::authorize('lihatIsian', $isian->periode);
        abort_unless($isian->terkirim() || $isian->bersama() || $isian->user_id === auth()->id(), 404);

        return Storage::disk('local')->response($foto->path, 'foto.jpg', ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, max-age=3600']);
    }

    public function smkp(AssessmentPeriod $periode): View
    {
        Gate::authorize('lihatIsian', $periode);

        return view('kerja.smkp', [
            'p' => $periode, 'elemen' => TinjauanBersama::elemen($periode), 'nilai' => SmkpValue::query()->where('period_id', $periode->id)->get()->keyBy('sumber'),
            'ubah' => Gate::allows('isi', $periode), 'dokumen' => Document::query()->where('site_id', $periode->site_id)->latest('id')->limit(100)->pluck('judul', 'id'),
        ]);
    }

    public function simpanSmkp(Request $request, AssessmentPeriod $periode): RedirectResponse
    {
        Gate::authorize('isi', $periode);
        $aturan = ['nilai' => ['required', 'array'], 'dokumen' => ['nullable', Rule::exists('documents', 'id')->where('site_id', $periode->site_id)]];
        $nama = [];
        foreach (TinjauanBersama::elemen($periode) as $sumber => $r) {
            $kunci = str_replace('.', '_', $sumber);
            foreach (['tahun_1', 'tahun_2'] as $th) {
                $aturan["nilai.$kunci.$th"] = ['nullable', 'numeric', 'min:0', 'max:'.$r->first()?->maks];
                $nama["nilai.$kunci.$th"] = "nilai elemen $sumber";
            }
        }
        $request->merge(['nilai' => array_map(fn (mixed $x) => is_array($x) ? array_map(fn (mixed $y) => is_string($y) ? str_replace(',', '.', trim($y)) : $y, $x) : [], (array) $request->input('nilai'))]);
        $isi = $request->validate($aturan, [], $nama);
        $nilai = [];
        foreach ($isi['nilai'] as $kunci => $x) {
            $angka = fn (string $th): ?float => is_numeric($x[$th] ?? null) ? (float) $x[$th] : null;
            $nilai[str_replace('_', '.', (string) $kunci)] = ['tahun_1' => $angka('tahun_1'), 'tahun_2' => $angka('tahun_2')];
        }
        // Elemen yang tetap kosong tidak perlu disentuh.
        $lama = SmkpValue::query()->where('period_id', $periode->id)->pluck('sumber')->all();
        $nilai = array_filter($nilai, fn (array $x, string $s) => $x['tahun_1'] !== null || $x['tahun_2'] !== null || in_array($s, $lama, true), ARRAY_FILTER_USE_BOTH);
        try {
            $n = TinjauanBersama::simpanSmkp($periode, $request->user(), $nilai, isset($isi['dokumen']) ? Document::query()->find($isi['dokumen']) : null);
        } catch (PeriodeDitolak $e) {
            return back()->withErrors($e->getMessage());
        }

        return back()->with('kabar', "Nilai audit tersimpan dan mengisi $n item.");
    }

    private function buat(Request $request, AssessmentPeriod $periode): Document
    {
        $isi = $request->validate([
            'judul' => ['required', 'string', 'max:200'], 'berkas' => ['required_without:url', 'nullable', 'file', 'max:20480', 'extensions:'.implode(',', self::JENIS), 'mimes:'.implode(',', self::JENIS)],
            'url' => ['required_without:berkas', 'nullable', 'url:https', 'max:1000'], 'tanggal' => ['nullable', 'date'], 'berlaku_sampai' => ['nullable', 'date'],
        ], [
            'berkas.required_without' => 'Pilih berkas atau tulis tautannya.', 'url.required_without' => 'Pilih berkas atau tulis tautannya.', 'url.url' => 'Tautannya harus dimulai dengan https://.',
            'berkas.max' => 'Berkasnya terlalu besar. Batasnya 20 MB.', 'berkas.uploaded' => 'Berkasnya gagal terkirim. Batasnya 20 MB.', 'berkas.extensions' => 'Jenis berkas ini tidak diterima. Pakai PDF, Word, Excel, PowerPoint, JPG, atau PNG.', 'berkas.mimes' => 'Isi berkas ini tidak sesuai dengan jenisnya.',
        ]);
        $berkas = $request->file('berkas');

        return Document::query()->create([
            'site_id' => $periode->site_id, 'judul' => $isi['judul'], 'tanggal' => $isi['tanggal'] ?? null, 'berlaku_sampai' => $isi['berlaku_sampai'] ?? null, 'user_id' => $request->user()->id,
            ...($berkas ? ['path' => $berkas->store("dokumen/{$periode->site_id}", 'local'), 'nama_berkas' => mb_substr($berkas->getClientOriginalName(), -200), 'ukuran' => $berkas->getSize()] : ['url' => $isi['url']]),
        ]);
    }

    /** Dokumen milik site, jadi siapa pun yang boleh membaca isian di site itu boleh membukanya. */
    private function bolehSite(int $site): void
    {
        $periode = AssessmentPeriod::query()->where('site_id', $site)->first();
        abort_unless($periode && Gate::allows('lihatIsian', $periode), 404);
    }

    /** @return array<string, mixed> */
    private function ringkas(Document $d): array
    {
        return [
            'id' => $d->id, 'judul' => $d->judul, 'alamat' => $d->alamat(), 'habis' => $d->kedaluwarsa(),
            'ket' => implode(', ', array_filter([$d->url ? 'Tautan' : $d->nama_berkas, $d->tanggal?->translatedFormat('j M Y'), $d->berlaku_sampai ? 'berlaku sampai '.$d->berlaku_sampai->translatedFormat('j M Y') : null, $d->dipakai_count ? "dipakai {$d->dipakai_count} item" : null])),
        ];
    }
}
