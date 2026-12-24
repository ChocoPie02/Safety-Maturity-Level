<?php

namespace App\Skor;

use InvalidArgumentException;

/**
 * Satu-satunya rumus skor SML. Tidak membaca database, jadi hasilnya bisa diulang dari data yang sama.
 *
 * 1. Rata-rata tiap metode di satu item, dari semua skor yang sah.
 * 2. Capaian item = jumlah rata-rata itu / (5 x jumlah metode yang punya skor).
 * 3. Capaian parameter = rata-rata capaian itemnya, lalu dikali bobot.
 * 4. Skor = jumlah nilai parameter / jumlah bobot parameter yang punya skor.
 *
 * @phpstan-type Butir array{id: int, metode: string, kelompok: string}
 * @phpstan-type Item array{kode: string, nama: string, butir: list<Butir>}
 * @phpstan-type Parameter array{kode: string, nama: string, bobot: float, item: list<Item>}
 * @phpstan-type Indikator array{kode: string, nama: string, bobot: float, parameter: list<Parameter>}
 * @phpstan-type Skor array{butir: int, skor: int|null, na?: bool}
 * @phpstan-type Rata array{rata: float, n: int}
 * @phpstan-type HasilMetode array{rata: float|null, n: int, na: bool, kelompok: array<string, Rata>}
 * @phpstan-type HasilItem array{kode: string, nama: string, capaian: float|null, persen: float|null, metode: array<string, HasilMetode>, kosong: int}
 * @phpstan-type HasilParameter array{kode: string, nama: string, bobot: float, capaian: float|null, persen: float|null, nilai: float|null, level: int|null, kosong: int, item: list<HasilItem>}
 * @phpstan-type HasilIndikator array{kode: string, nama: string, bobot: float, bobot_aktif: float, nilai: float, persen: float|null, level: int|null, asal: array{periode: string, tanggal: string}|null, parameter: list<HasilParameter>}
 * @phpstan-type Kelengkapan array{total: int, terisi: int, na: int, kosong: int}
 * @phpstan-type Hasil array{versi_rumus: int, persen: float|null, level: int|null, nilai: float, bobot_aktif: float, sementara: bool, butir: Kelengkapan, indikator: list<HasilIndikator>}
 */
final class ScoreCalculator
{
    /** Dinaikkan setiap kali rumusnya berubah. Hasil yang sudah terbit menyimpan versinya. */
    public const VERSI = 1;

    /**
     * @param  list<Indikator>  $standar
     * @param  iterable<Skor>  $skor
     * @return Hasil
     */
    public function hitung(array $standar, iterable $skor): array
    {
        $masuk = $this->kelompokkan($skor);
        $butir = ['total' => 0, 'terisi' => 0, 'na' => 0, 'kosong' => 0];
        $indikator = [];

        foreach ($standar as $i) {
            $parameter = [];
            foreach ($i['parameter'] as $p) {
                $item = [];
                foreach ($p['item'] as $x) {
                    $item[] = $this->item($x, $masuk, $butir);
                }
                $capaian = $this->rata(array_column($item, 'capaian'));
                $parameter[] = [
                    'kode' => $p['kode'], 'nama' => $p['nama'], 'bobot' => $p['bobot'], 'capaian' => $capaian, 'persen' => self::persen($capaian),
                    'nilai' => $capaian === null ? null : $capaian * $p['bobot'], 'level' => self::level($capaian),
                    'kosong' => array_sum(array_column($item, 'kosong')), 'item' => $item,
                ];
            }
            $aktif = array_filter($parameter, fn (array $p) => $p['capaian'] !== null);
            $nilai = (float) array_sum(array_column($aktif, 'nilai'));
            $bobot = (float) array_sum(array_column($aktif, 'bobot'));
            $indikator[] = [
                'kode' => $i['kode'], 'nama' => $i['nama'], 'bobot' => $i['bobot'], 'bobot_aktif' => $bobot, 'nilai' => $nilai,
                'persen' => $aktif ? self::persen($nilai / $bobot) : null, 'level' => $aktif ? self::level($nilai / $bobot) : null, 'asal' => null, 'parameter' => $parameter,
            ];
        }

        return $this->total($indikator, $butir);
    }

    /**
     * Penilaian sebagian: indikator yang tidak dinilai memakai hasil penilaian penuh sebelumnya.
     *
     * @param  Hasil  $baru
     * @param  Hasil  $lama
     * @param  array{periode: string, tanggal: string}  $asal
     * @return Hasil
     */
    public function lengkapi(array $baru, array $lama, array $asal): array
    {
        $indikator = array_column($baru['indikator'], null, 'kode');
        foreach ($lama['indikator'] as $i) {
            // Hasil lama yang juga meminjam tetap menyebut asal pertamanya.
            $indikator[$i['kode']] ??= ['asal' => $i['asal'] ?? $asal] + $i;
        }
        ksort($indikator);

        return $this->total(array_values($indikator), $baru['butir']);
    }

    /**
     * @param  list<HasilIndikator>  $indikator
     * @param  Kelengkapan  $butir
     * @return Hasil
     */
    private function total(array $indikator, array $butir): array
    {
        $nilai = (float) array_sum(array_column($indikator, 'nilai'));
        $bobot = (float) array_sum(array_column($indikator, 'bobot_aktif'));
        $total = $bobot > 0 ? $nilai / $bobot : null;

        return [
            'versi_rumus' => self::VERSI, 'persen' => self::persen($total), 'level' => self::level($total), 'nilai' => $nilai, 'bobot_aktif' => $bobot,
            'sementara' => $butir['kosong'] > 0, 'butir' => $butir, 'indikator' => $indikator,
        ];
    }

    /**
     * @param  iterable<Skor>  $skor
     * @return array<int, array{skor: list<int>, na: bool}>
     */
    private function kelompokkan(iterable $skor): array
    {
        $hasil = [];
        foreach ($skor as $s) {
            $na = $s['na'] ?? false;
            if ($s['skor'] === null && ! $na) {
                continue;
            }
            if ($na ? $s['skor'] !== null : ($s['skor'] < 1 || $s['skor'] > 5)) {
                throw new InvalidArgumentException("Skor untuk butir {$s['butir']} harus 1 sampai 5, atau N/A tanpa angka.");
            }
            $hasil[$s['butir']] ??= ['skor' => [], 'na' => false];
            $na ? $hasil[$s['butir']]['na'] = true : $hasil[$s['butir']]['skor'][] = $s['skor'];
        }

        return $hasil;
    }

    /**
     * @param  Item  $item
     * @param  array<int, array{skor: list<int>, na: bool}>  $masuk
     * @param  Kelengkapan  $jumlah
     * @return HasilItem
     */
    private function item(array $item, array $masuk, array &$jumlah): array
    {
        $kosong = 0;
        $kumpul = [];
        $metode = [];
        foreach ($item['butir'] as $b) {
            $jumlah['total']++;
            $isi = $masuk[$b['id']] ?? null;
            $jumlah[$isi ? 'terisi' : 'kosong']++;
            $kosong += $isi ? 0 : 1;
            $skor = $isi['skor'] ?? [];
            $jumlah['na'] += $isi && ! $skor ? 1 : 0;

            $metode[$b['metode']] ??= ['rata' => null, 'n' => 0, 'na' => true, 'kelompok' => []];
            $kumpul[$b['metode']] = [...$kumpul[$b['metode']] ?? [], ...$skor];
            $metode[$b['metode']]['na'] = $metode[$b['metode']]['na'] && $isi && ! $skor;
            if ($skor) {
                $metode[$b['metode']]['kelompok'][$b['kelompok']] = ['rata' => array_sum($skor) / count($skor), 'n' => count($skor)];
            }
        }
        foreach ($kumpul as $m => $skor) {
            $metode[$m]['n'] = count($skor);
            $metode[$m]['rata'] = $skor ? array_sum($skor) / count($skor) : null;
        }
        $rata = $this->rata(array_column($metode, 'rata'));
        $capaian = $rata === null ? null : $rata / 5;

        return ['kode' => $item['kode'], 'nama' => $item['nama'], 'capaian' => $capaian, 'persen' => self::persen($capaian), 'metode' => $metode, 'kosong' => $kosong];
    }

    /** @param array<int, float|null> $angka yang kosong tidak ikut dihitung */
    private function rata(array $angka): ?float
    {
        $ada = array_filter($angka, fn (?float $x) => $x !== null);

        return $ada ? array_sum($ada) / count($ada) : null;
    }

    public static function persen(?float $capaian): ?float
    {
        return $capaian === null ? null : round($capaian * 100, 2);
    }

    private static function level(?float $capaian): ?int
    {
        return $capaian === null ? null : MaturityLevel::dari((float) self::persen($capaian))->value;
    }
}
