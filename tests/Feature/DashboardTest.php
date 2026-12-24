<?php

use App\Dashboard\Data;
use App\Dashboard\Papan;
use App\Enums\IzinModul;
use App\Enums\JenisPertanyaan as J;
use App\Enums\Peran;
use App\Filament\Resources\KuesionerResource\Pages\DashboardKuesioner;
use App\Livewire\Builder\Dashboard;
use App\Models\Department;
use App\Models\Kuesioner;
use App\Models\Module;
use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Str;

use function Pest\Livewire\livewire;

beforeEach(function () {
    [$this->a, $this->b] = [Site::query()->create(['name' => 'Site A']), Site::query()->create(['name' => 'Site B'])];
    $this->dep = collect(['Produksi', 'Plant'])->map(fn ($n) => Department::query()->firstOrCreate(['name' => $n]));
    $this->modul = Module::query()->create(['slug' => 'uji', 'name' => 'Uji']);
    $this->k = Kuesioner::buat(['module_id' => $this->modul->id, 'name' => 'Kuesioner uji']);
    $bagian = $this->k->sections()->firstOrFail();
    foreach ([['s1', J::Skala, []], ['s2', J::Skala, []], ['ya', J::YaTidak, []], ['ganda', J::Ganda, ['pilihan' => [['kunci' => 'x', 'label' => 'X'], ['kunci' => 'y', 'label' => 'Y']]]], ['umur', J::Angka, []], ['teks', J::Teks, []]] as $n => [$kunci, $jenis, $opsi]) {
        $bagian->fields()->create(['name' => "Soal $kunci", 'type' => $jenis->value, 'ordering' => $n + 1, 'options' => ['htmlId' => $kunci, 'is_required' => false, ...$opsi]]);
    }
    $this->k->unsetRelation('sections');
    $this->k->pasang('dashboard');
    $this->pusat = akun(Peran::SuperAdmin);
    $this->actingAs($this->pusat);
});

/** @param array<string, string> $jawab */
function jawab(Kuesioner $k, Site $s, Department $d, array $jawab, int $kali = 1, ?string $tanggal = null): void
{
    $l = $k->links()->firstOrCreate(['site_id' => $s->id]);
    foreach (range(1, $kali) as $x) {
        $r = $k->responses()->create(['status' => 'NEW', 'notes' => '']);
        $r->forceFill(['created_at' => $tanggal ?? now()])->save();
        $r->konteks()->create(['share_link_id' => $l->id, 'kunci_kirim' => (string) Str::uuid(), 'site_id' => $s->id, 'site_name' => $s->name, 'department_id' => $d->id, 'department_name' => $d->name, 'data_umum' => [], 'sah' => true]);
        foreach ($jawab as $kunci => $isi) {
            $r->fieldsResponses()->create(['form_id' => $k->id, 'field_id' => Papan::soal($k)[$kunci]->id, 'response' => $isi]);
        }
    }
}

/** @param array<string, mixed> $blok */
function hitung(array $blok, array $saring = [], ?User $user = null): array
{
    return (new Data(test()->k, $user ?? test()->pusat, $saring))->hitung(Papan::baru(['lebar' => 'penuh', ...$blok]));
}

function pembaca(?Site $s): User
{
    return akun(Peran::Viewer, $s)->givePermissionTo(IzinModul::LihatDashboard->untuk(test()->modul));
}

it('menghitung setiap blok sama dengan hitungan tangan', function () {
    jawab($this->k, $this->a, $this->dep[0], ['s1' => '5', 's2' => '3', 'ya' => 'ya', 'ganda' => '["x","y"]', 'umur' => '30'], 5, '2026-01-10');
    jawab($this->k, $this->b, $this->dep[1], ['s1' => '2', 's2' => '4', 'ya' => 'tidak', 'ganda' => '["x"]', 'umur' => '40'], 10, '2026-02-10');

    expect(hitung(['jenis' => 'angka', 'ukuran' => 'jumlah'])['nilai'])->toBe(15.0)
        // (5x5 + 10x2 + 5x3 + 10x4) / 30
        ->and(hitung(['jenis' => 'angka', 'ukuran' => 'rata']))->toMatchArray(['nilai' => round(100 / 30, 8), 'n' => 15])
        ->and(hitung(['jenis' => 'angka', 'ukuran' => 'rata', 'pertanyaan' => ['umur']])['nilai'])->toBe(round(550 / 15, 8))
        ->and(hitung(['jenis' => 'angka', 'ukuran' => 'persen', 'pertanyaan' => ['ya'], 'nilai' => ['ya']])['nilai'])->toEqualWithDelta(33.333, .001)
        ->and(hitung(['jenis' => 'angka', 'ukuran' => 'persen', 'pertanyaan' => ['ganda'], 'nilai' => ['x', 'y']])['nilai'])->toEqual(100)
        ->and(array_column(hitung(['jenis' => 'batang', 'ukuran' => 'rata', 'menurut' => 'pertanyaan'])['baris'], 'nilai'))->toEqual([3.0, round(55 / 15, 8)])
        ->and(hitung(['jenis' => 'batang', 'ukuran' => 'rata', 'menurut' => 'departemen', 'pertanyaan' => ['s1']])['baris'])->toEqual([['label' => 'Plant', 'n' => 10, 'nilai' => 2.0], ['label' => 'Produksi', 'n' => 5, 'nilai' => 5.0]])
        ->and(array_column(hitung(['jenis' => 'sebaran', 'pertanyaan' => ['ganda']])['baris'], 'n'))->toBe([15, 5])
        ->and(hitung(['jenis' => 'terlemah', 'banyak' => 1])['baris'])->toEqual([['label' => 'Soal s1', 'n' => 15, 'nilai' => 3.0]])
        ->and(hitung(['jenis' => 'tabel', 'menurut' => 'site'])['baris'])->toEqual([['label' => 'Site A', 'n' => 5, 'nilai' => 4.0], ['label' => 'Site B', 'n' => 10, 'nilai' => 3.0]])
        ->and(array_column(hitung(['jenis' => 'tren', 'ukuran' => 'rata', 'menurut' => 'bulan'])['baris'], 'nilai'))->toEqual([4.0, 3.0])
        ->and(array_column(hitung(['jenis' => 'tren', 'ukuran' => 'jumlah', 'menurut' => 'bulan'])['baris'], 'nilai'))->toEqual([5.0, 10.0]);
});

it('menghitung radar per bagian dan hanya menawarkannya jika bagiannya cukup', function () {
    expect(Papan::masalah($this->k, Papan::baru(['jenis' => 'radar'])))->not->toBeNull();
    foreach (['Dua', 'Tiga'] as $n => $nama) {
        $this->k->sections()->create(['name' => $nama, 'ordering' => $n + 2])->fields()->create(['name' => $nama, 'type' => 'skala', 'ordering' => 1, 'options' => ['htmlId' => "r$n"]]);
    }
    $this->k->unsetRelation('sections');
    jawab($this->k, $this->a, $this->dep[0], ['s1' => '4', 's2' => '2', 'r0' => '5'], 5);
    expect(array_column(hitung(['jenis' => 'radar'])['baris'], 'nilai'))->toEqual([3.0, 5.0, null]);
});

it('menerapkan saringan site, departemen, dan bulan ke semua blok', function () {
    jawab($this->k, $this->a, $this->dep[0], ['s1' => '5'], 5, '2026-01-10');
    jawab($this->k, $this->a, $this->dep[1], ['s1' => '3'], 5, '2026-02-10');
    jawab($this->k, $this->b, $this->dep[1], ['s1' => '1'], 6, '2026-02-10');
    $rata = fn (array $s) => hitung(['jenis' => 'angka', 'ukuran' => 'rata'], $s)['nilai'];
    expect($rata(['site' => (string) $this->a->id]))->toBe(4.0)->and($rata(['departemen' => (string) $this->dep[0]->id]))->toBe(5.0)->and($rata(['bulan' => '2026-01']))->toBe(5.0)
        ->and($rata(['site' => (string) $this->a->id, 'departemen' => (string) $this->dep[1]->id]))->toBe(3.0)
        ->and($rata(['bulan' => "2026-01' or 1=1", 'site' => ['x']]))->toBe(2.875);
    $blok = Papan::awal($this->k)['blok'];
    $data = new Data($this->k, $this->pusat, ['site' => (string) $this->a->id]);
    foreach ($blok as $b) {
        expect(json_encode($data->hitung($b)))->not->toContain('Site B');
    }
});

it('menyembunyikan kelompok berisi 4 jawaban dan menampilkan yang berisi 5', function () {
    jawab($this->k, $this->a, $this->dep[0], ['s1' => '5'], 9);
    jawab($this->k, $this->b, $this->dep[0], ['s1' => '1'], 4);
    $tabel = ['jenis' => 'tabel', 'menurut' => 'site'];
    // Site A ikut disembunyikan, karena nilai Site B bisa dihitung dari selisihnya.
    expect(hitung($tabel))->toHaveKey('pesan')->and(hitung(['jenis' => 'angka', 'ukuran' => 'rata'], ['site' => (string) $this->b->id])['pesan'])->toContain('kurang dari 5')
        ->and(hitung(['jenis' => 'angka', 'ukuran' => 'rata'], ['site' => (string) $this->a->id])['pesan'])->toContain('di luar site');
    jawab($this->k, $this->b, $this->dep[0], ['s1' => '1']);
    expect(array_column(hitung($tabel)['baris'], 'n'))->toBe([9, 5]);
    $c = Site::query()->create(['name' => 'Site C']);
    jawab($this->k, $c, $this->dep[0], ['s1' => '2'], 2);
    expect(hitung($tabel))->toMatchArray(['sisa' => 7])->and(array_column(hitung($tabel)['baris'], 'label'))->toBe(['Site A']);
});

it('tidak menampilkan apa pun jika semua jawabannya kurang dari lima', function () {
    jawab($this->k, $this->a, $this->dep[0], ['s1' => '5'], 4);
    Papan::simpanDraf($this->k, Papan::awal($this->k));
    Papan::publikasikan($this->k);
    $this->get(route('dashboard', $this->k))->assertOk()->assertSee('kurang dari 5')->assertDontSee('4 jawaban')->assertDontSee('5,00');
});

it('membatasi pengguna site di server, termasuk lewat alamat langsung', function () {
    jawab($this->k, $this->a, $this->dep[0], ['s1' => '5'], 6);
    jawab($this->k, $this->b, $this->dep[0], ['s1' => '1'], 6);
    Papan::simpanDraf($this->k, Papan::awal($this->k));
    Papan::publikasikan($this->k);
    $u = pembaca($this->a);
    expect(hitung(['jenis' => 'angka', 'ukuran' => 'rata'], [], $u)['nilai'])->toBe(5.0)->and(hitung(['jenis' => 'angka', 'ukuran' => 'rata'], ['site' => (string) $this->b->id], $u))->toHaveKey('pesan')
        ->and(hitung(['jenis' => 'angka', 'ukuran' => 'rata'], [], pembaca(null))['nilai'])->toBe(3.0);
    $this->actingAs($u)->get(route('dashboard', $this->k).'?site='.$this->b->id)->assertOk()->assertDontSee('Site B')->assertDontSee('1,00');
    $this->get(route('dashboard', $this->k).'?draf=1')->assertNotFound();
    $this->get(route('hasil.modul', $this->modul))->assertRedirect(route('dashboard', $this->k));
    $this->actingAs(akun(Peran::Viewer, $this->a))->get(route('dashboard', $this->k))->assertNotFound();
    $this->k->update(['site_id' => $this->b->id]);
    $this->actingAs($u)->get(route('dashboard', $this->k))->assertNotFound();
    auth()->logout();
    $this->get(route('dashboard', $this->k))->assertRedirect(route('login'));
});

it('menyusun, mengurutkan, menerbitkan, dan menjaga dashboard terbit dari perubahan draf', function () {
    $layar = livewire(Dashboard::class, ['kuesioner' => $this->k])->call('awal')->assertSee('Rata-rata penilaian');
    $blok = Papan::isi($this->k->fresh(), true)['blok'];
    $layar->callAction('terbitkan')->assertHasNoErrors();
    expect(Papan::isi($this->k->fresh())['blok'])->toEqual($blok);

    $layar->callAction('tambahBlok', ['jenis' => 'teks', 'judul' => 'Catatan', 'isi' => 'Halo', 'lebar' => 'penuh'])->assertHasNoErrors()
        ->callAction(['ubahBlok'], ['jenis' => 'angka', 'judul' => 'Yang setuju', 'ukuran' => 'persen', 'soal' => 's1', 'nilai' => ['4', '5'], 'lebar' => 'setengah'], ['blok' => $blok[0]['kunci']])->assertHasNoErrors()
        ->call('geser', $blok[0]['kunci'], 1)->call('lebar', $blok[1]['kunci'], 'penuh');
    $draf = Papan::isi($this->k->fresh(), true)['blok'];
    expect($draf[0])->toMatchArray(['kunci' => $blok[1]['kunci'], 'lebar' => 'penuh'])->and($draf[1])->toMatchArray(['kunci' => $blok[0]['kunci'], 'judul' => 'Yang setuju', 'pertanyaan' => ['s1'], 'nilai' => ['4', '5']])
        ->and(array_last($draf)['judul'])->toBe('Catatan')->and(Papan::isi($this->k->fresh())['blok'])->toEqual($blok);
    $layar->call('urutkan', ['palsu'])->assertStatus(422);
    livewire(Dashboard::class, ['kuesioner' => $this->k->fresh()])->callAction(['hapusBlok'], arguments: ['blok' => $blok[0]['kunci']])->callAction('buang');
    expect(Papan::isi($this->k->fresh(), true)['blok'])->toEqual($blok);
});

it('menolak blok yang tidak cocok dengan pertanyaannya', function (array $blok, string $pesan) {
    expect(Papan::masalah($this->k, Papan::baru($blok)))->toContain($pesan);
    Papan::simpanDraf($this->k, ['judul' => 'X', 'blok' => [Papan::baru($blok)]]);
    expect(Papan::publikasikan($this->k))->toContain($pesan)->and(Papan::isi($this->k))->toBeNull()->and(hitung($blok))->toHaveKey('pesan');
})->with([
    [['jenis' => 'batang', 'ukuran' => 'rata', 'pertanyaan' => ['teks']], 'tidak bisa dirata-ratakan'], [['jenis' => 'batang', 'ukuran' => 'rata', 'pertanyaan' => ['s1', 'umur']], 'tidak dicampur'],
    [['jenis' => 'sebaran', 'pertanyaan' => ['umur']], 'berupa pilihan'], [['jenis' => 'angka', 'ukuran' => 'persen', 'pertanyaan' => ['ya'], 'nilai' => ['mungkin']], 'pilih jawaban'],
    [['jenis' => 'angka', 'ukuran' => 'rata', 'pertanyaan' => ['hilang']], 'sudah tidak ada'], [['jenis' => 'tabel', 'menurut' => 'kelompok'], 'tidak tersedia'], [['jenis' => 'angka', 'ukuran' => 'sml'], 'hanya tersedia'],
]);

it('menyalin dashboard ke kuesioner lain tanpa mengubah asalnya', function () {
    $lain = Kuesioner::buat(['module_id' => $this->modul->id, 'name' => 'Lain']);
    $lain->sections()->firstOrFail()->fields()->create(['name' => 'soal S1', 'type' => 'skala', 'ordering' => 1, 'options' => ['htmlId' => 'zz']]);
    Papan::simpanDraf($this->k, ['judul' => 'Asal', 'blok' => [Papan::baru(['jenis' => 'batang', 'judul' => 'A', 'ukuran' => 'rata', 'pertanyaan' => ['s1']]), Papan::baru(['jenis' => 'batang', 'judul' => 'B', 'ukuran' => 'rata', 'pertanyaan' => ['s2']])]]);
    Papan::publikasikan($this->k);
    $asal = $this->k->fresh()->isiBagian('dashboard');
    $lain->pasang('dashboard');
    livewire(Dashboard::class, ['kuesioner' => $lain->fresh()])->callAction('salinDashboard', ['asal' => $this->k->id])->assertSee('Perlu diperbaiki');
    $isi = $lain->fresh()->isiBagian('dashboard');
    expect(array_column($isi['draf']['blok'], 'pertanyaan'))->toBe([['zz'], ['s2']])->and($isi['terbit'])->toBeNull()->and($this->k->fresh()->isiBagian('dashboard'))->toEqual($asal);
    $salinan = $this->k->salin('Salinan', null)->isiBagian('dashboard');
    expect($salinan['draf'])->toEqual($asal['draf'])->and($salinan['terbit'])->toBeNull();
});

it('menampilkan tab dashboard dan menutupnya saat bagiannya dilepas', function () {
    Papan::simpanDraf($this->k, Papan::awal($this->k));
    livewire(DashboardKuesioner::class, ['record' => $this->k->id])->assertSee('belum dipublikasikan');
    Papan::publikasikan($this->k);
    livewire(DashboardKuesioner::class, ['record' => $this->k->id])->assertSee('sisip=1');
    $this->k->lepas('dashboard');
    $this->get(route('dashboard', $this->k))->assertNotFound();
    livewire(Dashboard::class, ['kuesioner' => $this->k])->assertOk();
    $this->actingAs(pembaca($this->a));
    livewire(Dashboard::class, ['kuesioner' => $this->k])->assertForbidden();
});

it('memakai skor SML yang sudah terbit saja, dan menahan jawaban periode berjalan dari pembaca', function () {
    $this->artisan('contoh:pasang', ['--sandi' => 'CobaCoba12345'])->assertSuccessful();
    $this->k = Kuesioner::query()->whereRelation('module', 'slug', 'sml')->firstOrFail();
    $a = Site::query()->where('name', 'Site Contoh A')->firstOrFail();
    $u = akun(Peran::Viewer, $a)->givePermissionTo(izinSml());
    $skor = $this->k->periode()->where(['site_id' => $a->id, 'nama' => 'SML 2025'])->firstOrFail()->hasilBerlaku->persen;
    expect(hitung(['jenis' => 'angka', 'ukuran' => 'sml'], [], $u)['nilai'])->toBe($skor)->and(hitung(['jenis' => 'angka', 'ukuran' => 'jumlah'], [], $u)['nilai'])->toBe(15.0)
        ->and(hitung(['jenis' => 'angka', 'ukuran' => 'sml']))->toHaveKey('pesan')->and(hitung(['jenis' => 'batang', 'ukuran' => 'sml'])['baris'])->toHaveCount(2)
        ->and(hitung(['jenis' => 'angka', 'ukuran' => 'jumlah'], ['site' => (string) $a->id])['nilai'])->toBe(26.0);
    Papan::simpanDraf($this->k, Papan::awal($this->k));
    expect(Papan::publikasikan($this->k))->toBeNull();
    $this->actingAs($u)->get(route('dashboard', $this->k))->assertOk();
    $this->get(route('hasil.modul', 'sml'))->assertOk()->assertSee('Dashboard kuesioner');
});
