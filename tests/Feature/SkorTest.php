<?php

use App\Enums\Peran;
use App\Filament\Pages\SimulasiSkor;
use App\Skor\DataContoh;
use App\Skor\ScoreCalculator;
use App\Skor\Standar;

use function Pest\Laravel\actingAs;
use function Pest\Livewire\livewire;

it('menyiapkan 305 butir dan bobot 100% dari standar', function () {
    $standar = Standar::susunan();
    $h = (new ScoreCalculator)->hitung($standar, []);
    expect($h['butir']['total'])->toBe(305)->and(array_sum(array_column($standar, 'bobot')))->toEqualWithDelta(1, 1e-9);

    $jumlahItem = fn (string $kode) => array_sum(array_map(fn (array $p) => count($p['item']), Standar::susunan([$kode])[0]['parameter']));
    expect(array_map($jumlahItem, ['1', '2', '3', '4']))->toBe([29, 98, 18, 49]);
});

it('mengeluarkan bobot 4.9 pada data contoh', function () {
    $standar = Standar::susunan();
    $h = (new ScoreCalculator)->hitung($standar, DataContoh::skor($standar));
    expect($h['bobot_aktif'])->toEqualWithDelta(0.99, 1e-9)->and($h['sementara'])->toBeTrue()->and($h['butir']['kosong'])->toBe(2);
});

it('membuka simulasi hanya untuk admin pusat di luar produksi', function () {
    actingAs(akun(Peran::SuperAdmin));
    livewire(SimulasiSkor::class)->assertOk()->set('parameter', '4.9')->assertSee('dikeluarkan dari hitungan')->set('parameter', 'xx')->assertOk();
    app()->detectEnvironment(fn () => 'production');
    expect(SimulasiSkor::canAccess())->toBeFalse();
    app()->detectEnvironment(fn () => 'testing');
    actingAs(akun(Peran::SiteAdmin));
    expect(SimulasiSkor::canAccess())->toBeFalse();
});

it('menjelaskan cara hitung hanya untuk yang boleh membaca standar', function () {
    actingAs(akun(Peran::SuperAdmin))->get(route('standar.hitungan'))->assertOk()->assertSee('Resilient');
    actingAs(akun(Peran::Viewer))->get(route('standar.hitungan'))->assertForbidden();
});
