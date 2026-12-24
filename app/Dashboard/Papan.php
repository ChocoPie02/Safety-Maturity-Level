<?php

namespace App\Dashboard;

use App\Enums\IzinModul;
use App\Enums\JenisBlok;
use App\Enums\JenisPertanyaan;
use App\Models\Kuesioner;
use App\Models\Module;
use App\Models\Pertanyaan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Susunan dashboard satu kuesioner, disimpan di bagian Builder "dashboard" sebagai draf dan yang sudah terbit.
 *
 * @phpstan-type Blok array{kunci: string, jenis: string, judul: string, lebar: string, ukuran?: string|null, pertanyaan?: list<string>, nilai?: list<string>, menurut?: string|null, target?: float|null, banyak?: int|null, isi?: string|null}
 * @phpstan-type Isi array{judul: string, blok: list<Blok>}
 */
final class Papan
{
    public const LEBAR = ['penuh' => 'Penuh', 'setengah' => 'Setengah', 'sepertiga' => 'Sepertiga'];

    /** @return Isi|null */
    public static function isi(Kuesioner $k, bool $draf = false): ?array
    {
        return $k->isiBagian('dashboard')[$draf ? 'draf' : 'terbit'] ?? null;
    }

    /** @param Isi $draf */
    public static function simpanDraf(Kuesioner $k, array $draf): void
    {
        $k->tulisBagian('dashboard', [...$k->isiBagian('dashboard') ?? [], 'draf' => $draf]);
    }

    /** @return string|null penjelasan jika belum bisa dipublikasikan */
    public static function publikasikan(Kuesioner $k): ?string
    {
        $draf = self::isi($k, true);
        if (! $draf || ! $draf['blok']) {
            return 'Tambahkan paling sedikit satu blok dahulu.';
        }
        foreach ($draf['blok'] as $b) {
            if ($masalah = self::masalah($k, $b)) {
                return "Blok \"{$b['judul']}\": $masalah";
            }
        }
        $k->tulisBagian('dashboard', ['draf' => $draf, 'terbit' => $draf]);

        return null;
    }

    /** Dashboard yang sudah terbit, untuk pengguna dengan izin di modulnya dan site yang sesuai. */
    public static function boleh(User $user, Kuesioner $k): bool
    {
        return $user->bisaModul($k->module, IzinModul::LihatDashboard) && self::isi($k) !== null
            && ($user->semuaSite() || $k->site_id === null || $k->site_id === $user->site_id);
    }

    /** @return Collection<int, Kuesioner> */
    public static function terbit(User $user, Module $modul): Collection
    {
        return Kuesioner::query()->where('module_id', $modul->id)->whereHas('bagianBuilder', fn (Builder $q) => $q->where(['jenis' => 'dashboard', 'is_active' => true]))
            ->with(['module', 'bagianBuilder'])->orderBy('name')->get()->filter(fn (Kuesioner $k) => self::boleh($user, $k))->values()->toBase();
    }

    /** @return Collection<string, Pertanyaan> kunci pertanyaan => pertanyaan */
    public static function soal(Kuesioner $k): Collection
    {
        return $k->pertanyaan()->toBase()->keyBy(fn (Pertanyaan $p) => $p->kunci());
    }

    /**
     * Cara merinci yang berlaku untuk kuesioner ini.
     *
     * @return array<string, string>
     */
    public static function rincian(Kuesioner $k): array
    {
        return [
            'site' => 'Site',
            // Kuesioner dengan ID dan nama tidak menyimpan departemen pengisinya.
            ...($k->punyaIdentitas() ? [] : ['departemen' => 'Departemen']),
            ...($k->kelompok() ? ['kelompok' => 'Kelompok'] : []),
        ];
    }

    /**
     * @param  Blok  $b
     * @return string|null penjelasan jika blok ini belum bisa dihitung
     */
    public static function masalah(Kuesioner $k, array $b): ?string
    {
        $jenis = JenisBlok::tryFrom($b['jenis']);
        if (! $jenis) {
            return 'jenis bloknya tidak dikenal.';
        }
        $soal = self::soal($k);
        $dipilih = $b['pertanyaan'] ?? [];
        $ada = $soal->only($dipilih);
        $ukuran = $b['ukuran'] ?? null;
        if ($ukuran === 'sml') {
            return $k->dinilai() ? null : 'skor SML hanya tersedia di kuesioner SML.';
        }
        if ($ada->count() !== count($dipilih)) {
            return 'pertanyaannya sudah tidak ada. Pilih pertanyaan lain.';
        }
        if ($jenis === JenisBlok::Sebaran || $ukuran === 'persen') {
            $p = $ada->first();
            if (count($dipilih) !== 1 || ! $p?->jenis()->berpilihan()) {
                return 'pilih satu pertanyaan yang jawabannya berupa pilihan.';
            }

            return $ukuran === 'persen' && (! ($b['nilai'] ?? []) || array_diff($b['nilai'], array_map(strval(...), array_keys($p->pilihan())))) ? 'pilih jawaban yang dihitung.' : null;
        }
        if (in_array($b['menurut'] ?? null, ['site', 'departemen', 'kelompok'], true) && ! isset(self::rincian($k)[$b['menurut']])) {
            return 'rincian '.$b['menurut'].' tidak tersedia di kuesioner ini.';
        }
        if (in_array($jenis, [JenisBlok::Teks, JenisBlok::Radar], true) || $ukuran === 'jumlah') {
            return $jenis->cocok($k) ? null : 'perlu paling sedikit 3 bagian yang berisi pertanyaan berskala.';
        }
        if ($ada->contains(fn (Pertanyaan $p) => ! $p->jenis()->berangka())) {
            return 'pertanyaannya tidak bisa dirata-ratakan.';
        }
        if ($ada->contains(fn (Pertanyaan $p) => $p->jenis() === JenisPertanyaan::Angka) && $ada->count() > 1) {
            return 'pertanyaan angka dihitung sendiri, tidak dicampur dengan pertanyaan lain.';
        }
        $berskala = $soal->contains(fn (Pertanyaan $p) => $p->jenis() === JenisPertanyaan::Skala);

        return $dipilih || $berskala || $jenis === JenisBlok::Tabel ? null : 'belum ada pertanyaan berskala.';
    }

    /**
     * Susunan awal yang langsung berisi, untuk diubah sesuai kebutuhan.
     *
     * @return Isi
     */
    public static function awal(Kuesioner $k): array
    {
        $soal = self::soal($k);
        $skala = JenisBlok::Terlemah->cocok($k);
        $blok = [self::baru(['jenis' => 'angka', 'judul' => 'Jumlah jawaban', 'lebar' => 'sepertiga', 'ukuran' => 'jumlah'])];
        if ($skala) {
            $blok[] = self::baru(['jenis' => 'angka', 'judul' => 'Rata-rata penilaian', 'lebar' => 'sepertiga', 'ukuran' => 'rata']);
        }
        if ($ya = $soal->first(fn (Pertanyaan $p) => $p->jenis() === JenisPertanyaan::YaTidak)) {
            $blok[] = self::baru(['jenis' => 'angka', 'judul' => Str::limit($ya->name, 70), 'lebar' => 'sepertiga', 'ukuran' => 'persen', 'pertanyaan' => [$ya->kunci()], 'nilai' => ['ya']]);
        }
        if ($skala) {
            $blok[] = $soal->filter(fn (Pertanyaan $p) => $p->jenis() === JenisPertanyaan::Skala)->count() > 12
                ? self::baru(['jenis' => 'terlemah', 'judul' => 'Nilai paling rendah', 'lebar' => 'penuh', 'banyak' => 5])
                : self::baru(['jenis' => 'batang', 'judul' => 'Rata-rata tiap pertanyaan', 'lebar' => 'penuh', 'ukuran' => 'rata', 'menurut' => 'pertanyaan']);
        }
        foreach ($soal->filter(fn (Pertanyaan $p) => in_array($p->jenis(), [JenisPertanyaan::Tunggal, JenisPertanyaan::Ganda], true))->take(2) as $p) {
            $blok[] = self::baru(['jenis' => 'sebaran', 'judul' => Str::limit($p->name, 70), 'lebar' => 'setengah', 'pertanyaan' => [$p->kunci()]]);
        }
        $blok[] = self::baru(['jenis' => 'tabel', 'judul' => 'Ringkasan tiap site', 'lebar' => 'setengah', 'menurut' => 'site']);

        return ['judul' => $k->name, 'blok' => $blok];
    }

    /**
     * Menyalin susunan kuesioner lain. Pertanyaannya dicocokkan menurut kunci, lalu menurut teks dan jenisnya.
     *
     * @return Isi|null
     */
    public static function salinan(Kuesioner $dari, Kuesioner $ke): ?array
    {
        $isi = self::isi($dari, true);
        if (! $isi) {
            return null;
        }
        [$lama, $baru] = [self::soal($dari), self::soal($ke)];
        $pasang = function (string $kunci) use ($lama, $baru): string {
            $p = $lama->get($kunci);

            return $baru->first(fn (Pertanyaan $x) => $p && $x->jenis() === $p->jenis() && ($x->kunci() === $kunci || Str::lower($x->name) === Str::lower($p->name)))?->kunci() ?? $kunci;
        };

        return ['judul' => $isi['judul'], 'blok' => array_map(fn (array $b) => self::baru([...$b, 'kunci' => null, 'pertanyaan' => array_map($pasang, $b['pertanyaan'] ?? [])]), $isi['blok'])];
    }

    /**
     * @param  array<string, mixed>  $isi
     * @return Blok
     */
    public static function baru(array $isi): array
    {
        $jenis = $isi['jenis'] instanceof JenisBlok ? $isi['jenis'] : JenisBlok::from((string) $isi['jenis']);
        $teks = fn (string $k): ?string => filled($isi[$k] ?? null) ? (string) $isi[$k] : null;
        $daftar = fn (string $k): array => array_values(array_map(strval(...), array_filter((array) ($isi[$k] ?? []), filled(...))));

        return [
            'kunci' => $teks('kunci') ?? Str::lower(Str::random(8)), 'jenis' => $jenis->value, 'judul' => trim((string) $teks('judul')) ?: $jenis->getLabel(),
            'lebar' => isset(self::LEBAR[$isi['lebar'] ?? '']) ? (string) $isi['lebar'] : 'penuh', 'ukuran' => $teks('ukuran'), 'pertanyaan' => $daftar('pertanyaan'), 'nilai' => $daftar('nilai'),
            'menurut' => $teks('menurut'), 'target' => is_numeric($isi['target'] ?? null) ? (float) $isi['target'] : null, 'banyak' => is_numeric($isi['banyak'] ?? null) ? (int) $isi['banyak'] : null, 'isi' => $teks('isi'),
        ];
    }
}
