<?php

use App\Enums\CaraSampel;
use App\Sampling\Sampel;

it('membagi target menurut jumlah karyawan dan membulatkan ke atas', function () {
    $t = Sampel::bagi(CaraSampel::Slovin, 5, ['operator' => 140, 'mekanik' => 45, 'crew' => 15]);
    expect($t)->toBe(['operator' => 94, 'mekanik' => 30, 'crew' => 10])->and(array_sum($t))->toBe(134);
});

it('menghasilkan target yang sama dengan lembar Cal. Sampling untuk 15 orang', function () {
    $t = [
        ...Sampel::bagi(CaraSampel::Slovin, 5, ['a' => 1]),
        ...Sampel::bagi(CaraSampel::Slovin, 5, ['b' => 1, 'c' => 3, 'd' => 1]),
        ...Sampel::bagi(CaraSampel::Slovin, 5, ['e' => 1, 'f' => 3, 'g' => 5]),
    ];
    expect(array_values($t))->toBe([1, 1, 3, 1, 1, 3, 5]);
});

it('menghitung tiap cara', function (CaraSampel $cara, ?float $nilai, int $karyawan, ?int $harap) {
    expect(Sampel::bagi($cara, $nilai, ['x' => $karyawan])['x'])->toBe($harap);
})->with([
    [CaraSampel::Slovin, 5, 200, 134], [CaraSampel::Slovin, 10, 200, 67], [CaraSampel::Semua, null, 200, 200], [CaraSampel::Persen, 25, 200, 50],
    [CaraSampel::Tetap, 30, 200, 30], [CaraSampel::Tetap, 30, 12, 12], [CaraSampel::Tanpa, null, 200, null], [CaraSampel::Slovin, 5, 0, 0],
]);

it('memberi paling sedikit satu untuk jabatan yang ada orangnya, dan tidak melebihi jumlahnya', function () {
    expect(Sampel::bagi(CaraSampel::Tetap, 1, ['a' => 50, 'b' => 1, 'c' => 0]))->toBe(['a' => 1, 'b' => 1, 'c' => 0])
        ->and(Sampel::bagi(CaraSampel::Persen, 100, ['a' => 3, 'b' => 1]))->toBe(['a' => 3, 'b' => 1]);
});
