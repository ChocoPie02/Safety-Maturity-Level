<?php

namespace App\Kuesioner;

use App\Enums\JenisPertanyaan;
use App\Enums\KeadaanLink;
use App\Exceptions\KirimanDitolak;
use App\Models\Department;
use App\Models\Participation;
use App\Models\ResponseContext;
use App\Models\ShareLink;
use Illuminate\Support\Facades\DB;

/** Memeriksa ulang semuanya di server, lalu menyimpan jawaban dan kehadiran secara terpisah. */
class PenerimaJawaban
{
    /** @param array{kirim: string, id?: string|null, nama?: string|null, jabatan?: string|null, departemen?: int|null, umum?: array<string, mixed>, jawab?: array<string, mixed>, detik?: int|null} $isi */
    public function terima(ShareLink $link, array $isi): void
    {
        if ($this->sudahDiterima($isi['kirim'])) {
            return;
        }
        $this->pastikanTerbuka($link);
        // Di luar transaksi, supaya catatan percobaan yang salah tidak ikut dibatalkan.
        $orang = $link->kuesioner->punyaIdentitas()
            ? Pengenalan::kenali($link, (string) ($isi['id'] ?? ''), (string) ($isi['nama'] ?? '')) : null;

        DB::transaction(function () use ($link, $isi, $orang): void {
            // Baris link dikunci, supaya dua kiriman bersamaan tidak melewati batas.
            $link = ShareLink::query()->lockForUpdate()->findOrFail($link->id);

            if ($this->sudahDiterima($isi['kirim'])) {
                return;
            }
            $this->pastikanTerbuka($link);

            $susunan = new Susunan($link->kuesioner, $link);
            $jabatan = $orang ? $susunan->jabatanUntuk($orang) : null;
            $jabatan ??= $susunan->jabatan[$isi['jabatan'] ?? ''] ?? null;
            if ($susunan->jabatan && ! $jabatan) {
                throw new KirimanDitolak('Pilih jabatan dahulu.', 'isian');
            }
            $departemen = $link->department ?? $orang?->department;
            if (! $departemen) {
                $departemen = Department::query()->where('is_active', true)->find($isi['departemen'] ?? 0)
                    ?? throw new KirimanDitolak('Pilih departemen dahulu.', 'isian');
            }

            $umum = [];
            foreach ($susunan->umum as $u) {
                $nilai = $isi['umum'][$u['kunci']] ?? null;
                if (! in_array($nilai, $u['pilihan'], true)) {
                    throw new KirimanDitolak("Pilih {$u['label']} dahulu.", 'isian');
                }
                $umum[$u['kunci']] = ['label' => $u['label'], 'nilai' => $nilai];
            }

            $jawab = $isi['jawab'] ?? [];
            $butir = [];
            $skala = [];
            foreach ($susunan->yangMuncul($jabatan['kelompok'] ?? null, $jawab) as $p) {
                $mentah = $jawab[$p->kunci()] ?? null;
                $kosong = $mentah === null || $mentah === [] || (is_string($mentah) && trim($mentah) === '');
                $nilai = $kosong ? null : $p->jenis()->rapikan($mentah, $p->options ?? []);
                if ($kosong ? $p->opsi('is_required', true) : $nilai === null) {
                    throw new KirimanDitolak('Ada pertanyaan yang belum dijawab dengan benar. Periksa lagi jawaban Anda.', 'isian');
                }
                if ($nilai !== null) {
                    $skala = $p->jenis() === JenisPertanyaan::Skala ? [...$skala, $nilai] : $skala;
                    $butir[] = ['form_id' => $link->form_id, 'field_id' => $p->id, 'response' => $nilai];
                }
            }

            if ($orang && ! Participation::query()->insertOrIgnore([
                'form_id' => $link->form_id, 'employee_id' => $orang->id, 'period_id' => $link->period_id ?? 0, 'jabatan' => $jabatan['kunci'] ?? null, 'jabatan_nama' => $jabatan['nama'] ?? $orang->position?->name, 'tanggal' => today(),
            ])) {
                throw new KirimanDitolak('ID ini sudah mengisi kuesioner. Terima kasih.', 'sudah_mengisi');
            }

            $respon = $link->kuesioner->responses()->make(['status' => 'NEW']);
            if ($orang) {
                // Jam pengisian tidak disimpan, supaya jawaban tidak bisa dicocokkan dengan daftar hadir.
                $respon->forceFill(['created_at' => today(), 'updated_at' => today()]);
            }
            $respon->save();
            $respon->fieldsResponses()->createMany($butir);
            // Jawaban SML hanya menyimpan kelompok. Jabatan dan departemen ada di daftar hadir, yang tidak terhubung ke jawaban.
            $rinci = ! ($orang && $link->period_id);
            ResponseContext::query()->create([
                'response_id' => $respon->id, 'share_link_id' => $link->id, 'period_id' => $link->period_id, 'kunci_kirim' => $isi['kirim'],
                'site_id' => $link->site_id, 'site_name' => $link->site->name,
                'department_id' => $rinci ? $departemen->id : null, 'department_name' => $rinci ? $departemen->name : null,
                'kelompok' => $jabatan['kelompok'] ?? null, 'kelompok_nama' => $jabatan ? $link->kuesioner->kelompok()[$jabatan['kelompok']] ?? null : null,
                'jabatan' => $rinci ? $jabatan['kunci'] ?? null : null, 'jabatan_nama' => $rinci ? $jabatan['nama'] ?? null : null,
                'data_umum' => $umum, 'tanda' => TandaJawaban::untuk($skala, $isi['detik'] ?? null) ?: null,
            ]);
            $link->increment('terpakai');
        }, 3);
    }

    /** Sinyal terputus setelah tersimpan: kiriman ulang dari HP yang sama tidak dihitung dua kali. */
    private function sudahDiterima(string $kirim): bool
    {
        return ResponseContext::query()->where('kunci_kirim', $kirim)->exists();
    }

    private function pastikanTerbuka(ShareLink $link): void
    {
        $keadaan = $link->keadaan();
        if ($keadaan !== KeadaanLink::Terbuka) {
            throw new KirimanDitolak($keadaan->pesan()['isi'], 'ditutup');
        }
    }
}
