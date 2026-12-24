<?php

namespace App\Http\Controllers;

use App\Enums\KeadaanLink;
use App\Exceptions\KirimanDitolak;
use App\Kuesioner\PenerimaJawaban;
use App\Kuesioner\Pengenalan;
use App\Kuesioner\Susunan;
use App\Models\Kuesioner;
use App\Models\ShareLink;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Halaman responden. Tidak memakai login, sesi, atau cookie. */
class IsiController extends Controller
{
    public function buka(string $token): View|Response
    {
        $link = ShareLink::query()->firstWhere('token', $token);
        $keadaan = $link?->keadaan() ?? KeadaanLink::Ditutup;
        if (! $link || $keadaan !== KeadaanLink::Terbuka) {
            return response()->view('isi.pesan', $keadaan->pesan(), $link ? 403 : 404);
        }
        $susunan = new Susunan($link->kuesioner, $link);
        if (! $susunan->pertanyaan) {
            return response()->view('isi.pesan', ['judul' => 'Kuesioner belum siap', 'isi' => 'Belum ada pertanyaan yang bisa diisi. Coba lagi nanti.'], 403);
        }

        return view('isi.kuesioner', ['data' => $susunan->untukLayar($link), 'alamat' => ['kenal' => route('isi.kenal', $token), 'kirim' => route('isi.kirim', $token), 'kunci' => $token]]);
    }

    public function kenal(Request $request, string $token): JsonResponse
    {
        $link = $this->link($token);
        $isi = $request->validate(['id' => ['required', 'string', 'max:30'], 'nama' => ['required', 'string', 'max:255']]);
        $orang = Pengenalan::kenali($link, $isi['id'], $isi['nama']);

        return response()->json(['jabatan' => (new Susunan($link->kuesioner, $link))->jabatanUntuk($orang)['kunci'] ?? null]);
    }

    public function kirim(Request $request, string $token, PenerimaJawaban $penerima): JsonResponse
    {
        $link = ShareLink::query()->firstWhere('token', $token) ?? $this->tutup(KeadaanLink::Ditutup);
        $isi = $request->validate([
            'kirim' => ['required', 'uuid'], 'id' => ['nullable', 'string', 'max:30'], 'nama' => ['nullable', 'string', 'max:255'],
            'jabatan' => ['nullable', 'string', 'max:12'], 'departemen' => ['nullable', 'integer'], 'umum' => ['array', 'max:50'], 'jawab' => ['array', 'max:1000'], 'detik' => ['nullable', 'integer'],
        ]);
        try {
            $penerima->terima($link, $isi);
        } catch (KirimanDitolak $e) {
            // Kuesioner bisa berubah sejak dibuka, jadi layar responden menerima susunan terbaru.
            return $this->tolak($e, $e->sebab === 'isian' ? (new Susunan($link->kuesioner()->firstOrFail(), $link))->untukLayar($link) : null);
        }

        return response()->json(['terkirim' => true]);
    }

    /** Dilihat admin di dalam Builder. Tidak ada yang dikirim atau disimpan. */
    public function pratinjau(Kuesioner $kuesioner): View
    {
        Gate::authorize('view', $kuesioner);

        return view('isi.kuesioner', ['data' => (new Susunan($kuesioner))->untukLayar(null), 'alamat' => ['kunci' => "pratinjau-{$kuesioner->id}"]]);
    }

    private function link(string $token): ShareLink
    {
        $link = ShareLink::query()->firstWhere('token', $token);
        $keadaan = $link?->keadaan() ?? KeadaanLink::Ditutup;

        return $link && $keadaan === KeadaanLink::Terbuka ? $link : $this->tutup($keadaan);
    }

    private function tutup(KeadaanLink $keadaan): never
    {
        throw new KirimanDitolak($keadaan->pesan()['isi'], 'ditutup');
    }

    /** @param array<string, mixed>|null $data */
    public static function tolak(KirimanDitolak $e, ?array $data = null): JsonResponse
    {
        return response()->json(['pesan' => $e->getMessage(), 'sebab' => $e->sebab, 'data' => $data], $e->sebab === 'ditutup' ? 403 : 422);
    }
}
