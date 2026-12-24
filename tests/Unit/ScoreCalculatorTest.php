<?php

use App\Skor\MaturityLevel;
use App\Skor\ScoreCalculator;

/** Dua indikator, tiga parameter, empat item, tujuh butir. Semuanya karangan. */
function standarUji(): array
{
    $b = fn (int $id, string $m, string $k = 'umum') => ['id' => $id, 'metode' => $m, 'kelompok' => $k];
    $item = fn (string $kode, array $butir) => ['kode' => $kode, 'nama' => "Item $kode", 'butir' => $butir];

    return [
        ['kode' => '1', 'nama' => 'Satu', 'bobot' => 0.6, 'parameter' => [
            ['kode' => '1.1', 'nama' => 'A', 'bobot' => 0.4, 'item' => [
                $item('1.1.1', [$b(1, 'KS', 'pekerja'), $b(2, 'KS', 'pengawas'), $b(3, 'TD')]),
                $item('1.1.2', [$b(4, 'TD')]),
            ]],
            ['kode' => '1.2', 'nama' => 'B', 'bobot' => 0.2, 'item' => [$item('1.2.1', [$b(5, 'OBS'), $b(6, 'TD')])]],
        ]],
        ['kode' => '2', 'nama' => 'Dua', 'bobot' => 0.4, 'parameter' => [
            ['kode' => '2.1', 'nama' => 'C', 'bobot' => 0.4, 'item' => [$item('2.1.1', [$b(7, 'TD')])]],
        ]],
    ];
}

function hitungUji(array $skor): array
{
    return (new ScoreCalculator)->hitung(standarUji(), array_map(fn (array $s) => ['butir' => $s[0], 'skor' => $s[1], 'na' => $s[1] === null], $skor));
}

it('menghasilkan angka yang sama dengan hitungan tangan', function () {
    // 1.1.1: KS (5+4+3)/3 = 4, TD 2, capaian 6/10 = 0,6. 1.1.2: 5/5 = 1. Parameter 1.1 = 0,8, nilai 0,32.
    // 1.2.1: OBS 3, TD N/A, capaian 0,6, nilai 0,12. 2.1.1: 2/5 = 0,4, nilai 0,16. Total 0,60.
    $h = hitungUji([[1, 5], [1, 4], [2, 3], [3, 2], [4, 5], [5, 3], [6, null], [7, 2]]);

    expect($h['persen'])->toBe(60.0)->and($h['level'])->toBe(MaturityLevel::Reaktif->value)->and($h['sementara'])->toBeFalse()
        ->and($h['butir'])->toBe(['total' => 7, 'terisi' => 7, 'na' => 1, 'kosong' => 0])
        ->and($h['indikator'][0]['parameter'][0]['persen'])->toBe(80.0)
        ->and($h['indikator'][0]['parameter'][0]['item'][0]['metode']['KS'])->toMatchArray(['rata' => 4.0, 'n' => 3])
        ->and($h['indikator'][0]['parameter'][0]['item'][0]['metode']['KS']['kelompok']['pekerja'])->toEqual(['rata' => 4.5, 'n' => 2])
        ->and($h['indikator'][0]['persen'])->toBe(73.33)->and($h['indikator'][1]['persen'])->toBe(40.0);
});

it('mengeluarkan bobot parameter yang seluruhnya N/A', function () {
    $h = hitungUji([[1, 5], [2, 5], [3, 5], [4, 5], [5, 4], [6, 4], [7, null]]);
    expect($h['persen'])->toBe(93.33)->and($h['bobot_aktif'])->toEqualWithDelta(0.6, 1e-9)->and($h['sementara'])->toBeFalse()->and($h['indikator'][1]['persen'])->toBeNull();
});

it('menandai skor sementara jika ada butir yang belum diisi', function () {
    $h = hitungUji([[3, 4]]);
    expect($h['persen'])->toBe(80.0)->and($h['sementara'])->toBeTrue()->and($h['butir']['terisi'])->toBe(1)->and($h['butir']['kosong'])->toBe(6)
        ->and($h['indikator'][0]['parameter'][0]['kosong'])->toBe(3);
});

it('memberi 100% untuk semua skor 5 dan 20% untuk semua skor 1', function (int $skor, float $persen) {
    expect(hitungUji(array_map(fn (int $n) => [$n, $skor], range(1, 7)))['persen'])->toBe($persen);
})->with([[5, 100.0], [1, 20.0]]);

it('tidak gagal saat semuanya kosong', function () {
    $h = hitungUji([]);
    expect($h['persen'])->toBeNull()->and($h['level'])->toBeNull()->and($h['butir']['kosong'])->toBe(7);
});

it('tidak mengubah skor item lain saat satu butir N/A', function () {
    $isi = [[1, 5], [2, 3], [3, 2], [4, 5], [5, 3], [7, 2]];
    expect(hitungUji([...$isi, [6, null]])['indikator'][0]['parameter'][0])->toBe(hitungUji($isi)['indikator'][0]['parameter'][0]);
});

it('menolak skor di luar 1 sampai 5', function (int $skor) {
    hitungUji([[1, $skor]]);
})->with([0, 6, -1])->throws(InvalidArgumentException::class);

it('memakai indikator dari penilaian penuh sebelumnya pada penilaian sebagian', function () {
    $hitung = new ScoreCalculator;
    $lama = hitungUji(array_map(fn (int $n) => [$n, 5], range(1, 7)));
    $baru = $hitung->hitung([standarUji()[1]], [['butir' => 7, 'skor' => 2]]);
    $h = $hitung->lengkapi($baru, $lama, ['periode' => 'Penuh 2025', 'tanggal' => '2025-01-01']);

    // Indikator 1 lama 100% x 0,6 ditambah indikator 2 baru 40% x 0,4.
    expect($h['persen'])->toBe(76.0)->and($h['butir']['total'])->toBe(1)
        ->and($h['indikator'][0]['asal'])->toBe(['periode' => 'Penuh 2025', 'tanggal' => '2025-01-01'])->and($h['indikator'][1]['asal'])->toBeNull();
});

it('memakai batas kategori yang benar', function (float $persen, MaturityLevel $level) {
    expect(MaturityLevel::dari($persen))->toBe($level);
})->with([
    [49.99, MaturityLevel::Dasar], [50.0, MaturityLevel::Reaktif], [69.99, MaturityLevel::Reaktif], [70.0, MaturityLevel::Terencana],
    [79.99, MaturityLevel::Terencana], [80.0, MaturityLevel::Proaktif], [89.99, MaturityLevel::Proaktif], [90.0, MaturityLevel::Resilient],
]);

it('memberi kategori dari angka yang sudah dibulatkan', function () {
    // 69,9951% dibulatkan menjadi 70,00%, jadi kategorinya Terencana.
    expect(MaturityLevel::dari((float) ScoreCalculator::persen(0.699951)))->toBe(MaturityLevel::Terencana);
});
