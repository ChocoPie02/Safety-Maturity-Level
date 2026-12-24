<?php

namespace App\Services;

use App\Enums\KelompokSasaran;
use App\Enums\Metode;
use App\Models\AssessmentPeriod;
use App\Models\AssessmentScore;
use App\Models\Document;
use App\Penilaian\HasilPeriode;
use App\Skor\MaturityLevel;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Rekap Excel untuk assessor dan auditor. Tidak memuat jawaban perorangan. */
class RekapSml
{
    public static function unduh(AssessmentPeriod $p): BinaryFileResponse
    {
        $berkas = (string) tempnam(sys_get_temp_dir(), 'rekap');
        self::tulis($p, $berkas);

        return response()->download($berkas, LaporanPdf::nama($p, 'xlsx'), ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend();
    }

    private static function tulis(AssessmentPeriod $p, string $berkas): void
    {
        $h = HasilPeriode::tampil($p);
        $w = new Writer(new Options);
        $w->openToFile($berkas);
        $tebal = (new Style)->setFontBold();
        // Tulisan selalu disimpan sebagai teks, supaya yang diawali = tidak dijalankan Excel sebagai rumus.
        $baris = fn (array $isi, ?Style $gaya = null) => $w->addRow(new Row(array_map(
            fn (mixed $x): Cell => is_int($x) || is_float($x) ? new NumericCell($x, null) : new StringCell((string) $x, null), $isi,
        ), $gaya));
        $lembar = function (string $nama, array $kepala, bool $pertama = false) use ($w, $baris, $tebal): void {
            ($pertama ? $w->getCurrentSheet() : $w->addNewSheetAndMakeItCurrent())->setName($nama);
            $baris($kepala, $tebal);
        };
        $kategori = fn (?int $l): string => $l ? MaturityLevel::from($l)->name : '';
        $metode = Metode::cases();

        $lembar('Ringkasan', ['Data', 'Isi'], true);
        foreach ([
            ['Site', $p->site->name], ['Periode', $p->nama], ['Mulai', $p->mulai->format('Y-m-d')], ['Selesai', $p->selesai->format('Y-m-d')], ['Status', $p->status->getLabel()],
            ['Skor (%)', $h['persen'] ?? ''], ['Kategori', $kategori($h['level'])], ['Butir terisi', $h['butir']['terisi']], ['Butir N/A', $h['butir']['na']], ['Butir kosong', $h['butir']['kosong']], ['Versi rumus', $h['versi_rumus']],
        ] as $b) {
            $baris($b);
        }

        $lembar('Parameter', ['Indikator', 'Kode', 'Parameter', 'Bobot (%)', 'Capaian (%)', 'Kategori', 'Butir kosong', 'Asal hasil']);
        foreach ($h['indikator'] as $i) {
            foreach ($i['parameter'] as $x) {
                $baris(["{$i['kode']} {$i['nama']}", $x['kode'], $x['nama'], round($x['bobot'] * 100, 2), $x['persen'] ?? ($x['kosong'] ? '' : 'N/A'), $kategori($x['level']), $x['kosong'], $i['asal']['periode'] ?? 'Periode ini']);
            }
        }

        $lembar('Item', ['Kode', 'Item', 'Capaian (%)', ...array_map(fn (Metode $m) => $m->getLabel(), $metode), 'Jumlah jawaban kuesioner', 'Butir kosong']);
        foreach ($h['indikator'] as $i) {
            foreach ($i['parameter'] as $par) {
                foreach ($par['item'] as $x) {
                    $n = $x['metode']['KS']['n'] ?? 0;
                    $sedikit = $n > 0 && $n < EksporJawaban::MINIMAL;
                    $baris([$x['kode'], $x['nama'], $x['persen'] ?? '', ...array_map(function (Metode $m) use ($x, $sedikit): float|string {
                        $d = $x['metode'][$m->value] ?? null;

                        return match (true) {
                            ! $d => '', $m === Metode::Kuesioner && $sedikit => 'Disamarkan', $d['rata'] !== null => round($d['rata'], 4), $d['na'] => 'N/A', default => 'Kosong',
                        };
                    }, $metode), $sedikit ? 'Kurang dari '.EksporJawaban::MINIMAL : ($n ?: ''), $x['kosong']]);
                }
            }
        }

        $lembar('Isian assessor', ['Kode', 'Cara', 'Kelompok', 'Tanggal', 'Lokasi', 'Skor', 'Justifikasi', 'Skor otomatis', 'Alasan mengganti', 'Foto', 'Dokumen']);
        $skor = AssessmentScore::query()->with(['butir.item', 'isian', 'bukti.dokumen'])->withCount('foto')->where('sah', true)->whereIn('session_id', $p->isian()->dihitung()->select('id'))->get();
        foreach ($skor->sortBy(['butir.item.sort', 'id']) as $s) {
            $k = $s->isian->kelompok;
            $baris([
                $s->butir->item->code, $s->butir->metode->getLabel(), $k === KelompokSasaran::Umum ? '' : $k->getLabel(), $s->isian->tanggal->format('Y-m-d'), $s->isian->lokasi, $s->na ? 'N/A' : (int) $s->skor,
                $s->catatan, $s->skor_otomatis ?? '', $s->alasan_ganti, (int) $s->getAttribute('foto_count'), $s->bukti->map(fn ($b) => $b->dokumen->judul)->implode("\n"),
            ]);
        }

        $lembar('Dokumen', ['Judul', 'Berkas atau tautan', 'Tanggal', 'Berlaku sampai', 'Dipakai untuk item']);
        $pakai = [];
        foreach ($skor as $s) {
            foreach ($s->bukti as $b) {
                $pakai[$b->document_id][] = $s->butir->item->code;
            }
        }
        foreach (Document::query()->whereIn('id', array_keys($pakai))->orderBy('judul')->get() as $d) {
            $baris([$d->judul, $d->url ?? $d->nama_berkas, $d->tanggal?->format('Y-m-d'), $d->berlaku_sampai?->format('Y-m-d'), implode(', ', array_unique($pakai[$d->id]))]);
        }

        $lembar('Program', ['Kode', 'Parameter', 'Capaian (%)', 'Dampak (poin)', 'Tindakan', 'Penanggung jawab', 'Tenggat', 'Status', 'Catatan']);
        foreach ($p->program()->with('parameter')->get() as $x) {
            $baris([$x->parameter->code, $x->parameter->name, $x->persen, $x->dampak, $x->tindakan, $x->penanggung_jawab, $x->tenggat?->format('Y-m-d'), $x->sebutanStatus(), $x->catatan]);
        }
        $w->close();
    }
}
