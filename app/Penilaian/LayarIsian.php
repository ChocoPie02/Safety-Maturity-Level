<?php

namespace App\Penilaian;

use App\Enums\Metode;
use App\Models\AssessmentPhoto;
use App\Models\AssessmentScore;
use App\Models\AssessmentSession;
use App\Models\EvidenceLink;
use App\Models\ItemMethod;
use App\Models\ItemRule;
use App\Skor\MaturityLevel;
use App\Skor\SkorOtomatis;

/** Bentuk data yang dibaca kerja.js. */
class LayarIsian
{
    /** @return array<string, mixed> */
    public static function data(AssessmentSession $s, bool $ubah): array
    {
        $skor = $s->skor()->with(['foto', 'bukti.dokumen', 'user'])->get()->keyBy('item_method_id');
        $lalu = TinjauanBersama::skorLalu($s);
        $ganda = self::catatanLain($s);
        $butir = $s->butir()->with(['item.aturan', 'item.parameter'])->get()->sortBy(['item.sort', 'id']);

        return [
            'id' => $s->id, 'pengguna' => auth()->id(), 'metode' => $s->metode?->value, 'bersama' => $s->bersama(), 'terkirim' => $s->terkirim(), 'ubah' => $ubah,
            'latihan' => $s->calibration_id !== null, 'foto' => $s->perluLokasi() || $s->bersama(), 'dokumen' => $s->bersama(), 'maks_foto' => Foto::MAKS,
            'tanya_dokumen' => $s->bersama() ? 'Skor 4 dan 5 memerlukan dokumen.' : ($s->perluLokasi() ? 'Skor 4 dan 5 memerlukan catatan atau foto.' : 'Skor 4 dan 5 memerlukan justifikasi.'),
            'level' => array_map(fn (MaturityLevel $l) => $l->name, MaturityLevel::cases()),
            'alamat' => ['isian' => route('kerja.isian', $s), 'dokumen' => route('kerja.dokumen', $s->period_id), 'smkp' => route('kerja.smkp', $s->period_id)],
            'butir' => array_values($butir->map(fn (ItemMethod $b) => [
                'id' => $b->id, 'kode' => $b->item->code, 'nama' => $b->item->name, 'parameter' => "{$b->item->parameter->code} {$b->item->parameter->name}",
                'metode' => $s->calibration_id ? $b->judul() : null, 'tanya' => $b->pertanyaan, 'rubrik' => array_values($b->item->rubrik()),
                'dokumen' => $b->metode === Metode::Dokumen ? $b->item->dokumen : null, 'aturan' => self::aturan(Isian::aturan($b)),
                'ganda' => $ganda[$b->measurement_item_id] ?? [], 'lalu' => self::lalu($lalu->get($b->id)),
                'isi' => ($x = $skor->get($b->id)) ? self::isi($x->setRelation('butir', $b)->setRelation('isian', $s)) : null,
            ])->all()),
        ];
    }

    /** @return array<string, mixed> */
    public static function isi(AssessmentScore $x): array
    {
        return [
            'skor' => $x->skor, 'na' => $x->na, 'catatan' => $x->catatan, 'angka' => $x->angka, 'skor_otomatis' => $x->skor_otomatis, 'alasan_ganti' => $x->alasan_ganti,
            'sah' => $x->sah, 'kurang' => $x->skor !== null || $x->na ? Isian::kurang($x) : [], 'versi' => $x->versi,
            'oleh' => $x->user ? "{$x->user->name}, {$x->updated_at->translatedFormat('j M Y, H.i')}" : null,
            'foto' => array_values($x->foto->map(fn (AssessmentPhoto $f) => ['id' => $f->id, 'alamat' => route('kerja.foto', $f)])->all()),
            'bukti' => array_values($x->bukti->map(fn (EvidenceLink $b) => [
                'id' => $b->document_id, 'judul' => $b->dokumen->judul, 'alamat' => $b->dokumen->alamat(), 'habis' => $b->dokumen->kedaluwarsa(), 'tinjau' => $b->perlu_ditinjau,
            ])->all()),
        ];
    }

    /** @return array<string, mixed>|null */
    private static function aturan(?ItemRule $r): ?array
    {
        return $r ? ['jenis' => $r->jenis->value, 'sebutan' => $r->sebutan, 'syarat' => $r->syarat, 'batas' => array_map(fn (int $n) => SkorOtomatis::batas($r, $n), [1, 2, 3, 4, 5])] : null;
    }

    /** @return array{skor: string, catatan: string|null}|null */
    private static function lalu(?AssessmentScore $x): ?array
    {
        return $x ? ['skor' => $x->na ? 'N/A' : (string) $x->skor, 'catatan' => $x->catatan] : null;
    }

    /**
     * Item yang ditanyakan di FGD dan wawancara kepada kelompok yang sama: tampilkan catatannya, bukan skornya.
     *
     * @return array<int, list<array{judul: string, catatan: string}>>
     */
    private static function catatanLain(AssessmentSession $s): array
    {
        $lain = match ($s->metode) {
            Metode::Fgd => Metode::Wawancara, Metode::Wawancara => Metode::Fgd, default => null
        };
        $hasil = [];
        foreach ($lain && ! $s->calibration_id ? AssessmentScore::query()->with(['butir', 'isian'])->whereNotNull('catatan')->where('na', false)
            ->whereHas('isian', fn ($q) => $q->where(['period_id' => $s->period_id, 'metode' => $lain, 'kelompok' => $s->kelompok])->dihitung())
            ->whereIn('item_method_id', ItemMethod::query()->where(['metode' => $lain, 'kelompok' => $s->kelompok])->select('id'))->get() : [] as $x) {
            $hasil[$x->butir->measurement_item_id][] = ['judul' => "{$x->isian->judul()}, {$x->isian->tanggal->translatedFormat('j M Y')}", 'catatan' => (string) $x->catatan];
        }

        return $hasil;
    }
}
