<?php

namespace Database\Seeders;

use App\Enums\JenisAturan;
use App\Models\ItemRule;
use App\Models\MeasurementItem;
use Illuminate\Database\Seeder;

/**
 * Batas angka untuk 68 item yang rubriknya berupa angka, disalin dari rubriknya.
 * Hanya menambah yang belum ada, jadi perubahan admin tidak tertimpa.
 *
 * Rubrik yang batasnya bertumpuk atau berlubang memakai: 2.4.4 skor 3 mulai 70%, 3.2.6 skor 3 mulai 50%,
 * 4.5.7 dan 4.5.8 masuk skor yang lebih tinggi, 4.5.9 skor 2 untuk 50-69%, 4.9.1-4.9.3 nilai 1,5 masuk skor 4.
 */
class AturanOtomatisSeeder extends Seeder
{
    /** Elemen audit: item => [elemen, nilai maksimum, batas bawah skor 2 sampai 5]. "+" berarti di atas nol. */
    private const SMKP = [
        '1.2.24' => ['III.13', 3, ['+', 2.1, 2.5, 3]], '2.1.3' => ['I', 10, ['+', 5.1, 8.1, 10]], '2.2.8' => ['VII', 5, ['+', 2.1, 4.1, 5]],
        '2.3.2' => ['II.3', 3, ['+', 2.1, 2.5, 3]], '2.3.6' => ['III.12', 16, ['+', 8.1, 12.1, 16]], '2.4.7' => ['III.5', 4, ['+', 2.1, 3.1, 4]],
        '2.5.4' => ['V.1', 20, ['+', 10.1, 15.1, 20]], '2.6.18' => ['III.11', 4, ['+', 2.1, 3.1, 4]], '2.7.7' => ['V.1.2', 4, ['+', 2.1, 3.1, 4]],
        '2.7.16' => ['V.2', 4, ['+', 2.1, 3.1, 4]], '4.1.4' => ['II.2', 15, [1, 6, 11, 15]], '4.2.3' => ['IV.3', 30, [8, 16, 24, 30]],
        '4.3.3' => ['IV.2', 40, [11, 21, 31, 40]], '4.4.5' => ['IV.6.1', 3, ['+', 2.1, 2.5, 3]], '4.5.1' => ['IV.7', 4, ['+', 2.1, 3.1, 4]],
        '4.5.10' => ['IV.4', 16, [5, 9, 13, 16]], '4.6.2' => ['III.9', 4, ['+', 2.1, 3.1, 4]], '4.6.4' => ['III.10.1', 4, ['+', 2.1, 3.1, 4]],
        '4.6.7' => ['III.10.2', 4, ['+', 2.1, 3.1, 4]], '4.7.4' => ['IV.4.5', 4, ['+', 2.1, 3.1, 4]], '4.7.5' => ['IV.4.5', 4, ['+', 2.1, 3.1, 4]],
        '4.8.1' => ['III.8', 4, ['+', 2.1, 3.1, 4]], '4.8.2' => ['IV.9', 4, ['+', 2.1, 3.1, 4]], '4.9.1' => ['IV.8.1', 2, ['+', 1.1, 1.5, 2]],
        '4.9.2' => ['IV.8.2', 2, ['+', 1.1, 1.5, 2]], '4.9.3' => ['IV.8.3', 2, ['+', 1.1, 1.5, 2]], '4.10.2' => ['VI', 3, ['+', 1.1, 2.1, 3]],
    ];

    /** Batas bawah skor 2 sampai 5 dalam persen => item. */
    private const PERSEN = [
        [[50, 70, 80, 95], ['1.2.1', '2.2.18']], [[50, 60, 80, 95], ['2.2.14']],
        [[50, 70, 80, 100], ['1.2.2', '2.2.28', '4.2.2', '4.3.2', '4.5.9']],
        [['+', 70, 80, 100], ['1.2.11', '1.2.13', '1.2.15', '1.2.17', '2.2.4', '2.4.4', '2.4.5', '2.4.6', '2.6.2', '2.6.4', '2.6.12', '2.7.1', '2.7.10', '2.7.12', '2.7.14', '2.8.4', '2.8.5']],
        [['+', 50, 76, 100], ['3.2.6']], [[50, 61, 81, 100], ['4.5.4', '4.5.5', '4.5.6']], [[50, 70, 81, 90], ['4.5.7']], [[50, 70, 78, 85], ['4.5.8']],
        [['+', 51, 81, 100], ['4.6.1', '4.6.3', '4.6.5']],
    ];

    private const SYARAT = [
        '2.4.5' => 'Ada manpower planning yang mempertimbangkan kajian risiko dan persyaratan perundangan.',
        '2.6.2' => 'Pertemuannya terencana dan terdokumentasi.',
        '2.7.12' => 'Ada target yang ditetapkan sebagai bagian dari akuntabilitas.',
        '2.7.14' => 'Ada rencana dan target inspeksi silang.',
        '4.6.5' => 'Ada Training Need Analysis yang dipakai sebagai target.',
    ];

    public function run(): void
    {
        $item = MeasurementItem::query()->doesntHave('aturan')->pluck('id', 'code')->all();
        foreach ($this->semua() as $kode => $aturan) {
            if (isset($item[$kode])) {
                ItemRule::query()->create(['measurement_item_id' => $item[$kode], 'syarat' => self::SYARAT[$kode] ?? null, ...$aturan]);
            }
        }
    }

    /** @return array<string, array<string, mixed>> */
    private function semua(): array
    {
        $hasil = [];
        foreach (self::SMKP as $kode => [$elemen, $maks, $bawah]) {
            $hasil[$kode] = ['jenis' => JenisAturan::Smkp, 'sumber' => $elemen, 'sebutan' => "Nilai audit elemen $elemen", 'maks' => $maks, 'batas' => $this->mulai($bawah)];
        }
        foreach (self::PERSEN as [$bawah, $daftar]) {
            foreach ($daftar as $kode) {
                $hasil[$kode] = ['jenis' => JenisAturan::Persen, 'sebutan' => 'Persentase', 'batas' => $this->mulai($bawah)];
            }
        }
        foreach (['3.2.7' => ['Jumlah kasus serupa atau berulang', [10, 4, 1, 0]], '3.3.3' => ['Jumlah kejadian berbahaya', [10, 4, 1, 0]], '3.3.6' => ['Jumlah kasus penyakit akibat kerja', [5, 3, 1, 0]]] as $kode => [$sebutan, $atas]) {
            $hasil[$kode] = ['jenis' => JenisAturan::Jumlah, 'sebutan' => $sebutan, 'batas' => $this->paling('<=', $atas)];
        }
        foreach (['3.3.1' => ['FR', [0.2, 0.1, 0.06, 0.02]], '3.3.2' => ['SR', [100, 40, 20, 10]], '3.3.4' => ['MFR', [450, 225, 135, 45]], '3.3.5' => ['ASR', [700, 350, 210, 70]]] as $kode => [$sebutan, $atas]) {
            $hasil[$kode] = ['jenis' => JenisAturan::Rasio, 'sebutan' => $sebutan, 'batas' => $this->paling('<', $atas)];
        }

        return $hasil;
    }

    /**
     * @param  list<float|int|string>  $bawah
     * @return array<int, array{tanda: string, nilai: float|int}>
     */
    private function mulai(array $bawah): array
    {
        return array_combine([2, 3, 4, 5], array_map(fn (float|int|string $x) => is_string($x) ? ['tanda' => '>', 'nilai' => 0] : ['tanda' => '>=', 'nilai' => $x], $bawah));
    }

    /**
     * @param  list<float|int>  $atas
     * @return array<int, array{tanda: string, nilai: float|int}>
     */
    private function paling(string $tanda, array $atas): array
    {
        return array_combine([2, 3, 4, 5], array_map(fn (float|int $x) => ['tanda' => $tanda, 'nilai' => $x], $atas));
    }
}
