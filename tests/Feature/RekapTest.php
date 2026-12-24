<?php

use App\Enums\IzinModul;
use App\Enums\JenisPertanyaan as J;
use App\Enums\Peran;
use App\Filament\Resources\KuesionerResource\Pages\RekapKuesioner;
use App\Kuesioner\Rekap;
use App\Models\Department;
use App\Models\Kuesioner;
use App\Models\Module;
use App\Models\Site;
use Illuminate\Support\Str;

use function Pest\Livewire\livewire;

beforeEach(function () {
    [$this->a, $this->b] = [Site::query()->create(['name' => 'Site A']), Site::query()->create(['name' => 'Site B'])];
    $this->modul = Module::query()->create(['slug' => 'uji', 'name' => 'Uji']);
    $this->k = Kuesioner::buat(['module_id' => $this->modul->id, 'name' => 'Kuesioner uji']);
    $bagian = $this->k->sections()->firstOrFail();
    $pilihan = [['kunci' => 'x', 'label' => 'Pilihan X'], ['kunci' => 'y', 'label' => 'Pilihan Y']];
    foreach ([['skala', J::Skala, []], ['ganda', J::Ganda, ['pilihan' => $pilihan]], ['angka', J::Angka, []], ['teks', J::Teks, []]] as $n => [$kunci, $jenis, $opsi]) {
        $this->{$kunci} = $bagian->fields()->create(['name' => "Soal $kunci", 'type' => $jenis->value, 'ordering' => $n + 1, 'options' => ['htmlId' => $kunci, 'is_required' => false, ...$opsi]]);
    }
    $this->k->unsetRelation('sections');
    $this->pusat = akun(Peran::SuperAdmin);
});

/** @param array<string, mixed> $jawab */
function jawabDi(Kuesioner $k, Site $s, array $jawab): void
{
    $l = $k->links()->firstOrCreate(['site_id' => $s->id, 'department_id' => Department::query()->firstOrCreate(['name' => 'Produksi'])->id]);
    test()->postJson("/k/{$l->token}", ['kirim' => (string) Str::uuid(), 'jawab' => $jawab])->assertOk();
}

it('menghitung sebaran, rata-rata, dan nilai tengah', function () {
    jawabDi($this->k, $this->a, ['skala' => '5', 'ganda' => ['x', 'y'], 'angka' => '10', 'teks' => 'Bagus']);
    jawabDi($this->k, $this->a, ['skala' => '4', 'ganda' => ['x'], 'angka' => '9']);
    jawabDi($this->k, $this->b, ['skala' => '4', 'angka' => '0']);
    jawabDi($this->k, $this->b, ['skala' => '2', 'angka' => '-2.5']);
    $s = (new Rekap($this->k, $this->pusat))->soal();

    expect(array_column($s[$this->skala->id]['batang'], 'n'))->toBe([0, 1, 0, 2, 1])
        ->and($s[$this->skala->id]['angka'])->toBe(['Rata-rata' => '3,75'])
        ->and($s[$this->ganda->id]['n'])->toBe(2)
        ->and($s[$this->ganda->id]['batang'])->toEqual([['label' => 'Pilihan X', 'n' => 2, 'persen' => 100.0], ['label' => 'Pilihan Y', 'n' => 1, 'persen' => 50.0]])
        ->and($s[$this->angka->id]['angka'])->toBe(['Rata-rata' => '4,13', 'Nilai tengah' => '4,5', 'Terkecil' => '-2,5', 'Terbesar' => '10'])
        ->and($s[$this->teks->id]['tulisan'])->toBe(['Bagus']);
});

it('tidak merinci saringan dan site yang jawabannya kurang dari lima', function () {
    foreach (range(1, 5) as $x) {
        jawabDi($this->k, $this->a, ['skala' => '5']);
    }
    foreach (range(1, 4) as $x) {
        jawabDi($this->k, $this->b, ['skala' => '1']);
    }
    $banding = fn (): array => (new Rekap($this->k, $this->pusat))->soal()[$this->skala->id]['banding'];
    expect($banding())->toBe([]);

    $this->actingAs($this->pusat);
    livewire(RekapKuesioner::class, ['record' => $this->k->id])->assertSee('Dihitung dari 9 jawaban')
        ->set('site', (string) $this->b->id)->assertSee('kurang dari 5')->assertDontSee('Soal skala')
        ->set('site', (string) $this->a->id)->assertSee('Dihitung dari 5 jawaban');

    jawabDi($this->k, $this->b, ['skala' => '1']);
    expect($banding())->toEqual(['Site' => [['nama' => 'Site A', 'n' => 5, 'rata' => 5.0], ['nama' => 'Site B', 'n' => 5, 'rata' => 1.0]]]);
});

it('membatasi admin site pada jawaban sitenya', function () {
    jawabDi($this->k, $this->a, ['skala' => '5', 'teks' => 'Dari A']);
    jawabDi($this->k, $this->b, ['skala' => '1', 'teks' => 'Dari B']);
    $admin = akun(Peran::SiteAdmin, $this->a);
    $this->actingAs($admin);
    livewire(RekapKuesioner::class, ['record' => $this->k->id])->assertNotFound();

    $admin->givePermissionTo(IzinModul::KelolaKuesioner->untuk($this->modul));
    livewire(RekapKuesioner::class, ['record' => $this->k->id])->assertSee('Dari A')->assertDontSee('Dari B')
        ->set('site', (string) $this->b->id)->assertDontSee('Dari B')->assertSee('Belum ada jawaban');
});

it('menahan rekap kuesioner beridentitas sampai ada lima jawaban', function () {
    jawabDi($this->k, $this->a, ['skala' => '5', 'teks' => 'Rahasia']);
    $this->k->tulisBagian('responden', [...$this->k->isiBagian('responden'), 'kenal' => 'id']);
    $this->actingAs($this->pusat);
    livewire(RekapKuesioner::class, ['record' => $this->k->id])->assertDontSee('Rahasia')->assertSee('ID dan nama');
});
